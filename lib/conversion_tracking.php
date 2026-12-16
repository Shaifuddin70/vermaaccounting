<?php

declare(strict_types=1);

/**
 * One-time GA4 lead tokens. Issued only after a successful save (and required email delivery).
 * Tokens never include names, emails, phones, or form answers.
 */

function conversion_lead_form_type(string $slug): ?string
{
    if ($slug === contact_form_slug()) {
        return 'contact';
    }
    if ($slug === tax_intake_form_slug()) {
        return 'tax_intake';
    }
    return null;
}

function conversion_ensure_session(): bool
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (session_name() === 'verma_conversion') {
            return true;
        }
        session_write_close();
    }
    if (headers_sent()) {
        return false;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_name('verma_conversion');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    return session_start();
}

/**
 * @return array{form_type: string, method: string, token: string}|null
 */
function conversion_issue_lead(string $slug, int $submissionId): ?array
{
    $formType = conversion_lead_form_type($slug);
    if ($formType === null || $submissionId < 1) {
        return null;
    }

    if (!conversion_ensure_session()) {
        return null;
    }

    $token = bin2hex(random_bytes(16));
    if (!isset($_SESSION['verma_lead_tokens']) || !is_array($_SESSION['verma_lead_tokens'])) {
        $_SESSION['verma_lead_tokens'] = [];
    }
    $_SESSION['verma_lead_tokens'][$token] = [
        'form_type' => $formType,
        'submission_id' => $submissionId,
        'issued_at' => time(),
    ];
    // Keep only recent tokens.
    if (count($_SESSION['verma_lead_tokens']) > 20) {
        $_SESSION['verma_lead_tokens'] = array_slice($_SESSION['verma_lead_tokens'], -20, null, true);
    }

    return [
        'form_type' => $formType,
        'method' => 'ajax',
        'token' => $token,
    ];
}

function conversion_consume_lead_token(string $token, string $formType): bool
{
    $token = trim($token);
    if ($token === '' || !preg_match('/^[a-f0-9]{32}$/', $token)) {
        return false;
    }

    if (!conversion_ensure_session()) {
        return false;
    }

    $row = $_SESSION['verma_lead_tokens'][$token] ?? null;
    if (!is_array($row)) {
        return false;
    }
    if ((string) ($row['form_type'] ?? '') !== $formType) {
        return false;
    }
    if ((time() - (int) ($row['issued_at'] ?? 0)) > 3600) {
        unset($_SESSION['verma_lead_tokens'][$token]);
        return false;
    }

    unset($_SESSION['verma_lead_tokens'][$token]);
    return true;
}

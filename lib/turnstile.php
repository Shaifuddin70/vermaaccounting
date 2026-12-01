<?php

declare(strict_types=1);

/**
 * Cloudflare Turnstile helpers for public form spam protection.
 */

/** @return array{enabled: bool, site_key: string, secret_key: string} */
function turnstile_config(): array
{
    $config = function_exists('app_config') ? app_config() : [];
    $block = is_array($config['turnstile'] ?? null) ? $config['turnstile'] : [];

    return [
        'enabled' => !empty($block['enabled']),
        'site_key' => trim((string) ($block['site_key'] ?? '')),
        'secret_key' => trim((string) ($block['secret_key'] ?? '')),
    ];
}

/** Site-wide: keys configured and master switch on. */
function turnstile_enabled(): bool
{
    $cfg = turnstile_config();
    return $cfg['enabled'] && $cfg['site_key'] !== '' && $cfg['secret_key'] !== '';
}

function turnstile_site_key(): string
{
    return turnstile_config()['site_key'];
}

/**
 * Whether this form schema requires Turnstile (Form Builder setting).
 * Missing setting defaults to true so forms stay protected once site keys are on.
 *
 * @param array<string, mixed>|null $schema
 */
function turnstile_required_for_schema(?array $schema): bool
{
    if (!turnstile_enabled()) {
        return false;
    }
    if ($schema === null) {
        return true;
    }
    $settings = is_array($schema['settings'] ?? null) ? $schema['settings'] : [];
    if (!array_key_exists('turnstile', $settings)) {
        return true;
    }
    return !empty($settings['turnstile']);
}

/**
 * Widget markup for public forms. Empty when site Turnstile is off or this form opted out.
 * Emits the Cloudflare api.js script at most once per request.
 *
 * @param array<string, mixed>|null $schema Form schema (uses settings.turnstile)
 */
function turnstile_widget_html(?array $schema = null): string
{
    if (!turnstile_required_for_schema($schema)) {
        return '';
    }

    static $scriptEmitted = false;
    $siteKey = turnstile_site_key();
    $html = '<div class="cf-turnstile-wrap">'
        . '<div class="cf-turnstile" data-sitekey="' . e($siteKey) . '" data-theme="light"></div>'
        . '</div>';

    if (!$scriptEmitted) {
        $scriptEmitted = true;
        $html .= '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
    }

    return $html;
}

/**
 * Server-side siteverify. Returns a user-facing error string, or null when OK / not required.
 *
 * @param array<string, mixed> $post
 * @param array<string, mixed>|null $schema
 */
function turnstile_verify_reject_reason(array $post, ?array $schema = null): ?string
{
    if (!turnstile_required_for_schema($schema)) {
        return null;
    }

    $token = trim((string) ($post['cf-turnstile-response'] ?? ''));
    if ($token === '') {
        return 'Please complete the security check and try again.';
    }

    $secret = turnstile_config()['secret_key'];
    $payload = http_build_query([
        'secret' => $secret,
        'response' => $token,
        'remoteip' => form_spam_client_ip(),
    ]);

    $raw = null;
    if (function_exists('curl_init')) {
        $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            ]);
            $raw = curl_exec($ch);
            curl_close($ch);
        }
    }

    if ($raw === false || $raw === null || $raw === '') {
        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $payload,
                'timeout' => 8,
            ],
        ]);
        $raw = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $ctx);
    }

    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($decoded) || empty($decoded['success'])) {
        error_log('Turnstile siteverify failed from ' . form_spam_client_ip());
        return 'Unable to submit right now. Please try again later.';
    }

    return null;
}

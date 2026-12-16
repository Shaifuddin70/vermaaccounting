<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
}

$raw = file_get_contents('php://input');
$payload = [];
if (is_string($raw) && $raw !== '') {
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $payload = $decoded;
    }
}
if ($payload === []) {
    $payload = $_POST;
}

$token = trim((string) ($payload['token'] ?? ''));
$formType = trim((string) ($payload['form_type'] ?? ''));
if (!in_array($formType, ['contact', 'tax_intake'], true)) {
    json_response(['error' => 'Invalid form type'], 422);
}

$ok = conversion_consume_lead_token($token, $formType);
json_response(['ok' => $ok], $ok ? 200 : 409);

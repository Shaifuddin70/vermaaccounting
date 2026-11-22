<?php

declare(strict_types=1);

/**
 * CMS front controller — admin preview when public CMS is off.
 * Also falls back to hard-coded /pages when rewrite rules miss a nested URL.
 */

require_once __DIR__ . '/lib/bootstrap.php';

$uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$path = (string) (parse_url($uri, PHP_URL_PATH) ?: '/');
$isPreview = str_starts_with($path, '/cms/preview');

if (!$isPreview && class_exists('StaticPage') && !StaticPage::cmsPublicEnabled()) {
    if (static_dispatch_request($uri)) {
        exit;
    }
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

try {
    $response = CmsRouter::resolve(
        $uri,
        $_GET,
        (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')
    );
} catch (Throwable $e) {
    error_log('CMS render failed: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    header('Retry-After: 60');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="robots" content="noindex"><title>Temporarily unavailable</title></head><body><h1>Sorry, something went wrong.</h1><p>Please try again in a minute.</p></body></html>';
    exit;
}

CmsRouter::emit($response);

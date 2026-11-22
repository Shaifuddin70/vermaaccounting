<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';

// Extensionless /service-area often rewrites to this file with no slug — show the hub.
$path = '/' . trim((string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: ''), '/');
if ($path === '/service-area' || $path === '/service-area.php') {
    require __DIR__ . '/service-areas.php';
    exit;
}

$slug = static_request_slug('service-area');
if ($slug === '') {
    if (!defined('VERMA_SKIP_STATIC_DISPATCH')) {
        define('VERMA_SKIP_STATIC_DISPATCH', true);
    }
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$page = StaticPage::load('service-area/' . $slug);
if ($page === null) {
    if (!defined('VERMA_SKIP_STATIC_DISPATCH')) {
        define('VERMA_SKIP_STATIC_DISPATCH', true);
    }
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

extract(StaticPage::applySeo($page), EXTR_OVERWRITE);
$label = (string) ($page['city_name'] ?? $page['h1'] ?? $page['title'] ?? 'Service area');
$siteCrumbs = [
    ['name' => 'Home', 'path' => '/'],
    ['name' => 'Service Areas', 'path' => '/service-area'],
    ['name' => $label, 'path' => (string) $page['path']],
];

include __DIR__ . '/components/header.php';
include __DIR__ . '/components/static-full-width.php';
include __DIR__ . '/components/footer.php';

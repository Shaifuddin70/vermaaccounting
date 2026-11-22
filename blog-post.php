<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';

$requestPath = '/' . trim((string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: ''), '/');
if ($requestPath === '/blog-post') {
    $slug = static_request_slug('blog');
    header('Location: ' . ($slug !== '' ? '/blog/' . $slug : '/blog'), true, 301);
    exit;
}

$slug = static_request_slug('blog');
if ($slug === '') {
    if (!defined('VERMA_SKIP_STATIC_DISPATCH')) {
        define('VERMA_SKIP_STATIC_DISPATCH', true);
    }
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$page = StaticPage::load('blog/' . $slug);
if ($page === null) {
    if (!defined('VERMA_SKIP_STATIC_DISPATCH')) {
        define('VERMA_SKIP_STATIC_DISPATCH', true);
    }
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

extract(StaticPage::applySeo($page), EXTR_OVERWRITE);
$siteCrumbs = [
    ['name' => 'Home', 'path' => '/'],
    ['name' => 'Blog', 'path' => '/blog'],
    ['name' => (string) ($page['h1'] ?? $page['title'] ?? 'Article'), 'path' => (string) $page['path']],
];

include __DIR__ . '/components/header.php';
include __DIR__ . '/components/static-article.php';
include __DIR__ . '/components/footer.php';

<?php

declare(strict_types=1);

/**
 * Apply fixed public SEO redirects. Returns true if a redirect was sent.
 */
function static_apply_fixed_redirects(?string $requestUri = null): bool
{
    $uri = $requestUri ?? (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $path = '/' . trim((string) (parse_url($uri, PHP_URL_PATH) ?: '/'), '/');
    if ($path === '/') {
        $path = '/';
    }
    $map = [
        '/home' => '/',
        '/contact-us' => '/contact',
        '/our-services' => '/services',
        '/about-us' => '/about',
        '/service-areas' => '/service-area',
        '/locations' => '/service-area',
    ];
    if (isset($map[$path])) {
        header('Location: ' . $map[$path], true, 301);
        return true;
    }
    if (preg_match('#^/locations/([a-z0-9-]+)$#', $path, $m)) {
        header('Location: /service-area/' . $m[1], true, 301);
        return true;
    }
    if ($path === '/blog-post') {
        $slug = strtolower(trim((string) ($_GET['slug'] ?? '')));
        if ($slug === '' && preg_match('/(?:^|&)slug=([a-z0-9-]+)/', (string) (parse_url($uri, PHP_URL_QUERY) ?? ''), $qm)) {
            $slug = $qm[1];
        }
        header('Location: ' . ($slug !== '' && preg_match('/^[a-z0-9-]+$/', $slug) ? '/blog/' . $slug : '/blog'), true, 301);
        return true;
    }
    return false;
}

/**
 * Serve a hard-coded page for the current request path.
 * Returns true if a page was rendered (and the script should exit).
 */
function static_dispatch_request(?string $requestUri = null): bool
{
    if (static_apply_fixed_redirects($requestUri)) {
        return true;
    }

    if (!class_exists('StaticPage') || StaticPage::cmsPublicEnabled()) {
        return false;
    }

    $uri = $requestUri ?? (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $path = '/' . trim((string) (parse_url($uri, PHP_URL_PATH) ?: '/'), '/');
    if ($path === '/') {
        $path = '/';
    }

    // Hub aliases that map to dedicated PHP routers (not a pages/*.php file alone).
    if ($path === '/service-area') {
        require PROJECT_ROOT . '/service-areas.php';
        return true;
    }
    if ($path === '/blog') {
        require PROJECT_ROOT . '/blog.php';
        return true;
    }
    if ($path === '/industries') {
        require PROJECT_ROOT . '/industries.php';
        return true;
    }

    if (preg_match('#^/blog/([a-z0-9-]+)$#', $path, $m)) {
        $_GET['slug'] = $m[1];
        require PROJECT_ROOT . '/blog-post.php';
        return true;
    }
    if (preg_match('#^/service-area/([a-z0-9-]+)$#', $path, $m)) {
        $_GET['slug'] = $m[1];
        require PROJECT_ROOT . '/service-area.php';
        return true;
    }
    if (preg_match('#^/industries/([a-z0-9-]+)$#', $path, $m)) {
        $_GET['slug'] = $m[1];
        require PROJECT_ROOT . '/industry.php';
        return true;
    }
    if (preg_match('#^/(ottawa|ontario)/([a-z0-9-]+)$#', $path, $m)) {
        $_GET['city'] = $m[1];
        $_GET['slug'] = $m[2];
        require PROJECT_ROOT . '/location-seo.php';
        return true;
    }

    $page = StaticPage::loadByPath($path);
    if ($page === null) {
        return false;
    }

    extract(StaticPage::applySeo($page), EXTR_OVERWRITE);
    $template = (string) ($page['template'] ?? 'full-width');
    $siteCrumbs = [
        ['name' => 'Home', 'path' => '/'],
        ['name' => (string) ($page['h1'] ?? $page['title'] ?? 'Page'), 'path' => (string) $page['path']],
    ];
    include PROJECT_ROOT . '/components/header.php';
    if ($template === 'article') {
        include PROJECT_ROOT . '/components/static-article.php';
    } elseif ($template === 'industry') {
        include PROJECT_ROOT . '/components/static-industry.php';
    } else {
        include PROJECT_ROOT . '/components/static-full-width.php';
    }
    include PROJECT_ROOT . '/components/footer.php';
    return true;
}

/** Prefer ?slug=; otherwise parse the last segment of the request path. */
function static_request_slug(string $prefix = ''): string
{
    $slug = strtolower(trim((string) ($_GET['slug'] ?? '')));
    if ($slug !== '' && preg_match('/^[a-z0-9-]+$/', $slug)) {
        return $slug;
    }
    $path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '');
    $path = '/' . trim(rawurldecode($path), '/');
    if ($prefix !== '') {
        $prefix = '/' . trim($prefix, '/');
        if (str_starts_with($path, $prefix . '/')) {
            $rest = substr($path, strlen($prefix) + 1);
            $slug = strtolower((string) explode('/', $rest, 2)[0]);
            return preg_match('/^[a-z0-9-]+$/', $slug) ? $slug : '';
        }
        return '';
    }
    $parts = array_values(array_filter(explode('/', trim($path, '/'))));
    $slug = strtolower((string) (end($parts) ?: ''));
    return preg_match('/^[a-z0-9-]+$/', $slug) ? $slug : '';
}

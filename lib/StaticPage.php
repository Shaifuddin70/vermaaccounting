<?php

declare(strict_types=1);

/**
 * Loads hard-coded public pages from /pages (exported from CMS).
 * Public site reads these files — not cms_contents — when cms.public_enabled is false.
 */
final class StaticPage
{
    public const ROOT = PROJECT_ROOT . '/pages';

    /** @var array{articles: list<array>, pages: list<array>, cities: list<array>}|null */
    private static ?array $catalog = null;

    public static function cmsPublicEnabled(): bool
    {
        return (bool) (app_config()['cms']['public_enabled'] ?? false);
    }

    /**
     * Map a public path to a relative file under pages/ (without .php).
     * e.g. /blog/foo → blog/foo, /industries → hubs/industries
     */
    public static function pathToRelative(string $path): ?string
    {
        $path = '/' . trim($path, '/');
        if ($path === '/') {
            return null;
        }
        if ($path === '/blog') {
            return 'hubs/blog';
        }
        if ($path === '/industries') {
            return 'hubs/industries';
        }
        if ($path === '/service-area') {
            return 'hubs/service-area';
        }
        if (preg_match('#^/blog/([a-z0-9-]+)$#', $path, $m)) {
            return 'blog/' . $m[1];
        }
        if (preg_match('#^/industries/([a-z0-9-]+)$#', $path, $m)) {
            return 'industries/' . $m[1];
        }
        if (preg_match('#^/(ottawa|ontario)/([a-z0-9-]+)$#', $path, $m)) {
            return $m[1] . '/' . $m[2];
        }
        if (preg_match('#^/service-area/([a-z0-9-]+)$#', $path, $m)) {
            return 'service-area/' . $m[1];
        }
        return null;
    }

    public static function loadByPath(string $path): ?array
    {
        $rel = self::pathToRelative($path);
        return $rel !== null ? self::load($rel) : null;
    }

    public static function load(string $relative): ?array
    {
        $relative = trim(str_replace('\\', '/', $relative), '/');
        if ($relative === '' || str_contains($relative, '..') || !preg_match('#^[a-z0-9_/-]+$#', $relative)) {
            return null;
        }
        $file = self::ROOT . '/' . $relative . '.php';
        if (!is_file($file)) {
            return null;
        }
        $data = require $file;
        return is_array($data) ? $data : null;
    }

    /** @return array{articles: list<array>, pages: list<array>, cities: list<array>} */
    public static function catalog(): array
    {
        if (self::$catalog !== null) {
            return self::$catalog;
        }
        $file = PROJECT_ROOT . '/lib/static_page_catalog.php';
        if (is_file($file)) {
            $data = require $file;
            if (is_array($data)) {
                self::$catalog = [
                    'articles' => array_values($data['articles'] ?? []),
                    'pages' => array_values($data['pages'] ?? []),
                    'cities' => array_values($data['cities'] ?? []),
                ];
                return self::$catalog;
            }
        }
        self::$catalog = ['articles' => [], 'pages' => [], 'cities' => []];
        return self::$catalog;
    }

    /** @return list<array> */
    public static function listBlog(): array
    {
        $articles = self::catalog()['articles'];
        usort($articles, static function (array $a, array $b): int {
            return strcmp((string) ($b['published_at'] ?? ''), (string) ($a['published_at'] ?? ''));
        });
        return $articles;
    }

    /** @return list<array{path: string, name: string, region: string}> */
    public static function serviceAreas(): array
    {
        $out = [];
        foreach (self::catalog()['cities'] as $row) {
            $name = trim((string) ($row['city_name'] ?? $row['title'] ?? ''));
            if ($name === '') {
                continue;
            }
            $out[] = [
                'path' => (string) $row['path'],
                'name' => $name,
                'region' => trim((string) ($row['city_region'] ?? '')),
            ];
        }
        usort($out, static fn ($a, $b) => strcasecmp($a['name'], $b['name']));
        return $out;
    }

    public static function readingTime(string $html): string
    {
        $words = str_word_count(trim(strip_tags($html)));
        $mins = max(1, (int) ceil($words / 200));
        return $mins . ' min read';
    }

    public static function formatDate(?string $utc): string
    {
        if ($utc === null || $utc === '') {
            return '';
        }
        $ts = strtotime($utc . (str_contains($utc, 'T') || str_contains($utc, ' ') ? '' : ' UTC'));
        if (!$ts) {
            $ts = strtotime($utc);
        }
        return $ts ? date('F j, Y', $ts) : '';
    }

    /**
     * SEO locals for header.php. Always extract() the return value in the caller
     * so vars exist even when the router is required from inside a function.
     *
     * @return array<string, mixed>
     */
    public static function applySeo(array $page): array
    {
        $seo = is_array($page['seo'] ?? null) ? $page['seo'] : [];
        $vars = [
            'pageTitle' => (string) ($page['h1'] ?? $page['title'] ?? ''),
            'seoTitle' => (string) ($seo['title'] ?? $page['title'] ?? ''),
            'seoDescription' => (string) ($seo['description'] ?? $page['excerpt'] ?? ''),
            'seoCanonicalPath' => (string) ($page['path'] ?? ''),
            'breadcrumbTitle' => (string) ($page['h1'] ?? $page['title'] ?? ''),
        ];
        if (($seo['robots_index'] ?? '') === 'noindex') {
            $vars['seoNoindex'] = true;
        }
        $og = trim((string) ($seo['og_image_url'] ?? $page['featured_image_url'] ?? ''));
        if ($og !== '') {
            $vars['preloadImage'] = ['href' => $og];
        }
        foreach ($vars as $key => $value) {
            $GLOBALS[$key] = $value;
        }
        return $vars;
    }
}

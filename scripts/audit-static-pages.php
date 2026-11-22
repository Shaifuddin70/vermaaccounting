<?php

declare(strict_types=1);

/**
 * Audit hard-coded pages: HTTP status, internal links, local images.
 *
 *   php scripts/audit-static-pages.php
 *   BASE_URL=http://vermaaccounting.host php scripts/audit-static-pages.php
 */

require_once dirname(__DIR__) . '/lib/bootstrap.php';

$base = rtrim((string) (getenv('BASE_URL') ?: 'http://vermaaccounting.host'), '/');
$root = PROJECT_ROOT;

$catalog = StaticPage::catalog();
$paths = [];
foreach (['articles', 'pages', 'cities'] as $bucket) {
    foreach ($catalog[$bucket] as $row) {
        $paths[] = (string) $row['path'];
    }
}
$paths = array_values(array_unique($paths));
sort($paths);

$statusFail = [];
$brokenLinks = [];
$brokenImages = [];
$checkedLink = [];
$checkedImage = [];

function http_status(string $url): int
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_NOBODY => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_USERAGENT => 'VermaStaticAudit/1.0',
    ]);
    curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $code;
}

function local_asset_exists(string $root, string $urlPath): bool
{
    $path = parse_url($urlPath, PHP_URL_PATH);
    if (!is_string($path) || $path === '' || str_contains($path, '..')) {
        return false;
    }
    $file = $root . $path;
    return is_file($file);
}

foreach ($paths as $path) {
    $url = $base . $path;
    $code = http_status($url);
    if ($code !== 200) {
        $statusFail[] = [$path, $code];
        continue;
    }

    $page = StaticPage::loadByPath($path);
    if ($page === null) {
        $statusFail[] = [$path, 'missing-file'];
        continue;
    }

    $html = (string) ($page['body_html'] ?? '');
    if (preg_match_all('/\b(?:href|src)=["\']([^"\']+)["\']/i', $html, $m)) {
        foreach ($m[1] as $ref) {
            $ref = trim(html_entity_decode($ref, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($ref === '' || str_starts_with($ref, '#') || str_starts_with($ref, 'mailto:') || str_starts_with($ref, 'tel:') || str_starts_with($ref, 'javascript:') || str_starts_with($ref, 'data:')) {
                continue;
            }
            // Images
            if (preg_match('/\.(?:jpg|jpeg|png|gif|webp|svg|ico)(?:\?|$)/i', $ref) || str_contains($ref, '/images/')) {
                $key = 'img:' . $ref;
                if (isset($checkedImage[$key])) {
                    continue;
                }
                $checkedImage[$key] = true;
                if (str_starts_with($ref, 'http://') || str_starts_with($ref, 'https://')) {
                    $host = parse_url($ref, PHP_URL_HOST);
                    $baseHost = parse_url($base, PHP_URL_HOST);
                    if ($host !== $baseHost && $host !== 'vermaaccounting.ca' && $host !== 'www.vermaaccounting.ca') {
                        continue; // skip third-party
                    }
                    $pathOnly = (string) parse_url($ref, PHP_URL_PATH);
                    if ($pathOnly !== '' && !local_asset_exists($root, $pathOnly)) {
                        $brokenImages[$ref][] = $path;
                    }
                } elseif (str_starts_with($ref, '/')) {
                    if (!local_asset_exists($root, $ref)) {
                        $brokenImages[$ref][] = $path;
                    }
                }
                continue;
            }

            // Internal links
            if (str_starts_with($ref, 'http://') || str_starts_with($ref, 'https://')) {
                $host = parse_url($ref, PHP_URL_HOST);
                $baseHost = parse_url($base, PHP_URL_HOST);
                if ($host !== $baseHost && $host !== 'vermaaccounting.ca' && $host !== 'www.vermaaccounting.ca') {
                    continue;
                }
                $linkPath = (string) (parse_url($ref, PHP_URL_PATH) ?: '/');
            } elseif (str_starts_with($ref, '/')) {
                $linkPath = $ref;
            } else {
                continue;
            }

            $linkPath = '/' . trim(explode('?', $linkPath, 2)[0], '/');
            if ($linkPath === '/') {
                $linkPath = '/';
            }
            // skip admin/api/assets
            if (preg_match('#^/(admin|api|data|css|js|fonts|images|uploads)(/|$)#', $linkPath)) {
                continue;
            }
            $key = 'link:' . $linkPath;
            if (isset($checkedLink[$key])) {
                continue;
            }
            $checkedLink[$key] = true;
            $linkCode = http_status($base . ($linkPath === '/' ? '/' : $linkPath));
            if (!in_array($linkCode, [200, 301, 302], true)) {
                $brokenLinks[$linkPath] = ['code' => $linkCode, 'from' => $path];
            }
        }
    }
}

echo "Checked " . count($paths) . " catalog paths against {$base}\n";
echo "Page status failures: " . count($statusFail) . "\n";
foreach ($statusFail as [$p, $c]) {
    echo "  FAIL {$c} {$p}\n";
}
echo "Broken internal links: " . count($brokenLinks) . "\n";
foreach ($brokenLinks as $p => $info) {
    echo "  LINK {$info['code']} {$p} (from {$info['from']})\n";
}
echo "Broken images: " . count($brokenImages) . "\n";
foreach ($brokenImages as $img => $from) {
    echo "  IMG {$img} (from " . implode(', ', array_slice($from, 0, 3)) . (count($from) > 3 ? '…' : '') . ")\n";
}

// Sitemap vs catalog parity
$sitemapPaths = [];
foreach (CmsSitemap::entries() as $urls) {
    foreach ($urls as $u) {
        $sitemapPaths[$u['path']] = true;
    }
}
$missingSitemap = [];
foreach ($paths as $p) {
    if (!isset($sitemapPaths[$p])) {
        $missingSitemap[] = $p;
    }
}
echo "Catalog paths missing from sitemap: " . count($missingSitemap) . "\n";
foreach ($missingSitemap as $p) {
    echo "  SITEMAP_MISS {$p}\n";
}

<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/bootstrap.php';

$base = rtrim((string) (getenv('BASE_URL') ?: 'http://vermaaccounting.host'), '/');
$seeds = ['/', '/blog', '/service-area', '/industries', '/services', '/about', '/contact'];
foreach (array_slice(StaticPage::listBlog(), 0, 5) as $a) {
    $seeds[] = (string) $a['path'];
}
foreach (array_slice(StaticPage::serviceAreas(), 0, 3) as $a) {
    $seeds[] = (string) $a['path'];
}

$checked = [];
$broken = [];

foreach ($seeds as $seed) {
    $html = @file_get_contents($base . $seed);
    if ($html === false) {
        $broken[$seed] = 'seed-fetch-failed';
        continue;
    }
    if (!preg_match_all('/\b(?:href|src)=["\']([^"\']+)["\']/i', $html, $m)) {
        continue;
    }
    foreach ($m[1] as $ref) {
        $ref = trim(html_entity_decode($ref, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($ref === '' || str_starts_with($ref, '#') || str_starts_with($ref, 'mailto:') || str_starts_with($ref, 'tel:') || str_starts_with($ref, 'javascript:') || str_starts_with($ref, 'data:')) {
            continue;
        }
        if (str_starts_with($ref, 'http://') || str_starts_with($ref, 'https://')) {
            $host = parse_url($ref, PHP_URL_HOST);
            $baseHost = parse_url($base, PHP_URL_HOST);
            if ($host !== $baseHost) {
                continue;
            }
            $path = (string) (parse_url($ref, PHP_URL_PATH) ?: '/');
        } elseif (str_starts_with($ref, '/')) {
            $path = explode('?', $ref, 2)[0];
        } else {
            continue;
        }

        if (preg_match('#^/(admin|api|css|js|fonts|components)(/|$)#', $path)) {
            continue;
        }
        if (isset($checked[$path])) {
            continue;
        }
        $checked[$path] = true;

        if (preg_match('/\.(?:css|js|woff2|map)$/i', $path)) {
            continue;
        }

        // Local file assets
        if (preg_match('#^/(images|media|fonts)/#', $path) || preg_match('/\.(?:png|jpe?g|gif|webp|svg|ico)$/i', $path)) {
            if (!is_file(PROJECT_ROOT . $path)) {
                // Confirm via HTTP (prod media may exist remotely while missing locally)
                $code = http_head($base . $path);
                if ($code !== 200) {
                    $broken[$path] = "asset-{$code} (from {$seed})";
                }
            }
            continue;
        }

        $code = http_head($base . ($path === '/' ? '/' : $path));
        if (!in_array($code, [200, 301, 302], true)) {
            $broken[$path] = "{$code} (from {$seed})";
        }
    }
}

echo 'Checked assets/links: ' . count($checked) . "\n";
echo 'Broken: ' . count($broken) . "\n";
foreach ($broken as $path => $why) {
    echo "  {$path} => {$why}\n";
}

function http_head(string $url): int
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_NOBODY => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_USERAGENT => 'VermaLinkAudit/1.0',
    ]);
    curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $code;
}

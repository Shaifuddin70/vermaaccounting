<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/bootstrap.php';

$need = [];
foreach (StaticPage::catalog() as $bucket) {
    foreach ($bucket as $row) {
        $p = StaticPage::loadByPath((string) $row['path']);
        if ($p === null) {
            continue;
        }
        foreach ([$p['featured_image_url'] ?? '', $p['seo']['og_image_url'] ?? ''] as $url) {
            $url = trim((string) $url);
            if ($url !== '' && str_starts_with($url, '/media/')) {
                $need[explode('?', $url, 2)[0]] = true;
            }
        }
        if (preg_match_all('#(?:src|href)=["\'](/media/[^"\']+)["\']#i', (string) ($p['body_html'] ?? ''), $m)) {
            foreach ($m[1] as $u) {
                $need[explode('?', $u, 2)[0]] = true;
            }
        }
    }
}

$ok = 0;
$fail = 0;
$skip = 0;
foreach (array_keys($need) as $path) {
    $dest = PROJECT_ROOT . $path;
    if (is_file($dest) && filesize($dest) > 500) {
        $skip++;
        continue;
    }
    $dir = dirname($dest);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        echo "FAIL mkdir {$path}\n";
        $fail++;
        continue;
    }
    $url = 'https://vermaaccounting.ca' . $path;
    $ctx = stream_context_create(['http' => ['timeout' => 90, 'header' => "User-Agent: VermaMediaSync/1.0\r\n"]]);
    $data = @file_get_contents($url, false, $ctx);
    if ($data === false || strlen($data) < 500) {
        echo "FAIL {$path}\n";
        $fail++;
        continue;
    }
    file_put_contents($dest, $data);
    $ok++;
    echo "OK {$path} (" . strlen($data) . ")\n";
}

echo "ok={$ok} fail={$fail} skip={$skip} total=" . count($need) . "\n";

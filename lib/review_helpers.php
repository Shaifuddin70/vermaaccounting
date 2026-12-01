<?php

declare(strict_types=1);

function review_google_business_url(): string
{
    if (!class_exists('CmsCompany')) {
        return '';
    }
    foreach (CmsCompany::socialLinks() as $link) {
        if (($link['key'] ?? '') === 'google') {
            return (string) ($link['url'] ?? '');
        }
    }
    return '';
}

/**
 * Build the Google Maps "Share review" permalink (3-dot → Share review).
 * Needs the Maps review id (data-review-id / Ci9… token) plus place CID.
 */
function review_google_share_url(string $reviewId): string
{
    $reviewId = trim($reviewId);
    // Maps data-review-id tokens (Ci9…, Chd…, ChZ…, etc.)
    if ($reviewId === '' || !preg_match('/^[A-Za-z0-9_-]{20,}$/', $reviewId)) {
        return '';
    }

    $cfg = [];
    if (function_exists('app_config')) {
        $section = app_config()['google_reviews'] ?? [];
        $cfg = is_array($section) ? $section : [];
    }

    $lat = isset($cfg['lat']) ? (float) $cfg['lat'] : 45.4429942;
    $lng = isset($cfg['lng']) ? (float) $cfg['lng'] : -75.519832;
    $cid = trim((string) ($cfg['place_cid'] ?? '0xfa1edb69119efa85'));
    if ($cid === '') {
        $cid = '0xfa1edb69119efa85';
    }
    if (!str_contains($cid, ':')) {
        $cid = '0x0:' . $cid;
    }

    return sprintf(
        'https://www.google.com/maps/reviews/@%s,%s,17z/data=!3m1!4b1!4m6!14m5!1m4!2m3!1s%s!2m1!1s%s',
        rtrim(rtrim(number_format($lat, 7, '.', ''), '0'), '.') ?: '0',
        rtrim(rtrim(number_format($lng, 7, '.', ''), '0'), '.') ?: '0',
        $reviewId,
        $cid
    );
}

/** Extract Maps review id from external_id or an existing maps/reviews URL. */
function review_google_review_id_from_row(array $item): string
{
    $external = trim((string) ($item['external_id'] ?? ''));
    if (preg_match('/^google:([A-Za-z0-9_-]{20,})$/', $external, $m)) {
        return $m[1];
    }
    if (preg_match('/^[A-Za-z0-9_-]{20,}$/', $external)) {
        return $external;
    }

    $url = trim((string) ($item['review_url'] ?? ''));
    if ($url !== '' && preg_match('/!1s([A-Za-z0-9_-]{20,})/', $url, $m)) {
        return $m[1];
    }

    return '';
}

/** Prefer a proper Share-review permalink when we can derive the Maps review id. */
function review_resolved_url(array $item, string $fallback = ''): string
{
    $reviewId = review_google_review_id_from_row($item);
    if ($reviewId !== '') {
        $share = review_google_share_url($reviewId);
        if ($share !== '') {
            return $share;
        }
    }

    $stored = trim((string) ($item['review_url'] ?? ''));
    if ($stored !== '') {
        return $stored;
    }

    return trim($fallback);
}

function review_format_relative_date(?string $date): string
{
    $date = trim((string) $date);
    if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}/', $date)) {
        return '';
    }
    try {
        $dt = new DateTimeImmutable(substr($date, 0, 10));
    } catch (Throwable) {
        return $date;
    }
    $now = new DateTimeImmutable('today');
    $diffDays = (int) $dt->diff($now)->format('%r%a');
    if ($diffDays < 0) {
        return $dt->format('M j, Y');
    }
    if ($diffDays === 0) {
        return 'Today';
    }
    if ($diffDays === 1) {
        return 'Yesterday';
    }
    if ($diffDays < 7) {
        return $diffDays . ' days ago';
    }
    if ($diffDays < 30) {
        $weeks = (int) floor($diffDays / 7);
        return $weeks === 1 ? '1 week ago' : $weeks . ' weeks ago';
    }
    if ($diffDays < 365) {
        $months = (int) floor($diffDays / 30);
        return $months === 1 ? '1 month ago' : $months . ' months ago';
    }
    $years = (int) floor($diffDays / 365);
    return $years === 1 ? '1 year ago' : $years . ' years ago';
}

function review_author_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $initials !== '' ? $initials : '?';
}

function review_avatar_tone(string $name): string
{
    $tones = ['blue', 'green', 'purple', 'orange', 'teal', 'pink'];
    $idx = abs(crc32(mb_strtolower(trim($name)))) % count($tones);
    return $tones[$idx];
}

function review_stars_html(float $rating, string $class = 'home-review-stars'): string
{
    $full = (int) floor($rating);
    $half = ($rating - $full) >= 0.5;
    $html = '<span class="' . e($class) . '" aria-label="' . e(number_format($rating, 1)) . ' out of 5">';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $full) {
            $state = 'full';
        } elseif ($half && $i === $full + 1) {
            $state = 'half';
        } else {
            $state = 'empty';
        }
        $html .= '<svg class="home-review-star home-review-star--' . $state . '" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">';
        if ($state === 'half') {
            $html .= '<defs><linearGradient id="hrHalf' . $i . '"><stop offset="50%" stop-color="#fbbc04"/><stop offset="50%" stop-color="#dadce0"/></linearGradient></defs>';
            $html .= '<path fill="url(#hrHalf' . $i . ')" d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>';
        } else {
            $fill = $state === 'full' ? '#fbbc04' : '#dadce0';
            $html .= '<path fill="' . $fill . '" d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>';
        }
        $html .= '</svg>';
    }
    $html .= '</span>';
    return $html;
}

function review_google_badge_svg(int $size = 18): string
{
    $size = max(12, min(32, $size));
    return '<svg viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" focusable="false" aria-hidden="true">'
        . '<path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>'
        . '<path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>'
        . '<path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>'
        . '<path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>'
        . '</svg>';
}

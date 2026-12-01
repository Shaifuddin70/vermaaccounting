<?php

declare(strict_types=1);

/**
 * Fetches the newest Google reviews via Places API Place Details (free monthly credit).
 * Google only returns up to ~5 reviews through this endpoint.
 */
final class GoogleReviewsSync
{
    /**
     * @return array{ok: bool, message: string, created?: int, updated?: int, fetched?: int}
     */
    public static function syncFromConfig(?ReviewRepository $repo = null): array
    {
        $config = self::config();
        $apiKey = trim((string) ($config['api_key'] ?? ''));
        $placeId = trim((string) ($config['place_id'] ?? ''));
        if ($apiKey === '' || $placeId === '') {
            return [
                'ok' => false,
                'message' => 'Add google_reviews.api_key and google_reviews.place_id to config.local.php first.',
            ];
        }
        return self::sync($apiKey, $placeId, $repo ?? new ReviewRepository());
    }

    public static function isConfigured(): bool
    {
        $config = self::config();
        return trim((string) ($config['api_key'] ?? '')) !== ''
            && trim((string) ($config['place_id'] ?? '')) !== '';
    }

    /** @return array<string, mixed> */
    public static function config(): array
    {
        $all = function_exists('app_config') ? app_config() : [];
        $section = $all['google_reviews'] ?? [];
        return is_array($section) ? $section : [];
    }

    /**
     * @return array{ok: bool, message: string, created?: int, updated?: int, fetched?: int}
     */
    public static function sync(string $apiKey, string $placeId, ReviewRepository $repo): array
    {
        $url = 'https://maps.googleapis.com/maps/api/place/details/json?' . http_build_query([
            'place_id' => $placeId,
            'fields' => 'name,rating,user_ratings_total,reviews,url',
            'reviews_sort' => 'newest',
            'key' => $apiKey,
        ]);

        $raw = self::httpGet($url);
        if ($raw === null) {
            return ['ok' => false, 'message' => 'Could not reach the Google Places API.'];
        }

        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            return ['ok' => false, 'message' => 'Google Places returned an invalid response.'];
        }

        $status = (string) ($payload['status'] ?? '');
        if ($status !== 'OK' && $status !== 'ZERO_RESULTS') {
            $error = trim((string) ($payload['error_message'] ?? $status));
            return ['ok' => false, 'message' => 'Google Places error: ' . ($error !== '' ? $error : 'unknown')];
        }

        $result = is_array($payload['result'] ?? null) ? $payload['result'] : [];
        $reviews = is_array($result['reviews'] ?? null) ? $result['reviews'] : [];
        $placeUrl = trim((string) ($result['url'] ?? ''));

        $created = 0;
        $updated = 0;
        foreach ($reviews as $review) {
            if (!is_array($review)) {
                continue;
            }
            $mapped = self::mapReview($review, $placeUrl);
            if ($mapped === null) {
                continue;
            }
            $outcome = $repo->upsertFromGoogle($mapped);
            if ($outcome['created']) {
                $created++;
            } else {
                $updated++;
            }
        }

        $fetched = count($reviews);
        if ($fetched === 0) {
            return [
                'ok' => true,
                'message' => 'Google returned no reviews for this Place ID.',
                'created' => 0,
                'updated' => 0,
                'fetched' => 0,
            ];
        }

        return [
            'ok' => true,
            'message' => sprintf(
                'Fetched %d Google review%s (%d new, %d updated). Google Places only returns up to about 5 newest reviews.',
                $fetched,
                $fetched === 1 ? '' : 's',
                $created,
                $updated
            ),
            'created' => $created,
            'updated' => $updated,
            'fetched' => $fetched,
        ];
    }

    /**
     * @param array<string, mixed> $review
     * @return array<string, mixed>|null
     */
    private static function mapReview(array $review, string $placeUrl): ?array
    {
        $author = trim((string) ($review['author_name'] ?? ''));
        $text = trim((string) ($review['text'] ?? ''));
        if ($author === '' || $text === '') {
            return null;
        }

        $authorUrl = trim((string) ($review['author_url'] ?? ''));
        $time = isset($review['time']) ? (int) $review['time'] : 0;
        $externalId = 'google:' . hash('sha256', strtolower($author) . '|' . $time . '|' . mb_substr($text, 0, 80));

        $reviewedAt = null;
        if ($time > 0) {
            $reviewedAt = gmdate('Y-m-d', $time);
        }

        return [
            'author_name' => $author,
            'author_photo_url' => trim((string) ($review['profile_photo_url'] ?? '')) ?: null,
            'rating' => (int) ($review['rating'] ?? 5),
            'review_text' => $text,
            'reviewed_at' => $reviewedAt,
            'review_url' => $authorUrl !== '' ? $authorUrl : ($placeUrl !== '' ? $placeUrl : null),
            'external_id' => $externalId,
            'is_published' => true,
        ];
    }

    private static function httpGet(string $url): ?string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch === false) {
                return null;
            }
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
            ]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if (!is_string($body) || $code >= 400) {
                return null;
            }
            return $body;
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 20,
                'header' => "Accept: application/json\r\n",
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        return is_string($body) ? $body : null;
    }
}

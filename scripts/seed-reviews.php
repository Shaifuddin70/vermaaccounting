<?php
/**
 * Seed reviews from database/seeds/reviews.json into the configured database.
 *
 * Idempotent: matches on external_id (Google reviews) and refreshes content,
 * publish flag, sort order, and review URL. Rows without external_id are
 * inserted only when no identical author/text pair already exists.
 *
 * Usage:
 *   php scripts/seed-reviews.php              # import seed into current DB
 *   php scripts/seed-reviews.php --export     # refresh seed from current DB
 *   php scripts/seed-reviews.php --dry-run    # show what would change
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/bootstrap.php';

$args = array_slice($argv, 1);
$export = in_array('--export', $args, true);
$dryRun = in_array('--dry-run', $args, true);
$seedPath = dirname(__DIR__) . '/database/seeds/reviews.json';

if ($export) {
    exportReviewsSeed($seedPath);
    exit(0);
}

if (!is_file($seedPath)) {
    fwrite(STDERR, "Seed file not found: {$seedPath}\n");
    fwrite(STDERR, "Run: php scripts/seed-reviews.php --export\n");
    exit(1);
}

$raw = file_get_contents($seedPath);
if ($raw === false || trim($raw) === '') {
    fwrite(STDERR, "Seed file is empty: {$seedPath}\n");
    exit(1);
}

$data = json_decode($raw, true);
if (!is_array($data) || !isset($data['reviews']) || !is_array($data['reviews'])) {
    fwrite(STDERR, "Invalid seed JSON (expected { reviews: [...] }): {$seedPath}\n");
    exit(1);
}

/** @var list<array<string, mixed>> $reviews */
$reviews = $data['reviews'];
$repo = new ReviewRepository();
$created = 0;
$updated = 0;
$skipped = 0;

foreach ($reviews as $index => $row) {
    if (!is_array($row)) {
        fwrite(STDERR, 'Skipping invalid row at index ' . $index . "\n");
        $skipped++;
        continue;
    }

    $payload = normalizeReviewSeedRow($row);
    $externalId = (string) ($payload['external_id'] ?? '');

    if ($externalId !== '') {
        $existing = $repo->findByExternalId($externalId);
        if ($existing) {
            if ($dryRun) {
                echo '[dry-run] update external_id=' . $externalId . ' (' . $payload['author_name'] . ")\n";
            } else {
                $repo->update((int) $existing['id'], $payload);
            }
            $updated++;
            continue;
        }
        if ($dryRun) {
            echo '[dry-run] create external_id=' . $externalId . ' (' . $payload['author_name'] . ")\n";
        } else {
            $repo->create($payload);
        }
        $created++;
        continue;
    }

    // Manual rows without external_id: skip if same author + text already present.
    $dup = findReviewByAuthorAndText($payload['author_name'], $payload['review_text']);
    if ($dup) {
        if ($dryRun) {
            echo '[dry-run] skip duplicate manual review (' . $payload['author_name'] . ")\n";
        }
        $skipped++;
        continue;
    }
    if ($dryRun) {
        echo '[dry-run] create manual review (' . $payload['author_name'] . ")\n";
    } else {
        $repo->create($payload);
    }
    $created++;
}

echo ($dryRun ? 'Dry-run complete.' : 'Reviews seeded.') . "\n";
echo '  Created: ' . $created . "\n";
echo '  Updated: ' . $updated . "\n";
echo '  Skipped: ' . $skipped . "\n";
echo '  Seed:    ' . count($reviews) . ' rows from ' . $seedPath . "\n";
echo '  DB now:  ' . $repo->count() . " reviews\n";

/**
 * @param array<string, mixed> $row
 * @return array{
 *   author_name: string,
 *   author_photo_url: ?string,
 *   rating: int,
 *   review_text: string,
 *   reviewed_at: ?string,
 *   review_url: ?string,
 *   source: string,
 *   external_id: ?string,
 *   is_published: int,
 *   sort_order: int
 * }
 */
function normalizeReviewSeedRow(array $row): array
{
    $external = trim((string) ($row['external_id'] ?? ''));
    return [
        'author_name' => trim((string) ($row['author_name'] ?? '')),
        'author_photo_url' => nullableSeedString($row['author_photo_url'] ?? null),
        'rating' => max(1, min(5, (int) ($row['rating'] ?? 5))),
        'review_text' => (string) ($row['review_text'] ?? ''),
        'reviewed_at' => nullableSeedDate($row['reviewed_at'] ?? null),
        'review_url' => nullableSeedString($row['review_url'] ?? null),
        'source' => trim((string) ($row['source'] ?? 'google')) ?: 'google',
        'external_id' => $external === '' ? null : $external,
        'is_published' => !empty($row['is_published']) ? 1 : 0,
        'sort_order' => (int) ($row['sort_order'] ?? 0),
    ];
}

function nullableSeedString(mixed $value): ?string
{
    $trimmed = trim((string) ($value ?? ''));
    return $trimmed === '' ? null : $trimmed;
}

function nullableSeedDate(mixed $value): ?string
{
    $trimmed = trim((string) ($value ?? ''));
    if ($trimmed === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
        return null;
    }
    return $trimmed;
}

function findReviewByAuthorAndText(string $author, string $text): ?array
{
    $stmt = Database::instance()->pdo()->prepare(
        'SELECT * FROM reviews WHERE author_name = ? AND review_text = ? LIMIT 1'
    );
    $stmt->execute([$author, $text]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function exportReviewsSeed(string $seedPath): void
{
    $pdo = Database::instance()->pdo();
    $rows = $pdo->query('
        SELECT author_name, author_photo_url, rating, review_text, reviewed_at, review_url,
               source, external_id, is_published, sort_order
        FROM reviews
        ORDER BY sort_order ASC, reviewed_at DESC, id ASC
    ')->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$row) {
        $row['rating'] = (int) $row['rating'];
        $row['is_published'] = (int) $row['is_published'];
        $row['sort_order'] = (int) $row['sort_order'];
        foreach (['author_photo_url', 'reviewed_at', 'review_url', 'external_id'] as $key) {
            if (($row[$key] ?? '') === '') {
                $row[$key] = null;
            }
        }
    }
    unset($row);

    $dir = dirname($seedPath);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Unable to create seed directory: ' . $dir);
    }

    $payload = [
        'generated_at' => gmdate('c'),
        'source' => 'export from configured database via scripts/seed-reviews.php --export',
        'count' => count($rows),
        'reviews' => $rows,
    ];
    $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('Failed to encode reviews seed JSON.');
    }
    file_put_contents($seedPath, $json . "\n");
    echo "Exported " . count($rows) . " reviews to {$seedPath}\n";
}

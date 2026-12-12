<?php

declare(strict_types=1);

final class ReviewRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::instance()->pdo();
    }

    public function count(?string $search = null, ?bool $publishedOnly = null): int
    {
        [$where, $params] = $this->filterClause($search, $publishedOnly);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM reviews' . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** @return list<array<string, mixed>> */
    public function all(?string $search = null, ?bool $publishedOnly = null, int $limit = 200, int $offset = 0): array
    {
        $limit = max(1, min(500, $limit));
        $offset = max(0, $offset);
        [$where, $params] = $this->filterClause($search, $publishedOnly);
        $stmt = $this->db->prepare('
            SELECT * FROM reviews
            ' . $where . '
            ORDER BY sort_order ASC, reviewed_at DESC, id DESC
            LIMIT ' . $limit . ' OFFSET ' . $offset
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function publishedForHome(int $limit = 12): array
    {
        // Homepage carousel only — full catalog stays on /reviews.
        return $this->all(null, true, max(1, min(24, $limit)), 0);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM reviews WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByExternalId(string $externalId): ?array
    {
        $externalId = trim($externalId);
        if ($externalId === '') {
            return null;
        }
        $stmt = $this->db->prepare('SELECT * FROM reviews WHERE external_id = ?');
        $stmt->execute([$externalId]);
        return $stmt->fetch() ?: null;
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        $now = now_iso();
        $stmt = $this->db->prepare('
            INSERT INTO reviews (
                author_name, author_photo_url, rating, review_text, reviewed_at, review_url,
                source, external_id, is_published, sort_order, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            (string) ($data['author_name'] ?? ''),
            $this->nullableString($data['author_photo_url'] ?? null),
            $this->clampRating($data['rating'] ?? 5),
            (string) ($data['review_text'] ?? ''),
            $this->nullableDate($data['reviewed_at'] ?? null),
            $this->nullableString($data['review_url'] ?? null),
            (string) ($data['source'] ?? 'manual'),
            $this->nullableString($data['external_id'] ?? null),
            !empty($data['is_published']) ? 1 : 0,
            (int) ($data['sort_order'] ?? 0),
            $now,
            $now,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        $fields = [];
        $params = [];
        $allowed = [
            'author_name',
            'author_photo_url',
            'rating',
            'review_text',
            'reviewed_at',
            'review_url',
            'source',
            'external_id',
            'is_published',
            'sort_order',
        ];
        foreach ($allowed as $key) {
            if (!array_key_exists($key, $data)) {
                continue;
            }
            $fields[] = $key . ' = ?';
            if ($key === 'rating') {
                $params[] = $this->clampRating($data[$key]);
            } elseif ($key === 'is_published') {
                $params[] = !empty($data[$key]) ? 1 : 0;
            } elseif ($key === 'sort_order') {
                $params[] = (int) $data[$key];
            } elseif ($key === 'author_photo_url' || $key === 'external_id' || $key === 'review_url') {
                $params[] = $this->nullableString($data[$key]);
            } elseif ($key === 'reviewed_at') {
                $params[] = $this->nullableDate($data[$key]);
            } else {
                $params[] = (string) $data[$key];
            }
        }
        if ($fields === []) {
            return;
        }
        $fields[] = 'updated_at = ?';
        $params[] = now_iso();
        $params[] = $id;
        $stmt = $this->db->prepare('UPDATE reviews SET ' . implode(', ', $fields) . ' WHERE id = ?');
        $stmt->execute($params);
    }

    /**
     * Insert or update a Google-synced review by external_id.
     *
     * @param array<string, mixed> $data
     * @return array{id: int, created: bool}
     */
    public function upsertFromGoogle(array $data): array
    {
        $externalId = trim((string) ($data['external_id'] ?? ''));
        if ($externalId === '') {
            throw new InvalidArgumentException('external_id is required for Google upsert.');
        }
        $existing = $this->findByExternalId($externalId);
        $payload = [
            'author_name' => (string) ($data['author_name'] ?? ''),
            'author_photo_url' => $data['author_photo_url'] ?? null,
            'rating' => $data['rating'] ?? 5,
            'review_text' => (string) ($data['review_text'] ?? ''),
            'reviewed_at' => $data['reviewed_at'] ?? null,
            'review_url' => $data['review_url'] ?? null,
            'source' => 'google',
            'external_id' => $externalId,
        ];
        if ($existing) {
            // Keep local publish/sort choices; refresh Google content + link.
            $this->update((int) $existing['id'], $payload);
            return ['id' => (int) $existing['id'], 'created' => false];
        }
        $payload['is_published'] = array_key_exists('is_published', $data) ? !empty($data['is_published']) : true;
        $payload['sort_order'] = (int) ($data['sort_order'] ?? $this->nextSortOrder());
        $id = $this->create($payload);
        return ['id' => $id, 'created' => true];
    }

    public function setPublished(int $id, bool $published): void
    {
        $this->update($id, ['is_published' => $published]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM reviews WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function nextSortOrder(): int
    {
        $max = (int) $this->db->query('SELECT COALESCE(MAX(sort_order), 0) FROM reviews')->fetchColumn();
        return $max + 10;
    }

    public function averageRating(?bool $publishedOnly = true): float
    {
        [$where, $params] = $this->filterClause(null, $publishedOnly);
        $stmt = $this->db->prepare('SELECT AVG(rating) FROM reviews' . $where);
        $stmt->execute($params);
        return round((float) $stmt->fetchColumn(), 1);
    }

    /** @return array{0: string, 1: list<mixed>} */
    private function filterClause(?string $search, ?bool $publishedOnly): array
    {
        $parts = [];
        $params = [];
        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $parts[] = '(author_name LIKE ? OR review_text LIKE ?)';
            $params[] = $like;
            $params[] = $like;
        }
        if ($publishedOnly === true) {
            $parts[] = 'is_published = 1';
        } elseif ($publishedOnly === false) {
            $parts[] = 'is_published = 0';
        }
        $where = $parts === [] ? '' : (' WHERE ' . implode(' AND ', $parts));
        return [$where, $params];
    }

    private function clampRating(mixed $rating): int
    {
        return max(1, min(5, (int) $rating));
    }

    private function nullableString(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));
        return $trimmed === '' ? null : $trimmed;
    }

    private function nullableDate(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));
        if ($trimmed === '') {
            return null;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            return null;
        }
        return $trimmed;
    }
}

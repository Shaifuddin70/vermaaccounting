<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/bootstrap.php';
Auth::requireLogin();
Auth::requireCapability('reviews.manage');

if (partner_user_id() !== null) {
    $_SESSION['flash_error'] = 'This area is only available to admins.';
    header('Location: /admin/');
    exit;
}

$repo = new ReviewRepository();

$search = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? 'all');
$publishedOnly = null;
if ($status === 'published') {
    $publishedOnly = true;
} elseif ($status === 'draft') {
    $publishedOnly = false;
}

$page = pagination_page_from_request();
$perPage = pagination_per_page_from_request();
$total = $repo->count($search !== '' ? $search : null, $publishedOnly);
$pagination = pagination_meta($total, $page, $perPage);
$reviews = $repo->all($search !== '' ? $search : null, $publishedOnly, $pagination['per_page'], $pagination['offset']);

$paginationQuery = [];
if ($search !== '') {
    $paginationQuery['q'] = $search;
}
if ($status !== 'all') {
    $paginationQuery['status'] = $status;
}
$paginationUrl = fn (int $p) => pagination_url('/admin/reviews', $paginationQuery, $p, $pagination['per_page']);

$csrf = Auth::csrfToken();
$googleConfigured = GoogleReviewsSync::isConfigured();
$pageTitle = 'Reviews';
$activeNav = 'reviews';
require __DIR__ . '/includes/layout-start.php';
?>
<div class="admin-header">
  <h1>Reviews</h1>
  <div class="admin-header-actions">
    <?php if ($googleConfigured): ?>
      <form method="post" action="/admin/review-action" class="inline-form">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <button type="submit" name="action" value="sync_google" class="admin-btn admin-btn-secondary">Fetch from Google</button>
      </form>
    <?php else: ?>
      <span class="admin-field-hint" title="Add google_reviews.api_key and place_id in config.local.php">Google sync not configured</span>
    <?php endif; ?>
    <a href="/admin/review-edit" class="admin-btn admin-btn-primary">+ Add review</a>
  </div>
</div>

<?php if (!$googleConfigured): ?>
  <div class="admin-alert admin-alert-info">
    To auto-fetch reviews, add a free Google Places API key and Place ID under <code>google_reviews</code> in <code>config.local.php</code>, then use <strong>Fetch from Google</strong>. Google only returns about 5 newest reviews through this free API.
  </div>
<?php endif; ?>

<div class="admin-card clients-filters-card">
  <form method="get" action="/admin/reviews" class="clients-filter-form">
    <?php if ($pagination['per_page'] !== pagination_default_per_page()): ?>
      <input type="hidden" name="per_page" value="<?= (int) $pagination['per_page'] ?>">
    <?php endif; ?>
    <div class="admin-field clients-filter-field clients-filter-field--search">
      <label for="reviews-search">Search</label>
      <input type="search" id="reviews-search" name="q" value="<?= e($search) ?>" placeholder="Author or review text…">
    </div>
    <div class="admin-field clients-filter-field">
      <label for="reviews-status">Status</label>
      <select id="reviews-status" name="status">
        <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All</option>
        <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Published</option>
        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Unpublished</option>
      </select>
    </div>
    <div class="clients-filter-actions">
      <button type="submit" class="admin-btn admin-btn-secondary">Filter</button>
      <?php if ($search !== '' || $status !== 'all'): ?>
        <a href="/admin/reviews" class="admin-btn admin-btn-secondary">Clear</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="admin-card">
  <?php if (!$reviews): ?>
    <div class="admin-empty-state">
      <h2 class="admin-empty-state-title">No reviews yet</h2>
      <p class="admin-empty-state-text">Add Google-style reviews to show on the homepage carousel.</p>
      <a href="/admin/review-edit" class="admin-btn admin-btn-primary">Add review</a>
    </div>
  <?php else: ?>
    <?php $paginationShow = 'per_page'; require __DIR__ . '/includes/pagination.php'; ?>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Author</th>
            <th>Rating</th>
            <th>Review</th>
            <th>Date</th>
            <th>Status</th>
            <th>Sort</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($reviews as $review): ?>
            <?php
              $text = (string) ($review['review_text'] ?? '');
              $snippet = strlen($text) > 100 ? substr($text, 0, 97) . '…' : $text;
              $stars = (int) ($review['rating'] ?? 0);
            ?>
            <tr>
              <td>
                <a href="/admin/review-edit?id=<?= (int) $review['id'] ?>">
                  <strong><?= e((string) $review['author_name']) ?></strong>
                </a>
                <?php if (($review['source'] ?? 'manual') !== 'manual'): ?>
                  <div class="admin-field-hint" style="margin-top:0.25rem;"><?= e((string) $review['source']) ?></div>
                <?php endif; ?>
              </td>
              <td aria-label="<?= $stars ?> out of 5"><?= e(str_repeat('★', $stars) . str_repeat('☆', max(0, 5 - $stars))) ?></td>
              <td><?= e($snippet) ?></td>
              <td><?= e((string) ($review['reviewed_at'] ?? '—')) ?></td>
              <td>
                <?php if (!empty($review['is_published'])): ?>
                  <span class="admin-badge admin-badge-success">Published</span>
                <?php else: ?>
                  <span class="admin-badge">Unpublished</span>
                <?php endif; ?>
              </td>
              <td><?= (int) ($review['sort_order'] ?? 0) ?></td>
              <td class="admin-table-actions">
                <a href="/admin/review-edit?id=<?= (int) $review['id'] ?>" class="admin-btn admin-btn-secondary admin-btn-sm">Edit</a>
                <?php
                  $adminReviewLink = function_exists('review_resolved_url')
                      ? review_resolved_url($review)
                      : trim((string) ($review['review_url'] ?? ''));
                ?>
                <?php if ($adminReviewLink !== ''): ?>
                  <a href="<?= e($adminReviewLink) ?>" class="admin-btn admin-btn-secondary admin-btn-sm" target="_blank" rel="noopener noreferrer">Google</a>
                <?php endif; ?>
                <form method="post" action="/admin/review-action" class="inline-form">
                  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int) $review['id'] ?>">
                  <button type="submit" name="action" value="toggle" class="admin-btn admin-btn-secondary admin-btn-sm">
                    <?= !empty($review['is_published']) ? 'Unpublish' : 'Publish' ?>
                  </button>
                </form>
                <form method="post" action="/admin/review-action" class="inline-form" onsubmit="return confirm('Delete this review?');">
                  <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int) $review['id'] ?>">
                  <button type="submit" name="action" value="delete" class="admin-btn admin-btn-secondary admin-btn-sm">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php $paginationShow = 'nav'; require __DIR__ . '/includes/pagination.php'; ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/layout-end.php'; ?>

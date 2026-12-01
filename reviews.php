<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';

$repo = new ReviewRepository();
$total = $repo->count(null, true);
$perPage = 24;
$page = max(1, (int) ($_GET['page'] ?? 1));
$totalPages = max(1, (int) ceil($total / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;
$reviews = $total > 0 ? $repo->all(null, true, $perPage, $offset) : [];
$avgRating = $total > 0 ? $repo->averageRating(true) : 0.0;
$googleUrl = review_google_business_url();

$pageTitle = 'Client Reviews';
$seoTitle = 'Client Reviews | Verma Accounting Google Reviews';
$seoDescription = $total > 0
    ? 'Read ' . $total . ' Google reviews for Verma Accounting in Ottawa. See what clients say about our bookkeeping, tax, and payroll services.'
    : 'Read Google reviews for Verma Accounting in Ottawa. See what clients say about our bookkeeping, tax, and payroll services.';
$breadcrumbTitle = 'Reviews';
if ($page > 1) {
    $seoCanonicalPath = '/reviews?page=' . $page;
}

include __DIR__ . '/components/header.php';
?>
<main class="main-content">
  <section class="page-header">
    <div class="container">
      <h1>Client Reviews</h1>
      <p>Real Google reviews from individuals and businesses who work with Verma Accounting.</p>
    </div>
  </section>

  <section class="reviews-page-section">
    <div class="container">
      <div class="reviews-page-summary widget-container">
        <div class="home-reviews-brand">
          <span class="home-reviews-google-mark" aria-hidden="true">
            <?= review_google_badge_svg(28) ?>
          </span>
          <div class="home-reviews-summary">
            <div class="home-reviews-summary-title">Google Reviews</div>
            <div class="home-reviews-summary-meta">
              <?php if ($total > 0): ?>
                <strong><?= e(number_format($avgRating, 1)) ?></strong>
                <?= review_stars_html($avgRating, 'home-review-stars home-review-stars--header') ?>
                <span class="home-reviews-count"><?= (int) $total ?> review<?= $total === 1 ? '' : 's' ?></span>
              <?php else: ?>
                <span class="home-reviews-count">No published reviews yet</span>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div class="reviews-page-summary-actions">
          <?php if ($googleUrl !== ''): ?>
            <a class="home-reviews-write-link" href="<?= e($googleUrl) ?>" target="_blank" rel="noopener noreferrer">
              Review us on Google
            </a>
          <?php endif; ?>
          <a class="home-reviews-write-link" href="/about">About us</a>
        </div>
      </div>

      <?php if ($reviews === []): ?>
        <div class="reviews-page-empty">
          <p>Reviews will appear here once they are published.</p>
        </div>
      <?php else: ?>
        <div class="reviews-page-grid" data-home-reviews>
          <?php foreach ($reviews as $item): ?>
            <?php
              $previewLength = 220;
              $expandable = true;
              require __DIR__ . '/components/review-card.php';
            ?>
          <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
          <nav class="reviews-page-pagination" aria-label="Review pages">
            <?php if ($page > 1): ?>
              <a href="<?= $page - 1 === 1 ? '/reviews' : '/reviews?page=' . ($page - 1) ?>" class="cta-button secondary" rel="prev">← Previous</a>
            <?php endif; ?>
            <span class="reviews-page-pagination-pages">
              <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php if ($p === $page): ?>
                  <span class="reviews-page-pagination-current" aria-current="page"><?= $p ?></span>
                <?php else: ?>
                  <a href="<?= $p === 1 ? '/reviews' : '/reviews?page=' . $p ?>" class="reviews-page-pagination-num"><?= $p ?></a>
                <?php endif; ?>
              <?php endfor; ?>
            </span>
            <?php if ($page < $totalPages): ?>
              <a href="/reviews?page=<?= $page + 1 ?>" class="cta-button secondary" rel="next">Next →</a>
            <?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </section>
</main>
<script src="<?= e(asset_versioned('components/js/home-reviews.js')) ?>" defer></script>
<?php include __DIR__ . '/components/footer.php'; ?>

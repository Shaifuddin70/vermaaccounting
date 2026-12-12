<?php
declare(strict_types=1);

if (!class_exists('ReviewRepository')) {
    require_once __DIR__ . '/../lib/bootstrap.php';
}

$reviewRepo = new ReviewRepository();
// Keep the homepage light: a small carousel sample, with the full set on /reviews.
$homeReviews = $reviewRepo->publishedForHome(12);
if ($homeReviews === []) {
    return;
}

$reviewCount = $reviewRepo->count(null, true);
$avgRating = $reviewRepo->averageRating(true);
$googleUrl = review_google_business_url();
?>
<section class="home-reviews-section py-5" aria-labelledby="home-reviews-heading">
  <div class="container">
    <div class="section-header scroll-animate">
      <h2 id="home-reviews-heading">What Our Clients Say</h2>
      <p class="section-subtitle">Real Google reviews from businesses and individuals across Ottawa and beyond.</p>
    </div>
    <div class="home-reviews-widget scroll-animate-left" data-home-reviews>
      <div class="home-reviews-header">
        <div class="home-reviews-brand">
          <span class="home-reviews-google-mark" aria-hidden="true">
            <?= review_google_badge_svg(28) ?>
          </span>
          <div class="home-reviews-summary">
            <div class="home-reviews-summary-title">Google Reviews</div>
            <div class="home-reviews-summary-meta">
              <strong><?= e(number_format($avgRating, 1)) ?></strong>
              <?= review_stars_html($avgRating, 'home-review-stars home-review-stars--header') ?>
              <span class="home-reviews-count"><?= (int) $reviewCount ?> review<?= $reviewCount === 1 ? '' : 's' ?></span>
            </div>
          </div>
        </div>
        <div class="home-reviews-header-actions">
          <?php if ($googleUrl !== ''): ?>
            <a class="home-reviews-write-link" href="<?= e($googleUrl) ?>" target="_blank" rel="noopener noreferrer">
              Review us on Google
            </a>
          <?php endif; ?>
        </div>
      </div>

      <div class="home-reviews-carousel">
        <button type="button" class="home-reviews-nav home-reviews-nav--prev" data-reviews-prev aria-label="Previous reviews">
          <i class="fas fa-chevron-left" aria-hidden="true"></i>
        </button>
        <div class="home-reviews-track-wrap">
          <div class="home-reviews-track" data-reviews-track>
            <?php foreach ($homeReviews as $item): ?>
              <?php
                $previewLength = 160;
                $expandable = true;
                require __DIR__ . '/review-card.php';
              ?>
            <?php endforeach; ?>
          </div>
        </div>
        <button type="button" class="home-reviews-nav home-reviews-nav--next" data-reviews-next aria-label="Next reviews">
          <i class="fas fa-chevron-right" aria-hidden="true"></i>
        </button>
      </div>

      <div class="home-reviews-footer-link">
        <a href="/reviews">See all <?= (int) $reviewCount ?> reviews <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <span class="home-reviews-footer-sep" aria-hidden="true">·</span>
        <a href="/contact">Request a quote</a>
      </div>
    </div>
  </div>
</section>
<script src="<?= e(asset_versioned('components/js/home-reviews.js')) ?>" defer></script>

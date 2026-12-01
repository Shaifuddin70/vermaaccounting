<?php
declare(strict_types=1);

/** @var array<string, mixed> $item */
/** @var string $googleUrl */
/** @var int $previewLength */
/** @var bool $expandable */

$previewLength = $previewLength ?? 160;
$expandable = $expandable ?? true;
$googleUrl = $googleUrl ?? '';

$name = (string) ($item['author_name'] ?? '');
$photo = trim((string) ($item['author_photo_url'] ?? ''));
$rating = (int) ($item['rating'] ?? 5);
$text = (string) ($item['review_text'] ?? '');
$reviewLink = review_resolved_url($item, $googleUrl);
$when = review_format_relative_date(isset($item['reviewed_at']) ? (string) $item['reviewed_at'] : null);
$long = $expandable && mb_strlen($text) > $previewLength;
$preview = $long ? rtrim(mb_substr($text, 0, $previewLength)) . '…' : $text;
$initials = review_author_initials($name);
$tone = review_avatar_tone($name);
$googleBadge = review_google_badge_svg(18);
?>
<article class="home-review-card">
  <div class="home-review-card-top">
    <div class="home-review-author">
      <?php if ($photo !== ''): ?>
        <img
          class="home-review-avatar"
          src="<?= e($photo) ?>"
          alt=""
          width="48"
          height="48"
          loading="lazy"
          decoding="async"
          referrerpolicy="no-referrer"
          data-initials="<?= e($initials) ?>"
          data-tone="<?= e($tone) ?>"
          data-review-avatar
        >
      <?php else: ?>
        <span class="home-review-avatar home-review-avatar--initials home-review-avatar--<?= e($tone) ?>" aria-hidden="true"><?= e($initials) ?></span>
      <?php endif; ?>
      <div class="home-review-author-meta">
        <?php if ($reviewLink !== ''): ?>
          <a class="home-review-name" href="<?= e($reviewLink) ?>" target="_blank" rel="noopener noreferrer"><?= e($name) ?></a>
        <?php else: ?>
          <div class="home-review-name"><?= e($name) ?></div>
        <?php endif; ?>
        <?php if ($when !== ''): ?>
          <div class="home-review-date"><?= e($when) ?></div>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($reviewLink !== ''): ?>
      <a class="home-review-google-badge" href="<?= e($reviewLink) ?>" target="_blank" rel="noopener noreferrer" aria-label="Open <?= e($name) ?>’s Google review">
        <?= $googleBadge ?>
      </a>
    <?php else: ?>
      <span class="home-review-google-badge" aria-hidden="true"><?= $googleBadge ?></span>
    <?php endif; ?>
  </div>
  <div class="home-review-rating-row">
    <?= review_stars_html((float) $rating) ?>
  </div>
  <div class="home-review-body">
    <p class="home-review-text" data-full-text="<?= e($text) ?>" data-preview-text="<?= e($preview) ?>">
      <?= e($preview) ?>
    </p>
    <?php if ($long): ?>
      <button type="button" class="home-review-more" data-review-more aria-haspopup="dialog">Read more</button>
    <?php endif; ?>
  </div>
  <?php if ($reviewLink !== ''): ?>
    <a class="home-review-open" href="<?= e($reviewLink) ?>" target="_blank" rel="noopener noreferrer">
      View on Google
      <svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path fill="currentColor" d="M14 3h7v7h-2V6.41l-9.29 9.3-1.42-1.42 9.3-9.29H14V3zM5 5h6v2H7v10h10v-4h2v6H5V5z"/></svg>
    </a>
  <?php endif; ?>
</article>

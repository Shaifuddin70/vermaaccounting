<?php
/** @var array $page */
$h1 = trim((string) ($page['h1'] ?? '')) ?: (string) ($page['title'] ?? '');
$excerpt = trim((string) ($page['excerpt'] ?? ''));
$heroUrl = trim((string) ($page['featured_image_url'] ?? '')) ?: '/images/industries/hero.jpg';
$heroAlt = trim((string) ($page['featured_alt'] ?? ''));
$body = (string) ($page['body_html'] ?? '');
$body = (string) preg_replace('#<figure[^>]*recovery-inline-image[^>]*>\s*</figure>#i', '', $body);
$body = (string) preg_replace('#^\s*<div[^>]*class="[^"]*industry-cms[^"]*"[^>]*>#i', '', $body, 1);
$body = (string) preg_replace('#</div>\s*$#i', '', $body, 1);
$body = (string) preg_replace('#^\s*<div[^>]*class="[^"]*container[^"]*"[^>]*>#i', '', $body, 1);
$body = (string) preg_replace('#</div>\s*$#i', '', $body, 1);
?>
<link rel="stylesheet" href="<?= e(asset_versioned('css/industries.css')) ?>">
<main class="main-content industries-page industry-detail-page" id="main">
  <section class="industries-hero industry-detail-hero" aria-label="<?= e($h1) ?>">
    <div class="industries-hero-media" aria-hidden="true">
      <img src="<?= e($heroUrl) ?>" alt="<?= e($heroAlt) ?>" width="1600" height="900" loading="eager" fetchpriority="high" decoding="async">
    </div>
    <div class="industries-hero-shade" aria-hidden="true"></div>
    <div class="container industries-hero-inner">
      <p class="industries-hero-brand">Verma Accounting</p>
      <h1><?= e($h1) ?></h1>
      <?php if ($excerpt !== ''): ?>
        <p class="industries-hero-lead"><?= e($excerpt) ?></p>
      <?php endif; ?>
      <div class="industries-hero-cta">
        <a href="<?= e(company_phone_href()) ?>" class="cta-button primary">
          <i class="fas fa-phone" aria-hidden="true"></i>
          Call <?= e(company_phone()) ?>
        </a>
        <a
          class="cta-button secondary"
          href="https://calendly.com/vermaaccounting-info/30min"
          target="_blank"
          rel="noopener"
          data-calendly-url="https://calendly.com/vermaaccounting-info/30min?hide_gdpr_banner=1">
          <i class="fas fa-calendar-alt" aria-hidden="true"></i>
          Book free 30-min consultation
        </a>
      </div>
      <a class="industries-hero-scroll" href="#industry-content">Read more</a>
    </div>
  </section>

  <section class="cta-appointment-section">
    <div class="container">
      <div class="cta-appointment-content">
        <div class="cta-text">
          <span class="cta-prefix">Looking for help with</span>
          <span id="typing-text">your Business?</span>
        </div>
        <div class="cta-action">
          <a
            class="appointment-button"
            href="https://calendly.com/vermaaccounting-info/30min"
            target="_blank"
            rel="noopener"
            data-calendly-url="https://calendly.com/vermaaccounting-info/30min?hide_gdpr_banner=1">
            <i class="fas fa-calendar-alt" aria-hidden="true"></i>
            Book free 30-min consultation
          </a>
        </div>
      </div>
    </div>
  </section>

  <section class="common-section industry-detail-content" id="industry-content">
    <div class="container">
      <div class="industry-cms industry-prose">
        <?= $body ?>
      </div>
    </div>
  </section>

  <?php include __DIR__ . '/static-faqs.php'; ?>

  <section class="common-section text-center industry-detail-footer-cta">
    <div class="container">
      <h2 class="section-title">Ready to talk it through?</h2>
      <p class="industries-intro mx-auto">Tell us what you do and we will map the bookkeeping, payroll, and tax help that fits.</p>
      <div class="cta-buttons">
        <a href="/contact" class="cta-button primary">Get a free consultation</a>
        <a href="/industries" class="cta-button secondary">All industries</a>
      </div>
    </div>
  </section>
</main>

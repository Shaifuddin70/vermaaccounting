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
        <a
          class="cta-button industry-hero-book"
          href="https://calendly.com/vermaaccounting-info/30min"
          target="_blank"
          rel="noopener"
          data-calendly-url="https://calendly.com/vermaaccounting-info/30min?hide_gdpr_banner=1">
          <i class="fas fa-calendar-alt" aria-hidden="true"></i>
          Book a free accounting consultation
        </a>
        <a href="<?= e(company_phone_href()) ?>" class="cta-button primary">
          <i class="fas fa-phone" aria-hidden="true"></i>
          Call <?= e(company_phone()) ?>
        </a>
        <a href="/contact" class="cta-button secondary">Request a quote</a>
      </div>
      <p class="industries-hero-note">Free 30-minute phone consultation. We aim to reply to new enquiries within one business day.</p>
      <a class="industries-hero-scroll" href="#industry-content">See what’s included</a>
    </div>
  </section>

  <section class="cta-appointment-section">
    <div class="container">
      <div class="cta-appointment-content">
        <div class="cta-text">
          <span class="cta-prefix">Ready for a clear scope and quote?</span>
          <span id="typing-text">Bookkeeping?</span>
        </div>
        <div class="cta-action">
          <a
            class="appointment-button"
            href="https://calendly.com/vermaaccounting-info/30min"
            target="_blank"
            rel="noopener"
            data-calendly-url="https://calendly.com/vermaaccounting-info/30min?hide_gdpr_banner=1">
            <i class="fas fa-calendar-alt" aria-hidden="true"></i>
            Book a free accounting consultation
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
      <h2 class="section-title">Ready for a clear scope and quote?</h2>
      <p class="industries-intro mx-auto">Tell us what you need. We’ll confirm what’s included, what you should prepare, and the next step — without a pressure pitch.</p>
      <div class="cta-buttons">
        <a
          class="cta-button primary"
          href="https://calendly.com/vermaaccounting-info/30min"
          target="_blank"
          rel="noopener"
          data-calendly-url="https://calendly.com/vermaaccounting-info/30min?hide_gdpr_banner=1">
          Book a free accounting consultation
        </a>
        <a href="/contact" class="cta-button secondary">Request a quote</a>
        <a href="<?= e(company_phone_href()) ?>" class="cta-button secondary">Call <?= e(company_phone()) ?></a>
      </div>
      <p class="industries-intro mx-auto" style="margin-top:1rem"><a href="/reviews">Read client reviews</a> · Typical enquiry response target: one business day</p>
    </div>
  </section>
</main>

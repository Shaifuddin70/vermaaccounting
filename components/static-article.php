<?php
/** @var array $page */
$h1 = trim((string) ($page['h1'] ?? '')) ?: (string) ($page['title'] ?? '');
$author = trim((string) ($page['author_name'] ?? '')) ?: 'Rishabh Verma';
$featuredUrl = trim((string) ($page['featured_image_url'] ?? ''));
$featuredAlt = trim((string) ($page['featured_alt'] ?? $h1));
$cats = is_array($page['categories'] ?? null) ? $page['categories'] : [];
$tags = is_array($page['tags'] ?? null) ? $page['tags'] : [];
$related = is_array($page['related'] ?? null) ? $page['related'] : [];
$body = (string) ($page['body_html'] ?? '');
// Drop empty recovered image placeholders (broken/missing media).
$body = (string) preg_replace('#<figure[^>]*recovery-inline-image[^>]*>\s*</figure>#i', '', $body);
?>
<main class="main-content cms-main" id="main">
  <article class="blog-post">
    <header class="blog-article-hero">
      <div class="container blog-article-hero-inner">
        <div class="blog-article-hero-grid<?= $featuredUrl !== '' ? '' : ' blog-article-hero-grid--text-only' ?>">
          <div class="blog-article-hero-copy">
            <?php if ($cats !== []): ?>
              <div class="blog-article-tags">
                <?php foreach (array_slice($cats, 0, 3) as $cat): ?>
                  <span class="blog-article-tag"><?= e((string) ($cat['name'] ?? $cat)) ?></span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <h1 class="blog-article-title"><?= e($h1) ?></h1>

            <?php if (trim((string) ($page['excerpt'] ?? '')) !== ''): ?>
              <p class="blog-article-dek"><?= e((string) $page['excerpt']) ?></p>
            <?php endif; ?>

            <div class="blog-article-byline">
              <div class="blog-article-author">
                <img class="blog-article-avatar" src="/images/rishab-verma-lg.jpg" alt="<?= e($author) ?>" width="88" height="88" loading="lazy">
                <div class="blog-article-author-text">
                  <span class="blog-article-author-name"><?= e($author) ?></span>
                  <span class="blog-article-author-role">Verma Accounting</span>
                </div>
              </div>
              <ul class="blog-article-meta" aria-label="Article details">
                <?php if (!empty($page['published_at'])): ?>
                  <li><time datetime="<?= e(substr((string) $page['published_at'], 0, 10)) ?>"><?= e(StaticPage::formatDate((string) $page['published_at'])) ?></time></li>
                <?php endif; ?>
                <?php if (!empty($page['published_at']) && !empty($page['updated_at']) && substr((string) $page['updated_at'], 0, 10) > substr((string) $page['published_at'], 0, 10)): ?>
                  <li>Updated <time datetime="<?= e(substr((string) $page['updated_at'], 0, 10)) ?>"><?= e(StaticPage::formatDate((string) $page['updated_at'])) ?></time></li>
                <?php endif; ?>
                <li><?= e(StaticPage::readingTime($body)) ?></li>
              </ul>
            </div>
          </div>

          <?php if ($featuredUrl !== ''): ?>
            <figure class="cms-featured blog-article-hero-media">
              <img src="<?= e($featuredUrl) ?>" alt="<?= e($featuredAlt) ?>" width="960" height="640" fetchpriority="high">
            </figure>
          <?php endif; ?>
        </div>
      </div>
    </header>

    <div class="blog-post-body-section">
      <div class="container blog-post-shell">
        <div class="blog-post-layout">
          <div class="blog-post-content">
            <div class="blog-post-html cms-body">
              <?= $body ?>
            </div>
            <?php if ($tags !== []): ?>
              <p class="cms-tags">Tags:
                <?php foreach ($tags as $tag): ?>
                  <span class="blog-article-tag"><?= e((string) ($tag['name'] ?? $tag)) ?></span>
                <?php endforeach; ?>
              </p>
            <?php endif; ?>
          </div>
          <aside class="blog-post-aside">
            <div class="blog-aside-card blog-aside-card--cta">
              <span class="blog-aside-eyebrow">Next step</span>
              <h2>Need help with your books or taxes?</h2>
              <p>Tell us what you need and get a clear scope and quote. Free 30-minute consultation.</p>
              <a
                class="cta-button primary"
                href="https://calendly.com/vermaaccounting-info/30min"
                target="_blank"
                rel="noopener"
                data-calendly-url="https://calendly.com/vermaaccounting-info/30min?hide_gdpr_banner=1">Book a free accounting consultation</a>
              <a href="/contact" class="cta-button secondary">Request a quote</a>
              <a href="<?= e(company_phone_href()) ?>" class="cta-button orange"><i class="fas fa-phone" aria-hidden="true"></i> <?= e(company_phone()) ?></a>
            </div>
            <div class="blog-aside-card">
              <span class="blog-aside-eyebrow">Explore</span>
              <h2>More reading</h2>
              <ul class="blog-aside-links">
                <li><a href="/blog">All blog posts</a></li>
                <li><a href="/resources">Tax resources</a></li>
                <li><a href="/services">Our services</a></li>
                <li><a href="/contact">Contact us</a></li>
              </ul>
            </div>
          </aside>
        </div>

        <?php if ($related !== []): ?>
          <section class="blog-related" aria-labelledby="blog-related-title">
            <h2 id="blog-related-title">Related articles</h2>
            <div class="blog-grid">
              <?php foreach ($related as $item): ?>
                <article class="blog-card">
                  <a href="<?= e((string) $item['path']) ?>" class="blog-card-media" tabindex="-1" aria-hidden="true">
                    <?php if (!empty($item['featured_image_url'])): ?>
                      <img src="<?= e((string) $item['featured_image_url']) ?>" alt="" loading="lazy" width="640" height="360">
                    <?php else: ?>
                      <div class="blog-card-media-placeholder"></div>
                    <?php endif; ?>
                  </a>
                  <div class="blog-card-body">
                    <h3 class="blog-card-title"><a href="<?= e((string) $item['path']) ?>"><?= e((string) $item['title']) ?></a></h3>
                    <?php if (trim((string) ($item['excerpt'] ?? '')) !== ''): ?>
                      <p class="blog-card-excerpt"><?= e((string) $item['excerpt']) ?></p>
                    <?php endif; ?>
                    <a href="<?= e((string) $item['path']) ?>" class="blog-card-link">Read article →</a>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>
      </div>
    </div>
  </article>
  <?php include __DIR__ . '/static-faqs.php'; ?>
</main>

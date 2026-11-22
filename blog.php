<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';

$hub = StaticPage::load('hubs/blog');
$all = StaticPage::listBlog();
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
$total = count($all);
$totalPages = max(1, (int) ceil($total / max(1, $perPage)));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;
$slice = array_slice($all, $offset, $perPage);

/** Map catalog row to the shape the blog index markup expects. */
$toCard = static function (array $row): array {
    $cats = $row['categories'] ?? [];
    if ($cats !== [] && is_array($cats[0] ?? null)) {
        $cats = array_map(static fn ($c) => (string) ($c['name'] ?? ''), $cats);
    }
    return [
        'title' => (string) ($row['title'] ?? ''),
        'excerpt' => (string) ($row['excerpt'] ?? ''),
        'featured_image' => (string) ($row['featured_image_url'] ?? ''),
        'author_name' => (string) ($row['author_name'] ?? 'Rishabh Verma'),
        'publish_date' => substr((string) ($row['published_at'] ?? ''), 0, 10),
        'categories' => array_values(array_filter(array_map('strval', $cats))),
        'path' => (string) ($row['path'] ?? ''),
        'content_html' => '', // reading time fallback
    ];
};

$blogs = array_map($toCard, $slice);
$featured = null;
$gridBlogs = $blogs;
if ($page === 1 && $blogs !== []) {
    $featured = array_shift($gridBlogs);
}

$seoTitle = (string) ($hub['seo']['title'] ?? 'Accounting & Tax Blog | Verma Accounting Ontario');
$seoDescription = (string) ($hub['seo']['description'] ?? 'Practical tax, bookkeeping, and accounting guides for Ontario individuals and businesses from Verma Accounting.');
$seoCanonicalPath = '/blog';
if ($page > 1) {
    $seoTitle = 'Accounting & Tax Blog – Page ' . $page . ' | Verma Accounting Ontario';
    $seoDescription = 'Page ' . $page . ' of ' . $totalPages . ': ' . $seoDescription;
    $seoCanonicalPath = '/blog?page=' . $page;
}

$cardUrl = static fn (array $blog): string => (string) ($blog['path'] !== '' ? $blog['path'] : '/blog');

include 'components/header.php';
?>
<main class="main-content">
  <section class="blog-index-hero">
    <div class="container blog-index-hero-inner">
      <div class="blog-index-hero-top">
        <div class="blog-index-hero-copy">
          <span class="blog-article-tag">Insights</span>
          <h1 class="blog-index-title"><?= e((string) (($hub['h1'] ?? '') !== '' ? $hub['h1'] : 'Tax & accounting guides for Ontario')) ?></h1>
          <p class="blog-index-dek">
            <?= e((string) (($hub['excerpt'] ?? '') !== '' ? $hub['excerpt'] : 'Practical tips on bookkeeping, payroll, personal and corporate tax, and growing your business — written by the Verma Accounting team.')) ?>
          </p>
          <div class="blog-index-hero-actions">
            <a href="/contact" class="cta-button primary">Book a consultation</a>
            <a href="/resources" class="cta-button secondary">Tax resources</a>
          </div>
          <?php if ($total > 0): ?>
            <p class="blog-index-count"><?= (int) $total ?> article<?= $total === 1 ? '' : 's' ?> published</p>
          <?php endif; ?>
        </div>

        <?php if ($featured !== null): ?>
          <a href="<?= e($cardUrl($featured)) ?>" class="blog-index-featured">
            <div class="blog-index-featured-media">
              <?php if (!empty($featured['featured_image'])): ?>
                <img
                  src="<?= e((string) $featured['featured_image']) ?>"
                  alt="<?= e((string) $featured['title']) ?>"
                  width="960"
                  height="640"
                  fetchpriority="high">
              <?php else: ?>
                <div class="blog-card-media-placeholder" aria-hidden="true"></div>
              <?php endif; ?>
              <span class="blog-index-featured-badge">Latest</span>
            </div>
            <div class="blog-index-featured-body">
              <?php if (!empty($featured['categories'])): ?>
                <div class="blog-card-cats"><?= e(implode(' · ', array_slice($featured['categories'], 0, 2))) ?></div>
              <?php endif; ?>
              <h2 class="blog-index-featured-title"><?= e((string) $featured['title']) ?></h2>
              <p class="blog-index-featured-excerpt"><?= e((string) ($featured['excerpt'] ?? '')) ?></p>
              <div class="blog-index-featured-meta">
                <img
                  class="blog-article-avatar blog-article-avatar--sm"
                  src="<?= e(asset('images/rishab-verma-lg.jpg')) ?>"
                  alt=""
                  width="64"
                  height="64"
                  loading="lazy">
                <div>
                  <span class="blog-index-featured-author"><?= e((string) (($featured['author_name'] ?? '') !== '' ? $featured['author_name'] : 'Rishabh Verma')) ?></span>
                  <span class="blog-index-featured-sub">
                    <?php if (!empty($featured['publish_date'])): ?>
                      <time datetime="<?= e((string) $featured['publish_date']) ?>"><?= e(StaticPage::formatDate($featured['publish_date'])) ?></time>
                      ·
                    <?php endif; ?>
                    <?= e(StaticPage::readingTime((string) ($featured['excerpt'] ?? ''))) ?>
                  </span>
                </div>
              </div>
            </div>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <section class="blog-index-section">
    <div class="container blog-index-shell">
      <?php if ($blogs === []): ?>
        <div class="blog-index-empty">
          <h2>Coming soon</h2>
          <p>New articles are on the way. Meanwhile, explore our <a href="/resources">resources</a> or <a href="/contact">book a consultation</a>.</p>
        </div>
      <?php else: ?>
        <?php if ($gridBlogs !== []): ?>
          <div class="blog-index-section-head">
            <h2><?= $featured !== null ? 'More articles' : 'All articles' ?></h2>
            <p>Browse guides on tax, bookkeeping, payroll, and business setup.</p>
          </div>
          <div class="blog-grid">
            <?php foreach ($gridBlogs as $blog): ?>
              <article class="blog-card">
                <a href="<?= e($cardUrl($blog)) ?>" class="blog-card-media">
                  <?php if (!empty($blog['featured_image'])): ?>
                    <img src="<?= e((string) $blog['featured_image']) ?>" alt="<?= e((string) $blog['title']) ?>" loading="lazy" width="640" height="360">
                  <?php else: ?>
                    <div class="blog-card-media-placeholder" aria-hidden="true"></div>
                  <?php endif; ?>
                </a>
                <div class="blog-card-body">
                  <div class="blog-card-meta">
                    <?php if (!empty($blog['publish_date'])): ?>
                      <time datetime="<?= e((string) $blog['publish_date']) ?>"><?= e(StaticPage::formatDate($blog['publish_date'])) ?></time>
                    <?php endif; ?>
                    <span><?= e(StaticPage::readingTime((string) ($blog['excerpt'] ?? ''))) ?></span>
                  </div>
                  <?php if (!empty($blog['categories'])): ?>
                    <div class="blog-card-cats"><?= e(implode(' · ', array_slice($blog['categories'], 0, 2))) ?></div>
                  <?php endif; ?>
                  <h2 class="blog-card-title">
                    <a href="<?= e($cardUrl($blog)) ?>"><?= e((string) $blog['title']) ?></a>
                  </h2>
                  <p class="blog-card-excerpt"><?= e((string) ($blog['excerpt'] ?? '')) ?></p>
                  <a href="<?= e($cardUrl($blog)) ?>" class="blog-card-link">Read article →</a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php elseif ($featured !== null): ?>
          <div class="blog-index-section-head">
            <h2>Latest from the blog</h2>
            <p>More guides are on the way.</p>
          </div>
        <?php endif; ?>

        <?php if ($totalPages > 1): ?>
          <nav class="blog-pagination" aria-label="Blog pages">
            <?php if ($page > 1): ?>
              <a href="<?= $page - 1 === 1 ? '/blog' : '/blog?page=' . ($page - 1) ?>" class="cta-button secondary" rel="prev">← Previous</a>
            <?php endif; ?>
            <span class="blog-pagination-pages">
              <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php if ($p === $page): ?>
                  <span class="blog-pagination-current" aria-current="page"><?= $p ?></span>
                <?php else: ?>
                  <a href="<?= $p === 1 ? '/blog' : '/blog?page=' . $p ?>" class="blog-pagination-num"><?= $p ?></a>
                <?php endif; ?>
              <?php endfor; ?>
            </span>
            <?php if ($page < $totalPages): ?>
              <a href="/blog?page=<?= $page + 1 ?>" class="cta-button secondary" rel="next">Next →</a>
            <?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php include 'components/footer.php'; ?>

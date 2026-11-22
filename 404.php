<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';

// Nested URLs can land here when nginx rewrite rules are stale — try static pages once.
if (!defined('VERMA_SKIP_STATIC_DISPATCH')) {
    define('VERMA_SKIP_STATIC_DISPATCH', true);
    if (static_dispatch_request()) {
        exit;
    }
}

http_response_code(404);
$seoTitle = 'Page not found | Verma Accounting';
$seoDescription = 'The page you requested could not be found.';
$seoNoindex = true;
$seoCanonicalPath = '/404';
$pageTitle = 'Page not found';

include __DIR__ . '/components/header.php';
?>
<main class="main-content cms-main cms-not-found-main" id="main">
  <section class="page-header cms-page-header">
    <div class="container">
      <h1>Page not found</h1>
    </div>
  </section>
  <section class="common-section">
    <div class="container cms-body">
      <p>Sorry — that page does not exist or has moved.</p>
      <p><a href="/">Return home</a> · <a href="/contact">Contact us</a> · <a href="/blog">Blog</a></p>
    </div>
  </section>
</main>
<?php include __DIR__ . '/components/footer.php'; ?>

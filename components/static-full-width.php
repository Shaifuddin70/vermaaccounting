<?php
/** @var array $page */
$h1 = trim((string) ($page['h1'] ?? '')) ?: (string) ($page['title'] ?? '');
$body = (string) ($page['body_html'] ?? '');
$body = (string) preg_replace('#<figure[^>]*recovery-inline-image[^>]*>\s*</figure>#i', '', $body);
if (str_contains($body, '{{contact_form}}')) {
    ob_start();
    $includeService = false;
    $withLabels = false;
    include __DIR__ . '/site-inquiry-form.php';
    $body = str_replace('{{contact_form}}', (string) ob_get_clean(), $body);
}
$bodyHasH1 = (bool) preg_match('/<h1\b/i', $body);
?>
<main class="main-content" id="main">
  <?php if (!$bodyHasH1 && $h1 !== ''): ?>
    <section class="page-header">
      <div class="container">
        <h1><?= e($h1) ?></h1>
      </div>
    </section>
  <?php endif; ?>
  <?= $body ?>
  <?php include __DIR__ . '/static-faqs.php'; ?>
</main>

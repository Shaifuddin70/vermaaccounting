<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';

ensure_tax_intake_form();

$repo = new FormRepository();
$form = $repo->findBySlug(tax_intake_form_slug(), true);

if (!$form) {
    // Last resort: any tax-intake row (e.g. race after create) or soft landing.
    $form = $repo->findBySlug(tax_intake_form_slug(), false);
    if ($form && strtolower((string) ($form['status'] ?? '')) !== 'published') {
        $repo->update((int) $form['id'], ['status' => 'published']);
        $form = $repo->findBySlug(tax_intake_form_slug(), true);
    }
}

if (!$form) {
    http_response_code(503);
    $pageTitle = 'File Your Tax Return';
    $seoTitle = 'File Your Tax Return | Verma Accounting';
    $seoDescription = 'Start your personal tax filing with Verma Accounting.';
    $seoNoindex = true;
    include __DIR__ . '/components/header.php';
    echo '<main class="main-content"><div class="container" style="padding:3rem 1rem;max-width:40rem;">'
        . '<h1>Tax intake temporarily unavailable</h1>'
        . '<p>Please try again in a moment, or <a href="/contact">contact us</a> and we&rsquo;ll help you get started.</p>'
        . '<p><a class="cta-button primary" href="/contact">Contact us</a> '
        . '<a class="cta-button secondary" href="/personal-tax">Personal tax services</a></p>'
        . '</div></main>';
    include __DIR__ . '/components/footer.php';
    exit;
}

$schema = $repo->decodeSchema($form);
$pageTitle = 'File Your Tax Return';
$seoTitle = 'File Your Tax Return | Verma Accounting';
$seoDescription = 'Start your personal tax filing with Verma Accounting. Answer a few simple questions about you, your tax situation, income, and deductions — about 15 minutes.';
$seoNoindex = true; // Intake workflow — keep personal-tax marketing page indexable instead

include __DIR__ . '/components/header.php';
?>
<link rel="stylesheet" href="<?= e(asset_versioned('css/custom-form.css')) ?>">
<main class="main-content vf-page doc-submit-page">
  <div class="vf-container">
    <div class="vf-layout">
      <div class="vf-main">
        <div class="vf-card">
          <header class="vf-card-header">
            <a href="<?= e(app_base_url() ?: '/') ?>" class="vf-card-header-logo" aria-label="Verma Accounting home">
              <?= brand_logo_img_html('vf-card-logo-img', 160, 36) ?>
            </a>
            <div class="vf-card-header-text">
              <h1 class="vf-card-title"><?= e($form['title']) ?></h1>
              <p class="vf-card-desc">Just answer a few simple questions and we&rsquo;ll take care of the rest. Takes about 15 minutes.</p>
            </div>
          </header>
          <div class="vf-card-body">
            <?php include __DIR__ . '/components/form-render.php'; ?>
          </div>
        </div>
      </div>

      <aside class="vf-aside">
        <div class="vf-aside-card">
          <div class="vf-aside-badge">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <div>
              <strong>Encrypted &amp; private</strong>
              <span>Your answers and uploads are sent securely and only accessible to our team.</span>
            </div>
          </div>
        </div>

        <div class="vf-aside-card">
          <h2 class="vf-aside-title">What we&rsquo;ll cover</h2>
          <ol class="vf-steps">
            <li class="vf-step">
              <span class="vf-step-num">1</span>
              <span class="vf-step-text"><strong>About you &amp; address</strong><br>Identification, contact, marital status, and province.</span>
            </li>
            <li class="vf-step">
              <span class="vf-step-num">2</span>
              <span class="vf-step-text"><strong>Your tax situation</strong><br>Quick Yes/No questions about income, expenses, and housing.</span>
            </li>
            <li class="vf-step">
              <span class="vf-step-num">3</span>
              <span class="vf-step-text"><strong>Details that apply to you</strong><br>Spouse, dependants, business, rental, RRSP, rent, moving, and more &mdash; only if relevant.</span>
            </li>
            <li class="vf-step">
              <span class="vf-step-num">4</span>
              <span class="vf-step-text"><strong>Documents &amp; sign</strong><br>Upload your slips and receipts, then sign and submit.</span>
            </li>
          </ol>
        </div>

        <div class="vf-aside-help">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
          <span>Already a client? <a href="/submit-documents">Submit tax documents</a> instead.</span>
        </div>
      </aside>
    </div>
  </div>
</main>

<script>
  window.CUSTOM_FORM_SCHEMA = <?= json_encode($schema, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="/components/js/custom-form.js?v=32"></script>
<?php include __DIR__ . '/components/footer.php'; ?>

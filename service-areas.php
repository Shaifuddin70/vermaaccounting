<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';

$requestPath = '/' . trim((string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: ''), '/');
if ($requestPath === '/service-areas') {
    header('Location: /service-area', true, 301);
    exit;
}

$page = StaticPage::load('hubs/service-area') ?? [
    'path' => '/service-area',
    'title' => 'Service Areas',
    'h1' => 'Service Areas',
    'excerpt' => 'We serve clients across Ottawa and Ontario — online anywhere in Canada.',
    'body_html' => '',
    'faqs' => [],
    'seo' => [
        'title' => 'Service Areas | Verma Accounting Ottawa & Ontario',
        'description' => 'Find Verma Accounting service areas across Ottawa and nearby communities. Bookkeeping, payroll, and tax help online across Canada.',
    ],
];

extract(StaticPage::applySeo($page), EXTR_OVERWRITE);
$areas = StaticPage::serviceAreas();
$byRegion = [];
foreach ($areas as $area) {
    $byRegion[$area['region'] !== '' ? $area['region'] : 'Other areas'][] = $area;
}
$searchKey = static function (string $name): string {
    $name = mb_strtolower($name);
    if (class_exists('Normalizer')) {
        $name = (string) preg_replace('/\p{Mn}+/u', '', (string) Normalizer::normalize($name, Normalizer::FORM_D));
    }
    return $name;
};
uksort($byRegion, static fn ($a, $b) => ($a === 'Other areas') <=> ($b === 'Other areas') ?: strcasecmp($a, $b));
$h1 = trim((string) ($page['h1'] ?? '')) ?: 'Service Areas';

include __DIR__ . '/components/header.php';
?>
<main class="main-content cms-main" id="main">
  <section class="common-section">
    <div class="container">
      <h1 class="section-title areas-title"><?= e($h1) ?></h1>
      <?php if (trim(strip_tags((string) ($page['body_html'] ?? ''))) !== ''): ?>
        <div class="cms-body areas-intro"><?= $page['body_html'] ?></div>
      <?php endif; ?>
      <?php if ($areas === []): ?>
        <p class="areas-empty">We serve clients across Ontario and Canada online. <a href="/contact">Contact us</a> to ask about your area.</p>
      <?php else: ?>
        <div class="areas-toolbar">
          <label class="areas-search">
            <i class="fas fa-search" aria-hidden="true"></i>
            <span class="visually-hidden">Find your city</span>
            <input type="search" id="areas-search" placeholder="Find your city…" autocomplete="off">
          </label>
          <p class="areas-count" id="areas-count" aria-live="polite"><?= count($areas) ?> <?= count($areas) === 1 ? 'area' : 'areas' ?></p>
        </div>

        <?php foreach ($byRegion as $region => $list): ?>
          <section class="areas-region" aria-labelledby="region-<?= e(md5($region)) ?>">
            <h2 id="region-<?= e(md5($region)) ?>"><?= e($region) ?></h2>
            <ul class="areas-list">
              <?php foreach ($list as $area): ?>
                <li data-name="<?= e($searchKey($area['name'])) ?>"><a href="<?= e($area['path']) ?>"><i class="fas fa-map-marker-alt" aria-hidden="true"></i> <?= e($area['name']) ?></a></li>
              <?php endforeach; ?>
            </ul>
          </section>
        <?php endforeach; ?>
        <p class="areas-empty" id="areas-none" hidden>No matching city.</p>
        <p class="areas-note"><strong>Don't see your city?</strong> We also work with clients online anywhere in Canada. <a href="/contact">Contact us</a> to ask about your area.</p>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php if ($areas !== []): ?>
<script>
  (function () {
    var input = document.getElementById('areas-search');
    var items = document.querySelectorAll('.areas-list li');
    var regions = document.querySelectorAll('.areas-region');
    var count = document.getElementById('areas-count');
    var none = document.getElementById('areas-none');
    if (!input) return;
    input.addEventListener('input', function () {
      var q = (input.value || '').toLowerCase().trim();
      var shown = 0;
      items.forEach(function (li) {
        var match = !q || (li.getAttribute('data-name') || '').indexOf(q) !== -1;
        li.hidden = !match;
        if (match) shown++;
      });
      regions.forEach(function (section) {
        var any = section.querySelector('.areas-list li:not([hidden])');
        section.hidden = !any;
      });
      if (count) count.textContent = shown + (shown === 1 ? ' area' : ' areas');
      if (none) none.hidden = shown > 0;
    });
  })();
</script>
<?php endif; ?>
<?php include __DIR__ . '/components/footer.php'; ?>

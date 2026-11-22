<?php
/** @var array $page */
$__faqs = $page['faqs'] ?? [];
if (!is_array($__faqs) || $__faqs === []) {
    return;
}
?>
<section class="faq-section common-section cms-faqs" aria-labelledby="cms-faq-title">
  <div class="container">
    <div class="section-header">
      <h2 class="section-title" id="cms-faq-title">Frequently Asked Questions</h2>
    </div>
    <?php foreach ($__faqs as $__faq): ?>
      <div class="faq-item">
        <button type="button" class="faq-question" onclick="toggleFAQ(this)" aria-expanded="false">
          <span><?= e((string) ($__faq['question'] ?? '')) ?></span>
          <i class="fas fa-chevron-down" aria-hidden="true"></i>
        </button>
        <div class="faq-answer">
          <p><?= nl2br(e((string) ($__faq['answer'] ?? ''))) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php
$__faqLd = array_values(array_filter(array_map(static function (array $item): ?array {
    $q = trim((string) ($item['question'] ?? ''));
    $a = trim((string) ($item['answer'] ?? ''));
    if ($q === '' || $a === '') {
        return null;
    }
    return [
        '@type' => 'Question',
        'name' => $q,
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a],
    ];
}, $__faqs)));
if ($__faqLd !== []): ?>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => $__faqLd,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<?php endif; ?>

<?php

declare(strict_types=1);

/**
 * One-shot helper: add cluster “Related guide” notes and fix host canonicals.
 */
$t4Pillar = '/blog/t4-filing-checklist-prepare-review-submit-t4-slips';
$reconPillar = '/blog/bank-reconciliation-checklist-canadian-businesses';

$updates = [
    'pages/blog/t4-filing-timeline.php' => "<p><strong>Related guide:</strong> For the full prepare–review–submit steps, use the <a href=\"{$t4Pillar}\">T4 filing checklist</a>.</p>",
    'pages/blog/how-do-i-meet-the-t4-filing-deadline.php' => "<p><strong>Related guide:</strong> Meeting the deadline is easier with the full <a href=\"{$t4Pillar}\">T4 filing checklist</a>.</p>",
    'pages/blog/t4-filing-process-employer-review-checklist.php' => "<p><strong>Related guide:</strong> Pair this process overview with the detailed <a href=\"{$t4Pillar}\">T4 filing checklist</a>.</p>",
    'pages/blog/t4-filing-checklist-prepare-review-submit-t4-slips.php' => '<p><strong>Also useful:</strong> <a href="/blog/t4-filing-timeline">T4 filing timeline</a> · <a href="/ontario/payroll-services">Ontario payroll services</a></p>',
    'pages/blog/bank-reconciliation-ontario.php' => "<p><strong>Related guide:</strong> Use the practical <a href=\"{$reconPillar}\">bank reconciliation checklist</a> for the control steps.</p>",
    'pages/blog/bank-reconciliation-workflow.php' => "<p><strong>Related guide:</strong> Build the habit with the <a href=\"{$reconPillar}\">bank reconciliation checklist</a>.</p>",
    'pages/blog/how-do-you-use-a-bookkeeping-reconciliation-guide.php' => "<p><strong>Related guide:</strong> Start with the <a href=\"{$reconPillar}\">bank reconciliation checklist</a> before expanding to other accounts.</p>",
    'pages/blog/bookkeeping-reconciliations-guide.php' => "<p><strong>Related guide:</strong> For bank accounts specifically, use the <a href=\"{$reconPillar}\">bank reconciliation checklist</a>.</p>",
    'pages/blog/bank-reconciliation-checklist-canadian-businesses.php' => '<p><strong>Also useful:</strong> <a href="/blog/bookkeeping-reconciliations-guide">Bookkeeping reconciliations guide</a> · <a href="/ottawa/bookkeeping-services">Ottawa bookkeeping services</a></p>',
];

foreach ($updates as $file => $note) {
    if (!is_file($file)) {
        fwrite(STDERR, "Missing {$file}\n");
        continue;
    }
    $raw = file_get_contents($file);
    if ($raw === false) {
        continue;
    }
    if (!str_contains($raw, 'Related guide:') && !str_contains($raw, 'Also useful:')) {
        $replaced = preg_replace(
            "/('body_html' => <<<'HTML'\\n)/",
            '$1' . $note . "\n",
            $raw,
            1,
            $count
        );
        if (!is_string($replaced) || $count < 1) {
            fwrite(STDERR, "Could not insert note in {$file}\n");
            continue;
        }
        $raw = $replaced;
    }
    $raw = preg_replace(
        '#http://vermaaccounting\.host(/blog/[^\'"]+)#',
        'https://vermaaccounting.ca$1',
        $raw
    ) ?? $raw;
    file_put_contents($file, $raw);
    echo "OK {$file}\n";
}

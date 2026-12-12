<?php

declare(strict_types=1);

/**
 * Set the public company address in Site configuration (and invoice defaults stay in code).
 *
 * Usage (production after deploy):
 *   php scripts/set-public-address.php
 */
require_once dirname(__DIR__) . '/lib/bootstrap.php';

$address = [
    'company_street' => 'Vennecy Tsse.',
    'company_city' => 'Ottawa',
    'company_region' => 'ON',
    'company_postal_code' => 'K1W 0N3',
    'company_country' => 'CA',
];

$errors = CmsSiteConfig::save($address, true, 'Set public address to Vennecy Tsse., Ottawa ON K1W 0N3');
if ($errors !== []) {
    fwrite(STDERR, implode("\n", $errors) . "\n");
    exit(1);
}

CmsSiteConfig::resetCache();
echo 'Public address set to: ' . CmsCompany::addressLine() . "\n";

$invoice = invoice_company_settings();
if (($invoice['street'] ?? '') !== 'Vennecy Tsse.' || !str_contains((string) ($invoice['city_line'] ?? ''), 'K1W 0N3')) {
    invoice_save_company_settings([
        'street' => 'Vennecy Tsse.',
        'city_line' => 'Ottawa, ON K1W 0N3',
        'country' => 'Canada',
    ] + $invoice);
    echo "Invoice company address updated.\n";
}

echo "Done. Confirm footer/schema on the live site, then align Google Business Profile to the same address.\n";

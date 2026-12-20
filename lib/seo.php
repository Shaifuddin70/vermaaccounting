<?php

declare(strict_types=1);

/**
 * Per-page SEO title and description (≤60 / ≤160 chars).
 *
 * @return array{title: string, description: string}
 */
function seo_meta_for_path(string $path): array
{
    $path = seo_normalize_path($path);

    $pages = [
        '/' => [
            'title' => 'Ottawa Accounting & Tax Services | Verma Accounting',
            'description' => 'Personal and corporate tax, bookkeeping and payroll for Ottawa and Nepean. Call Verma Accounting at 613-318-6478 or book a free consultation.',
        ],
        '/accounting' => [
            'title' => 'Financial Accounting in Ottawa | Verma Accounting',
            'description' => 'Financial accounting for Ottawa businesses: statements, reporting, and year-end support. Also serving Nepean, Kanata, and nearby communities.',
        ],
        '/bookkeeping' => [
            'title' => 'Bookkeeping Services in Ottawa | Verma Accounting',
            'description' => 'Bookkeeping for Ottawa businesses: reconciliations, monthly reports, and clean books. Serving Nepean, Kanata, Stittsville, and nearby cities.',
        ],
        '/payroll' => [
            'title' => 'Payroll Services in Ottawa | Verma Accounting',
            'description' => 'Payroll for Ottawa employers: pay runs, source deductions, remittances, and T4s. Also serving Nepean, Kanata, Orléans, and nearby cities.',
        ],
        '/personal-tax' => [
            'title' => 'Personal Tax Preparation Ottawa | Verma Accounting',
            'description' => 'Personal tax preparation for Ottawa and Nepean. Clear document checklist, quote request, and free consultation. Sensitive intake stays separate from first contact.',
        ],
        '/corporate-tax' => [
            'title' => 'Corporate Tax Filing in Ottawa | Verma Accounting',
            'description' => 'Corporate tax filing for Ottawa companies: year-end records, T2 preparation, and a clear quote. Serving Nepean, Kanata, and nearby cities.',
        ],
        '/business-registration' => [
            'title' => 'Business Registration in Ottawa | Verma Accounting',
            'description' => 'Business registration help in Ottawa: CRA business number, GST/HST, and payroll accounts. Serving Nepean, Kanata, and nearby communities.',
        ],
        '/loan' => [
            'title' => 'Business Loan Help in Ottawa | Verma Accounting',
            'description' => 'Business loan support for Ottawa companies. We prepare the statements and projections lenders review. Serving Nepean, Kanata, and nearby cities.',
        ],
        '/resources' => [
            'title' => 'Tax & Accounting Resources | Verma Accounting Ontario',
            'description' => 'Free tax tips, key deadlines, and accounting resources for Ontario individuals and businesses from the team at Verma Accounting.',
        ],
        '/blog' => [
            'title' => 'Accounting & Tax Blog | Verma Accounting Ontario',
            'description' => 'Practical tax, bookkeeping, and accounting guides for Ontario individuals and businesses from Verma Accounting.',
        ],
        '/contact' => [
            'title' => 'Contact Verma Accounting | Ontario Tax Accountants',
            'description' => 'Contact Verma Accounting for tax, bookkeeping, and payroll help across Ontario. Call ' . CmsCompany::phone() . ' or email ' . CmsCompany::email() . '.',
        ],
        '/submit-documents' => [
            'title' => 'Submit Tax Documents | Verma Accounting',
            'description' => 'Securely upload personal or business tax documents to Verma Accounting using your customer ID reference number.',
        ],
        '/tax-intake' => [
            'title' => 'File Your Tax Return | Verma Accounting',
            'description' => 'Start your personal tax filing with Verma Accounting. Answer a few simple questions about you, your household, income, and deductions.',
        ],
        '/about' => [
            'title' => 'About Verma Accounting | Ontario Tax Accountants',
            'description' => 'Meet Verma Accounting in Nepean/Ottawa. Bookkeeping, tax, and payroll support for individuals and businesses. Call 613-318-6478.',
        ],
        '/reviews' => [
            'title' => 'Client Reviews | Verma Accounting Google Reviews',
            'description' => 'Read Google reviews for Verma Accounting in Ottawa. See what clients say about our bookkeeping, tax, and payroll services.',
        ],
        '/privacy' => [
            'title' => 'Privacy Policy | Verma Accounting',
            'description' => 'Learn how Verma Accounting collects, uses, and protects personal information for tax, bookkeeping, payroll, and related services in Ontario.',
        ],
        '/terms' => [
            'title' => 'Terms of Service | Verma Accounting',
            'description' => 'The terms that apply when you use the Verma Accounting website, contact us, or book an appointment online.',
        ],
        '/editorial-policy' => [
            'title' => 'Editorial Policy | Verma Accounting',
            'description' => 'How Verma Accounting writes, reviews, sources, and updates the tax and accounting information published on this website.',
        ],
        '/service-area' => [
            'title' => 'Service Areas | Accountants Near You | Verma Accounting',
            'description' => 'Find accounting, bookkeeping, payroll and tax services in your city. See every community Verma Accounting serves across Ontario and Canada.',
        ],
        '/service-areas' => [
            'title' => 'Service Areas | Accountants Near You | Verma Accounting',
            'description' => 'Find accounting, bookkeeping, payroll and tax services in your city. See every community Verma Accounting serves across Ontario and Canada.',
        ],
        '/services' => [
            'title' => 'Our Services in Ottawa | Verma Accounting',
            'description' => 'Accounting, bookkeeping, payroll, personal tax, and corporate tax for Ottawa and nearby cities including Nepean, Kanata, and Orléans.',
        ],
        '/industries' => [
            'title' => 'Industries We Serve | Accounting for Ottawa & Ontario Businesses',
            'description' => 'Industry accounting and bookkeeping for trucking, real estate, construction, restaurants, cleaning, gig workers, retail, and more across Ottawa and Ontario.',
        ],
    ];

    return $pages[$path] ?? $pages['/'];
}

function seo_normalize_path(string $path): string
{
    $path = strtok($path, '?') ?: '/';
    if ($path === '' || $path === false) {
        $path = '/';
    }

    $lower = strtolower($path);
    if ($lower === '/index.php' || $lower === '/index') {
        return '/';
    }
    if (str_ends_with($lower, '.php')) {
        $path = substr($path, 0, -4) ?: '/';
    }

    $path = rtrim($path, '/');
    return $path === '' ? '/' : $path;
}

function seo_site_base_url(): string
{
    if (class_exists('CmsSiteConfig', false)) {
        return CmsSiteConfig::baseUrl();
    }
    if (function_exists('app_config') && function_exists('app_base_url')) {
        $base = app_base_url();
        if ($base !== '') {
            return $base;
        }
    }
    return 'https://vermaaccounting.ca';
}

/**
 * Absolute asset URL for schema/meta images.
 */
function seo_absolute_url(string $pathOrUrl): string
{
    $value = trim($pathOrUrl);
    if ($value === '') {
        return seo_site_base_url() . '/';
    }
    if (preg_match('#^https?://#i', $value)) {
        return $value;
    }
    return seo_site_base_url() . '/' . ltrim($value, '/');
}

/**
 * Catalog of public service pages for ItemList / Service schema.
 *
 * @return list<array{path: string, name: string, serviceType: string}>
 */
function seo_service_catalog(): array
{
    return [
        ['path' => '/accounting', 'name' => 'Accounting Services', 'serviceType' => 'Accounting'],
        ['path' => '/bookkeeping', 'name' => 'Bookkeeping Services', 'serviceType' => 'Bookkeeping'],
        ['path' => '/payroll', 'name' => 'Payroll Services', 'serviceType' => 'Payroll'],
        ['path' => '/personal-tax', 'name' => 'Personal Tax Preparation', 'serviceType' => 'Personal tax preparation'],
        ['path' => '/corporate-tax', 'name' => 'Corporate Tax Filing', 'serviceType' => 'Corporate tax filing'],
        ['path' => '/business-registration', 'name' => 'Business Registration', 'serviceType' => 'Business registration'],
        ['path' => '/loan', 'name' => 'Business Loan Services', 'serviceType' => 'Business financing'],
    ];
}

/**
 * Homepage FAQ pairs used for visible FAQ UI + FAQPage schema.
 *
 * @return list<array{question: string, answer: string}>
 */
function seo_home_faqs(): array
{
    return [
        [
            'question' => 'Do you offer online or remote services?',
            'answer' => 'Yes. With secure cloud systems, we can manage your books, filings, and documents remotely, wherever you are in Canada.',
        ],
        [
            'question' => 'Can you help with both personal and corporate taxes?',
            'answer' => 'Yes. We prepare and file personal and corporate returns in line with CRA rules, and we claim every deduction and credit you qualify for.',
        ],
        [
            'question' => 'Do you assist with business registration?',
            'answer' => 'Yes. We set up CRA business numbers, GST/HST and payroll accounts, and the other steps your business needs to be legally registered and ready to operate.',
        ],
        [
            'question' => 'How do you make sure my filings are accurate?',
            'answer' => 'We double-check every ledger, statement, and return. Our team pairs professional judgment with modern tools and secure systems.',
        ],
        [
            'question' => 'Will I receive ongoing support after filing or setup?',
            'answer' => 'Yes. We send regular updates and insights, and we are here to guide your financial decisions all year.',
        ],
        [
            'question' => 'What makes your bookkeeping different?',
            'answer' => 'We focus on accuracy, clarity, and compliance. Cloud tools give you real-time access to organized records, detailed reports, and audit-ready statements.',
        ],
    ];
}

/**
 * Who last reviewed the homepage content, and when (shown as a byline and in WebPage schema).
 * Update the date whenever the homepage copy is reviewed.
 *
 * @return array{name: string, role: string, date: string, image: string, url: string}
 */
function seo_home_review(): array
{
    return [
        'name' => 'Rishabh Verma',
        'role' => 'tax and accounting professional at Verma Accounting with 7+ years of experience',
        'date' => '2026-11-23',
        'image' => '/images/rishab-verma-lg.jpg',
        'url' => '/about',
    ];
}

/**
 * Build FAQPage JSON-LD from Q&A pairs.
 *
 * @param list<array{question: string, answer: string}> $faqs
 * @return array<string, mixed>|null
 */
function seo_faq_page_schema(array $faqs): ?array
{
    $entities = [];
    foreach ($faqs as $faq) {
        $q = trim((string) ($faq['question'] ?? ''));
        $a = trim((string) ($faq['answer'] ?? ''));
        if ($q === '' || $a === '') {
            continue;
        }
        $entities[] = [
            '@type' => 'Question',
            'name' => $q,
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $a,
            ],
        ];
    }
    if ($entities === []) {
        return null;
    }

    return [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $entities,
    ];
}

/**
 * Page-level structured data for key landing pages.
 *
 * @return array<string, mixed>|null
 */
function seo_page_schema(string $path): ?array
{
    $path = seo_normalize_path($path);
    $base = seo_site_base_url();
    $meta = seo_meta_for_path($path);
    $businessId = $base . '/#business';
    $websiteId = $base . '/#website';

    if ($path === '/') {
        $review = seo_home_review();
        $reviewer = [
            '@type' => 'Person',
            'name' => $review['name'],
            'url' => $base . $review['url'],
            'image' => seo_absolute_url($review['image']),
            'worksFor' => ['@id' => $businessId],
        ];
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            '@id' => $base . '/#webpage',
            'url' => $base . '/',
            'name' => $meta['title'],
            'description' => $meta['description'],
            'inLanguage' => 'en-CA',
            'isPartOf' => ['@id' => $websiteId],
            'about' => ['@id' => $businessId],
            'author' => ['@id' => $businessId],
            'reviewedBy' => $reviewer,
            'lastReviewed' => $review['date'],
            'dateModified' => $review['date'],
            'primaryImageOfPage' => [
                '@type' => 'ImageObject',
                'url' => seo_absolute_url('/images/og-image.jpg'),
                'width' => 1200,
                'height' => 630,
            ],
        ];
    }

    if ($path === '/contact') {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'ContactPage',
            '@id' => $base . '/contact#webpage',
            'url' => $base . '/contact',
            'name' => $meta['title'],
            'description' => $meta['description'],
            'isPartOf' => ['@id' => $websiteId],
            'about' => ['@id' => $businessId],
            'mainEntity' => ['@id' => $businessId],
        ];
    }

    if ($path === '/about') {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'AboutPage',
            '@id' => $base . '/about#webpage',
            'url' => $base . '/about',
            'name' => $meta['title'],
            'description' => $meta['description'],
            'isPartOf' => ['@id' => $websiteId],
            'about' => ['@id' => $businessId],
            'mainEntity' => ['@id' => $businessId],
        ];
    }

    if ($path === '/services') {
        $services = seo_service_catalog();

        return [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            '@id' => $base . '/services#webpage',
            'url' => $base . '/services',
            'name' => $meta['title'],
            'description' => $meta['description'],
            'isPartOf' => ['@id' => $websiteId],
            'about' => ['@id' => $businessId],
            'mainEntity' => [
                '@type' => 'ItemList',
                'itemListElement' => array_map(
                    static fn(array $service, int $index): array => [
                        '@type' => 'ListItem',
                        'position' => $index + 1,
                        'name' => $service['name'],
                        'url' => $base . $service['path'],
                    ],
                    $services,
                    array_keys($services)
                ),
            ],
        ];
    }

    if ($path === '/blog') {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Blog',
            '@id' => $base . '/blog#blog',
            'url' => $base . '/blog',
            'name' => $meta['title'],
            'description' => $meta['description'],
            'publisher' => ['@id' => $businessId],
            'isPartOf' => ['@id' => $websiteId],
        ];
    }

    if ($path === '/resources') {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            '@id' => $base . '/resources#webpage',
            'url' => $base . '/resources',
            'name' => $meta['title'],
            'description' => $meta['description'],
            'isPartOf' => ['@id' => $websiteId],
            'about' => ['@id' => $businessId],
        ];
    }

    if ($path === '/service-area' || $path === '/service-areas') {
        $items = [];
        try {
            foreach ((new CmsContentRepository())->serviceAreas() as $i => $area) {
                $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $area['name'], 'url' => $base . $area['path']];
            }
        } catch (Throwable) {
            $items = [];
        }
        return [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            '@id' => $base . '/service-area#webpage',
            'url' => $base . '/service-area',
            'name' => $meta['title'],
            'description' => $meta['description'],
            'isPartOf' => ['@id' => $websiteId],
            'about' => ['@id' => $businessId],
            'mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => count($items), 'itemListElement' => $items],
        ];
    }

    // Service pages already emit Service + FAQPage JSON-LD in their templates.
    return null;
}

/**
 * Resolve SEO meta for the current request, with optional overrides.
 *
 * @return array{title: string, description: string}
 */
function seo_resolve(?string $path = null, ?string $titleOverride = null, ?string $descriptionOverride = null): array
{
    $path = seo_normalize_path($path ?? ($_SERVER['REQUEST_URI'] ?? '/'));
    $meta = seo_meta_for_path($path);

    if ($titleOverride !== null && $titleOverride !== '') {
        $meta['title'] = $titleOverride;
    }
    if ($descriptionOverride !== null && $descriptionOverride !== '') {
        $meta['description'] = $descriptionOverride;
    }

    return $meta;
}

function seo_website_schema(): array
{
    $base = seo_site_base_url();

    return [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        '@id' => $base . '/#website',
        'url' => $base . '/',
        'name' => 'Verma Accounting & Financial Services',
        'description' => 'Personal tax, corporate tax, bookkeeping, payroll, and business registration services for Ottawa, Nepean, and clients across Canada.',
        'publisher' => ['@id' => $base . '/#business'],
        'inLanguage' => 'en-CA',
    ];
}

function seo_local_business_schema(): array
{
    $base = seo_site_base_url();
    $logo = seo_absolute_url(brand_logo_url());
    $icon = seo_absolute_url('/images/verma-accounting-favicon-512.png');

    $aggregateRating = null;
    try {
        if (class_exists('ReviewRepository')) {
            $repo = new ReviewRepository();
            $count = $repo->count(null, true);
            $avg = $repo->averageRating(true);
            if ($count > 0 && $avg > 0) {
                $aggregateRating = [
                    '@type' => 'AggregateRating',
                    'ratingValue' => round($avg, 1),
                    'bestRating' => 5,
                    'worstRating' => 1,
                    'ratingCount' => $count,
                ];
            }
        }
    } catch (Throwable) {
        $aggregateRating = null;
    }

    return array_filter([
        '@context' => 'https://schema.org',
        '@type' => ['LocalBusiness', 'AccountingService'],
        '@id' => $base . '/#business',
        'name' => 'Verma Accounting & Financial Services',
        'alternateName' => 'Verma Accounting',
        'url' => $base . '/',
        'image' => [$logo, $icon],
        'logo' => $logo,
        'description' => 'Personal tax, corporate tax, bookkeeping, payroll, and business registration services for Ottawa, Nepean, and clients across Canada.',
        'email' => CmsCompany::email(),
        'telephone' => CmsCompany::phoneSchema(),
        'priceRange' => '$$',
        'currenciesAccepted' => 'CAD',
        'paymentAccepted' => 'Cash, Credit Card, Debit Card, Interac e-Transfer',
        'address' => CmsCompany::postalAddressSchema(),
        'aggregateRating' => $aggregateRating,
        'geo' => [
            '@type' => 'GeoCoordinates',
            'latitude' => 45.4429942,
            'longitude' => -75.519832,
        ],
        'contactPoint' => [
            [
                '@type' => 'ContactPoint',
                'telephone' => CmsCompany::phoneSchema(),
                'contactType' => 'customer service',
                'email' => CmsCompany::email(),
                'areaServed' => 'CA-ON',
                'availableLanguage' => ['English'],
                'hoursAvailable' => [
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                    'opens' => '09:00',
                    'closes' => '18:00',
                ],
            ],
        ],
        'areaServed' => [
            [
                '@type' => 'City',
                'name' => 'Nepean',
                'containedInPlace' => [
                    '@type' => 'City',
                    'name' => 'Ottawa',
                ],
            ],
            [
                '@type' => 'City',
                'name' => 'Ottawa',
            ],
            [
                '@type' => 'City',
                'name' => 'Kanata',
            ],
            [
                '@type' => 'City',
                'name' => 'Stittsville',
            ],
            [
                '@type' => 'City',
                'name' => 'Orléans',
            ],
            [
                '@type' => 'City',
                'name' => 'Barrhaven',
            ],
            [
                '@type' => 'City',
                'name' => 'Gloucester',
            ],
            [
                '@type' => 'State',
                'name' => 'Ontario',
            ],
            [
                '@type' => 'Country',
                'name' => 'Canada',
            ],
        ],
        'openingHoursSpecification' => [
            [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                'opens' => '09:00',
                'closes' => '18:00',
            ],
        ],
        'knowsAbout' => [
            'Personal Tax Preparation',
            'Corporate Tax Filing',
            'Bookkeeping',
            'Payroll',
            'Business Registration',
            'Business Loans',
        ],
        'hasOfferCatalog' => [
            '@type' => 'OfferCatalog',
            'name' => 'Accounting and tax services',
            'itemListElement' => array_map(
                static function (array $service) use ($base): array {
                    return [
                        '@type' => 'Offer',
                        'itemOffered' => [
                            '@type' => 'Service',
                            'name' => $service['name'],
                            'url' => $base . $service['path'],
                        ],
                    ];
                },
                seo_service_catalog()
            ),
        ],
        'sameAs' => CmsCompany::sameAs(),
    ]);
}

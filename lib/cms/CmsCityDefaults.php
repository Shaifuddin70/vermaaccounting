<?php

declare(strict_types=1);

/**
 * Default content for city pages. A city page stores only what was typed into it; every empty field
 * (title, H1, summary, SEO title, meta description, body) is filled from these templates when the page
 * is shown, so changing a default updates every city page that has not been customised.
 */
final class CmsCityDefaults
{
    public const SETTING_KEY = 'cms_city_defaults';

    /** Field => label, in editor order. */
    public const FIELDS = [
        'title' => 'Title',
        'h1' => 'Page heading (H1)',
        'excerpt' => 'Summary',
        'seo_title' => 'SEO title',
        'meta_description' => 'Meta description',
        'body_html' => 'Body',
        'faqs' => 'FAQs',
    ];

    public const PLACEHOLDERS = [
        '{city}' => 'City name',
        '{region}' => 'Province / region',
        '{country}' => 'Country',
        '{service}' => 'Primary service (the page\'s own, or the default below)',
        '{phone}' => 'Phone on the page, or the company phone',
        '{phone_link}' => 'tel: link for {phone}, for href="…"',
        '{email}' => 'Email on the page, or the company email',
        '{email_link}' => 'mailto: link for {email}, for href="…"',
        '{site_name}' => 'Site name',
        '{h1}' => 'Page heading (body only)',
        '{summary}' => 'Summary (body only)',
    ];

    private static ?array $cache = null;

    /** @var array<int, array> city rows by content id, per request */
    private static array $cities = [];

    public static function defaults(): array
    {
        return [
            'service' => 'Accounting',
            'title' => 'Accountant in {city}, {region}',
            'h1' => 'Accounting Services in {city}, {region}',
            'excerpt' => '{city} accounting services for small businesses, corporations, self-employed professionals, and families. Bookkeeping, payroll, personal tax, corporate tax, GST/HST, and financial reporting from Verma Accounting.',
            'seo_title' => 'Accounting Services in {city} | Verma Accounting',
            'meta_description' => '{city} accounting for businesses and families: financial reporting, bookkeeping, payroll, GST/HST, personal tax and corporate tax. Free consultation.',
            'body_html' => <<<'HTML'
<section class="common-section">
<div class="container">
<div class="row align-items-center">
<div class="col-lg-6 order-lg-last">
<div class="img-box scroll-animate-right"><img decoding="async" src="/images/rishab-verma-1.jpg" alt="Rishabh Verma providing accounting services in {city}, {region}" width="800" height="600" loading="lazy"></div>
</div>
<div class="col-lg-6">
<h1 class="section-title">{h1}</h1>
<p>{summary}</p>
<p>If you need a clearer picture of cash flow, year-end statements, or a practical plan for CRA deadlines, start with a free consultation. We explain the scope in plain language and give you a quote before work begins.</p>
<div class="cta-buttons left"><a class="cta-button primary" href="/contact">Get Free Consultation</a> <a class="cta-button orange" href="{phone_link}">{phone}</a></div>
<p class="mt-3 mb-0">See the full <a href="/accounting">accounting services</a> overview, or compare options on our <a href="/ottawa/small-business-accountant">Ottawa small business accountant</a> page.</p>
</div>
</div>
</div>
</section>
<section class="cta-appointment-section">
<div class="container">
<div class="cta-appointment-content">
<div class="cta-text"><span class="cta-prefix">Looking for help with</span> <span id="typing-text">Accounting Services in {city}?</span></div>
<div class="cta-action"><a class="appointment-button" href="https://calendly.com/vermaaccounting-info/30min?hide_gdpr_banner=1" target="_blank" rel="noopener noreferrer">Book an Appointment</a></div>
</div>
</div>
</section>
<section class="common-section">
<div class="container">
<div class="row align-items-center">
<div class="col-lg-6">
<div class="img-box scroll-animate-left"><img decoding="async" src="/images/financial-accounting.jpg" alt="Financial accounting and reporting for {city} businesses" width="800" height="600" loading="lazy"></div>
</div>
<div class="col-lg-6">
<h2 class="section-title">{city} accounting built around usable financial records</h2>
<p>Accounting is more than a year-end tax return. {city} businesses need current books, reconciled bank accounts, and statements that show income, expenses, assets, and liabilities. We help you keep that information organised so decisions, financing conversations, and tax filings start from the same numbers.</p>
<p>Our <a href="/accounting">financial accounting services</a> cover reporting, year-end closing support, and the records behind a corporate return. Day-to-day transaction work sits with <a href="/ottawa/bookkeeping-services">Ottawa bookkeeping services</a> and our main <a href="/bookkeeping">bookkeeping</a> page. When you need both, we keep the monthly close and the accounting review in one workflow.</p>
<p>Clients in {city} and nearby communities can share documents securely and meet by phone or video. We work with QuickBooks, Xero, and FreshBooks, and we bring more than 7 years of experience with Canadian accounting practices and CRA requirements.</p>
</div>
</div>
</div>
</section>
<section class="other-services-section common-section">
<div class="container">
<div class="scroll-animate">
<h2 class="section-title text-center">Accounting and tax services for {city} clients</h2>
<p class="text-center mb-5 mx-auto" style="max-width:760px;">Use the local pages for Ottawa-area scope, or open the main service pages for a broader overview. Each engagement starts with a consultation so the work matches your records, deadlines, and reporting needs.</p>
</div>
<div class="row mt-4">
<div class="col-lg-4 col-md-6 mb-5">
<div class="services scroll-animate-scale"><a class="services-thumbnail" href="/accounting"><img decoding="async" loading="lazy" class="thumb" src="/images/financial-accounting.jpg" alt="Accounting and financial reporting services in {city}"><strong class="services-title">Accounting and Financial Reporting</strong></a>
<p class="services-description">Prepare organised financial statements, review performance, and keep year-end records ready for owners, lenders, and corporate tax filing. Start with <a href="/accounting">accounting services</a> or the <a href="/ottawa/small-business-accountant">Ottawa small business accountant</a> page.</p>
</div>
</div>
<div class="col-lg-4 col-md-6 mb-5">
<div class="services scroll-animate-scale"><a class="services-thumbnail" href="/ottawa/bookkeeping-services"><img decoding="async" loading="lazy" class="thumb" src="/images/book-keeping.jpg" alt="Bookkeeping services for {city} small businesses"><strong class="services-title">Bookkeeping Services</strong></a>
<p class="services-description">Monthly or catch-up bookkeeping with transaction categorisation, bank and credit card reconciliations, and regular reports. Also see <a href="/bookkeeping">bookkeeping services</a> and our <a href="/blog/bookkeeping-services-ontario">Ontario bookkeeping guide</a>.</p>
</div>
</div>
<div class="col-lg-4 col-md-6 mb-5">
<div class="services scroll-animate-scale"><a class="services-thumbnail" href="/ottawa/corporate-tax-accountant"><img decoding="async" loading="lazy" class="thumb" src="/images/corporate-tax.jpg" alt="Corporate T2 tax return services for {city} businesses"><strong class="services-title">Corporate Tax Returns (T2)</strong></a>
<p class="services-description">Year-end support for incorporated {city} businesses, including records review, financial statements, and T2 preparation. Read more on <a href="/corporate-tax">corporate tax</a> and the <a href="/blog/corporate-tax-filing-checklist-ontario-businesses">corporate tax filing checklist</a>.</p>
</div>
</div>
<div class="col-lg-4 col-md-6 mb-5">
<div class="services scroll-animate-scale"><a class="services-thumbnail" href="/personal-tax"><img decoding="async" loading="lazy" class="thumb" src="/images/personal-tax.jpg" alt="Personal income tax preparation in {city}"><strong class="services-title">Personal Tax Preparation</strong></a>
<p class="services-description">Personal returns for employees, families, landlords, newcomers, and self-employed clients. Use the <a href="/personal-tax">personal tax</a> checklist, then continue through <a href="/tax-intake">tax intake</a> when you are ready to start.</p>
</div>
</div>
<div class="col-lg-4 col-md-6 mb-5">
<div class="services scroll-animate-scale"><a class="services-thumbnail" href="/ontario/payroll-services"><img decoding="async" loading="lazy" class="thumb" src="/images/payroll.jpg" alt="Payroll processing and CRA remittance support in {city}"><strong class="services-title">Payroll Services</strong></a>
<p class="services-description">Pay runs, source deductions, remittance support, and year-end T4 preparation for {city} employers. See <a href="/payroll">payroll services</a> and <a href="/ontario/payroll-services">Ontario payroll services</a>.</p>
</div>
</div>
<div class="col-lg-4 col-md-6 mb-5">
<div class="services scroll-animate-scale"><a class="services-thumbnail" href="/ottawa/gst-hst-filing"><img decoding="async" loading="lazy" class="thumb" src="/images/business-registration.jpg" alt="GST/HST filing and business registration support in {city}"><strong class="services-title">GST/HST and Business Registration</strong></a>
<p class="services-description">GST/HST filing support for {city} businesses, plus help understanding business numbers, GST/HST accounts, and payroll accounts. See <a href="/ottawa/gst-hst-filing">GST/HST filing</a> and <a href="/business-registration">business registration</a>.</p>
</div>
</div>
</div>
</div>
</section>
<section class="common-section home-industries-section" id="industries">
<div class="container">
<div class="home-industries-header scroll-animate">
<h2 class="section-title">Industries We Serve</h2>
<p>{city} businesses do not all keep books the same way. We set up accounting, bookkeeping, payroll, and tax support around how your industry actually earns, spends, and reports.</p>
</div>
<div class="home-industries-grid">
<article class="home-industry-card scroll-animate-scale"><a class="home-industry-card-link" href="/industries/trucking-transportation"><span class="home-industry-card-media"><img decoding="async" loading="lazy" class="thumb" src="/images/industries/trucking.jpg" alt="Semi truck on the highway"></span><span class="home-industry-card-body"><strong class="home-industry-card-title">Trucking and transportation</strong><span class="home-industry-card-summary">Fuel, truck costs, driver pay, and filings for carriers and owner-operators.</span></span></a></article>
<article class="home-industry-card scroll-animate-scale"><a class="home-industry-card-link" href="/industries/real-estate-landlords"><span class="home-industry-card-media"><img decoding="async" loading="lazy" class="thumb" src="/images/industries/landlords.jpg" alt="Residential house exterior"></span><span class="home-industry-card-body"><strong class="home-industry-card-title">Real estate investors and landlords</strong><span class="home-industry-card-summary">Rent, repairs, and costs tracked by property for cleaner reporting and tax time.</span></span></a></article>
<article class="home-industry-card scroll-animate-scale"><a class="home-industry-card-link" href="/industries/construction-contractors"><span class="home-industry-card-media"><img decoding="async" loading="lazy" class="thumb" src="/images/industries/construction.jpg" alt="Construction workers on a job site"></span><span class="home-industry-card-body"><strong class="home-industry-card-title">Construction and contractors</strong><span class="home-industry-card-summary">Jobs, materials, subcontractor pay, and HST tracked so project margins stay visible.</span></span></a></article>
<article class="home-industry-card scroll-animate-scale"><a class="home-industry-card-link" href="/industries/restaurants-food-services"><span class="home-industry-card-media"><img decoding="async" loading="lazy" class="thumb" src="/images/industries/restaurants.jpg" alt="Restaurant dining room ready for guests"></span><span class="home-industry-card-body"><strong class="home-industry-card-title">Restaurants and food services</strong><span class="home-industry-card-summary">Daily sales, tips, food costs, and staff pay for restaurants and cafés.</span></span></a></article>
<article class="home-industry-card scroll-animate-scale"><a class="home-industry-card-link" href="/industries/cleaning-businesses"><span class="home-industry-card-media"><img decoding="async" loading="lazy" class="thumb" src="/images/industries/cleaning.jpg" alt="Cleaning supplies and mop on a floor"></span><span class="home-industry-card-body"><strong class="home-industry-card-title">Cleaning businesses</strong><span class="home-industry-card-summary">Invoices, supplies, and pay records kept clear as the business grows.</span></span></a></article>
<article class="home-industry-card scroll-animate-scale"><a class="home-industry-card-link" href="/industries/self-employed-gig-workers"><span class="home-industry-card-media"><img decoding="async" loading="lazy" class="thumb" src="/images/industries/gig-workers.jpg" alt="Driver behind the wheel of a car"></span><span class="home-industry-card-body"><strong class="home-industry-card-title">Self-employed and gig workers</strong><span class="home-industry-card-summary">Income, vehicle costs, and expenses organised for freelancers and drivers.</span></span></a></article>
<article class="home-industry-card scroll-animate-scale"><a class="home-industry-card-link" href="/industries/professional-services"><span class="home-industry-card-media"><img decoding="async" loading="lazy" class="thumb" src="/images/industries/professional.jpg" alt="Professionals meeting in an office"></span><span class="home-industry-card-body"><strong class="home-industry-card-title">Professional services</strong><span class="home-industry-card-summary">Billing, expenses, and small-business reporting for consultants and offices.</span></span></a></article>
<article class="home-industry-card scroll-animate-scale"><a class="home-industry-card-link" href="/industries/retail-ecommerce"><span class="home-industry-card-media"><img decoding="async" loading="lazy" class="thumb" src="/images/industries/retail.jpg" alt="Clothing racks in a retail shop"></span><span class="home-industry-card-body"><strong class="home-industry-card-title">Retail and online stores</strong><span class="home-industry-card-summary">Sales, fees, and inventory matched for shops and online sellers.</span></span></a></article>
<article class="home-industry-card scroll-animate-scale"><a class="home-industry-card-link" href="/industries/startups-corporations"><span class="home-industry-card-media"><img decoding="async" loading="lazy" class="thumb" src="/images/industries/startups.jpg" alt="Startup team working together at a table"></span><span class="home-industry-card-body"><strong class="home-industry-card-title">Startups and corporations</strong><span class="home-industry-card-summary">Books, payroll, and corporate tax setup for new and growing companies.</span></span></a></article>
<article class="home-industry-card scroll-animate-scale"><a class="home-industry-card-link" href="/industries/real-estate-professionals"><span class="home-industry-card-media"><img decoding="async" loading="lazy" class="thumb" src="/images/industries/realtors.jpg" alt="Homes on a residential street"></span><span class="home-industry-card-body"><strong class="home-industry-card-title">Realtors and real estate agents</strong><span class="home-industry-card-summary">Commissions, fees, and costs tracked so agent filings stay clear.</span></span></a></article>
<article class="home-industry-card scroll-animate-scale"><a class="home-industry-card-link" href="/industries/trades-and-home-services"><span class="home-industry-card-media"><img decoding="async" loading="lazy" class="thumb" src="/images/industries/trades.jpg" alt="Technician working with tools"></span><span class="home-industry-card-body"><strong class="home-industry-card-title">Trades and home services</strong><span class="home-industry-card-summary">Service-call income reviewed after parts, labour, and travel costs.</span></span></a></article>
<article class="home-industry-card scroll-animate-scale"><a class="home-industry-card-link" href="/industries/healthcare-and-clinics"><span class="home-industry-card-media"><img decoding="async" loading="lazy" class="thumb" src="/images/industries/healthcare.jpg" alt="Clinic hallway and medical office"></span><span class="home-industry-card-body"><strong class="home-industry-card-title">Healthcare and clinics</strong><span class="home-industry-card-summary">Clinic billings, insurer deposits, and practitioner splits reconciled.</span></span></a></article>
<article class="home-industry-card scroll-animate-scale"><a class="home-industry-card-link" href="/industries/manufacturing-and-wholesale"><span class="home-industry-card-media"><img decoding="async" loading="lazy" class="thumb" src="/images/industries/manufacturing.jpg" alt="Factory floor with industrial equipment"></span><span class="home-industry-card-body"><strong class="home-industry-card-title">Manufacturing and wholesale</strong><span class="home-industry-card-summary">Inventory tracked from purchase through production and sale.</span></span></a></article>
<article class="home-industry-card scroll-animate-scale"><a class="home-industry-card-link" href="/industries/non-profits-and-associations"><span class="home-industry-card-media"><img decoding="async" loading="lazy" class="thumb" src="/images/industries/nonprofit.jpg" alt="Volunteers packing donations together"></span><span class="home-industry-card-body"><strong class="home-industry-card-title">Non-profits and associations</strong><span class="home-industry-card-summary">Grants, dues, and program spending organised for board reports.</span></span></a></article>
<article class="home-industry-card scroll-animate-scale"><a class="home-industry-card-link" href="/industries/individuals-and-families"><span class="home-industry-card-media"><img decoding="async" loading="lazy" class="thumb" src="/images/industries/personal-tax.jpg" alt="Person reviewing tax papers at a desk"></span><span class="home-industry-card-body"><strong class="home-industry-card-title">Individuals and families</strong><span class="home-industry-card-summary">Document checklists and personal tax support for {city} households.</span></span></a></article>
</div>
<div class="cta-buttons home-industries-cta"><a href="/industries" class="cta-button primary">View all industries</a></div>
</div>
</section>
<section class="common-section">
<div class="container">
<div class="scroll-animate">
<h2 class="section-title text-center">Who we help in {city}</h2>
<p class="text-center mb-5 mx-auto" style="max-width:720px;">Accounting needs change with the way you earn income. We support {city} clients who want organised records, useful reports, and a clear filing process.</p>
</div>
<div class="row">
<div class="col-lg-4 col-md-6 mb-4">
<div class="feature-item scroll-animate">
<h3>Small businesses and startups</h3>
<p>Retailers, restaurants, online stores, trades, and service businesses that need bookkeeping, payroll, GST/HST support, and monthly or year-end accounting.</p>
</div>
</div>
<div class="col-lg-4 col-md-6 mb-4">
<div class="feature-item scroll-animate">
<h3>Self-employed professionals</h3>
<p>Freelancers, consultants, contractors, and sole proprietors who need income and expense records ready for personal tax. See the <a href="/blog/freelancer-accounting-guide">freelancer accounting guide</a>.</p>
</div>
</div>
<div class="col-lg-4 col-md-6 mb-4">
<div class="feature-item scroll-animate">
<h3>Incorporated businesses</h3>
<p>Owner-managed corporations that need T2 preparation, financial statements, payroll support, and organised year-end files.</p>
</div>
</div>
<div class="col-lg-4 col-md-6 mb-4">
<div class="feature-item scroll-animate">
<h3>Landlords and property owners</h3>
<p>Rental income records, expense tracking, and reporting by property. Related reading: <a href="/blog/rental-property-bookkeeping-ontario">rental property bookkeeping in Ontario</a>.</p>
</div>
</div>
<div class="col-lg-4 col-md-6 mb-4">
<div class="feature-item scroll-animate">
<h3>Individuals, families, and retirees</h3>
<p>Personal tax preparation for employees, families, students, retirees, and households with more than one income source.</p>
</div>
</div>
<div class="col-lg-4 col-md-6 mb-4">
<div class="feature-item scroll-animate">
<h3>Newcomers to Canada</h3>
<p>Help understanding Canadian filing, the documents a return needs, and the accounting steps involved in starting a business.</p>
</div>
</div>
</div>
</div>
</section>
<section class="common-section">
<div class="container">
<div class="row align-items-center">
<div class="col-lg-6 order-lg-last">
<div class="img-box scroll-animate-right"><img decoding="async" src="/images/happy-client.jpg" alt="Client reviewing accounting reports with Verma Accounting" width="800" height="600" loading="lazy"></div>
</div>
<div class="col-lg-6">
<h2 class="section-title">Why {city} clients choose Verma Accounting</h2>
<ul class="ul-list">
<li><strong>Accounting first:</strong> Books, reports, and filings stay connected, so tax work is not rebuilt from incomplete records.</li>
<li><strong>Experienced support:</strong> More than 7 years of experience in Canadian accounting, bookkeeping, and tax-related work.</li>
<li><strong>Year-round coordination:</strong> Bookkeeping, payroll, GST/HST, and tax preparation can be planned together instead of left until year-end.</li>
<li><strong>Industry-aware setup:</strong> Chart of accounts and reporting follow the way your business actually operates.</li>
<li><strong>Online service:</strong> Share documents securely from {city} or nearby communities without an office visit.</li>
<li><strong>Clear pricing:</strong> Start with a free consultation and receive a quote before work begins.</li>
</ul>
<p>If you are comparing firms, use our <a href="/blog/choosing-an-ottawa-accounting-firm-checklist">Ottawa accounting firm checklist</a>.</p>
</div>
</div>
</div>
</section>
<section class="common-section">
<div class="container">
<h2 class="section-title text-center">Related accounting pages</h2>
<p class="text-center mb-4 mx-auto" style="max-width:720px;">These pages go deeper on the services most {city} clients ask about.</p>
<ul class="ul-list">
<li><a href="/accounting">Accounting services</a> — financial statements, reporting, and year-end support</li>
<li><a href="/ottawa/small-business-accountant">Small business accountant in Ottawa</a> — practical service mixes for local owners</li>
<li><a href="/ottawa/bookkeeping-services">Ottawa bookkeeping services</a> — monthly and catch-up books</li>
<li><a href="/ottawa/corporate-tax-accountant">Corporate tax accountant in Ottawa</a> — T2 process and documents</li>
<li><a href="/ottawa/gst-hst-filing">GST/HST filing</a> — registration and filing support</li>
<li><a href="/personal-tax">Personal tax preparation</a> — checklist and quote path</li>
<li><a href="/payroll">Payroll</a> and <a href="/ontario/payroll-services">Ontario payroll services</a></li>
<li><a href="/business-registration">Business registration</a>, <a href="/services">all services</a>, and <a href="/industries">industries we serve</a></li>
<li><a href="/service-area">All service areas</a></li>
</ul>
</div>
</section>
<section class="common-section">
<div class="container">
<h2 class="section-title text-center">Related guides</h2>
<p class="text-center mb-4 mx-auto" style="max-width:720px;">These articles cover the questions {city} clients usually ask before they hire an accountant or clean up their books.</p>
<ul class="ul-list">
<li><a href="/blog/choosing-an-ottawa-accounting-firm-checklist">Choosing an Ottawa accounting firm</a></li>
<li><a href="/blog/accounting-services-ontario">Accounting services in Ontario</a></li>
<li><a href="/blog/financial-statements-preparation-ontario">Financial statements preparation for Ontario businesses</a></li>
<li><a href="/blog/management-accounting-services-compared-what-to-look-for">Management accounting services compared</a></li>
<li><a href="/blog/bookkeeping-services-ontario">Bookkeeping services in Ontario</a></li>
<li><a href="/blog/nepean-bookkeeping-services">Nepean bookkeeping services</a></li>
<li><a href="/blog/corporate-tax-services-ontario">Corporate tax services in Ontario</a></li>
<li><a href="/blog/corporate-tax-filing-checklist-ontario-businesses">Corporate tax filing checklist</a></li>
<li><a href="/blog/personal-tax-services-ontario">Personal tax services in Ontario</a></li>
<li><a href="/blog/personal-tax-filing-checklist">Personal tax filing checklist</a></li>
<li><a href="/blog/payroll-services-ontario">Payroll services in Ontario</a></li>
<li><a href="/blog/gst-hst-registration-guide-red-flags">GST/HST registration red flags</a></li>
<li><a href="/blog/business-incorporation-and-corporate-tax-filing">Business incorporation and corporate tax filing</a></li>
<li><a href="/blog/rental-property-bookkeeping-ontario">Rental property bookkeeping in Ontario</a></li>
<li><a href="/blog/freelancer-accounting-guide">Freelancer accounting guide</a></li>
<li><a href="/blog/cra-compliance-checklist-ontario">CRA compliance checklist for Ontario</a></li>
</ul>
</div>
</section>
<section class="common-section text-center">
<div class="container">
<h2 class="section-title mb-5">How to get started with a {city} accountant</h2>
<div class="service-features">
<div class="feature-item">
<h3>1. Book a free consultation</h3>
<p>Call <a href="{phone_link}">{phone}</a> or <a href="/contact">contact us online</a>. Tell us whether you need accounting, bookkeeping, payroll, GST/HST, personal tax, or corporate tax support.</p>
</div>
<div class="feature-item">
<h3>2. Share your documents securely</h3>
<p>Send the records needed for the agreed service through our <a href="/submit-documents">secure document portal</a>. First contact does not require SINs or tax slips on the public enquiry form.</p>
</div>
<div class="feature-item">
<h3>3. Review the work and next deadlines</h3>
<p>We complete the agreed accounting or tax work, keep the records organised, and flag the CRA dates that apply to your situation.</p>
</div>
</div>
</div>
</section>
{{service_areas_nearby}}
<section class="contact-form-section">
<div class="container">
<div class="row align-items-center">
<div class="col-lg-6">
<div class="contact-form-content scroll-animate-left">
<h2>Contact an accountant serving {city}, {region}</h2>
<p>Need accounting, bookkeeping, payroll, GST/HST, personal tax, or corporate tax support in {city}? Tell us what you need and we will confirm scope, documents, and a clear quote. You can also browse our other <a href="/service-area">service areas</a>.</p>
<div class="contact-info">
<div class="contact-item">
<div>
<h3>Call Us</h3>
<a href="{phone_link}">{phone}</a></div>
</div>
<div class="contact-item">
<div>
<h3>Email Us</h3>
<a href="{email_link}">{email}</a></div>
</div>
</div>
</div>
</div>
<div class="col-lg-6">
<h3>Let's discuss your accounting needs</h3>
{{contact_form}}
</div>
</div>
</div>
</section>
HTML,
            'faqs' => <<<'TEXT'
What accounting services do you offer in {city}?
We provide accounting and financial reporting, bookkeeping, payroll, GST/HST support, personal tax preparation, corporate tax filing, and business registration guidance for {city} clients. Start with a free consultation so we can confirm the right mix for your records and deadlines.

How do I find a good accountant in {city}?
Look for an accountant who can explain Canadian reporting and tax requirements clearly, work with businesses or households like yours, and confirm scope before work begins. Verma Accounting serves {city} clients online, offers a free consultation, and provides a quote before work starts.

Do you prepare personal tax returns for {city} residents?
Yes. We prepare and file personal income tax returns for employees, families, students, retirees, newcomers, landlords, and self-employed people in {city}. We review the information you provide for applicable deductions and credits.

Can you handle bookkeeping and payroll for my small business in {city}?
Yes. We offer monthly and catch-up bookkeeping, bank reconciliations, payroll processing support, source deductions, CRA remittance support, and T4 preparation for small businesses and startups in {city}.

Do you file corporate tax (T2) returns for {city} corporations?
Yes. We prepare T2 corporate tax returns and related year-end accounting for incorporated businesses in {city}, including financial statements and organised supporting records.

Which industries do you serve in {city}?
We work with trucking, construction, restaurants, cleaning businesses, retail and online stores, professional services, landlords, realtors, trades, clinics, manufacturers, non-profits, startups, gig workers, and individuals and families.

Do I need to visit your office?
No. We work with {city} clients online. You can upload documents securely and meet by phone or video call.

How much does an accountant cost in {city}?
The fee depends on the services you need and the volume of transactions. Book a free consultation and we will review your situation and give you a clear quote.
TEXT,
        ];
    }

    /**
     * Default FAQs for a city: blocks separated by a blank line, question on the first line, answer below.
     *
     * @return list<array{question: string, answer: string}>
     */
    public static function faqs(array $city): array
    {
        $out = [];
        foreach (preg_split('/\n\s*\n/', trim(str_replace("\r\n", "\n", (string) (self::get()['faqs'] ?? '')))) ?: [] as $block) {
            $lines = explode("\n", trim($block), 2);
            $question = self::fillText(trim($lines[0]), $city);
            $answer = self::fillText(trim($lines[1] ?? ''), $city);
            if ($question !== '' && $answer !== '') {
                $out[] = ['question' => $question, 'answer' => $answer];
            }
        }
        return $out;
    }

    private static function hasFaqs(array $content): bool
    {
        $faqs = $content['faqs'] ?? json_decode((string) ($content['faqs_json'] ?? ''), true);
        foreach (is_array($faqs) ? $faqs : [] as $faq) {
            if (trim((string) ($faq['question'] ?? '')) !== '' && trim((string) ($faq['answer'] ?? '')) !== '') {
                return true;
            }
        }
        return false;
    }

    public static function get(): array
    {
        if (self::$cache === null) {
            $stored = [];
            try {
                $stored = (new SettingsRepository())->get(self::SETTING_KEY, []);
            } catch (Throwable) {
                $stored = [];
            }
            self::$cache = array_merge(self::defaults(), is_array($stored) ? array_intersect_key($stored, self::defaults()) : []);
        }
        return self::$cache;
    }

    /** @return list<string> errors */
    public static function save(array $input): array
    {
        $next = self::get();
        foreach (array_keys(self::defaults()) as $key) {
            if (array_key_exists($key, $input)) {
                $next[$key] = trim(str_replace("\r\n", "\n", (string) $input[$key]));
            }
        }
        $errors = [];
        if ($next['title'] === '' || !str_contains($next['title'], '{city}')) {
            $errors[] = 'The default title must include {city} so every city page has its own title.';
        }
        foreach (['title', 'h1', 'seo_title'] as $key) {
            if (mb_strlen($next[$key]) > 500) {
                $errors[] = self::FIELDS[$key] . ' is too long.';
            }
        }
        if (preg_match('/<\?(php|=)?/i', $next['body_html'])) {
            $errors[] = 'PHP code is not allowed in the default body.';
        }
        if (mb_strlen($next['faqs']) > 20000) {
            $errors[] = 'The default FAQs are too long.';
        }
        if ($errors) {
            return $errors;
        }
        $next['body_html'] = CmsHtml::sanitize($next['body_html']);
        $next['faqs'] = strip_tags($next['faqs']);
        (new SettingsRepository())->set(self::SETTING_KEY, $next);
        self::$cache = null;
        CmsCache::flush();
        ActivityLog::record('cms.city_defaults_saved', 'cms_city_defaults', null, []);
        return [];
    }

    /** Forget cached settings and city rows (after saves in the same request, e.g. tests). */
    public static function reset(): void
    {
        self::$cache = null;
        self::$cities = [];
    }

    private static function city(array $content): array
    {
        $id = (int) ($content['id'] ?? 0);
        if ($id <= 0) {
            return [];
        }
        return self::$cities[$id] ??= (new CmsContentRepository())->city($id);
    }

    /** @return array<string, string> placeholder => plain value */
    public static function vars(array $city): array
    {
        $config = self::get();
        $phone = trim((string) ($city['phone'] ?? ''));
        if ($phone === '') {
            $phone = CmsCompany::phone();
        }
        $phoneLink = CmsCompany::phoneHref();
        if ($phone !== '') {
            $digits = preg_replace('/[^\d+]/', '', $phone) ?? '';
            if ($digits !== '') {
                $phoneLink = 'tel:' . $digits;
            }
        }
        // Never leave href="{phone_link}" unresolved (browsers treat it as /service-area/{phone_link}).
        if ($phoneLink === '') {
            $phoneLink = '/contact';
        }
        $email = trim((string) ($city['email'] ?? ''));
        if ($email === '') {
            $email = CmsCompany::email();
        }
        $emailLink = $email !== '' ? 'mailto:' . $email : '/contact';
        return [
            '{city}' => (string) ($city['city'] ?? ''),
            '{region}' => (string) ($city['region'] ?? ''),
            '{country}' => (string) ($city['country'] ?? ''),
            '{service}' => trim((string) ($city['primary_service'] ?? '')) ?: (string) $config['service'],
            '{phone}' => $phone,
            '{phone_link}' => $phoneLink,
            '{email}' => $email,
            '{email_link}' => $emailLink,
            '{site_name}' => (string) CmsSiteConfig::value('site_name'),
        ];
    }

    /**
     * One default field filled in for a city. Body values are HTML-escaped; empty separators are tidied.
     * In the body, {h1} and {summary} are the page's heading and summary ($page overrides the defaults).
     *
     * @param array{h1?: string, summary?: string} $page
     */
    public static function fill(string $field, array $city, array $page = []): string
    {
        $template = (string) (self::get()[$field] ?? '');
        if ($template === '') {
            return '';
        }
        if ($field === 'faqs') {
            return '';
        }
        if ($field === 'body_html') {
            $vars = self::vars($city);
            $vars['{h1}'] = $page['h1'] ?? (self::fill('h1', $city) ?: self::fill('title', $city));
            $vars['{summary}'] = $page['summary'] ?? self::fill('excerpt', $city);
            $html = strtr(self::dropEmpty($template, $vars), array_map(static fn ($v) => htmlspecialchars($v, ENT_QUOTES, 'UTF-8'), $vars));
            return (string) preg_replace('#<(p|h1)(\s[^>]*)?>\s*</\1>\s*#', '', $html);
        }
        return self::fillText($template, $city);
    }

    private static function fillText(string $template, array $city): string
    {
        $vars = self::vars($city);
        $text = strtr(self::dropEmpty($template, $vars), $vars);
        $text = (string) preg_replace(['/\s*,\s*(?=,|$|\s[|\-–]|\))/u', '/\(\s*\)/', '/\s{2,}/'], ['', '', ' '], $text);
        return trim($text, " ,");
    }

    /** Remove placeholders with no value together with the comma that joins them (", {region}"). */
    private static function dropEmpty(string $template, array $vars): string
    {
        foreach ($vars as $placeholder => $value) {
            if ($value === '') {
                $template = (string) preg_replace('/\s*,\s*' . preg_quote($placeholder, '/') . '|' . preg_quote($placeholder, '/') . '\s*,\s*/u', '', $template);
                // Also strip bare empty tokens so href="{phone_link}" cannot survive into HTML.
                $template = str_replace($placeholder, '', $template);
            }
        }
        return $template;
    }

    /**
     * Fields whose default is not used because the page has its own text for the field they follow:
     * the H1 and SEO title follow a custom title, the meta description follows a custom summary.
     */
    private static function follows(string $field, array $content): bool
    {
        $source = match ($field) {
            'h1', 'seo_title' => 'title',
            'meta_description' => 'excerpt',
            default => null,
        };
        if ($source === null || trim((string) ($content[$source] ?? '')) === '') {
            return false;
        }
        return empty($content['city_defaults_applied']) || !in_array($source, (array) ($content['city_defaults'] ?? []), true);
    }

    public static function bodyIsEmpty(string $html): bool
    {
        return trim(html_entity_decode(strip_tags($html, '<img><iframe><video><embed>'), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\u{a0}") === '';
    }

    /**
     * Fields of a city page that would use the default.
     *
     * @return list<string>
     */
    public static function defaultedFields(array $content, ?array $seo = null): array
    {
        if (($content['type'] ?? '') !== 'city') {
            return [];
        }
        $out = [];
        foreach (['title', 'h1', 'excerpt'] as $field) {
            if (trim((string) ($content[$field] ?? '')) === '' && !self::follows($field, $content)) {
                $out[] = $field;
            }
        }
        if ($seo !== null) {
            foreach (['seo_title', 'meta_description'] as $field) {
                if (trim((string) ($seo[$field] ?? '')) === '' && !self::follows($field, $content)) {
                    $out[] = $field;
                }
            }
        }
        if (self::bodyIsEmpty((string) ($content['body_html'] ?? ''))) {
            $out[] = 'body_html';
        }
        if (!self::hasFaqs($content) && trim((string) self::get()['faqs']) !== '') {
            $out[] = 'faqs';
        }
        return $out;
    }

    /**
     * Fill the empty fields of a city page from the defaults. Other types are returned unchanged.
     * Adds 'city_defaults' => list of fields that were filled.
     */
    public static function apply(array $content, ?array $city = null): array
    {
        if (($content['type'] ?? '') !== 'city' || !empty($content['city_defaults_applied'])) {
            return $content;
        }
        $city ??= self::city($content);
        $used = [];
        $own = $content;
        foreach (['title', 'h1', 'excerpt'] as $field) {
            if (trim((string) ($content[$field] ?? '')) === '' && !self::follows($field, $own)) {
                $value = self::fill($field, $city);
                if ($value !== '') {
                    $content[$field] = $value;
                    $used[] = $field;
                }
            }
        }
        if (trim((string) ($content['title'] ?? '')) === '') {
            $content['title'] = (string) ($city['city'] ?? '') ?: 'City page';
        }
        if (self::bodyIsEmpty((string) ($content['body_html'] ?? ''))) {
            $body = self::fill('body_html', $city, [
                'h1' => trim((string) ($content['h1'] ?? '')) ?: (string) $content['title'],
                'summary' => trim((string) ($content['excerpt'] ?? '')),
            ]);
            if ($body !== '') {
                $content['body_html'] = $body;
                $used[] = 'body_html';
            }
        }
        if (!self::hasFaqs($content)) {
            $faqs = self::faqs($city);
            if ($faqs !== []) {
                $content['faqs'] = $faqs;
                $used[] = 'faqs';
            }
        }
        $content['city_defaults'] = $used;
        $content['city_defaults_applied'] = true;
        return $content;
    }

    /** Fill an empty SEO title and meta description of a city page. */
    public static function applySeo(array $content, array $seo, ?array $city = null): array
    {
        if (($content['type'] ?? '') !== 'city') {
            return $seo;
        }
        $city ??= self::city($content);
        foreach (['seo_title', 'meta_description'] as $field) {
            if (trim((string) ($seo[$field] ?? '')) === '' && !self::follows($field, $content)) {
                $seo[$field] = self::fill($field, $city);
            }
        }
        return $seo;
    }

    /** Admin label for a city page: its own title, or the default title for its city. */
    public static function label(array $content): string
    {
        $title = trim((string) ($content['title'] ?? ''));
        if ($title !== '' || ($content['type'] ?? '') !== 'city') {
            return $title;
        }
        return (string) self::apply($content)['title'];
    }

    /** How many city pages use the default for each field. @return array{total: int, fields: array<string, int>} */
    public static function usage(): array
    {
        $repo = new CmsContentRepository();
        $counts = array_fill_keys(array_keys(self::FIELDS), 0);
        $total = 0;
        foreach ($repo->search(['type' => 'city'], 1000) as $row) {
            if (in_array($row['status'], ['archived'], true)) {
                continue;
            }
            $total++;
            foreach (self::defaultedFields($row, $repo->seo((int) $row['id'])) as $field) {
                $counts[$field]++;
            }
        }
        return ['total' => $total, 'fields' => $counts];
    }
}

# Verma Accounting — SEO & Lead Conversion Implementation Checklist

**Branch:** `seo-conversion-prompts`  
**Baseline date:** 2026-11-23  
**Goals:** more qualified organic leads, booked consultations, answered calls  
**Constraint:** preserve URL equity; no deploy from these prompts alone

---

## Architecture (detected)

| Layer | Implementation |
|-------|----------------|
| Stack | Custom PHP (ServBay local / LiteSpeed cPanel production), MySQL |
| Public pages | Hard-coded root `*.php` + exported `pages/**/*.php` via `StaticPage` / routers (`blog-post.php`, `service-area.php`, `industry.php`, `location-seo.php`) |
| CMS admin | `admin/cms-*.php` + `lib/cms/*` (public CMS off: `cms.public_enabled => false`) |
| Routing | `.htaccess` / `nginx.servbay.conf` / `lib/local_front_controller.php` |
| Sitemap / robots | `sitemap.php`, `robots.php` ← `CmsSitemap` + `CmsSiteConfig` (DB-editable robots) |
| Forms | Form Builder JSON in DB (`FormRepository`); public inquiry via `components/site-inquiry-form.php` + `lib/contact_form.php`; submit `api/submit.php` |
| Payments | Elavon: `pay.php`, `pay-wait.php`, `pay-return.php`; form “Advance payment” type in `lib/payment_field.php` |
| Analytics | Admin Site config / integrations hooks; **no GA4 ID verified in public HTML** |
| Deploy | cPanel `~/public_html` git pull (branch-based) |

### Shared chrome / SEO

- Header/footer: `components/header.php`, `site-nav.php`, `site-footer.php`, `site-footer-scripts.php`
- Static SEO map: `lib/seo.php` (`seo_resolve`, LocalBusiness JSON-LD)
- Engagement modal: `components/engagement-modal.php` + `components/js/engagement-modal.js` (`DELAY_MS=5000`)
- Calendly: `https://calendly.com/vermaaccounting-info/30min`

---

## Route classes

### Marketing / acquisition (should stay crawlable + indexable when intentional)

| Group | Paths | Primary files |
|-------|-------|---------------|
| Home / services | `/`, `/services`, `/bookkeeping`, `/accounting`, `/payroll`, `/personal-tax`, `/corporate-tax`, `/business-registration`, `/loan`, `/about`, `/contact`, `/resources` | root `*.php`, `lib/seo.php` |
| Industries | `/industries`, `/industries/{slug}` | `industries.php`, `industry.php`, `pages/industries/*` |
| Ottawa/Ontario SEO | `/ottawa/*`, `/ontario/payroll-services` | `location-seo.php`, `pages/ottawa/*`, `pages/ontario/*` |
| Cities | `/service-area`, `/service-area/{city}` | `service-areas.php`, `service-area.php`, `pages/service-area/*` |
| Blog | `/blog`, `/blog/{slug}` | `blog.php`, `blog-post.php`, `pages/blog/*` |

### Private / utility (crawl/index carefully)

| Group | Paths | Notes |
|-------|-------|-------|
| Payments | `/pay`, `/pay-wait`, `/pay-return` (+ `.php`) | noindex; robots must not block `/payroll` |
| Admin / API / data | `/admin/*`, `/api/*`, `/data/*` | Disallow + auth |
| Intake | `/form/{slug}`, `/submit-documents`, `/tax-intake` | Decide index vs noindex per Prompt 1.4 |

---

## Baseline checks (re-verified in repo / live)

| Check | Result |
|-------|--------|
| Live `robots.txt` has `Disallow: /pay` | **Yes** — prefix-matches `/payroll` (P1) |
| Live `Disallow: /*.php$` | **Yes** — blocks Google from seeing .php→clean redirects (P1) |
| Sitemap includes `/pay-wait` on production legacy | **Yes** (live); local branch already excludes via `CmsPath::PROTECTED_LEGACY` — confirm after deploy |
| Contact form has required `payment` field `f_c6a0b242` | **Yes** in DB form `contact`; also `tax-file` has payment field |
| Default contact schema in code | No payment field — field added via Form Builder / DB |
| Engagement modal auto-open | `DELAY_MS=5000` in `engagement-modal.js` |
| Analytics in public HTML | Not found (GA4/GTM) |
| Local static catalog | 87 articles + 23 pages + 15 cities; pay-wait not in local legacy sitemap |
| Hard-coded public CMS | `cms.public_enabled => false`; URLs unchanged from CMS paths |

---

## Prompts 1–8 — source map

### Prompt 1 — Crawl conflicts

| Task | Files |
|------|-------|
| Fix robots `/pay` vs `/payroll` | DB `cms_site_config` robots_txt **and** `CmsSiteConfig::defaultRobotsTxt()`; verify live after deploy |
| Remove blanket `Disallow: /*.php$` for public redirects | Same robots source; keep private .php protected server-side |
| Exclude `/pay-wait` from sitemap | `lib/cms/CmsPath.php` PROTECTED_LEGACY (done locally); `CmsSitemap.php` |
| Intake noindex decisions | `form.php`, `submit-documents.php`, `tax-intake.php`, header `$seoNoindex` |
| Regression tests | New test or script with Google-compatible robots matching |

### Prompt 2 — Enquiry forms

| Task | Files |
|------|-------|
| Remove Advance payment from lead forms | DB form schemas (`contact`, any page embedding it); admin Form Builder; `lib/payment_field.php` (keep type for real payment forms) |
| Validation | `api/submit.php`, `lib/form_validation.php`, `components/js/custom-form.js` |
| Simplify fields | `lib/contact_form.php` defaults + DB update script; `components/site-inquiry-form.php`, `form-render.php` |
| City pages embedding `{{contact_form}}` | `pages/service-area/*` bodies / city defaults |

### Prompt 3 — Mobile calls / bookings

| Task | Files |
|------|-------|
| Disable auto modal | `components/js/engagement-modal.js` |
| Mobile action bar | New CSS/JS + `site-footer.php` / `header.php` |
| Hero CTAs | `index.php`, service templates |
| Calendly vs /contact | Shared appointment buttons across `*.php` / static templates |

### Prompt 4 — Keyword ownership / internal links

| Task | Files |
|------|-------|
| Homepage title/H1/description | `index.php`, `lib/seo.php` |
| Ottawa specialist pages | `pages/ottawa/*`, `pages/ontario/payroll-services.php` |
| Internal links | `index.php`, `services.php`, city pages, selected `pages/blog/*` |

### Prompt 5 — Commercial page persuasion

| Task | Files |
|------|-------|
| Expand Ottawa/Ontario/personal-tax copy | `pages/ottawa/*`, `pages/ontario/*`, `personal-tax.php` |
| Owner-confirmed facts only | Flag gaps; no invented prices |

### Prompt 6 — Trust / identity

| Task | Files |
|------|-------|
| Single config source | `lib/seo.php`, `CmsCompany`, footer, About, JSON-LD |
| About bio / claims | `about.php`, homepage stats in `index.php` |
| NETFILE vs EFILE | `personal-tax.php` (+ FAQ/schema) — **owner confirmation required** |
| Address conflict | Flag for owner (Les Emmerson vs Vennecy Ter) |

### Prompt 7 — Content consolidation

| Task | Files |
|------|-------|
| Cluster inventory | `pages/blog/*` + Search Console (unknown until provided) |
| Propose merges only without SC data | Doc report; no mass 301s without evidence |
| T4 timeline answer | `pages/blog/t4-filing-timeline.php` — **tax pro review** |
| City page differentiation | `pages/service-area/*` |

### Prompt 8 — Measurement / perf / QA

| Task | Files |
|------|-------|
| Analytics config | `CmsSiteConfig` / header scripts — needs real measurement ID |
| Events | `custom-form.js`, booking links, tel links — allowlisted fields only |
| Perf | Hero slider, Elfsight, Bootstrap/FA — measure before/after |
| Release QA | Checklist below |

---

## Owner / external dependencies (blocked until confirmed)

- [ ] Authoritative business address / service-area vs storefront model  
- [ ] Practitioner legal name spelling (Rishab vs Rishabh) and credentials  
- [ ] Support for client-count / savings / growth claims (or remove)  
- [ ] NETFILE vs EFILE actual filing method  
- [ ] GA4/GTM property ID + consent behaviour  
- [ ] Search Console export for Prompt 7 merge decisions  
- [ ] Approved prices / turnaround / team photos for Prompt 5  

---

## Search Console URL Inspection shortlist (after P1–P3 deploy)

1. `/payroll`  
2. `/ontario/payroll-services`  
3. `/` (homepage metadata)  
4. `/ottawa/bookkeeping-services`  
5. `/contact`  
6. `/service-area/nepean`  
7. `/blog/t4-filing-timeline` (after content fix)

---

## Release acceptance (from Prompt 8 — track across prompts)

- [ ] Googlebot allowed on `/payroll` and `/payroll?utm_source=test`  
- [ ] No Advance payment on first-contact forms  
- [ ] No `/pay-wait` (or other noindex utilities) in sitemap  
- [ ] No automatic 5s overlay  
- [ ] Tel + Calendly booking links work; Book ≠ bare /contact where labelled booking  
- [ ] Key pages 200, self-canonical, unique metadata  
- [ ] Unknown routes 404  
- [ ] No new broken internal links  
- [ ] JSON-LD matches visible verified facts  
- [ ] Staging enquiry delivery verified  
- [ ] Analytics events correct semantics (if configured)  
- [ ] Rollback: revert branch / restore robots from Site config backup  

---

## Screenshot baseline

Captured under `audit/screenshots/` (desktop + mobile) for:

- Homepage `/` — `home-desktop.png`, `home-mobile-390.png`  
- Contact `/contact` — `contact-desktop.png`  
- Bookkeeping `/bookkeeping` — `bookkeeping-desktop.png`  
- City `/service-area/ottawa` — `city-ottawa-desktop.png`  

Route inventory: `audit/route-inventory.md`

---

## Prompt progress (branch `seo-conversion-prompts`)

### Prompt 0 — done
Architecture, checklist, route inventory, baseline screenshots. No deploy.

### Prompt 1 — implemented (pending staging deploy)
- `robots.txt` + `CmsSiteConfig::sanitizeRobotsTxt()` scopes `/pay$`, `/pay?`, `/pay/` (no `/payroll` block); removes `Disallow: /*.php$`
- Served via `CmsSitemap::robotsTxt()` so DB-stored bad rules are rewritten on output
- `/pay-wait` already excluded from local legacy sitemap via `PROTECTED_LEGACY`
- `form.php`, `submit-documents.php`, `tax-intake.php` set `$seoNoindex = true`
- Tests: robots sanitize + sitemap exclusion (54 passed)

**Search Console inspect after deploy:** `/payroll`, `/ontario/payroll-services`, `/`, `/ottawa/bookkeeping-services`, `/contact`, `/service-area/nepean`

### Prompt 2 — implemented locally (pending staging)
- Contact form DB synced: Advance payment removed; phone OR email; message optional; `type=tel` + `inputmode=tel`
- `site-inquiry-form.php` skips payment fields; aria-live success/error preserved
- `api/submit.php` enforces phone-or-email for `contact` slug
- `site-footer.js`: client phone-or-email check, duplicate-submit guard, keep values on error/timeout
- 15 city pages: baked forms → `{{contact_form}}` expanded in `static-full-width.php`
- **Left on tax-file:** Advance payment field (intake/payment workflow — not first-contact). Confirm with owner if that should stay required.
- **Do not submit live test enquiries** — staging inbox/mock still required

### Prompt 3 — implemented locally
- Auto engagement modal disabled (`engagement-modal.js`); user-triggered `data-engagement-open` / `VermaEngagementModal` retained
- Mobile action bar: Call now + Book free consultation (Calendly href fallback); hidden on intake/payment
- Homepage + bookkeeping heroes: phone primary, Calendly booking secondary; 30-min note + hours
- Social FAB raised above action bar; safe-area padding
- Tests: 54 passed

### Prompt 4 — largely done
- Homepage title/description/H1 updated for Ottawa focus
- Specialist links from home, `/services`, `/service-area/ottawa`, `/bookkeeping`
- Remaining: more blog contextual links when editing clusters

### Prompt 5 — done (quote-factors only; no invented prices)
- Expanded `/ottawa/*`, `/ontario/payroll-services`; personal-tax checklist + e-file language
- Industry template: phone primary, Calendly booking secondary

### Prompt 6 — done (pending owner confirms)
- Softened unsupported claims; About bio; Partners → Software we work with
- Gaps: `docs/owner-verification-gaps.md` — identity via `CmsCompany`

### Prompt 7 — inventory + T4 fix (no mass merges)
- `docs/content-intent-inventory.md`
- T4 timeline: February deadline answer + CRA link + payroll CTA
- Merges await Search Console evidence

### Prompt 8 — instrumentation ready; tracking not live without GA4 ID
- `components/js/conversion-events.js` (allowlisted fields only)
- QA: `docs/measurement-and-release-qa.md`
- Set real `analytics_ga4_id` in Site config before claiming measurement is deployed

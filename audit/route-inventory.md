# Route inventory — live baseline (2026-11-23)

Source: `https://vermaaccounting.ca` HTTP fetch. Branch work must re-verify after deploy.

## Marketing / acquisition (indexable)

| Path | Status | Robots | Canonical | Title | H1 |
|------|--------|--------|-----------|-------|-----|
| `/` | 200 | index,follow | self | Accounting & Tax Services in Ontario \| Verma Accounting | Accounting Done Right, Every Time |
| `/contact` | 200 | index,follow | self | Contact Verma Accounting \| Ontario Tax Accountants | Contact Verma Accounting |
| `/bookkeeping` | 200 | index,follow | self | Bookkeeping Services in Ontario \| Verma Accounting | Professional Bookkeeping Services in Canada \| Expert Bookkeepers |
| `/payroll` | 200 | index,follow | self | Payroll Services in Ontario \| Verma Accounting | Professional Payroll Management Services in Canada \| Expert Payroll Processing |
| `/service-area/ottawa` | 200 | index,follow | self | Accounting & Tax Services in Ottawa, Ontario \| Verma Accounting | Accounting, Bookkeeping and Tax Services in Ottawa, Ontario |
| `/ottawa/bookkeeping-services` | 200 | index,follow | self | Monthly bookkeeping services in Ottawa \| Verma Accounting | Monthly bookkeeping services in Ottawa |

Other marketing routes (from local catalog / sitemap): `/services`, `/accounting`, `/personal-tax`, `/corporate-tax`, `/business-registration`, `/loan`, `/about`, `/resources`, `/industries/*`, `/service-area/*`, `/ottawa/*`, `/ontario/payroll-services`, `/blog`, `/blog/*`.

## Private / payment / utility

| Path | Status | Robots (meta/header) | Sitemap (live legacy) | Notes |
|------|--------|----------------------|----------------------|-------|
| `/pay` | 404 | noindex (+ x-robots-tag) | no | Payment token missing |
| `/pay-wait` | 200 | noindex (+ x-robots-tag) | **YES — remove** | Body: Payment not found |
| `/pay-return` | — | noindex expected | no | Return handler |
| `/form/tax-file` | 200 | **index,follow** → set noindex | no | Intake utility |
| `/submit-documents` | 200 | **index,follow** → set noindex | no | Upload utility |
| `/tax-intake` | 200 | **index,follow** → set noindex | no | Intake utility (code already noindex on 503 path only) |
| `/admin/*`, `/api/*`, `/data/*` | — | Disallow in robots | no | Auth server-side |

## Crawl conflicts (live robots.txt)

```
Disallow: /*.php$   # blocks Google from seeing .php→clean 301s
Disallow: /pay      # also matches /payroll
```

Redirects (sample): `payroll.php`→`/payroll` 301; `http`→`https` 301; `www`→apex 301; trailing slash→clean 301.

## Forms (homepage snapshot)

Required fields include **Advance payment** (`f_c6a0b242`) plus name, phone, email, message, and hidden website honeypot — Prompt 2.

## Screenshots

`audit/screenshots/` — homepage desktop + mobile 390; contact / bookkeeping / city captured alongside Prompt 0.

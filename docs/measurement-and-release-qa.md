# Measurement, performance & release QA (Prompt 8)

## Analytics status
- Public crawl historically had no GA4/GTM tags.
- Code already supports **Site config → `analytics_ga4_id`** (`G-…` only). Leave empty until a real ID is supplied.
- Do not invent IDs. Do not report tracking as live without config + verification.

## Event plan (`components/js/conversion-events.js`)
| Event | When | Notes |
|-------|------|-------|
| `click_to_call` | `tel:` click | Intent only — not an answered call. Fields: placement, page_path, page_category |
| `booking_start` | Calendly link / `data-calendly-url` | Scheduler opened / outbound booking |
| `consultation_booked` | Calendly `event_scheduled` postMessage | Origin must be calendly.com; once per page; never on widget open alone |
| `generate_lead` | After `/api/submit` returns ok for enquiry | Once per accepted lead — not on button click |
| `whatsapp_click` | WhatsApp / wa.me click | Contact intent, separate from leads |

**Allowlist only:** event, placement, page_path, page_category, link_host. Never send PII, free text, tax data, or booking payloads.

Form success still works if analytics is blocked.

## Marking key events in GA4
1. Configure real `analytics_ga4_id` in Site configuration.
2. Verify events in DebugView on staging.
3. Admin → Events → mark `generate_lead` and `consultation_booked` (when webhook exists) as key events.
4. Keep `click_to_call` / `booking_start` / `whatsapp_click` as secondary intent metrics.

## CRM / call-log (separate from web analytics)
Track answered calls, qualified leads, and won clients in CRM/call log — not in GA4 alone. If call tracking is added later: keep the confirmed main business number stable in `CmsCompany`, use a fallback display number carefully, and do not record calls by default.

## Performance
- No validated PageSpeed baseline (prior API 429).
- Lab: Lighthouse on homepage, contact, bookkeeping, one city, one blog — before/after on staging.
- Field targets (CrUX 75th): LCP ≤2.5s, INP ≤200ms, CLS ≤0.1.
- Preserve WebP, hero preload, self-hosted font, cacheable CSS, on-demand Calendly.
- Investigate later only if traces show cost: three-slide hero, third-party CSS, Elfsight widget. Reserve space for reviews/images.

## Release acceptance checklist
- [ ] Googlebot allowed on `/payroll` and `/payroll?utm_source=test`
- [ ] No Advance payment on first-contact forms
- [ ] No `/pay-wait` in sitemap
- [ ] No automatic 5s overlay
- [ ] Tel + Calendly booking work; Book ≠ bare /contact where labelled booking
- [ ] Key pages 200, self-canonical, unique metadata
- [ ] Unknown routes 404
- [ ] No new broken internal links
- [ ] JSON-LD matches verified visible facts
- [ ] Staging enquiry delivery verified
- [ ] Conversion events correct when GA4 configured
- [ ] No private data in analytics

## Search Console URL Inspection (after deploy)
`/`, `/payroll`, `/ontario/payroll-services`, `/ottawa/bookkeeping-services`, `/ottawa/corporate-tax-accountant`, `/ottawa/gst-hst-filing`, `/personal-tax`, `/contact`, `/service-area/ottawa`, `/blog/t4-filing-timeline`

## Rollback
Revert `seo-conversion-prompts` branch (or restore `robots_txt` in Site config from backup). Do not deploy from this prompt alone.

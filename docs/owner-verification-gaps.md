# Owner verification gaps (do not publish guesses)

Updated 2026-11-23 during SEO conversion prompts 5–6.

| Item | Current public state | Needed from owner |
|------|----------------------|-------------------|
| Legal / public name spelling | About now uses **Rishabh Verma**; homepage review link still may say Rishab | Confirm stable public spelling |
| Professional designations | “Certified accountants” softened/removed from key metas | List only verified designations (e.g. CPA) if any |
| Years experience | Body/About use **7+** | Confirm; do not publish 10+ unless evidenced |
| 10,000+ clients | Removed from homepage badge | Methodology or remove permanently |
| 100+ audits / $1M+ savings / 30% fee / 43% growth | Removed from About stats | Methodology or keep unpublished |
| Filing method | Personal tax no longer claims NETFILE; says professional e-filing pending confirm | Confirm EFILE registration / process |
| Public address | Site: Les Emmerson Drive, Nepean ON K2J 7L6; directory: Vennecy Ter, Ottawa ON K1W 0N3 | Authoritative address + storefront vs service-area status. Do not publish a private residential address only for schema. |
| Team photos / client evidence | Limited | Approved photos and attributed testimonials |
| Prices / turnaround SLAs | Quote-factors only on commercial pages | Any publishable fees or response SLAs |
| GA4 / GTM ID | `G-98K8SWTHF9` via `config.local.php` / Site config | Confirm DebugView + mark `generate_lead` / `consultation_booked` as key events |
| Search Console export | Unknown for Prompt 7 merges | Query/page CSV for cannibalization decisions |

## Business identity source (code)

Use `CmsCompany` / Site configuration as the single source for:

- Business name (footer/schema)
- Phone, email, hours
- Street, city, region, postal, country
- Social / WhatsApp / booking URL (`https://calendly.com/vermaaccounting-info/30min`)

Do not invent a second address in JSON-LD until the owner flags the authoritative location.

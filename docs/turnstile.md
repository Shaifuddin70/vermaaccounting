# Cloudflare Turnstile (public forms)

Turnstile protects public forms that post to `/api/submit` (contact/inquiry, Form Builder, tax intake, document upload). Existing honeypot, timing token, rate limits, and content filters still apply.

## Behaviour

- **Site-wide:** Off until keys are set and `turnstile.enabled` is true in `config.local.php`.
- **Per form:** Form Builder → **Require CAPTCHA** (`schema.settings.turnstile`). Uncheck to hide the widget and skip verification for that form.
- When the setting is missing, CAPTCHA defaults **on** (once site keys are configured).
- When site Turnstile is off or keys are empty: no widget, no server check (local/dev keeps working).

## Create a widget

1. Open [Cloudflare Dashboard → Turnstile](https://dash.cloudflare.com/?to=/:account/turnstile).
2. **Add widget**.
3. Hostnames: `vermaaccounting.ca` and `www.vermaaccounting.ca` (add `localhost` if you want to test locally).
4. Widget mode: **Managed**.
5. Copy the **Site Key** and **Secret Key**.

## Enable on production

In the server `config.local.php` (not committed), add or merge:

```php
'turnstile' => [
    'enabled' => true,
    'site_key' => 'YOUR_SITE_KEY',
    'secret_key' => 'YOUR_SECRET_KEY',
],
```

If you use the dual-environment `config.local.php` pattern, put this under the **production** array (and optionally under local with Cloudflare test keys).

Then in Admin → Form Builder, open each form and set **Require CAPTCHA** as needed (on for spam-prone public forms; off for trusted internal flows). Save the form.

Deploy/pull the site code, then confirm:

1. A form with CAPTCHA on shows the Turnstile widget above Submit.
2. A form with CAPTCHA off submits without the widget.
3. Submitting a protected form without completing the check is blocked.

## Config reference

See `turnstile` in [`config.example.php`](../config.example.php). Helpers live in [`lib/turnstile.php`](../lib/turnstile.php).

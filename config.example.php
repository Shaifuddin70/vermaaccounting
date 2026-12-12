<?php
/**
 * Copy to config.local.php and set your values.
 *
 * config.local.php supports local (MAMP) + production (hosting) in one file.
 * See the template at the bottom of this file, or copy config.local.php from a teammate.
 *
 * Admin password hash:
 *   php -r "echo password_hash('your-password', PASSWORD_DEFAULT);"
 */
return [
    'admin_username' => 'admin',
    'admin_password_hash' => '$2y$10$REPLACE_WITH_password_hash_FROM_PHP_COMMAND',
    'session_name' => 'verma_admin_session',

    'database' => [
        'driver' => 'mysql',
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'verma_forms',
        'user' => 'root',
        'password' => 'root',
        'charset' => 'utf8mb4',
    ],

    'uploads_quota_bytes' => 15 * 1024 * 1024 * 1024,

    'max_upload_bytes' => 10 * 1024 * 1024,
    'allowed_upload_mimes' => [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain',
        'text/csv',
        'application/zip',
        'application/x-zip-compressed',
        'application/x-zip',
        'application/x-pdf',
    ],

    'site_url' => 'https://vermaaccounting.ca',

    // Public site GA4 measurement ID (G-…). Used when Admin → Site config has none set.
    // Prefer setting it in Admin → Website → Site configuration when the DB is available.
    'analytics_ga4_id' => '',

    // Uplift AI Custom API token (Website Integration → Custom API)
    'uplift_ai' => [
        'api_token' => 'uai_YOUR_TOKEN_HERE',
    ],

    // OpenAI (ChatGPT) for AI blog generation — Website → AI blog
    'openai' => [
        'api_key' => 'sk-YOUR_OPENAI_API_KEY',
        'model' => 'gpt-4o-mini',
    ],
    'blog_ai' => [
        'enabled' => true,              // cron master switch (admin button still works when key is set)
        'max_per_run' => 1,             // posts created per cron tick
        'min_hours_between' => 24,      // cooldown between cron generations
        'author_name' => 'Verma Accounting',
    ],

    'mail' => [
        'enabled' => true,
        'transport' => 'smtp',
        'from_email' => 'info@vermaaccounting.ca',
        'from_name' => 'Verma Accounting',
        'admin_email' => 'info@vermaaccounting.ca',
        // Optional: multiple admin notification recipients (overridden by Admin → Email settings)
        'admin_emails' => ['info@vermaaccounting.ca'],
        // Prefer a real inbox on your brand domain (helps Reply-To / trust)
        'reply_to' => 'info@vermaaccounting.ca',
        'admin_name' => 'Verma Accounting',
        'smtp' => [
            'host' => 'smtp.office365.com',
            'port' => 587,
            'encryption' => 'tls',
            'username' => 'info@vermaaccounting.ca',
            'password' => 'YOUR_MAILBOX_PASSWORD',
        ],
        'admin_notification' => [
            'enabled' => true,
            'subject' => 'New submission: {form_title} (#{submission_id})',
        ],
        'client_confirmation' => [
            'enabled' => true,
            'subject' => 'We received your submission — {form_title}',
        ],
    ],

    // Public site: when false, hard-coded /pages files are served (Admin Website UI still works).
    'cms' => [
        'public_enabled' => false,
        'page_cache' => true,
    ],

    // Public form anti-spam (honeypot + timing + HMAC token + IP/global rate limits)
    'form_spam' => [
        'per_ip_limit' => 5,
        'per_ip_window' => 3600,
        'global_limit' => 15,
        'global_window' => 600,
        'min_seconds' => 3,
        'trust_proxy_headers' => false,
        'staging_ttl_seconds' => 21600,
    ],

    // Cloudflare Turnstile (https://dash.cloudflare.com → Turnstile).
    // Leave enabled false until site_key + secret_key are set in config.local.php.
    // See docs/turnstile.md for widget setup.
    'turnstile' => [
        'enabled' => false,
        'site_key' => '',
        'secret_key' => '',
    ],

    // Google Places (Place Details) for Admin → Reviews → Fetch from Google.
    // Uses Google's free monthly API credit. Place Details only returns ~5 newest reviews.
    // Enable Places API on a Google Cloud project, create an API key, and paste your Place ID.
    // lat/lng/place_cid are used to build Maps “Share review” permalinks for imported reviews.
    'google_reviews' => [
        'api_key' => '',
        'place_id' => '',
        'lat' => 45.4429942,
        'lng' => -75.519832,
        'place_cid' => '0xfa1edb69119efa85',
    ],

    // Elavon Converge card payments for invoices (Hosted Payment Page).
    // environment: 'demo' (api.demo.convergepay.com, no real charges) or 'live'.
    'elavon' => [
        'enabled' => false,
        'environment' => 'demo',
        'merchant_id' => '',
        'user_id' => '',
        'pin' => '',
        // Extra % WE add on top of the balance before sending to Elavon. Keep 0 if Converge
        // already adds a card fee at checkout (we then send the exact balance only).
        'card_fee_percent' => 0,
    ],
];

/*
 * ── Dual environment config.local.php pattern ─────────────────────────────
 *
 * Set $environmentMode = 'auto' to switch automatically:
 *   localhost:8888 / 127.0.0.1  →  MAMP database, mail disabled
 *   vermaaccounting.ca          →  hosting database, mail enabled
 *
 * Force one environment: $environmentMode = 'local' or 'production'
 * CLI scripts: VERMA_ENV=production php your-script.php
 */

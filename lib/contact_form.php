<?php

declare(strict_types=1);

/** Published form slug used by public Contact Us / inquiry forms. */
function contact_form_slug(): string
{
    return 'contact';
}

/**
 * Default schema for the site contact form (editable later in Form Builder).
 * First-contact only: no payment, SIN, or document fields.
 *
 * @return array{fields: list<array<string, mixed>>, settings: array<string, mixed>}
 */
function contact_form_default_schema(): array
{
    $services = [
        'Bookkeeping',
        'Financial Accounting',
        'Payroll',
        'Personal Tax Preparation',
        'Corporate Tax Services',
        'Business Registration',
        'Other',
    ];

    return [
        'fields' => [
            [
                'id' => 'contact_name',
                'type' => 'text',
                'label' => 'Name',
                'name' => 'name',
                'required' => true,
                'placeholder' => 'Your name',
                'autocomplete' => 'name',
            ],
            [
                'id' => 'contact_service',
                'type' => 'select',
                'label' => 'Service needed',
                'name' => 'service',
                'required' => false,
                'placeholder' => 'Select a service',
                'options' => array_map(
                    static fn (string $label): array => ['label' => $label, 'value' => $label],
                    $services
                ),
            ],
            [
                'id' => 'contact_phone',
                'type' => 'tel',
                'label' => 'Phone',
                'name' => 'phone',
                'required' => false,
                'placeholder' => 'Phone number',
                'autocomplete' => 'tel',
                'inputmode' => 'tel',
            ],
            [
                'id' => 'contact_email',
                'type' => 'email',
                'label' => 'Email',
                'name' => 'email',
                'required' => false,
                'placeholder' => 'Email address',
                'autocomplete' => 'email',
            ],
            [
                'id' => 'contact_message',
                'type' => 'textarea',
                'label' => 'Message',
                'name' => 'message',
                'required' => false,
                'placeholder' => 'How can we help? (optional)',
            ],
        ],
        'settings' => [
            'successMessage' => 'Thanks — we received your message. We typically reply within one business day. For faster help, call +1 (613) 318-6478 or book a free 30-minute consultation.',
            'requirePhoneOrEmail' => true,
            'turnstile' => true,
        ],
    ];
}

/**
 * Strip payment / non-lead fields from the contact form and align with the lead schema.
 * Preserves Form Builder customizations for name/phone/email/service/message labels when possible.
 */
function sync_contact_form_lead_schema(): void
{
    $repo = new FormRepository();
    $slug = contact_form_slug();
    $form = $repo->findBySlug($slug, false);
    if ($form === null) {
        return;
    }

    $schema = $repo->decodeSchema($form);
    $defaults = contact_form_default_schema();
    $byName = [];
    foreach ($schema['fields'] ?? [] as $field) {
        if (!is_array($field)) {
            continue;
        }
        $name = (string) ($field['name'] ?? '');
        $type = (string) ($field['type'] ?? '');
        if ($type === 'payment' || $name === 'f_c6a0b242') {
            continue;
        }
        if (in_array($name, ['name', 'phone', 'email', 'service', 'message'], true)) {
            $byName[$name] = $field;
        }
    }

    $fields = [];
    foreach ($defaults['fields'] as $defaultField) {
        $name = (string) $defaultField['name'];
        $existing = $byName[$name] ?? null;
        if (is_array($existing)) {
            $merged = array_merge($existing, [
                'type' => $defaultField['type'],
                'required' => $defaultField['required'],
                'name' => $name,
            ]);
            if ($name === 'phone') {
                $merged['type'] = 'tel';
                $merged['inputmode'] = 'tel';
                $merged['autocomplete'] = 'tel';
            }
            if ($name === 'email') {
                $merged['type'] = 'email';
                $merged['autocomplete'] = 'email';
            }
            if ($name === 'service' && empty($merged['options'])) {
                $merged['options'] = $defaultField['options'];
            }
            if ($name === 'service' && trim((string) ($merged['label'] ?? '')) === 'Service') {
                $merged['label'] = 'Service needed';
            }
            $fields[] = $merged;
        } else {
            $fields[] = $defaultField;
        }
    }

    $settings = is_array($schema['settings'] ?? null) ? $schema['settings'] : [];
    $settings['requirePhoneOrEmail'] = true;
    if (trim((string) ($settings['successMessage'] ?? '')) === ''
        || stripos((string) $settings['successMessage'], 'get back to you soon') !== false) {
        $settings['successMessage'] = $defaults['settings']['successMessage'];
    }

    $repo->update((int) $form['id'], [
        'schema' => ['fields' => $fields, 'settings' => $settings],
        'status' => 'published',
    ]);
}

/**
 * Ensure the published Contact Us form exists so public pages can submit into admin.
 * Also removes Advance payment from the lead form when present.
 */
function ensure_contact_form(): void
{
    $repo = new FormRepository();
    $slug = contact_form_slug();
    if ($repo->findBySlug($slug, false) === null) {
        $repo->create([
            'slug' => $slug,
            'title' => 'Contact Us',
            'description' => 'Website contact and inquiry form submissions.',
            'schema' => contact_form_default_schema(),
            'status' => 'published',
        ]);
        return;
    }

    sync_contact_form_lead_schema();
}

/**
 * Extra first-contact rules: require phone OR email (not both).
 *
 * @param array<string, mixed> $data
 * @param list<string> $errors
 */
function contact_form_validate_lead(array $data, array &$errors): void
{
    $phone = trim((string) ($data['phone'] ?? ''));
    $email = trim((string) ($data['email'] ?? ''));
    if ($phone === '' && $email === '') {
        $errors[] = 'Please provide a phone number or an email address so we can reach you.';
    }
}

<?php
declare(strict_types=1);

/**
 * Public site inquiry form (Contact Us + service page CTAs).
 * Posts into the admin Form Builder form with slug "contact".
 *
 * @var bool $includeService Include the service select (Contact Us page only).
 * @var bool $withLabels     Show field labels (Contact Us page).
 */
$includeService = !empty($includeService);
$withLabels = !empty($withLabels);

$schemaFields = null;
$inquirySchema = null;
$successHint = 'Free initial consultation. We typically reply within one business day.';
try {
    if (!class_exists('FormRepository', false)) {
        require_once __DIR__ . '/../lib/bootstrap.php';
    } elseif (!function_exists('form_spam_guard_fields_html')) {
        require_once __DIR__ . '/../lib/form_spam_guard.php';
    }
    if (!function_exists('turnstile_widget_html')) {
        require_once __DIR__ . '/../lib/turnstile.php';
    }
    if (function_exists('ensure_contact_form')) {
        ensure_contact_form();
    }
    $repo = new FormRepository();
    $contactForm = $repo->findBySlug(contact_form_slug(), true);
    if ($contactForm) {
        $decoded = $repo->decodeSchema($contactForm);
        $inquirySchema = $decoded;
        $schemaFields = $decoded['fields'] ?? null;
        $msg = trim((string) ($decoded['settings']['successMessage'] ?? ''));
        if ($msg !== '') {
            $successHint = 'Free initial consultation. We typically reply within one business day.';
        }
    }
} catch (Throwable) {
    $schemaFields = null;
    $inquirySchema = null;
}

/**
 * @param array<string, mixed> $field
 */
$renderInquiryField = static function (array $field, bool $withLabels): void {
    $type = (string) ($field['type'] ?? 'text');
    // Never render payment / file / layout fields on first-contact forms.
    if (in_array($type, ['heading', 'paragraph', 'page_break', 'file', 'image', 'partners', 'payment'], true)) {
        return;
    }

    $name = (string) ($field['name'] ?? '');
    if ($name === '' || $name === 'f_c6a0b242') {
        return;
    }

    $id = 'inquiry-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', $name);
    $label = trim((string) ($field['label'] ?? $name));
    $placeholder = trim((string) ($field['placeholder'] ?? $label));
    $required = !empty($field['required']);
    $reqAttr = $required ? ' required' : '';
    $isContactChannel = in_array($name, ['phone', 'email'], true);
    // Phone/email are individually skippable, but one of the two is required — never label them "optional".
    $showOptional = !$required && !$isContactChannel;
    if ($withLabels && $label !== '') {
        echo '<label for="' . e($id) . '">' . e($label) . ($showOptional ? ' <span class="inquiry-optional">(optional)</span>' : '') . '</label>';
        if ($isContactChannel) {
            $reqAttr .= ' aria-describedby="inquiry-contact-hint"';
        }
    } else {
        $aria = $label !== '' ? $label : $name;
        if ($showOptional && $name === 'message') {
            $aria .= ' (optional)';
        } elseif ($isContactChannel) {
            $aria .= ' (email or phone required)';
        }
        $reqAttr .= ' aria-label="' . e($aria) . '"';
    }

    if ($type === 'textarea') {
        echo '<textarea id="' . e($id) . '" name="' . e($name) . '" rows="4" placeholder="' . e($placeholder) . '"' . $reqAttr . '></textarea>';
        return;
    }

    if ($type === 'select') {
        echo '<select id="' . e($id) . '" name="' . e($name) . '"' . $reqAttr . '>';
        $emptyLabel = $placeholder !== '' ? $placeholder : ('Select ' . $label);
        echo '<option value="">' . e($emptyLabel) . '</option>';
        foreach ($field['options'] ?? [] as $option) {
            if (!is_array($option)) {
                continue;
            }
            $value = (string) ($option['value'] ?? '');
            $optLabel = (string) ($option['label'] ?? $value);
            if ($value === '') {
                continue;
            }
            echo '<option value="' . e($value) . '">' . e($optLabel) . '</option>';
        }
        echo '</select>';
        return;
    }

    $inputType = match ($type) {
        'email' => 'email',
        'tel' => 'tel',
        'number' => 'text',
        'date' => 'date',
        default => ($name === 'phone' ? 'tel' : 'text'),
    };
    $autocomplete = match ($name) {
        'name' => 'name',
        'email' => 'email',
        'phone' => 'tel',
        default => (string) ($field['autocomplete'] ?? ''),
    };
    $autoAttr = $autocomplete !== '' ? ' autocomplete="' . e($autocomplete) . '"' : '';
    $inputmode = '';
    if ($inputType === 'tel' || $name === 'phone') {
        $inputmode = ' inputmode="tel"';
        $inputType = 'tel';
    }

    echo '<input type="' . e($inputType) . '" id="' . e($id) . '" name="' . e($name) . '" placeholder="' . e($placeholder) . '"' . $reqAttr . $autoAttr . $inputmode . '>';
};
?>
<form id="my-form" class="<?= $withLabels ? 'my-form--labeled' : '' ?>" action="/api/submit" method="POST" data-require-phone-or-email="1">
  <input type="hidden" name="form_slug" value="contact">
  <?= form_spam_guard_fields_html() ?>
  <p class="inquiry-consult-note"><?= e($successHint) ?></p>

  <?php if (is_array($schemaFields) && $schemaFields !== []): ?>
    <?php
      $contactHintPrinted = false;
      foreach ($schemaFields as $field):
        if (!is_array($field)) {
            continue;
        }
        $fieldName = (string) ($field['name'] ?? '');
        $fieldType = (string) ($field['type'] ?? '');
        if ($fieldType === 'payment' || $fieldName === 'f_c6a0b242') {
            continue;
        }
        if (!$includeService && $fieldName === 'service') {
            continue;
        }
        // Contact page requires service in the UI even if optional in schema.
        if ($includeService && $fieldName === 'service') {
            $field['required'] = true;
        }
        // Phone and email are individually optional; one of the two is required via JS + API.
        if (in_array($fieldName, ['phone', 'email'], true)) {
            $field['required'] = false;
            if ($withLabels && !$contactHintPrinted) {
                echo '<p class="inquiry-contact-hint" id="inquiry-contact-hint">Provide email or phone — one is required. Message is optional.</p>';
                $contactHintPrinted = true;
            }
        }
        if ($fieldName === 'message') {
            $field['required'] = false;
        }
        $renderInquiryField($field, $withLabels);
      endforeach;
    ?>
  <?php else: ?>
    <?php if ($withLabels): ?><label for="inquiry-name">Name</label><?php endif; ?>
    <input type="text" id="inquiry-name" name="name" placeholder="Your name" required autocomplete="name"<?= $withLabels ? '' : ' aria-label="Name"' ?>>

    <?php if ($includeService): ?>
      <?php if ($withLabels): ?><label for="service-select">Service needed</label><?php endif; ?>
      <select name="service" id="service-select" required<?= $withLabels ? '' : ' aria-label="Service needed"' ?>>
        <option value="">Select a service</option>
        <option value="Bookkeeping">Bookkeeping</option>
        <option value="Financial Accounting">Financial Accounting</option>
        <option value="Payroll">Payroll</option>
        <option value="Personal Tax Preparation">Personal Tax Preparation</option>
        <option value="Corporate Tax Services">Corporate Tax Services</option>
        <option value="Business Registration">Business Registration</option>
        <option value="Other">Other</option>
      </select>
    <?php endif; ?>

    <?php if ($withLabels): ?>
      <p class="inquiry-contact-hint" id="inquiry-contact-hint">Provide email or phone — one is required. Message is optional.</p>
    <?php endif; ?>
    <?php if ($withLabels): ?><label for="inquiry-phone">Phone</label><?php endif; ?>
    <input type="tel" id="inquiry-phone" name="phone" placeholder="Phone number" autocomplete="tel" inputmode="tel"<?= $withLabels ? ' aria-describedby="inquiry-contact-hint"' : ' aria-label="Phone (email or phone required)"' ?>>

    <?php if ($withLabels): ?><label for="inquiry-email">Email</label><?php endif; ?>
    <input type="email" id="inquiry-email" name="email" placeholder="Email address" autocomplete="email"<?= $withLabels ? ' aria-describedby="inquiry-contact-hint"' : ' aria-label="Email (email or phone required)"' ?>>

    <?php if ($withLabels): ?><label for="inquiry-message">Message <span class="inquiry-optional">(optional)</span></label><?php endif; ?>
    <textarea id="inquiry-message" name="message" rows="4" placeholder="How can we help? (optional)"<?= $withLabels ? '' : ' aria-label="Message (optional)"' ?>></textarea>
  <?php endif; ?>

  <?= function_exists('turnstile_widget_html') ? turnstile_widget_html(is_array($inquirySchema) ? $inquirySchema : null) : '' ?>
  <button type="submit" id="my-form-button">Send message</button>
  <p id="my-form-status" role="status" aria-live="polite"></p>
</form>

<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
}

$slug = trim($_POST['form_slug'] ?? '');
if ($slug === '') {
    json_response(['error' => 'Missing form'], 400);
}

$spamReason = form_spam_reject_reason($_POST, $slug);
if ($spamReason !== null) {
    // Generic response — do not reveal which check failed to bots.
    json_response(['error' => $spamReason], 429);
}

$repo = new FormRepository();
$form = $repo->findBySlug($slug, true);
if (!$form) {
    json_response(['error' => 'Form not found or not published'], 404);
}

$schema = $repo->decodeSchema($form);

$turnstileReason = turnstile_verify_reject_reason($_POST, $schema);
if ($turnstileReason !== null) {
    json_response(['error' => $turnstileReason], 429);
}
$config = app_config();
$maxBytes = (int) ($config['max_upload_bytes'] ?? 10485760);
$allowedMimes = $config['allowed_upload_mimes'] ?? [];
$uploadSession = normalize_upload_session_id(trim((string) ($_POST['upload_session'] ?? '')));

$data = [];
$filesMeta = [];
$errors = [];
$answersById = collect_posted_answers_by_id($schema, $_POST);

$pageVisible = true;
foreach ($schema['fields'] as $field) {
    $type = $field['type'];
    $name = $field['name'];
    $id = $field['id'];

    if ($type === 'page_break') {
        $pageVisible = form_field_is_visible($field, $answersById);
        continue;
    }
    if (in_array($type, ['heading', 'paragraph'], true)) {
        continue;
    }

    $visible = $pageVisible && form_field_is_visible($field, $answersById);
    if (!$visible) {
        // Later conditions must see a skipped answer as blank, matching the browser.
        $answersById[$id] = $type === 'checkbox' ? [] : '';
        if ($type === 'checkbox') {
            $data[$name] = [];
        } elseif (!in_array($type, ['file', 'image'], true)) {
            $data[$name] = '';
        }
        continue;
    }

    if ($type === 'checkbox') {
        $raw = $_POST[$name] ?? [];
        $values = is_array($raw) ? array_map('strval', $raw) : [];
        $choiceError = validate_checkbox_field_values(
            (string) $field['label'],
            $values,
            $field,
            !empty($field['required'])
        );
        if ($choiceError !== null) {
            $errors[] = $choiceError;
        }
        $data[$name] = $values;
        continue;
    }

    if ($type === 'partners') {
        $data[$name] = partners_field_from_post($field, $_POST, $errors);
        continue;
    }

    if ($type === 'payment') {
        [$paymentData, $paymentFiles] = payment_field_from_post(
            $field,
            $form,
            $schema,
            $uploadSession,
            $_POST,
            $maxBytes,
            $allowedMimes,
            $errors
        );
        $data = array_merge($data, $paymentData);
        foreach ($paymentFiles as $meta) {
            $filesMeta[] = $meta;
        }
        continue;
    }

    if (in_array($type, ['file', 'image'], true)) {
        [$fileValue, $fieldFilesMeta] = process_field_file_uploads(
            $field,
            $form,
            $schema,
            $uploadSession,
            $_POST,
            $maxBytes,
            $allowedMimes,
            $errors
        );
        $data[$name] = $fileValue;
        foreach ($fieldFilesMeta as $meta) {
            $filesMeta[] = $meta;
        }
        continue;
    }

    $value = trim((string) ($_POST[$name] ?? ''));
    $result = validate_scalar_form_field($field, $value, true, $_POST);
    foreach ($result['errors'] as $err) {
        $errors[] = $err;
    }
    $data[$name] = $result['value'];
    foreach ($result['extra'] as $extraKey => $extraVal) {
        $data[$extraKey] = $extraVal;
    }

    if ($type === 'yes_no' && in_array($result['value'], ['yes', 'no'], true)) {
        foreach (yes_no_follow_ups_for_answer($field, $result['value']) as $followUp) {
            $pseudo = yes_no_follow_up_as_field($field, $followUp);
            if (!in_array($pseudo['type'], ['file', 'image'], true)) {
                continue;
            }
            [$fileValue, $fieldFilesMeta] = process_field_file_uploads(
                $pseudo,
                $form,
                $schema,
                $uploadSession,
                $_POST,
                $maxBytes,
                $allowedMimes,
                $errors
            );
            $data[(string) $pseudo['name']] = $fileValue;
            foreach ($fieldFilesMeta as $meta) {
                $filesMeta[] = $meta;
            }
        }
    }
}

$taxYear = null;
$taxYearCfg = $schema['settings']['taxYear'] ?? [];
if (!empty($taxYearCfg['enabled'])) {
    $taxYear = (int) ($_POST['tax_year'] ?? 0);
    $allowed = $taxYearCfg['years'] ?? [];
    if ($taxYear < 1 || !in_array($taxYear, $allowed, true)) {
        $errors[] = 'Please select a valid tax year.';
    }
}

if ($errors) {
    upload_journal_rollback();
    json_response(['error' => implode(' ', $errors), 'errors' => $errors], 422);
}

$contentSpam = form_spam_content_reject_reason(array_merge($_POST, $data), $slug);
if ($contentSpam !== null) {
    upload_journal_rollback();
    error_log('Form spam blocked (post-validate content) from ' . form_spam_client_ip() . ': ' . $contentSpam);
    json_response(['error' => 'Unable to submit right now. Please try again later.'], 429);
}

if ($slug === document_submission_form_slug()) {
    document_submission_validate($data, $errors);
    if ($errors) {
        upload_journal_rollback();
        json_response(['error' => implode(' ', $errors), 'errors' => $errors], 422);
    }
}

if ($slug === contact_form_slug()) {
    contact_form_validate_lead($data, $errors);
    if ($errors) {
        upload_journal_rollback();
        json_response(['error' => implode(' ', $errors), 'errors' => $errors], 422);
    }
}

try {
    $submissionId = $repo->saveSubmission((int) $form['id'], $data, $filesMeta, $taxYear > 0 ? $taxYear : null);
} catch (Throwable $e) {
    upload_journal_rollback();
    throw $e;
}
upload_journal_commit();
form_spam_record_hit($slug);
sync_submission_partners_from_data($submissionId, $schema, $data);

$clientRepo = new ClientRepository();
if ($slug === document_submission_form_slug()) {
    document_submission_after_save($submissionId, $data);
} else {
    $clientRepo->linkFromSubmission([
        'id' => $submissionId,
        'data_json' => json_encode($data, JSON_UNESCAPED_UNICODE),
    ], $schema, true);
}
(new SubmissionPaymentRepository())->recordFromSubmission($submissionId, (int) $form['id'], $schema['fields'], $data);

$adminEmailOk = send_submission_notification_emails(
    $form,
    $schema,
    $submissionId,
    $data,
    $taxYear > 0 ? $taxYear : null
);

$response = [
    'ok' => true,
    'message' => $schema['settings']['successMessage'] ?? 'Thank you!',
];

// Conversion token only after DB save + required admin email delivery.
if ($adminEmailOk) {
    $lead = conversion_issue_lead($slug, $submissionId);
    if ($lead !== null) {
        $response['conversion'] = $lead;
    }
}

$payTarget = submission_elavon_pay_target($submissionId, $schema, $data);
if ($payTarget !== null) {
    $submission = $repo->findSubmission($submissionId);
    if ($submission) {
        $response['pay_url'] = submission_pay_url($submission);
        $response['pay_amount'] = $payTarget['amount'];
        $response['pay_amount_label'] = payment_format_amount($payTarget['amount']);
    }
} else {
    // Card chosen but gateway off / amount missing — surface why the pay button is absent.
    foreach ($schema['fields'] as $field) {
        if (($field['type'] ?? '') !== 'payment') {
            continue;
        }
        $value = trim((string) ($data[(string) ($field['name'] ?? '')] ?? ''));
        $method = $value !== '' ? payment_method_for_value($field, $value) : null;
        if ($method === null || ($method['recordAs'] ?? '') !== 'credit_card') {
            continue;
        }
        if (payment_field_amount($field) <= 0) {
            $response['pay_unavailable'] = 'Card payment needs an amount on this form’s Advance payment field.';
        } elseif (!elavon_enabled()) {
            $response['pay_unavailable'] = 'Card payment is not enabled in this environment yet. Ask the site admin to turn on Elavon.';
        }
        break;
    }
}

json_response($response);

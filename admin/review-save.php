<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/bootstrap.php';
Auth::requireLogin();
Auth::requireCapability('reviews.manage');

if (partner_user_id() !== null) {
    $_SESSION['flash_error'] = 'This area is only available to admins.';
    header('Location: /admin/');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/reviews');
    exit;
}

if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
    $_SESSION['flash_error'] = 'Invalid request.';
    header('Location: /admin/reviews');
    exit;
}

$editId = isset($_POST['id']) ? (int) $_POST['id'] : null;
$repo = new ReviewRepository();
$existing = $editId ? $repo->find($editId) : null;

if ($editId && !$existing) {
    $_SESSION['flash_error'] = 'Review not found.';
    header('Location: /admin/reviews');
    exit;
}

$authorName = trim((string) ($_POST['author_name'] ?? ''));
$authorPhoto = trim((string) ($_POST['author_photo_url'] ?? ''));
$rating = (int) ($_POST['rating'] ?? 5);
$reviewText = trim((string) ($_POST['review_text'] ?? ''));
$reviewedAt = trim((string) ($_POST['reviewed_at'] ?? ''));
$reviewUrl = trim((string) ($_POST['review_url'] ?? ''));
$sortOrder = (int) ($_POST['sort_order'] ?? 0);
$isPublished = !empty($_POST['is_published']);

$errors = [];
if ($authorName === '') {
    $errors[] = 'Author name is required.';
}
if ($reviewText === '') {
    $errors[] = 'Review text is required.';
}
if ($rating < 1 || $rating > 5) {
    $errors[] = 'Rating must be between 1 and 5.';
}
if ($authorPhoto !== '' && !preg_match('#^https?://#i', $authorPhoto)) {
    $errors[] = 'Author photo URL must start with http:// or https://.';
}
if ($reviewUrl !== '' && !preg_match('#^https?://#i', $reviewUrl)) {
    $errors[] = 'Google review link must start with http:// or https://.';
}
if ($reviewedAt !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $reviewedAt)) {
    $errors[] = 'Review date must be a valid date.';
}

if ($errors !== []) {
    $_SESSION['review_errors'] = $errors;
    $_SESSION['review_old'] = $_POST;
    header('Location: /admin/review-edit' . ($editId ? '?id=' . $editId : ''));
    exit;
}

$data = [
    'author_name' => $authorName,
    'author_photo_url' => $authorPhoto,
    'rating' => $rating,
    'review_text' => $reviewText,
    'reviewed_at' => $reviewedAt,
    'review_url' => $reviewUrl,
    'sort_order' => $sortOrder,
    'is_published' => $isPublished,
    'source' => $existing['source'] ?? 'manual',
    'external_id' => $existing['external_id'] ?? null,
];

if ($editId) {
    $repo->update($editId, $data);
    ActivityLog::record('review.updated', 'review', $editId, ['author_name' => $authorName]);
    $_SESSION['flash_success'] = 'Review updated.';
    header('Location: /admin/review-edit?id=' . $editId);
    exit;
}

$id = $repo->create($data);
ActivityLog::record('review.created', 'review', $id, ['author_name' => $authorName]);
$_SESSION['flash_success'] = 'Review added.';
header('Location: /admin/reviews');
exit;

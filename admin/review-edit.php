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

$repo = new ReviewRepository();
$editId = isset($_GET['id']) ? (int) $_GET['id'] : null;
$review = $editId ? $repo->find($editId) : null;

if ($editId && !$review) {
    header('Location: /admin/reviews');
    exit;
}

$errors = $_SESSION['review_errors'] ?? [];
$old = $_SESSION['review_old'] ?? [];
unset($_SESSION['review_errors'], $_SESSION['review_old']);

$authorName = (string) ($old['author_name'] ?? $review['author_name'] ?? '');
$authorPhoto = (string) ($old['author_photo_url'] ?? $review['author_photo_url'] ?? '');
$rating = (string) ($old['rating'] ?? ($review['rating'] ?? '5'));
$reviewText = (string) ($old['review_text'] ?? $review['review_text'] ?? '');
$reviewedAt = (string) ($old['reviewed_at'] ?? ($review['reviewed_at'] ?? date('Y-m-d')));
$reviewUrl = (string) ($old['review_url'] ?? $review['review_url'] ?? '');
$sortOrder = (string) ($old['sort_order'] ?? ($review['sort_order'] ?? $repo->nextSortOrder()));
$isPublished = array_key_exists('is_published', $old)
    ? !empty($old['is_published'])
    : ($review ? !empty($review['is_published']) : true);

$csrf = Auth::csrfToken();
$pageTitle = $review ? 'Edit review' : 'Add review';
$activeNav = 'reviews';
require __DIR__ . '/includes/layout-start.php';
?>
<div class="admin-header">
  <h1><?= $review ? 'Edit review' : 'Add review' ?></h1>
  <a href="/admin/reviews" class="admin-btn admin-btn-secondary">← All reviews</a>
</div>

<?php if ($errors): ?>
  <div class="admin-alert admin-alert-error">
    <ul style="margin:0;padding-left:1.25rem;">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="admin-card" style="max-width:40rem;">
  <form method="post" action="/admin/review-save">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <?php if ($review): ?>
      <input type="hidden" name="id" value="<?= (int) $review['id'] ?>">
    <?php endif; ?>

    <div class="admin-field">
      <label for="review-author">Author name <span class="required">*</span></label>
      <input type="text" id="review-author" name="author_name" required value="<?= e($authorName) ?>"
        placeholder="e.g. Jane Smith">
    </div>

    <div class="admin-field">
      <label for="review-photo">Author photo URL</label>
      <input type="url" id="review-photo" name="author_photo_url" value="<?= e($authorPhoto) ?>"
        placeholder="https://… (optional; initials used if empty)">
    </div>

    <div class="admin-fields-2col">
      <div class="admin-field">
        <label for="review-rating">Rating <span class="required">*</span></label>
        <select id="review-rating" name="rating" required>
          <?php for ($i = 5; $i >= 1; $i--): ?>
            <option value="<?= $i ?>" <?= (int) $rating === $i ? 'selected' : '' ?>><?= $i ?> star<?= $i === 1 ? '' : 's' ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="admin-field">
        <label for="review-date">Review date</label>
        <input type="date" id="review-date" name="reviewed_at" value="<?= e($reviewedAt) ?>">
      </div>
    </div>

    <div class="admin-field">
      <label for="review-text">Review text <span class="required">*</span></label>
      <textarea id="review-text" name="review_text" rows="6" required
        placeholder="What the customer wrote…"><?= e($reviewText) ?></textarea>
    </div>

    <div class="admin-field">
      <label for="review-url">Google review link</label>
      <input type="url" id="review-url" name="review_url" value="<?= e($reviewUrl) ?>"
        placeholder="https://www.google.com/maps/…">
      <small class="admin-field-hint">Opens the original Google review / contributor page from the homepage card.</small>
    </div>

    <div class="admin-fields-2col">
      <div class="admin-field">
        <label for="review-sort">Sort order</label>
        <input type="number" id="review-sort" name="sort_order" step="1" value="<?= e($sortOrder) ?>">
        <small class="admin-field-hint">Lower numbers appear first.</small>
      </div>
      <div class="admin-field">
        <label class="admin-checkbox-label" style="margin-top:1.75rem;">
          <input type="checkbox" name="is_published" value="1" <?= $isPublished ? 'checked' : '' ?>>
          <span>Published on homepage</span>
        </label>
      </div>
    </div>

    <div class="admin-form-actions">
      <button type="submit" class="admin-btn admin-btn-primary"><?= $review ? 'Save changes' : 'Add review' ?></button>
      <a href="/admin/reviews" class="admin-btn admin-btn-secondary">Cancel</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/includes/layout-end.php'; ?>

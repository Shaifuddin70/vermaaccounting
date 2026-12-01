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

$action = (string) ($_POST['action'] ?? '');
$repo = new ReviewRepository();

if ($action === 'sync_google') {
    $result = GoogleReviewsSync::syncFromConfig($repo);
    if (!empty($result['ok'])) {
        ActivityLog::record('review.synced_google', 'review', null, [
            'created' => $result['created'] ?? 0,
            'updated' => $result['updated'] ?? 0,
            'fetched' => $result['fetched'] ?? 0,
        ]);
        $_SESSION['flash_success'] = (string) ($result['message'] ?? 'Reviews synced.');
    } else {
        $_SESSION['flash_error'] = (string) ($result['message'] ?? 'Sync failed.');
    }
    header('Location: /admin/reviews');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$review = $id > 0 ? $repo->find($id) : null;

if (!$review) {
    $_SESSION['flash_error'] = 'Review not found.';
    header('Location: /admin/reviews');
    exit;
}

if ($action === 'delete') {
    $repo->delete($id);
    ActivityLog::record('review.deleted', 'review', $id, ['author_name' => $review['author_name'] ?? '']);
    $_SESSION['flash_success'] = 'Review deleted.';
} elseif ($action === 'toggle') {
    $repo->setPublished($id, empty($review['is_published']));
    $_SESSION['flash_success'] = empty($review['is_published']) ? 'Review published.' : 'Review unpublished.';
}

header('Location: /admin/reviews');
exit;

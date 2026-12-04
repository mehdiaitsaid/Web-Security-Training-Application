<?php
/**
 * User Profile Page
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

init_session();
require_login();

$sessionUser = current_user();
$userDetails = null;
$comments    = [];

try {
    $conn = get_db_connection();

    $stmt = $conn->prepare(
        "SELECT id, username, email, full_name, role, created_at FROM users WHERE id = ? LIMIT 1"
    );
    $stmt->bind_param('i', $sessionUser['id']);
    $stmt->execute();
    $userDetails = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $cStmt = $conn->prepare("
        SELECT c.id, c.content, c.created_at, p.id AS product_id, p.name AS product_name
        FROM comments c
        INNER JOIN products p ON p.id = c.product_id
        WHERE c.user_id = ?
        ORDER BY c.created_at DESC, c.id DESC
    ");
    $cStmt->bind_param('i', $sessionUser['id']);
    $cStmt->execute();
    $comments = $cStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $cStmt->close();

    $conn->close();
} catch (Throwable $e) {
    set_flash('danger', 'Unable to load your profile.');
}

$pageTitle = 'My Profile';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4 text-center">
                    <div class="avatar-circle avatar-lg bg-primary-dark text-white mx-auto mb-3">
                        <?= e(get_initials($userDetails['full_name'] ?? $sessionUser['full_name'])) ?>
                    </div>
                    <h1 class="h5 fw-bold mb-1"><?= e($userDetails['full_name'] ?? $sessionUser['full_name']) ?></h1>
                    <p class="text-muted small mb-2">@<?= e($userDetails['username'] ?? $sessionUser['username']) ?></p>
                    <?php if (($userDetails['role'] ?? $sessionUser['role']) === 'admin'): ?>
                        <span class="badge bg-warning text-dark">ADMIN</span>
                    <?php else: ?>
                        <span class="badge bg-info text-dark">USER</span>
                    <?php endif; ?>

                    <hr class="my-4">

                    <div class="text-start small">
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Email</span>
                            <span class="fw-medium"><?= e($userDetails['email'] ?? '—') ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Member Since</span>
                            <span class="fw-medium">
                                <?= isset($userDetails['created_at']) ? e(date('M d, Y', strtotime($userDetails['created_at']))) : '—' ?>
                            </span>
                        </div>
                        <div class="d-flex justify-content-between py-2">
                            <span class="text-muted">Published Comments</span>
                            <span class="fw-bold text-primary-dark"><?= count($comments) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2 class="h5 fw-bold mb-0">
                            <i class="bi bi-chat-dots me-2 text-primary"></i>My Comment History
                        </h2>
                        <span class="badge bg-light text-dark border"><?= count($comments) ?> total</span>
                    </div>

                    <?php if (empty($comments)): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-chat-square fs-2 d-block mb-2"></i>
                            You haven't posted any product comments yet.
                        </div>
                    <?php else: ?>
                        <div class="vstack gap-3">
                            <?php foreach ($comments as $comment): ?>
                                <div class="border rounded-3 p-3 bg-light bg-opacity-50">
                                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                        <a href="<?= e(base_url('product.php?id=' . (int) $comment['product_id'])) ?>" class="fw-semibold text-decoration-none text-primary-dark">
                                            <?= e($comment['product_name']) ?>
                                        </a>
                                        <span class="small text-muted">
                                            <?= e(date('M d, Y \a\t H:i', strtotime($comment['created_at']))) ?>
                                        </span>
                                    </div>
                                    <p class="mb-0 text-dark small"><?= nl2br(e($comment['content'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

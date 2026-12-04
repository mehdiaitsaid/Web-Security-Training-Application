<?php
/**
 * Admin Comment Management
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

init_session();
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Invalid request token.');
        redirect('admin/comments.php');
    }

    $commentId = filter_input(INPUT_POST, 'comment_id', FILTER_VALIDATE_INT);
    if ($commentId && $commentId > 0) {
        try {
            $conn = get_db_connection();
            $stmt = $conn->prepare("DELETE FROM comments WHERE id = ?");
            $stmt->bind_param('i', $commentId);
            $stmt->execute();
            $stmt->close();
            $conn->close();
            set_flash('success', 'Comment deleted.');
        } catch (Throwable $e) {
            set_flash('danger', 'Unable to delete comment.');
        }
    }

    redirect('admin/comments.php');
}

$comments = [];
try {
    $conn = get_db_connection();
    $res = $conn->query("
        SELECT c.id, c.content, c.created_at, u.full_name, u.username, p.id AS product_id, p.name AS product_name
        FROM comments c
        INNER JOIN users u ON u.id = c.user_id
        INNER JOIN products p ON p.id = c.product_id
        ORDER BY c.created_at DESC, c.id DESC
    ");
    $comments = $res->fetch_all(MYSQLI_ASSOC);
    $conn->close();
} catch (Throwable $e) {
    set_flash('danger', 'Unable to load comments.');
}

render_admin_shell_start('Comment Management', 'comments');
?>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0">Customer Comments (<?= count($comments) ?>)</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Author</th>
                    <th>Product</th>
                    <th>Comment</th>
                    <th>Date</th>
                    <th class="text-end pe-4">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($comments)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-5">No comments found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($comments as $c): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold text-dark"><?= e($c['full_name']) ?></div>
                                <div class="small text-muted">@<?= e($c['username']) ?></div>
                            </td>
                            <td>
                                <a href="<?= e(base_url('product.php?id=' . (int) $c['product_id'])) ?>" class="text-decoration-none fw-medium">
                                    <?= e($c['product_name']) ?>
                                </a>
                            </td>
                            <td class="small text-dark" style="max-width: 360px;">
                                <?= e($c['content']) ?>
                            </td>
                            <td class="small text-muted text-nowrap">
                                <?= e(date('M d, Y H:i', strtotime($c['created_at']))) ?>
                            </td>
                            <td class="text-end pe-4">
                                <form method="post" class="d-inline" onsubmit="return confirm('Delete this comment?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="comment_id" value="<?= (int) $c['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Comment">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_admin_shell_end(); ?>

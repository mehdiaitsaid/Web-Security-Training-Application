<?php
/**
 * Admin User Management
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

init_session();
require_admin();

$currentAdmin = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Invalid request token.');
        redirect('admin/users.php');
    }

    $action   = $_POST['action'] ?? '';
    $targetId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

    if (!$targetId || $targetId <= 0) {
        set_flash('warning', 'Invalid user selected.');
        redirect('admin/users.php');
    }

    if ($targetId === $currentAdmin['id']) {
        set_flash('warning', 'You cannot modify or delete your own active administrator account.');
        redirect('admin/users.php');
    }

    try {
        $conn = get_db_connection();

        if ($action === 'toggle_role') {
            $newRole = ($_POST['new_role'] ?? '') === 'admin' ? 'admin' : 'user';
            $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->bind_param('si', $newRole, $targetId);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'User role updated.');
        } elseif ($action === 'delete_user') {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param('i', $targetId);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'User account deleted.');
        }

        $conn->close();
    } catch (Throwable $e) {
        set_flash('danger', 'Unable to update user account.');
    }

    redirect('admin/users.php');
}

$users = [];
try {
    $conn = get_db_connection();
    $res = $conn->query("
        SELECT id, full_name, username, email, role, created_at
        FROM users
        ORDER BY id ASC
    ");
    $users = $res->fetch_all(MYSQLI_ASSOC);
    $conn->close();
} catch (Throwable $e) {
    set_flash('danger', 'Unable to load users.');
}

render_admin_shell_start('User Management', 'users');
?>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0">Registered Accounts (<?= count($users) ?>)</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">ID</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Registered</th>
                    <th class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <?php $isSelf = ((int) $u['id'] === $currentAdmin['id']); ?>
                    <tr>
                        <td class="ps-4 text-muted">#<?= (int) $u['id'] ?></td>
                        <td class="fw-semibold text-dark"><?= e($u['full_name']) ?></td>
                        <td class="text-muted">@<?= e($u['username']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td>
                            <span class="badge <?= $u['role'] === 'admin' ? 'bg-warning text-dark' : 'bg-info-subtle text-info-emphasis' ?>">
                                <?= e(strtoupper($u['role'])) ?>
                            </span>
                        </td>
                        <td class="text-muted small"><?= e(date('M d, Y', strtotime($u['created_at']))) ?></td>
                        <td class="text-end pe-4">
                            <?php if ($isSelf): ?>
                                <span class="text-muted small">Current session</span>
                            <?php else: ?>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="toggle_role">
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <input type="hidden" name="new_role" value="<?= $u['role'] === 'admin' ? 'user' : 'admin' ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary me-1" title="Switch Role">
                                        <?= $u['role'] === 'admin' ? 'Make User' : 'Make Admin' ?>
                                    </button>
                                </form>
                                <form method="post" class="d-inline" onsubmit="return confirm('Delete this user account?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete User">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_admin_shell_end(); ?>

<?php
/**
 * Customer Registration Page
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

init_session();

if (is_logged_in()) {
    redirect('products.php');
}

$errors   = [];
$fullName = '';
$username = '';
$email    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName        = trim((string) ($_POST['full_name'] ?? ''));
    $username        = trim((string) ($_POST['username'] ?? ''));
    $email           = trim((string) ($_POST['email'] ?? ''));
    $password        = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($fullName === '' || strlen($fullName) < 2) {
        $errors[] = 'Full name must be at least 2 characters.';
    }
    if ($username === '' || !preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
        $errors[] = 'Username must be 3–50 characters and contain only letters, numbers, dots, underscores, or hyphens.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        try {
            $conn = get_db_connection();

            $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
            $check->bind_param('ss', $username, $email);
            $check->execute();
            $exists = $check->get_result()->fetch_assoc();
            $check->close();

            if ($exists) {
                $errors[] = 'An account with that username or email already exists.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $role = 'user'; // Always assign standard customer role

                $stmt = $conn->prepare(
                    "INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->bind_param('sssss', $username, $email, $hashedPassword, $fullName, $role);
                $stmt->execute();
                $stmt->close();

                set_flash('success', 'Your account has been created! Please sign in.');
                $conn->close();
                redirect('login.php');
            }

            $conn->close();
        } catch (Throwable $e) {
            $errors[] = 'Unable to create account right now. Please try again later.';
        }
    }
}

$pageTitle = 'Create Account';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center bg-primary-dark text-white rounded-3 p-3 mb-3">
                            <i class="bi bi-person-plus fs-3"></i>
                        </div>
                        <h1 class="h4 fw-bold mb-1">Create Account</h1>
                        <p class="text-muted small mb-0">Join <?= e(app_config('app_name', 'ShopLab')) ?> to browse and review products</p>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger py-2 small" role="alert">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" novalidate>
                        <div class="mb-3">
                            <label for="full_name" class="form-label fw-medium">Full Name</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" value="<?= e($fullName) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="username" class="form-label fw-medium">Username</label>
                            <input type="text" class="form-control" id="username" name="username" value="<?= e($username) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-medium">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-medium">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>

                        <div class="mb-4">
                            <label for="confirm_password" class="form-label fw-medium">Confirm Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i>Register
                        </button>
                    </form>

                    <div class="text-center mt-4 pt-3 border-top">
                        <span class="text-muted small">Already have an account?</span>
                        <a href="<?= e(base_url('login.php')) ?>" class="small fw-semibold text-decoration-none ms-1">Sign in</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

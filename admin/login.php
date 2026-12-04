<?php
/**
 * Administrator Authentication Page
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

init_session();

if (is_admin()) {
    redirect('admin/index.php');
}

$error    = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawUsername = (string) ($_POST['username'] ?? '');
    $username    = trim($rawUsername);
    $password    = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter your administrator username and password.';
    } else {
        try {
            $conn = get_db_connection();
            $authenticatedUser = null;

            if (is_exercise_enabled('admin_login_sqli')) {
                $sql = "SELECT id, username, full_name, role FROM users WHERE username = '" . $rawUsername . "' AND password = '" . $password . "' AND role = 'admin' LIMIT 1";
                try {
                    $res = $conn->query($sql);
                    if ($res && $res->num_rows > 0) {
                        $authenticatedUser = $res->fetch_assoc();
                    }
                } catch (mysqli_sql_exception $sqlEx) {
                    if (app_config('debug_mode', false)) {
                        $error = 'Database error: ' . $sqlEx->getMessage();
                    }
                }
            }

            // Standard password verification for legitimate administrator credentials
            if ($authenticatedUser === null && $error === null) {
                $stmt = $conn->prepare(
                    "SELECT id, username, full_name, password, role FROM users WHERE username = ? AND role = 'admin' LIMIT 1"
                );
                $stmt->bind_param('s', $username);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($row && password_verify($password, $row['password'])) {
                    $authenticatedUser = $row;
                }
            }

            $conn->close();

            if ($authenticatedUser !== null) {
                login_user($authenticatedUser);
                set_flash('success', 'Signed in to the administration dashboard.');
                redirect('admin/index.php');
            } elseif ($error === null) {
                $error = 'Invalid administrator credentials.';
            }
        } catch (Throwable $e) {
            $error = 'Authentication service is currently unavailable.';
        }
    }
}

$appName = (string) app_config('app_name', 'ShopLab');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — <?= e($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="bg-primary-dark min-vh-100 d-flex align-items-center justify-content-center py-5">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-lg rounded-4">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center bg-primary-dark text-info rounded-3 p-3 mb-3">
                            <i class="bi bi-shield-lock-fill fs-2"></i>
                        </div>
                        <h1 class="h4 fw-bold text-primary-dark mb-1"><?= e($appName) ?> Admin</h1>
                        <p class="text-muted small mb-0">Sign in to manage store operations</p>
                    </div>

                    <?php if ($error !== null): ?>
                        <div class="alert alert-danger py-2 small" role="alert">
                            <i class="bi bi-exclamation-triangle me-1"></i><?= e($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" novalidate>
                        <div class="mb-3">
                            <label for="username" class="form-label fw-medium">Username</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-person-badge text-muted"></i></span>
                                <input type="text" class="form-control" id="username" name="username" value="<?= e($username) ?>" required autofocus>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label fw-medium">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-key text-muted"></i></span>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Login
                        </button>
                    </form>

                    <div class="text-center mt-4 pt-3 border-top">
                        <a href="<?= e(base_url('index.php')) ?>" class="small text-decoration-none text-muted">
                            <i class="bi bi-arrow-left me-1"></i>Back to Store
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

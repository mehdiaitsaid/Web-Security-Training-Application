<?php
/**
 * Global Storefront Navigation Bar
 */
$user = current_user();
$appName = (string) app_config('app_name', 'ShopLab');
$scriptPath = $_SERVER['SCRIPT_NAME'] ?? '';
$isHome = basename($scriptPath) === 'index.php' && !str_contains($scriptPath, '/admin/');
$isProducts = in_array(basename($scriptPath), ['products.php', 'product.php'], true);
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary-dark shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= e(base_url('index.php')) ?>">
            <i class="bi bi-bag-check-fill text-info"></i>
            <span><?= e($appName) ?></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $isHome ? 'active fw-semibold' : '' ?>" href="<?= e(base_url('index.php')) ?>">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $isProducts ? 'active fw-semibold' : '' ?>" href="<?= e(base_url('products.php')) ?>">Products</a>
                </li>
                <?php if ($user !== null && $user['role'] === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(base_url('admin/index.php')) ?>">Dashboard</a>
                    </li>
                <?php endif; ?>
            </ul>

            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <?php if ($user === null): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($scriptPath) === 'login.php' ? 'active fw-semibold' : '' ?>" href="<?= e(base_url('login.php')) ?>">Login</a>
                    </li>
                    <li class="nav-item d-none d-lg-block text-white-50">|</li>
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm px-3" href="<?= e(base_url('register.php')) ?>">Register</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 text-white" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="avatar-circle avatar-sm"><?= e(get_initials($user['full_name'])) ?></span>
                            <span><?= e($user['full_name']) ?></span>
                            <?php if ($user['role'] === 'admin'): ?>
                                <span class="badge bg-warning text-dark">ADMIN</span>
                            <?php else: ?>
                                <span class="badge bg-info text-dark">USER</span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="userDropdown">
                            <li>
                                <a class="dropdown-item" href="<?= e(base_url('profile.php')) ?>">
                                    <i class="bi bi-person me-2"></i>My Profile
                                </a>
                            </li>
                            <?php if ($user['role'] === 'admin'): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= e(base_url('admin/index.php')) ?>">
                                        <i class="bi bi-speedometer2 me-2"></i>Dashboard
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="<?= e(base_url('logout.php')) ?>">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

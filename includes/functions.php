<?php
/**
 * Shared Helper Functions
 */

/**
 * Retrieve application configuration or a specific key.
 */
function app_config(?string $key = null, mixed $default = null): mixed
{
    static $config = null;

    if ($config === null) {
        $config = require __DIR__ . '/../config/app.php';
    }

    if ($key === null) {
        return $config;
    }

    return $config[$key] ?? $default;
}

/**
 * Check whether a specific laboratory exercise is enabled.
 */
function is_exercise_enabled(string $name): bool
{
    if (!app_config('lab_mode', false)) {
        return false;
    }

    $exercises = app_config('exercises', []);
    return !empty($exercises[$name]);
}

/**
 * Restrict access to localhost when lab_mode and restrict_to_localhost are enabled.
 */
function enforce_local_access(): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }

    if (!app_config('lab_mode', false) || !app_config('restrict_to_localhost', true)) {
        return;
    }

    $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = ['127.0.0.1', '::1'];

    if (!in_array($remoteAddr, $allowed, true)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>403 Forbidden</title></head>';
        echo '<body style="font-family:system-ui,sans-serif;padding:2rem;">';
        echo '<h1>403 Forbidden</h1><p>Access is restricted to localhost.</p></body></html>';
        exit;
    }
}

/**
 * Build an application URL relative to the configured base_url.
 */
function base_url(string $path = ''): string
{
    $base = rtrim((string) app_config('base_url', ''), '/');
    $path = ltrim($path, '/');

    if ($path === '') {
        return $base !== '' ? $base . '/' : '/';
    }

    return ($base !== '' ? $base : '') . '/' . $path;
}

/**
 * Safely HTML-encode output.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Format a numeric price with two decimal places and the configured currency.
 */
function format_price(float|int|string $amount): string
{
    $currency = e((string) app_config('currency', 'MAD'));
    return number_format((float) $amount, 2, '.', ',') . ' ' . $currency;
}

/**
 * Render a Bootstrap stock status badge.
 */
function stock_badge(int $stock): string
{
    if ($stock <= 0) {
        return '<span class="badge bg-danger-subtle text-danger border border-danger-subtle">Out of Stock</span>';
    }
    if ($stock <= 5) {
        return '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Low Stock (' . $stock . ')</span>';
    }
    return '<span class="badge bg-success-subtle text-success border border-success-subtle">In Stock (' . $stock . ')</span>';
}

/**
 * Store a flash message in the session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash message.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Redirect to a given application path and exit.
 */
function redirect(string $path): never
{
    header('Location: ' . base_url($path));
    exit;
}

/**
 * Extract up to two uppercase initials from a full name.
 */
function get_initials(string $fullName): string
{
    $parts = preg_split('/\s+/', trim($fullName)) ?: [];
    $initials = '';
    foreach ($parts as $part) {
        if ($part !== '') {
            $initials .= strtoupper(substr($part, 0, 1));
        }
        if (strlen($initials) >= 2) {
            break;
        }
    }
    return $initials !== '' ? $initials : 'U';
}

/**
 * Generate or return the session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify a submitted CSRF token.
 */
function verify_csrf_token(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || !is_string($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Render the opening HTML shell and responsive sidebar for administration pages.
 */
function render_admin_shell_start(string $title, string $activeNav): void
{
    $isAdminLayout = true;
    $pageTitle     = $title;
    $appName       = (string) app_config('app_name', 'ShopLab');
    $user          = current_user();
    $flash         = get_flash();

    require __DIR__ . '/header.php';

    $navItems = [
        'dashboard' => ['label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'href' => base_url('admin/index.php')],
        'products'  => ['label' => 'Products',  'icon' => 'bi-box-seam',     'href' => base_url('admin/products.php')],
        'users'     => ['label' => 'Users',     'icon' => 'bi-people',       'href' => base_url('admin/users.php')],
        'comments'  => ['label' => 'Comments',  'icon' => 'bi-chat-dots',    'href' => base_url('admin/comments.php')],
    ];
    ?>
    <div class="admin-wrapper d-flex flex-grow-1">
        <!-- Desktop Sidebar -->
        <aside class="admin-sidebar d-none d-lg-flex flex-column text-white p-3">
            <a href="<?= e(base_url('admin/index.php')) ?>" class="d-flex align-items-center gap-2 text-white text-decoration-none px-2 py-2 mb-3 border-bottom border-secondary border-opacity-25">
                <i class="bi bi-shield-lock-fill text-info fs-4"></i>
                <div>
                    <div class="fw-bold lh-1"><?= e($appName) ?></div>
                    <small class="text-white-50">Admin Panel</small>
                </div>
            </a>

            <ul class="nav nav-pills flex-column gap-1 mb-auto">
                <?php foreach ($navItems as $key => $item): ?>
                    <li class="nav-item">
                        <a href="<?= e($item['href']) ?>" class="nav-link text-white <?= $activeNav === $key ? 'active bg-primary' : 'link-light opacity-75' ?>">
                            <i class="bi <?= e($item['icon']) ?> me-2"></i><?= e($item['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <hr class="border-secondary border-opacity-25">
            <ul class="nav nav-pills flex-column gap-1">
                <li class="nav-item">
                    <a href="<?= e(base_url('index.php')) ?>" class="nav-link text-white-50">
                        <i class="bi bi-shop me-2"></i>Back to Store
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= e(base_url('logout.php')) ?>" class="nav-link text-danger-emphasis">
                        <i class="bi bi-box-arrow-right me-2"></i>Logout
                    </a>
                </li>
            </ul>
        </aside>

        <!-- Mobile Offcanvas Sidebar -->
        <div class="offcanvas offcanvas-start bg-primary-dark text-white" tabindex="-1" id="adminMobileSidebar" aria-labelledby="adminMobileSidebarLabel">
            <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
                <h5 class="offcanvas-title fw-bold" id="adminMobileSidebarLabel">
                    <i class="bi bi-shield-lock-fill text-info me-2"></i><?= e($appName) ?> Admin
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body d-flex flex-column">
                <ul class="nav nav-pills flex-column gap-1 mb-auto">
                    <?php foreach ($navItems as $key => $item): ?>
                        <li class="nav-item">
                            <a href="<?= e($item['href']) ?>" class="nav-link text-white <?= $activeNav === $key ? 'active bg-primary' : '' ?>">
                                <i class="bi <?= e($item['icon']) ?> me-2"></i><?= e($item['label']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <hr class="border-secondary border-opacity-25">
                <ul class="nav nav-pills flex-column gap-1">
                    <li class="nav-item">
                        <a href="<?= e(base_url('index.php')) ?>" class="nav-link text-white-50">
                            <i class="bi bi-shop me-2"></i>Back to Store
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= e(base_url('logout.php')) ?>" class="nav-link text-danger-emphasis">
                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Main Admin Content -->
        <div class="admin-content flex-grow-1 d-flex flex-column min-w-0">
            <header class="bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminMobileSidebar" aria-controls="adminMobileSidebar">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <h1 class="h5 fw-bold mb-0 text-primary-dark"><?= e($title) ?></h1>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="small text-muted d-none d-sm-inline"><?= e($user['full_name'] ?? 'Administrator') ?></span>
                    <span class="badge bg-warning text-dark">ADMIN</span>
                </div>
            </header>

            <main class="p-4 flex-grow-1">
                <?php if ($flash !== null): ?>
                    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-xs" role="alert">
                        <?= e($flash['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
    <?php
}

/**
 * Render the closing HTML shell for administration pages.
 */
function render_admin_shell_end(): void
{
    $isAdminLayout = true;
    ?>
            </main>
        </div>
    </div>
    <?php
    require __DIR__ . '/footer.php';
}

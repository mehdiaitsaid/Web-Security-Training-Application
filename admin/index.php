<?php
/**
 * Administrator Dashboard
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

init_session();
require_admin();

$stats = [
    'total_products'    => 0,
    'total_users'       => 0,
    'total_comments'    => 0,
    'total_stock'       => 0,
    'out_of_stock'      => 0,
    'inventory_value'   => 0.0,
];
$recentUsers    = [];
$recentProducts = [];
$recentComments = [];
$lowStockItems  = [];

try {
    $conn = get_db_connection();

    $prodStats = $conn->query("
        SELECT
            COUNT(*) AS total_products,
            COALESCE(SUM(stock), 0) AS total_stock,
            COALESCE(SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END), 0) AS out_of_stock,
            COALESCE(SUM(price * stock), 0) AS inventory_value
        FROM products
    ")->fetch_assoc();

    $stats['total_products']  = (int) $prodStats['total_products'];
    $stats['total_stock']     = (int) $prodStats['total_stock'];
    $stats['out_of_stock']    = (int) $prodStats['out_of_stock'];
    $stats['inventory_value'] = (float) $prodStats['inventory_value'];

    $stats['total_users']    = (int) $conn->query("SELECT COUNT(*) AS cnt FROM users")->fetch_assoc()['cnt'];
    $stats['total_comments'] = (int) $conn->query("SELECT COUNT(*) AS cnt FROM comments")->fetch_assoc()['cnt'];

    $recentUsers = $conn->query("
        SELECT id, full_name, username, role, created_at
        FROM users
        ORDER BY created_at DESC, id DESC
        LIMIT 5
    ")->fetch_all(MYSQLI_ASSOC);

    $recentProducts = $conn->query("
        SELECT id, name, category, price, stock, created_at
        FROM products
        ORDER BY created_at DESC, id DESC
        LIMIT 5
    ")->fetch_all(MYSQLI_ASSOC);

    $recentComments = $conn->query("
        SELECT c.id, c.content, c.created_at, u.full_name, p.name AS product_name
        FROM comments c
        INNER JOIN users u ON u.id = c.user_id
        INNER JOIN products p ON p.id = c.product_id
        ORDER BY c.created_at DESC, c.id DESC
        LIMIT 5
    ")->fetch_all(MYSQLI_ASSOC);

    $lowStockItems = $conn->query("
        SELECT id, name, category, stock, price
        FROM products
        WHERE stock <= 5
        ORDER BY stock ASC, name ASC
        LIMIT 8
    ")->fetch_all(MYSQLI_ASSOC);

    $conn->close();
} catch (Throwable $e) {
    set_flash('danger', 'Unable to load dashboard statistics.');
}

render_admin_shell_start('Dashboard', 'dashboard');
?>

<!-- Statistic Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body d-flex align-items-center gap-3 p-4">
                <div class="stat-icon bg-primary-subtle text-primary rounded-3">
                    <i class="bi bi-box-seam fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Products</div>
                    <div class="fs-4 fw-bold text-primary-dark"><?= $stats['total_products'] ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body d-flex align-items-center gap-3 p-4">
                <div class="stat-icon bg-info-subtle text-info-emphasis rounded-3">
                    <i class="bi bi-people fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small">Registered Users</div>
                    <div class="fs-4 fw-bold text-primary-dark"><?= $stats['total_users'] ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body d-flex align-items-center gap-3 p-4">
                <div class="stat-icon bg-secondary-subtle text-secondary rounded-3">
                    <i class="bi bi-chat-dots fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Comments</div>
                    <div class="fs-4 fw-bold text-primary-dark"><?= $stats['total_comments'] ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body d-flex align-items-center gap-3 p-4">
                <div class="stat-icon bg-success-subtle text-success rounded-3">
                    <i class="bi bi-stack fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Available Stock</div>
                    <div class="fs-4 fw-bold text-primary-dark"><?= number_format($stats['total_stock']) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body d-flex align-items-center gap-3 p-4">
                <div class="stat-icon bg-danger-subtle text-danger rounded-3">
                    <i class="bi bi-exclamation-octagon fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small">Out-of-Stock Products</div>
                    <div class="fs-4 fw-bold text-danger"><?= $stats['out_of_stock'] ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body d-flex align-items-center gap-3 p-4">
                <div class="stat-icon bg-warning-subtle text-warning-emphasis rounded-3">
                    <i class="bi bi-currency-exchange fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Inventory Value</div>
                    <div class="fs-5 fw-bold text-primary-dark"><?= format_price($stats['inventory_value']) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Secondary Sections -->
<div class="row g-4">
    <!-- Low Stock Products -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-exclamation-triangle text-warning me-2"></i>Low &amp; Out-of-Stock Products</h2>
                <a href="<?= e(base_url('admin/products.php')) ?>" class="btn btn-sm btn-outline-primary">Manage</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Product</th>
                            <th>Category</th>
                            <th class="text-end pe-3">Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($lowStockItems)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-4">All products are well stocked.</td></tr>
                        <?php else: ?>
                            <?php foreach ($lowStockItems as $item): ?>
                                <tr>
                                    <td class="ps-3 fw-medium"><?= e($item['name']) ?></td>
                                    <td class="text-muted"><?= e($item['category']) ?></td>
                                    <td class="text-end pe-3"><?= stock_badge((int) $item['stock']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recently Registered Users -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-person-check text-primary me-2"></i>Recently Registered Users</h2>
                <a href="<?= e(base_url('admin/users.php')) ?>" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Name</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th class="text-end pe-3">Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentUsers as $u): ?>
                            <tr>
                                <td class="ps-3 fw-medium"><?= e($u['full_name']) ?></td>
                                <td class="text-muted">@<?= e($u['username']) ?></td>
                                <td>
                                    <span class="badge <?= $u['role'] === 'admin' ? 'bg-warning text-dark' : 'bg-info-subtle text-info-emphasis' ?>">
                                        <?= e(strtoupper($u['role'])) ?>
                                    </span>
                                </td>
                                <td class="text-end pe-3 text-muted"><?= e(date('M d, Y', strtotime($u['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recently Added Products -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-bag-plus text-success me-2"></i>Recently Added Products</h2>
                <a href="<?= e(base_url('admin/products.php')) ?>" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Product</th>
                            <th>Category</th>
                            <th class="text-end pe-3">Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentProducts as $p): ?>
                            <tr>
                                <td class="ps-3 fw-medium"><?= e($p['name']) ?></td>
                                <td class="text-muted"><?= e($p['category']) ?></td>
                                <td class="text-end pe-3 fw-semibold"><?= format_price($p['price']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Customer Comments -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-chat-left-quote text-info me-2"></i>Recent Customer Comments</h2>
                <a href="<?= e(base_url('admin/comments.php')) ?>" class="btn btn-sm btn-outline-primary">Manage</a>
            </div>
            <div class="card-body p-3">
                <?php if (empty($recentComments)): ?>
                    <p class="text-muted small mb-0 text-center py-3">No comments posted yet.</p>
                <?php else: ?>
                    <div class="vstack gap-2">
                        <?php foreach ($recentComments as $c): ?>
                            <div class="border rounded-3 p-2 bg-light bg-opacity-50 small">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-semibold text-primary-dark"><?= e($c['full_name']) ?></span>
                                    <span class="text-muted"><?= e($c['product_name']) ?></span>
                                </div>
                                <div class="text-dark"><?= e(mb_strimwidth($c['content'], 0, 120, '...')) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php render_admin_shell_end(); ?>

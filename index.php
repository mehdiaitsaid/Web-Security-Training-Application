<?php
/**
 * ShopLab Home Page
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

init_session();

$featuredProducts = [];
$recentProducts   = [];
$categories       = [];
$dbError          = false;

try {
    $conn = get_db_connection();

    $resFeatured = $conn->query(
        "SELECT id, name, description, price, stock, category FROM products WHERE stock > 0 ORDER BY price DESC LIMIT 4"
    );
    $featuredProducts = $resFeatured->fetch_all(MYSQLI_ASSOC);

    $resRecent = $conn->query(
        "SELECT id, name, description, price, stock, category, created_at FROM products ORDER BY created_at DESC, id DESC LIMIT 6"
    );
    $recentProducts = $resRecent->fetch_all(MYSQLI_ASSOC);

    $resCats = $conn->query(
        "SELECT category, COUNT(*) AS product_count FROM products GROUP BY category ORDER BY category ASC"
    );
    $categories = $resCats->fetch_all(MYSQLI_ASSOC);

    $conn->close();
} catch (Throwable $e) {
    $dbError = true;
}

$pageTitle = 'Home';
require __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-banner text-white py-5">
    <div class="container py-lg-4">
        <div class="row align-items-center gy-4">
            <div class="col-lg-7">
                <span class="badge bg-info text-dark mb-3 px-3 py-2 rounded-pill fw-semibold">
                    New Arrivals &amp; Everyday Tech
                </span>
                <h1 class="display-5 fw-bold mb-3">
                    Modern Hardware &amp; Accessories for Work and Study
                </h1>
                <p class="lead text-white-50 mb-4">
                    Explore curated laptops, displays, peripherals, networking gear, and storage solutions with transparent stock availability.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= e(base_url('products.php')) ?>" class="btn btn-info text-dark fw-semibold btn-lg px-4">
                        <i class="bi bi-grid me-2"></i>Explore All Products
                    </a>
                    <?php if (!is_logged_in()): ?>
                        <a href="<?= e(base_url('register.php')) ?>" class="btn btn-outline-light btn-lg px-4">
                            Create Account
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <div class="card bg-white bg-opacity-10 border-0 rounded-4 p-4 text-white">
                    <div class="row g-3 text-center">
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-white bg-opacity-10">
                                <i class="bi bi-laptop fs-2 text-info"></i>
                                <div class="mt-2 fw-semibold">Laptops</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-white bg-opacity-10">
                                <i class="bi bi-display fs-2 text-info"></i>
                                <div class="mt-2 fw-semibold">Monitors</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-white bg-opacity-10">
                                <i class="bi bi-hdd fs-2 text-info"></i>
                                <div class="mt-2 fw-semibold">Storage</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-white bg-opacity-10">
                                <i class="bi bi-router fs-2 text-info"></i>
                                <div class="mt-2 fw-semibold">Networking</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if ($dbError): ?>
    <div class="container py-5">
        <div class="alert alert-warning shadow-sm">
            <i class="bi bi-database-exclamation me-2"></i>
            The store catalog is not initialized yet. Please run <a href="<?= e(base_url('setup.php')) ?>" class="alert-link">setup.php</a> to initialize the database.
        </div>
    </div>
<?php else: ?>
    <!-- Categories -->
    <section class="py-5 bg-white border-bottom">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="h4 fw-bold mb-1">Shop by Category</h2>
                    <p class="text-muted small mb-0">Browse our organized product departments</p>
                </div>
                <a href="<?= e(base_url('products.php')) ?>" class="btn btn-sm btn-outline-primary">
                    View Catalog <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="row g-3">
                <?php foreach ($categories as $cat): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <a href="<?= e(base_url('products.php')) ?>" class="text-decoration-none">
                            <div class="card h-100 border shadow-xs rounded-3 category-card">
                                <div class="card-body d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold text-dark"><?= e($cat['category']) ?></div>
                                        <div class="small text-muted"><?= (int) $cat['product_count'] ?> items</div>
                                    </div>
                                    <i class="bi bi-chevron-right text-muted"></i>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="h4 fw-bold mb-1">Featured Products</h2>
                    <p class="text-muted small mb-0">Top-rated hardware currently in stock</p>
                </div>
            </div>
            <div class="row g-4">
                <?php foreach ($featuredProducts as $item): ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="card h-100 border-0 shadow-sm rounded-4 product-card">
                            <div class="card-body d-flex flex-column p-4">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bg-light text-secondary border"><?= e($item['category']) ?></span>
                                    <?= stock_badge((int) $item['stock']) ?>
                                </div>
                                <h3 class="h6 fw-bold mt-2 mb-2">
                                    <a href="<?= e(base_url('product.php?id=' . (int) $item['id'])) ?>" class="text-decoration-none text-dark stretched-link">
                                        <?= e($item['name']) ?>
                                    </a>
                                </h3>
                                <p class="text-muted small flex-grow-1 mb-3">
                                    <?= e(mb_strimwidth($item['description'], 0, 95, '...')) ?>
                                </p>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                    <span class="fw-bold text-primary-dark"><?= format_price($item['price']) ?></span>
                                    <span class="small text-primary fw-medium">Details <i class="bi bi-arrow-right"></i></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Recently Added Products -->
    <section class="py-5 bg-white border-top">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="h4 fw-bold mb-1">Recently Added</h2>
                    <p class="text-muted small mb-0">Latest additions to the <?= e(app_config('app_name', 'ShopLab')) ?> catalog</p>
                </div>
                <a href="<?= e(base_url('products.php')) ?>" class="btn btn-primary">
                    Explore All Products <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="row g-4">
                <?php foreach ($recentProducts as $item): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 border rounded-4 product-card">
                            <div class="card-body d-flex flex-column p-4">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small text-muted fw-medium"><?= e($item['category']) ?></span>
                                    <?= stock_badge((int) $item['stock']) ?>
                                </div>
                                <h3 class="h6 fw-bold mb-2">
                                    <a href="<?= e(base_url('product.php?id=' . (int) $item['id'])) ?>" class="text-decoration-none text-dark stretched-link">
                                        <?= e($item['name']) ?>
                                    </a>
                                </h3>
                                <p class="text-muted small flex-grow-1 mb-3">
                                    <?= e(mb_strimwidth($item['description'], 0, 110, '...')) ?>
                                </p>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                    <span class="fw-bold text-primary-dark"><?= format_price($item['price']) ?></span>
                                    <span class="small text-muted">View item</span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
/**
 * Product Catalog & Search Page
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

init_session();

$rawSearch = (string) ($_GET['search'] ?? '');
$search    = trim($rawSearch);
$products  = [];
$idByName  = [];
$error     = null;

try {
    $conn = get_db_connection();

    // Map product names to IDs so catalog rows link to product.php
    $mapRes = $conn->query("SELECT id, name FROM products");
    while ($mapRow = $mapRes->fetch_assoc()) {
        $idByName[$mapRow['name']] = (int) $mapRow['id'];
    }

    if (is_exercise_enabled('product_search_sqli')) {
        if ($search !== '') {
            $sql = "SELECT name, price, stock FROM products WHERE name LIKE '%" . $rawSearch . "%' ORDER BY name ASC";
        } else {
            $sql = "SELECT name, price, stock FROM products ORDER BY name ASC";
        }
        $res = $conn->query($sql);
        $products = $res->fetch_all(MYSQLI_ASSOC);
    } else {
        if ($search !== '') {
            $like = '%' . $search . '%';
            $stmt = $conn->prepare("SELECT name, price, stock FROM products WHERE name LIKE ? ORDER BY name ASC");
            $stmt->bind_param('s', $like);
            $stmt->execute();
            $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        } else {
            $res = $conn->query("SELECT name, price, stock FROM products ORDER BY name ASC");
            $products = $res->fetch_all(MYSQLI_ASSOC);
        }
    }

    $conn->close();
} catch (mysqli_sql_exception $e) {
    $error = app_config('debug_mode', false)
        ? 'Search error: ' . $e->getMessage()
        : 'Unable to complete the product search. Please refine your search term.';
} catch (Throwable $e) {
    $error = 'Unable to load products right now.';
}

$pageTitle = 'Products';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row align-items-center mb-4 gy-3">
        <div class="col-md-6">
            <h1 class="h3 fw-bold mb-1">Product Catalog</h1>
            <p class="text-muted small mb-0">
                Showing <?= count($products) ?> <?= count($products) === 1 ? 'product' : 'products' ?>
                <?php if ($search !== ''): ?>
                    for "<strong><?= e($search) ?></strong>"
                <?php endif; ?>
            </p>
        </div>
        <div class="col-md-6">
            <form method="get" action="<?= e(base_url('products.php')) ?>" class="d-flex gap-2">
                <div class="input-group shadow-xs">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input
                        type="text"
                        class="form-control border-start-0"
                        name="search"
                        placeholder="Search products by name..."
                        value="<?= e($search) ?>"
                        aria-label="Search products"
                    >
                    <button class="btn btn-primary px-4" type="submit">Search</button>
                </div>
                <?php if ($search !== ''): ?>
                    <a href="<?= e(base_url('products.php')) ?>" class="btn btn-outline-secondary">Clear</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <?php if ($error !== null): ?>
        <div class="alert alert-danger shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i><?= e($error) ?>
        </div>
    <?php elseif (empty($products)): ?>
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body text-center py-5">
                <i class="bi bi-search fs-1 text-muted d-block mb-3"></i>
                <h2 class="h5 fw-bold">No Products Found</h2>
                <p class="text-muted mb-3">No products matched your search criteria.</p>
                <a href="<?= e(base_url('products.php')) ?>" class="btn btn-outline-primary">Show All Products</a>
            </div>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-4 py-3">Product name</th>
                            <th scope="col" class="text-end py-3">Price</th>
                            <th scope="col" class="text-end pe-4 py-3">Remaining stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $row): ?>
                            <?php
                            $prodName  = (string) ($row['name'] ?? '');
                            $prodPrice = $row['price'] ?? '';
                            $prodStock = $row['stock'] ?? '';
                            $prodId    = $idByName[$prodName] ?? null;
                            ?>
                            <tr>
                                <td class="ps-4 fw-medium">
                                    <?php if ($prodId !== null): ?>
                                        <a href="<?= e(base_url('product.php?id=' . $prodId)) ?>" class="text-decoration-none text-primary-dark fw-semibold">
                                            <?= e($prodName) ?>
                                        </a>
                                    <?php else: ?>
                                        <span><?= e($prodName) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-semibold">
                                    <?php if (is_numeric($prodPrice)): ?>
                                        <?= format_price($prodPrice) ?>
                                    <?php else: ?>
                                        <?= e((string) $prodPrice) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <?php if (is_numeric($prodStock) && (string) (int) $prodStock === trim((string) $prodStock)): ?>
                                        <?php $stockInt = (int) $prodStock; ?>
                                        <?php if ($stockInt <= 0): ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">0 — Out of Stock</span>
                                        <?php elseif ($stockInt <= 5): ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><?= $stockInt ?> — Low Stock</span>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle"><?= $stockInt ?></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary"><?= e((string) $prodStock) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

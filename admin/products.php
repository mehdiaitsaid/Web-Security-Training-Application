<?php
/**
 * Admin Product Management
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

init_session();
require_admin();

$search   = trim((string) ($_GET['search'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));

$products   = [];
$categories = [];

try {
    $conn = get_db_connection();

    $catRes = $conn->query("SELECT DISTINCT category FROM products ORDER BY category ASC");
    while ($row = $catRes->fetch_assoc()) {
        $categories[] = $row['category'];
    }

    $where  = [];
    $params = [];
    $types  = '';

    if ($search !== '') {
        $where[]  = '(name LIKE ? OR description LIKE ?)';
        $like     = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $types   .= 'ss';
    }
    if ($category !== '') {
        $where[]  = 'category = ?';
        $params[] = $category;
        $types   .= 's';
    }

    $sql = "SELECT id, name, description, price, stock, category, created_at FROM products";
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY id DESC';

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $conn->close();
} catch (Throwable $e) {
    set_flash('danger', 'Unable to load products.');
}

render_admin_shell_start('Product Management', 'products');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="get" class="d-flex flex-wrap gap-2 flex-grow-1">
        <input type="text" name="search" class="form-control w-auto flex-grow-1" style="max-width: 280px;" placeholder="Search products..." value="<?= e($search) ?>">
        <select name="category" class="form-select w-auto">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline-primary">
            <i class="bi bi-funnel me-1"></i>Filter
        </button>
        <?php if ($search !== '' || $category !== ''): ?>
            <a href="<?= e(base_url('admin/products.php')) ?>" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
        <i class="bi bi-plus-lg me-1"></i>Add Product
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">ID</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th class="text-end">Price</th>
                    <th class="text-center">Stock</th>
                    <th class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">No products found matching your criteria.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td class="ps-4 text-muted">#<?= (int) $p['id'] ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= e($p['name']) ?></div>
                                <div class="small text-muted"><?= e(mb_strimwidth($p['description'], 0, 70, '...')) ?></div>
                            </td>
                            <td><span class="badge bg-light text-secondary border"><?= e($p['category']) ?></span></td>
                            <td class="text-end fw-semibold"><?= format_price($p['price']) ?></td>
                            <td class="text-center"><?= stock_badge((int) $p['stock']) ?></td>
                            <td class="text-end pe-4">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-primary me-1 js-edit-product"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editProductModal"
                                    data-id="<?= (int) $p['id'] ?>"
                                    data-name="<?= e($p['name']) ?>"
                                    data-description="<?= e($p['description']) ?>"
                                    data-price="<?= e((string) $p['price']) ?>"
                                    data-stock="<?= (int) $p['stock'] ?>"
                                    data-category="<?= e($p['category']) ?>"
                                >
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-danger js-delete-product"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteProductModal"
                                    data-id="<?= (int) $p['id'] ?>"
                                    data-name="<?= e($p['name']) ?>"
                                >
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= e(base_url('actions/add-product.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="addProductModalLabel">Add New Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="addName" class="form-label fw-medium">Product Name</label>
                        <input type="text" class="form-control" id="addName" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="addCategory" class="form-label fw-medium">Category</label>
                        <input type="text" class="form-control" id="addCategory" name="category" placeholder="e.g. Laptops, Monitors, Peripherals" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label for="addPrice" class="form-label fw-medium">Price (<?= e(app_config('currency', 'MAD')) ?>)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="addPrice" name="price" required>
                        </div>
                        <div class="col-6">
                            <label for="addStock" class="form-label fw-medium">Stock</label>
                            <input type="number" min="0" class="form-control" id="addStock" name="stock" value="0" required>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label for="addDescription" class="form-label fw-medium">Description</label>
                        <textarea class="form-control" id="addDescription" name="description" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Product Modal -->
<div class="modal fade" id="editProductModal" tabindex="-1" aria-labelledby="editProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= e(base_url('actions/update-product.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" id="editId">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProductModalLabel">Edit Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="editName" class="form-label fw-medium">Product Name</label>
                        <input type="text" class="form-control" id="editName" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="editCategory" class="form-label fw-medium">Category</label>
                        <input type="text" class="form-control" id="editCategory" name="category" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label for="editPrice" class="form-label fw-medium">Price (<?= e(app_config('currency', 'MAD')) ?>)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="editPrice" name="price" required>
                        </div>
                        <div class="col-6">
                            <label for="editStock" class="form-label fw-medium">Stock</label>
                            <input type="number" min="0" class="form-control" id="editStock" name="stock" required>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label for="editDescription" class="form-label fw-medium">Description</label>
                        <textarea class="form-control" id="editDescription" name="description" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Product Modal -->
<div class="modal fade" id="deleteProductModal" tabindex="-1" aria-labelledby="deleteProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= e(base_url('actions/delete-product.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" id="deleteId">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteProductModalLabel">Delete Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete <strong id="deleteName"></strong>? This will also remove any associated customer comments.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php render_admin_shell_end(); ?>

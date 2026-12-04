<?php
/**
 * Product Details & Customer Comments Page
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

init_session();

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$product   = null;
$comments  = [];
$error     = null;

if (!$productId || $productId <= 0) {
    $error = 'Invalid product identifier.';
} else {
    try {
        $conn = get_db_connection();

        $stmt = $conn->prepare("SELECT id, name, description, price, stock, category, created_at FROM products WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($product) {
            $cStmt = $conn->prepare("
                SELECT c.id, c.content, c.created_at, u.full_name, u.username
                FROM comments c
                INNER JOIN users u ON u.id = c.user_id
                WHERE c.product_id = ?
                ORDER BY c.created_at DESC, c.id DESC
            ");
            $cStmt->bind_param('i', $productId);
            $cStmt->execute();
            $comments = $cStmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $cStmt->close();
        } else {
            $error = 'Product not found.';
        }

        $conn->close();
    } catch (Throwable $e) {
        $error = 'Unable to load product details.';
    }
}

$pageTitle = $product ? $product['name'] : 'Product Details';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= e(base_url('index.php')) ?>" class="text-decoration-none">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= e(base_url('products.php')) ?>" class="text-decoration-none">Products</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($product['name'] ?? 'Details') ?></li>
        </ol>
    </nav>

    <?php if ($error !== null): ?>
        <div class="alert alert-danger shadow-sm">
            <i class="bi bi-exclamation-circle me-2"></i><?= e($error) ?>
            <a href="<?= e(base_url('products.php')) ?>" class="alert-link ms-2">Back to catalog</a>
        </div>
    <?php else: ?>
        <!-- Two-Column Product Information & Purchase Summary -->
        <div class="row g-4 mb-5">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4 p-md-5">
                        <span class="badge bg-light text-secondary border mb-3"><?= e($product['category']) ?></span>
                        <h1 class="h2 fw-bold text-primary-dark mb-3"><?= e($product['name']) ?></h1>
                        <p class="text-secondary fs-6 lh-lg mb-4"><?= nl2br(e($product['description'])) ?></p>
                        <div class="d-flex flex-wrap gap-3 text-muted small pt-3 border-top">
                            <span><i class="bi bi-tag me-1"></i>Category: <strong><?= e($product['category']) ?></strong></span>
                            <span><i class="bi bi-calendar3 me-1"></i>Listed: <?= e(date('M d, Y', strtotime($product['created_at']))) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4 p-md-5 d-flex flex-column justify-content-between">
                        <div>
                            <div class="text-muted small text-uppercase fw-semibold mb-1">Unit Price</div>
                            <div class="display-6 fw-bold text-primary-dark mb-3"><?= format_price($product['price']) ?></div>

                            <div class="mb-4">
                                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                    <span class="text-muted">Availability</span>
                                    <?= stock_badge((int) $product['stock']) ?>
                                </div>
                                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                    <span class="text-muted">Remaining Stock</span>
                                    <span class="fw-semibold"><?= (int) $product['stock'] ?> units</span>
                                </div>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <?php if ((int) $product['stock'] > 0): ?>
                                <button type="button" class="btn btn-primary btn-lg" disabled>
                                    <i class="bi bi-cart-check me-2"></i>Available for Order
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn btn-secondary btn-lg" disabled>
                                    <i class="bi bi-x-circle me-2"></i>Currently Out of Stock
                                </button>
                            <?php endif; ?>
                            <a href="<?= e(base_url('products.php')) ?>" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-1"></i>Back to Products
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Customer Comments Section -->
        <div class="row">
            <div class="col-lg-12">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4 p-md-5">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h2 class="h4 fw-bold mb-0">
                                <i class="bi bi-chat-left-text me-2 text-primary"></i>Customer Comments
                                <span class="badge bg-light text-dark border ms-2"><?= count($comments) ?></span>
                            </h2>
                        </div>

                        <!-- Comment Submission Form -->
                        <?php if (is_logged_in()): ?>
                            <form method="post" action="<?= e(base_url('actions/add-comment.php')) ?>" class="mb-5">
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <div class="mb-3">
                                    <label for="commentContent" class="form-label fw-medium">Write a comment</label>
                                    <textarea
                                        class="form-control"
                                        id="commentContent"
                                        name="content"
                                        rows="3"
                                        placeholder="Share your experience with this product..."
                                        required
                                    ></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-send me-1"></i>Submit Comment
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-light border mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <span><i class="bi bi-info-circle me-2 text-primary"></i>Please sign in to leave a comment on this product.</span>
                                <a href="<?= e(base_url('login.php')) ?>" class="btn btn-sm btn-primary">Sign In</a>
                            </div>
                        <?php endif; ?>

                        <!-- Comments List -->
                        <?php if (empty($comments)): ?>
                            <p class="text-muted mb-0">No customer comments yet. Be the first to share a review.</p>
                        <?php else: ?>
                            <div class="vstack gap-3">
                                <?php foreach ($comments as $comment): ?>
                                    <div class="border rounded-3 p-3 bg-light bg-opacity-50">
                                        <div class="d-flex align-items-center gap-3 mb-2">
                                            <div class="avatar-circle bg-primary-dark text-white">
                                                <?= e(get_initials($comment['full_name'])) ?>
                                            </div>
                                            <div>
                                                <div class="fw-semibold text-dark"><?= e($comment['full_name']) ?></div>
                                                <div class="small text-muted">
                                                    <?= e(date('M d, Y \a\t H:i', strtotime($comment['created_at']))) ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="ps-5 text-dark">
                                            <?php if (is_exercise_enabled('stored_xss_comments')): ?>
                                                <?= $comment['content'] ?>
                                            <?php else: ?>
                                                <?= nl2br(e($comment['content'])) ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

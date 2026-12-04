<?php
/**
 * Action: Submit Product Comment
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

init_session();
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('products.php');
}

$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$content   = trim((string) ($_POST['content'] ?? ''));
$user      = current_user();

if (!$productId || $productId <= 0) {
    set_flash('danger', 'Invalid product selected.');
    redirect('products.php');
}

if ($content === '') {
    set_flash('warning', 'Comment content cannot be empty.');
    redirect('product.php?id=' . $productId);
}

try {
    $conn = get_db_connection();

    $check = $conn->prepare("SELECT id FROM products WHERE id = ? LIMIT 1");
    $check->bind_param('i', $productId);
    $check->execute();
    $exists = $check->get_result()->fetch_assoc();
    $check->close();

    if (!$exists) {
        $conn->close();
        set_flash('danger', 'Product not found.');
        redirect('products.php');
    }

    $stmt = $conn->prepare("INSERT INTO comments (product_id, user_id, content) VALUES (?, ?, ?)");
    $stmt->bind_param('iis', $productId, $user['id'], $content);
    $stmt->execute();
    $stmt->close();
    $conn->close();

    set_flash('success', 'Your comment has been published.');
} catch (Throwable $e) {
    set_flash('danger', 'Unable to save your comment.');
}

redirect('product.php?id=' . $productId);

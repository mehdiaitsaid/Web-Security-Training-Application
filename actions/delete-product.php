<?php
/**
 * Action: Delete Product (Admin)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

init_session();
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('danger', 'Invalid request.');
    redirect('admin/products.php');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    set_flash('warning', 'Invalid product selected.');
    redirect('admin/products.php');
}

try {
    $conn = get_db_connection();
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    $conn->close();

    set_flash('success', 'Product deleted successfully.');
} catch (Throwable $e) {
    set_flash('danger', 'Unable to delete product.');
}

redirect('admin/products.php');

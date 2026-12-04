<?php
/**
 * Action: Update Product (Admin)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

init_session();
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('danger', 'Invalid request.');
    redirect('admin/products.php');
}

$id          = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$name        = trim((string) ($_POST['name'] ?? ''));
$category    = trim((string) ($_POST['category'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$price       = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
$stock       = filter_input(INPUT_POST, 'stock', FILTER_VALIDATE_INT);

if (!$id || $id <= 0 || $name === '' || $category === '' || $description === '' || $price === false || $price < 0 || $stock === false || $stock < 0) {
    set_flash('warning', 'Please provide valid product details.');
    redirect('admin/products.php');
}

try {
    $conn = get_db_connection();
    $stmt = $conn->prepare(
        "UPDATE products SET name = ?, description = ?, price = ?, stock = ?, category = ? WHERE id = ?"
    );
    $stmt->bind_param('ssdisi', $name, $description, $price, $stock, $category, $id);
    $stmt->execute();
    $stmt->close();
    $conn->close();

    set_flash('success', 'Product updated successfully.');
} catch (Throwable $e) {
    set_flash('danger', 'Unable to update product.');
}

redirect('admin/products.php');

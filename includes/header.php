<?php
/**
 * Global HTML Header & Alert Renderer
 *
 * Expected optional variables:
 *   $pageTitle (string)
 *   $isAdminLayout (bool)
 */
$appName   = (string) app_config('app_name', 'ShopLab');
$fullTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' — ' . $appName : $appName;
$flash     = get_flash();
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($fullTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100 bg-light">
<?php if (empty($isAdminLayout)): ?>
    <?php require __DIR__ . '/navbar.php'; ?>
    <main class="flex-grow-1">
        <?php if ($flash !== null): ?>
            <div class="container mt-4">
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        <?php endif; ?>
<?php endif; ?>

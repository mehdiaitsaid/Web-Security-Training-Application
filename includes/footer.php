<?php
/**
 * Global Footer
 */
$appName = (string) app_config('app_name', 'ShopLab');
?>
<?php if (empty($isAdminLayout)): ?>
    </main>
    <footer class="bg-white border-top mt-auto py-4">
        <div class="container">
            <div class="row align-items-center gy-2">
                <div class="col-md-6 text-center text-md-start">
                    <span class="fw-semibold text-primary-dark">
                        <i class="bi bi-bag-check-fill me-1"></i><?= e($appName) ?>
                    </span>
                    <span class="text-muted small ms-2">&copy; <?= date('Y') ?> <?= e($appName) ?> Electronics &amp; Tech Store.</span>
                </div>
                <div class="col-md-6 text-center text-md-end small">
                    <a href="<?= e(base_url('index.php')) ?>" class="text-decoration-none text-muted me-3">Home</a>
                    <a href="<?= e(base_url('products.php')) ?>" class="text-decoration-none text-muted me-3">Catalog</a>
                    <?php if (is_logged_in()): ?>
                        <a href="<?= e(base_url('profile.php')) ?>" class="text-decoration-none text-muted">Profile</a>
                    <?php else: ?>
                        <a href="<?= e(base_url('login.php')) ?>" class="text-decoration-none text-muted">Sign In</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </footer>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>

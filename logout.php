<?php
/**
 * Logout Handler
 */

require_once __DIR__ . '/includes/auth.php';

init_session();
logout_user();

header('Location: ' . base_url('index.php'));
exit;

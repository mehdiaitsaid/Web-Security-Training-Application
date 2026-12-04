<?php
/**
 * ShopLab Application & Instructor Configuration
 */

return [
    'app_name' => 'ShopLab',
    'base_url' => '', // Leave empty when served from DocumentRoot, or set e.g. '/shoplab'
    'currency' => 'MAD',

    // Master laboratory switch: when false, all training surfaces use secure implementations
    'lab_mode' => true,

    // Independent exercise toggles (active only when lab_mode is true)
    'exercises' => [
        'admin_login_sqli'    => true,
        'product_search_sqli' => true,
        'stored_xss_comments' => true,
        'session_demo'        => true,
    ],

    // Allow database reset from setup.php
    'allow_db_reset' => true,

    // Show detailed database errors when true (keep false in production/default)
    'debug_mode' => false,

    // Restrict access to localhost (127.0.0.1 / ::1) when lab_mode is enabled
    'restrict_to_localhost' => true,
];

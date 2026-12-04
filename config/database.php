<?php
/**
 * ShopLab Database Configuration
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'shoplab_db');
define('DB_USER', 'root');
define('DB_PASS', 'rootpassword');
define('DB_CHARSET', 'utf8mb4');

/**
 * echo ini_get('session.cookie_httponly');
 * Create and return a MySQLi connection to the application database.
 */
function get_db_connection(): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    $conn->set_charset(DB_CHARSET);

    return $conn;
}

/**
 * Create and return a MySQLi connection to the MySQL server without selecting a database.
 * Used during initial setup in setup.php.
 */
function get_server_connection(): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, '', DB_PORT);
    $conn->set_charset(DB_CHARSET);

    return $conn;
}

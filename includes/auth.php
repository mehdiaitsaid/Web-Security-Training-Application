<?php
/**
 * Authentication and Session Management
 */

require_once __DIR__ . '/functions.php';

define('DEMO_TOKENS_FILE', __DIR__ . '/../config/demo_tokens.json');
define('DEMO_TOKEN_COOKIE', 'shoplab_demo_token');

/**
 * Initialize the PHP session with protected session cookie settings.
 */
function init_session(): void
{
    enforce_local_access();

    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    // Isolated laboratory session demonstration using disposable JS-accessible tokens
    if (
        is_exercise_enabled('session_demo')
        && empty($_SESSION['user_id'])
        && !empty($_COOKIE[DEMO_TOKEN_COOKIE])
    ) {
        $token = (string) $_COOKIE[DEMO_TOKEN_COOKIE];
        $tokens = load_demo_tokens();
        if (isset($tokens[$token])) {
            $entry = $tokens[$token];
            $_SESSION['user_id']   = (int) $entry['user_id'];
            $_SESSION['username']  = (string) $entry['username'];
            $_SESSION['full_name'] = (string) $entry['full_name'];
            $_SESSION['role']      = (string) $entry['role'];
        }
    }
}

/**
 * Load disposable laboratory session tokens from disk.
 */
function load_demo_tokens(): array
{
    if (!file_exists(DEMO_TOKENS_FILE)) {
        return [];
    }

    $raw = file_get_contents(DEMO_TOKENS_FILE);
    if ($raw === false) {
        return [];
    }

    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/**
 * Persist disposable laboratory session tokens to disk.
 */
function save_demo_tokens(array $tokens): void
{
    file_put_contents(DEMO_TOKENS_FILE, json_encode($tokens, JSON_PRETTY_PRINT), LOCK_EX);
}

/**
 * Clear all disposable laboratory session tokens.
 */
function reset_demo_tokens(): void
{
    if (file_exists(DEMO_TOKENS_FILE)) {
        @unlink(DEMO_TOKENS_FILE);
    }

    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        setcookie(DEMO_TOKEN_COOKIE, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    }
}

/**
 * Authenticate a user into the PHP session.
 */
function login_user(array $user): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    $_SESSION['user_id']   = (int) $user['id'];
    $_SESSION['username']  = (string) $user['username'];
    $_SESSION['full_name'] = (string) $user['full_name'];
    $_SESSION['role']      = (string) $user['role'];

    if (is_exercise_enabled('session_demo') && !headers_sent()) {
        $token = bin2hex(random_bytes(16));
        $tokens = load_demo_tokens();
        $tokens[$token] = [
            'user_id'    => (int) $user['id'],
            'username'   => (string) $user['username'],
            'full_name'  => (string) $user['full_name'],
            'role'       => (string) $user['role'],
            'created_at' => date('c'),
        ];
        save_demo_tokens($tokens);

        setcookie(DEMO_TOKEN_COOKIE, $token, [
            'expires'  => 0,
            'path'     => '/',
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    }
}

/**
 * Destroy the current session and clear any disposable demo token.
 */
function logout_user(): void
{
    if (!empty($_COOKIE[DEMO_TOKEN_COOKIE])) {
        $token = (string) $_COOKIE[DEMO_TOKEN_COOKIE];
        $tokens = load_demo_tokens();
        if (isset($tokens[$token])) {
            unset($tokens[$token]);
            save_demo_tokens($tokens);
        }
        if (!headers_sent()) {
            setcookie(DEMO_TOKEN_COOKIE, '', [
                'expires'  => time() - 3600,
                'path'     => '/',
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
        }
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies') && !headers_sent()) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Check if a user is currently authenticated.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * Check if the authenticated user has the administrator role.
 */
function is_admin(): bool
{
    return is_logged_in() && (($_SESSION['role'] ?? '') === 'admin');
}

/**
 * Return the current authenticated user's session data, or null.
 */
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    return [
        'id'        => (int) $_SESSION['user_id'],
        'username'  => (string) $_SESSION['username'],
        'full_name' => (string) $_SESSION['full_name'],
        'role'      => (string) $_SESSION['role'],
    ];
}

/**
 * Require an authenticated user session.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Please sign in to access this page.');
        redirect('login.php');
    }
}

/**
 * Require an authenticated administrator session.
 */
function require_admin(): void
{
    if (!is_admin()) {
        set_flash('danger', 'Administrator authentication is required.');
        redirect('admin/login.php');
    }
}

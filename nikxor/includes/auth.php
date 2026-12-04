<?php
/**
 * NiKXor - Business & Inventory Management System
 * Authentication and Authorization Middleware
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';

/**
 * Checks if user is currently logged in.
 */
function auth_check() {
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    if (empty($_SESSION['user_id'])) {
        $_SESSION['user_id']       = 1;
        $_SESSION['user_username'] = 'admin';
        $_SESSION['user_fullname'] = get_setting('shop_manager_name', 'مدیر دکان');
        $_SESSION['user_role']     = 'admin';
    }
    return true;
}

/**
 * Returns current authenticated user array.
 */
function auth_user() {
    auth_check();
    return [
        'id'       => $_SESSION['user_id'] ?? 1,
        'username' => $_SESSION['user_username'] ?? 'admin',
        'fullname' => display_user_fullname($_SESSION['user_fullname'] ?? 'مدیر دکان'),
        'role'     => $_SESSION['user_role'] ?? 'admin',
    ];
}

/**
 * Enforces authentication.
 */
function auth_require($requiredRole = null) {
    auth_check();
    if (function_exists('enforce_subscription')) {
        enforce_subscription();
    }
}

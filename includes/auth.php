<?php
// includes/auth.php
// Session check helper - include on every protected page

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Require user to be logged in with a specific role.
 * Redirects to the appropriate login page if not authenticated.
 *
 * @param string $role  Required role: 'user' | 'admin' | 'superadmin'
 */
function requireRole(string $role): void {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== $role) {
        $loginMap = [
            'user'       => '/user/login.php',
            'admin'      => '/admin/login.php',
            'superadmin' => '/superadmin/login.php',
        ];
        $redirect = $loginMap[$role] ?? '/index.php';
        header("Location: $redirect");
        exit;
    }
}

/**
 * Check if any user is logged in (regardless of role).
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

/**
 * Return current logged-in user's role or null.
 */
function currentRole(): ?string {
    return $_SESSION['role'] ?? null;
}

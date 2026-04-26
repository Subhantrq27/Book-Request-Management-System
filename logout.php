<?php
// logout.php
// Destroys session and redirects to user login

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();

// Capture role before destroying session to redirect correctly
$role = $_SESSION['role'] ?? 'user';

// Destroy session completely
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// Redirect to appropriate login
$redirectMap = [
    'admin'      => 'admin/login.php',
    'superadmin' => 'superadmin/login.php',
];

$redirect = $redirectMap[$role] ?? 'user/login.php';
header("Location: /$redirect");
exit;

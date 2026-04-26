<?php
// Run this file ONCE in your browser: http://localhost/book-request-system/generate_hashes.php
// It will output the SQL to paste into database.sql for default accounts

$superPass = password_hash('superadmin123', PASSWORD_DEFAULT);
$adminPass = password_hash('admin123', PASSWORD_DEFAULT);

echo "<pre>";
echo "-- Paste these lines into database.sql to fix the default account hashes:\n\n";
echo "INSERT IGNORE INTO users (username, email, password, role) VALUES\n";
echo "('superadmin', 'superadmin@system.com', '$superPass', 'superadmin');\n\n";
echo "INSERT IGNORE INTO users (username, email, password, role) VALUES\n";
echo "('admin', 'admin@system.com', '$adminPass', 'admin');\n";
echo "</pre>";
echo "<p><strong>OR</strong> just run this page and then go to <a href='user/login.php'>login</a>. ";
echo "This script inserts the accounts directly.</p>";

// Also insert directly
try {
    require_once __DIR__ . '/config/db.php';
    $pdo->prepare("INSERT IGNORE INTO users (username, email, password, role) VALUES (?, ?, ?, 'superadmin')")
        ->execute(['superadmin', 'superadmin@system.com', $superPass]);
    $pdo->prepare("INSERT IGNORE INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')")
        ->execute(['admin', 'admin@system.com', $adminPass]);
    echo "<div style='color:green; font-weight:bold; margin-top:1rem;'>✓ Default accounts inserted/updated successfully!</div>";
    echo "<p>You can now <a href='superadmin/login.php'>login as Super Admin</a> (superadmin / superadmin123) ";
    echo "or <a href='admin/login.php'>Admin</a> (admin / admin123).</p>";
    echo "<p><strong>Delete this file after setup!</strong></p>";
} catch (Exception $e) {
    echo "<div style='color:red'>DB Error: " . htmlspecialchars($e->getMessage()) . "</div>";
}

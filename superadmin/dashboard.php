<?php
// superadmin/dashboard.php
// Super Admin home - shows overview stats and navigation to all management sections

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('superadmin');
require_once __DIR__ . '/../config/db.php';

$stats = ['users' => 0, 'admins' => 0, 'requests' => 0, 'pending' => 0, 'in_progress' => 0, 'completed' => 0];

try {
    $stats['users']       = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
    $stats['admins']      = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
    $stats['requests']    = (int)$pdo->query("SELECT COUNT(*) FROM book_requests")->fetchColumn();
    $stats['pending']     = (int)$pdo->query("SELECT COUNT(*) FROM book_requests WHERE status='pending'")->fetchColumn();
    $stats['in_progress'] = (int)$pdo->query("SELECT COUNT(*) FROM book_requests WHERE status='in_progress'")->fetchColumn();
    $stats['completed']   = (int)$pdo->query("SELECT COUNT(*) FROM book_requests WHERE status='completed'")->fetchColumn();
} catch (PDOException $e) {
    error_log("SA dashboard error: " . $e->getMessage());
}

$pageTitle = "Super Admin Dashboard";
include __DIR__ . '/../includes/header.php';
?>
<nav class="navbar">
    <a href="dashboard.php" class="navbar-brand">👑 Super Admin</a>
    <div class="navbar-links">
        <a href="manage_requests.php">Requests</a>
        <a href="manage_users.php">Users</a>
        <a href="manage_admins.php">Admins</a>
        <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="card">
        <h2>System Overview</h2>
        <p style="color:#718096; font-size:0.88rem;">Welcome, <?= htmlspecialchars($_SESSION['username']) ?>. You have full system control.</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card" style="border-top-color:#3182ce;">
            <div class="stat-number"><?= $stats['users'] ?></div>
            <div class="stat-label">Registered Users</div>
        </div>
        <div class="stat-card" style="border-top-color:#805ad5;">
            <div class="stat-number"><?= $stats['admins'] ?></div>
            <div class="stat-label">Admins</div>
        </div>
        <div class="stat-card" style="border-top-color:#dd6b20;">
            <div class="stat-number"><?= $stats['requests'] ?></div>
            <div class="stat-label">Total Requests</div>
        </div>
        <div class="stat-card" style="border-top-color:#ecc94b;">
            <div class="stat-number"><?= $stats['pending'] ?></div>
            <div class="stat-label">Pending</div>
        </div>
        <div class="stat-card" style="border-top-color:#4299e1;">
            <div class="stat-number"><?= $stats['in_progress'] ?></div>
            <div class="stat-label">In Progress</div>
        </div>
        <div class="stat-card" style="border-top-color:#38a169;">
            <div class="stat-number"><?= $stats['completed'] ?></div>
            <div class="stat-label">Completed</div>
        </div>
    </div>

    <!-- Quick navigation cards -->
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:1.2rem;">
        <a href="manage_requests.php" style="text-decoration:none;">
            <div class="card" style="text-align:center; cursor:pointer; transition:box-shadow 0.2s;" onmouseover="this.style.boxShadow='0 4px 20px rgba(0,0,0,0.15)'" onmouseout="this.style.boxShadow=''">
                <div style="font-size:2.5rem; margin-bottom:0.5rem;">📋</div>
                <h3 style="color:#1a365d;">Manage Requests</h3>
                <p style="color:#718096; font-size:0.85rem; margin-top:0.3rem;">Edit status, delete any book request</p>
            </div>
        </a>
        <a href="manage_users.php" style="text-decoration:none;">
            <div class="card" style="text-align:center; cursor:pointer; transition:box-shadow 0.2s;" onmouseover="this.style.boxShadow='0 4px 20px rgba(0,0,0,0.15)'" onmouseout="this.style.boxShadow=''">
                <div style="font-size:2.5rem; margin-bottom:0.5rem;">👥</div>
                <h3 style="color:#1a365d;">Manage Users</h3>
                <p style="color:#718096; font-size:0.85rem; margin-top:0.3rem;">Reset passwords, remove users</p>
            </div>
        </a>
        <a href="manage_admins.php" style="text-decoration:none;">
            <div class="card" style="text-align:center; cursor:pointer; transition:box-shadow 0.2s;" onmouseover="this.style.boxShadow='0 4px 20px rgba(0,0,0,0.15)'" onmouseout="this.style.boxShadow=''">
                <div style="font-size:2.5rem; margin-bottom:0.5rem;">🛡</div>
                <h3 style="color:#1a365d;">Manage Admins</h3>
                <p style="color:#718096; font-size:0.85rem; margin-top:0.3rem;">Add or remove admin accounts</p>
            </div>
        </a>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

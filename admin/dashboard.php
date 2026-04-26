<?php
// admin/dashboard.php
// Admin view-only dashboard showing statistics about users and requests

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/db.php';

$stats = [
    'total_users'      => 0,
    'total_requests'   => 0,
    'in_progress'      => 0,
    'completed'        => 0,
];
$recentRequests = [];

try {
    // Total unique users who have made at least one request
    $row = $pdo->query(
        "SELECT COUNT(DISTINCT user_id) AS cnt FROM book_requests"
    )->fetch();
    $stats['total_users'] = (int)$row['cnt'];

    // Total book requests
    $row = $pdo->query("SELECT COUNT(*) AS cnt FROM book_requests")->fetch();
    $stats['total_requests'] = (int)$row['cnt'];

    // In-progress requests
    $row = $pdo->query(
        "SELECT COUNT(*) AS cnt FROM book_requests WHERE status = 'in_progress'"
    )->fetch();
    $stats['in_progress'] = (int)$row['cnt'];

    // Completed requests
    $row = $pdo->query(
        "SELECT COUNT(*) AS cnt FROM book_requests WHERE status = 'completed'"
    )->fetch();
    $stats['completed'] = (int)$row['cnt'];

    // Recent 10 requests with user info
    $recentRequests = $pdo->query(
        "SELECT br.*, u.username, u.email
         FROM book_requests br
         JOIN users u ON br.user_id = u.id
         ORDER BY br.created_at DESC LIMIT 10"
    )->fetchAll();

} catch (PDOException $e) {
    error_log("Admin dashboard error: " . $e->getMessage());
}

$pageTitle = "Admin Dashboard";
include __DIR__ . '/../includes/header.php';
?>
<nav class="navbar">
    <a href="dashboard.php" class="navbar-brand">🛡 Admin Panel</a>
    <div class="navbar-links">
        <span style="color:rgba(255,255,255,0.7); font-size:0.85rem;">
            Logged in as <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>
        </span>
        <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
</nav>

<div class="container">
    <!-- Stat Cards -->
    <div class="stats-grid">
        <div class="stat-card" style="border-top-color:#3182ce;">
            <div class="stat-number"><?= $stats['total_users'] ?></div>
            <div class="stat-label">Unique Users</div>
        </div>
        <div class="stat-card" style="border-top-color:#805ad5;">
            <div class="stat-number"><?= $stats['total_requests'] ?></div>
            <div class="stat-label">Total Requests</div>
        </div>
        <div class="stat-card" style="border-top-color:#d69e2e;">
            <div class="stat-number"><?= $stats['in_progress'] ?></div>
            <div class="stat-label">In Progress</div>
        </div>
        <div class="stat-card" style="border-top-color:#38a169;">
            <div class="stat-number"><?= $stats['completed'] ?></div>
            <div class="stat-label">Completed</div>
        </div>
    </div>

    <!-- Recent Requests Table -->
    <div class="card">
        <h2>Recent Book Requests</h2>
        <p style="color:#718096; font-size:0.85rem; margin-bottom:1rem;">
            Showing last 10 requests. Admins can view data only — contact Super Admin for changes.
        </p>

        <?php if (empty($recentRequests)): ?>
            <div class="alert alert-info">No book requests have been made yet.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>User</th>
                            <th>Email</th>
                            <th>Book Title</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentRequests as $i => $req): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($req['username']) ?></td>
                            <td><?= htmlspecialchars($req['email']) ?></td>
                            <td><?= htmlspecialchars($req['book_title']) ?></td>
                            <td><?= htmlspecialchars($req['category']) ?></td>
                            <td>
                                <?php
                                $badgeClass = match($req['status']) {
                                    'in_progress' => 'badge-progress',
                                    'completed'   => 'badge-completed',
                                    default       => 'badge-pending',
                                };
                                $label = match($req['status']) {
                                    'in_progress' => 'In Progress',
                                    'completed'   => 'Completed',
                                    default       => 'Pending',
                                };
                                ?>
                                <span class="badge <?= $badgeClass ?>"><?= $label ?></span>
                            </td>
                            <td><?= date('M j, Y', strtotime($req['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

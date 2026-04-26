<?php
// user/dashboard.php
// Displays the logged-in user's book requests with status notifications

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('user');
require_once __DIR__ . '/../config/db.php';

$userId   = $_SESSION['user_id'];
$username = $_SESSION['username'];
$requests = [];
$notices  = [];

try {
    // Fetch all requests for this user
    $stmt = $pdo->prepare(
        "SELECT * FROM book_requests WHERE user_id = ? ORDER BY updated_at DESC"
    );
    $stmt->execute([$userId]);
    $requests = $stmt->fetchAll();

    // Build notifications for status changes not yet notified
    foreach ($requests as $req) {
        if (!$req['status_notified'] && $req['status'] !== 'pending') {
            $statusLabel = $req['status'] === 'in_progress' ? 'In Progress' : 'Completed';
            $notices[] = "Your request for \"" . htmlspecialchars($req['book_title'])
                       . "\" is now <strong>" . $statusLabel . "</strong>.";

            // Mark as notified
            $upd = $pdo->prepare("UPDATE book_requests SET status_notified = 1 WHERE id = ?");
            $upd->execute([$req['id']]);
        }
    }
} catch (PDOException $e) {
    error_log("Dashboard fetch error: " . $e->getMessage());
}

$pageTitle = "My Dashboard";
include __DIR__ . '/../includes/header.php';
?>
<nav class="navbar">
    <a href="dashboard.php" class="navbar-brand">📚 Book Requests</a>
    <div class="navbar-links">
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="request_book.php">Request a Book</a>
        <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="card">
        <h2>Welcome, <?= htmlspecialchars($username) ?> 👋</h2>

        <!-- Status change notifications -->
        <?php foreach ($notices as $note): ?>
            <div class="alert alert-info">🔔 <?= $note ?></div>
        <?php endforeach; ?>

        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
            <p style="color:#718096; font-size:0.9rem;">Your book request history</p>
            <a href="request_book.php" class="btn btn-primary btn-sm">+ New Request</a>
        </div>

        <?php if (empty($requests)): ?>
            <div class="alert alert-info">You have not made any book requests yet.
                <a href="request_book.php">Make your first request</a>.
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Book Title</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Requested</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $i => $req): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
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
                            <td>
                                <?php if ($req['status'] === 'pending'): ?>
                                    <a href="cancel_request.php?id=<?= $req['id'] ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Cancel this request?')">
                                        Cancel
                                    </a>
                                <?php else: ?>
                                    <span style="color:#a0aec0; font-size:0.8rem;">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

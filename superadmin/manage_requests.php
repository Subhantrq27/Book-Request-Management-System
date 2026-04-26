<?php
// superadmin/manage_requests.php
// Super Admin: view all requests, edit status, delete requests

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('superadmin');
require_once __DIR__ . '/../config/db.php';

$message = '';
$msgType = 'success';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $reqId     = (int)($_POST['request_id'] ?? 0);
    $newStatus = trim($_POST['status'] ?? '');
    $allowed   = ['pending', 'in_progress', 'completed'];

    if ($reqId > 0 && in_array($newStatus, $allowed)) {
        try {
            $stmt = $pdo->prepare(
                "UPDATE book_requests SET status = ?, status_notified = 0 WHERE id = ?"
            );
            $stmt->execute([$newStatus, $reqId]);
            $message = "Request #$reqId status updated to " . ucfirst(str_replace('_', ' ', $newStatus)) . ".";
        } catch (PDOException $e) {
            error_log("Status update error: " . $e->getMessage());
            $message = "Failed to update status.";
            $msgType = 'error';
        }
    }
}

// Handle delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $reqId = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM book_requests WHERE id = ?");
        $stmt->execute([$reqId]);
        $message = "Request #$reqId has been deleted.";
    } catch (PDOException $e) {
        error_log("Delete request error: " . $e->getMessage());
        $message = "Failed to delete request.";
        $msgType = 'error';
    }
}

// Fetch all requests with user info
$requests = [];
try {
    $requests = $pdo->query(
        "SELECT br.*, u.username, u.email
         FROM book_requests br
         JOIN users u ON br.user_id = u.id
         ORDER BY br.created_at DESC"
    )->fetchAll();
} catch (PDOException $e) {
    error_log("Manage requests fetch error: " . $e->getMessage());
}

$pageTitle = "Manage Requests";
include __DIR__ . '/../includes/header.php';
?>
<nav class="navbar">
    <a href="dashboard.php" class="navbar-brand">👑 Super Admin</a>
    <div class="navbar-links">
        <a href="dashboard.php">Overview</a>
        <a href="manage_requests.php" class="active">Requests</a>
        <a href="manage_users.php">Users</a>
        <a href="manage_admins.php">Admins</a>
        <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="card">
        <h2>📋 All Book Requests</h2>

        <?php if ($message): ?>
            <div class="alert alert-<?= $msgType === 'error' ? 'error' : 'success' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($requests)): ?>
            <div class="alert alert-info">No book requests in the system yet.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>User</th>
                            <th>Book Title</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Requested</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $i => $req): ?>
                        <tr>
                            <td><?= $req['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($req['username']) ?></strong><br>
                                <small style="color:#718096;"><?= htmlspecialchars($req['email']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($req['book_title']) ?></td>
                            <td><?= htmlspecialchars($req['category']) ?></td>
                            <td>
                                <!-- Inline status update form -->
                                <form method="POST" action="" style="display:inline-flex; gap:0.4rem; align-items:center;">
                                    <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                    <select name="status" style="padding:0.25rem 0.4rem; border:1px solid #cbd5e0; border-radius:4px; font-size:0.8rem;">
                                        <option value="pending"     <?= $req['status'] === 'pending'     ? 'selected' : '' ?>>Pending</option>
                                        <option value="in_progress" <?= $req['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                        <option value="completed"   <?= $req['status'] === 'completed'   ? 'selected' : '' ?>>Completed</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-warning btn-sm">Save</button>
                                </form>
                            </td>
                            <td><?= date('M j, Y', strtotime($req['created_at'])) ?></td>
                            <td>
                                <a href="?delete=<?= $req['id'] ?>"
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Delete this request permanently?')">
                                    Delete
                                </a>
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

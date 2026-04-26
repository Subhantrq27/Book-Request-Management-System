<?php
// superadmin/manage_users.php
// Super Admin: view users, reset passwords, delete user accounts

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('superadmin');
require_once __DIR__ . '/../config/db.php';

$message = '';
$msgType = 'success';

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $userId = (int)($_POST['user_id'] ?? 0);

    if ($userId > 0) {
        try {
            // Generate a random 10-char password
            $newPass   = bin2hex(random_bytes(5));    // 10 hex chars
            $hashed    = password_hash($newPass, PASSWORD_DEFAULT);
            $stmt      = $pdo->prepare("UPDATE users SET password = ? WHERE id = ? AND role = 'user'");
            $stmt->execute([$hashed, $userId]);

            if ($stmt->rowCount() > 0) {
                $message = "Password reset. New temporary password: <strong>" . htmlspecialchars($newPass) . "</strong>. Share this securely with the user.";
            } else {
                $message = "User not found.";
                $msgType = 'error';
            }
        } catch (PDOException $e) {
            error_log("Password reset error: " . $e->getMessage());
            $message = "Failed to reset password.";
            $msgType = 'error';
        }
    }
}

// Handle user deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $userId = (int)$_GET['delete'];
    try {
        // Cannot delete self or a non-user role
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'user'");
        $stmt->execute([$userId]);

        if ($stmt->rowCount() > 0) {
            $message = "User #$userId and all their requests have been removed.";
        } else {
            $message = "User not found or cannot be deleted.";
            $msgType = 'error';
        }
    } catch (PDOException $e) {
        error_log("Delete user error: " . $e->getMessage());
        $message = "Failed to delete user.";
        $msgType = 'error';
    }
}

// Fetch all regular users with request counts
$users = [];
try {
    $users = $pdo->query(
        "SELECT u.id, u.username, u.email, u.created_at,
                COUNT(br.id) AS request_count
         FROM users u
         LEFT JOIN book_requests br ON u.id = br.user_id
         WHERE u.role = 'user'
         GROUP BY u.id
         ORDER BY u.created_at DESC"
    )->fetchAll();
} catch (PDOException $e) {
    error_log("Manage users fetch error: " . $e->getMessage());
}

$pageTitle = "Manage Users";
include __DIR__ . '/../includes/header.php';
?>
<nav class="navbar">
    <a href="dashboard.php" class="navbar-brand">👑 Super Admin</a>
    <div class="navbar-links">
        <a href="dashboard.php">Overview</a>
        <a href="manage_requests.php">Requests</a>
        <a href="manage_users.php" class="active">Users</a>
        <a href="manage_admins.php">Admins</a>
        <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="card">
        <h2>👥 User Management</h2>

        <?php if ($message): ?>
            <div class="alert alert-<?= $msgType === 'error' ? 'error' : 'success' ?>">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <?php if (empty($users)): ?>
            <div class="alert alert-info">No registered users found.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Requests</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $i => $user): ?>
                        <tr>
                            <td><?= $user['id'] ?></td>
                            <td><strong><?= htmlspecialchars($user['username']) ?></strong></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><?= $user['request_count'] ?></td>
                            <td><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                            <td style="display:flex; gap:0.4rem; flex-wrap:wrap;">
                                <!-- Password reset form -->
                                <form method="POST" action="" style="display:inline;">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <button type="submit" name="reset_password" class="btn btn-warning btn-sm"
                                        onclick="return confirm('Reset password for <?= htmlspecialchars($user['username']) ?>?')">
                                        Reset Password
                                    </button>
                                </form>
                                <!-- Delete user link -->
                                <a href="?delete=<?= $user['id'] ?>"
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Delete user <?= htmlspecialchars($user['username']) ?> and all their requests?')">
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

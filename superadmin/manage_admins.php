<?php
// superadmin/manage_admins.php
// Super Admin: view admins, add new admin, delete admin (cannot delete superadmin)

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('superadmin');
require_once __DIR__ . '/../config/db.php';

$message = '';
$msgType = 'success';

// Handle add admin form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $newUsername = trim($_POST['new_username'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    if (empty($newUsername) || empty($newPassword)) {
        $message = "Username and password are required.";
        $msgType = 'error';
    } elseif (strlen($newPassword) < 6) {
        $message = "Password must be at least 6 characters.";
        $msgType = 'error';
    } else {
        try {
            // Check for duplicate username
            $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $check->execute([$newUsername]);

            if ($check->fetch()) {
                $message = "Username \"" . htmlspecialchars($newUsername) . "\" already exists.";
                $msgType = 'error';
            } else {
                $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt   = $pdo->prepare(
                    "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')"
                );
                // Email auto-generated; admin can update it themselves
                $email = strtolower($newUsername) . '@admin.system';
                $stmt->execute([$newUsername, $email, $hashed]);
                $message = "Admin \"" . htmlspecialchars($newUsername) . "\" created successfully.";
            }
        } catch (PDOException $e) {
            error_log("Add admin error: " . $e->getMessage());
            $message = "Failed to create admin.";
            $msgType = 'error';
        }
    }
}

// Handle delete admin (cannot delete superadmin)
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $adminId = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'admin'");
        $stmt->execute([$adminId]);

        if ($stmt->rowCount() > 0) {
            $message = "Admin #$adminId has been removed.";
        } else {
            $message = "Admin not found or cannot be deleted.";
            $msgType = 'error';
        }
    } catch (PDOException $e) {
        error_log("Delete admin error: " . $e->getMessage());
        $message = "Failed to delete admin.";
        $msgType = 'error';
    }
}

// Fetch all admins
$admins = [];
try {
    $admins = $pdo->query(
        "SELECT id, username, email, created_at FROM users
         WHERE role = 'admin' ORDER BY created_at DESC"
    )->fetchAll();
} catch (PDOException $e) {
    error_log("Manage admins fetch error: " . $e->getMessage());
}

$pageTitle = "Manage Admins";
include __DIR__ . '/../includes/header.php';
?>
<nav class="navbar">
    <a href="dashboard.php" class="navbar-brand">👑 Super Admin</a>
    <div class="navbar-links">
        <a href="dashboard.php">Overview</a>
        <a href="manage_requests.php">Requests</a>
        <a href="manage_users.php">Users</a>
        <a href="manage_admins.php" class="active">Admins</a>
        <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
</nav>

<div class="container">
    <!-- Add Admin Form -->
    <div class="card">
        <h2>➕ Add New Admin</h2>

        <?php if ($message): ?>
            <div class="alert alert-<?= $msgType === 'error' ? 'error' : 'success' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" style="display:flex; gap:1rem; flex-wrap:wrap; align-items:flex-end;">
            <div class="form-group" style="flex:1; min-width:180px; margin:0;">
                <label for="new_username">Admin Username</label>
                <input type="text" id="new_username" name="new_username"
                    value="<?= htmlspecialchars($_POST['new_username'] ?? '') ?>"
                    placeholder="Enter username" required>
            </div>
            <div class="form-group" style="flex:1; min-width:180px; margin:0;">
                <label for="new_password">Password</label>
                <input type="password" id="new_password" name="new_password"
                    placeholder="Min. 6 characters" required>
            </div>
            <button type="submit" name="add_admin" class="btn btn-success">
                Create Admin
            </button>
        </form>
    </div>

    <!-- Admins List -->
    <div class="card">
        <h2>🛡 Current Admins</h2>
        <p style="color:#718096; font-size:0.85rem; margin-bottom:1rem;">
            Super Admin account cannot be deleted. Shown separately above the table.
        </p>

        <?php if (empty($admins)): ?>
            <div class="alert alert-info">No admin accounts exist yet.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admins as $i => $admin): ?>
                        <tr>
                            <td><?= $admin['id'] ?></td>
                            <td><strong><?= htmlspecialchars($admin['username']) ?></strong></td>
                            <td><?= htmlspecialchars($admin['email']) ?></td>
                            <td><?= date('M j, Y', strtotime($admin['created_at'])) ?></td>
                            <td>
                                <a href="?delete=<?= $admin['id'] ?>"
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Delete admin <?= htmlspecialchars($admin['username']) ?>?')">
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

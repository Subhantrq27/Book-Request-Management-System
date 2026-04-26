<?php
// superadmin/login.php
// Super Admin login - separate credentials, role = 'superadmin'

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();

if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'superadmin') {
    header("Location: dashboard.php");
    exit;
}

require_once __DIR__ . '/../config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'superadmin'");
            $stmt->execute([$username]);
            $superadmin = $stmt->fetch();

            if ($superadmin && password_verify($password, $superadmin['password'])) {
                $_SESSION['user_id']  = $superadmin['id'];
                $_SESSION['username'] = $superadmin['username'];
                $_SESSION['role']     = 'superadmin';

                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Invalid super admin credentials.";
            }
        } catch (PDOException $e) {
            error_log("Super admin login error: " . $e->getMessage());
            $error = "Login failed. Please try again.";
        }
    }
}

$pageTitle = "Super Admin Login";
include __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <h1>👑 Super Admin</h1>
        <p class="auth-subtitle">System Administrator Access</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username"
                    value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                    placeholder="Super admin username" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                    placeholder="Super admin password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%; margin-top:0.5rem;">
                Login as Super Admin
            </button>
        </form>

        <p style="text-align:center; margin-top:1.2rem; font-size:0.82rem; color:#a0aec0;">
            <a href="../user/login.php"  style="color:#a0aec0;">User Login</a> &nbsp;|&nbsp;
            <a href="../admin/login.php" style="color:#a0aec0;">Admin Login</a>
        </p>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

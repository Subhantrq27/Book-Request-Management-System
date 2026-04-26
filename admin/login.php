<?php
// admin/login.php
// Admin login with separate credentials (role = 'admin' in DB)

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();

if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'admin') {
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
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'admin'");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['user_id']  = $admin['id'];
                $_SESSION['username'] = $admin['username'];
                $_SESSION['role']     = 'admin';

                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Invalid admin credentials.";
            }
        } catch (PDOException $e) {
            error_log("Admin login error: " . $e->getMessage());
            $error = "Login failed. Please try again.";
        }
    }
}

$pageTitle = "Admin Login";
include __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <h1>🛡 Admin Portal</h1>
        <p class="auth-subtitle">Administrator Login</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Admin Username</label>
                <input type="text" id="username" name="username"
                    value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                    placeholder="Admin username" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                    placeholder="Admin password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%; margin-top:0.5rem;">
                Login as Admin
            </button>
        </form>

        <p style="text-align:center; margin-top:1.2rem; font-size:0.82rem; color:#a0aec0;">
            <a href="../user/login.php" style="color:#a0aec0;">User Login</a> &nbsp;|&nbsp;
            <a href="../superadmin/login.php" style="color:#a0aec0;">Super Admin Login</a>
        </p>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

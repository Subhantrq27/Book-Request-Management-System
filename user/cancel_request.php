<?php
// user/cancel_request.php
// Cancels a pending book request for the logged-in user

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('user');
require_once __DIR__ . '/../config/db.php';

$userId    = $_SESSION['user_id'];
$requestId = (int)($_GET['id'] ?? 0);

if ($requestId > 0) {
    try {
        // Only allow cancelling own requests that are still pending
        $stmt = $pdo->prepare(
            "DELETE FROM book_requests
             WHERE id = ? AND user_id = ? AND status = 'pending'"
        );
        $stmt->execute([$requestId, $userId]);

        if ($stmt->rowCount() === 0) {
            // Either not found, not owned by user, or not pending
            error_log("Cancel attempt failed for request $requestId by user $userId");
        }
    } catch (PDOException $e) {
        error_log("Cancel request error: " . $e->getMessage());
    }
}

// Always redirect back to dashboard
header("Location: dashboard.php");
exit;

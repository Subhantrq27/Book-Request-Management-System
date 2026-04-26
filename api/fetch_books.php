<?php
// api/fetch_books.php
// Handles FormData POST requests:
//   1. Fetch books from Google Books API + insert into DB (with rate limiting)
//   2. Return books list for a given category from DB

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();
require_once __DIR__ . '/../config/db.php';

// Enforce login - only logged-in users can call this endpoint
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];
header('Content-Type: application/json');

// ── Mode 2: Return books from DB for a given category ──────────────────────
if (isset($_POST['get_books'])) {
    $category = trim($_POST['category'] ?? '');
    $allowed  = ['App Development', 'Mobile Development', 'AI'];

    if (!in_array($category, $allowed)) {
        echo json_encode(['books' => []]);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT title, author FROM books WHERE category = ? ORDER BY title");
        $stmt->execute([$category]);
        $books = $stmt->fetchAll();
        echo json_encode(['books' => $books]);
    } catch (PDOException $e) {
        error_log("fetch_books DB error: " . $e->getMessage());
        echo json_encode(['books' => []]);
    }
    exit;
}

// ── Mode 1: Fetch from Google Books API ────────────────────────────────────
$category = trim($_POST['category'] ?? '');

// Validate category and map to API query
$categoryQueryMap = [
    'App Development'    => 'web+development',
    'Mobile Development' => 'mobile+development',
    'AI'                 => 'artificial+intelligence',
];

if (!array_key_exists($category, $categoryQueryMap)) {
    echo json_encode(['success' => false, 'message' => 'Invalid category.']);
    exit;
}

// ── Rate limit check: max 5 API calls per user per 24 hours ────────────────
try {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) as call_count FROM api_usage
         WHERE user_id = ? AND used_at >= NOW() - INTERVAL 24 HOUR"
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if ((int)$row['call_count'] >= 5) {
        echo json_encode([
            'success' => false,
            'message' => 'Rate limit reached. You can fetch books at most 5 times per 24 hours.'
        ]);
        exit;
    }
} catch (PDOException $e) {
    error_log("Rate limit check error: " . $e->getMessage());
}

// ── Call Google Books API ──────────────────────────────────────────────────
$query   = $categoryQueryMap[$category];
$apiUrl  = "https://www.googleapis.com/books/v1/volumes?q={$query}&maxResults=20";

$ctx = stream_context_create(['http' => ['timeout' => 10]]);
$raw = @file_get_contents($apiUrl, false, $ctx);

if ($raw === false) {
    echo json_encode(['success' => false, 'message' => 'Failed to reach Google Books API. Please try again.']);
    exit;
}

$data  = json_decode($raw, true);
$items = $data['items'] ?? [];

if (empty($items)) {
    echo json_encode(['success' => false, 'message' => 'No books returned from API.']);
    exit;
}

// ── Insert books into DB (ignore duplicates) ───────────────────────────────
$insertedCount = 0;

try {
    $stmt = $pdo->prepare(
        "INSERT IGNORE INTO books (title, author, category) VALUES (?, ?, ?)"
    );

    foreach ($items as $item) {
        $volumeInfo = $item['volumeInfo'] ?? [];
        $title      = trim($volumeInfo['title'] ?? '');
        $authors    = $volumeInfo['authors'] ?? [];
        $author     = !empty($authors) ? implode(', ', $authors) : 'Unknown Author';

        // Skip items without a valid title
        if (empty($title)) continue;

        $stmt->execute([$title, $author, $category]);
        if ($stmt->rowCount() > 0) $insertedCount++;
    }

    // Log this API call for rate limiting
    $log = $pdo->prepare("INSERT INTO api_usage (user_id) VALUES (?)");
    $log->execute([$userId]);

    echo json_encode([
        'success' => true,
        'message' => "Loaded " . count($items) . " books for \"{$category}\" ({$insertedCount} new)."
    ]);

} catch (PDOException $e) {
    error_log("Book insert error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error while saving books.']);
}

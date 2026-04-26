<?php
// user/request_book.php
// Book request form with dynamic category/book selection via Google Books API

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('user');
require_once __DIR__ . '/../config/db.php';

$userId   = $_SESSION['user_id'];
$username = $_SESSION['username'];
$email    = $_SESSION['email'];

$error   = '';
$success = '';

// Handle book request form POST submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    $category  = trim($_POST['category'] ?? '');
    $bookTitle = trim($_POST['book_title'] ?? '');

    $allowedCategories = ['App Development', 'Mobile Development', 'AI'];

    if (empty($category) || empty($bookTitle)) {
        $error = "Please select a category and book title.";
    } elseif (!in_array($category, $allowedCategories)) {
        $error = "Invalid category selected.";
    } else {
        try {
            // Insert new request with status = pending
            $stmt = $pdo->prepare(
                "INSERT INTO book_requests (user_id, book_title, category, status)
                 VALUES (?, ?, ?, 'pending')"
            );
            $stmt->execute([$userId, $bookTitle, $category]);
            $success = "Your request for \"" . htmlspecialchars($bookTitle) . "\" has been submitted!";
        } catch (PDOException $e) {
            error_log("Request insert error: " . $e->getMessage());
            $error = "Could not submit request. Please try again.";
        }
    }
}

// Fetch books for selected category (to populate dropdown after category change)
$booksForCategory = [];
$selectedCategory = $_POST['category'] ?? $_GET['category'] ?? '';
if ($selectedCategory) {
    try {
        $stmt = $pdo->prepare("SELECT title FROM books WHERE category = ? ORDER BY title");
        $stmt->execute([$selectedCategory]);
        $booksForCategory = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Books fetch error: " . $e->getMessage());
    }
}

$pageTitle = "Request a Book";
include __DIR__ . '/../includes/header.php';
?>
<nav class="navbar">
    <a href="dashboard.php" class="navbar-brand">📚 Book Requests</a>
    <div class="navbar-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="request_book.php" class="active">Request a Book</a>
        <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="card">
        <h2>Request a Book</h2>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- Step 1: Select category to fetch books from API -->
        <div class="card" style="background:#f7fafc; box-shadow:none; border:1px solid #e2e8f0; padding:1.2rem;">
            <p style="font-size:0.85rem; color:#718096; margin-bottom:0.8rem;">
                <strong>Step 1:</strong> Select a category to load available books from the Google Books API.
            </p>
            <div style="display:flex; gap:0.8rem; flex-wrap:wrap;">
                <button class="btn btn-primary btn-sm" onclick="fetchBooks('App Development')">App Development</button>
                <button class="btn btn-primary btn-sm" onclick="fetchBooks('Mobile Development')">Mobile Development</button>
                <button class="btn btn-primary btn-sm" onclick="fetchBooks('AI')">Artificial Intelligence</button>
            </div>
            <div id="fetch-status" style="margin-top:0.7rem; font-size:0.85rem; color:#718096;"></div>
            <div class="spinner" id="api-spinner" style="margin-top:0.7rem;"></div>
        </div>

        <!-- Step 2: Fill request form -->
        <p style="font-size:0.85rem; color:#718096; margin: 0.8rem 0 0.5rem;">
            <strong>Step 2:</strong> Complete the form and submit your request.
        </p>

        <form method="POST" action="" id="request-form">
            <div class="form-group">
                <label>Username</label>
                <input type="text" value="<?= htmlspecialchars($username) ?>" readonly>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" value="<?= htmlspecialchars($email) ?>" readonly>
            </div>
            <div class="form-group">
                <label for="category">Category</label>
                <select name="category" id="category" required onchange="loadBooks(this.value)">
                    <option value="">-- Select Category --</option>
                    <option value="App Development"    <?= $selectedCategory === 'App Development'    ? 'selected' : '' ?>>App Development</option>
                    <option value="Mobile Development" <?= $selectedCategory === 'Mobile Development' ? 'selected' : '' ?>>Mobile Development</option>
                    <option value="AI"                 <?= $selectedCategory === 'AI'                 ? 'selected' : '' ?>>Artificial Intelligence</option>
                </select>
            </div>
            <div class="form-group">
                <label for="book_title">Book Title</label>
                <select name="book_title" id="book_title" required>
                    <option value="">-- Select a book after choosing category --</option>
                    <?php foreach ($booksForCategory as $book): ?>
                        <option value="<?= htmlspecialchars($book['title']) ?>">
                            <?= htmlspecialchars($book['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" name="submit_request" class="btn btn-success">
                Submit Request
            </button>
        </form>
    </div>
</div>

<script>
// Map category labels to API query keywords
const categoryQueryMap = {
    'App Development':    'web+development',
    'Mobile Development': 'mobile+development',
    'AI':                 'artificial+intelligence'
};

/**
 * Fetch books from PHP handler (which calls Google Books API).
 * Silently inserts into DB via FormData/fetch().
 */
async function fetchBooks(category) {
    const statusEl  = document.getElementById('fetch-status');
    const spinnerEl = document.getElementById('api-spinner');

    spinnerEl.style.display = 'block';
    statusEl.textContent    = `Loading ${category} books...`;

    const formData = new FormData();
    formData.append('category', category);

    try {
        const res  = await fetch('../api/fetch_books.php', { method: 'POST', body: formData });
        const data = await res.json();

        spinnerEl.style.display = 'none';

        if (data.success) {
            statusEl.style.color   = '#22543d';
            statusEl.textContent   = `✓ ${data.message}`;

            // Auto-select the category in form and reload book options
            document.getElementById('category').value = category;
            loadBooks(category);
        } else {
            statusEl.style.color = '#742a2a';
            statusEl.textContent = '⚠ ' + data.message;
        }
    } catch (err) {
        spinnerEl.style.display = 'none';
        statusEl.style.color    = '#742a2a';
        statusEl.textContent    = '⚠ Failed to fetch books. Please try again.';
    }
}

/**
 * Load books for the selected category from local DB via AJAX.
 */
async function loadBooks(category) {
    const bookSelect = document.getElementById('book_title');
    bookSelect.innerHTML = '<option value="">Loading...</option>';

    if (!category) {
        bookSelect.innerHTML = '<option value="">-- Select a book after choosing category --</option>';
        return;
    }

    const formData = new FormData();
    formData.append('get_books', '1');
    formData.append('category', category);

    try {
        const res  = await fetch('../api/fetch_books.php', { method: 'POST', body: formData });
        const data = await res.json();

        bookSelect.innerHTML = '<option value="">-- Select a Book --</option>';

        if (data.books && data.books.length > 0) {
            data.books.forEach(book => {
                const opt   = document.createElement('option');
                opt.value   = book.title;
                opt.textContent = book.title + (book.author ? ' — ' + book.author : '');
                bookSelect.appendChild(opt);
            });
        } else {
            bookSelect.innerHTML = '<option value="">No books loaded yet — fetch from API above</option>';
        }
    } catch (err) {
        bookSelect.innerHTML = '<option value="">Error loading books</option>';
    }
}

// Load books on page load if category is already selected
window.addEventListener('DOMContentLoaded', () => {
    const cat = document.getElementById('category').value;
    if (cat) loadBooks(cat);
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

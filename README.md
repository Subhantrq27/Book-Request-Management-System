# 📚 Book Request Management System
### PHP & MySQL Assignment — Multi-Role Web Application

---

## Setup Instructions (XAMPP/WAMP)

### 1. Import the Database
1. Open **phpMyAdmin** → `http://localhost/phpmyadmin`
2. Click **"New"** to create a database, or let the SQL file create it automatically
3. Click **"Import"** → choose `database.sql` → click **"Go"**
4. The database `book_request_system` will be created with all tables and default accounts

### 2. Place Project Files
Copy the entire project folder into:
- **XAMPP:** `C:\xampp\htdocs\book-request-system\`
- **WAMP:**  `C:\wamp64\www\book-request-system\`

### 3. Configure Database Connection
Edit `config/db.php` and update:
```php
define('DB_USER', 'root');   // your MySQL username
define('DB_PASS', '');       // your MySQL password (usually empty for XAMPP)
```

### 4. Start XAMPP/WAMP Services
- Start **Apache** and **MySQL**

### 5. Open in Browser
Visit: `http://localhost/book-request-system/`

---

## Default Login Credentials

| Role        | Username     | Password        | Login URL                              |
|-------------|--------------|-----------------|----------------------------------------|
| User        | *(Register)* | *(your choice)* | `/user/login.php`                      |
| Admin       | `admin`      | `admin123`      | `/admin/login.php`                     |
| Super Admin | `superadmin` | `superadmin123` | `/superadmin/login.php`                |

> ⚠️ **Change default passwords immediately after setup!**

---

## Project Structure

```
book-request-system/
├── config/
│   └── db.php                  # PDO database connection
├── includes/
│   ├── header.php              # Common HTML head + shared CSS
│   ├── footer.php              # Common footer
│   └── auth.php                # Session check helper (requireRole)
├── user/
│   ├── register.php            # User registration
│   ├── login.php               # User login
│   ├── dashboard.php           # View own requests + notifications
│   ├── request_book.php        # Browse books + submit request
│   └── cancel_request.php      # Cancel a pending request
├── admin/
│   ├── login.php               # Admin login
│   └── dashboard.php           # View-only stats dashboard
├── superadmin/
│   ├── login.php               # Super admin login
│   ├── dashboard.php           # Overview + navigation
│   ├── manage_requests.php     # Edit status / delete requests
│   ├── manage_users.php        # Reset passwords / delete users
│   └── manage_admins.php       # Add / delete admin accounts
├── api/
│   └── fetch_books.php         # Google Books API handler + book retrieval
├── database.sql                # Full database schema + seed data
├── index.php                   # Redirects to user/login.php
├── logout.php                  # Destroys session, redirects by role
└── README.md                   # This file
```

---

## Features Implemented

### ✅ User Side (Part 1)
- Registration with `password_hash()`, login with `password_verify()`
- Protected pages check session and redirect if not authenticated
- Google Books API integration (3 categories)
- Rate limiting: max **5 API calls per user per 24 hours**
- Book data fetched silently via `fetch()` + `FormData` (no visible insert button)
- Book request form with auto-filled username/email from session
- Dashboard shows all own requests with status badges
- Status change notifications shown once per change
- Cancel button only for `pending` requests

### ✅ Admin Side (Part 2)
- Separate admin login
- View-only dashboard with 4 stat cards:
  - Total Unique Users, Total Requests, In Progress, Completed

### ✅ Super Admin Side (Part 3)
- Full control over all book requests (edit status, delete)
- User management: reset passwords, delete accounts
- Admin management: add new admins, delete admins (cannot delete super admin)

### ✅ Security & Best Practices
- PDO with prepared statements throughout (no raw SQL concatenation)
- `htmlspecialchars()` on all user output
- Role checks on every protected page
- `error_reporting` configured per requirements
- All DB queries in try-catch with user-friendly error messages
- API failures handled gracefully

---

## Submission Format
Zip the project folder as: `ashar_naveed_22P9346.zip`

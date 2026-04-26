-- Book Request Management System Database
-- ============================================================
-- SETUP INSTRUCTIONS:
--   1. Import this file into phpMyAdmin
--   2. After importing, visit: http://localhost/book-request-system/generate_hashes.php
--      That page will create the default admin accounts with correct password hashes.
--   3. Delete generate_hashes.php after setup.
-- ============================================================

CREATE DATABASE IF NOT EXISTS book_request_system;
USE book_request_system;

-- Users table (stores users, admins, and superadmin)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin', 'superadmin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Books table (populated from Google Books API)
CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255),
    category ENUM('App Development', 'Mobile Development', 'AI') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_book (title, category)
);

-- Book requests table
CREATE TABLE IF NOT EXISTS book_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_title VARCHAR(255) NOT NULL,
    category ENUM('App Development', 'Mobile Development', 'AI') NOT NULL,
    status ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending',
    status_notified TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- API usage tracking for rate limiting (max 5 calls per user per 24h)
CREATE TABLE IF NOT EXISTS api_usage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- NOTE: Default admin accounts are created by generate_hashes.php
-- Default credentials after running that script:
--   Super Admin: superadmin / superadmin123
--   Admin:       admin / admin123

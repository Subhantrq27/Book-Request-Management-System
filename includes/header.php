<?php
// includes/header.php
// Common HTML head - included on every page

// $pageTitle should be set before including this file
$pageTitle = $pageTitle ?? 'Book Request System';
$activePage = $activePage ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | Book Request System</title>
    <style>
        /* ── Reset & Base ── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f4f8;
            color: #2d3748;
            min-height: 100vh;
        }

        /* ── Navbar ── */
        .navbar {
            background: linear-gradient(135deg, #1a365d 0%, #2b6cb0 100%);
            color: white;
            padding: 0 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 60px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }
        .navbar-brand { font-size: 1.25rem; font-weight: 700; text-decoration: none; color: white; }
        .navbar-links { display: flex; gap: 1rem; align-items: center; }
        .navbar-links a {
            color: rgba(255,255,255,0.85);
            text-decoration: none;
            padding: 0.4rem 0.8rem;
            border-radius: 4px;
            font-size: 0.9rem;
            transition: background 0.2s;
        }
        .navbar-links a:hover, .navbar-links a.active { background: rgba(255,255,255,0.2); color: white; }
        .navbar-links .btn-logout {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.3);
            cursor: pointer;
        }

        /* ── Main Container ── */
        .container { max-width: 1100px; margin: 2rem auto; padding: 0 1.5rem; }

        /* ── Cards ── */
        .card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 1.5rem;
        }
        .card h2 { font-size: 1.4rem; margin-bottom: 1.25rem; color: #1a365d; border-bottom: 2px solid #bee3f8; padding-bottom: 0.5rem; }

        /* ── Forms ── */
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.35rem; color: #4a5568; }
        .form-group input, .form-group select {
            width: 100%; padding: 0.65rem 0.9rem;
            border: 1.5px solid #cbd5e0;
            border-radius: 6px;
            font-size: 0.95rem;
            transition: border-color 0.2s;
            background: #fff;
        }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #4299e1; box-shadow: 0 0 0 3px rgba(66,153,225,0.15); }
        .form-group input[readonly] { background: #edf2f7; color: #718096; }

        /* ── Buttons ── */
        .btn {
            display: inline-block; padding: 0.6rem 1.4rem;
            border: none; border-radius: 6px; cursor: pointer;
            font-size: 0.9rem; font-weight: 600;
            text-decoration: none; transition: opacity 0.2s, transform 0.1s;
        }
        .btn:hover { opacity: 0.88; transform: translateY(-1px); }
        .btn-primary { background: #3182ce; color: white; }
        .btn-success { background: #38a169; color: white; }
        .btn-danger  { background: #e53e3e; color: white; }
        .btn-warning { background: #d69e2e; color: white; }
        .btn-sm      { padding: 0.35rem 0.8rem; font-size: 0.8rem; }

        /* ── Alerts ── */
        .alert {
            padding: 0.85rem 1.2rem; border-radius: 6px;
            margin-bottom: 1rem; font-size: 0.9rem; font-weight: 500;
        }
        .alert-success { background: #c6f6d5; color: #22543d; border: 1px solid #9ae6b4; }
        .alert-error   { background: #fed7d7; color: #742a2a; border: 1px solid #feb2b2; }
        .alert-info    { background: #bee3f8; color: #1a365d; border: 1px solid #90cdf4; }

        /* ── Tables ── */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th { background: #ebf8ff; color: #1a365d; font-weight: 700; padding: 0.75rem 1rem; text-align: left; border-bottom: 2px solid #bee3f8; }
        td { padding: 0.7rem 1rem; border-bottom: 1px solid #e2e8f0; }
        tr:hover td { background: #f7fafc; }

        /* ── Status Badges ── */
        .badge { display: inline-block; padding: 0.2rem 0.65rem; border-radius: 20px; font-size: 0.78rem; font-weight: 700; }
        .badge-pending    { background: #fefcbf; color: #744210; }
        .badge-progress   { background: #bee3f8; color: #1a365d; }
        .badge-completed  { background: #c6f6d5; color: #22543d; }

        /* ── Stat Cards ── */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.2rem; margin-bottom: 1.5rem; }
        .stat-card { background: white; border-radius: 10px; padding: 1.4rem 1.6rem; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.07); border-top: 4px solid #3182ce; }
        .stat-card .stat-number { font-size: 2.2rem; font-weight: 800; color: #1a365d; }
        .stat-card .stat-label  { font-size: 0.8rem; color: #718096; margin-top: 0.3rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; }

        /* ── Auth Pages ── */
        .auth-wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #1a365d 0%, #2b6cb0 100%); }
        .auth-card { background: white; border-radius: 14px; padding: 2.5rem 2.2rem; width: 100%; max-width: 420px; box-shadow: 0 10px 30px rgba(0,0,0,0.25); }
        .auth-card h1 { text-align: center; color: #1a365d; margin-bottom: 0.4rem; font-size: 1.6rem; }
        .auth-card .auth-subtitle { text-align: center; color: #718096; font-size: 0.88rem; margin-bottom: 1.8rem; }

        /* ── Loading Spinner ── */
        .spinner { display: none; width: 20px; height: 20px; border: 3px solid #bee3f8; border-top-color: #3182ce; border-radius: 50%; animation: spin 0.7s linear infinite; margin: 0 auto; }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>

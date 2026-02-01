<?php
// This should be included at the top of all admin-facing pages
include_once(__DIR__ . '/../../config/db.php');
include_once(__DIR__ . '/../../includes/auth_check.php');

// Admin-only access validation
if ($_SESSION['role'] !== 'admin') {
    die("Access Denied. You must be an administrator to view this page.");
}

// CSRF token generation if it doesn't exist
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background-color: #f4f4f4;
        }
        .admin-header {
            background-color: #333;
            padding: 1rem;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .admin-header h1 {
            margin: 0;
            font-size: 1.5rem;
        }
        .admin-nav {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
        }
        .admin-nav li {
            margin-left: 15px;
        }
        .admin-nav a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: background-color 0.3s;
        }
        .admin-nav a:hover, .admin-nav a.active {
            background-color: #555;
        }
        .admin-container {
            padding: 2rem;
        }
    </style>
</head>
<body>

<header class="admin-header">
    <h1>Admin Panel</h1>
    <nav>
        <ul class="admin-nav">
            <li><a href="<?= BASE_URL ?>/admin/admin_dashboard.php">Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/admin/admin_employees.php">Manage Employees</a></li>
            <li><a href="<?= BASE_URL ?>/admin/admin_products.php">SETH Products</a></li>
            <li><a href="<?= BASE_URL ?>/admin/admin_services.php">SAM Studio Services</a></li>
            <li><a href="<?= BASE_URL ?>/admin/admin_inventory.php">Inventory</a></li>
            <li><a href="<?= BASE_URL ?>/admin/admin_reports.php">Reports</a></li>
            <li><a href="<?= BASE_URL ?>/auth/logout.php">Logout</a></li>
        </ul>
    </nav>
</header>

<main class="admin-container">
    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="flash-message">
            <p><?= htmlspecialchars($_SESSION['flash_message']); ?></p>
            <?php unset($_SESSION['flash_message']); ?>
        </div>
    <?php endif; ?>

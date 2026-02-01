<?php
// Includes admin header, which handles auth, session, and CSRF.
include_once __DIR__ . '/includes/admin_header.php';
?>

<h1>Admin Dashboard</h1>

<style>
    /* Basic styling for the dashboard sections */
    .dashboard-section {
        border: 1px solid #ccc;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 20px;
        background-color: #f9f9f9;
    }
    .dashboard-section h2 {
        margin-top: 0;
        border-bottom: 2px solid #eee;
        padding-bottom: 10px;
    }
    .dashboard-section ul {
        list-style: none;
        padding: 0;
    }
    .dashboard-section ul li {
        margin-bottom: 10px;
    }
    .dashboard-section ul li a {
        text-decoration: none;
        color: #0056b3;
        font-size: 16px;
    }
</style>

<div class="dashboard-section">
    <h2>Managements</h2>
    <ul>
        <li><a href="<?= BASE_URL ?>/admin/admin_employees.php">Manage Employees</a></li>
    </ul>
</div>

<div class="dashboard-section">
    <h2>Inventory & Services</h2>
    <ul>
        <li><a href="<?= BASE_URL ?>/admin/admin_products.php">SETH Products</a></li>
        <li><a href="<?= BASE_URL ?>/admin/admin_services.php">SAM Studio Services</a></li>
        <li><a href="<?= BASE_URL ?>/admin/admin_inventory.php">Inventory</a></li>
    </ul>
</div>

<div class="dashboard-section">
    <h2>📊 Reports</h2>
    <ul>
        <li><a href="<?= BASE_URL ?>/admin/reports_today.php">• Today Summary</a></li>
        <li><a href="<?= BASE_URL ?>/admin/reports_daily_cash_monitor.php">• Daily Cash Monitor</a></li>
        <li><a href="<?= BASE_URL ?>/admin/reports_monthly.php">• Monthly Sales Report</a></li>
        <li><a href="<?= BASE_URL ?>/admin/reports_expense.php">• Expense Report</a></li>
    </ul>
</div>

<div class="dashboard-section">
    <h2>System</h2>
    <ul>
        <li><a href="<?= BASE_URL ?>/auth/logout.php">Logout</a></li>
    </ul>
</div>

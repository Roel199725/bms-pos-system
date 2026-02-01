<?php
// Include config for BASE_URL and session management
include_once(__DIR__ . '/config/db.php');
session_start();

// Redirect if already logged in
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: " . BASE_URL . "/admin/admin_dashboard.php");
    } else {
        header("Location: " . BASE_URL . "/employee/employee_pos.php");
    }
    exit;
}

// NOT logged in → show login
header("Location: " . BASE_URL . "/auth/login.php");
exit;

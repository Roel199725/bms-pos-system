<?php
// Ensure database connection and authentication checks are included
include_once(__DIR__ . '/../config/db.php');
include_once(__DIR__ . '/../includes/auth_check.php');

// Regenerate CSRF token after initial use
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Admins only
if ($_SESSION['role'] !== 'admin') {
    die("Access Denied: You do not have permission to perform this action.");
}

// Must be a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request method. This action can only be performed via POST.");
}

// CSRF token validation
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    die("Invalid CSRF token. Action aborted for security reasons.");
}

// Validate the ID from POST data
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id <= 0) {
    die("Invalid or missing employee ID.");
}

// Critical: Prevent an admin from deleting their own account
if ($id === $_SESSION['user_id']) {
    // Optionally, set a flash message to inform the user
    $_SESSION['flash_message'] = "Error: You cannot delete your own account.";
    header("Location: admin_employees.php");
    exit;
}

try {
    // Use a prepared statement for security
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    if ($stmt === false) {
        throw new Exception("Failed to prepare the delete statement.");
    }

    $stmt->bind_param("i", $id);
    $stmt->execute();

    // Check if any row was actually deleted
    if ($stmt->affected_rows > 0) {
        $_SESSION['flash_message'] = "Employee successfully deleted.";
    } else {
        $_SESSION['flash_message'] = "Employee not found or already deleted.";
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    // Log the detailed error for the admin, but show a generic message to the user
    error_log("Employee deletion failed: " . $e->getMessage());
    die("An unexpected error occurred. Please try again later.");
}

// Redirect back to the employees list
header("Location: admin_employees.php");
exit;
<?php
include("../includes/auth_check.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request method.");
}

if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    die("Invalid CSRF token.");
}

if (!isset($_POST['id']) || !($id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT))) {
    die("Invalid or missing product ID.");
}

// Use prepared statement for the delete
$stmt = $conn->prepare("DELETE FROM products WHERE id=? AND category=?");
$stmt->bind_param("is", $id, $_SESSION['unit']);
$stmt->execute();
$stmt->close();

header("Location: " . BASE_URL . "/admin/admin_products.php");
exit;
?>

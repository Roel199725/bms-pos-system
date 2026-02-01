<?php
include_once __DIR__ . '/../config/db.php';
include_once __DIR__ . '/../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['id']) || !filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)) {
    die("Invalid request.");
}

$id = $_GET['id'];

// We can do a soft delete by setting active = 0
$stmt = $conn->prepare("UPDATE services SET active = 0 WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();

header("Location: admin_services.php");
exit;

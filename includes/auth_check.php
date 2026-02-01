<?php
// Make sure config is included for BASE_URL. Using include_once is safe.
include_once(dirname(__DIR__) . '/config/db.php');

session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/auth/login.php");
    exit;
}
?>

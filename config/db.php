<?php
// Define a base path for server-side includes
define('BASE_PATH', dirname(__DIR__));

// Define a base URL for client-side links
// --- Corrected BASE_URL Calculation for XAMPP ---
// This logic correctly finds the subdirectory path (e.g., /bms) by getting the parent directory of this file's location.
$project_root = dirname(dirname($_SERVER['PHP_SELF']));
$project_root = ($project_root === '/' || $project_root === '\\') ? '' : $project_root;
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";

define('BASE_URL', 'http://localhost:8080/bms');
//define('BASE_URL', $protocol . $_SERVER['HTTP_HOST'] . $project_root);
// --- End of Correction ---

$conn = new mysqli("localhost", "root", "", "bms");
if ($conn->connect_error) {
    die("DB Error: " . $conn->connect_error);
}

// Set a consistent timezone
date_default_timezone_set('Asia/Manila');

?>

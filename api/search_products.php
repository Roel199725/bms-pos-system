<?php
header('Content-Type: application/json');
include("../config/db.php");
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Authentication error.']);
    exit;
}

$search = $_GET['term'] ?? '';
$unit = $_SESSION['unit'];

if (empty($search)) {
    echo json_encode([]);
    exit;
}

$sql = "
    SELECT id, name, brand, price, packaging, item_number, image, 'product' as type 
    FROM products 
    WHERE unit = ? AND (name LIKE ? OR item_number LIKE ?)
";

$search_term = "%{$search}%";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $unit, $search_term, $search_term);
$stmt->execute();
$result = $stmt->get_result();

$items = [];
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

echo json_encode($items);
?>

<?php
header('Content-Type: application/json');
include_once(__DIR__ . '/../includes/auth_check.php');

if (!isset($_SESSION['unit'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$unit = $_SESSION['unit'];

// The 'category' column in the products table is used to store the unit.
$stmt = $conn->prepare("SELECT id, name, price FROM products WHERE category = ?");
$stmt->bind_param("s", $unit);
$stmt->execute();
$result = $stmt->get_result();

$products = [];
while($row = $result->fetch_assoc()) {
    $products[] = $row;
}
$stmt->close();
echo json_encode($products);
?>

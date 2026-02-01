<?php
include("../config/db.php");
include("../includes/auth_check.php");

if ($_SESSION['role'] !== 'employee') {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Access Denied']);
    exit;
}

$unit = $_SESSION['unit'];
$items = [];

// Fetch Products
$prod_stmt = $conn->prepare("SELECT id, name, price FROM products WHERE unit = ? ORDER BY name ASC");
$prod_stmt->bind_param("s", $unit);
$prod_stmt->execute();
$products = $prod_stmt->get_result();
while ($p = $products->fetch_assoc()) {
    $p['type'] = 'product';
    $items[] = $p;
}
$prod_stmt->close();

// Fetch Services
$serv_stmt = $conn->prepare("SELECT id, name, price FROM services WHERE unit = ? ORDER BY name ASC");
$serv_stmt->bind_param("s", $unit);
$serv_stmt->execute();
$services = $serv_stmt->get_result();
while ($s = $services->fetch_assoc()) {
    $s['type'] = 'service';
    $items[] = $s;
}
$serv_stmt->close();

header('Content-Type: application/json');
echo json_encode($items);
?>
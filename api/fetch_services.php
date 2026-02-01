<?php
header('Content-Type: application/json');
include_once(__DIR__ . '/../includes/auth_check.php');

if (!isset($_SESSION['unit'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$unit = $_SESSION['unit'];

$stmt = $conn->prepare("SELECT id, service_name, price FROM services WHERE unit = ?");
$stmt->bind_param("s", $unit);
$stmt->execute();
$result = $stmt->get_result();

$services = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $services[] = $row;
    }
}
$stmt->close();

echo json_encode($services);

$conn->close();
?>

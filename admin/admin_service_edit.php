<?php
include_once __DIR__ . '/includes/admin_header.php';

if (!isset($_GET['id']) || !filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)) {
    die("Invalid service ID.");
}
$id = $_GET['id'];

// Fetch existing service
$stmt = $conn->prepare("SELECT * FROM services WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die("Service not found.");
}
$service = $result->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Invalid CSRF token.");
    }

    $service_name = trim($_POST['service_name'] ?? '');
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);

    if (!empty($service_name) && $price !== false && $price > 0) {
        $stmt = $conn->prepare("UPDATE services SET service_name = ?, price = ? WHERE id = ?");
        $stmt->bind_param("sdi", $service_name, $price, $id);
        $stmt->execute();
        $stmt->close();
        
        header("Location: admin_services.php");
        exit;
    }
}
?>

<h2>Edit Service</h2>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
    
    <label>Service Name:</label>
    <input name="service_name" value="<?= htmlspecialchars($service['service_name']); ?>" required>
    
    <label>Price:</label>
    <input name="price" type="number" step="0.01" value="<?= htmlspecialchars($service['price']); ?>" required>
    
    <button type="submit">Update Service</button>
</form>

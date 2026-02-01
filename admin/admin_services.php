<?php
// Includes admin header, which handles auth, session, and CSRF.
include_once __DIR__ . '/includes/admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Invalid CSRF token.");
    }
    
    $service_name = trim($_POST['service_name'] ?? '');
    $service_type = 'Fixed'; // As per schema
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);

    if (!empty($service_name) && $price !== false && $price > 0) {
        $stmt = $conn->prepare(
            "INSERT INTO services (service_name, service_type, price) VALUES (?, ?, ?)"
        );
        $stmt->bind_param("ssd", $service_name, $service_type, $price);
        $stmt->execute();
        $stmt->close();
        
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}
?>

<h2>SAMSTUDIO Services</h2>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
    <input name="service_name" placeholder="Service Name" required>
    <input name="price" type="number" step="0.01" placeholder="Price" required>
    <button>Add Service</button>
</form>

<hr>

<table border="1" cellpadding="5">
    <thead>
        <tr>
            <th>Service Name</th>
            <th>Type</th>
            <th>Price</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $stmt = $conn->prepare("SELECT id, service_name, service_type, price FROM services WHERE active = 1 ORDER BY created_at DESC");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($service = $result->fetch_assoc()):
        ?>
            <tr>
                <td><?= htmlspecialchars($service['service_name']) ?></td>
                <td><?= htmlspecialchars($service['service_type']) ?></td>
                <td><?= number_format($service['price'], 2) ?></td>
                <td>
                    <a href="admin_service_edit.php?id=<?= $service['id'] ?>">Edit</a> |
                    <a href="admin_service_delete.php?id=<?= $service['id'] ?>" onclick="return confirm('Are you sure?')">Delete</a>
                </td>
            </tr>
        <?php 
        endwhile;
        $stmt->close();
        ?>
    </tbody>
</table>

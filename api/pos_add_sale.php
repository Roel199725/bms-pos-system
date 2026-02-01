<?php
header('Content-Type: application/json');
include("../config/db.php");
session_start();

// --- Input Validation ---
if (!isset($_SESSION['user_id'], $_SESSION['unit'])) {
    echo json_encode(['success' => false, 'message' => 'Authentication error.']);
    exit;
}
$employee_id = $_SESSION['user_id'];
$unit = $_SESSION['unit'];

$item_type = $_POST['item_type'] ?? null;
$item_id = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT);

$allowed_types = ['product', 'service'];
if (empty($item_type) || !in_array($item_type, $allowed_types)) {
    echo json_encode(['success' => false, 'message' => 'Invalid item type specified.']);
    exit;
}

if ($item_id === false || $item_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid item ID.']);
    exit;
}

if ($quantity === false || $quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Quantity must be a positive integer.']);
    exit;
}
// --- End Validation ---

// Determine table based on item type
$table = ($item_type === 'product') ? 'products' : 'services';

// Get item price and check if it belongs to the correct unit
$price_stmt = $conn->prepare("SELECT price FROM $table WHERE id = ? AND unit = ?");
$price_stmt->bind_param("is", $item_id, $unit);
$price_stmt->execute();
$price_result = $price_stmt->get_result();

if ($price_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Item not found or not available for your unit.']);
    exit;
}
$price = $price_result->fetch_assoc()['price'];
$total = $price * $quantity;
$price_stmt->close();

// Start transaction
$conn->begin_transaction();

try {
    // If it's a product, check inventory
    if ($item_type === 'product') {
        $inv_stmt = $conn->prepare("SELECT stock FROM inventory WHERE product_id = ? AND unit = ? FOR UPDATE");
        $inv_stmt->bind_param("is", $item_id, $unit);
        $inv_stmt->execute();
        $inv_result = $inv_stmt->get_result();

        if ($inv_result->num_rows === 0) {
            throw new Exception("Product not found in inventory for this unit.");
        }

        $current_stock = $inv_result->fetch_assoc()['stock'];
        $inv_stmt->close();

        if ($current_stock < $quantity) {
            throw new Exception("Insufficient stock. Available: $current_stock");
        }
    }

    // Insert into sales table
    $sale_stmt = $conn->prepare("INSERT INTO sales (employee_id, unit, total) VALUES (?, ?, ?)");
    $sale_stmt->bind_param("isd", $employee_id, $unit, $total);
    if (!$sale_stmt->execute()) {
        throw new Exception("Failed to record sale: " . $sale_stmt->error);
    }
    $sale_id = $conn->insert_id;
    $sale_stmt->close();

    // Insert into sale_items table
    $item_stmt = $conn->prepare("INSERT INTO sale_items (sale_id, item_type, item_id, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
    $item_stmt->bind_param("issidd", $sale_id, $item_type, $item_id, $quantity, $price, $total);
    if (!$item_stmt->execute()) {
        throw new Exception("Failed to record sale item: " . $item_stmt->error);
    }
    $item_stmt->close();

    // Update inventory for products
    if ($item_type === 'product') {
        $update_inv_stmt = $conn->prepare("UPDATE inventory SET stock = stock - ? WHERE product_id = ? AND unit = ?");
        $update_inv_stmt->bind_param("iis", $quantity, $item_id, $unit);
        if (!$update_inv_stmt->execute()) {
            throw new Exception("Failed to update inventory: " . $update_inv_stmt->error);
        }
        $update_inv_stmt->close();
    }

    // Commit transaction
    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Sale completed successfully.']);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>
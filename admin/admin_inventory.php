<?php
// Includes admin header, which handles auth, session, and CSRF.
include_once __DIR__ . '/includes/admin_header.php';

$stmt = $conn->prepare("
    SELECT p.name, inv.stock 
    FROM products p
    LEFT JOIN inventory inv ON p.id = inv.product_id
    WHERE p.category = ?
    ORDER BY p.name
");
$stmt->bind_param("s", $_SESSION['unit']);
$stmt->execute();
$res = $stmt->get_result();

echo "<h2>".htmlspecialchars($_SESSION['unit'])." Inventory</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Product Name</th><th>Stock</th></tr>";
while ($row = $res->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['name']) . "</td>";
    echo "<td>" . ($row['stock'] ?? 0) . "</td>"; // Show 0 if no inventory record
    echo "</tr>";
}
echo "</table>";
?>

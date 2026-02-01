<?php
// Includes admin header, which handles auth, session, and CSRF.
include_once __DIR__ . '/includes/admin_header.php';

$stmt = $conn->prepare("SELECT SUM(total_price) as total, COUNT(*) as count FROM sales WHERE unit = ?");
$stmt->bind_param("s", $_SESSION['unit']);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

$top_stmt = $conn->prepare("
    SELECT p.name, SUM(s.total_price) as total 
    FROM sales s 
    JOIN products p ON s.item_id = p.id
    WHERE s.type='product' AND s.unit = ?
    GROUP BY s.item_id
    ORDER BY total DESC 
    LIMIT 1
");
$top_stmt->bind_param("s", $_SESSION['unit']);
$top_stmt->execute();
$top = $top_stmt->get_result()->fetch_assoc();
$top_stmt->close();

$total_sales = $data['total'] ?? 0;
$top_product_name = $top['name'] ?? 'N/A';
$top_product_total = $top['total'] ?? 0;

$report_paragraph = "This month, for your unit (" . htmlspecialchars($_SESSION['unit']) . "), the total sales is " . format_currency($total_sales) . ". Top selling product: " . htmlspecialchars($top_product_name) . " with total " . format_currency($top_product_total) . ".";
?>

<h2>Reports for <?= htmlspecialchars($_SESSION['unit']) ?></h2>
<p><?php echo $report_paragraph; ?></p>

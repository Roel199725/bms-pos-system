<?php
include("../config/db.php");
include("../includes/auth_check.php");
require_once "../vendor/dompdf/autoload.inc.php";

use Dompdf\Dompdf;

if (!isset($_GET['sale_id']) || !is_numeric($_GET['sale_id'])) {
    die("Invalid Sale ID.");
}

$sale_id = (int)$_GET['sale_id'];
$unit = $_SESSION['unit'];

/* FETCH SALE & EMPLOYEE INFO - Prepared Statement */
$sale_stmt = $conn->prepare("
    SELECT s.*, u.name as employee_name
    FROM sales s
    JOIN users u ON s.employee_id = u.id
    WHERE s.id = ? AND s.unit = ?
");
$sale_stmt->bind_param("is", $sale_id, $unit);
$sale_stmt->execute();
$sale_result = $sale_stmt->get_result();

if ($sale_result->num_rows === 0) {
    die("Receipt not found or access denied.");
}
$sale = $sale_result->fetch_assoc();
$sale_stmt->close();

/* FETCH SALE ITEMS - Prepared Statement */
$items_stmt = $conn->prepare("
    SELECT 
        si.quantity, 
        si.price, 
        si.subtotal,
        COALESCE(p.name, sv.name) AS item_name
    FROM sale_items si
    LEFT JOIN products p ON si.item_id = p.id AND si.item_type = 'product'
    LEFT JOIN services sv ON si.item_id = sv.id AND si.item_type = 'service'
    WHERE si.sale_id = ?
");
$items_stmt->bind_param("i", $sale_id);
$items_stmt->execute();
$items = $items_stmt->get_result();

/* BUILD ITEM ROWS */
$rows = "";
while ($item = $items->fetch_assoc()) {
    $rows .= "
        <tr>
            <td>" . htmlspecialchars($item['item_name']) . "</td>
            <td>" . htmlspecialchars($item['quantity']) . "</td>
            <td>₱" . number_format($item['price'], 2) . "</td>
            <td>₱" . number_format($item['subtotal'], 2) . "</td>
        </tr>
    ";
}
$items_stmt->close();
$conn->close();

/* HTML FOR PDF */
$html = "
<style>
    body { font-family: 'Courier', monospace; font-size: 10px; }
    h2 { text-align: center; margin: 0; }
    p { margin: 2px 0; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th, td { padding: 4px; text-align: left; }
    .text-right { text-align: right; }
    .total-row td { border-top: 1px dashed #000; font-weight: bold; padding-top: 5px; }
    .footer { margin-top: 15px; text-align: center; }
</style>

<h2>OFFICIAL RECEIPT</h2>
<p style='text-align:center;'>" . htmlspecialchars($sale['unit']) . " Unit</p>
<hr>
<p><b>Receipt ID:</b> " . htmlspecialchars($sale['id']) . "</p>
<p><b>Date:</b> " . htmlspecialchars(date('Y-m-d H:i:s', strtotime($sale['sale_date']))) . "</p>
<p><b>Cashier:</b> " . htmlspecialchars($sale['employee_name']) . "</p>
<hr>

<table>
    <thead>
        <tr>
            <th>Item</th>
            <th>Qty</th>
            <th class='text-right'>Price</th>
            <th class='text-right'>Subtotal</th>
        </tr>
    </thead>
    <tbody>
        $rows
    </tbody>
    <tfoot>
        <tr class='total-row'>
            <td colspan='3'>GRAND TOTAL</td>
            <td class='text-right'>₱" . number_format($sale['total'], 2) . "</td>
        </tr>
    </tfoot>
</table>

<p class='footer'>
Thank you for your purchase!
</p>
";

/* GENERATE PDF */
$pdf = new Dompdf();
$pdf->loadHtml($html);
$pdf->setPaper([0, 0, 220, 500]); // Adjust paper size for receipt printer
$pdf->render();

$filename = "Receipt_{$sale_id}.pdf";
$pdf->stream($filename, ["Attachment" => false]); // Open in browser
exit;
?>
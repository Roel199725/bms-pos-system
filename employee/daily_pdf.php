<?php
include("../config/db.php");
include("../includes/auth_check.php");

if ($_SESSION['role'] !== 'employee') {
    die("Access denied");
}

require_once "../vendor/dompdf/autoload.inc.php";

use Dompdf\Dompdf;

$employee_id = $_SESSION['user_id'];
$unit = $_SESSION['unit'];
$today       = date('Y-m-d');

/* FETCH EMPLOYEE NAME - Prepared Statement */
$emp_stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
$emp_stmt->bind_param("i", $employee_id);
$emp_stmt->execute();
$emp_result = $emp_stmt->get_result();
$emp = $emp_result->fetch_assoc();
$emp_stmt->close();


/* FETCH SALES - Prepared Statement with Joins for Item Names */
$sales_stmt = $conn->prepare("
    SELECT 
        s.sale_date, 
        si.quantity, 
        si.price, 
        si.subtotal,
        COALESCE(p.name, sv.name) AS item_name
    FROM sales s
    JOIN sale_items si ON si.sale_id = s.id
    LEFT JOIN products p ON si.item_id = p.id AND si.item_type = 'product'
    LEFT JOIN services sv ON si.item_id = sv.id AND si.item_type = 'service'
    WHERE s.employee_id = ?
    AND s.unit = ?
    AND DATE(s.sale_date) = ?
");
$sales_stmt->bind_param("iss", $employee_id, $unit, $today);
$sales_stmt->execute();
$sales = $sales_stmt->get_result();

/* CALCULATE TOTAL AND BUILD ROWS */
$total = 0;
$rows  = "";

while ($r = $sales->fetch_assoc()) {
    $total += $r['subtotal'];
    $rows .= "
        <tr>
            <td>" . htmlspecialchars(date('H:i:s', strtotime($r['sale_date']))) . "</td>
            <td>" . htmlspecialchars($r['item_name']) . "</td>
            <td>" . htmlspecialchars($r['quantity']) . "</td>
            <td>₱" . number_format($r['price'], 2) . "</td>
            <td>₱" . number_format($r['subtotal'], 2) . "</td>
        </tr>
    ";
}
$sales_stmt->close();
$conn->close();

/* HTML FOR PDF */
$html = "
<style>
body { font-family: Arial, sans-serif; font-size: 10px; }
h2 { text-align: center; }
table { width:100%; border-collapse: collapse; }
th, td { border:1px solid #000; padding:5px; text-align:left; }
td:nth-child(3), td:nth-child(4), td:nth-child(5) { text-align: right; }
th { text-align:center; }
.total td { font-weight:bold; text-align:right; }
</style>

<h2>DAILY SALES REPORT</h2>

<p>
<b>Employee:</b> " . htmlspecialchars($emp['name']) . "<br>
<b>Unit:</b> " . htmlspecialchars($unit) . "<br>
<b>Date:</b> " . htmlspecialchars($today) . "
</p>

<table>
<thead>
<tr>
    <th>Time</th>
    <th>Item</th>
    <th>Qty</th>
    <th>Price</th>
    <th>Subtotal</th>
</tr>
</thead>
<tbody>
$rows
</tbody>
<tfoot>
<tr class='total'>
    <td colspan='4'>TOTAL</td>
    <td>₱" . number_format($total, 2) . "</td>
</tr>
</tfoot>
</table>

<p style='margin-top:20px; font-size:8px; text-align:center;'>
Generated on: ".date("Y-m-d H:i:s")."
</p>
";

/* GENERATE PDF */
$pdf = new Dompdf();
$pdf->loadHtml($html);
$pdf->setPaper('A4', 'portrait');
$pdf->render();

/* FORCE DOWNLOAD */
$filename = "Daily_Sales_{$today}_" . preg_replace('/[^A-Za-z0-9\-]/', '', $emp['name']) . ".pdf";
$pdf->stream($filename, ["Attachment" => true]);
exit;
?>

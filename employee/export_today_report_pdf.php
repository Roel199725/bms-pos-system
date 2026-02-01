<?php
include("../config/db.php");
include("../includes/auth_check.php");
require '../vendor/autoload.php';

use Dompdf\Dompdf;

if ($_SESSION['role'] !== 'employee') {
    die("Access denied");
}

$employee_id = $_SESSION['user_id'];
$unit = $_SESSION['unit'];
$today = date("Y-m-d");
$employee_name = $_SESSION['name'];

// --- DATA FETCHING (Same as employee_reports_today.php) ---

// Get Beginning Cash from previous day
$previous_day = date('Y-m-d', strtotime('-1 day'));
$sql_beginning_cash = "SELECT ending_cash FROM cash_day_summary WHERE user_id = ? AND unit = ? AND date = ?";
$stmt_beginning_cash = $conn->prepare($sql_beginning_cash);
$stmt_beginning_cash->bind_param("iss", $employee_id, $unit, $previous_day);
$stmt_beginning_cash->execute();
$result_beginning_cash = $stmt_beginning_cash->get_result();
$beginning_cash = 0;
if ($result_beginning_cash->num_rows > 0) {
    $row = $result_beginning_cash->fetch_assoc();
    $beginning_cash = $row['ending_cash'];
}

// Gross Sales Today
$sql_gross_sales = "SELECT SUM(total) as total_sales FROM sales WHERE user_id = ? AND department = ? AND DATE(sale_date) = ?";
$stmt_gross_sales = $conn->prepare($sql_gross_sales);
$stmt_gross_sales->bind_param("iss", $employee_id, $unit, $today);
$stmt_gross_sales->execute();
$result_gross_sales = $stmt_gross_sales->get_result();
$gross_sales = $result_gross_sales->fetch_assoc()['total_sales'] ?? 0;

// Sales Breakdown
$sql_sales_breakdown = "SELECT item_name, quantity, price, total FROM sales WHERE user_id = ? AND department = ? AND DATE(sale_date) = ?";
$stmt_sales_breakdown = $conn->prepare($sql_sales_breakdown);
$stmt_sales_breakdown->bind_param("iss", $employee_id, $unit, $today);
$stmt_sales_breakdown->execute();
$sales_breakdown = $stmt_sales_breakdown->get_result();

// Total Expenses Today
$sql_total_expenses = "SELECT reason, amount FROM expenses WHERE user_id = ? AND unit = ? AND DATE(created_at) = ?";
$stmt_total_expenses = $conn->prepare($sql_total_expenses);
$stmt_total_expenses->bind_param("iss", $employee_id, $unit, $today);
$stmt_total_expenses->execute();
$expenses_breakdown = $stmt_total_expenses->get_result();
$total_expenses = 0;
while($row = $expenses_breakdown->fetch_assoc()){
    $total_expenses += $row['amount'];
}
$expenses_breakdown->data_seek(0); // Reset pointer

// Emergency Expenses Today
$sql_emergency_expenses = "SELECT reason, amount FROM emergency_expenses WHERE user_id = ? AND unit = ? AND DATE(created_at) = ?";
$stmt_emergency_expenses = $conn->prepare($sql_emergency_expenses);
$stmt_emergency_expenses->bind_param("iss", $employee_id, $unit, $today);
$stmt_emergency_expenses->execute();
$emergency_expenses_breakdown = $stmt_emergency_expenses->get_result();
$total_emergency_expenses = 0;
while($row = $emergency_expenses_breakdown->fetch_assoc()){
    $total_emergency_expenses += $row['amount'];
}
$emergency_expenses_breakdown->data_seek(0); 


// Expected Cash & Ending Cash from summary
$sql_cash_summary = "SELECT expected_cash, ending_cash FROM cash_day_summary WHERE user_id = ? AND unit = ? AND date = ?";
$stmt_cash_summary = $conn->prepare($sql_cash_summary);
$stmt_cash_summary->bind_param("iss", $employee_id, $unit, $today);
$stmt_cash_summary->execute();
$result_cash_summary = $stmt_cash_summary->get_result();
$expected_cash = $beginning_cash + $gross_sales - $total_expenses - $total_emergency_expenses;
$ending_cash = 0;
if($result_cash_summary->num_rows > 0){
    $row = $result_cash_summary->fetch_assoc();
    $expected_cash = $row['expected_cash'];
    $ending_cash = $row['ending_cash'];
}
$excess_short = $ending_cash - $expected_cash;

// --- PDF GENERATION ---
$dompdf = new Dompdf();

$html = "
<html>
<head>
<style>
    body { font-family: sans-serif; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    .header { text-align: center; margin-bottom: 20px; }
    .header h1, .header p { margin: 0; }
    .summary-table { margin-top: 20px; }
    .breakdown-table { margin-top: 20px; }
    .footer { margin-top: 50px; text-align: right; }
</style>
</head>
<body>

<div class='header'>
    <h1>Company Name</h1>
    <p>Unit: {$unit}</p>
    <p>Employee: {$employee_name}</p>
    <p>Date: " . date("F j, Y") . "</p>
</div>

<h3>Sales Summary</h3>
<table class='breakdown-table'>
    <thead>
        <tr>
            <th>Item</th>
            <th>Qty</th>
            <th>Price</th>
            <th>Total</th>
        </tr>
    </thead>
    <tbody>";
while ($row = $sales_breakdown->fetch_assoc()) {
    $html .= "<tr>
                <td>{$row['item_name']}</td>
                <td>{$row['quantity']}</td>
                <td>" . number_format($row['price'], 2) . "</td>
                <td>" . number_format($row['total'], 2) . "</td>
            </tr>";
}
$html .= "<tr><td colspan='3'><strong>Gross Sales</strong></td><td><strong>" . number_format($gross_sales, 2) . "</strong></td></tr>";
$html .= "</tbody></table>";

$html .= "<h3>Expense Breakdown</h3>
<table class='breakdown-table'>
    <thead>
        <tr>
            <th>Reason</th>
            <th>Amount</th>
        </tr>
    </thead>
    <tbody>";
while ($row = $expenses_breakdown->fetch_assoc()) {
    $html .= "<tr>
                <td>{$row['reason']}</td>
                <td>" . number_format($row['amount'], 2) . "</td>
            </tr>";
}
$html .= "<tr><td><strong>Total Expenses</strong></td><td><strong>" . number_format($total_expenses, 2) . "</strong></td></tr>";
$html .= "</tbody></table>";


$html .= "<h3>Emergency Expense Breakdown</h3>
<table class='breakdown-table'>
    <thead>
        <tr>
            <th>Reason</th>
            <th>Amount</th>
        </tr>
    </thead>
    <tbody>";
while ($row = $emergency_expenses_breakdown->fetch_assoc()) {
    $html .= "<tr>
                <td>{$row['reason']}</td>
                <td>" . number_format($row['amount'], 2) . "</td>
            </tr>";
}
$html .= "<tr><td><strong>Total Emergency Expenses</strong></td><td><strong>" . number_format($total_emergency_expenses, 2) . "</strong></td></tr>";
$html .= "</tbody></table>";


$html .= "<h3>Cash Summary</h3>
<table class='summary-table'>
    <tr><td>Beginning Cash</td><td>" . number_format($beginning_cash, 2) . "</td></tr>
    <tr><td>Gross Sales</td><td>" . number_format($gross_sales, 2) . "</td></tr>
    <tr><td>Total Expenses</td><td>-" . number_format($total_expenses, 2) . "</td></tr>
    <tr><td>Emergency Expenses</td><td>-" . number_format($total_emergency_expenses, 2) . "</td></tr>
    <tr><td><strong>Expected Cash</strong></td><td><strong>" . number_format($expected_cash, 2) . "</strong></td></tr>
    <tr><td>Ending Cash</td><td>" . number_format($ending_cash, 2) . "</td></tr>
    <tr><td><strong>Excess / Short</strong></td><td><strong>" . number_format($excess_short, 2) . "</strong></td></tr>
</table>

<div class='footer'>
    <p>_________________________</p>
    <p>Signature</p>
</div>

</body>
</html>";

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("daily_report_" . $today . ".pdf", ["Attachment" => 1]);

?>

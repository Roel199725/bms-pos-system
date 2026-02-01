<?php
include("../config/db.php");
include("../includes/auth_check.php");
include("../includes/functions.php");

if ($_SESSION['role'] !== 'employee') {
    die("Access denied");
}

$employee_id = $_SESSION['user_id'];
$unit = $_SESSION['unit'];
$today = date("Y-m-d");
$employee_name = $_SESSION['name'];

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

// Total Expenses Today
$sql_total_expenses = "SELECT SUM(amount) as total_expenses FROM expenses WHERE user_id = ? AND unit = ? AND DATE(created_at) = ?";
$stmt_total_expenses = $conn->prepare($sql_total_expenses);
$stmt_total_expenses->bind_param("iss", $employee_id, $unit, $today);
$stmt_total_expenses->execute();
$result_total_expenses = $stmt_total_expenses->get_result();
$total_expenses = $result_total_expenses->fetch_assoc()['total_expenses'] ?? 0;

// Emergency Expenses Today
$sql_emergency_expenses = "SELECT SUM(amount) as total_emergency_expenses FROM emergency_expenses WHERE user_id = ? AND unit = ? AND DATE(created_at) = ?";
$stmt_emergency_expenses = $conn->prepare($sql_emergency_expenses);
$stmt_emergency_expenses->bind_param("iss", $employee_id, $unit, $today);
$stmt_emergency_expenses->execute();
$result_emergency_expenses = $stmt_emergency_expenses->get_result();
$emergency_expenses = $result_emergency_expenses->fetch_assoc()['total_emergency_expenses'] ?? 0;

// Expected Cash
$expected_cash = $beginning_cash + $gross_sales - $total_expenses - $emergency_expenses;

$ending_cash = 0;
$excess_short = 0;

// Handle form submission for ending cash
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ending_cash'])) {
    $ending_cash = (float)$_POST['ending_cash'];
    $excess_short = $ending_cash - $expected_cash;

    // Save to cash_day_summary
    $sql_save_summary = "INSERT INTO cash_day_summary (user_id, unit, date, beginning_cash, gross_sales, total_expenses, emergency_expenses, expected_cash, ending_cash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt_save_summary = $conn->prepare($sql_save_summary);
    $stmt_save_summary->bind_param("isssddddd", $employee_id, $unit, $today, $beginning_cash, $gross_sales, $total_expenses, $emergency_expenses, $expected_cash, $ending_cash);
    $stmt_save_summary->execute();
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Today's Report</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<h2>Today's Report</h2>

<p><strong>Date:</strong> <?php echo date("F j, Y"); ?></p>
<p><strong>Employee:</strong> <?php echo $employee_name; ?></p>
<p><strong>Unit:</strong> <?php echo $unit; ?></p>

<table border='1' cellpadding='10'>
    <tr>
        <th>Beginning Cash</th>
        <td><?php echo number_format($beginning_cash, 2); ?></td>
    </tr>
    <tr>
        <th>Gross Sales Today</th>
        <td><?php echo number_format($gross_sales, 2); ?></td>
    </tr>
    <tr>
        <th>Total Expenses Today</th>
        <td><?php echo number_format($total_expenses, 2); ?></td>
    </tr>
    <tr>
        <th>Emergency Expenses Today</th>
        <td><?php echo number_format($emergency_expenses, 2); ?></td>
    </tr>
    <tr>
        <th>Expected Cash</th>
        <td><strong><?php echo number_format($expected_cash, 2); ?></strong></td>
    </tr>
</table>

<hr>

<form method="POST" action="">
    <label for="ending_cash">Ending Cash:</label>
    <input type="number" step="0.01" name="ending_cash" id="ending_cash" value="<?php echo $ending_cash; ?>" required>
    <button type="submit">Save and Calculate</button>
</form>

<?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
    <hr>
    <h3>Cash Summary</h3>
    <table border='1' cellpadding='10'>
        <tr>
            <th>Ending Cash</th>
            <td><?php echo number_format($ending_cash, 2); ?></td>
        </tr>
        <tr>
            <th>Excess / Short</th>
            <td style="color: <?php echo ($excess_short >= 0) ? 'green' : 'red'; ?>;">
                <?php echo number_format($excess_short, 2); ?>
            </td>
        </tr>
    </table>
<?php endif; ?>

<br>
<a href="export_today_report_pdf.php">📄 Export to PDF</a><br><br>
<a href="employee_pos.php">Back to POS</a><br>
<a href="../auth/logout.php">Logout</a>

</body>
</html>

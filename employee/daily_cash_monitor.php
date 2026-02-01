<?php
include("../config/db.php");
include("../includes/auth_check.php");

if ($_SESSION['role'] !== 'employee') {
    die("Access denied");
}

$employee_id = $_SESSION['user_id'];
$unit = $_SESSION['unit'];
$employee_name = $_SESSION['name'];

// Handle month selection
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$year = date('Y', strtotime($selected_month));
$month = date('m', strtotime($selected_month));

$sql = "SELECT * FROM cash_day_summary 
        WHERE user_id = ? 
        AND unit = ? 
        AND YEAR(date) = ? 
        AND MONTH(date) = ? 
        ORDER BY date ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("isii", $employee_id, $unit, $year, $month);
$stmt->execute();
$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html>
<head>
    <title>Daily Cash Monitor</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<h2>📊 Daily Cash Monitor</h2>
<p><strong>Employee:</strong> <?php echo $employee_name; ?></p>
<p><strong>Unit:</strong> <?php echo $unit; ?></p>


<form method="GET" action="">
    <label for="month">Month:</label>
    <input type="month" id="month" name="month" value="<?php echo $selected_month; ?>">
    <button type="submit">View</button>
</form>

<table border='1' cellpadding='10' style="margin-top: 20px;">
    <thead>
        <tr>
            <th>Date</th>
            <th>Beginning Cash</th>
            <th>Gross Sales</th>
            <th>Total Expenses</th>
            <th>Emergency Expenses</th>
            <th>Expected Cash</th>
            <th>Ending Cash</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo date("F j, Y", strtotime($row['date'])); ?></td>
                    <td><?php echo number_format($row['beginning_cash'], 2); ?></td>
                    <td><?php echo number_format($row['gross_sales'], 2); ?></td>
                    <td><?php echo number_format($row['total_expenses'], 2); ?></td>
                    <td><?php echo number_format($row['emergency_expenses'], 2); ?></td>
                    <td><?php echo number_format($row['expected_cash'], 2); ?></td>
                    <td><?php echo number_format($row['ending_cash'], 2); ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="7">No records found for the selected month.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<br>
<a href="employee_pos.php">Back to POS</a><br>
<a href="../auth/logout.php">Logout</a>

</body>
</html>
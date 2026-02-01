<?php
include_once __DIR__ . '/includes/admin_header.php';
?>

<link rel="stylesheet" href="../assets/css/admin_reports.css">

<div class="reports-container">
    <h1>Today's Summary</h1>
    <p>This report shows a summary of sales, expenses, and cash for all employees and units for today.</p>
</div>

<?php
// Get today's date
$today = date('Y-m-d');

// Query to get today's summary grouped by unit
$sql = "
    SELECT 
        unit,
        SUM(gross_sales) as total_sales,
        SUM(total_expenses) as total_expenses,
        SUM(emergency_expenses) as total_emergency_expenses,
        SUM(expected_cash) as total_expected_cash,
        SUM(ending_cash) as total_ending_cash
    FROM cash_day_summary
    WHERE DATE(date) = ?
    GROUP BY unit
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $today);
$stmt->execute();
$result = $stmt->get_result();

$summary_data = [];
while ($row = $result->fetch_assoc()) {
    $summary_data[$row['unit']] = $row;
}

// Calculate totals
$total_sales = 0;
$total_expenses = 0;
$total_emergency_expenses = 0;
$total_expected_cash = 0;
$total_ending_cash = 0;

foreach ($summary_data as $unit => $data) {
    $total_sales += $data['total_sales'];
    $total_expenses += $data['total_expenses'];
    $total_emergency_expenses += $data['total_emergency_expenses'];
    $total_expected_cash += $data['total_expected_cash'];
    $total_ending_cash += $data['total_ending_cash'];
}

$total_excess_short = $total_ending_cash - $total_expected_cash;

?>

<div class="reports-container">
    <h1>Today's Summary (<?php echo date("F j, Y"); ?>)</h1>
    
    <div class="summary-cards">
        <div class="card">
            <h3>Total Sales</h3>
            <p>₱<?php echo number_format($total_sales, 2); ?></p>
        </div>
        <div class="card">
            <h3>Total Expenses</h3>
            <p>₱<?php echo number_format($total_expenses, 2); ?></p>
        </div>
        <div class="card">
            <h3>Total Emergency Expenses</h3>
            <p>₱<?php echo number_format($total_emergency_expenses, 2); ?></p>
        </div>
        <div class="card">
            <h3>Total Ending Cash</h3>
            <p>₱<?php echo number_format($total_ending_cash, 2); ?></p>
        </div>
        <div class="card <?php echo ($total_excess_short >= 0) ? 'excess' : 'short'; ?>">
            <h3>Excess / Short</h3>
            <p>₱<?php echo number_format($total_excess_short, 2); ?></p>
        </div>
    </div>

    <h2>Summary by Unit</h2>
    <table class="report-table">
        <thead>
            <tr>
                <th>Unit</th>
                <th>Total Sales</th>
                <th>Total Expenses</th>
                <th>Total Emergency Expenses</th>
                <th>Expected Cash (System)</th>
                <th>Total Ending Cash (Reported)</th>
                <th>Excess / Short</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($summary_data)): ?>
                <tr>
                    <td colspan="7">No data available for today.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($summary_data as $unit => $data): ?>
                    <?php $excess_short = $data['total_ending_cash'] - $data['total_expected_cash']; ?>
                    <tr>
                        <td><?php echo htmlspecialchars($unit); ?></td>
                        <td><?php echo number_format($data['total_sales'], 2); ?></td>
                        <td><?php echo number_format($data['total_expenses'], 2); ?></td>
                        <td><?php echo number_format($data['total_emergency_expenses'], 2); ?></td>
                        <td><?php echo number_format($data['total_expected_cash'], 2); ?></td>
                        <td><?php echo number_format($data['total_ending_cash'], 2); ?></td>
                        <td class="<?php echo ($excess_short >= 0) ? 'excess' : 'short'; ?>">
                            <?php echo number_format($excess_short, 2); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

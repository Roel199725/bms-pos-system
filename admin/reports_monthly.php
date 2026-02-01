<?php
include_once __DIR__ . '/includes/admin_header.php';
?>

<link rel="stylesheet" href="../assets/css/admin_reports.css">

<div class="reports-container">
    <h1>Monthly Sales & Expense Report</h1>
    
    <form method="GET" action="">
        <label for="month">Month:</label>
        <input type="month" id="month" name="month" value="<?php echo date('Y-m'); ?>">
        
        <label for="unit">Unit:</label>
        <select id="unit" name="unit">
            <option value="all">All</option>
            <option value="SETH">SETH</option>
            <option value="SAMSTUDIO">SAMSTUDIO</option>
        </select>
        
        <button type="submit">Filter</button>
    </form>
    
    <?php
    // Handle filters
    $selected_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
    $selected_unit = isset($_GET['unit']) ? $_GET['unit'] : 'all';

    // Prepare the query for daily breakdown
    $sql = "
        SELECT 
            date,
            SUM(gross_sales) as daily_sales,
            SUM(total_expenses) as daily_expenses
        FROM cash_day_summary 
        WHERE YEAR(date) = ? AND MONTH(date) = ?
    ";
    
    $params = ['ii', date('Y', strtotime($selected_month)), date('m', strtotime($selected_month))];

    if ($selected_unit !== 'all') {
        $sql .= " AND unit = ?";
        $params[0] .= 's';
        $params[] = $selected_unit;
    }

    $sql .= " GROUP BY date ORDER BY date";
    
    $stmt = $conn->prepare($sql);
    
    $bind_names = [$params[0]];
    for ($i = 1; $i < count($params); $i++) {
        $bind_names[] = &$params[$i];
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);

    $stmt->execute();
    $result = $stmt->get_result();
    
    $daily_data = [];
    $total_sales = 0;
    $total_expenses = 0;

    while($row = $result->fetch_assoc()) {
        $daily_data[] = $row;
        $total_sales += $row['daily_sales'];
        $total_expenses += $row['daily_expenses'];
    }
    
    $net_sales = $total_sales - $total_expenses;

    ?>
    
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
            <h3>Net Sales</h3>
            <p>₱<?php echo number_format($net_sales, 2); ?></p>
        </div>
    </div>
    
    <h2>Daily Breakdown</h2>
    <table class="report-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Sales</th>
                <th>Expenses</th>
                <th>Net Sales</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($daily_data)): ?>
                <tr>
                    <td colspan="4">No data available for the selected filters.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($daily_data as $data): ?>
                    <tr>
                        <td><?php echo date("F j, Y", strtotime($data['date'])); ?></td>
                        <td><?php echo number_format($data['daily_sales'], 2); ?></td>
                        <td><?php echo number_format($data['daily_expenses'], 2); ?></td>
                        <td><?php echo number_format($data['daily_sales'] - $data['daily_expenses'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    
    <h2>Graphical Representation</h2>
    <div class="chart-container">
        <?php
        $max_value = 0;
        foreach ($daily_data as $data) {
            $net = $data['daily_sales'] - $data['daily_expenses'];
            if (abs($net) > $max_value) {
                $max_value = abs($net);
            }
        }
        
        foreach ($daily_data as $data):
            $net = $data['daily_sales'] - $data['daily_expenses'];
            $height = ($max_value > 0) ? (abs($net) / $max_value) * 100 : 0;
            $color_class = ($net >= 0) ? 'bar-positive' : 'bar-negative';
        ?>
            <div class="bar-wrapper">
                <div class="bar <?php echo $color_class; ?>" style="height: <?php echo $height; ?>%;" title="Net: <?php echo number_format($net, 2); ?>"></div>
                <div class="bar-label"><?php echo date("d", strtotime($data['date'])); ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
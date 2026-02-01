<?php
include_once __DIR__ . '/includes/admin_header.php';
?>

<link rel="stylesheet" href="../assets/css/admin_reports.css">

<div class="reports-container">
    <h1>Daily Cash Monitor</h1>
    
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
    
    <table class="report-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Unit</th>
                <th>Gross Sales</th>
                <th>Expenses</th>
                <th>Emergency Expenses</th>
                <th>Expected Cash</th>
                <th>Ending Cash</th>
                <th>Excess / Short</th>
            </tr>
        </thead>
        <?php
            // Handle filters
            $selected_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
            $selected_unit = isset($_GET['unit']) ? $_GET['unit'] : 'all';

            // Prepare the query
            $sql = "SELECT date, unit, gross_sales, total_expenses, emergency_expenses, expected_cash, ending_cash FROM cash_day_summary WHERE YEAR(date) = ? AND MONTH(date) = ?";
            $params = ['ii', date('Y', strtotime($selected_month)), date('m', strtotime($selected_month))];
            
            if ($selected_unit !== 'all') {
                $sql .= " AND unit = ?";
                $params[0] .= 's';
                $params[] = $selected_unit;
            }

            $sql .= " ORDER BY date, unit";
            
            $stmt = $conn->prepare($sql);
            
            // Dynamically bind parameters
            $bind_names = [$params[0]];
            for ($i = 1; $i < count($params); $i++) {
                $bind_names[] = &$params[$i];
            }
            call_user_func_array([$stmt, 'bind_param'], $bind_names);

            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0):
                while($row = $result->fetch_assoc()):
                    $excess_short = $row['ending_cash'] - $row['expected_cash'];
            ?>
                <tr>
                    <td><?php echo date("F j, Y", strtotime($row['date'])); ?></td>
                    <td><?php echo htmlspecialchars($row['unit']); ?></td>
                    <td><?php echo number_format($row['gross_sales'], 2); ?></td>
                    <td><?php echo number_format($row['total_expenses'], 2); ?></td>
                    <td><?php echo number_format($row['emergency_expenses'], 2); ?></td>
                    <td><?php echo number_format($row['expected_cash'], 2); ?></td>
                    <td><?php echo number_format($row['ending_cash'], 2); ?></td>
                    <td class="<?php echo ($excess_short >= 0) ? 'excess' : 'short'; ?>">
                        <?php echo number_format($excess_short, 2); ?>
                    </td>
                </tr>
            <?php 
                endwhile;
            else:
            ?>
                <tr>
                    <td colspan="8">No records found for the selected filters.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <h2>Cash Excess/Short Trend</h2>
    <div class="chart-container">
        <?php
        $result->data_seek(0); // Reset result set pointer
        $max_value = 0;
        $chart_data = [];
        while($row = $result->fetch_assoc()) {
            $excess_short = $row['ending_cash'] - $row['expected_cash'];
            $chart_data[] = ['date' => $row['date'], 'value' => $excess_short];
            if (abs($excess_short) > $max_value) {
                $max_value = abs($excess_short);
            }
        }

        foreach ($chart_data as $data):
            $height = ($max_value > 0) ? (abs($data['value']) / $max_value) * 100 : 0;
            $color_class = ($data['value'] >= 0) ? 'bar-positive' : 'bar-negative';
        ?>
            <div class="bar-wrapper">
                <div class="bar <?php echo $color_class; ?>" style="height: <?php echo $height; ?>%;" title="Net: <?php echo number_format($data['value'], 2); ?>"></div>
                <div class="bar-label"><?php echo date("d", strtotime($data['date'])); ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php
include("../config/db.php");
include("../includes/auth_check.php");

if ($_SESSION['role'] !== 'employee') {
    die("Access denied");
}
?>

<!DOCTYPE html>
<html>
<head>
<title>POS</title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="../assets/js/pos.js"></script>
</head>
<div class="pos-container">
    <h2>Employee POS</h2>

    <div class="search-container">
        <input type="text" id="search-box" placeholder="Search by Item No or Name...">
    </div>

    <form method="POST" action="../api/pos_add_sale.php">
        <div id="search-results">
            <!-- Search results will be loaded here -->
        </div>
        
        <input type="hidden" name="item_id" id="item_id" value="">
        <input type="hidden" name="item_type" id="item_type" value="">

        <div class="sale-details">
            <label>Quantity</label>
            <input type="number" name="qty" id="qty" min="1" value="1" required>

            <label>Total</label>
            <input type="text" id="total" readonly>

            <button type="submit" disabled>Confirm Sale</button>
        </div>
    </form>
</div>

<br>
<a href="daily_pdf.php">📄 Export Daily PDF</a><br>
<a href="employee_reports_today.php">📈 Today's Report</a><br>
<a href="daily_cash_monitor.php">📊 Daily Cash Monitor</a><br><br>
<a href="../auth/logout.php">Logout</a>

</body>
</html>

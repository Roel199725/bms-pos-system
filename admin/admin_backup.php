<?php
include("../config/db.php");
include("../includes/auth_check.php");
if($_SESSION['role'] != 'admin') exit("Admins only");

if(isset($_POST['backup'])){
    $filename = "backup_".date("Ymd_His").".sql";
    system("mysqldump -u root bms > ../backups/$filename");
    echo "<p>Backup created: $filename</p>";
}
?>

<h2>Backup</h2>
<form method="POST">
    <button name="backup">Create Backup</button>
</form>

<?php
include("../includes/auth_check.php");
include("../config/db.php");
include("../includes/functions.php");

if ($_POST) {
    $name  = clean($_POST['name']);
    $type  = $_POST['type'];
    $price = $_POST['price'];

    $stmt = $conn->prepare("
        INSERT INTO services (name, type, price, category, active)
        VALUES (?, ?, ?, 'SAM', 1)
    ");
    $stmt->bind_param("ssd", $name, $type, $price);
    $stmt->execute();
}

$services = $conn->query("SELECT * FROM services WHERE active=1 AND category='SAM'");
?>

<h2>SAM Studio Services</h2>

<form method="POST">
    <input name="name" placeholder="Service Name" required>

    <select name="type" required>
        <option value="fixed">Fixed Price</option>
        <option value="per_page">Per Page</option>
        <option value="per_unit">Per Unit</option>
        <option value="per_hour">Per Hour</option>
    </select>

    <input name="price" type="number" step="0.01" placeholder="Price" required>

    <button>Add Service</button>
</form>

<hr>

<table border="1" cellpadding="5">
<tr>
    <th>Service</th>
    <th>Type</th>
    <th>Price</th>
    <th>Action</th>
</tr>

<?php while($s = $services->fetch_assoc()): ?>
<tr>
    <td><?= $s['name'] ?></td>
    <td><?= strtoupper($s['type']) ?></td>
    <td>₱<?= number_format($s['price'],2) ?></td>
    <td>
        <a href="service_edit.php?id=<?= $s['id'] ?>">Edit</a> |
        <a href="service_delete.php?id=<?= $s['id'] ?>" onclick="return confirm('Delete service?')">Delete</a>
    </td>
</tr>
<?php endwhile; ?>
</table>

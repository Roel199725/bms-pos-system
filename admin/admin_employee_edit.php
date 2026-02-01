<?php
include("../includes/auth_check.php");

// Admin access only
if ($_SESSION['role'] !== 'admin') {
    die("Access denied. You must be an administrator.");
}

// Validate ID from GET
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    die("Invalid employee ID.");
}

// Handle Update Employee POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Invalid CSRF token.");
    }

    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? ''; // Optional
    $role = $_POST['role'] ?? '';
    $unit = trim($_POST['unit'] ?? '');

    $errors = [];
    if (empty($name)) $errors[] = "Name is required.";
    if (empty($username)) $errors[] = "Username is required.";
    if (!in_array($role, ['admin', 'employee'])) $errors[] = "Invalid role selected.";
    if (empty($unit) || !in_array($unit, ['SETH', 'SAMSTUDIO'])) $errors[] = "Invalid unit selected.";

    // Check if username exists for another user
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $stmt->bind_param("si", $username, $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $errors[] = "Username already taken by another account.";
    }
    $stmt->close();

    if (!empty($errors)) {
        die(implode("<br>", $errors));
    } else {
        if (!empty($password)) {
            // --- Update with password change ---
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $update_stmt = $conn->prepare(
                "UPDATE users SET name=?, username=?, password=?, role=?, unit=? WHERE id=?"
            );
            $update_stmt->bind_param(
                "sssssi", 
                $name, $username, $hashed_password, $role, $unit, $id
            );
        } else {
            // --- Update without password change ---
            $update_stmt = $conn->prepare(
                "UPDATE users SET name=?, username=?, role=?, unit=? WHERE id=?"
            );
            $update_stmt->bind_param(
                "ssssi", 
                $name, $username, $role, $unit, $id
            );
        }
        $update_stmt->execute();
        $update_stmt->close();

        header("Location: admin_employees.php");
        exit;
    }
}


// --- Fetch data for form display (GET request) ---

// Fetch user data
$user_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->bind_param("i", $id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
if ($user_result->num_rows === 0) {
    die("Employee not found.");
}
$user = $user_result->fetch_assoc();
$user_stmt->close();


?>

<h1>Edit Employee: <?= htmlspecialchars($user['name']) ?></h1>

<form method="POST" action="">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
    
    <label>Name: <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required></label><br>
    <label>Username: <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required></label><br>
    <label>New Password (leave blank to keep current): <input type="password" name="password"></label><br>
    
    <label>Role: 
        <select name="role" required>
            <option value="employee" <?= $user['role'] == 'employee' ? 'selected' : '' ?>>Employee</option>
            <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
        </select>
    </label><br>
    
    <label>Unit: 
        <select name="unit" required>
            <option value="SETH" <?= $user['unit'] == 'SETH' ? 'selected' : '' ?>>SETH</option>
            <option value="SAMSTUDIO" <?= $user['unit'] == 'SAMSTUDIO' ? 'selected' : '' ?>>SAMSTUDIO</option>
        </select>
    </label><br>
    
    <button type="submit">Update Employee</button>
</form>
<br>
<a href="admin_employees.php">Back to Employee List</a>
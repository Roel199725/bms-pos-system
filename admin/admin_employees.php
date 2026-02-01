<?php
// Includes admin header, which handles auth, session, and CSRF.
include_once __DIR__ . '/includes/admin_header.php';

// Handle Add Employee POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_employee'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Invalid CSRF token.");
    }

    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';
    $unit = trim($_POST['unit'] ?? '');
    
    $errors = [];
    if (empty($name)) $errors[] = "Name is required.";
    if (empty($username)) $errors[] = "Username is required.";
    if (empty($password)) $errors[] = "Password is required.";
    if (!in_array($role, ['admin', 'employee'])) $errors[] = "Invalid role selected.";
    if (empty($unit) || !in_array($unit, ['SETH', 'SAMSTUDIO'])) $errors[] = "Invalid unit selected.";
    
    // Check if username exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $errors[] = "Username already exists.";
    }
    $stmt->close();

    if (!empty($errors)) {
        die(implode("<br>", $errors));
    } else {
        // Hash password and insert user
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $insert_stmt = $conn->prepare(
            "INSERT INTO users (name, username, password, role, unit) VALUES (?, ?, ?, ?, ?)"
        );
        $insert_stmt->bind_param("sssss", $name, $username, $hashed_password, $role, $unit);
        $insert_stmt->execute();
        $insert_stmt->close();

        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// --- Fetch data for page display ---



// Fetch all users with their unit
$users_stmt = $conn->prepare(
    "SELECT id, name, username, role, unit 
     FROM users
     ORDER BY name"
);
$users_stmt->execute();
$users = $users_stmt->get_result();

?>

<h1>Employee Management</h1>

<h3>Add New Employee</h3>
<form method="POST" action="">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
    <input type="hidden" name="add_employee" value="1">
    
    <label>Name: <input type="text" name="name" required></label><br>
    <label>Username: <input type="text" name="username" required></label><br>
    <label>Password: <input type="password" name="password" required></label><br>
    
    <label>Role: 
        <select name="role" required>
            <option value="employee">Employee</option>
            <option value="admin">Admin</option>
        </select>
    </label><br>
    
    <label>Unit: 
        <select name="unit" required>
            <option value="">-- Select Unit --</option>
            <option value="SETH">SETH</option>
            <option value="SAMSTUDIO">SAMSTUDIO</option>
        </select>
    </label><br>
    
    <button type="submit">Add Employee</button>
</form>

<hr>

<h3>Current Employees</h3>
<table border="1" cellpadding="5">
    <thead>
        <tr>
            <th>Name</th>
            <th>Username</th>
            <th>Role</th>
            <th>Unit</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php while($user = $users->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($user['name']) ?></td>
            <td><?= htmlspecialchars($user['username']) ?></td>
            <td><?= ucfirst($user['role']) ?></td>
            <td><?= htmlspecialchars($user['unit'] ?? 'N/A') ?></td>
            <td>
                <a href="admin_employee_edit.php?id=<?= $user['id'] ?>">Edit</a> |
                <form method="POST" action="admin_employee_delete.php" style="display:inline;">
                    <input type="hidden" name="id" value="<?= $user['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <button type="submit" onclick="return confirm('Are you sure?')">Delete</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>
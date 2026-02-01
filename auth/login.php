<?php
include_once(__DIR__ . '/../config/db.php');
session_start();

// Generate CSRF token if not set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. CSRF Validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Invalid CSRF token. Please try again.";
    } else {
        // 2. Input Validation
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = "Username and password are required.";
        } else {
            $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            if ($user && password_verify($password, $user['password'])) {
                // Regenerate session ID
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['unit'] = $user['unit']; // Store unit

                // Generate a new CSRF token for the authenticated session
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                // 3. Update Redirect
                header("Location: " . BASE_URL . "/index.php");
                exit;
            } else {
                $error = "Invalid username or password";
            }
        }
    }
}
?>

<h2>Login</h2>

<?php if(!empty($error)) echo "<p style='color:red'>" . htmlspecialchars($error) . "</p>"; ?>

<form method="POST" action="">
    <!-- Add CSRF token to form -->
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
    <input name="username" placeholder="Username" required>
    <input name="password" type="password" placeholder="Password" required>
    <button type="submit">Login</button>
</form>

<?php
/**
 * Logs a user action to the audit_logs table using a prepared statement.
 *
 * @param mysqli $conn The database connection object.
 * @param int $user_id The ID of the user performing the action.
 * @param string $action A description of the action performed.
 */
function log_action($conn, $user_id, $action) {
    // Use a prepared statement to prevent SQL injection
    $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action) VALUES (?, ?)");
    if ($stmt) {
        $stmt->bind_param("is", $user_id, $action);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Formats a number as a currency string.
 *
 * @param float $amount The amount to format.
 * @return string The formatted currency string.
 */
function format_currency($amount) {
    return "₱" . number_format($amount, 2);
}

// The 'clean' function has been removed. Use prepared statements for database inputs
// and htmlspecialchars() for HTML outputs at the point of rendering.

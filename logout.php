<?php
session_start();
include('db.php'); // Include your database connection file

// Get the current user's ID from the session
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

    // Update the last_active field to NULL when the user logs out
    $update_status = "UPDATE users SET last_activity = NULL WHERE user_id = ?";
    $stmt = $conn->prepare($update_status);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
}

// Unset all session variables
session_unset();

// Destroy the session
session_destroy();

// Redirect to the login page or home page
header("Location: index.php");
exit();
?>


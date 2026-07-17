<?php
include '../db.php';
session_start();

$current_user_id = $_SESSION['user_id'];

// Update last activity
$sql = "UPDATE users SET last_activity = NOW() WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $current_user_id);
$stmt->execute();
?>

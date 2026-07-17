<?php
include '../db.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] != 3 && $_SESSION['role_id'] != 6)) {
    header("Location: ../login.php");
    exit();
}

$message_id = intval($_POST['message_id']);
$current_user_id = $_SESSION['user_id'];

// Delete the message if the current user is either the sender or the receiver
$sql = "DELETE FROM messages WHERE message_id = ? AND (sender_id = ? OR receiver_id = ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $message_id, $current_user_id, $current_user_id);
$stmt->execute();
?>

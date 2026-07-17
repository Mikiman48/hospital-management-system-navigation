<?php
include '../db.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

$current_user_id = $_SESSION['user_id'];
$receiver_id = intval($_GET['receiver_id']);

$sql = "SELECT * FROM messages 
        WHERE (sender_id = ? AND receiver_id = ?) 
        OR (sender_id = ? AND receiver_id = ?) 
        ORDER BY timestamp";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iiii", $current_user_id, $receiver_id, $receiver_id, $current_user_id);
$stmt->execute();
$messages = $stmt->get_result();

while ($message = $messages->fetch_assoc()) {
    $message_class = ($message['sender_id'] == $current_user_id) ? 'sent' : 'received';
    echo "<div class='message $message_class' data-id='{$message['message_id']}'>"; // Add data-id attribute
    echo "<div class='bubble'>";
    echo htmlspecialchars($message['message']);
    echo "<small>" . date('H:i', strtotime($message['timestamp'])) . "</small>";
    echo "</div></div>";
}
?>

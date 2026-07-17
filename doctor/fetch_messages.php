<?php
include('../db.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}
if (!isset($_GET['sender_id']) || !isset($_GET['receiver_id'])) {
    die("Invalid request.");
}

$sender_id = $_GET['sender_id'];
$receiver_id = $_GET['receiver_id'];

$sql = "SELECT m.message, m.timestamp, u.firstname, u.user_id 
        FROM messages m 
        JOIN users u ON m.sender_id = u.user_id 
        WHERE (m.sender_id = ? AND m.receiver_id = ?) 
           OR (m.sender_id = ? AND m.receiver_id = ?) 
        ORDER BY m.timestamp ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iiii", $sender_id, $receiver_id, $receiver_id, $sender_id);
$stmt->execute();
$messages = $stmt->get_result();

while ($message = $messages->fetch_assoc()) {
    $message_class = $message['user_id'] == $sender_id ? 'sent' : 'received';
    echo "<div class='message $message_class'>
            <strong>{$message['firstname']}:</strong> 
            {$message['message']}
            <span class='timestamp'>{$message['timestamp']}</span>
          </div>";
}
$stmt->close();
$conn->close();
?>

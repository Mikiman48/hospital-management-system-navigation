<?php
include '../db.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['prescription_id'])) {
    $prescription_id = $_POST['prescription_id'];

    // Update the 'given' status to 1
    $sql = "UPDATE prescriptions SET given = 1 WHERE prescription_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $prescription_id);
    
    if ($stmt->execute()) {
        echo "Success";
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>

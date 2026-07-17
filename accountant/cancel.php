<?php
include('../db.php');
session_start();
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $lab_test_id = $_POST['lab_test_id'];
    $accountant_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

    // Validate input data
    if (empty($lab_test_id) || empty($accountant_id)) {
        die('Invalid input data');
    }

    // Check if the payment has already been approved
    $sql = "SELECT payment_status FROM lab_tests WHERE lab_test_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $lab_test_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    if ($row['payment_status'] == 1) {
        die('Cannot cancel an already approved payment.');
    }

    // Update payment status to canceled
    $sql = "UPDATE lab_tests SET submitted = 0, accountant_id = ? WHERE lab_test_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $accountant_id, $lab_test_id);

    if ($stmt->execute()) {
        echo "Payment cancelled successfully.";
    } else {
        echo "Failed to cancel payment.";
    }

    $stmt->close();
    $conn->close();

    // Redirect back to the dashboard or another page
    header("Location: accountant_dashboard.php");
    exit();
}
?>

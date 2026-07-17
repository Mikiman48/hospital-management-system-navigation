<?php
include('../db.php');
session_start();
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}
$response = array('status' => 'error', 'message' => 'Something went wrong');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $lab_test_id = $_POST['lab_test_id'];
    $accountant_id = $_POST['accountant_id'];

    // Validate input data
    if (empty($lab_test_id) || empty($accountant_id)) {
        $response['message'] = 'Invalid input data';
        echo json_encode($response);
        exit();
    }

    // Check if the payment has already been approved
    $sql = "SELECT payment_status FROM lab_tests WHERE lab_test_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $lab_test_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    if ($row['payment_status'] == 1) {
        $response['message'] = 'This payment has already been approved.';
        echo json_encode($response);
        exit();
    }

    // Update payment status to approved
    $sql = "UPDATE lab_tests SET payment_status = 1, accountant_id = ? WHERE lab_test_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $accountant_id, $lab_test_id);

    if ($stmt->execute()) {
        $response['status'] = 'success';
        $response['message'] = 'Payment approved successfully';
    } else {
        $response['message'] = 'Failed to approve payment';
    }

    $stmt->close();
    $conn->close();
}

echo json_encode($response);
?>

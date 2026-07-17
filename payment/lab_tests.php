<?php
session_start();
include 'db.php'; // Include your DB connection here

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    // Capture payment response from Chapa
    $tx_ref = $_GET['tx_ref'];  // Transaction reference
    $status = $_GET['status'];  // Payment status (e.g., 'success' or 'failed')
    $payment_method = $_GET['payment_method'];
    $account_number = $_GET['account_number'];
    
    // Get prescription and lab test IDs from the transaction
    $prescription_id = $_GET['prescription_id'];
    $lab_test_id = $_GET['lab_test_id'];
    $accountant_id = $_GET['accountant_id'];

    if ($status == 'success') {
        // Update Prescription Payment Status
        if (!empty($prescription_id)) {
            $sql = "UPDATE prescriptions SET payment_status = 1, payment_method = ?, account_number = ?,  WHERE prescription_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssii", $payment_method, $account_number, $accountant_id, $prescription_id);
            $stmt->execute();
        }

        // Update Lab Test Payment Status
        if (!empty($lab_test_id)) {
            $sql = "UPDATE lab_tests SET payment_status = 1, payment_method = ?, account_number = ?, accountant_id = ? WHERE lab_test_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssii", $payment_method, $account_number, $accountant_id, $lab_test_id);
            $stmt->execute();
        }

        // Redirect to success page or show success message
        echo "Payment successful!";
    } else {
        // Handle payment failure
        echo "Payment failed!";
    }

    $stmt->close();
    $conn->close();
} else {
    echo "Invalid request!";
}
?>

<?php

// Initialize a cURL session for an outgoing request
$ch = curl_init();

// Set the Ngrok URL for the request
curl_setopt($ch, CURLOPT_URL, "https://c910-213-55-79-195.ngrok-free.app ");

// Add the ngrok-skip-browser-warning header
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'ngrok-skip-browser-warning: any_value'
));

// Set the options for the request
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

// Execute the request
$response = curl_exec($ch);

// Check if there was an error with the request
if (curl_errno($ch)) {
    file_put_contents('callback_errors.txt', 'Curl error: ' . curl_error($ch) . "\n", FILE_APPEND);
}

// Close the cURL session
curl_close($ch);

// Log the response for debugging purposes
file_put_contents('callback_log.txt', "Response from API: " . $response . "\n", FILE_APPEND);
?>




<?php
session_start();
include 'db.php'; // Include your DB connection script

// Log the request method for debugging purposes
file_put_contents('callback_log.txt', "Request method used: " . $_SERVER['REQUEST_METHOD'] . "\n", FILE_APPEND);

// Check if the request method is POST or GET
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = $_POST;
} elseif ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $data = $_GET;
} else {
    // Log invalid request methods
    file_put_contents('callback_errors.txt', "Invalid request method used: " . $_SERVER['REQUEST_METHOD'] . "\n", FILE_APPEND);
    exit();  // Stop execution
}

// Log received data for debugging
file_put_contents('callback_log.txt', print_r($data, true), FILE_APPEND);

// Check if required parameters exist
if (!isset($data['tx_ref']) || !isset($data['status']) || !isset($data['phone'])) {
    file_put_contents('callback_errors.txt', "Missing required parameters.\n", FILE_APPEND);
    exit();  // Stop execution
}

// Capture the parameters
$tx_ref = $data['tx_ref'];
$status = $data['status'];
$payment_method = 'Telebirr'; // We only use Telebirr for payment
$account_number = $data['phone']; // Phone number used for payment
$patient_id = isset($data['patient_id']) ? $data['patient_id'] : null; // Patient ID passed from the form
$lab_test_id = isset($data['lab_test_id']) ? $data['lab_test_id'] : null; // Lab Test ID passed from the form

// Only proceed if payment is successful
if ($status == 'success') {
    // Update payment status for the Lab Test
    $sql = "UPDATE lab_tests SET payment_status = 1, payment_method = ?, account_number = ? WHERE lab_test_id = ? AND patient_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssii", $payment_method, $account_number, $lab_test_id, $patient_id);

    if ($stmt->execute()) {
        // Log successful database update
        file_put_contents('callback_log.txt', "Payment success: $tx_ref\n", FILE_APPEND);
    } else {
        // Log error in case of failure
        file_put_contents('callback_errors.txt', "Error updating lab test: " . $stmt->error . "\n", FILE_APPEND);
    }

    $stmt->close();
} else {
    // Log payment failure
    file_put_contents('callback_errors.txt', "Payment failed for tx_ref: $tx_ref\n", FILE_APPEND);
}

$conn->close();

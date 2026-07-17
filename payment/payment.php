<?php
session_start();
include 'db.php'; // Include your DB connection script

$patient_id = 49; // Fetch the patient ID (e.g., from the session or request)

// Initialize the total amount
$total_amount = 0;

// Fetch unpaid prescriptions total
$sql_prescription = "SELECT SUM(medicine_price) AS total_prescription FROM prescriptions WHERE patient_id = ? AND payment_status = 0";
$stmt = $conn->prepare($sql_prescription);
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $total_amount += $row['total_prescription'];
}

// Fetch unpaid lab tests total
$sql_lab_tests = "SELECT SUM(test_price) AS total_lab_tests FROM lab_tests WHERE patient_id = ? AND payment_status = 0";
$stmt->prepare($sql_lab_tests);
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $total_amount += $row['total_lab_tests'];
}

$stmt->close();
$conn->close();

// Ensure the total amount is properly formatted as a decimal
$total_amount = number_format((float)$total_amount, 2, '.', '');

// Debugging: var_dump to check the value of total amount
// var_dump($total_amount);
?>

<!-- Payment Form -->
<form method="POST" action="https://api.chapa.co/v1/hosted/pay">
    <!-- Chapa Public Key -->
    <input type="hidden" name="public_key" value="CHAPUBK_TEST-TZ1wMHRLRcwFqdChtOCIxpUrqoV5PFPJ" />
    
    <!-- Transaction Reference -->
    <input type="hidden" name="tx_ref" value="unique_transaction_reference_<?php echo uniqid(); ?>" />
    
    <!-- Amount and Currency -->
    <input type="hidden" name="amount" value="<?php echo $total_amount; ?>" />
    <input type="hidden" name="currency" value="ETB" />

    <!-- Include patient_id and lab_test_id to pass to callback -->
    <input type="hidden" name="patient_id" value="<?php echo $patient_id; ?>" />
    <input type="hidden" name="lab_test_id" value="65" /> <!-- Example Lab Test ID -->

    <!-- Callback URL -->
    <input type="hidden" name="callback_url" value="https://c910-213-55-79-195.ngrok-free.app/finalp17/payment/callback.php" />

    <input type="hidden" name="return_url" value="https://c910-213-55-79-195.ngrok-free.app/finalp17/payment/return.php" />
    <!-- Customer Information -->
    <label for="first_name">First Name:</label>
    <input type="text" name="first_name" required />

    <label for="last_name">Last Name:</label>
    <input type="text" name="last_name" required />

    <label for="email">Email:</label>
    <input type="email" name="email" required />

    <!-- Telebirr Phone Number -->
    <label for="phone">Phone Number (Telebirr):</label>
    <input type="text" name="phone" pattern="09[0-9]{8}" title="Phone number must be a valid 09xxxxxxxx number" required />

    <!-- Submit button to proceed with the payment -->
    <button type="submit">Pay with Telebirr</button>
</form>

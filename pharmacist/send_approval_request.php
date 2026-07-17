<?php
include '../db.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

// Get the POST data
$prescription_id = $_POST['prescription_id'];
$pharmacist_id = $_POST['pharmacist_id'];

// Validate the input
if (!isset($prescription_id) || !isset($pharmacist_id)) {
    $_SESSION['message'] = 'Invalid input';
    header("Location: pharmacist_dashboard.php");
    exit();
}

// Check if the pharmacist ID is valid
$sql = "SELECT user_id FROM users WHERE user_id = ? AND role_id = 4"; // Assuming role_id 4 is for Pharmacists
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $pharmacist_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['message'] = 'Invalid Pharmacist ID';
    header("Location: pharmacist_dashboard.php");
    exit();
}

// Close the statement
$stmt->close();

// Fetch the medicine details from the prescriptions and medicines tables
$sql = "SELECT m.stock, m.used, m.price AS medicine_unit_price, p.amount_prescribed, m.medicine_id 
        FROM prescriptions p 
        JOIN medicines m ON p.medicine_id = m.medicine_id 
        WHERE p.prescription_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $prescription_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $stock = $row['stock'];
    $used = $row['used'];
    $medicine_unit_price = $row['medicine_unit_price'];
    $amount_prescribed = $row['amount_prescribed'];
    $medicine_id = $row['medicine_id'];

    // Calculate the available stock after the new prescription
    $new_used = $used + $amount_prescribed;
    $available_stock_after = $stock - $new_used;

    // Check if there is enough stock available
    if ($available_stock_after >= 0) {
        // Calculate the total medicine price for the prescription
        $total_medicine_price = $medicine_unit_price * $amount_prescribed;

        // Update the prescriptions table with the new medicine price and pharmacist ID
        $sql = "UPDATE prescriptions SET pharmacist_id = ?, medicine_price = ?, submitted = 1 WHERE prescription_id = ?";
        $update_stmt = $conn->prepare($sql);
        $update_stmt->bind_param("idi", $pharmacist_id, $total_medicine_price, $prescription_id);

        if ($update_stmt->execute()) {
            $_SESSION['message'] = 'Request sent successfully. Stock updated.';
            header("Location: pharmacist_dashboard.php");
        } else {
            $_SESSION['message'] = 'Failed to update prescription: ' . $update_stmt->error;
            header("Location: pharmacist_dashboard.php");
        }

        $update_stmt->close();
    } else {
        $_SESSION['message'] = 'Not enough stock available to fulfill this request.';
        header("Location: pharmacist_dashboard.php");
    }
} else {
    $_SESSION['message'] = 'Prescription not found or invalid.';
    header("Location: pharmacist_dashboard.php");
}

$stmt->close();
$conn->close();
?>

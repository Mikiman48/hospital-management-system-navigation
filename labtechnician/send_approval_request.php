<?php
include '../db.php';
session_start();
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}


// Get the POST data
$lab_test_id = $_POST['lab_test_id'];
$price = $_POST['price'];
$technician_id = $_POST['technician_id'];

// Validate the input
// if (!isset($lab_test_id) || !isset($price) || !isset($technician_id)) {
//     $_SESSION['message'] = 'Invalid input';
// 	header("Location: lab_technician.php");
//     exit();
// }

// Convert the price to a float and validate it
$price = floatval($price);
if ($price < 10) {
   $_SESSION['message'] = 'Invalid Price';
	header("Location: lab_technician.php");
    exit();
	
}

// Check if the technician ID is valid
$sql = "SELECT user_id FROM users WHERE user_id = ? AND role_id = 5"; // Assuming role_id 5 is for Lab Technicians
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $technician_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
   $_SESSION['message'] = 'Invalid Technician ID';
	header("Location: lab_technician.php");
    exit();
}

// Update the lab_tests table to set the submitted column to 1
$sql = "UPDATE lab_tests SET test_price = ?, lab_technician_id = ?, submitted = 1 WHERE lab_test_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("dii", $price, $technician_id, $lab_test_id);

if ($stmt->execute()) {
   $_SESSION['message'] = 'request is sent Successfully';
	header("Location: lab_technician.php");
} else {
   $_SESSION['message'] = 'Failed to update database';
	header("Location: lab_technician.php");
}

$stmt->close();
$conn->close();

// Redirect back to the previous page
header("Location: lab_technician.php");
exit();
?>

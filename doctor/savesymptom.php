<?php

session_start();
require('../db.php'); // Ensure this file contains your database connection code
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

if ($_POST) {
    // Retrieve posted data
    $sym = $_POST['sym'];
    $doctorid = $_SESSION['user_id'];
    $patientid = $_POST['patient_id']; // Get patient_id from POST data
    $date = date("Y-m-d");

    // Check if patient_id is set
    if (!$patientid) {
        echo "Error: Patient ID is not set.";
        exit;
    }

    // Check if patient_id exists in the patients table
    $check_patient_sql = "SELECT * FROM `patients` WHERE `patient_id` = '$patientid'";
    $check_patient_result = mysqli_query($conn, $check_patient_sql);

    if (mysqli_num_rows($check_patient_result) == 0) {
        echo "Error: Patient ID does not exist.";
        exit;
    }

    // Construct the SQL query to insert the diagnosis record
    $sql = "INSERT INTO `diagnosis` (`patient_id`, `doctor_id`, `diagnosis_date`, `diagnosis`) 
            VALUES ('$patientid', '$doctorid', '$date', '$sym')";

    // Execute the query and check for errors
    if (mysqli_query($conn, $sql)) {
		$_SESSION['message'] = "Diagnosis successfully added .";
        echo '<script>window.history.go(-1);</script>'; // This will redirect the user back to the previous page
    } else {
        echo "Error: " . $sql . "<br>" . mysqli_error($conn);
    }
} else {
    echo "Error: No POST data received.";
}

// Close the database connection
mysqli_close($conn);
?>

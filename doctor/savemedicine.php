<?php
session_start(); // Ensure session is started
require('../db.php'); // Include your database connection script

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}
$date = date("Y-m-d"); // Get current date

// Ensure this script only runs for POST requests
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate and sanitize input
    if (isset($_POST['medicine'], $_POST['amount_prescribed'], $_SESSION['user_id'])) {
        $medicine = trim($_POST['medicine']);
        $amount_prescribed = intval($_POST['amount_prescribed']); // Retrieve the amount prescribed
        $doctorid = $_SESSION['user_id'];

        // Validate if patient_id is set in the session
        if (isset($_SESSION['patient_id'])) {
            $patientid = $_SESSION['patient_id'];
        } else {
            // Redirect back to add.php if patient_id is not set in session
            $_SESSION['message'] = "Error: Patient ID is not set.";
            header("Location: add.php?patient_id=".$_SESSION['patient_id']."&doctorname=".$_SESSION['doctorname']."&appointment_time=".$_SESSION['appointment_time']);
            exit;
        }

        // Fetch medicine_id based on medicine name
        $medicine_sql = "SELECT `medicine_id` FROM `medicines` WHERE `name` = ?";
        $stmt = $conn->prepare($medicine_sql);
        $stmt->bind_param("s", $medicine);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $medicine_row = $result->fetch_assoc();
            $medicine_id = $medicine_row['medicine_id'];

            // Insert prescription record with amount prescribed
            $sql = "INSERT INTO `prescriptions` (`patient_id`, `doctor_id`, `medicine_id`, `amount_prescribed`, `date_prescribed`) 
                    VALUES (?, ?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($sql);
            $insert_stmt->bind_param("iiiis", $patientid, $doctorid, $medicine_id, $amount_prescribed, $date);

            if ($insert_stmt->execute()) {
                $_SESSION['message'] = "Prescription successfully added.";
                header("Location: add.php?patient_id=".$_SESSION['patient_id']."&doctorname=".$_SESSION['doctorname']."&appointment_time=".$_SESSION['appointment_time']);
                exit;
            } else {
                $_SESSION['message'] = "Error inserting prescription: " . $insert_stmt->error;
                header("Location: add.php?patient_id=".$_SESSION['patient_id']."&doctorname=".$_SESSION['doctorname']."&appointment_time=".$_SESSION['appointment_time']);
                exit;
            }

            $insert_stmt->close();
        } else {
            // Redirect back to add.php if no medicine is found
            $_SESSION['message'] = "Error: Medicine not found.";
            header("Location: add.php?patient_id=".$_SESSION['patient_id']."&doctorname=".$_SESSION['doctorname']."&appointment_time=".$_SESSION['appointment_time']);
            exit;
        }

        $stmt->close();
    } else {
        $_SESSION['message'] = "Error: Invalid input or session.";
        header("Location: add.php?patient_id=".$_SESSION['patient_id']."&doctorname=".$_SESSION['doctorname']."&appointment_time=".$_SESSION['appointment_time']);
        exit;
    }
} else {
    $_SESSION['message'] = "Error: Invalid request method.";
    header("Location: add.php?patient_id=".$_SESSION['patient_id']."&doctorname=".$_SESSION['doctorname']."&appointment_time=".$_SESSION['appointment_time']);
    exit;
}

// Close the database connection
$conn->close();
?>

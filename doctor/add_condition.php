<?php
include('../db.php');
session_start();
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}


// Prepare and execute the insertion of each row
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patients = $_POST['patient'];
    $dates = $_POST['date'];
    $nurseids = $_POST['nurseid'];
    $hours = $_POST['hour'];
    $conditions = $_POST['condition'];

    $stmt = $conn->prepare("INSERT INTO patient_schedule (patient, date, nurseid, hour, condition) VALUES (?, ?, ?, ?, ?)");

    for ($i = 0; $i < count($patients); $i++) {
        $patient = $patients[$i];
        $date = $dates[$i];
        $nurseid = $nurseids[$i];
        $hour = $hours[$i];
        $condition = $conditions[$i];

        $stmt->bind_param("sssss", $patient, $date, $nurseid, $hour, $condition);
        $stmt->execute();
    }

    $stmt->close();
    $conn->close();

    echo "Conditions added successfully!";
} else {
    echo "Invalid request method.";
}
?>

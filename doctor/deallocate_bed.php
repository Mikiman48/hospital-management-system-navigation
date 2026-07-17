<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}
// Check if patient_id is set in the URL parameters
if (!isset($_GET['patient_id'])) {
    $_SESSION['message'] = "Error: Required parameters are not set.";
    header("Location: doctor_dashboard.php");
    exit();
}

$patient_id = $_GET['patient_id'];

// Fetch the bed and room details associated with the patient
$sql = "SELECT bed_id, room_id FROM patient_beds WHERE patient_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $bed_id = $row['bed_id'];
        $room_id = $row['room_id'];

        // Update bed status to 'available'
        $update_bed_sql = "UPDATE beds SET status = 'available' WHERE bed_id = ?";
        $update_bed_stmt = $conn->prepare($update_bed_sql);
        $update_bed_stmt->bind_param("i", $bed_id);
        $update_bed_stmt->execute();

        // Check if at least one bed in the room is now available
        $check_room_sql = "SELECT COUNT(*) AS available_beds 
                           FROM beds WHERE room_id = ? AND status = 'available'";
        $check_room_stmt = $conn->prepare($check_room_sql);
        $check_room_stmt->bind_param("i", $room_id);
        $check_room_stmt->execute();
        $check_room_result = $check_room_stmt->get_result();
        $room_data = $check_room_result->fetch_assoc();

        if ($room_data['available_beds'] > 0) {
            // Update room status to 'available' if at least one bed is available
            $update_room_sql = "UPDATE rooms SET status = 'available' WHERE room_id = ?";
            $update_room_stmt = $conn->prepare($update_room_sql);
            $update_room_stmt->bind_param("i", $room_id);
            $update_room_stmt->execute();
        }
    }
    
    // Update the bed_status of the patient to 'deallocated'
    $update_patient_beds_sql = "UPDATE patient_beds SET bed_status = 'deallocated' WHERE patient_id = ?";
    $update_patient_beds_stmt = $conn->prepare($update_patient_beds_sql);
    $update_patient_beds_stmt->bind_param("i", $patient_id);
    $update_patient_beds_stmt->execute();

    $_SESSION['message'] = "Success: Bed deallocated successfully.";
} else {
    $_SESSION['message'] = "Error: No beds found for the given patient.";
}

header("Location: doctor_dashboard.php");
exit();
?>

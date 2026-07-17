<?php
session_start(); // Start session to use session variables


if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

if (isset($_GET['id'])) {
    $user_id = $_GET['id'];

    // Database connection
    $conn = new mysqli('localhost', 'root', '', 'finalproject17');
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Array of related tables to check
    $related_tables = ['diagnosis', 'notes',  'patient_beds', 'patient_conditions'];
    $has_related_records = false;

    // Check for related records in each table
    foreach ($related_tables as $table) {
        $related_records_sql = "SELECT COUNT(*) FROM $table WHERE patient_id = ?";
        $check_stmt = $conn->prepare($related_records_sql);
        $check_stmt->bind_param("i", $user_id);
        $check_stmt->execute();
        $check_stmt->bind_result($related_count);
        $check_stmt->fetch();
        $check_stmt->close();

        if ($related_count > 0) {
            $has_related_records = true;
            break; // Exit the loop if any related records are found
        }
    }

    if ($has_related_records) {
        $_SESSION['message'] = "Error: Cannot delete patient because they have related records in other tables.";
        header("Location: index.php");
        exit();
    }

    // Proceed with deletion if there are no related records
    $sql = "DELETE FROM patients WHERE patient_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Patient deleted successfully";
        header("Location: index.php");
        exit();
    } else {
        $_SESSION['message'] = "Error deleting patient: " . $stmt->error;
        header("Location: index.php");
        exit();
    }

    $stmt->close();
    $conn->close();
}
?>

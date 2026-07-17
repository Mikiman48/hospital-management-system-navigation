<!-- doctor_dashboard.php -->
<?php
include('../db.php');
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}
$doctor_id = $_SESSION['user_id'];
$current_date = date('Y-m-d');

// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];

// Fetch notifications for the doctor for the current date
$sql = "SELECT p.patient_id, CONCAT(p.firstname, ' ', p.middlename, ' ', p.lastname) as patientname, a.appointment_time
        FROM appointments a
        JOIN patients p ON a.patient_id = p.patient_id
        WHERE a.doctor_id = ? AND DATE(a.appointment_time) = ? ORDER BY a.appointment_time DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $doctor_id, $current_date);
$stmt->execute();
$notifications = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <link rel="stylesheet" href="../hms_css/clock.css">
</head>
<body>
<!-- topbar-->
<?php include 'topbar.php'; ?>
<!-- end of topbar-->
<!-- sidebar-->
<?php include 'sidebar.php'; ?>
<!-- end of sidebar-->

<!-- start of mainarea.php -->
<div id="mainContent" class="main-content">
    <h3>Assigned Patients for Today</h3>
    <div class="real-clock">
        <div class="clock-face">
            <div class="hand hour-hand"></div>
            <div class="hand minute-hand"></div>
            <div class="hand second-hand"></div>
        </div>
    </div>
    <div id="timeDisplay" class="time-display"></div>

    <input type="text" id="searchBar" placeholder="Search..." class="search-bar">
    <button id="refreshButton" class="btn btn-primary mb-3" onclick="toggleAutoRefresh()">Auto Refresh: OFF</button>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="message <?php echo strpos($_SESSION['message'], 'Error') === false ? 'success' : 'error'; ?>">
            <?php
            echo $_SESSION['message'];
            unset($_SESSION['message']);
            ?>
        </div>
    <?php endif; ?>

    <table class="table table-striped table-hover table-bordered">
        <thead class="thead-dark">
            <tr>
                <th>Patient ID</th>
                <th>Patient Name</th>
                <th>Doctor First Name</th>
                <th>Appointment Date</th>
                <th>Appointment Time</th>
                <th>Medical History</th>
                <th>Prescriptions</th>
                <th>Allocate Bed</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($notifications->num_rows > 0) {
                while($row = $notifications->fetch_assoc()) {
                    $appointment_datetime = explode(' ', $row['appointment_time']);
                    $appointment_date = $appointment_datetime[0];
                    $appointment_time = $appointment_datetime[1];
                    echo "<tr>";
                    echo "<td>" . $row['patient_id'] . "</td>";
                    echo "<td>" . $row['patientname'] . "</td>";
                    echo "<td>" . $doctor_firstname . "</td>";
                    echo "<td>" . $appointment_date . "</td>";
                    echo "<td>" . $appointment_time . "</td>";
					
					
                    echo "<td><a href='patient-history.php?patient_id=" . $row['patient_id'] . "' class='btn btn-info btn-sm'>View</a></td>";
                    echo "<td><a href='add.php?patient_id=" . $row['patient_id'] . "&doctorname=" . urlencode($doctor_firstname) . "&appointment_time=" . urlencode($row['appointment_time']) . "' class='btn btn-primary btn-sm'>Add</a></td>";
                    echo "<td><a href='nurse.php?patient_id=" . $row['patient_id'] . "&doctor_id=" . urlencode($doctor_id) . "' class='btn btn-success btn-sm'>Allocate</a></td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='8'>No assigned patients for today</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<!-- end of main content-->
<!-- footer-->
<?php include '../top_side_footer/footer.php'; ?>
    <script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="../bootstrap/dist/umd/popper.min.js"></script>
    <script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>
</body>
</html>

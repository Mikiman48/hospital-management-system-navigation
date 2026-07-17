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


if(isset($_GET['patient_id'])){
    $patient_id = $_GET['patient_id'];

$sql = "SELECT 
    patients.patient_id,
    patients.firstname AS patient_name,
    appointments.appointment_time,
    users.firstname AS doctor_name,
    appointments.appointment_id,
    appointments.doctor_id
FROM appointments
INNER JOIN patients ON appointments.patient_id = patients.patient_id
INNER JOIN users ON appointments.doctor_id = users.user_id
WHERE appointments.patient_id = '$patient_id'";


    $result = mysqli_query($conn, $sql);
}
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
    <h3>Medical History of Patient</h3>
    
    <table class="table table-striped table-hover table-bordered">
        <thead class="thead-dark">
            <tr>
              <th>Patient ID</th>
                        <th>Patient Name</th>
                        <th>Appointment Time</th>
						<th>Doctor ID</th>
                        <th>Doctor</th>
                        <th>Action</th>
            </tr>
        </thead>
        <tbody>
    
       
		 <?php
if (mysqli_num_rows($result) > 0) {

    while ($row = mysqli_fetch_assoc($result)) {

        echo "<tr>";
        echo "<td>{$row['patient_id']}</td>";
        echo "<td>{$row['patient_name']}</td>";
        echo "<td>{$row['appointment_time']}</td>";
        echo "<td>{$row['doctor_id']}</td>";
        echo "<td>{$row['doctor_name']}</td>";
        echo "<td>
            <a href='med_history.php?patient_id={$row['patient_id']}&patient_name={$row['patient_name']}&appointment_time={$row['appointment_time']}'
               class='btn btn-info btn-sm'>
               View
            </a>
        </td>";
        echo "</tr>";

    } // ✅ closes while

} else { // ✅ now PHP knows this belongs to the IF

    echo "<tr><td colspan='6'>No appointment found</td></tr>";

}
?>

        </tbody>
</table>	
</div>

<!-- end of main content-->
<!-- footer-->
<?php include '../top_side_footer/footer.php'; ?>

<?php include '../top_side_footer/footer.php'; ?>
    <script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="../bootstrap/dist/umd/popper.min.js"></script>
    <script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>

</body>
</html>

<?php
include('../db.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}
$doctor_id = $_SESSION['user_id'];
// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];
// Ensure the patient_id and doctor_id are set in the URL parameters
if (!isset($_GET['patient_id']) || !isset($_GET['doctor_id'])) {
    die("Required parameters are not set. Please go back to the previous page.");
}

// Retrieve patient_id and doctor_id from the URL parameters
$patient_id = $_GET['patient_id'];
$doctor_id = $_GET['doctor_id'];
// Fetch available rooms and corresponding beds
function getAvailableRoomsAndBeds($conn) {
    $sql = "SELECT r.room_id, r.room_number, b.bed_id, b.bed_number 
            FROM rooms r 
            JOIN beds b ON r.room_id = b.room_id 
            WHERE b.status = 'available'
            GROUP BY r.room_id, b.bed_id";
    $result = mysqli_query($conn, $sql);
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}
function patientAlreadyHasBed($conn, $patient_id) {
    $sql = "SELECT 1 
            FROM patient_beds 
            WHERE patient_id = ? 
              AND bed_status = 'allocated'
            LIMIT 1";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $patient_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    return mysqli_stmt_num_rows($stmt) > 0;
}

// Function to assign a patient and nurse to a bed
function assignPatientToBed($conn, $patient_id, $doctor_id, $bed_id, $room_id) {

    $timestamp = date('Y-m-d H:i:s');

    // Insert patient-bed allocation
    $sql = "INSERT INTO patient_beds 
            (patient_id, doctor_id, bed_id, room_id, timestamp, bed_status)
            VALUES (?, ?, ?, ?, ?, 'allocated')";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param(
        $stmt,
        'iiiis',
        $patient_id,
        $doctor_id,
        $bed_id,
        $room_id,
        $timestamp
    );
    mysqli_stmt_execute($stmt);

    // Update bed status
    $update_sql = "UPDATE beds SET status = 'occupied' WHERE bed_id = ?";
    $update_stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($update_stmt, 'i', $bed_id);
    mysqli_stmt_execute($update_stmt);

    return true;
}

// Handle form submission
$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_bed = explode('_', $_POST['room_bed']);
    $room_id = intval($room_bed[0]);
    $bed_id = intval($room_bed[1]);

 if (patientAlreadyHasBed($conn, $patient_id)) {
    $_SESSION['message'] = "❌ This patient is already assigned to a bed.";
    header("Location: doctor_dashboard.php");
    exit();
}

assignPatientToBed($conn, $patient_id, $doctor_id, $bed_id, $room_id);

$_SESSION['message'] = "✅ Patient successfully assigned to bed.";
header("Location: doctor_dashboard.php");
exit();
    // Set session message and redirect to doctor_dashboard.php
    $_SESSION['message'] = htmlspecialchars($message);
    header("Location: doctor_dashboard.php");
    exit();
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
    <style>
        /* Additional styles specific to this page */
        .form-container {
            background-color: #ffffff;
            margin-left: 330px;
            margin-top: 80px;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            max-width: 400px;
            width: 100%;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        select {
            width: 100%;
            padding: 8px;
            margin-bottom: 16px;
            border: 1px solid #ccc;
            border-radius: 4px;
            background-color: #f9f9f9;
            color: #333;
        }
        input[type="submit"] {
            width: 100%;
            background-color: blue;
            color: white;
            padding: 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        input[type="submit"]:hover {
            background-color: #45a049;
        }
    </style>
</head>
<body>
<!-- topbar -->
<?php include 'topbar.php'; ?>
<!-- end of topbar -->

<!-- sidebar -->
<?php include 'sidebar.php'; ?>
<!-- end of sidebar -->

<!-- start of main content -->
<div id="mainContent" class="main-content">
    <div class="form-container">
   <h2>Assign Patient to Bed</h2>

<form method="post" action="">

    <label for="room_bed">Room and Bed</label>
    <select id="room_bed" name="room_bed" required>
        <?php
            $rooms_and_beds = getAvailableRoomsAndBeds($conn);
            foreach ($rooms_and_beds as $item) {
                echo "<option value='{$item['room_id']}_{$item['bed_id']}'>
                        Room {$item['room_number']} - Bed {$item['bed_number']}
                      </option>";
            }
        ?>
    </select>

    <button type="submit" name="assign_bed" class="btn btn-primary">
        Assign Bed
    </button>
    </div>
</div>
<!-- end of main content -->

<!-- footer -->


<?php include '../top_side_footer/footer.php'; ?>
    <script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="../bootstrap/dist/umd/popper.min.js"></script>
    <script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>

</body>
</html>
<?php
$conn->close();
?>
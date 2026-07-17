<?php
include('../db.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}
// Fetch total registered patients for today, this week, this month, and this year
$sql_today = "SELECT COUNT(*) as count FROM patients WHERE DATE(registration_date) = CURDATE()";
$sql_week = "SELECT COUNT(*) as count FROM patients WHERE YEARWEEK(registration_date, 1) = YEARWEEK(CURDATE(), 1)";
$sql_month = "SELECT COUNT(*) as count FROM patients WHERE MONTH(registration_date) = MONTH(CURDATE()) AND YEAR(registration_date) = YEAR(CURDATE())";
$sql_year = "SELECT COUNT(*) as count FROM patients WHERE YEAR(registration_date) = YEAR(CURDATE())";

$result_today = $conn->query($sql_today)->fetch_assoc()['count'];
$result_week = $conn->query($sql_week)->fetch_assoc()['count'];
$result_month = $conn->query($sql_month)->fetch_assoc()['count'];
$result_year = $conn->query($sql_year)->fetch_assoc()['count'];

// Fetch total assigned patients for today
$sql_assigned_today = "SELECT COUNT(*) as count FROM patient_assignments WHERE DATE(assignment_start) = CURDATE()";
$result_assigned_today = $conn->query($sql_assigned_today)->fetch_assoc()['count'];

$user = $_SESSION['user_id'];

// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receptionist Dashboard</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
   <style>
    .circle-display {
        display: flex;
        justify-content: center; /* Center the items horizontally */
        align-items: center; /* Align items vertically */
        flex-wrap: wrap; /* Allow circles to wrap to the next line */
        gap: 40px; /* Space between each circle */
        margin-top: 30px; /* Space from the top */
    }

    .circle-item {
        display: flex;
        flex-direction: column; /* Stack circle and text vertically */
        align-items: center; /* Center text below the circle */
        text-align: center;
    }

    .badge-circle {
        display: flex;
        justify-content: center;
        align-items: center;
        border-radius: 50%;
        background-color: #ff6347; /* Default tomato color */
        color: white;
        font-weight: bold;
        width: 80px; /* Increased width */
        height: 80px; /* Increased height */
        font-size: 24px; /* Larger font size */
        margin-bottom: 10px; /* Space between circle and text */
    }

    .badge-circle.green {
        background-color: #4caf50; /* Green */
    }

    .badge-circle.blue {
        background-color: #2196f3; /* Blue */
    }

    .badge-circle.yellow {
        background-color: #ffeb3b; /* Yellow */
        color: black; /* Black text for better contrast */
    }

    .badge-circle.red {
        background-color: #f44336; /* Red */
    }
</style>

</head>
<body>
<!-- Topbar -->
<?php include 'topbar.php'; ?>

<!-- Sidebar -->
<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="heade">
        <h1>Receptionist Dashboard</h1>
    </div>

    <!-- Center the circles and text -->
    <div class="circle-display">
        <div class="circle-item">
            <span class="badge-circle green"><?php echo $result_today; ?></span>
            <p>Registered Patient on This Day</p>
        </div>
        <div class="circle-item">
            <span class="badge-circle blue"><?php echo $result_week; ?></span>
            <p>Registered Patient on This Week</p>
        </div>
        <div class="circle-item">
            <span class="badge-circle yellow"><?php echo $result_month; ?></span>
            <p>Registered Patient on This Month</p>
        </div>
        <div class="circle-item">
            <span class="badge-circle red"><?php echo $result_year; ?></span>
            <p>Registered Patient on This Year</p>
        </div>
        
    </div>
</div>


<!-- Footer -->
<?php include '../top_side_footer/footer.php'; ?>
<!-- End of Footer -->

<!-- Bootstrap JS, jQuery -->
<script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="../bootstrap/dist/umd/popper.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>
</body>
</html>

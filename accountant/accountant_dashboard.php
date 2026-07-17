<?php
include('../db.php');
session_start();


// Check if user is logged in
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
// Queries to fetch total prices for Pharmacy
$today_pharmacy_query = "SELECT SUM(medicine_price) AS total_price FROM prescriptions WHERE submitted = 1 AND payment_status=1 AND DATE(date_prescribed) = CURDATE()";
$week_pharmacy_query = "SELECT SUM(medicine_price) AS total_price FROM prescriptions WHERE submitted = 1 AND payment_status=1 AND YEARWEEK(date_prescribed, 1) = YEARWEEK(CURDATE(), 1)";
$month_pharmacy_query = "SELECT SUM(medicine_price) AS total_price FROM prescriptions WHERE submitted = 1 AND payment_status=1 AND YEAR(date_prescribed) = YEAR(CURDATE()) AND MONTH(date_prescribed) = MONTH(CURDATE())";
$year_pharmacy_query = "SELECT SUM(medicine_price) AS total_price FROM prescriptions WHERE submitted = 1 AND payment_status=1 AND YEAR(date_prescribed) = YEAR(CURDATE())";

// Queries to fetch total prices for Lab
$today_lab_query = "SELECT SUM(test_price) AS total_lab_price FROM lab_tests WHERE submitted = 1 AND payment_status=1 AND DATE(test_date) = CURDATE()";
$week_lab_query = "SELECT SUM(test_price) AS total_lab_price FROM lab_tests WHERE submitted = 1 AND payment_status=1 AND YEARWEEK(test_date, 1) = YEARWEEK(CURDATE(), 1)";
$month_lab_query = "SELECT SUM(test_price) AS total_lab_price FROM lab_tests WHERE submitted = 1 AND payment_status=1 AND YEAR(test_date) = YEAR(CURDATE()) AND MONTH(test_date) = MONTH(CURDATE())";
$year_lab_query = "SELECT SUM(test_price) AS total_lab_price FROM lab_tests WHERE submitted = 1 AND payment_status=1 AND YEAR(test_date) = YEAR(CURDATE())";

// Execute queries and fetch results for Pharmacy
$stmt = $conn->prepare($today_pharmacy_query);
$stmt->execute();
$today_pharmacy_result = $stmt->get_result()->fetch_assoc()['total_price'];

$stmt = $conn->prepare($week_pharmacy_query);
$stmt->execute();
$week_pharmacy_result = $stmt->get_result()->fetch_assoc()['total_price'];

$stmt = $conn->prepare($month_pharmacy_query);
$stmt->execute();
$month_pharmacy_result = $stmt->get_result()->fetch_assoc()['total_price'];

$stmt = $conn->prepare($year_pharmacy_query);
$stmt->execute();
$year_pharmacy_result = $stmt->get_result()->fetch_assoc()['total_price'];

// Execute queries and fetch results for Lab
$stmt = $conn->prepare($today_lab_query);
$stmt->execute();
$today_lab_result = $stmt->get_result()->fetch_assoc()['total_lab_price'];

$stmt = $conn->prepare($week_lab_query);
$stmt->execute();
$week_lab_result = $stmt->get_result()->fetch_assoc()['total_lab_price'];

$stmt = $conn->prepare($month_lab_query);
$stmt->execute();
$month_lab_result = $stmt->get_result()->fetch_assoc()['total_lab_price'];

$stmt = $conn->prepare($year_lab_query);
$stmt->execute();
$year_lab_result = $stmt->get_result()->fetch_assoc()['total_lab_price'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy & Lab Totals</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <style>
        .circle {
            width: 140px;
            height: 140px;
            border-radius:50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            font-size: 26px;
            color: white;
            margin: 20px auto;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
            border: 3px solid #ffffff;  /* white border */
        }
        .circle-label {
            margin-top: 10px;
            font-size: 16px;
            font-weight: bold;
            color: #333;
        }
        .circle-container {
            text-align: center;
            padding: 20px;
        }
        /* Gradient Backgrounds for Circles */
        .bg-pharmacy-today {
            background: linear-gradient(135deg, #1abc9c, #16a085); /* Greenish gradient */
        }
        .bg-lab-today {
            background: linear-gradient(135deg, #3498db, #2980b9); /* Blue gradient */
        }
        .bg-pharmacy-week {
            background: linear-gradient(135deg, #e67e22, #d35400); /* Orange gradient */
        }
        .bg-lab-week {
            background: linear-gradient(135deg, #9b59b6, #8e44ad); /* Purple gradient */
        }
        .bg-pharmacy-month {
            background: linear-gradient(135deg, #f39c12, #e67e22); /* Yellow-Orange gradient */
        }
        .bg-lab-month {
            background: linear-gradient(135deg, #2ecc71, #27ae60); /* Green gradient */
        }
        .bg-pharmacy-year {
            background: linear-gradient(135deg, #e74c3c, #c0392b); /* Red gradient */
        }
        .bg-lab-year {
            background: linear-gradient(135deg, #34495e, #2c3e50); /* Dark Blue gradient */
        }
    </style>
</head>
<body>

<!-- Include the topbar -->
<?php include 'topbar.php'; ?>

<!-- Include the sidebar -->
<?php include 'sidebar.php'; ?>

<!-- Main content area -->
<div id="mainContent" class="main-content">
    <h3>Revenue Overview</h3>
    <div class="row">
        <!-- Today's Revenue -->
        <div class="col-sm-3">
            <div class="circle-container">
                <div class="circle bg-pharmacy-today">
                    <?php echo number_format($today_pharmacy_result, 2); ?>
                </div>
                <div class="circle-label">Today - Pharmacy price</div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="circle-container">
                <div class="circle bg-lab-today">
                    <?php echo number_format($today_lab_result, 2); ?>
                </div>
                <div class="circle-label">Today - Lab price</div>
            </div>
        </div>

        <!-- This Week's Revenue -->
        <div class="col-sm-3">
            <div class="circle-container">
                <div class="circle bg-pharmacy-week">
                    <?php echo number_format($week_pharmacy_result, 2); ?>
                </div>
                <div class="circle-label">This Week - Pharmacy price</div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="circle-container">
                <div class="circle bg-lab-week">
                    <?php echo number_format($week_lab_result, 2); ?>
                </div>
                <div class="circle-label">This Week - Lab price</div>
            </div>
        </div>

        <!-- This Month's Revenue -->
        <div class="col-sm-3">
            <div class="circle-container">
                <div class="circle bg-pharmacy-month">
                    <?php echo number_format($month_pharmacy_result, 2); ?>
                </div>
                <div class="circle-label">This Month - Pharmacy pric</div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="circle-container">
                <div class="circle bg-lab-month">
                    <?php echo number_format($month_lab_result, 2); ?>
                </div>
                <div class="circle-label">This Month - Lab pric</div>
            </div>
        </div>

        <!-- This Year's Revenue -->
        <div class="col-sm-3">
            <div class="circle-container">
                <div class="circle bg-pharmacy-year">
                    <?php echo number_format($year_pharmacy_result, 2); ?>
                </div>
                <div class="circle-label">This Year - Pharmacy pric</div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="circle-container">
                <div class="circle bg-lab-year">
                    <?php echo number_format($year_lab_result, 2); ?>
                </div>
                <div class="circle-label">This Year - Lab price</div>
            </div>
        </div>
    </div>
</div>

<!-- Include the footer -->
<?php include '../top_side_footer/footer.php'; ?>

<!-- Include necessary JS files -->
<script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="../bootstrap/dist/umd/popper.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>
</body>
</html>

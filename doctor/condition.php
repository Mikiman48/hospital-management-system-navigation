<?php
session_start();
include('../db.php');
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
// Ensure the user is logged in and has the correct role
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header("Location: ../login.php");
    exit();
}

// Get the doctor_id and patient_id from session or GET parameters
$doctor_id = isset($_SESSION['doctor_id']) ? intval($_SESSION['doctor_id']) : (isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0);
$patient_id = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : 0;

if ($patient_id === 0) {
    die("No patient selected.");
}

// Query to get the condition details for a specific patient assigned to this doctor
$sql = "SELECT DISTINCT p.patient_id, p.firstname, p.middlename, pc.condition_text, pc.nurse_id, pc.timestamp 
        FROM patient_conditions pc
        INNER JOIN patients p ON pc.patient_id = p.patient_id
        INNER JOIN patient_beds pb ON pb.patient_id = pc.patient_id
        WHERE pb.doctor_id = ? AND p.patient_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $doctor_id, $patient_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DTCSHMS - Patient Condition Details</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <style>
        /* Additional styles specific to this page */
        .no-data {
            text-align: center;
            padding: 20px;
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            border-radius: 5px;
        }
        .message {
            margin: 20px 0;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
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
    <h1>Patient Condition Details</h1>
    <?php if (isset($_SESSION['message'])): ?>
        <div class="message <?php echo strpos($_SESSION['message'], 'Error') === false ? 'success' : 'error'; ?>">
            <?php
                echo $_SESSION['message'];
                unset($_SESSION['message']);
            ?>
        </div>
    <?php endif; ?>

    <?php
    // Display the results
    if ($result->num_rows > 0) {
        echo "<table class='table table-striped table-hover table-bordered'>
                <thead class='thead-dark'>
                    <tr>
                        <th>Patient ID</th>
                        <th>First Name</th>
                        <th>Middle Name</th>
                        <th>Nurse ID</th>
                        <th>Record Time</th>
                        <th>Condition</th>
                    </tr>
                </thead>
                <tbody>";

        while ($row = $result->fetch_assoc()) {
            echo "<tr>
                    <td>" . htmlspecialchars($row['patient_id']) . "</td>
                    <td>" . htmlspecialchars($row['firstname']) . "</td>
                    <td>" . htmlspecialchars($row['middlename']) . "</td>
                    <td>" . htmlspecialchars($row['nurse_id']) . "</td>
                    <td>" . htmlspecialchars($row['timestamp']) . "</td>
                    <td>" . htmlspecialchars($row['condition_text']) . "</td>
                  </tr>";
        }

        echo "</tbody></table>";
    } else {
        echo "<div class='no-data'>No conditions found for this patient.</div>";
    }

    $conn->close();
    ?>
</div>
<!-- end of main content -->

<!-- footer -->
<?php include '../top_side_footer/footer.php'; ?>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>

</body>
</html>

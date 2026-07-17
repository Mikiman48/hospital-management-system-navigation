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

// Check if patient ID is provided in the URL
if (isset($_GET['id'])) {
    $patient_id = $_GET['id'];

    // Fetch patient details from the database
    $sql = "SELECT * FROM patients WHERE patient_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $patient = $result->fetch_assoc();
    } else {
        echo "No patient found";
        exit;
    }
} else {
    echo "Patient ID not provided.";
    exit;
}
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
        .patient-details-container {
            background-color: #f9f9f9;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.2);
            margin-top: 20px;
        }
        .patient-header {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
        }
        .patient-photo {
            width: 150px; /* Width to maintain 3x4 aspect ratio */
            height: 200px; /* Height for 3x4 aspect ratio */
            border-radius: 10px;
            border: 5px solid #007bff;
            margin-right: 20px;
            object-fit: cover; /* Ensures image fits within the dimensions */
        }
        .patient-name {
            font-size: 28px;
            font-weight: bold;
            color: #007bff;
        }
        .patient-info {
            font-size: 18px;
        }
        .patient-info label {
            font-weight: bold;
            color: #555;
        }
        .back-button {
            margin-top: 20px;
        }
    </style>
</head>
<body>

<!-- Topbar -->
<?php include 'topbar.php'; ?>
<!-- End of Topbar -->

<!-- Sidebar -->
<?php include 'sidebar.php'; ?>
<!-- End of Sidebar -->

<!-- Main Content -->
<div id="mainContent" class="main-content">
    <div class="container">
        <div class="patient-details-container">
            <div class="patient-header">
                <img src="<?php echo htmlspecialchars($patient['photo']); ?>" alt="Profile Image" class="patient-photo img-thumbnail">
                <div class="patient-name">
                    <?php echo htmlspecialchars($patient['firstname']) . ' ' . htmlspecialchars($patient['middlename']) . ' ' . htmlspecialchars($patient['lastname']); ?>
                </div>
            </div>
            <div class="patient-info">
                <p><label>Gender:</label> <?php echo htmlspecialchars($patient['gender']); ?></p>
                <p><label>Age:</label> <?php echo htmlspecialchars($patient['age']); ?></p>
                <p><label>Phone:</label> <?php echo htmlspecialchars($patient['phone']); ?></p>
                <p><label>Region:</label> <?php echo htmlspecialchars($patient['region']); ?></p>
                <p><label>Zone:</label> <?php echo htmlspecialchars($patient['zone']); ?></p>
                <p><label>Woreda:</label> <?php echo htmlspecialchars($patient['woreda']); ?></p>
                <p><label>Kebele:</label> <?php echo htmlspecialchars($patient['kebele']); ?></p>
            </div>
            <a href="edit_user.php?id=<?php echo $patient_id; ?>" class="btn btn-primary mt-4">Edit Patient Information</a>
            <a href="index.php" class="btn btn-secondary back-button">Back</a>
        </div>
    </div>
</div>
<!-- End of Main Content -->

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

<?php
$conn->close();
?>

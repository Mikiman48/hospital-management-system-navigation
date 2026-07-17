<?php
include('../db.php');
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

$appointment = null;
$deleteSuccess = false;
$errorMessage = "";

// Fetch the appointment details if `id` is provided in the URL
if (isset($_GET['id'])) {
    $appointment_id = $_GET['id'];

    $sql = "SELECT * FROM appointments WHERE appointment_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $appointment_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $appointment = $result->fetch_assoc();
    }

    $stmt->close();
}

// Delete the appointment if the form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $appointment_id = $_POST['appointment_id'];

    $sql = "DELETE FROM appointments WHERE appointment_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $appointment_id);

    if ($stmt->execute()) {
        $deleteSuccess = true;
    } else {
        $errorMessage = "Error deleting appointment: " . $conn->error;
    }

    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ward Details</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: white;
        }

        .btn-group {
            display: flex;
            justify-content: space-between;
            width: 100%;
        }

        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-size: 16px;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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

<!-- Main content -->
<div id="mainContent" class="main-content">
    <div class="heade">
        <h1>Delete Appointment</h1>
    </div>

    <?php if ($appointment): ?>
        <?php if ($deleteSuccess): ?>
            <div class="message success">Appointment deleted successfully. Redirecting to the previous page...</div>
            <script>
                setTimeout(function() {
                    window.history.go(-2); // Go back to the previous prvious page
                }, 1000); // Redirect after 3 seconds
            </script>
        <?php elseif (!empty($errorMessage)): ?>
            <div class="message error"><?php echo $errorMessage; ?></div>
        <?php else: ?>
            <p>Are you sure you want to delete the following appointment?</p>
            <form method="post" action="delete_appointment.php?id=<?php echo $appointment['appointment_id']; ?>">
                <input type="hidden" name="appointment_id" value="<?php echo $appointment['appointment_id']; ?>">
                <div class="form-group">
                    <label for="patient_id">Patient ID:</label>
                    <input type="text" id="patient_id" name="patient_id" value="<?php echo $appointment['patient_id']; ?>" class="form-control" disabled>
                </div>
                <div class="form-group">
                    <label for="doctor_id">Doctor ID:</label>
                    <input type="text" id="doctor_id" name="doctor_id" value="<?php echo $appointment['doctor_id']; ?>" class="form-control" disabled>
                </div>
                <div class="form-group">
                    <label for="appointment_time">Appointment Time:</label>
                    <input type="datetime-local" id="appointment_time" name="appointment_time" value="<?php echo date('Y-m-d\TH:i', strtotime($appointment['appointment_time'])); ?>" class="form-control" disabled>
                </div>
                <button type="submit" class="btn btn-danger">Yes, Delete</button>
                <a href="javascript:history.back()" class="btn btn-secondary">Cancel</a>
            </form>
        <?php endif; ?>
    <?php else: ?>
        <div class="message error">Appointment not found.</div>
    <?php endif; ?>
</div>
<!-- End of main content -->

<!-- footer -->
<?php include '../top_side_footer/footer.php'; ?>
<!-- end of footer -->

<!-- Bootstrap JS, jQuery -->
<script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="../bootstrap/dist/umd/popper.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>
</body>
</html>

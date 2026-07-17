<?php
include('../db.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

$appointment = null;
$updateSuccess = false;
$errorMessage = "";
$doctor_id = $_SESSION['user_id'];

// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$results = $stmt->get_result();
$doctor = $results->fetch_assoc();
$doctor_firstname = $doctor['firstname'];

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

// Fetch all doctors with their schedules
$sql_schedules = "
    SELECT 
        s.schedule_id, u.user_id AS doctor_id, u.firstname, u.lastname, u.department AS speciality, 
        s.date, s.time_from, s.time_to,
        (SELECT COUNT(*) FROM appointments a WHERE a.doctor_id = u.user_id AND DATE(a.appointment_time) = s.date) AS total_patients
    FROM schedules s
    JOIN users u ON s.user_id = u.user_id
    WHERE u.role_id = 3
    AND (
        (s.date = CURDATE() AND s.time_from <= CURTIME() AND s.time_to >= CURTIME())
        OR (s.date > CURDATE())
    )
    GROUP BY u.user_id
    ORDER BY s.date ASC, s.time_from ASC";
$doctorSchedules = $conn->query($sql_schedules);

// Update the appointment details if the form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $appointment_id = $_POST['appointment_id'];
    $doctor_id = $_POST['doctor_id'];
    $appointment_time = $_POST['appointment_time'];

    // Check if the doctor ID is valid
    $doctorCheckSql = "SELECT * FROM users WHERE user_id = ? AND role_id = 3";
    $doctorCheckStmt = $conn->prepare($doctorCheckSql);
    $doctorCheckStmt->bind_param("i", $doctor_id);
    $doctorCheckStmt->execute();
    $doctorCheckResult = $doctorCheckStmt->get_result();

    if ($doctorCheckResult->num_rows > 0) {
        // The doctor ID is valid, proceed with the update
        if (!empty($doctor_id) && !empty($appointment_time)) {
            $sql = "UPDATE appointments SET doctor_id = ?, appointment_time = ? WHERE appointment_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("isi", $doctor_id, $appointment_time, $appointment_id);

            if ($stmt->execute()) {
                $updateSuccess = true;
                $appointment['doctor_id'] = $doctor_id;
                $appointment['appointment_time'] = $appointment_time;
            } else {
                $errorMessage = "Error updating appointment: " . $conn->error;
            }

            $stmt->close();
        } else {
            $errorMessage = "All fields are required.";
        }
    } else {
        // Invalid doctor ID
        $errorMessage = "Invalid Doctor ID. Please ensure the ID belongs to a user with a role of Doctor.";
    }

    $doctorCheckStmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Appointment</title>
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
    <div class="header">
        <h1>Edit Appointment</h1>
    </div>

    <?php if ($appointment): ?>
        <?php if ($updateSuccess): ?>
            <div class="message success">Appointment updated successfully.</div>
            <meta http-equiv="refresh" content="3;url=appointment.php?id=<?php echo $appointment['patient_id']; ?>">
        <?php elseif (!empty($errorMessage)): ?>
            <div class="message" style="color: red;"><?php echo $errorMessage; ?></div>
        <?php endif; ?>

        <form method="post" action="edit_appointment.php?id=<?php echo $appointment['appointment_id']; ?>">
            <input type="hidden" name="appointment_id" value="<?php echo $appointment['appointment_id']; ?>">
            <div class="form-group">
                <label for="patient_id">Patient ID:</label>
                <input type="text" id="patient_id" name="patient_id" value="<?php echo $appointment['patient_id']; ?>" class="form-control" disabled>
            </div>
            <div class="form-group">
                <label for="doctor_id">Doctor:</label>
                <select id="doctor_id" name="doctor_id" class="form-control" required>
                    <?php while ($schedule = $doctorSchedules->fetch_assoc()): ?>
                        <option value="<?php echo $schedule['doctor_id']; ?>" 
                            <?php if ($schedule['doctor_id'] == $appointment['doctor_id']) echo 'selected'; ?>>
                            <?php echo $schedule['firstname'] . ' ' . $schedule['lastname'] . ' (' . $schedule['speciality'] . ')'; ?> 
                            - Patients Today: <?php echo $schedule['total_patients']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="appointment_time">Appointment Time:</label>
                <input type="datetime-local" id="appointment_time" name="appointment_time" value="<?php echo date('Y-m-d\TH:i', strtotime($appointment['appointment_time'])); ?>" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Update Appointment</button>
        </form>
    <?php else: ?>
        <div class="message">Appointment not found.</div>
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

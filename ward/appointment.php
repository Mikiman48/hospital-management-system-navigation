<?php
include('../db.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}


$appointments = [];
$user_id = $_SESSION['user_id'];


// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];
if (isset($_GET['id'])) {
    $patient_id = $_GET['id'];

    $sql = "SELECT 
                a.appointment_id,
                a.appointment_time,
                p.firstname as patient_firstname,
                p.lastname as patient_lastname,
                u.firstname as doctor_firstname,
                u.lastname as doctor_lastname,
                a.doctor_id
            FROM appointments a
            JOIN patients p ON a.patient_id = p.patient_id
            JOIN users u ON a.doctor_id = u.user_id
            JOIN roles r ON u.role_id = r.role_id
            WHERE a.patient_id = ? AND r.role_name = 'Doctor'";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $appointments[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>identifier Dashboard</title>
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <style>
        /* Custom styles */
        .btn-group {
            display: flex;
            justify-content: space-between;
            width: 100%;
        }
        .appointment-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .appointment-table th, .appointment-table td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }
        .appointment-table th {
            background: #2c3e50;
            color: #ffffff;
        }
        .appointment-table td {
            background: #ffffff;
            color: #000000;
        }
        .edit-btn, .delete-btn {
            padding: 6px 12px;
            color: #ffffff;
            border: none;
            cursor: pointer;
            border-radius: 3px;
            text-decoration: none;
        }
        .edit-btn { background: #3498db; }
        .delete-btn { background: #e74c3c; }
        .edit-btn:hover { background: #2980b9; }
        .delete-btn:hover { background: #c0392b; }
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
        <h1>Appointment Details</h1>
    </div>

    <div class="table-container">
        <table class="appointment-table">
            <thead>
                <tr>
                    <th>Appointment ID</th>
                    <th>Patient Name</th>
                    <th>Doctor Name</th>
                    <th>Appointment Date</th>
                    <th>Appointment Time</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($appointments)): ?>
                    <?php foreach ($appointments as $appointment): ?>
                        <tr>
                            <td><?php echo $appointment['appointment_id']; ?></td>
                            <td><?php echo $appointment['patient_firstname'] . " " . $appointment['patient_lastname']; ?></td>
                            <td><?php echo $appointment['doctor_firstname'] . " " . $appointment['doctor_lastname']; ?></td>
                            <td><?php echo date('Y-m-d', strtotime($appointment['appointment_time'])); ?></td>
                            <td>
                                <span class="appointment-time" data-time="<?php echo $appointment['appointment_time']; ?>">
                                    <?php echo date('H:i:s', strtotime($appointment['appointment_time'])); ?>
                                </span>
                            </td>
                            <td>
                                <a href="edit_appointment.php?id=<?php echo $appointment['appointment_id']; ?>" class="edit-btn">Edit</a> |
                                <a href="delete_appointment.php?id=<?php echo $appointment['appointment_id']; ?>" class="delete-btn">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6">No appointments found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <!-- Back Button -->
        <a href="javascript:history.back()" class="btn btn-secondary mt-3"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
</div>
<!-- End of main content -->

<!-- footer -->


<?php include '../top_side_footer/footer.php'; ?>
    <script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="../bootstrap/dist/umd/popper.min.js"></script>
    <script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>
<script>
    // Convert appointment times to the user's local time zone
    document.querySelectorAll('.appointment-time').forEach(function(element) {
        let serverTime = element.getAttribute('data-time');
        if (serverTime) {
            // Convert the server time (assumed to be in UTC) to a Date object
            let localDate = new Date(serverTime);
            // Convert the Date object to a local time string
            let localTime = localDate.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            // Update the text content of the element to the local time
            element.textContent = localTime;
        }
    });
</script>

</body>
</html>

<?php
$conn->close();
?>

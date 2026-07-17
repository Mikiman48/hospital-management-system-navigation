<?php
include('../db.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

// Ensure the user is logged in and has the correct role
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header("Location: ../login.php");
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
// SQL query to fetch all unique patients with appointments to the specific doctor and whose bed status is "allocated"
$sql = "
    SELECT 
        p.patient_id, 
        CONCAT(p.firstname, ' ', p.middlename, ' ', p.lastname) AS patientname,
        MIN(a.appointment_time) AS first_appointment_time,
        r.room_number,
        b.bed_number,
        pb.timestamp AS bed_allocation_time
    FROM 
        appointments a
    JOIN 
        patients p ON a.patient_id = p.patient_id
    JOIN 
        patient_beds pb ON pb.patient_id = p.patient_id
    JOIN 
        beds b ON pb.bed_id = b.bed_id
    JOIN 
        rooms r ON pb.room_id = r.room_id
WHERE 
    a.doctor_id = ?
    AND pb.bed_status = 'allocated'

    GROUP BY 
        p.patient_id, p.firstname, p.middlename, p.lastname, r.room_number, b.bed_number, pb.timestamp
    ORDER BY 
        first_appointment_time DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$patients = $stmt->get_result();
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
    <script>
        let autoRefresh = false;
        let refreshInterval;

        function toggleAutoRefresh() {
            autoRefresh = !autoRefresh;
            const button = document.getElementById('refreshButton');
            if (autoRefresh) {
                button.classList.add('active');
                button.innerText = 'Auto Refresh: ON';
                refreshInterval = setInterval(() => {
                    window.location.reload();
                }, 1000);
            } else {
                button.classList.remove('active');
                button.innerText = 'Auto Refresh: OFF';
                clearInterval(refreshInterval);
            }
        }

        window.addEventListener('load', function() {
            const message = document.querySelector('.message');
            if (message) {
                setTimeout(() => {
                    message.style.display = 'none';
                }, 3000);
            }
        });
    </script>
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
    <h1>Doctor's Patients with Allocated Beds</h1>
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
                <th>First Appointment Time</th>
                <th>Room Number</th>
                <th>Bed Number</th>
                <th>Bed Allocation Time</th>
                <th>Deallocate Bed</th>
                <th>Condition</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($patients->num_rows > 0) {
                while($row = $patients->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row['patient_id']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['patientname']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['first_appointment_time']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['room_number'] ?? 'N/A') . "</td>";
                    echo "<td>" . htmlspecialchars($row['bed_number'] ?? 'N/A') . "</td>";
                    echo "<td>" . htmlspecialchars($row['bed_allocation_time'] ?? 'N/A') . "</td>";
                  echo "<td>
        <a href='deallocate_bed.php?patient_id=" . $row['patient_id'] . "&doctor_id=" . urlencode($doctor_id) . "'>
            <button class='btn btn-danger btn-sm'>Leave</button>
        </a>
      </td>";

                    echo "<td>
                            <a href='condition.php?patient_id=" . $row['patient_id'] . "&doctor_id=" . urlencode($doctor_id) ."'>
                                <button class='btn btn-info btn-sm'>Condition</button>
                            </a>
                          </td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='9' class='no-data'>No patients with allocated beds found.</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>
<!-- end of main content -->

<!-- footer -->
<?php include '../top_side_footer/footer.php'; ?>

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

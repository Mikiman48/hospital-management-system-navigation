<?php
include('../db.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}
// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];
// Get current date
$currentDate = date('Y-m-d');

// Determine if "Show All" or "Show Today" is active
$showAll = isset($_GET['showall']) && $_GET['showall'] == 'true';

// Adjust the SQL query based on the "Show All" toggle
if ($showAll) {
    // Query to show all unique patients with the most recent appointment time
    $sql = "
        SELECT patients.*, MAX(appointments.appointment_time) AS appointment_time
        FROM appointments
        JOIN patients ON appointments.patient_id = patients.patient_id
        GROUP BY patients.patient_id
        ORDER BY appointment_time DESC";
} else {
    // Query to show today's unique patients, sorted by appointment time
    $sql = "
        SELECT patients.*, appointments.appointment_time
        FROM appointments
        JOIN patients ON appointments.patient_id = patients.patient_id
        WHERE DATE(appointments.appointment_time) = ?
        ORDER BY appointments.appointment_time ASC";
}

$stmt = $conn->prepare($sql);

if (!$showAll) {
    $stmt->bind_param("s", $currentDate);
}

$stmt->execute();
$result = $stmt->get_result();



?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>identifier</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <style>
        /* Custom styles */
        .table-container {
            margin-top: 20px;
        }
        #showAllBtn {
            margin-bottom: 10px;
        }
        .heade {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        .heade input {
            max-width: 200px;
        }
    </style>
</head>
<body>
<!-- Topbar -->
<?php include 'topbar.php'; ?>

<!-- Sidebar -->
<?php include 'sidebar.php'; ?>

<div id="mainContent" class="main-content">
    <div class="heade">
        <button id="showAllBtn" class="btn btn-secondary"><?= $showAll ? 'Show Today' : 'Show All' ?></button>
        <input type="text" id="search" placeholder="Search patient..." class="form-control">
    </div>

    <div class="table-container">
        <table id="usersTable" class="table table-striped table-hover table-bordered">
            <thead class="thead-dark">
                <tr>
                    <th>Patient ID</th>
                    <th>Appointment Time</th>
                    <th>First Name</th>
                    <th>Middle Name</th>
                    <th>Last Name</th>
                    <th>Phone</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $row['patient_id'] ?></td>
                            <td>
                                <?php if (!empty($row['appointment_time'])): ?>
                                    <span class="appointment-time" data-time="<?= $row['appointment_time'] ?>"></span>
                                <?php else: ?>
                                    Invalid time
                                <?php endif; ?>
                            </td>
                            <td><?= $row['firstname'] ?></td>
                            <td><?= $row['middlename'] ?></td>
                            <td><?= $row['lastname'] ?></td>
                            <td><?= $row['phone'] ?></td>
                            <td>
                                <button class='btn btn-info' onclick='location.href="appointment.php?id=<?= $row['patient_id'] ?>"'>
                                    <i class='fas fa-calendar-check'></i> Appointment
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7">No appointments found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Include Footer -->
<?php include '../top_side_footer/footer.php'; ?>

<script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="../bootstrap/dist/umd/popper.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const showAllBtn = document.getElementById('showAllBtn');
        showAllBtn.addEventListener('click', function() {
            const currentUrl = window.location.href;
            if (currentUrl.includes('showall=true')) {
                window.location.href = currentUrl.replace('showall=true', 'showall=false');
            } else {
                if (currentUrl.includes('showall=false')) {
                    window.location.href = currentUrl.replace('showall=false', 'showall=true');
                } else {
                    window.location.href = currentUrl.includes('?') ? currentUrl + '&showall=true' : currentUrl + '?showall=true';
                }
            }
        });

        // Search functionality
        document.getElementById('search').addEventListener('input', function() {
            const filter = this.value.toUpperCase();
            const rows = document.querySelector("#usersTable tbody").rows;

            for (const row of rows) {
                const cells = row.cells;
                let match = false;
                for (const cell of cells) {
                    if (cell.textContent.toUpperCase().includes(filter)) {
                        match = true;
                        break;
                    }
                }
                row.style.display = match ? "" : "none";
            }
        });

        // Convert appointment time to local time
        document.querySelectorAll('.appointment-time').forEach(function(element) {
            let serverTime = element.getAttribute('data-time');
            if (serverTime) {
                let localTime = new Date(serverTime);
                let localTimeString = localTime.toLocaleDateString() + ' ' + localTime.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                element.textContent = localTimeString;
            } else {
                element.textContent = 'Invalid time';
            }
        });
    });
</script>

</body>
</html>

<?php
$conn->close();
?>

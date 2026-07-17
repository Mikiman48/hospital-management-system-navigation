<?php
include '../db.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

$user = $_SESSION['user_id'];



// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];

// Handle sorting for doctor schedules
$sortColumn = isset($_GET['sort']) ? $_GET['sort'] : 'date';
$sortOrder = isset($_GET['order']) ? $_GET['order'] : 'ASC';

// Fetch current or next future schedule for each doctor
$sql_schedules = "SELECT s.schedule_id, u.user_id as doctor_id, u.firstname, u.lastname, u.department as speciality, 
                 s.date, s.time_from, s.time_to,
                 (SELECT COUNT(*) FROM appointments a WHERE a.doctor_id = u.user_id AND DATE(a.appointment_time) = s.date) as total_patients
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

// Fetch patients
$sql = "SELECT patient_id, registration_date, CONCAT(firstname, ' ', middlename, ' ', lastname) as patientname FROM patients";
$patients = $conn->query($sql);

$message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['assign'])) {
    $patient_id = $_POST['patient_id'];
    $doctor_id = $_POST['doctor_id'];
    $appointment_date = $_POST['appointment_date'];

    // Check if the patient ID is valid
    $check_patient_sql = "SELECT * FROM patients WHERE patient_id = ?";
    $check_patient_stmt = $conn->prepare($check_patient_sql);
    $check_patient_stmt->bind_param("i", $patient_id);
    $check_patient_stmt->execute();
    $patient_result = $check_patient_stmt->get_result();

    if ($patient_result->num_rows == 0) {
        $message = "Invalid patient ID. Please select a valid patient.";
    } else {
        // Check if the patient is already assigned on this date
        $check_sql = "SELECT * FROM appointments WHERE patient_id = ? AND DATE(appointment_time) = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("is", $patient_id, $appointment_date);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $message = "This patient is already assigned to an appointment on this date.";
        } else {// ===== AUTO-ASSIGN TIME BASED ON DOCTOR SCHEDULE =====

// 1. Get doctor's schedule
$schedule_sql = "
    SELECT time_from, time_to
    FROM schedules
    WHERE user_id = ?
    AND date = ?
    LIMIT 1
";
$schedule_stmt = $conn->prepare($schedule_sql);
$schedule_stmt->bind_param("is", $doctor_id, $appointment_date);
$schedule_stmt->execute();
$schedule = $schedule_stmt->get_result()->fetch_assoc();

if (!$schedule) {
    $message = "Doctor is not scheduled on this date.";
    return;
}

// 2. Count existing appointments
$count_sql = "
    SELECT COUNT(*) AS total
    FROM appointments
    WHERE doctor_id = ?
    AND DATE(appointment_time) = ?
";
$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param("is", $doctor_id, $appointment_date);
$count_stmt->execute();
$count = $count_stmt->get_result()->fetch_assoc();

// 3. Calculate appointment time (10 minutes per patient)
$slot_minutes = 10;
$start_time = strtotime($schedule['time_from']);
$appointment_time = date(
    "H:i:s",
    $start_time + ($count['total'] * $slot_minutes * 60)
);

// 4. Prevent exceeding doctor schedule
if ($appointment_time > $schedule['time_to']) {
    $message = "Doctor is fully booked for this schedule.";
    return;
}

// 5. Final datetime
$appointment_datetime = $appointment_date . ' ' . $appointment_time;

            $sql = "INSERT INTO appointments (patient_id, doctor_id, appointment_time) VALUES (?, ?, ?)";

            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("iis", $patient_id, $doctor_id, $appointment_datetime);

                if ($stmt->execute()) {
                    $message = "Patient assigned to doctor successfully.";

                    // Output JavaScript to update the total patients count dynamically
                    echo "<script>
                        document.addEventListener('DOMContentLoaded', function() {
                            let totalPatientsElement = document.getElementById('total-patients-$doctor_id-$appointment_date');
                            if (totalPatientsElement) {
                                totalPatientsElement.textContent = parseInt(totalPatientsElement.textContent) + 1;
                            }
                        });
                    </script>";
                } else {
                    $message = "Error: " . $sql . "<br>" . $conn->error;
                }

                $stmt->close();
            } else {
                $message = "Error preparing statement: " . $conn->error;
            }
        }

        $check_stmt->close();
    }

    $check_patient_stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>identifier Dashboard</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
</head>
<body>

<!-- topbar-->
<?php include 'topbar.php'; ?>
<!-- end of topbar-->

<!-- sidebar-->
<?php include 'sidebar.php'; ?>
<!-- end of sidebar-->

<!-- Main content -->
<div id="mainContent" class="main-content">
    <div id="message" class="alert alert-info"><?= $message ?></div>

    <div class="container-fluid">
        <div class="row">
            <div class="col-md-6">
                <h3>Patients</h3>
                <div class="search-box">
                    <input type="text" id="searchPatients" onkeyup="searchTable('searchPatients', 'patientsTable')" placeholder="Search for patients.." class="form-control">
                </div>
                <table class="table table-striped table-hover table-bordered" id="patientsTable">
                    <thead class="thead-dark">
                        <tr>
                            <th>Patient ID</th>
                            <th>Registration Date</th>
                            <th>Patient Name</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($patients->num_rows > 0) {
                            while($row = $patients->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . $row['patient_id'] . "</td>";
                                echo "<td><span class='registration-time' data-time='" . $row['registration_date'] . "'>" . $row['registration_date'] . "</span></td>";
                                echo "<td>" . $row['patientname'] . "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='3'>No patients available</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <div class="col-md-6">
                <h3>Doctor Schedules</h3>
                <div class="search-box">
                    <input type="text" id="searchSchedules" onkeyup="searchTable('searchSchedules', 'schedulesTable')" placeholder="Search for schedules.." class="form-control">
                </div>
                <table class="table table-striped table-hover table-bordered" id="schedulesTable">
                    <thead class="thead-dark">
                        <tr>
                            <th>Doctor Name</th>
                            <th>Speciality</th>
                            <th><a href="?sort=date&order=<?= ($sortOrder === 'ASC') ? 'DESC' : 'ASC' ?>">Date</a></th>
                            <th>Time From</th>
                            <th>Time To</th>
                            <th>Total Patients</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($doctorSchedules->num_rows > 0) {
                            while($row = $doctorSchedules->fetch_assoc()) {
                                echo "<tr id='row-" . $row['schedule_id'] . "' data-original='";
                                echo htmlspecialchars(json_encode($row));
                                echo "'>";
                                echo "<td>" . $row['firstname'] . " " . $row['lastname'] . "</td>";
                                echo "<td>" . $row['speciality'] . "</td>";
                                echo "<td>" . $row['date'] . "</td>";
                                echo "<td><span class='schedule-time' data-time='" . $row['date'] . "T" . $row['time_from'] . "'>" . $row['time_from'] . "</span></td>";
                                echo "<td><span class='schedule-time' data-time='" . $row['date'] . "T" . $row['time_to'] . "'>" . $row['time_to'] . "</span></td>";
                                echo "<td id='total-patients-" . $row['doctor_id'] . "-" . $row['date'] . "'>" . $row['total_patients'] . "</td>";
                                echo "<td><button class='btn btn-success' onclick=\"assignPatient('" . $row['schedule_id'] . "', '" . $row['doctor_id'] . "', '" . $row['date'] . "', '" . $row['time_from'] . "')\"><i class='fas fa-calendar-plus'></i> Assign</button></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7'>No schedules available</td></tr>";
                        }?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<!-- End of main content -->

<!-- footer-->
<?php include '../top_side_footer/footer.php'; ?>
<!-- end of footer-->

<script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="../bootstrap/dist/umd/popper.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>
<script>
    function searchTable(inputId, tableId) {
        var input, filter, table, tr, td, i, j, txtValue;
        input = document.getElementById(inputId);
        filter = input.value.toUpperCase();
        table = document.getElementById(tableId);
        tr = table.getElementsByTagName("tr");

        for (i = 1; i < tr.length; i++) {
            tr[i].style.display = "none";
            td = tr[i].getElementsByTagName("td");
            for (j = 0; j < td.length; j++) {
                if (td[j]) {
                    txtValue = td[j].textContent || td[j].innerText;
                    if (txtValue.toUpperCase().indexOf(filter) > -1) {
                        tr[i].style.display = "";
                        break;
                    }
                }
            }
        }
    }

    function assignPatient(scheduleId, doctorId, date, timeFrom) {
        const row = document.getElementById('row-' + scheduleId);
        const originalContent = row.dataset.original;
        const data = JSON.parse(originalContent);

        row.innerHTML = `
            <td colspan="7">
                <form class="form-inline" method="post" action="">
    <button type="button" class="close" aria-label="Close"
        onclick="closeForm('${scheduleId}', '${doctorId}', '${data.date}')">
        <span aria-hidden="true">&times;</span>
    </button>

    <input type="hidden" name="doctor_id" value="${doctorId}">

    <label>Patient ID:</label>
    <input type="text" name="patient_id" required class="form-control">

    <label>Appointment Date:</label>
    <input type="date" name="appointment_date" value="${date}" required class="form-control">

    <input type="submit" name="assign" value="Assign" class="btn btn-primary">
</form>
            </td>
        `;
    }

    function closeForm(scheduleId, doctorId, date) {
        const row = document.getElementById('row-' + scheduleId);
        const originalContent = row.dataset.original;
        const data = JSON.parse(originalContent);

        row.innerHTML = `
            <td>${data.firstname} ${data.lastname}</td>
            <td>${data.speciality}</td>
            <td>${data.date}</td>
            <td><span class='schedule-time' data-time='${data.date}T${data.time_from}'>${data.time_from}</span></td>
            <td><span class='schedule-time' data-time='${data.date}T${data.time_to}'>${data.time_to}</span></td>
            <td id='total-patients-${doctorId}-${date}'>${data.total_patients}</td>
            <td><button class='btn btn-success' onclick=\"assignPatient('${scheduleId}', '${doctorId}', '${data.date}', '${data.time_from}')\"><i class='fas fa-calendar-plus'></i> Assign</button></td>`;
    }

    document.querySelectorAll('.schedule-time, .registration-time').forEach(function(element) {
        let serverTime = element.getAttribute('data-time');
        if (serverTime) {
            let localDate = new Date(serverTime);
            let localTime = localDate.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            element.textContent = localTime;
        }
    });

    // Clear the message after 3 seconds
    window.addEventListener('load', function() {
        setTimeout(() => {
            document.getElementById('message').innerText = '';
        }, 3000);
    });
</script>

</body>
</html>

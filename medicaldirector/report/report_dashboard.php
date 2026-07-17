<?php
include '../db.php';
session_start();
$doctor_id = $_SESSION['user_id'];

// Fetch doctor's first name (optional, for display purposes)
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];

// Initialize filters
$reportType = isset($_POST['reportType']) ? $_POST['reportType'] : 'patient';
$dateRange = isset($_POST['dateRange']) ? $_POST['dateRange'] : '';

$dateFilter = $dateRange ? " AND ps.date_prescribed BETWEEN '$dateRange'" : '';

// Query based on selected report type
switch ($reportType) {
    case 'patient':
        $sql = "SELECT * FROM patients WHERE 1 $dateFilter";
        break;
    case 'appointment':
        $sql = "SELECT * FROM appointments WHERE 1 $dateFilter";
        break;
    case 'medical':
        $sql = "SELECT * FROM medical_records WHERE 1 $dateFilter";
        break;
    default:
        $sql = "SELECT * FROM patients WHERE 1";
}

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Generator</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <link rel="stylesheet" href="../hms_css/clock.css">
</head>
<body>

<!-- header -->
<?php include '../top_side_footer/topbar.php'; ?>

<!-- sidebar -->
<?php include 'sidebar.php'; ?>

<!-- main content -->
<div id="mainContent" class="main-content">
    <h3>Report Generator</h3>

    <div class="real-clock">
        <div class="clock-face">
            <div class="hand hour-hand"></div>
            <div class="hand minute-hand"></div>
            <div class="hand second-hand"></div>
        </div>
    </div>
    <div id="timeDisplay" class="time-display"></div>

    <!-- Form for selecting report type and date range -->
    <form id="reportForm" method="POST">
        <div class="form-group">
            <label for="reportType">Report Type:</label>
            <select name="reportType" id="reportType" class="form-control" onchange="this.form.submit()">
                <option value="patient" <?php echo $reportType == 'patient' ? 'selected' : ''; ?>>Patient Report</option>
                <option value="appointment" <?php echo $reportType == 'appointment' ? 'selected' : ''; ?>>Appointment Report</option>
                <option value="medical" <?php echo $reportType == 'medical' ? 'selected' : ''; ?>>Medical Report</option>
            </select>
        </div>
        <div class="form-group">
            <label for="dateRange">Date Range:</label>
            <input type="text" name="dateRange" id="dateRange" class="form-control" placeholder="YYYY-MM-DD to YYYY-MM-DD" value="<?php echo htmlspecialchars($dateRange); ?>">
        </div>
        <button type="submit" class="btn btn-primary mb-3">Generate Report</button>
    </form>

    <?php if ($result === false): ?>
        <div class="alert alert-danger">Error in query: <?php echo $conn->error; ?></div>
    <?php elseif ($result->num_rows > 0): ?>
        <table class="table table-striped table-hover table-bordered">
            <thead class="thead-dark">
                <tr>
                    <?php
                    // Adjust table headers based on report type
                    switch ($reportType) {
                        case 'patient':
                            echo '<th>Patient ID</th><th>First Name</th><th>Last Name</th><th>Date of Birth</th><th>Contact</th>';
                            break;
                        case 'appointment':
                            echo '<th>Appointment ID</th><th>Patient Name</th><th>Doctor Name</th><th>Appointment Date</th><th>Status</th>';
                            break;
                        case 'medical':
                            echo '<th>Record ID</th><th>Patient Name</th><th>Test/Procedure</th><th>Date</th><th>Results</th>';
                            break;
                    }
                    ?>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <?php
                        // Adjust table rows based on report type
                        switch ($reportType) {
                            case 'patient':
                                echo '<td>' . $row['patient_id'] . '</td>';
                                echo '<td>' . $row['firstname'] . '</td>';
                                echo '<td>' . $row['lastname'] . '</td>';
                                echo '<td>' . $row['dob'] . '</td>';
                                echo '<td>' . $row['contact'] . '</td>';
                                break;
                            case 'appointment':
                                echo '<td>' . $row['appointment_id'] . '</td>';
                                echo '<td>' . $row['patient_name'] . '</td>';
                                echo '<td>' . $row['doctor_name'] . '</td>';
                                echo '<td>' . $row['appointment_date'] . '</td>';
                                echo '<td>' . ($row['status'] ? 'Completed' : 'Pending') . '</td>';
                                break;
                            case 'medical':
                                echo '<td>' . $row['record_id'] . '</td>';
                                echo '<td>' . $row['patient_name'] . '</td>';
                                echo '<td>' . $row['test_procedure'] . '</td>';
                                echo '<td>' . $row['date'] . '</td>';
                                echo '<td>' . $row['results'] . '</td>';
                                break;
                        }
                        ?>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-info">No records found for the selected criteria.</div>
    <?php endif; ?>

    <?php $conn->close(); ?>
</div>

<!-- footer -->
<?php include '../top_side_footer/footer.php'; ?>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>

<script>
    document.getElementById('dateRange').addEventListener('change', function() {
        // Validate date range input if needed
    });
</script>

</body>
</html>

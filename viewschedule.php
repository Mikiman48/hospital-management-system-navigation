<?php
include('db.php');
session_start();


if (!isset($_SESSION['user_id'])) {
    // Redirect to login if session is not set
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch the doctor's first name from the users table
$sql = "
    SELECT u.firstname, r.role_name
    FROM users u
    JOIN roles r ON u.role_id = r.role_id
    WHERE u.user_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$user_firstname = $user['firstname'];
$user_role = $user['role_name'];

$stmts = $conn->prepare($sql);
$stmts->bind_param("i", $user_id);
$stmts->execute();
$results = $stmts->get_result();
$doctor = $results->fetch_assoc();
$doctor_firstname = $doctor['firstname'];
// Fetch the user's first name from the users table
$sql = "
    SELECT u.firstname, r.role_name
    FROM users u
    JOIN roles r ON u.role_id = r.role_id
    WHERE u.user_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$user_firstname = $user['firstname'];
$user_role = $user['role_name'];
if ($user_role === 'Nurse') {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied');
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$user_firstname = $user['firstname'];

// Get current date
$currentDate = date('Y-m-d');

// Get the date 7 days from today
$endDate = date('Y-m-d', strtotime('+7 days'));

// Query to fetch the schedule for the logged-in user for the next 7 days
$sql = "
    SELECT schedules.date, schedules.time_from, schedules.time_to
    FROM schedules
    WHERE schedules.user_id = ? AND schedules.date BETWEEN ? AND ?
    ORDER BY schedules.date ASC, schedules.time_from ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iss", $user_id, $currentDate, $endDate);
$stmt->execute();
$result = $stmt->get_result();

// Create an array to store all dates within the 7-day range
$dates = [];
for ($i = 0; $i < 7; $i++) {
    $date = date('Y-m-d', strtotime("+$i days"));
    $dates[$date] = ['scheduled' => false];
}

// Populate the $dates array with actual schedule data
while ($row = $result->fetch_assoc()) {
    $date = $row['date'];
    if (isset($dates[$date])) {
        $dates[$date] = [
            'scheduled' => true,
            'time_from' => date('Y-m-d\TH:i:s', strtotime($row['time_from'])),
            'time_to' => date('Y-m-d\TH:i:s', strtotime($row['time_to']))
        ];
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Schedule</title>
    <link rel="icon" type="image/png" href="images/log.png"/>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="hms_css/sidebar_topbar_footer.css">
    <style>
        /* Custom styles */
        .table-container {
            margin-top: 20px;
        }
        .heade {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
<!-- Topbar -->
<?php include 'topbar.php'; ?>

<!-- Sidebar -->
<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="heade">
        <h3>Schedule for <?= $user_firstname ?> for the Next 7 Days</h3>
    </div>

    <div class="table-container">
        <table class="table table-striped table-hover table-bordered">
            <thead class="thead-dark">
                <tr>
                    <th>Date</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dates as $date => $schedule): ?>
                    <tr>
                        <td><?= date('l, F j, Y', strtotime($date)) ?></td>
                        <?php if ($schedule['scheduled']): ?>
                            <td><span class="time" data-time="<?= $schedule['time_from'] ?>"></span></td>
                            <td><span class="time" data-time="<?= $schedule['time_to'] ?>"></span></td>
                        <?php else: ?>
                            <td colspan="2">Not Scheduled</td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Include Footer -->
<?php include 'top_side_footer/footer.php'; ?>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="hms_js/doctor.js"></script>

<script>
// Function to format time to two digits and in AM/PM format
function formatTime(date) {
    let hours = date.getHours();
    let minutes = date.getMinutes();
    let ampm = hours >= 12 ? 'PM' : 'AM';
    hours = hours % 12;
    hours = hours ? hours : 12; // the hour '0' should be '12'
    minutes = minutes < 10 ? '0' + minutes : minutes;
    let strTime = hours + ':' + minutes + ' ' + ampm;
    return strTime;
}

// Function to convert ISO time to local time and format it
function convertToLocalTime() {
    document.querySelectorAll('.time').forEach(function(element) {
        let isoTime = element.getAttribute('data-time');
        let date = new Date(isoTime);
        element.textContent = formatTime(date);
    });
}

// Run the conversion after the page has loaded
window.onload = convertToLocalTime;
</script>

</body>
</html>

<?php
$conn->close();
?>

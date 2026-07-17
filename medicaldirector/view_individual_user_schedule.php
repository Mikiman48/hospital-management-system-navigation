<!-- b.php -->
<?php
include('../db.php');
session_start();
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

$doctor_id = $_SESSION['user_id'];
$current_date = date('Y-m-d');

// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];
// Fetching data from the database
$role_id = $_GET['role_id'];

$sql = "SELECT users.username, users.firstname, users.user_id, schedules.date, schedules.time_from, schedules.time_to 
        FROM users 
        LEFT JOIN schedules ON users.user_id = schedules.user_id 
        WHERE users.role_id = ?
        ORDER BY users.user_id, schedules.date";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $role_id);
$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Director Dashboard</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <!-- Chart.js -->
    <script src="../hms_js/chart.js"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <style>
        /* Custom CSS for buttons */
        .btn-group {
            display: flex;
            justify-content: space-between;
            width: 100%;
        }
    </style>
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
    <div class="heade">
        <h1>User Schedule</h1>
    </div>
    
    <div class="table-container">
        <table class="table table-striped table-hover table-bordered">
            <thead class="thead-dark">
                <tr>
                    <th>Username</th>
                    <th>Firstname</th>
                    <th>User ID</th>
                    <th>Timing</th>
                    <?php for ($i = 0; $i < 7; $i++): ?>
                        <th><?php echo date('Y-m-d', strtotime("+$i days")); ?></th>
                    <?php endfor; ?>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $last_user_id = null;
            $user_data = [];
            foreach ($users as $user) {
                if ($user['user_id'] != $last_user_id) {
                    if ($last_user_id !== null) {
                        displayUserRow($user_data);
                    }
                    $last_user_id = $user['user_id'];
                    $user_data = [
                        'username' => $user['username'],
                        'firstname' => $user['firstname'],
                        'user_id' => $user['user_id'],
                        'schedules' => array_fill(0, 7, ['time_from' => '', 'time_to' => ''])
                    ];
                }
                for ($i = 0; $i < 7; $i++) {
                    $current_date = date('Y-m-d', strtotime("+$i days"));
                    if ($user['date'] == $current_date) {
                        $user_data['schedules'][$i] = [
                            'time_from' => $user['date'] . 'T' . $user['time_from'],  // Combining date and time
                            'time_to' => $user['date'] . 'T' . $user['time_to']  // Combining date and time
                        ];
                    }
                }
            }
            if ($last_user_id !== null) {
                displayUserRow($user_data);
            }

            function displayUserRow($user_data)
            {
                echo '<tr>';
                echo '<td>' . $user_data['username'] . '</td>';
                echo '<td>' . $user_data['firstname'] . '</td>';
                echo '<td>' . $user_data['user_id'] . '</td>';
                echo '<td>Start Time / End Time</td>';

                foreach ($user_data['schedules'] as $schedule) {
                    echo '<td>';
                    echo '<span class="schedule-time" data-time="' . $schedule['time_from'] . '">' . $schedule['time_from'] . '</span>';
                    echo ' / ';
                    echo '<span class="schedule-time" data-time="' . $schedule['time_to'] . '">' . $schedule['time_to'] . '</span>';
                    echo '</td>';
                }

                echo '<td>';
                echo '<div class="btn-group">';
                echo '<a href="assign_schedule.php?user_id=' . $user_data['user_id'] . '" class="btn btn-sm btn-success" title="Assign Schedule"><i class="fas fa-calendar-plus"></i> Assign</a>';
                echo '<a href="update_schedule.php?user_id=' . $user_data['user_id'] . '" class="btn btn-sm btn-primary" title="Update Schedule"><i class="fas fa-edit"></i> Update</a>';
                echo '<a href="delete_schedule.php?user_id=' . $user_data['user_id'] . '" class="btn btn-sm btn-danger" title="Delete Schedule"><i class="fas fa-trash"></i> Delete</a>';
                echo '</div>';
                echo '</td>';
                echo '</tr>';
            }
            ?>
            </tbody>
        </table>
      <!-- Back Button -->
<a href="javascript:history.back()" class="btn btn-secondary mt-3"><i class="fas fa-arrow-left"></i> Back</a>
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
    // Convert both start and end times to the user's local time zone
    document.querySelectorAll('.schedule-time').forEach(function(element) {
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

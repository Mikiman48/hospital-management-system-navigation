<?php
session_start(); // Start session management

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "finalproject17";
$user_id = isset($_GET['user_id']) ? $_GET['user_id'] : '';

// Create a connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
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
// Fetch user details
$sql = "SELECT username, firstname, role_id FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user_data = $user_result->fetch_assoc();

// Generate dates starting from today
$dates = [];
$today = new DateTime();
for ($i = 0; $i < 7; $i++) {
    $dates[] = $today->format('Y-m-d');
    $today->modify('+1 day');
}

// Handle form submission for updating schedules
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_schedules'])) {
    $conn->begin_transaction();
    try {
        // Clear existing schedules for the user
        $sql = "DELETE FROM schedules WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        // Insert new schedules
        for ($i = 0; $i < 7; $i++) {
            $date = $_POST["date_$i"];
            $time_from = $_POST["time_from_$i"];
            $time_to = $_POST["time_to_$i"];

            // Skip insertion if date or time values are empty
            if (!empty($date) && !empty($time_from) && !empty($time_to)) {
                $sql = "INSERT INTO schedules (user_id, date, time_from, time_to) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("isss", $user_id, $date, $time_from, $time_to);
                $stmt->execute();
            }
        }

        $conn->commit();
        $_SESSION['message'] = "Schedule updated successfully";
        header("Location: view_schedule.php?role_id=" . $_POST['role_id']);
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        echo "Failed to update schedule: " . $e->getMessage();
    }
}

// Handle form submission for deleting a schedule
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_schedule'])) {
    $date_to_delete = $_POST['date_to_delete'];

    $sql = "DELETE FROM schedules WHERE user_id = ? AND date = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $user_id, $date_to_delete);
    $stmt->execute();

    // Redirect back to the previous page
    echo "<script>window.history.back();</script>";
    exit();
}

// Fetch existing schedules
$sql = "SELECT date, time_from, time_to FROM schedules WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$schedules = array_fill(0, 7, ['date' => '', 'time_from' => '', 'time_to' => '']);
while ($row = $result->fetch_assoc()) {
    $current_date = $row['date'];
    $day_index = array_search($current_date, $dates);
    if ($day_index !== false) {
        $schedules[$day_index] = [
            'date' => $row['date'],
            'time_from' => $row['time_from'],
            'time_to' => $row['time_to']
        ];
    }
}

$conn->close();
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
    <div class="heade">
        <h1>Delete Schedule</h1>
    </div>
    
    <div class="table-container">
        <form method="POST" action="">
            <table class="table table-striped table-hover table-bordered">
                <thead class="thead-dark">
                    <tr>
                        <th>Username</th>
                        <th>Firstname</th>
                        <th>Role ID</th>
                        <th>Time</th>
                        <?php foreach ($dates as $i => $date): ?>
                            <th><?php echo htmlspecialchars($date); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td rowspan="3"><?php echo htmlspecialchars($user_data['username']); ?></td>
                        <td rowspan="3"><?php echo htmlspecialchars($user_data['firstname']); ?></td>
                        <td rowspan="3"><?php echo htmlspecialchars($user_data['role_id']); ?></td>
                        <td>Start Time</td>
                        <?php foreach ($dates as $index => $date): ?>
                            <td><input type="time" name="time_from_<?php echo $index; ?>" value="<?php echo htmlspecialchars($schedules[$index]['time_from']); ?>"></td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td>End Time</td>
                        <?php foreach ($dates as $index => $date): ?>
                            <td><input type="time" name="time_to_<?php echo $index; ?>" value="<?php echo htmlspecialchars($schedules[$index]['time_to']); ?>"></td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td>Delete Schedule</td>
                        <?php foreach ($dates as $index => $date): ?>
                            <td>
                                <form method="POST" action="">
                                    <input type="hidden" name="date_to_delete" value="<?php echo htmlspecialchars($date); ?>">
                                    <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>">
                                    <input type="submit" name="delete_schedule" value="Delete">
                                </form>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
            <?php foreach ($dates as $index => $date): ?>
                <input type="hidden" name="date_<?php echo $index; ?>" value="<?php echo htmlspecialchars($date); ?>">
            <?php endforeach; ?>
            <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>">
            
        </form>
        <!-- Back Button -->
        <a href="javascript:history.back()" class="btn btn-secondary mt-3"><i class="fas fa-arrow-up"></i>update delete</a>
    </div>
</div>
<!-- End of Main Content -->

<!-- Footer -->
<?php include '../top_side_footer/footer.php'; ?>
<!-- End of Footer -->

<script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="../bootstrap/dist/umd/popper.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>
<script>
    // JavaScript to handle back button functionality if needed
</script>
</body>
</html>

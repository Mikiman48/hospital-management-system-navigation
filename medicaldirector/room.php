<?php
include('../db.php');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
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

if ($doctor) {
    $doctor_firstname = $doctor['firstname'];
} else {
    $doctor_firstname = "No name found";
}
// Initialize messages
$message = '';
$message_type = ''; // 'success' or 'error'






// Handle form submissions for adding, updating, deleting rooms and beds
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_room'])) {
        $room_number = $_POST['room_number'];

        // Validate room number
        if (!is_numeric($room_number) || $room_number <= 0) {
            $message = "Error: Room number must be an integer greater than zero.";
            $message_type = 'error';
        } else {
            $stmt = $conn->prepare("SELECT * FROM rooms WHERE room_number = ?");
            $stmt->bind_param("s", $room_number);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $message = "Error: Room number already exists";
                $message_type = 'error';
            } else {
                $status = 'Available';
                $stmt = $conn->prepare("INSERT INTO rooms (room_number, status) VALUES (?, ?)");
                $stmt->bind_param("ss", $room_number, $status);

                if ($stmt->execute()) {
                    $message = "New room added successfully";
                    $message_type = 'success';
                } else {
                    $message = "Error: " . $stmt->error;
                    $message_type = 'error';
                }
                $stmt->close();
            }
        }
    }

    if (isset($_POST['add_bed'])) {
        $room_id = $_POST['room_id'];
        $bed_number = $_POST['bed_number'];

        // Validate bed number
        if (!is_numeric($bed_number) || $bed_number <= 0) {
            $message = "Error: Bed number must be an integer greater than zero.";
            $message_type = 'error';
        } else if (!is_numeric($room_id) || $room_id <= 0) {
            $message = "Error: Invalid room selection.";
            $message_type = 'error';
        } else {
            $stmt = $conn->prepare("SELECT * FROM beds WHERE room_id = ? AND bed_number = ?");
            $stmt->bind_param("is", $room_id, $bed_number);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $message = "Error: Bed number already assigned in this room";
                $message_type = 'error';
            } else {
                $status = 'Available';
                $stmt = $conn->prepare("INSERT INTO beds (room_id, bed_number, status) VALUES (?, ?, ?)");
                $stmt->bind_param("iss", $room_id, $bed_number, $status);

                if ($stmt->execute()) {
                    $message = "New bed added successfully";
                    $message_type = 'success';
                } else {
                    $message = "Error: " . $stmt->error;
                    $message_type = 'error';
                }
                $stmt->close();
            }
        }
    }

    if (isset($_POST['edit_bed'])) {
        $bed_id = $_POST['bed_id'];
        $status = $_POST['status'];

        $stmt = $conn->prepare("UPDATE beds SET status = ? WHERE bed_id = ?");
        $stmt->bind_param("si", $status, $bed_id);

        if ($stmt->execute()) {
            $message = "Bed updated successfully";
            $message_type = 'success';
        } else {
            $message = "Error: " . $stmt->error;
            $message_type = 'error';
        }
        $stmt->close();
    }

    if (isset($_POST['delete_bed'])) {
        $bed_id = $_POST['bed_id'];

        $stmt = $conn->prepare("DELETE FROM beds WHERE bed_id = ?");
        $stmt->bind_param("i", $bed_id);

        if ($stmt->execute()) {
            $message = "Bed deleted successfully";
            $message_type = 'success';
        } else {
            $message = "Error: " . $stmt->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
}

// Pagination and filtering logic
$total_records_query = "SELECT COUNT(*) FROM beds";
$result = $conn->query($total_records_query);
$total_records = $result->fetch_array()[0];

// Pagination settings
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;  // Default 10 rows per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;
$total_pages = ceil($total_records / $limit);

// Fetch limited records for the current page
$query = "SELECT r.room_number, b.bed_number, b.status, b.bed_id 
          FROM rooms r 
          JOIN beds b ON r.room_id = b.room_id 
          LIMIT $limit OFFSET $offset";
$rooms_beds_result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DTCSHMS</title>
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <!-- Chart.js -->
    <script src="../hms_js/chart.js"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <style>
        .message {
            margin: 10px 0;
            padding: 10px;
            border-radius: 5px;
            opacity: 1;
            transition: opacity 0.5s ease-out;
        }
        .alert {
            padding: 0.75rem 1.25rem;
            margin-bottom: 1rem;
            border: 1px solid transparent;
            border-radius: 0.25rem;
        }
    </style>
</head>
<body>

<!-- Topbar -->
<?php include 'topbar.php'; ?>
<!-- Sidebar -->
<?php include 'sidebar.php'; ?>

<!-- Main Content -->
<div id="mainContent" class="main-content">
    <div class="header">
        <h1>Room Management</h1>
    </div>

    <!-- Display messages -->
    <?php if ($message): ?>
        <div class="message alert <?php echo ($message_type == 'success') ? 'alert-success' : 'alert-danger'; ?>" id="message">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- Add Room Form -->
    <h3>Add Room</h3>
    <form name="addRoomForm" method="POST" action="">
        Room Number: <input type="text" name="room_number" class="form-control" required>
        <input type="submit" name="add_room" value="Add Room" class="btn btn-primary">
    </form>

    <!-- Add Bed Form -->
    <h3>Add Bed to Room</h3>
    <form name="addBedForm" method="POST" action="">
        Select Room:
        <select name="room_id" class="form-control" required>
            <?php
            include('../db.php'); 
            $rooms_result = $conn->query("SELECT * FROM rooms");
            while ($row = $rooms_result->fetch_assoc()) { ?>
                <option value="<?php echo $row['room_id']; ?>"><?php echo $row['room_number']; ?></option>
            <?php } ?>
        </select>
        Bed Number: <input type="text" name="bed_number" class="form-control" required>
        <input type="submit" name="add_bed" value="Add Bed" class="btn btn-primary">
    </form>

    <!-- Manage Rooms and Beds Table -->
    <h3>Manage Rooms and Beds</h3>

    <!-- Pagination Limit Dropdown -->
    <form method="GET" action="">
        <label for="limit">Records per page:</label>
        <select name="limit" id="limit" onchange="this.form.submit()">
            <option value="5" <?php if ($limit == 5) echo 'selected'; ?>>5</option>
            <option value="10" <?php if ($limit == 10) echo 'selected'; ?>>10</option>
            <option value="25" <?php if ($limit == 25) echo 'selected'; ?>>25</option>
            <option value="50" <?php if ($limit == 50) echo 'selected'; ?>>50</option>
            <option value="100" <?php if ($limit == 100) echo 'selected'; ?>>100</option>
        </select>
    </form>

    <div class="table-responsive">
        <table class="table table-sm table-bordered">
            <thead>
                <tr>
                    <th>Room Number</th>
                    <th>Bed Number</th>
                    <th>Availability</th>
                    <th>Update</th>
                    <th>Delete</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $rooms_beds_result->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo $row['room_number']; ?></td>
                        <td><?php echo $row['bed_number']; ?></td>
                        <td><?php echo $row['status']; ?></td>
                        <td>
                            <form method="POST" action="" style="display:inline-block;">
                                <input type="hidden" name="bed_id" value="<?php echo $row['bed_id']; ?>">
                                Status: 
                                <select name="status" class="form-control form-control-sm">
                                    <option value="Available" <?php if ($row['status'] == 'Available') echo 'selected'; ?>>Available</option>
                                    <option value="Occupied" <?php if ($row['status'] == 'Occupied') echo 'selected'; ?>>Occupied</option>
                                </select>
                                <input type="submit" name="edit_bed" value="Update" class="btn btn-warning btn-sm">
                            </form>
                        </td>
                        <td>
                            <form method="POST" action="" style="display:inline-block;">
                                <input type="hidden" name="bed_id" value="<?php echo $row['bed_id']; ?>">
                                <input type="submit" name="delete_bed" value="Delete" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this bed?');">
                            </form>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination Links -->
    <nav>
        <ul class="pagination">
            <!-- Previous Button -->
            <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&limit=<?php echo $limit; ?>">Previous</a>
                </li>
            <?php endif; ?>

            <!-- Page Numbers -->
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php if ($i == $page) echo 'active'; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>&limit=<?php echo $limit; ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
            <?php endfor; ?>

            <!-- Next Button -->
            <?php if ($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&limit=<?php echo $limit; ?>">Next</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>

</div>
<!-- End of Main Content -->

<!-- Footer -->
 <?php include ('../top_side_footer/footer.php'); ?>
<!-- End of Footer -->

<!-- Bootstrap JS -->
 <script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="../bootstrap/dist/umd/popper.min.js"></script>
    <script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="../hms_js/doctor.js"></script>

<!-- Custom JS -->
<script>
    // Hide message after 3 seconds
    document.addEventListener("DOMContentLoaded", function() {
        setTimeout(function() {
            var messageDiv = document.getElementById('message');
            if (messageDiv) {
                messageDiv.style.opacity = '0';
                setTimeout(function() {
                    messageDiv.style.display = 'none';
                }, 500); // Wait for the fade-out transition
            }
        }, 3000);
    });
</script>
</body>
</html>

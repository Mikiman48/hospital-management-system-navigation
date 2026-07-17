



<?php
include('../db.php');
session_start();
// Ensure that the session is started and user_id is set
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
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">

    <style>
        

        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-size: 16px;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .table-container {
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th, td {
            padding: 10px;
            text-align: center;
            border: 1px solid #ddd;
        }

        th {
            background-color: #f8f9fa;
            color: #333;
        }

        .alert {
            margin-top: 20px;
        }
    </style>
</head>
<body>

<!-- header -->
<?php include 'topbar.php'; ?>

<!-- sidebar -->
<?php include 'sidebar.php'; ?>

<!-- main content -->
<div id="mainContent" class="main-content">
    <h3>User Schedule</h3>

    <!-- Display success message if set -->
    <?php if (isset($_SESSION['message'])): ?>
        <div id="successMessage" class="message success">
            <?php 
                echo $_SESSION['message']; 
                unset($_SESSION['message']);
            ?>
        </div>
    <?php endif; ?>

    <!-- PHP code to fetch and display data -->
    <?php
    include('../db.php');
    $sql = "SELECT role_id, role_name FROM roles WHERE role_name IN ('Doctor','Receptionist', 'Pharmacist', 'Lab Technician', 'Accountant','identifier')";
    $result = $conn->query($sql);

    if ($result->num_rows > 0): ?>
        <div class="table-container">
            <table class="table table-striped table-hover table-bordered">
                <thead class="thead-dark">
                    <tr>
                        <th>User</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row["role_name"]; ?></td>
                            <td><a href="view_individual_user_schedule.php?role_id=<?php echo $row["role_id"]; ?>" class="btn btn-info">View Schedule</a></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info">No roles found.</div>
    <?php endif; ?>

    <?php $conn->close(); ?>
</div>

<!-- footer -->
<?php include '../top_side_footer/footer.php'; ?>

<script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="../bootstrap/dist/umd/popper.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Hide success message after 3 seconds
    const successMessage = document.getElementById('successMessage');
    if (successMessage) {
        setTimeout(() => {
            successMessage.style.display = 'none';
        }, 3000);
    }
});
</script>

</body>
</html>

<?php
include('db.php');
session_start(); // Start the session if not already started
// Ensure that the session is started and user_id is set
if (!isset($_SESSION['user_id'])) {
    die("User is not logged in");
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


if (isset($_GET['id'])) {
    $patient_id = intval($_GET['id']); // Ensure the ID is an integer to prevent SQL injection

    // Database connection
    $conn = new mysqli('localhost', 'root', '', 'finalproject17');
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Fetch patient details with role name
    $sql = "
        SELECT u.*, r.role_name AS role_name 
        FROM users u 
        LEFT JOIN roles r ON u.role_id = r.role_id 
        WHERE u.user_id = ?
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $patient = $result->fetch_assoc();
    } else {
        $patient = null;
        $message = "No users found";
    }

    $conn->close();
} else {
    $patient = null;
    $message = "Invalid user ID";
}







?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="icon" type="image/png" href="images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    
	 <link rel="stylesheet" href="Font-Awesome-5.15.4/css/all.min.css">
  <link rel="stylesheet" href="hms_css/sidebar_topbar_footer.css">
    <style>
        /* Smart Card Styling */
        .patient-card {
            display: flex;
            align-items: center;
            flex-direction: column;
            background: white;
            color: #2c3e50;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
            max-width: 500px;
            margin: 20px auto;
        }

        .patient-photo {
            width: 120px;
            height: 160px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
            margin-bottom: 20px;
            object-fit: cover; /* Ensure the image fits well */
        }

        .patient-details {
            text-align: center;
            width: 100%; /* Make the table fit the card width */
        }

        .patient-details h2 {
            margin: 10px 0;
            font-size: 24px;
            color: #007bff;
        }

        .patient-details table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .patient-details th, .patient-details td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .patient-details th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #007bff;
        }

        .patient-details td {
            background-color: #fff;
            color: #495057;
        }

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
    </style>
</head>
<body>

    <!-- Top Bar -->
    <?php include 'topbar.php'; ?>

    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div id="mainContent" class="main-content">
        <div class="container-fluid">
            <div class="heade">
                <h2>Patient Details</h2>
            </div>

            <?php if (isset($message)): ?>
                <div id="successMessage" class="message success">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <div class="patient-card">
                <?php if (isset($patient)): ?>
                    <div>
                        <?php 
                        $profile_image_path = "uploads/" . htmlspecialchars($patient['profile_image']);
                        if (!empty($patient['profile_image']) && file_exists($profile_image_path)): ?>
                            <img src="<?php echo $profile_image_path; ?>" class="patient-photo">
                        <?php else: ?>
                            <div class="patient-photo" style="display: flex; align-items: center; justify-content: center; background: #f4f4f4; color: #999;">No Photo</div>
                        <?php endif; ?>
                    </div>
                    <div class="patient-details">
                        <h2><?php echo htmlspecialchars($patient['firstname']) . ' ' . htmlspecialchars($patient['lastname']); ?></h2>
                        <table>
                            <tr>
                                <th>User ID</th>
                                <td><?php echo htmlspecialchars($patient['user_id']); ?></td>
                            </tr>
                            <tr>
                                <th>Gender</th>
                                <td><?php echo htmlspecialchars($patient['gender']); ?></td>
                            </tr>
                            <tr>
                                <th>Username</th>
                                <td><?php echo htmlspecialchars($patient['username']); ?></td>
                            </tr>
                            <tr>
                                <th>First Name</th>
                                <td><?php echo htmlspecialchars($patient['firstname']); ?></td>
                            </tr>
							<tr>
                                <th>Middle Name</th>
                                <td><?php echo htmlspecialchars($patient['middlename']); ?></td>
                            </tr>
                            <tr>
                                <th>Last Name</th>
                                <td><?php echo htmlspecialchars($patient['lastname']); ?></td>
                            </tr>
							<tr>
                                <th>Email;</th>
                                <td><?php echo htmlspecialchars($patient['email']); ?></td>
                            </tr>
							<tr>
                                <th>Age</th>
                                <td><?php echo htmlspecialchars($patient['age']); ?></td>
                            </tr>
                            <tr>
                                <th>Phone</th>
                                <td><?php echo htmlspecialchars($patient['phone']); ?></td>
                            </tr>
							<tr>
                                <th>Specialization</th>
                                <td><?php echo htmlspecialchars($patient['department']); ?></td>
                            </tr>
                            <tr>
                                <th>Role</th>
                                <td><?php echo htmlspecialchars($patient['role_name']); ?></td>
                            </tr>
                            <tr>
                                <th>Salary</th>
                                <td><?php echo htmlspecialchars($patient['salary']); ?></td>
                            </tr>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No patient found or invalid patient ID.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'top_side_footer/footer.php'; ?>

    <!-- Bootstrap JS, jQuery -->
     <script src="bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="bootstrap/dist/umd/popper.min.js"></script>
    <script src="bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="hms_js/doctor.js"></script>


    <!-- Custom JS if any -->
</body>
</html>
7
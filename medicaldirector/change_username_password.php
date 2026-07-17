<?php
session_start();
include('../db.php'); // Ensure this file contains your database connection

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['message'] = "You need to be logged in to change your username or password.";
    header("Location: login.php");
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

$user_id = $_SESSION['user_id'];

// Fetch the current username and password hash from the database
$sql = "SELECT username, password FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $user = $result->fetch_assoc();
    $current_username = substr($user['username'], 2); // Remove "U." prefix for display
    $current_password_hash = $user['password'];
} else {
    $_SESSION['message'] = "User not found.";
    header("Location: director_dashboard.php");
    exit();
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_username = $_POST['username'];
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Prepare the SQL for updating, and bind parameters dynamically
    $updates = [];
    $params = [];
    $types = "";

    // Validate and prepare the new username if provided
    if (!empty($new_username)) {
        if (strlen($new_username) <= 2) {
            $_SESSION['message'] = "Username must be longer than two characters.";
            header("Location: change_username_password.php");
            exit();
        }
        $full_username = "U." . $new_username;
        $updates[] = "username = ?";
        $params[] = $full_username;
        $types .= "s";
    }

    // Validate and prepare the new password if provided
    if (!empty($new_password)) {
        // Check if the current password matches
        if (md5($current_password) !== $current_password_hash) {
            $_SESSION['message'] = "Current password is incorrect.";
            header("Location: change_username_password.php");
            exit();
        }

        // Validate the new password and confirmation
        if (strlen($new_password) < 4 || !ctype_upper($new_password[0])) {
            $_SESSION['message'] = "Password must be at least 4 characters long and start with a capital letter.";
            header("Location: change_username_password.php");
            exit();
        }

        if ($new_password !== $confirm_password) {
            $_SESSION['message'] = "New passwords do not match.";
            header("Location: change_username_password.php");
            exit();
        }

        // Hash the new password
        $hashed_password = md5($new_password);
        $updates[] = "password = ?";
        $params[] = $hashed_password;
        $types .= "s";
    }

    // If there are fields to update, execute the update query
    if (count($updates) > 0) {
        $params[] = $user_id;
        $types .= "i";

        $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            $_SESSION['message'] = "Username and/or password updated successfully.";
            header("Location: director_dashboard.php");
            exit();
        } else {
            $_SESSION['message'] = "Error updating username or password: " . $conn->error;
            header("Location: change_username_password.php");
            exit();
        }
    } else {
        $_SESSION['message'] = "No changes were made.";
        header("Location: change_username_password.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>medical Director  Dashboard</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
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
    <div class="header">
        <h1>Change Username and Password</h1>
    </div>

    <div class="container mt-5">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-info" id="successMessage">
                <?php 
                    echo $_SESSION['message']; 
                    unset($_SESSION['message']);
                ?>
            </div>
        <?php endif; ?>

        <form method="post" action="change_username_password.php">
            <div class="form-group">
                <label for="username">New Username : </label>
                <input type="text" id="username" name="username" class="form-control" value="<?php echo htmlspecialchars($current_username); ?>">
                <small class="form-text text-muted">Username must be longer than two characters and will be prefixed with 'U.'</small>
            </div>
            <div class="form-group">
                <label for="current_password">Current Password:</label>
                <input type="password" id="current_password" name="current_password" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="new_password">New Password:</label>
                <input type="password" id="new_password" name="new_password" class="form-control">
                <small class="form-text text-muted">Password must be at least 4 characters long and start with a capital letter.</small>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm New Password:</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary">Update</button>
            <a href="director_dashboard.php" class="btn btn-secondary">Cancel</a>
        </form>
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

<?php
$conn->close();
?>

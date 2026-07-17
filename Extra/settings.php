<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database connection
include '../db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch current user details
$sql = "SELECT username, password FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);

if ($stmt->execute()) {
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $current_username = $user['username'];
        $stored_password = $user['password']; // This is your plain text password
    } else {
        $_SESSION['message'] = 'User not found.';
        header("Location: settings.php");
        exit;
    }
} else {
    $_SESSION['message'] = 'Error fetching user details.';
    header("Location: settings.php");
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_username = $_POST['username'] ?? null;
    $current_password = $_POST['current_password'] ?? null;
    $new_password = $_POST['new_password'] ?? null;
    $confirm_password = $_POST['confirm_password'] ?? null;

    // Validate input
    if (!$new_username || !$current_password || ($new_password && !$confirm_password)) {
        $_SESSION['message'] = 'All fields are required.';
        header("Location: settings.php");
        exit;
    }

    if ($new_password !== $confirm_password) {
        $_SESSION['message'] = 'Passwords do not match.';
        header("Location: settings.php");
        exit;
    }

    // Verify current password (Plain Text Comparison)
    if ($current_password !== $stored_password) {
        $_SESSION['message'] = 'Current password is incorrect.';
        header("Location: settings.php");
        exit;
    }

    // Update username and/or password
    $conn->begin_transaction();

    try {
        if ($new_password) {
            $stmt = $conn->prepare("UPDATE users SET username = ?, password = ? WHERE user_id = ?");
            $stmt->bind_param("ssi", $new_username, $new_password, $user_id); // Saving new password as plain text
        } else {
            $stmt = $conn->prepare("UPDATE users SET username = ? WHERE user_id = ?");
            $stmt->bind_param("si", $new_username, $user_id);
        }

        if ($stmt->execute()) {
            $_SESSION['message'] = 'Settings updated successfully.';
        } else {
            throw new Exception('Failed to update settings: ' . $stmt->error);
        }

        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['message'] = $e->getMessage();
    }

    $stmt->close();
    $conn->close();

    header("Location: settings.php");
    exit;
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Settings - UoG HMS</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <style>
        .container {
            margin-top: 20px;
            max-width: 600px;
        }
        .settings-form {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
        }
        .form-group {
            margin-bottom: 15px;
            position: relative;
        }
        .btn-primary {
            width: 100%;
        }
        .message {
            margin-top: 20px;
        }
        .form-control {
            padding-right: 40px; /* Space for the eye icon */
        }
        .toggle-password {
            position: absolute;
            top: 50%;
            right: 10px;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 18px;
            color: #007bff;
        }
    </style>
</head>
<body>

<!-- topbar -->
<?php include '../top_side_footer/topbar.php'; ?>

<!-- sidebar -->
<?php include 'sidebar.php'; ?>

<!-- Main Content Area -->
<div id="mainContent" class="main-content">
    <div class="container">
        <h3 class="text-center">User Settings</h3>

        <!-- Session Messages -->
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-info message">
                <?php
                echo $_SESSION['message'];
                unset($_SESSION['message']);
                ?>
            </div>
        <?php endif; ?>

        <!-- Settings Form -->
        <form method="POST" action="settings.php" class="settings-form">
            <div class="form-group">
                <label for="username">New Username</label>
                <input type="text" id="username" name="username" class="form-control" value="<?= htmlspecialchars($current_username) ?>" required>
            </div>
            <div class="form-group">
                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password" class="form-control" required>
                <span class="toggle-password" onclick="togglePasswordVisibility('current_password')">
                   
                </span>
            </div>
            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" class="form-control">
                <span class="toggle-password" onclick="togglePasswordVisibility('new_password')">
                    <i class="fas fa-eye"></i>
                </span>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control">
                <span class="toggle-password" onclick="togglePasswordVisibility('confirm_password')">
                    <i class="fas fa-eye"></i>
                </span>
            </div>
            <button type="submit" class="btn btn-primary">Update Settings</button>
        </form>
    </div>
</div>

<!-- JavaScript -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/js/all.min.js"></script>
<script src="../hms_js/doctor.js"></script>
<script>
    function togglePasswordVisibility(id) {
        const input = document.getElementById(id);
        const icon = input.nextElementSibling.querySelector('i');
        if (input.type === "password") {
            input.type = "text";
            icon.classList.remove("fa-eye");
            icon.classList.add("fa-eye-slash");
        } else {
            input.type = "password";
            icon.classList.remove("fa-eye-slash");
            icon.classList.add("fa-eye");
        }
    }
</script>
</body>
</html>

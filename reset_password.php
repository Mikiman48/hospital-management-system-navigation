<?php
// PHP code to handle password reset
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['i']) && isset($_GET['h'])) {
    $user_id = $_GET['i'];
    $reset_hash = $_GET['h'];

    // Connect to the database
    $conn = new mysqli('localhost', 'root', '', 'finalproject17');

    // Check if the reset request exists and hasn't expired (24 hours)
    $stmt = $conn->prepare("SELECT * FROM password_reset WHERE user_id = ? AND reset_hash = ?");
    $stmt->bind_param("is", $user_id, $reset_hash);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $reset_data = $result->fetch_assoc();
        $reset_time = $reset_data['reset_time'];

        // Check if the reset link has expired (24-hour expiration)
        $expiration_time = strtotime($reset_time) + (24 * 60 * 60); // 24 hours in seconds
        if (time() > $expiration_time) {
            $error = "This reset link has expired. Please request a new one.";
        }
    } else {
        $error = "Invalid password reset request.";
    }
} elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['user_id']) && isset($_POST['password']) && isset($_POST['confirm_password']) && isset($_POST['reset_hash'])) {
    $user_id = $_POST['user_id'];
    $new_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $reset_hash = $_POST['reset_hash'];

    // Check if the new password and confirm password match
    if ($new_password !== $confirm_password) {
        $error = "Passwords do not match. Please try again.";
    } else {
        // Hash the new password (use password_hash for better security)
        $hashed_password = md5($new_password);

        // Connect to the database
        $conn = new mysqli('localhost', 'root', '', 'finalproject17');

        // Check if the reset request is valid
        $stmt = $conn->prepare("SELECT * FROM password_reset WHERE user_id = ? AND reset_hash = ?");
        $stmt->bind_param("is", $user_id, $reset_hash);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Update the password in the users table
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $stmt->bind_param("si", $hashed_password, $user_id);
            
            if ($stmt->execute()) {
                // Delete the reset request
                $conn->query("DELETE FROM password_reset WHERE user_id = $user_id");
                $success = "Password has been successfully reset!";
            } else {
                $error = "Error resetting password.";
            }
        } else {
            $error = "Invalid password reset request.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="images/loggo.png"/>
    <title>Password Reset </title>
    <link rel="icon" type="image/png" href="images/log.png"/>
   <link rel="stylesheet" href="Font-Awesome-5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        /* Navbar styling (consistent with a.php) */
        .navbar {
            background: linear-gradient(90deg, #1c1c1c, #333);
            padding: 15px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            font-size: 1.8rem;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            color: #fff;
            text-transform: uppercase;
        }

        .navbar-brand img {
            width: 45px;
            margin-right: 12px;
        }

        .navbar-nav {
            display: flex;
            align-items: center;
            list-style-type: none;
            margin: 0;
            padding: 0;
        }

        .navbar-nav .nav-item {
            margin-left: 20px;
        }

        .navbar-nav .nav-link {
            color: #f8f9fa;
            font-size: 1.05rem;
            font-family: 'Poppins', sans-serif;
            font-weight: 400;
            padding: 8px 18px;
            text-decoration: none;
            transition: color 0.3s ease, background-color 0.3s ease, transform 0.3s;
        }

        .navbar-nav .nav-link:hover {
            color: #ffcc00;
            background-color: rgba(255, 255, 255, 0.08);
            border-radius: 5px;
            transform: scale(1.05);
            text-shadow: 0px 0px 8px rgba(255, 204, 0, 0.7);
        }

        /* Reset form styling */
        .login-container {
            max-width: 450px;
            margin: 150px auto;
            padding: 40px;
            background: linear-gradient(145deg, #1E3C72, #2A5298, #0D9276, #40A2E3);
            color: #FAA300;
            border-radius: 15px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15), 0 10px 20px rgba(255, 255, 255, 0.1);
            text-align: center;
            position: relative;
            transform-style: preserve-3d;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .login-container:hover {
            transform: rotateY(4deg) rotateX(-4deg);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.2), 0 20px 30px rgba(255, 255, 255, 0.1);
        }

        .login-container h2 {
            font-size: 2rem;
            margin-bottom: 20px;
        }

        .login-container input[type="password"] {
            width: 100%;
            padding: 15px;
            margin: 10px 0;
            border: 1px solid teal;
            border-radius: 8px;
            font-size: 1.1rem;
            transition: box-shadow 0.4s ease;
            color: #F72798;
        }

        .login-container input:focus {
            box-shadow: 0 0 10px rgba(0, 123, 0, 0.5);
            border: 1px solid #007bff;
        }

        .login-container button {
            padding: 12px;
            background-position: center;
            color: white;
            border: none;
            border-radius: 8px;
            background-color: #211C6A;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .login-container button:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }

        .error, .success {
            margin-top: 15px;
            font-size: 14px;
        }

        .error {
            color: red;
        }

        .success {
            color: yellow;
        }

        /* Footer styling (consistent with a.php) */
        footer {
            background-color: #1c1c1c;
            color: #f8f9fa;
            padding: 30px 20px;
            text-align: center;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
        }

        footer a {
            color: #ffcc00;
            margin: 0 10px;
            font-weight: 500;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        footer a:hover {
            color: #fff;
        }
    </style>
</head>
<body>
<!-- Top Bar (Navbar) -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="navbar-brand">
        <img src="images/uog5.jfif" alt="Hospital Logo"> UoG HMS
    </div>
    <div class="navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ml-auto">
            <li class="nav-item">
                <a class="nav-link" href="index.php"><i class="fas fa-home"></i> Home</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="about.php"><i class="fas fa-info-circle"></i> About</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="contact.php"><i class="fas fa-envelope"></i> Contact Us</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="news.php"><i class="fas fa-newspaper"></i> News</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="developer.php"><i class="fas fa-code"></i> Developer</a>
            </li>
        </ul>
    </div>
</nav>

<!-- Main Content with Reset Form -->
<div class="login-container">
    <h2>Reset Your Password</h2>
    <form method="POST" action="reset_password.php">
        <!-- Display error or success messages -->
        <?php if (isset($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php elseif (isset($success)): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <!-- Form fields -->
        <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>">
        <input type="hidden" name="reset_hash" value="<?php echo htmlspecialchars($reset_hash); ?>">

        <input type="password" name="password" placeholder="Enter your new password" required>
        <input type="password" name="confirm_password" placeholder="Confirm your new password" required>

        <button type="submit">Reset Password</button>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Clear error or success message after 4 seconds
        var errorElement = document.querySelector('.error');
        var successElement = document.querySelector('.success');
        if (errorElement || successElement) {
            setTimeout(function() {
                if (errorElement) errorElement.textContent = '';
                if (successElement) successElement.textContent = '';
            }, 4000);
        }
    });
</script>

<!-- Footer -->
<footer>
    <p>&copy; <?php echo date("Y"); ?> DTCSHMS. Built by a talented team of developers. <a href="contact.php">Contact Us</a></p>
</footer>

</body>
</html>

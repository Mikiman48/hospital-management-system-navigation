<?php
session_start();
include('db.php'); // Database connection

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST["username"];
    $password = $_POST["password"];
    $hashed_password = md5($password);

    // Users query
    $stmt = $conn->prepare("SELECT user_id, role_id FROM users WHERE username = ? AND password = ?");
    $stmt->bind_param("ss", $username, $hashed_password);
    $stmt->execute();
    $result = $stmt->get_result();

    // Patients query
    $stmt_patient = $conn->prepare("SELECT patient_id FROM patients WHERE username = ? AND password = ?");
    $stmt_patient->bind_param("ss", $username, $hashed_password);
    $stmt_patient->execute();
    $result_patient = $stmt_patient->get_result();

    // Check if user exists in either table
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $_SESSION["user_id"] = $row["user_id"];
        $_SESSION["role_id"] = $row["role_id"];
        
        // Redirect based on user role
        switch ($row["role_id"]) {
            case 1: header("Location: admin_dashboard.php"); break;
            case 2: header("Location: receptionist/receptionist_dashboard.php"); break;
            case 3: header("Location: doctor/doctor_dashboard.php"); break;
            case 4: header("Location: pharmacist/pharmacist_dashboard.php"); break;
            case 5: header("Location: labtechnician/lab_technician.php"); break;
            case 6: header("Location: nurse/nurse_page.php"); break;
            case 7: header("Location: accountant/accountant_dashboard.php"); break;
            case 8: header("Location: medicaldirector/director_dashboard.php"); break;
            case 9: header("Location: ward/ward_dashboard.php"); break;
            default: $error = "Invalid role."; break;
        }
        exit();
    } elseif ($result_patient->num_rows > 0) {
        $row = $result_patient->fetch_assoc();
        $_SESSION["user_id"] = $row["patient_id"];
        header("Location: patient/patient_dashboard.php?patient_id=" . urlencode($row['patient_id']));
        exit();
    } else {
        $error = "Invalid username or password.";
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="images/log.png"/>
    <title>Login PAGE</title>
    
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="Font-Awesome-5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        /* Navbar styling */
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

.login-container {
    max-width: 450px;
    margin: 100px auto;
    padding: 40px;
    background: linear-gradient(145deg, #1E3C72, #2A5298, #0D9276, #40A2E3); /* Gradient with deep blue, purple, coral, and mint green */
    color: #FAA300; /* YELLOW text for high contrast */
    border-radius: 15px;
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15), 0 10px 20px rgba(255, 255, 255, 0.1); /* Soft, multi-layer shadows for depth */
    text-align: center;
    position: relative;
    transform-style: preserve-3d; /* Preserve 3D space for child elements */
    transition: transform 0.3s ease, box-shadow 0.3s ease; /* Smooth transition for hover effects */
}

.login-container:hover {
    transform: rotateY(4deg) rotateX(-4deg); /* Slight rotation on hover for a modern 3D effect */
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.2), 0 20px 30px rgba(255, 255, 255, 0.1); /* Enhanced shadow on hover */
}

.login-container::before {
    content: '';
    position: absolute;
    top: -10px;
    right: -10px;
    bottom: -10px;
    left: -10px;
    background: linear-gradient(120deg, rgba(0, 0, 0, 0.1), rgba(255, 255, 255, 0.05)); /* Subtle gradient overlay for refinement */
    border-radius: inherit;
    z-index: -1;
    box-shadow: inset 0 5px 10px rgba(0, 0, 0, 0.1); /* Light inner shadow for depth */
}





        .login-container h2 {
            font-size: 2rem;
            margin-bottom: 20px;
        }

        .login-container input[type="text"], 
        .login-container input[type="password"] {
            width: 100%;
            padding: 15px;
            margin: 10px 0;
            border: 1px solid teal;
            border-radius: 8px;
            font-size: 1.1rem;
            transition: box-shadow 0.4s ease;
            color: teal;
        }

        .login-container input:focus {
            box-shadow: 0 0 10px rgba(0, 123, 0, 0.5);
            border: 1px solid #007bff;
        }

        .login-container .password-container {
            position: relative;
        }

        .login-container .password-container i {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
        }

        .login-container button {
            padding: 12px;
           
			background-size:200px 80px;
	background-repeat:no-repeat;
	background-Position:center;
	
	background-image:url('images/ne.gif');0);
            border: none;
            color: white;
            width: 200px;
			height:80px;
            border: none;
            border-radius: 8px;
            background-color:#0D9276;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .login-container button:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }

        .forgot-password {
            margin-top: 15px;
            text-align: right;
        }

        .forgot-password a {
            color: #1C1678;
            font-size: 1rem;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .forgot-password a:hover {
            color: #ff6600;
        }

        .error {
            color: red;
            margin-top: 10px;
            text-align: center;
        }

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
		
		
		
		
		.login-content {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.login-image {
    flex: 1;
    padding-right: 0px;
}

.login-image img {
    width: 100px; /* Adjust size as needed */
	height:150px;
	margin-bottom:100px;
}

.login-form {
    flex: 2;
}

    </style>
</head>
<body>
<!-- Top Bar (Navbar) -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="navbar-brand">
        <img src="images/log.png" alt="Hospital Logo"> DTCSH
    </div>
    <div class="navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ml-auto">
            <li class="nav-item">
                <a class="nav-link" href="index.php"><i class="fas fa-home"></i> Home</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="about.php"><i class="fas fa-info-circle"></i> About</a>
            </li>
            <li class="nav-item active">
                <a class="nav-link" href="contact.php"><i class="fas fa-envelope"></i> Contact Us</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="news.php"><i class="fas fa-newspaper"></i> News</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="developer.php"><i class="fas fa-code"></i> Navigation</a>
            </li>
        </ul>
    </div>
</nav>

<!-- Login Form -->
<div class="login-container">
    <div class="login-content">
        <!-- Key Image -->
        <div class="login-image">
            <img src="images/key.GIF" alt="Login Key">
        </div>
        <!-- Login Form -->
        <div class="login-form">
           <h2>Login</h2>
            <form method="post" action="login.php">
                <input type="text" id="username" name="username" placeholder="Username" maxlength="64"  required>
                <div class="password-container">
                    <input type="password" id="password" name="password" placeholder="Password" maxlength="64" required>
                    <i class="fas fa-eye" id="togglePassword"></i>
                </div>
                <button type="submit"></button>
                <div class="forgot-password">
                    <a href="forgot_password.php">Forgot Password?</a>
                </div>
                <?php if (!empty($error)) { echo "<div class='error'>$error</div>"; } ?>
            </form>
        </div>
    </div>
</div>


<!-- Footer -->
<footer>
    <p>&copy; 2025 DTCSH   | <a href="contact.php">Contact Us</a></p>
</footer>

<!-- JavaScript for password visibility toggle -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');

        togglePassword.addEventListener('click', function () {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.classList.toggle('fa-eye-slash');
        });

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            let error = '';

            if (username.trim() === '') {
                error += 'Username is required.\n';
            }
            if (password.trim() === '') {
                error += 'Password is required.\n';
            }

            if (error) {
                e.preventDefault();
                alert(error);
            }
        });

        // Clear error message after 4 seconds
        const errorElement = document.querySelector('.error');
        if (errorElement) {
            setTimeout(function() {
                errorElement.textContent = '';
            }, 4000);
        }
    });
</script>

</body>
</html>

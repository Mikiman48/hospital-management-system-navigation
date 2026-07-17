<?php
session_start();
// Include PHPMailer classes (Make sure to adjust the paths to match where PHPMailer is installed on your server)
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';
// Function to send the email using PHPMailer
function send_mail($to, $subject, $body) {
    $mail = new PHPMailer(true);  // Create a new instance of PHPMailer

    try {
        // Server settings
        $mail->isSMTP();                                      // Send using SMTP
        $mail->Host       = 'smtp.gmail.com';                 // Set the SMTP server to send through
        $mail->SMTPAuth   = true;                             // Enable SMTP authentication
        $mail->Username   = 'mikiyasadefris27@gmail.com';            // SMTP username (your Gmail)
        $mail->Password   = 'mikiyas$48';            // SMTP password (App Password if 2FA is enabled)
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;   // Enable TLS encryption
        $mail->Port       = 587;                              // TCP port to connect to

        // Recipients
        $mail->setFrom('mikiyasadefris27@gmail.com', 'Debre Tabor Specialized Hospital');  // Your email and name
        $mail->addAddress($to);                               // Add the recipient's email

        // Content
        $mail->isHTML(true);                                  // Set email format to HTML
        $mail->Subject = $subject;
        $mail->Body    = $body;

        // Send the email
        $mail->send();
        return true;
    } catch (Exception $e) {
        // Log the error for debugging or display an error message
        $_SESSION['error'] = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
        return false;
    }
}

$successMessage = "";
// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect and sanitize form data
    $name = htmlspecialchars(trim($_POST['name']));
    $email = htmlspecialchars(trim($_POST['email']));
    $message = htmlspecialchars(trim($_POST['message']));

    // Basic validation
    if (empty($name) || empty($email) || empty($message)) {
        $successMessage = "<h3>Please fill in all the fields.</h3>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $successMessage = "<h3>Invalid email format. Please enter a valid email address.</h3>";
    } else {
        // Prepare the email body
        $subject = "Contact Form Submission from: $name";
        $body = "Name: $name<br>Email: $email<br><br>Message:<br>$message";

        // Call the send_mail function
        if (send_mail('mikiyasadefris27@gmail.com', $subject, $body)) {
            $successMessage = "<h3>Thank you for your message, $name. We will get back to you shortly.</h3>";
        } else {
            $successMessage = "<h3>Sorry, there was an error sending your message. Please try again later.</h3>";
        }
    }
}
?>

<!-- Rest of the form HTML -->




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Smart Hospital Management System</title>
    <link rel="icon" type="image/png" href="images/log.png"/>
    <!-- Include Swiper CSS from CDN -->
    <link rel="stylesheet" href="bootstrap/swiper-bundle.min.css">
    <!-- Include FontAwesome for Icons -->
    <link rel="stylesheet" href="Font-Awesome-5.15.4/css/all.min.css">
    <!-- Include Google Fonts for Professional Font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        /* Common Navbar Styles */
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

        .navbar-toggler {
            display: none;
        }

        .navbar-collapse {
            display: flex !important;
        }

        @media (max-width: 991px) {
            .navbar-nav {
                flex-direction: row;
                justify-content: space-between;
                width: 100%;
            }
        }

        /* Contact Page Specific Styling */
        .contact-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 40px;
            align-items: flex-start;
            justify-content: space-between;
        }

        .contact-info {
            background-color:#003366;;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            flex: 1;
            min-width: 280px;
            color: #fff;
        }

        .contact-info h2 {
            font-size: 2.2em;
            color: #fff;
            margin-bottom: 20px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .contact-info p {
            font-size: 1.1em;
            line-height: 1.8;
            color: #fff;
            margin-bottom: 15px;
        }

        .contact-info .info-item {
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }

        .contact-info .info-item i {
            font-size: 1.5em;
            color: #ffd700;
            margin-right: 15px;
        }

        .contact-form {
            background-color: teal;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            flex: 1;
            min-width: 280px;
        }

        .contact-form h2 {
            font-size: 2.2em;
            color: #003366;
            margin-bottom: 20px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .contact-form form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .contact-form input, .contact-form textarea {
            width: 100%;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
        }

        .contact-form button {
            padding: 15px;
            border: none;
            background-color: #ff6600;
            color: white;
            font-size: 1.1rem;
            font-weight: bold;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.3s ease;
        }

        .contact-form button:hover {
            background-color: #00b0e5ff;
            transform: translateY(-2px);
        }

        /* Footer Styling */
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

<!-- Top Bar (Consistent Navbar) -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="navbar-brand">
        <img src="images/log.png" alt="Hospital Logo"> dtcsh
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
                <a class="nav-link" href="developer.php"><i class="fas fa-code"></i>Navigation</a>
            </li>
        </ul>
    </div>
</nav>

<!-- Contact Section -->
<div class="contact-container">
    <!-- Contact Information -->
    <div class="contact-info">
        <h2>Contact Information</h2>
        <p>Feel free to get in touch with us using the contact details below or send us a message through the form.</p>
        <div class="info-item">
            <i class="fas fa-map-marker-alt"></i>
            <p>Debre Tabor Comprehensive Specialized Hospital,South Gondar, Ethiopia</p>
        </div>
        <div class="info-item">
            <i class="fas fa-phone-alt"></i>
            <p>+251946362636</p>
        </div>
        <div class="info-item">
            <i class="fas fa-envelope"></i>
            <p>mikiyasadefris27@gmail.com</p>
        </div>
    </div>

    <!-- Contact Form -->
   <div class="contact-form">
    <h2>Send Us a Message</h2>
    <form action="contact.php" method="post">
        <input type="text" name="name" placeholder="Your Name" required>
        <input type="email" name="email" placeholder="Your Email" required>
        <textarea name="message" rows="6" placeholder="Your Message" required></textarea>
        <button type="submit">Send Message</button>

        <!-- Success Message will be displayed here -->
        <div id="success-message" style="display: none;"><?php echo $successMessage; ?></div>
    </form>
</div>

</div>

<!-- Footer -->
<footer>
    <p>&copy; 2025 DTCSH  | <a href="#">Contact Us</a></p>
</footer>

<!-- Include Bootstrap JS and jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const successMessage = document.getElementById('success-message');

        // Check if there's any success message to show
        if (successMessage.innerHTML.trim() !== "") {
            successMessage.style.display = "block";

            // Hide the message after 3 seconds
            setTimeout(function () {
                successMessage.style.display = "none";
            }, 3000);
        }
    });
</script>

</body>
</html>

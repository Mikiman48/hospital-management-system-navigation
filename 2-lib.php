<?php
session_start();
$valid_duration = 1; // 15 mins = 900 secs
$plen = 8; // random password length

// (A) DATABASE CONNECTION - Change this to your own settings
$host = "localhost";
$db = "finalproject17";
$user = "root";
$pass = "";
$conn = mysqli_connect($host, $user, $pass, $db);

// (B) HELPER FUNCTION TO EXECUTE SQL QUERIES
function query($sql, $data = []) {
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);
    if ($data) {
        $types = str_repeat('s', count($data)); // Assume all params are strings
        mysqli_stmt_bind_param($stmt, $types, ...$data);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return $result;
}

// (C) HELPER - SEND EMAIL using PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Include PHPMailer files (make sure paths are correct)
require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

function send_mail($to, $subject, $body) {
    $mail = new PHPMailer(true);  // Create a new instance of PHPMailer
       
    try {
        // Server settings
        $mail->isSMTP();                                      // Send using SMTP
        $mail->Host       = 'smtp.gmail.com';                 // Set the SMTP server to send through
        $mail->SMTPAuth   = true;                             // Enable SMTP authentication
        $mail->Username   = 'mikiyasadefris27@gmail.com';           // SMTP username (your Gmail)
        $mail->Password   = 'dfadffd';              // SMTP password (App Password if 2FA is enabled)
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;   // Enable TLS encryption
        $mail->Port       = 587;                              // TCP port to connect to

        // Recipients
        $mail->setFrom('mikiyasadefris27@gmail.com', 'University of gondar specialized hospital');  // Your email and name
        $mail->addAddress($to);                               // Add a recipient

        // Content
        $mail->isHTML(true);                                  // Set email format to HTML
        $mail->Subject = $subject;
        $mail->Body    = $body;

        // Send the email
        $mail->send();
        return true;
    } catch (Exception $e) {
        $_SESSION['error'] = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
        return false;
    }
}

// (D) GET USER BY EMAIL
function get_user_by_email($email) {
    $result = query("SELECT * FROM `users` WHERE `email` = ?", [$email]);
    return mysqli_fetch_assoc($result);
}

// (E) GET PASSWORD RESET REQUEST
function get_password_reset_request($user_id) {
    $result = query("SELECT * FROM `password_reset` WHERE `user_id` = ?", [$user_id]);
    return mysqli_fetch_assoc($result);
}

// (F) REQUEST PASSWORD RESET
function request_reset($email) {
    global $valid_duration;
    
    // Check if user exists
    $user = get_user_by_email($email);
    if (!$user) {
        $_SESSION['error'] = "$email is not registered.";
        return false;
    }
/*
    // Check for existing reset request
    $request = get_password_reset_request($user['user_id']);
    if ($request) {
        $expire = strtotime($request["reset_time"]) + $valid_duration;
        $now = strtotime("now");
        if ($now < $expire) {
            $_SESSION['error'] = "Please wait before requesting another reset.";
            return false;
        }
    }
*/
    // Create new reset request
    $hash = md5($user['email'] . time());
    query("REPLACE INTO `password_reset` (`user_id`, `reset_hash`, `reset_time`) VALUES (?,?,NOW())", [$user['user_id'], $hash]);

    // Send email
    $reset_link = "http://localhost/finalp17/reset_password.php?i={$user['user_id']}&h={$hash}";
    $email_body = "<html><body><a href='$reset_link'>Click to reset your password</a></body></html>";
    if (send_mail($user['email'], "Password Reset", $email_body)) {
        return true;
    } else {
        $_SESSION['error'] = "Failed to send reset email.";
        return false;
    }
}

// (G) PROCESS PASSWORD RESET
function reset_password($user_id, $hash) {
    global $plen, $conn;

    // Check if reset request exists and is valid
    $request = get_password_reset_request($user_id);
    if (!$request || $request['reset_hash'] !== $hash) {
        $_SESSION['error'] = "Invalid password reset request.";
        return false;
    }

    // Generate a new random password
    $chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()-=+?";
    $new_password = substr(str_shuffle($chars), 0, $plen);
    $hashed_password = md5($new_password);

    // Update user's password
    query("UPDATE `users` SET `password`=? WHERE `user_id`=?", [$hashed_password, $user_id]);

    // Delete the password reset request
    query("DELETE FROM `password_reset` WHERE `user_id`=?", [$user_id]);

    // Send the new password via email
    $user = get_user_by_email($user_id);
    if (send_mail($user['email'], "Your New Password", "<html><body>Your new password is: $new_password</body></html>")) {
        return true;
    } else {
        $_SESSION['error'] = "Failed to send the new password email.";
        return false;
    }
}

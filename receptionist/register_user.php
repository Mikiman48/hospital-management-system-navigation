<?php
session_start();
include('../db.php'); // Ensure this file contains your database connection

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get POST data
    $firstname = $_POST['firstname'];
    $middlename = $_POST['middlename'];
    $lastname = $_POST['lastname'];
    $gender = $_POST['gender'];
    $region = $_POST['region'];
    $zone = $_POST['zone'];
    $woreda = $_POST['woreda'];
    $kebele = $_POST['kebele'];
    $age = $_POST['age'];
    $phone = $_POST['phone'];
    $registration_date = date("Y-m-d H:i:s");

    // Handle profile image upload
    $profile_image = '';
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $target_dir = "uploads/";
        $profile_image = $target_dir . basename($_FILES["profile_image"]["name"]);
        if (!move_uploaded_file($_FILES["profile_image"]["tmp_name"], $profile_image)) {
            $_SESSION['message'] = "Sorry, there was an error uploading your file.";
            header("Location: index.php");
            exit();
        }
    }

    // Validation
    $errors = [];

    // Validate firstname, lastname, middlename
    if (strlen($firstname) <= 1 || !ctype_alpha($firstname)) {
        $errors[] = "Firstname must be more than 1 letter and contain only letters.";
    }
    if (strlen($middlename) <= 1 || !ctype_alpha($middlename)) {
        $errors[] = "Middlename must be more than 1 letter and contain only letters.";
    }
    if (strlen($lastname) <= 1 || !ctype_alpha($lastname)) {
        $errors[] = "Lastname must be more than 1 letter and contain only letters.";
    }

    // Validate age
    if (!is_numeric($age) || $age <= 0) {
        $errors[] = "Age must be a positive number greater than 0.";
    }

    // Validate phone number
    if (!preg_match('/^(09|07|)\d{8}$/', $phone)) {
        $errors[] = "Phone number must be a 10-digit number starting with 09 or 07.";
    }

    if (count($errors) > 0) {
        $_SESSION['message'] = implode("<br>", $errors);
        header("Location: index.php");
        exit();
    }
    // ===============================
// CHECK IF PHONE ALREADY EXISTS
// ===============================
$check_phone_sql = "SELECT patient_id FROM patients WHERE phone = ?";
$check_stmt = $conn->prepare($check_phone_sql);
$check_stmt->bind_param("s", $phone);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    $_SESSION['message'] = "This patient already exists (phone number already registered).";
    header("Location: index.php");
    exit();
}


    // Generate unique username
    $base_username = "P." . strtolower($firstname) . "." . strtolower($lastname);
    $username = $base_username . "12";

    // Check if username already exists and increment suffix
    $suffix = 12; // Start from 12
    while (true) {
        $check_sql = "SELECT * FROM patients WHERE username='$username'";
        $result = $conn->query($check_sql);

        if ($result->num_rows > 0) {
            // If username exists, increment the suffix
            $suffix++;
            $username = $base_username . $suffix;
        } else {
            // If username is unique, break out of the loop
            break;
        }
    }
    // Encrypt the password using MD5
    $password = "changeme";
    $hashed_password = md5($password);

    // Insert user into the database
    $stmt = $conn->prepare("INSERT INTO patients (username, password, firstname, middlename, lastname, gender, age, region, zone, woreda, kebele, phone, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssissssss", $username, $hashed_password, $firstname, $middlename, $lastname, $gender, $age, $region, $zone, $woreda, $kebele, $phone, $profile_image);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Patient registered successfully";
        header("Location: index.php");
        exit();
    } else {
        $_SESSION['message'] = "Error: " . $conn->error;
        header("Location: index.php");
        exit();
    }

    $stmt->close();
    $conn->close();
}
?>

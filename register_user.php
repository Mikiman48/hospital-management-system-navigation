<?php
session_start();
include('db.php'); // Ensure this file contains your database connection

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get POST data
    $role_id = (int) $_POST['role'];
// ===== ROLE CHECK (SINGLE SOURCE) =====
$stmt = $conn->prepare("SELECT role_name FROM roles WHERE role_id = ?");
$stmt->bind_param("i", $role_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['message'] = "Invalid role selected.";
    header("Location: users.php");
    exit();
}

$role = $result->fetch_assoc();

// block Nurse only
if ($role['role_name'] === 'Nurse') {
    $_SESSION['message'] = "Nurse registration is disabled.";
    header("Location: users.php");
    exit();
}

    $firstname = $_POST['firstname'];
    $middlename = $_POST['middlename']; // New field for middlename
    $lastname = $_POST['lastname'];
    $email = $_POST['email']; // New field for email
    $gender = $_POST['gender'];
    $department = $_POST['department'];
    $age = $_POST['age'];
    $salary = $_POST['salary'];
    $phone = $_POST['phone'];

    // Handle profile image upload
    $profile_image = '';
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $target_dir = "uploads/";
        $target_file = $target_dir . basename($_FILES["profile_image"]["name"]);
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Check if file is an image
        $check = getimagesize($_FILES["profile_image"]["tmp_name"]);
        if ($check === false) {
            $_SESSION['message'] = "File is not an image.";
            header("Location: users.php");
            exit();
        }

        // Check file size (e.g., limit to 5MB)
        if ($_FILES["profile_image"]["size"] > 3000000) {
            $_SESSION['message'] = "File is too large.";
            header("Location: users.php");
            exit();
        }

        // Allow certain file formats
        $allowed_formats = array("jpg", "jpeg", "png", "gif");
        if (!in_array($imageFileType, $allowed_formats)) {
            $_SESSION['message'] = "Only JPG, JPEG, PNG & GIF files are allowed.";
            header("Location: users.php");
            exit();
        }

        // Move the uploaded file to the target directory
        if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
            $profile_image = basename($_FILES["profile_image"]["name"]); // Save just the file name for database
        } else {
            $_SESSION['message'] = "Sorry, there was an error uploading your file.";
            header("Location: users.php");
            exit();
        }
    }
$firstname = $_POST['firstname'];
 
    // Validation
    $errors = [];

    // Validate firstname, lastname, middlename, department
    if (strlen($firstname) <= 1 || !ctype_alpha($firstname)) {
        $errors[] = "Firstname must be more than 1 letter and contain only letters.";
    }
    if (strlen($lastname) <= 1 || !ctype_alpha($lastname)) {
        $errors[] = "Lastname must be more than 1 letter and contain only letters.";
    }
    if (strlen($middlename) > 0 && !ctype_alpha($middlename)) {
        $errors[] = "Middlename must contain only letters if provided.";
    }
    if (strlen($department) <= 1 || !ctype_alpha($department)) {
        $errors[] = "Department must be more than 1 letter and contain only letters.";
    }

    // Validate salary and age
    if (!is_numeric($age) || $age <= 20) {
        $errors[] = "User must be at least 20 years old.";
    }
    if (!is_numeric($salary) || $salary <=1000) {
        $errors[] = "Salary must be a positive number greater than 1000.";
    }

    // Validate phone number
    if (!preg_match('/^(09|07)\d{8}$/', $phone)) {
        $errors[] = "Phone number must be a 10-digit number starting with 09 or 07.";
    }

    // Check if the email is already registered
    $email_check_sql = "SELECT * FROM users WHERE email = '$email'";
    $email_check_result = $conn->query($email_check_sql);
    if ($email_check_result->num_rows > 0) {
        $errors[] = "This email is already registered. Please use a different email.";
    }

    if (count($errors) > 0) {
        $_SESSION['message'] = implode("<br>", $errors);
        header("Location: users.php");
        exit();
    }
// ===== UNIQUE EMAIL & PHONE CHECK (ONLY BLOCKER) =====
$check_contact_sql = "SELECT 1 FROM users WHERE email = ? OR phone = ?";
$stmt = $conn->prepare($check_contact_sql);
$stmt->bind_param("ss", $email, $phone);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $_SESSION['message'] = "Registration failed: Email or phone number already exists.";
    header("Location: users.php");
    exit();
}

    // Generate unique username
    $base_username = "U." . strtolower($firstname) . "." . strtolower($lastname);
    $username = $base_username . "12";

    // Check if username already exists and increment suffix
    $suffix = 12; // Start from 12
    while (true) {
        $check_sql = "SELECT * FROM users WHERE username='$username'";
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
    if ($check_user_result->num_rows > 0) {
        $_SESSION['message'] = "User with this firstname, lastname, or username is already registered.";
        header("Location: users.php");
        exit();
    }

    // Encrypt the password using MD5
    $password = "changeme";
    $hashed_password = md5($password);
$role_check = $conn->query("SELECT role_id FROM roles WHERE role_id = $role_id");
if ($role_check->num_rows === 0) {
    $_SESSION['message'] = "Invalid role selected.";
    header("Location: users.php");
    exit();
}
// ===== ROLE SAFETY CHECK (BEFORE INSERT) =====
$role_id = (int)$role_id;
// Example: block Nurse (change role_id if needed)
if ($role_id === 6) {
    $_SESSION['message'] = "Nurse registration is disabled.";
    header("Location: users.php");
    exit();
}

// Ensure role exists
$role_check = $conn->query("SELECT role_id FROM roles WHERE role_id = $role_id");
if ($role_check->num_rows === 0) {
    $_SESSION['message'] = "Invalid role selected.";
    header("Location: users.php");
    exit();
}

    // Insert user into the database, including email and middlename
    $sql = "INSERT INTO users (username, password, role_id, firstname, middlename, lastname, email, gender, department, age, salary, phone, profile_image) 
            VALUES ('$username', '$hashed_password', '$role_id', '$firstname', '$middlename', '$lastname', '$email', '$gender', '$department', '$age', '$salary', '$phone', '$profile_image')";

    if ($conn->query($sql) === TRUE) {
        $_SESSION['message'] = "User registered successfully";
        header("Location: users.php");
        exit();
    } else {
        $_SESSION['message'] = "Error: " . $conn->error;
        header("Location: users.php");
    }

    $conn->close();
}
?>

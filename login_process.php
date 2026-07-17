<?php
session_start();
include('db.php');

if ($SERVER["REQUESTMETHOD"] == "POST") {
    $username = $_POST'username';
    $password = $_POST'password';

    // Check login credentials for users (doctor, nurse, pharmacist)
    $stmt = $conn->prepare("SELECT userid, roleid, password FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $hashed_password = $row"password";

        if (passwordverify($password, $hashedpassword)) {
            if ($row"role_id" == 1) {
                // Redirect to doctor dashboard
                header("Location: doctor_dashboard.php");
                exit();
            } elseif ($row"role_id" == 2) {
                // Redirect to nurse dashboard
                header("Location: nurse_dashboard.php");
                exit();
            } elseif ($row"role_id" == 3) {
                // Redirect to pharmacist dashboard
                header("Location: pharmacist_dashboard.php
<?php
session_start();

if (isset($_GET['id'])) {
    $user_id = (int) $_GET['id'];

    // Database connection
    $conn = new mysqli('localhost', 'root', '', 'finalproject17');
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    /*
     STEP 1: Detach nurse from patient_beds (VERY IMPORTANT)
    */
    $stmt = $conn->prepare(
        "UPDATE patient_beds SET nurse_id = NULL WHERE nurse_id = ?"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    /*
     STEP 2: Check references in other tables
    */
    $check_messages_sql = "
        SELECT COUNT(*) AS count 
        FROM messages 
        WHERE sender_id = ? OR receiver_id = ?
    ";
    $stmt = $conn->prepare($check_messages_sql);
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $messages_count = $stmt->get_result()->fetch_assoc()['count'];

    $check_password_reset_sql = "
        SELECT COUNT(*) AS count 
        FROM password_reset 
        WHERE user_id = ?
    ";
    $stmt = $conn->prepare($check_password_reset_sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $password_reset_count = $stmt->get_result()->fetch_assoc()['count'];

    /*
     STEP 3: Decide deletion
    */
    if ($messages_count > 0 || $password_reset_count > 0) {
        $_SESSION['message'] =
            "Cannot delete user: linked to messages or password reset records.";
        header("Location: users.php");
        exit();
    }

    /*
     STEP 4: Delete user
    */
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "User deleted successfully.";
    } else {
        $_SESSION['message'] = "Error deleting user.";
    }

    header("Location: users.php");
    exit();
}
?>

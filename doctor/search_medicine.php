<?php
require('../db.php');
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

if (isset($_GET['query'])) {
    $query = $_GET['query'];

    // Use a prepared statement to prevent SQL injection
    $sql = "SELECT name FROM medicines WHERE name LIKE ?";
    $stmt = $conn->prepare($sql);
    $likeQuery = "%" . $query . "%";
    $stmt->bind_param("s", $likeQuery);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo '<ul>';
        while ($row = $result->fetch_assoc()) {
            echo '<li style="cursor:pointer;" onclick="selectMedicine(\''.htmlspecialchars($row['name'], ENT_QUOTES).'\')">' . htmlspecialchars($row['name']) . '</li>';
        }
        echo '</ul>';
    } else {
        echo "No medicines found.";
    }

    $stmt->close();
}

$conn->close();
?>

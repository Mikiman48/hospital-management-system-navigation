<?php
session_start();
require('../db.php');
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}
// Start the session to access session variables


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Retrieve necessary values from the session
    $doctorid = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    $patientid = isset($_SESSION['patient_id']) ? $_SESSION['patient_id'] : null;
    $test_type = isset($_POST['labtest']) ? $_POST['labtest'] : null;

    // Validate required values
    if ($doctorid && $patientid && $test_type) {
        $date = date("Y-m-d");

        // Prepare the SQL statement with placeholders for inserting into lab_tests
        $sql_lab_tests = "INSERT INTO `lab_tests` (`patient_id`, `doctor_id`, `test_type`, `test_price`, `payment_status`, `test_date`)
                          VALUES (?, ?, ?, '0.00', '0', ?)";

        // Use prepared statements for security
        if ($stmt = $conn->prepare($sql_lab_tests)) {
            $stmt->bind_param("iiss", $patientid, $doctorid, $test_type, $date);

            // Execute the statement for lab_tests
            if ($stmt->execute()) {
                // Get the last inserted lab_test_id
                $lab_test_id = $stmt->insert_id;

                // Prepare the SQL statement for inserting into lab_results
                $sql_lab_results = "INSERT INTO `lab_results` (`lab_test_id`, `result`, `lab_test`)
                                    VALUES (?, '', ?)"; // Assuming initial result is empty and result_date is the same as test_date

                if ($stmt_lab_results = $conn->prepare($sql_lab_results)) {
                    $stmt_lab_results->bind_param("is", $lab_test_id, $date);

                    // Execute the statement for lab_results
                    if ($stmt_lab_results->execute()) {
						$_SESSION['message'] = "Medical test successfully added .";
                        echo '<script>window.history.go(-1);</script>';
                    } else {
                        echo "Error inserting into lab_results: " . $stmt_lab_results->error;
                    }

                    $stmt_lab_results->close(); // Close the lab_results statement
                } else {
					$_SESSION['message'] = "Error preparing statement for lab_results: " . $conn->error;
                   
                }
            } else {
                echo "Error inserting into lab_tests: " . $stmt->error;
            }

            $stmt->close(); // Close the lab_tests statement
        } else {
            echo "Error preparing statement for lab_tests: " . $conn->error;
        }
    } else {
        echo "Error: Missing required session values or POST parameters.";
    }
}

mysqli_close($conn);
?>

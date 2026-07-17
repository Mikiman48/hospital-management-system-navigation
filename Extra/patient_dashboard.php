<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

$patientid = $_SESSION['user_id'];
include '../db.php';

// Fetch the patient's first name from the patients table
$sql = "SELECT firstname FROM patients WHERE patient_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $patientid);
$stmt->execute();
$result = $stmt->get_result();
$patient = $result->fetch_assoc();
$doctor_firstname = $patient['firstname'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receptionist Dashboard</title>
    <link rel="icon" type="image/png" href="..images/loggo.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <!-- Include additional CSS files if necessary -->
</head>
<body>
    <!-- Topbar -->
    <?php include 'topbar.php'; ?>
    
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>
    
    <!-- Main Content -->
    <div id="mainContent" class="main-content">
        <div class="container mt-4">
            <div class="row">
                <div class="col-md-12">
                    <!-- Patient Profile Section -->
                    <div id="profile-div" class="card mb-4">
                        <div class="card-header">
                            <h4>Your Profile</h4>
                        </div>
                        <div class="card-body">
                            <?php
                            
                            $sql = "SELECT * FROM `patients` WHERE patient_id = '$patientid'";
                            $result = mysqli_query($conn, $sql);

                            if (mysqli_num_rows($result) > 0) {
                                $row = mysqli_fetch_assoc($result);
                                echo "<h3>Welcome, " . htmlspecialchars($row["firstname"], ENT_QUOTES, 'UTF-8') . "</h3>";
                                echo '<table class="table table-bordered">
                                        <tr>
                                            <td style="width: 20%;"><img src="images/' . htmlspecialchars($row["photo"], ENT_QUOTES, 'UTF-8') . '" style="width: 100px; height: 100px; border-radius: 50%;"></td>
                                            <td>Patient: <h2>' . htmlspecialchars($row["firstname"], ENT_QUOTES, 'UTF-8') . ' ' . htmlspecialchars($row["middlename"], ENT_QUOTES, 'UTF-8') . ' ' . htmlspecialchars($row["lastname"], ENT_QUOTES, 'UTF-8') . '</h2></td>
                                        </tr>
                                        <tr>
                                            <td>Gender: ' . htmlspecialchars($row["gender"], ENT_QUOTES, 'UTF-8') . '</td>
                                            <td>Patient ID: ' . htmlspecialchars($row["patient_id"], ENT_QUOTES, 'UTF-8') . '</td>
                                        </tr>
                                        <tr>
                                            <td>Region: ' . htmlspecialchars($row["region"], ENT_QUOTES, 'UTF-8') . '</td>
                                            <td>Kebele: ' . htmlspecialchars($row["kebele"], ENT_QUOTES, 'UTF-8') . '</td>
                                        </tr>
                                        <tr>
                                            <td>Phone:</td><td>' . htmlspecialchars($row["phone"], ENT_QUOTES, 'UTF-8') . '</td>
                                        </tr>
                                    </table>';
                            } else {
                                echo "Something went wrong.";
                            }
                            mysqli_close($conn);
                            ?>
                        </div>
                    </div>

                    <!-- Medicine Section -->
                    <div id="medicine-div" class="card mb-4">
                        <div class="card-header">
                            <h4>Medicines</h4>
                        </div>
                        <div class="card-body">
                            <?php
                            require('../db.php');
                            $sql = "SELECT m.name AS medicine, p.date_prescribed, m.price
                                    FROM prescriptions p
                                    JOIN medicines m ON p.medicine_id = m.medicine_id
                                    WHERE p.patient_id = '$patientid' ORDER BY date_prescribed DESC";
                            $result = mysqli_query($conn, $sql);

                            if (mysqli_num_rows($result) > 0) {
                                echo '<table class="table table-bordered">
                                        <tr>
                                            <th>Medicine</th>
                                            <th>Date Prescribed</th>
                                            <th>Price</th>
                                        </tr>';
                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo '<tr>
                                            <td>' . htmlspecialchars($row["medicine"], ENT_QUOTES, 'UTF-8') . '</td>
                                            <td>' . htmlspecialchars($row["date_prescribed"], ENT_QUOTES, 'UTF-8') . '</td>
                                            <td>' . htmlspecialchars($row["price"], ENT_QUOTES, 'UTF-8') . '</td>
                                        </tr>';
                                }
                                echo '</table>';
                            } else {
                                echo "No medicines found.";
                            }
                            mysqli_close($conn);
                            ?>
                        </div>
                    </div>

                    <!-- Diagnosis Description Section -->
                    <div id="diagnosis-div" class="card mb-4">
                        <div class="card-header">
                            <h4>Diagnosis Description</h4>
                        </div>
                        <div class="card-body">
                            <?php
                            require('../db.php');
                            $sql = "SELECT diagnosis, diagnosis_date
                                    FROM diagnosis
                                    WHERE patient_id = '$patientid'";
                            $result = mysqli_query($conn, $sql);

                            if (mysqli_num_rows($result) > 0) {
                                echo '<table class="table table-bordered">
                                        <tr>
                                            <th>Diagnosis</th>
                                            <th>Date</th>
                                        </tr>';
                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo '<tr>
                                            <td>' . htmlspecialchars($row["diagnosis"], ENT_QUOTES, 'UTF-8') . '</td>
                                            <td>' . htmlspecialchars($row["diagnosis_date"], ENT_QUOTES, 'UTF-8') . '</td>
                                        </tr>';
                                }
                                echo '</table>';
                            } else {
                                echo "No diagnosis found.";
                            }
                            mysqli_close($conn);
                            ?>
                        </div>
                    </div>

                    <!-- Lab Tests Section -->
                    <div id="result-div" class="card mb-4">
                        <div class="card-header">
                            <h4>Lab Tests</h4>
                        </div>
                        <div class="card-body">
                            <?php
                            require('../db.php');
                            $sql = "SELECT test_type, test_price, payment_status, test_date
                                    FROM lab_tests WHERE patient_id = '$patientid' ORDER BY test_date DESC";
                            $result = mysqli_query($conn, $sql);

                            if (mysqli_num_rows($result) > 0) {
                                echo '<table class="table table-bordered">
                                        <tr>
                                            <th>Test Description</th>
                                            <th>Lab Test Price</th>
                                            <th>Payment Status</th>
                                            <th>Test Date</th>
                                        </tr>';
                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo '<tr>
                                            <td>' . htmlspecialchars($row["test_type"], ENT_QUOTES, 'UTF-8') . '</td>
                                            <td>' . htmlspecialchars($row["test_price"], ENT_QUOTES, 'UTF-8') . '</td>
                                            <td>' . htmlspecialchars($row["payment_status"] == 1 ? 'Paid' : 'Not Paid', ENT_QUOTES, 'UTF-8') . '</td>
                                            <td>' . htmlspecialchars($row["test_date"], ENT_QUOTES, 'UTF-8') . '</td>
                                        </tr>';
                                }
                                echo '</table>';
                            } else {
                                echo "No lab results found.";
                            }
                            mysqli_close($conn);
                            ?>
                        </div>
                    </div>

                    <!-- Lab Results Section -->
                    <div id="result-div" class="card mb-4">
                        <div class="card-header">
                            <h4>Lab Results</h4>
                        </div>
                        <div class="card-body">
                            <?php
                            require('../db.php');
                            $sql = "SELECT lt.test_type, lr.result, lr.result_date
                                    FROM lab_results lr
                                    JOIN lab_tests lt ON lr.lab_test_id = lt.lab_test_id
                                    WHERE lt.patient_id = '$patientid' ORDER BY result_date DESC";
                            $result = mysqli_query($conn, $sql);

                            if (mysqli_num_rows($result) > 0) {
                                echo '<table class="table table-bordered">
                                        <tr>
                                            <th>Test Description</th>
                                            <th>Result</th>
                                            <th>Result Date</th>
                                        </tr>';
                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo '<tr>
                                            <td>' . htmlspecialchars($row["test_type"], ENT_QUOTES, 'UTF-8') . '</td>
                                            <td>' . htmlspecialchars($row["result"], ENT_QUOTES, 'UTF-8') . '</td>
                                            <td>' . htmlspecialchars($row["result_date"], ENT_QUOTES, 'UTF-8') . '</td>
                                        </tr>';
                                }
                                echo '</table>';
                            } else {
                                echo "No lab results found.";
                            }
                            mysqli_close($conn);
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <?php include '../top_side_footer/footer.php'; ?>
    
     <!-- Bootstrap JS, jQuery -->
    <script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="../bootstrap/dist/umd/popper.min.js"></script>
    <script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>
</body>
</html>

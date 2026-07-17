
<?php
include('../db.php');
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

$doctor_id = $_SESSION['user_id'];
$current_date = date('Y-m-d');

// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <link rel="stylesheet" href="../hms_css/clock.css">


	<style>


 .card-container {
    background-color: #f2f2f2; /* White background */
    border: 1px solid purple; /* purple border */
    border-radius: 10px; /* Rounded corners */
    padding: 20px; /* Internal padding */
    margin-top: 20px; /* Space at the top */
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); /* Subtle shadow for depth */
}

.card-container h2 {
    color: #333; /* Darker heading color */
    text-align: center; /* Center-align all headings */
    margin-bottom: 15px; /* Space below each heading */
}

.card-container table {
    width: 100%; /* Full width tables */
    margin-bottom: 20px; /* Space below each table */
    border-collapse: collapse; /* Neater table borders */
}

.card-container table th, 
.card-container table td {
    border: 1px solid purple; /* Light borders on table cells */
    padding: 8px; /* Padding inside table cells */
    text-align: left; /* Left-align text */
}

.card-container table th {
    background-color: green; /* Light gray background for table headers */
    font-weight: bold; /* Bold headers */
}


	</style>
</head>
<body>
<!-- Topbar -->
<?php include 'topbar.php'; ?>
<!-- End of Topbar -->

<!-- Sidebar -->
<?php include 'sidebar.php'; ?>
<!-- End of Sidebar -->
<?php
// At the start of the file, ensure you have the patient ID
$patientid = $_GET['patient_id'];
?>
<!-- Main Content -->
<div id="mainContent" class="main-content">
    <div style="text-align: right; margin-bottom: 10px;">
        <button onclick="printCard()" class="btn btn-secondary">Print</button>
        
        <a href="patient-history.php?patient_id=<?php echo $patientid; ?>" class="btn btn-primary">Back</a>
    </div>
    <h3>Medical History</h3>
    <center>
        <!-- Unified Card Container -->
        <div id="card-content" class="card-container" style="width: 70%; background-color: white; padding: 5%; border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);">
            <!-- Patient Profile Section -->
            <div id="profile-div" style="margin-bottom: 20px;">
            <?php
            include("../db.php");
            $patientid = $_GET['patient_id'];
            $appointment_time = $_GET['appointment_time'];
            
            $sql = "SELECT * FROM `patients` WHERE patient_id = '$patientid'";
            $result = mysqli_query($conn, $sql);
        
            if (mysqli_num_rows($result) > 0) {
                while($row = mysqli_fetch_assoc($result)) { 
                    echo '<table class="viewprofile-table" style="width:100%; margin-bottom: 20px;">
                            <tr>
                                <td style="width: 20%;"><img src="images/'.$row["photo"].'" style="width: 100px; height: 100px; border-radius: 50%;"></td>
                                <td> Patient: <h2>'.$row["firstname"].' '.$row["middlename"].'</h2></td> 
                            </tr>
                            <tr>
                                <td> Gender: '.$row["gender"].'</td>    
                               <td>Doctor: '.$doctor_firstname.'</td>

                            </tr>
                            <tr>
                                <td>Patient Id: '.$row["patient_id"].'</td>  
                            </tr>
                            <tr>
                                <td> Phone: '.$row["phone"].'</td>    
                                <td>Appointment day: <br> Date: '.$_GET["appointment_time"].'</td>
                            </tr>
                            <tr>
                                <td>Region: '.$row["region"].'</td>
                            </tr>		
                            <tr>
                                <td>Kebele: '.$row["kebele"].'</td>
                            </tr>		      
                        </table>';
                } 	   
            }		
            mysqli_close($conn);
            ?>	
        </div>

        <!-- Medicine Section -->
        <div id="medicine-div" style="margin-bottom: 20px;">
            <h2>Medicines</h2>
            <?php
            require('../db.php');
            $patientid = $_GET['patient_id'];
            $date = $_GET['appointment_time'];
            $sql = "SELECT m.name AS medicine, p.date_prescribed
                    FROM prescriptions p
                    JOIN medicines m ON p.medicine_id = m.medicine_id
                    WHERE p.patient_id = '$patientid' AND DATE(p.date_prescribed) = DATE('$date')";
            $result = mysqli_query($conn, $sql);

            if (mysqli_num_rows($result) > 0) {
                echo '<table class="viewprofile-table" style="width:100%; margin-bottom: 20px;">
                    <tr>
                        <th>Medicine</th>
                        <th>Date Prescribed</th>
                    </tr>';
                while ($row = mysqli_fetch_assoc($result)) {
                    echo '<tr>
                        <td>'.$row["medicine"].'</td>
                        <td>'.$row["date_prescribed"].'</td>
                    </tr>';
                } 
                echo '</table>';      
            } else {
                echo "No medicines found for the given patient and date.";
            }        
            mysqli_close($conn);
            ?>    
        </div>

        <!-- Medical Tests Section -->
        <div id="test-div" style="margin-bottom: 20px;">
            <h2>Medical Tests</h2>
            <?php
            require('../db.php');
            $patientid = $_GET['patient_id'];
            $date = $_GET['appointment_time'];
            $sql = "SELECT test_type, test_date
                    FROM lab_tests
                    WHERE patient_id = '$patientid' AND DATE(test_date) = DATE('$date')";
            $result = mysqli_query($conn, $sql);

            if (mysqli_num_rows($result) > 0) {
                echo '<table class="viewprofile-table" style="width:100%; margin-bottom: 20px;">
                    <tr>
                        <th>Test Description</th>
                        <th>Date</th>
                    </tr>';
                while ($row = mysqli_fetch_assoc($result)) {
                    echo '<tr>
                        <td>'.$row["test_type"].'</td>
                        <td>'.$row["test_date"].'</td>
                    </tr>';
                } 
                echo '</table>';      
            } else {
                echo "No medical tests found for the given patient and date.";
            }        
            mysqli_close($conn);
            ?>    
        </div>

        <!-- Lab Results Section -->
        <div id="result-div" style="margin-bottom: 20px;">
            <h2>Lab Results</h2>
            <?php
            require('../db.php');
            $patientid = $_GET['patient_id'];
            $date = $_GET['appointment_time'];
            $sql = "SELECT lt.test_type, lr.result, lr.result_date
                    FROM lab_results lr
                    JOIN lab_tests lt ON lr.lab_test_id = lt.lab_test_id
                    WHERE lt.patient_id = '$patientid' AND DATE(lt.test_date) = DATE('$date')";
            $result = mysqli_query($conn, $sql);

            if (mysqli_num_rows($result) > 0) {
                echo '<table class="viewprofile-table" style="width:100%; margin-bottom: 20px;">
                    <tr>
                        <th>Test Description</th>
                        <th>Result</th>
                        <th>Result Date</th>
                    </tr>';
                while ($row = mysqli_fetch_assoc($result)) {
                    echo '<tr>
                        <td>'.$row["test_type"].'</td>
                        <td>'.$row["result"].'</td>
                        <td>'.$row["result_date"].'</td>
                    </tr>';
                } 
                echo '</table>';      
            } else {
                echo "No lab results found for the given patient and date.";
            }        
            mysqli_close($conn);
            ?>    
        </div>

        <!-- Diagnosis Description Section -->
        <div id="diagnosis-div" style="margin-bottom: 20px;">
            <h2>Diagnosis Description</h2>    
            <?php
            require('../db.php');
            $patientid = $_GET['patient_id'];
            $date = $_GET['appointment_time'];
            $sql = "SELECT diagnosis, diagnosis_date
                    FROM diagnosis
                    WHERE patient_id = '$patientid' AND DATE(diagnosis_date) = DATE('$date')";
            $result = mysqli_query($conn, $sql);

            if (mysqli_num_rows($result) > 0) {
                echo '<table class="viewprofile-table" style="width:100%; margin-bottom: 20px;">
                    <tr>
                        <th>Diagnosis</th>
                        <th>Date</th>
                    </tr>';
                while ($row = mysqli_fetch_assoc($result)) {
                    echo '<tr>
                        <td>'.$row["diagnosis"].'</td>
                        <td>'.$row["diagnosis_date"].'</td>
                    </tr>';
                } 
                echo '</table>';      
            } else {
                echo "No diagnosis found for the given patient and date.";
            }        
            mysqli_close($conn);
            ?>
        </div>

        <!-- Notes Section -->
        <div id="notes-div" style="margin-bottom: 20px;">
            <h2>Notes</h2>
            <?php
            require('../db.php');
            $patientid = $_GET['patient_id'];
            $date = $_GET['appointment_time'];
            $sql = "SELECT note, note_date FROM notes
                    WHERE patient_id = '$patientid' AND DATE(note_date) = DATE('$date')";
            $result = mysqli_query($conn, $sql);

            if (mysqli_num_rows($result) > 0) {
                echo '<table class="viewprofile-table" style="width:100%; margin-bottom: 20px;">
                    <tr>
                        <th>Notes</th>
                        <th>Date</th>
                    </tr>';
                while ($row = mysqli_fetch_assoc($result)) {
                    echo '<tr>
                        <td>'.$row["note"].'</td>
                        <td>'.$row["note_date"].'</td>
                    </tr>';
                } 
                echo '</table>';      
            } else {
                echo "No notes found for the given patient and date.";
            }        
            mysqli_close($conn);
            ?>    
        </div>

    </div> <!-- End of card-container -->
</center>
    </div>

    <!-- End of Main Content -->

<!-- Footer -->

<!-- End of Footer -->
<?php include '../top_side_footer/footer.php'; ?>
    <script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="../bootstrap/dist/umd/popper.min.js"></script>
    <script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
    // Print the card content only
    function printCard() {
        const printContents = document.getElementById('card-content').innerHTML;
        const originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        window.location.reload(); // To restore the original content after printing
    }

    
</script>

  
</body>
</html>












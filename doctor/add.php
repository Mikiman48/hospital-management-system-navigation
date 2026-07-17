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
        /* Modal Styles */
        .add {
            position: fixed;
            top: 15%;
            left: 20%;
            right: 20%;
            z-index: 10;
            background-color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            display: none;
        }

        .add h1 {
            color: #0b396d;
            text-align: center;
            margin-bottom: 20px;
        }

        .add button.close-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: #ff4d4d;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
        }

        .add textarea,
        .add input[type="text"],
        .add input[type="submit"],
        .add input[type="number"],
        .add button[type="submit"] {
            width: 100%;
            padding: 10px;
            margin-top: 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
            font-size: 16px;
        }

        .add textarea {
            resize: vertical;
            height: 150px;
        }

        .add input[type="submit"],
        .add button[type="submit"] {
            background-color: #0b396d;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        .add input[type="submit"]:hover,
        .add button[type="submit"]:hover {
            background-color: #08375a;
        }

        .error {
            color: red;
            margin-top: 10px;
        }

        /* Card Container Styles */
        .card-container {
            background-color: #f2f2f2;
            border: 1px solid purple;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .card-container h2 {
            color: #333;
            text-align: center;
            margin-bottom: 15px;
        }

        .card-container table {
            width: 100%;
            margin-bottom: 20px;
            border-collapse: collapse;
        }

        .card-container table th, 
        .card-container table td {
            border: 1px solid purple;
            padding: 8px;
            text-align: left;
        }

        .card-container table th {
            background-color: green;
            font-weight: bold;
        }
    </style>
</head>
<body>
<!-- Topbar and Sidebar -->
<?php include 'topbar.php'; ?>
<?php include 'sidebar.php'; ?>

<!-- Main Content -->
<div id="mainContent" class="main-content">
    <div style="text-align: right; margin-bottom: 10px;">
        <a href="patient-history.php?patient_id=<?php echo $_GET['patient_id']; ?>" class="btn btn-primary">Back</a>
    </div>
    <h3>Medical Record</h3>
    <center>
        <!-- Buttons for adding different records -->
        <div style="height:15%; width:70%; background-color:white;"> 
            <input type="button" style="height:50%; width:15%; float:left; margin:3%; font-size:20px; background-color:#0b396d; color:white;" value="Medicine" onclick="addMedicine()">
            <input type="button" style="height:50%; width:15%; float:left; margin:3%; font-size:20px; background-color:#0b396d; color:white;" value="Test" onclick="addTest()">
            <input type="button" style="height:50%; width:16%; float:left; margin:3%; font-size:20px; background-color:#0b396d; color:white;" value="Diagnosis" onclick="addSymptoms()">
            <input type="button" style="height:50%; width:15%; float:left; margin:3%; font-size:20px; background-color:#0b396d; color:white;" value="Note" onclick="addNote()"> 
        </div>
        <br>
        <div class="card-container" style="width: 70%; background-color: white; padding: 5%; border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);">
            
            <?php if (isset($_SESSION['message'])): ?>
        <div class="message <?php echo strpos($_SESSION['message'], 'Error') === false ? 'success' : 'error'; ?>">
            <?php
            echo $_SESSION['message'];
            unset($_SESSION['message']);
            ?>
        </div>
    <?php endif; ?>
            
            <!-- Patient Profile Section -->
            <div id="profile-div" style="margin-bottom: 20px;">
                <?php
                $patientid = $_GET['patient_id'];
                $appointment_time = $_GET['appointment_time'];
                $doctorname = $_GET['doctorname'];
                $_SESSION['patient_id'] = $patientid;
                $_SESSION['appointment_time'] = $appointment_time;
                $_SESSION['doctorname'] = $doctorname;

                $sql = "SELECT * FROM `patients` WHERE patient_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $patientid);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) { 
                        echo '<table class="viewprofile-table" style="width:80%;height:auto;">
                            <tr>
                                <td><img src="images/'.$row["photo"].'" style="length:100px; width:100px; float:left; background-color:yellow; margin-left:7%;" id="uploadphoto"></td>
                                <td> Patient: <h2>'.$row["firstname"].'</h2></td> 
                            </tr>
                            <tr>
                                <td> Gender: '.$row["gender"].'</td>    
                                <td rowspan="2"> <b> Doctor: '.$doctorname.'</b></td>
                            </tr>
                            <tr>
                                <td>Patient Id: '.$row["patient_id"].'</td>  
                            </tr>
                            <tr>
                                <td> Email: '.$row["phone"].'</td>    
                                <td rowspan="3"><center><b> Appointment: </b><br> Date: '.$appointment_time.'</center></td>
                            </tr>
                            <tr>
                                <td>Phone#: '.$row["kebele"].'</td>
                            </tr>        
                            <tr>
                                <td>Address: '.$row["region"].', '.$row["zone"].', '.$row["woreda"].'</td>
                            </tr>              
                        </table>';
                    }        
                }
                $stmt->close();
                ?>    
            </div>

            <!-- Medicines Section -->
            <div id="medicine-div" style="margin-bottom: 20px;">
                <h2>Medicines</h2>
                <?php
                $sql = "SELECT m.name AS medicine, p.date_prescribed
                        FROM prescriptions p
                        JOIN medicines m ON p.medicine_id = m.medicine_id
                        WHERE p.patient_id = ? AND DATE(p.date_prescribed) = DATE(?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("is", $patientid, $appointment_time);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    echo '<table class="viewprofile-table" style="width:80%;height:auto;">
                        <tr>
                            <th>Medicine</th>
                            <th>Date Prescribed</th>
                        </tr>';
                    while ($row = $result->fetch_assoc()) {
                        echo '<tr>
                            <td>'.$row["medicine"].'</td>
                            <td>'.$row["date_prescribed"].'</td>
                        </tr>';
                    } 
                    echo '</table>';      
                } else {
                    echo "No medicines found for the given patient and date.";
                }
                $stmt->close();
                ?>    
            </div>

            <!-- Medical Tests Section -->
            <div id="test-div" style="margin-bottom: 20px;">
                <h2>Medical Tests</h2>
                <?php
                $sql = "SELECT test_type, test_date
                        FROM lab_tests
                        WHERE patient_id = ? AND DATE(test_date) = DATE(?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("is", $patientid, $appointment_time);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    echo '<table class="viewprofile-table" style="width:80%;height:auto;">
                        <tr>
                            <th>Test Description</th>
                            <th>Date</th>
                        </tr>';
                    while ($row = $result->fetch_assoc()) {
                        echo '<tr>
                            <td>'.$row["test_type"].'</td>
                            <td>'.$row["test_date"].'</td>
                        </tr>';
                    } 
                    echo '</table>';      
                } else {
                    echo "No medical tests found for the given patient and date.";
                }
                $stmt->close();
                ?>    
            </div>

            <!-- Lab Results Section -->
            <div id="result-div" style="margin-bottom: 20px;">
                <h2>Lab Results</h2>
                <?php
                $sql = "SELECT lt.test_type, lr.result, lr.result_date
                        FROM lab_results lr
                        JOIN lab_tests lt ON lr.lab_test_id = lt.lab_test_id
                        WHERE lt.patient_id = ? AND DATE(lt.test_date) = DATE(?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("is", $patientid, $appointment_time);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    echo '<table class="viewprofile-table" style="width:80%;height:auto;">
                        <tr>
                            <th>Test Description</th>
                            <th>Result</th>
                            <th>Result Date</th>
                        </tr>';
                    while ($row = $result->fetch_assoc()) {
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
                $stmt->close();
                ?>    
            </div>

            <!-- Diagnosis Section -->
            <div id="diagnosis-div" style="margin-bottom: 20px;">
                <h2>Diagnosis Description</h2>
                <?php
                $sql = "SELECT diagnosis, diagnosis_date
                        FROM diagnosis
                        WHERE patient_id = ? AND DATE(diagnosis_date) = DATE(?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("is", $patientid, $appointment_time);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    echo '<table class="viewprofile-table" style="width:80%;height:auto;">
                        <tr>
                            <th>Diagnosis</th>
                            <th>Date</th>
                        </tr>';
                    while ($row = $result->fetch_assoc()) {
                        echo '<tr>
                            <td>'.$row["diagnosis"].'</td>
                            <td>'.$row["diagnosis_date"].'</td>
                        </tr>';
                    } 
                    echo '</table>';      
                } else {
                    echo "No diagnosis found for the given patient and date.";
                }
                $stmt->close();
                ?>
            </div>

            <!-- Notes Section -->
            <div id="notes-div" style="margin-bottom: 20px;">
                <h2>Notes</h2>
                <?php
                $sql = "SELECT note, note_date FROM notes
                        WHERE patient_id = ? AND DATE(note_date) = DATE(?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("is", $patientid, $appointment_time);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    echo '<table class="viewprofile-table" style="width:80%;height:auto;">
                        <tr>
                            <th>Notes</th>
                            <th>Date</th>
                        </tr>';
                    while ($row = $result->fetch_assoc()) {
                        echo '<tr>
                            <td>'.$row["note"].'</td>
                            <td>'.$row["note_date"].'</td>
                        </tr>';
                    } 
                    echo '</table>';      
                } else {
                    echo "No notes found for the given patient and date.";
                }
                $stmt->close();
                ?>    
            </div>
        </div>
    </center>

    <!-- Add Medicine Modal -->
    <div id="AddMed" class="add">
        <h1>Add Medicines</h1>
        <button class="close-btn" onclick="closeModal('AddMed')">X</button>
        <form action="savemedicine.php" method="POST" id="medicine-form" onsubmit="return validateMedicineForm()">
            <input type="hidden" id="patient-id-input" name="patient_id" value="<?php echo $_GET['patient_id']; ?>">
            <table style="width:100%;">
                <tr>
                    <td>Search Medicine</td>
                    <td>
                        <input type="text" id="search-medicine" name="search_medicine" onkeyup="searchMedicine()" required>
                    </td>
                </tr>
                <tr>
                    <td>Selected Medicine</td>
                    <td>
                        <input type="text" id="medicine" name="medicine" readonly>
                    </td>
                </tr>
                <tr>
                    <td>Amount Prescribed</td>
                    <td>
                        <input type="number" id="amount-prescribed" name="amount_prescribed" min="1" required>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <input type="submit" id="submit-btn" value="Submit" disabled>
                        <input type="button" value="Clear" onclick="clearMedicineForm()">
                    </td>
                </tr>
            </table>
            <div id="medicine-results" style="max-height:150px; overflow-y:auto;"></div>
        </form>
    </div>

    <!-- Add Test Modal -->
    <div id="AddT" class="add">
        <h1>Add Medical Test</h1>
        <button class="close-btn" onclick="closeModal('AddT')">X</button>
        <form action="savepatienttest.php" method="POST" onsubmit="return validateTestForm()">
            <textarea id="labtest" name="labtest" placeholder="Enter test description" required></textarea>
            <button type="submit">Add</button>
        </form>
        <div class="error" id="test-error"></div>
    </div>

    <!-- Add Symptoms Modal -->
    <div id="AddS" class="add">
        <h1>Add Symptoms</h1>
        <button class="close-btn" onclick="closeModal('AddS')">X</button>
        <form action="savesymptom.php" method="POST" id="sym-form" onsubmit="return validateSymptomsForm()">
            <input type="hidden" id="patient-id-input-symptom" name="patient_id" value="<?php echo $_GET['patient_id']; ?>">
            <input type="text" id="sym" name="sym" placeholder="Enter symptoms" required>
            <button type="submit">Add</button>
        </form>
        <div class="error" id="symptoms-error"></div>
    </div>

    <!-- Add Note Modal -->
    <div id="AddN" class="add">
        <h1>Add Note</h1>
        <button class="close-btn" onclick="closeModal('AddN')">X</button>
        <form action="savenote.php" method="POST" id="note-form" onsubmit="return validateNoteForm()">
            <textarea id="Note-text" name="Note-text" placeholder="Write your note here..." required></textarea>
            <button type="submit">Add</button>
        </form>
        <div class="error" id="note-error"></div>
    </div>
</div>

<!-- Footer -->
<?php include '../top_side_footer/footer.php'; ?>

<script>
function searchMedicine() {
        var searchText = document.getElementById('search-medicine').value;
        if (searchText !== '') {
            var xmlhttp = new XMLHttpRequest();
            xmlhttp.onreadystatechange = function() {
                if (this.readyState == 4 && this.status == 200) {
                    document.getElementById("medicine-results").innerHTML = this.responseText;
                }
            };
            xmlhttp.open("GET", "search_medicine.php?query=" + searchText, true);
            xmlhttp.send();
        } else {
            document.getElementById("medicine-results").innerHTML = '';
        }
    }
    
    
    function selectMedicine(name) {
        document.getElementById('medicine').value = name;
        document.getElementById('submit-btn').disabled = false;
        document.getElementById("medicine-results").innerHTML = ''; // Clear the results
    }
    
    function validateMedicineForm() {
        var medicine = document.getElementById('medicine').value;
        var amount = document.getElementById('amount-prescribed').value;

        if (medicine === '') {
            alert("Please select a medicine.");
            return false;
        }

        if (amount === '' || amount <= 0) {
            alert("Please enter a valid amount of medicine.");
            return false;
        }

        return true;
    }

    function validateTestForm() {
        var labtest = document.getElementById('labtest').value;
        if (labtest.trim() === '') {
            document.getElementById('test-error').innerText = "Please enter a test description.";
            return false;
        }
        return true;
    }

    function validateSymptomsForm() {
        var symptoms = document.getElementById('sym').value;
        if (symptoms.trim() === '') {
            document.getElementById('symptoms-error').innerText = "Please enter symptoms.";
            return false;
        }
        return true;
    }

    function validateNoteForm() {
        var note = document.getElementById('Note-text').value;
        if (note.trim() === '') {
            document.getElementById('note-error').innerText = "Please write a note.";
            return false;
        }
        return true;
    }

    function clearMedicineForm() {
        document.getElementById('medicine-form').reset();
        document.getElementById('submit-btn').disabled = true;
        document.getElementById("medicine-results").innerHTML = '';
    }

    function addMedicine() {
        clearMedicineForm();
        document.getElementById('AddMed').style.display = 'block';
    }

    function addTest() {
        document.getElementById('AddT').style.display = 'block';
    }

    function addSymptoms() {
        document.getElementById('sym-form').reset();
        document.getElementById('AddS').style.display = 'block';
    }

    function addNote() {
        document.getElementById('note-form').reset();
        document.getElementById('AddN').style.display = 'block';
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    
    
    // JavaScript to clear success and error messages after 3 seconds
        window.addEventListener('load', function() {
            const message = document.querySelector('.message');
            if (message) {
                setTimeout(() => {
                    message.style.display = 'none';
                }, 3000);
            }
        });
</script>

    <?php include '../top_side_footer/footer.php'; ?>
    <script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="../bootstrap/dist/umd/popper.min.js"></script>
    <script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="../hms_js/doctor.js"></script>

</body>
</html>

<?php
// 1. Connect to the database
$connection = new mysqli("localhost", "root", "", "finalproject17");

if ($connection->connect_error) {
    die("Connection failed: " . $connection->connect_error);
}
session_start();
$doctor_id = $_SESSION['user_id'];
// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $connection->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];

// 2. Get the patient ID from the URL query parameter
$patient_id = $_GET['patient_id'];

// 3. Fetch and group all records by date for the specific patient
$query = "
    SELECT 
        patients.firstname AS patient_firstname, patients.lastname AS patient_lastname, 
        patients.gender, patients.age, patients.phone,
        IF(beds.bed_number IS NOT NULL, 'Inpatient', 'Outpatient') AS status,
        beds.bed_number, rooms.room_number,
        GROUP_CONCAT(DISTINCT diagnosis.diagnosis SEPARATOR '|') AS diagnoses,
        diagnosis.diagnosis_date,
        GROUP_CONCAT(DISTINCT CONCAT(doctors.firstname, ' ', doctors.lastname) SEPARATOR '|') AS doctors,
        GROUP_CONCAT(DISTINCT lab_tests.test_type SEPARATOR '|') AS test_types,
        GROUP_CONCAT(DISTINCT lab_tests.test_price SEPARATOR '|') AS test_prices,
        lab_tests.test_date,
        GROUP_CONCAT(DISTINCT CONCAT(lab_technicians.firstname, ' ', lab_technicians.lastname) SEPARATOR '|') AS lab_technicians,
        GROUP_CONCAT(DISTINCT medicines.name SEPARATOR '|') AS medicines,
        GROUP_CONCAT(DISTINCT prescriptions.medicine_price SEPARATOR '|') AS medicine_prices,
        GROUP_CONCAT(DISTINCT CONCAT(pharmacists.firstname, ' ', pharmacists.lastname) SEPARATOR '|') AS pharmacists,
        GROUP_CONCAT(DISTINCT CONCAT(accountants.firstname, ' ', accountants.lastname) SEPARATOR '|') AS prescription_accountants,
        GROUP_CONCAT(DISTINCT CONCAT(lab_test_accountants.firstname, ' ', lab_test_accountants.lastname) SEPARATOR '|') AS lab_test_accountants
    FROM 
        patients
    LEFT JOIN patient_beds ON patients.patient_id = patient_beds.patient_id
    LEFT JOIN beds ON patient_beds.bed_id = beds.bed_id
    LEFT JOIN rooms ON beds.room_id = rooms.room_id
    LEFT JOIN diagnosis ON patients.patient_id = diagnosis.patient_id
    LEFT JOIN users AS doctors ON diagnosis.doctor_id = doctors.user_id
    LEFT JOIN lab_tests ON patients.patient_id = lab_tests.patient_id
    LEFT JOIN users AS lab_technicians ON lab_tests.lab_technician_id = lab_technicians.user_id
    LEFT JOIN prescriptions ON patients.patient_id = prescriptions.patient_id
    LEFT JOIN medicines ON prescriptions.medicine_id = medicines.medicine_id
    LEFT JOIN users AS pharmacists ON prescriptions.pharmacist_id = pharmacists.user_id
    LEFT JOIN users AS accountants ON prescriptions.accountant_id = accountants.user_id
    LEFT JOIN users AS lab_test_accountants ON lab_tests.accountant_id = lab_test_accountants.user_id
    
    WHERE patients.patient_id = $patient_id
    GROUP BY diagnosis.diagnosis_date, lab_tests.test_date
    ORDER BY diagnosis.diagnosis_date ASC, lab_tests.test_date ASC
";

$result = $connection->query($query);

if ($result->num_rows > 0) {
    $patient_data = [];
    while ($row = $result->fetch_assoc()) {
        $patient_data[] = $row;
    }
} else {
    echo "No details found for this patient.";
    exit;
}

// Close the database connection
$connection->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Details</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <style>
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid black; padding: 8px; text-align: left; vertical-align: top; }
        th { background-color: #f2f2f2; }
        .btn { padding: 10px 15px; margin: 5px; background-color: #007BFF; color: white; border: none; cursor: pointer; }
        .btn:hover { background-color: #0056b3; }
    </style>
</head>
<body>
    <!-- Top Bar -->
    <?php include 'topbar.php'; ?>

    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div id="mainContent" class="main-content">
        <div class="container-fluid">
            <h1 class="mb-4">Patient Details for <?php echo htmlspecialchars($patient_data[0]['patient_firstname'] . ' ' . htmlspecialchars($patient_data[0]['patient_lastname'])); ?></h1>

            <table>
                <tr>
                    <th>Date</th>
                    <th>Diagnoses</th>
                    <th>Doctors</th>
                    <th>Test Types</th>
                    <th>Test Prices</th>
                    <th>Lab Technicians</th>
                    <th>Medicines</th>
                    <th>Medicine Prices</th>
                    <th>Pharmacists</th>
                    <th>Prescription Accountants</th>
                    <th>Lab Test Accountants</th>
                </tr>

                <?php
                foreach ($patient_data as $row) {
                    // Determine the date to show, preferring diagnosis date if available
                    $date = $row['diagnosis_date'] ? $row['diagnosis_date'] : $row['test_date'];
                    echo "<tr>
                        <td>" . htmlspecialchars($date) . "</td>";

                    // Columns to display
                    $columns = ['diagnoses', 'doctors', 'test_types', 'test_prices', 'lab_technicians', 'medicines', 'medicine_prices', 'pharmacists', 'prescription_accountants', 'lab_test_accountants'];

                    foreach ($columns as $column) {
                        echo "<td>";

                        // Check if the column key exists in the row before using it
                        if (isset($row[$column]) && !empty($row[$column])) {
                            $items = explode('|', $row[$column]);
                            foreach ($items as $item) {
                                echo "<span>" . htmlspecialchars($item) . "</span><br>";
                            }
                        } else {
                            echo "<span>N/A</span>"; // Display 'N/A' if the key does not exist or is empty
                        }

                        echo "</td>";
                    }

                    echo "</tr>";
                }
                ?>

            </table>

            <a href="patient_report.php" class="btn">Back to Report</a>
        </div>
    </div>

    <!-- Footer -->
    <?php include ('../top_side_footer/footer.php'); ?>

    <!-- Bootstrap JS, jQuery -->
    <script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="../bootstrap/dist/umd/popper.min.js"></script>
    <script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <!-- Custom JavaScript -->
    <script src="../hms_hs/doctor.js"></script>
</body>
</html>

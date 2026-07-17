<?php
// 1. Connect to the database
include('../db.php');
session_start();

// Ensure that the session is started and user_id is set
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

$doctor_id = $_SESSION['user_id'];

// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];

// 2. Fetch data related to lab tests and prescriptions with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = isset($_GET['limit']) ? (int)$_GET['limit'] : 10; // Default 10 per page
$start_from = ($page - 1) * $records_per_page;

// Adjust the SQL query for pagination
$query = "
SELECT 
    patients.patient_id, patients.firstname, patients.lastname,
    lab_tests.test_type, lab_tests.test_price, lab_tests.test_date,
    prescriptions.medicine_id, medicines.name AS medicine_name, prescriptions.medicine_price
FROM 
    lab_tests
JOIN patients ON lab_tests.patient_id = patients.patient_id
LEFT JOIN prescriptions ON prescriptions.patient_id = patients.patient_id
LEFT JOIN medicines ON prescriptions.medicine_id = medicines.medicine_id
WHERE 
    (lab_tests.submitted = 1 AND lab_tests.payment_status = 1) 
    OR 
    (prescriptions.submitted = 1 AND prescriptions.payment_status = 1)
ORDER BY patients.lastname ASC, lab_tests.test_date DESC
LIMIT ?, ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $start_from, $records_per_page);
$stmt->execute();
$result = $stmt->get_result();

// 3. Group the data by patient
$patients = [];
while ($row = $result->fetch_assoc()) {
    $patient_id = $row['patient_id'];
    if (!isset($patients[$patient_id])) {
        $patients[$patient_id] = [
            'name' => $row['firstname'] . " " . $row['lastname'],
            'records' => []
        ];
    }
    $patients[$patient_id]['records'][] = $row;
}

// Calculate the total number of records to disable the "Next" button if needed
$next_page_query = "
SELECT COUNT(*) AS total FROM lab_tests
JOIN patients ON lab_tests.patient_id = patients.patient_id
LEFT JOIN prescriptions ON prescriptions.patient_id = patients.patient_id
LEFT JOIN medicines ON prescriptions.medicine_id = medicines.medicine_id
WHERE 
    (lab_tests.submitted = 1 AND lab_tests.payment_status = 1) 
    OR 
    (prescriptions.submitted = 1 AND prescriptions.payment_status = 1)
";
$total_results = $conn->query($next_page_query)->fetch_assoc()['total'];
$total_pages = ceil($total_results / $records_per_page);

// 4. Calculate the total prices (today, weekly, monthly, yearly)
function calculateTotalPrice($conn, $labDateCondition, $prescriptionDateCondition) {
    // Calculate lab test totals based on date condition
    $labQuery = "SELECT SUM(test_price) AS total FROM lab_tests WHERE " . $labDateCondition;
    $labResult = $conn->query($labQuery)->fetch_assoc()['total'];

    // Calculate prescription totals based on date condition
    $medQuery = "SELECT SUM(medicine_price) AS total FROM prescriptions WHERE " . $prescriptionDateCondition;
    $medResult = $conn->query($medQuery)->fetch_assoc()['total'];

    // Return combined total or 0 if any result is null
    return ($labResult ?: 0) + ($medResult ?: 0);
}

// Date-based conditions
$totalToday = calculateTotalPrice(
    $conn, 
    "DATE(test_date) = CURDATE()", 
    "DATE(date_prescribed) = CURDATE()"
);

$totalWeek = calculateTotalPrice(
    $conn, 
    "YEARWEEK(test_date, 1) = YEARWEEK(CURDATE(), 1)", 
    "YEARWEEK(date_prescribed, 1) = YEARWEEK(CURDATE(), 1)"
);

$totalMonth = calculateTotalPrice(
    $conn, 
    "YEAR(test_date) = YEAR(CURDATE()) AND MONTH(test_date) = MONTH(CURDATE())", 
    "YEAR(date_prescribed) = YEAR(CURDATE()) AND MONTH(date_prescribed) = MONTH(CURDATE())"
);

$totalYear = calculateTotalPrice(
    $conn, 
    "YEAR(test_date) = YEAR(CURDATE())", 
    "YEAR(date_prescribed) = YEAR(CURDATE())"
);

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
        /* Custom styles for the table */
        .table {
            background-color: white;
        }
        .total-box {
            color: white;
            padding: 15px;
            border-radius: 5px;
            text-align: center;
        }
        .box-today {
            background-color: #4CAF50; /* Green */
        }
        .box-week {
            background-color: #2196F3; /* Blue */
        }
        .box-month {
            background-color: #ff9800; /* Orange */
        }
        .box-year {
            background-color: #f44336; /* Red */
        }
    </style>
</head>
<body>

<!-- header -->
<?php include 'topbar.php'; ?>
<!-- sidebar -->
<?php include 'sidebar.php'; ?>

<!-- main content -->
<div id="mainContent" class="main-content">
    <h1>Payment Report</h1>

    <!-- Total Prices in Colorful Boxes -->
    <div class="row mb-3">
        <div class="col-md-3">
            <div class="total-box box-today">
                <h5>Today</h5>
                <p><?php echo $totalToday; ?></p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="total-box box-week">
                <h5>This Week</h5>
                <p><?php echo $totalWeek; ?></p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="total-box box-month">
                <h5>This Month</h5>
                <p><?php echo $totalMonth; ?></p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="total-box box-year">
                <h5>This Year</h5>
                <p><?php echo $totalYear; ?></p>
            </div>
        </div>
    </div>

    <!-- Print and Search Bar with Records per Page -->
    <div class="d-flex justify-content-between mb-3">
        <div>
            <button onclick="printTable()" class="btn btn-primary mb-3">Print</button>
            <label for="recordsPerPage">Records per page:</label>
            <select id="recordsPerPage" onchange="changeLimit()" class="form-control d-inline-block w-auto">
                <option value="5" <?php if ($records_per_page == 5) echo 'selected'; ?>>5</option>
                <option value="10" <?php if ($records_per_page == 10) echo 'selected'; ?>>10</option>
                <option value="25" <?php if ($records_per_page == 25) echo 'selected'; ?>>25</option>
                <option value="50" <?php if ($records_per_page == 50) echo 'selected'; ?>>50</option>
                <option value="100" <?php if ($records_per_page == 100) echo 'selected'; ?>>100</option>
            </select>
        </div>
        <div class="d-flex">
            <select id="searchType" class="form-control">
                <option value="name">First Name</option>
                <option value="id">Patient ID</option>
            </select>
            <input type="text" id="searchBar" placeholder="Search..." class="form-control ml-2">
        </div>
    </div>

    <!-- Table with pagination -->
    <div id="printableTable">
        <table class="table table-striped table-hover table-bordered" id="paymentTable">
            <thead class="thead-dark">
                <tr>
                    <th>Patient Name</th>
                    <th>Test Type</th>
                    <th>Test Price</th>
                    <th>Medicine</th>
                    <th>Medicine Price</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($patients as $patient_id => $patient) { ?>
                    <?php 
                    $rowspan = count($patient['records']); 
                    $first_row = true;
                    foreach ($patient['records'] as $record) { ?>
                        <tr>
                            <?php if ($first_row) { ?>
                                <td rowspan="<?php echo $rowspan; ?>" data-patient-id="<?php echo $patient_id; ?>">
                                    <?php echo $patient['name']; ?>
                                </td>
                            <?php $first_row = false; } ?>
                            <td><?php echo $record['test_type']; ?></td>
                            <td><?php echo $record['test_price']; ?></td>
                            <td><?php echo $record['medicine_name']; ?></td>
                            <td><?php echo $record['medicine_price']; ?></td>
                            <td><?php echo $record['test_date']; ?></td>
                        </tr>
                    <?php } ?>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination Controls at the Bottom -->
    <nav aria-label="Page navigation">
        <ul class="pagination justify-content-center">
            <li class="page-item <?php if ($page <= 1) echo 'disabled'; ?>">
                <a class="page-link" href="?page=1&limit=<?php echo $records_per_page; ?>">First</a>
            </li>
            <li class="page-item <?php if ($page <= 1) echo 'disabled'; ?>">
                <a class="page-link" href="?page=<?php echo $page - 1; ?>&limit=<?php echo $records_per_page; ?>">Previous</a>
            </li>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php if ($page == $i) echo 'active'; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>&limit=<?php echo $records_per_page; ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?php if ($page >= $total_pages) echo 'disabled'; ?>">
                <a class="page-link" href="?page=<?php echo $page + 1; ?>&limit=<?php echo $records_per_page; ?>">Next</a>
            </li>
            <li class="page-item <?php if ($page >= $total_pages) echo 'disabled'; ?>">
                <a class="page-link" href="?page=<?php echo $total_pages; ?>&limit=<?php echo $records_per_page; ?>">Last</a>
            </li>
        </ul>
    </nav>
</div>

<!-- footer -->
<?php include '../top_side_footer/footer.php'; ?>

<script>
function printTable() {
    // Only print the table
    const printContent = document.getElementById('printableTable').innerHTML;
    const originalContent = document.body.innerHTML;
    document.body.innerHTML = printContent;
    window.print();
    document.body.innerHTML = originalContent;
}

document.getElementById('searchBar').addEventListener('keyup', function() {
    let input = this.value.toLowerCase();
    let searchType = document.getElementById('searchType').value;
    let rows = document.querySelectorAll('#paymentTable tbody tr');

    rows.forEach(row => {
        let text;
        if (searchType === 'name') {
            text = row.cells[0].textContent.toLowerCase();
        } else if (searchType === 'id') {
            text = row.cells[0].getAttribute('data-patient-id').toLowerCase();
        }
        row.style.display = text.includes(input) ? '' : 'none';
    });
});

function changeLimit() {
    let limit = document.getElementById('recordsPerPage').value;
    window.location.href = `?page=1&limit=${limit}`;
}
</script>

</body>
</html>

<?php
$conn->close();
?>

<?php
// 1. Connect to the database
$connection = new mysqli("localhost", "root", "", "finalproject17");

if ($connection->connect_error) {
    die("Connection failed: " . $connection->connect_error);
}

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}
$doctor_id = $_SESSION['user_id'];

// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $connection->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];

// Pagination and search parameters
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$rowsPerPage = isset($_GET['rowsPerPage']) ? (int)$_GET['rowsPerPage'] : 5;
$searchTerm = isset($_GET['search']) ? $_GET['search'] : '';
$offset = ($page - 1) * $rowsPerPage;

// Filter reports by date range
$reportType = isset($_GET['reportType']) ? $_GET['reportType'] : 'today';
switch ($reportType) {
    case 'weekly':
        $condition = "WEEK(patients.registration_date) = WEEK(CURDATE())";
        break;
    case 'monthly':
        $condition = "MONTH(patients.registration_date) = MONTH(CURDATE())";
        break;
    case 'yearly':
        $condition = "YEAR(patients.registration_date) = YEAR(CURDATE())";
        break;
    case 'today':
    default:
        $condition = "DATE(patients.registration_date) = CURDATE()";
        break;
}

// Append search condition if searchTerm is present
if ($searchTerm) {
    $condition .= " AND (patients.firstname LIKE '%$searchTerm%' OR patients.lastname LIKE '%$searchTerm%')";
}

// Total row count query
function getTotalRows($connection, $condition) {
    $sql = "SELECT COUNT(DISTINCT patients.patient_id) as total FROM patients WHERE $condition";
    $result = $connection->query($sql);
    $row = $result->fetch_assoc();
    return $row['total'];
}

// Get the total number of rows for the current filter
$totalRows = getTotalRows($connection, $condition);

// Query for reports with pagination and search functionality
function getReportQuery($condition, $rowsPerPage, $offset) {
    return "
        SELECT 
            patients.patient_id, 
            patients.firstname AS patient_firstname, 
            patients.lastname AS patient_lastname, 
            patients.gender, 
            patients.age, 
            IF(beds.bed_number IS NOT NULL, 'Inpatient', 'Outpatient') AS status
        FROM 
            patients
        LEFT JOIN patient_beds ON patients.patient_id = patient_beds.patient_id
        LEFT JOIN beds ON patient_beds.bed_id = beds.bed_id
        WHERE $condition
        GROUP BY patients.patient_id
        ORDER BY patients.registration_date DESC
        LIMIT $rowsPerPage OFFSET $offset
    ";
}

$report_result = $connection->query(getReportQuery($condition, $rowsPerPage, $offset));

// Function to generate the report table
function generateReportTable($result) {
    echo "<table>";
    echo "<tr>
             <th>Patient Id</th>
            <th>Patient Name</th>
            <th>Status</th>
            <th>Gender</th>
            <th>Age</th>
            <th>Action</th>
        </tr>";

    while ($row = $result->fetch_assoc()) {
        echo "<tr>
                <td>{$row['patient_id']}</td>
                <td>{$row['patient_firstname']} {$row['patient_lastname']}</td>
                <td>{$row['status']}</td>
                <td>{$row['gender']}</td>
                <td>{$row['age']}</td>
                <td><a href='patient_details.php?patient_id={$row['patient_id']}' class='btn'>Details</a></td>
            </tr>";
    }

    echo "</table>";
}

// Pagination logic
function generatePagination($totalRows, $rowsPerPage, $page) {
    $totalPages = ceil($totalRows / $rowsPerPage);

    echo '<div id="paginationControls">';
    if ($page > 1) {
        echo '<button onclick="changePage(' . ($page - 1) . ')">Previous</button>';
    }

    for ($i = 1; $i <= $totalPages; $i++) {
        echo '<button onclick="changePage(' . $i . ')">' . $i . '</button>';
    }

    if ($page < $totalPages) {
        echo '<button onclick="changePage(' . ($page + 1) . ')">Next</button>';
    }
    echo '</div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprehensive Patient Report</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <style>
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 20px; 
            box-shadow: 0 0 10px rgba(0,0,0,0.1); 
        }
        th, td { 
            border: 1px solid #ddd; 
            padding: 8px; 
            text-align: left; 
        }
        th { 
            background-color: #007BFF; 
            color: white; 
        }
        tr:nth-child(even) { 
            background-color: #f2f2f2; 
        }
        tr:hover { 
            background-color: #ddd; 
        }
        h2 { 
            margin-top: 40px; 
        }
        .btn { 
            padding: 10px 15px; 
            margin: 5px; 
            background-color: #007BFF; 
            color: white; 
            border: none; 
            cursor: pointer; 
        }
        .btn:hover { 
            background-color: #0056b3; 
        }
        
        /* Pagination buttons */
        #paginationControls {
            margin: 20px 0;
            display: flex;
            justify-content: center;
        }
        #paginationControls button {
            margin: 0 5px;
            padding: 10px 20px;
            border: none;
            background-color: #007BFF;
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }
        #paginationControls button:hover {
            background-color: #0056b3;
        }
        #paginationControls button:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }

        /* Search and filter section */
        .filter-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .filter-section input {
            padding: 10px;
            width: 250px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .filter-section select {
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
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
            <h1 class="mb-4">Patient Report</h1>

            <!-- Buttons to toggle different sections -->
            <div>
                <button class="btn" onclick="toggleSection('todaySection', 'today')">Today's Report</button>
                <button class="btn" onclick="toggleSection('weeklySection', 'weekly')">Weekly Report</button>
                <button class="btn" onclick="toggleSection('monthlySection', 'monthly')">Monthly Report</button>
                <button class="btn" onclick="toggleSection('yearlySection', 'yearly')">Yearly Report</button>
            </div>

            <!-- Filter and Search Section -->
            <div class="filter-section">
                <!-- Row Filter -->
                <div>
                    <label for="rowsPerPage">Show:</label>
                    <select id="rowsPerPage" onchange="updateTable()">
                        <option value="5" <?= $rowsPerPage == 5 ? 'selected' : '' ?>>5</option>
                        <option value="10" <?= $rowsPerPage == 10 ? 'selected' : '' ?>>10</option>
                        <option value="25" <?= $rowsPerPage == 25 ? 'selected' : '' ?>>25</option>
                        <option value="50" <?= $rowsPerPage == 50 ? 'selected' : '' ?>>50</option>
                        <option value="100" <?= $rowsPerPage == 100 ? 'selected' : '' ?>>100</option>
                    </select> rows per page.
                </div>

                <!-- Search Bar -->
                <div>
                    <input type="text" id="searchBar" placeholder="Search by patient name..." onkeyup="updateTable()" value="<?= $searchTerm ?>">
                </div>
            </div>

            <!-- Report Section -->
            <div id="reportSection">
                <h2>Report</h2>
                <?php generateReportTable($report_result); ?>
                <?php generatePagination($totalRows, $rowsPerPage, $page); ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include ('../top_side_footer/footer.php'); ?>

    <!-- Bootstrap JS, jQuery -->
    <script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="../bootstrap/dist/umd/popper.min.js"></script>
    <script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <script>
        function toggleSection(sectionId, reportType) {
            const rowsPerPage = document.getElementById('rowsPerPage').value;
            const searchTerm = document.getElementById('searchBar').value;
            const url = `?reportType=${reportType}&rowsPerPage=${rowsPerPage}&search=${searchTerm}`;
            window.location.href = url; // Redirect with parameters
        }

        function updateTable() {
            const rowsPerPage = document.getElementById('rowsPerPage').value;
            const searchTerm = document.getElementById('searchBar').value;
            const reportType = '<?= $reportType ?>'; // Keep the current report type
            const url = `?reportType=${reportType}&rowsPerPage=${rowsPerPage}&search=${searchTerm}`;
            window.location.href = url; // Redirect with updated parameters
        }

        function changePage(page) {
            const rowsPerPage = document.getElementById('rowsPerPage').value;
            const searchTerm = document.getElementById('searchBar').value;
            const reportType = '<?= $reportType ?>';
            const url = `?page=${page}&reportType=${reportType}&rowsPerPage=${rowsPerPage}&search=${searchTerm}`;
            window.location.href = url; // Redirect to new page
        }
    </script>
</body>
</html>

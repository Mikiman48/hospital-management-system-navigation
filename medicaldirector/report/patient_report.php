<?php
include '../../db.php';
session_start();
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}



$doctor_id = $_SESSION['user_id'];
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];

// Sorting and filtering logic
$sortColumn = isset($_GET['sort']) ? $_GET['sort'] : 'patient_id';
$sortOrder = isset($_GET['order']) ? $_GET['order'] : 'ASC';
$genderFilter = isset($_GET['gender']) ? $_GET['gender'] : '';
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Validate sort column and order
$validSortColumns = ['patient_id', 'firstname', 'middlename', 'lastname', 'gender', 'phone', 'region', 'kebele'];
if (!in_array($sortColumn, $validSortColumns)) {
    $sortColumn = 'patient_id';
}
$sortOrder = $sortOrder === 'DESC' ? 'DESC' : 'ASC';

// Build SQL query with sorting and filtering
$sql = "SELECT * FROM patients WHERE 1=1";
if (!empty($genderFilter)) {
    $sql .= " AND gender = ?";
}
if (!empty($startDate) && !empty($endDate)) {
    $sql .= " AND registration_date BETWEEN ? AND ?";
}
$sql .= " ORDER BY $sortColumn $sortOrder";

$stmt = $conn->prepare($sql);

$types = '';
$params = [];
if (!empty($genderFilter)) {
    $types .= 's';
    $params[] = $genderFilter;
}
if (!empty($startDate) && !empty($endDate)) {
    $types .= 'ss';
    $params[] = $startDate;
    $params[] = $endDate;
}
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Count total number of patients
$totalPatients = $result->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical director Dashboard</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    
	 <link rel="stylesheet" href="../../Font-Awesome-5.15.4/css/all.min.css">
  <link rel="stylesheet" href="../../hms_css/sidebar_topbar_footer.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: white;
        }
        .main-content {
            margin-left: 200px;
            padding: 20px;
            padding-top: 80px;
            background: #f4f4f4;
        }
        .card-header {
            background-color: #007bff;
            color: white;
        }
        table th, table td {
            text-align: center;
        }
        table th {
            background-color: #007bff;
            color: white;
        }
    </style>
</head>
<body>

<!-- Topbar -->
<?php include '../../top_side_footer/topbar.php'; ?>

<!-- Sidebar -->
<?php include '../sidebar.php'; ?>

<!-- Main Content -->
<div id="mainContent" class="main-content">
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">
                <!-- Patient Report Section -->
                <div id="patient-report-div" class="card mb-4">
                    <div class="card-header">
                        <h4>Patient Report</h4>
                    </div>
                    <div class="card-body">
                        <h5>Total Number of Patients: <?php echo $totalPatients; ?></h5>

                        <!-- Filtering and Sorting Form -->
                        <form method="get" action="">
                            <div class="form-row">
                                <div class="form-group col-md-3">
                                    <label for="sort">Sort By:</label>
                                    <select id="sort" name="sort" class="form-control">
                                        <option value="patient_id" <?php if ($sortColumn == 'patient_id') echo 'selected'; ?>>Patient ID</option>
                                        <option value="firstname" <?php if ($sortColumn == 'firstname') echo 'selected'; ?>>First Name</option>
                                        <option value="middlename" <?php if ($sortColumn == 'middlename') echo 'selected'; ?>>Middle Name</option>
                                        <option value="lastname" <?php if ($sortColumn == 'lastname') echo 'selected'; ?>>Last Name</option>
                                        <option value="gender" <?php if ($sortColumn == 'gender') echo 'selected'; ?>>Gender</option>
                                        <option value="phone" <?php if ($sortColumn == 'phone') echo 'selected'; ?>>Phone</option>
                                        <option value="region" <?php if ($sortColumn == 'region') echo 'selected'; ?>>Region</option>
                                        <option value="kebele" <?php if ($sortColumn == 'kebele') echo 'selected'; ?>>Kebele</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-3">
                                    <label for="order">Order:</label>
                                    <select id="order" name="order" class="form-control">
                                        <option value="ASC" <?php if ($sortOrder == 'ASC') echo 'selected'; ?>>Ascending</option>
                                        <option value="DESC" <?php if ($sortOrder == 'DESC') echo 'selected'; ?>>Descending</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-3">
                                    <label for="gender">Gender:</label>
                                    <select id="gender" name="gender" class="form-control">
                                        <option value="">All</option>
                                        <option value="Male" <?php if ($genderFilter == 'Male') echo 'selected'; ?>>Male</option>
                                        <option value="Female" <?php if ($genderFilter == 'Female') echo 'selected'; ?>>Female</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-3">
                                    <label for="start_date">Start Date:</label>
                                    <input type="date" id="start_date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($startDate); ?>">
                                </div>
                                <div class="form-group col-md-3">
                                    <label for="end_date">End Date:</label>
                                    <input type="date" id="end_date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($endDate); ?>">
                                </div>
                                <div class="form-group col-md-3">
                                    <button type="submit" class="btn btn-primary mt-4">Apply Filters</button>
                                </div>
                            </div>
                        </form>

                        <?php
                        if ($result->num_rows > 0) {
                            echo '<table class="table table-bordered table-striped mt-4">
                                    <thead>
                                        <tr>
                                            <th>Patient ID</th>
                                            <th>First Name</th>
                                            <th>Middle Name</th>
                                            <th>Last Name</th>
                                            <th>Gender</th>
                                            <th>Phone</th>
                                            <th>Region</th>
                                            <th>Kebele</th>
                                        </tr>
                                    </thead>
                                    <tbody>';
                            while ($row = $result->fetch_assoc()) {
                                echo '<tr>
                                        <td>' . htmlspecialchars($row["patient_id"], ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars($row["firstname"], ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars($row["middlename"], ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars($row["lastname"], ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars($row["gender"], ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars($row["phone"], ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars($row["region"], ENT_QUOTES, 'UTF-8') . '</td>
                                        <td>' . htmlspecialchars($row["kebele"], ENT_QUOTES, 'UTF-8') . '</td>
                                    </tr>';
                            }
                            echo '</tbody>
                                </table>';
                        } else {
                            echo '<p>No patients found.</p>';
                        }
                        $conn->close();
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<?php include '../../top_side_footer/footer.php'; ?>

<<script src="../../bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="../../bootstrap/dist/umd/popper.min.js"></script>
    <script src="../../bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>

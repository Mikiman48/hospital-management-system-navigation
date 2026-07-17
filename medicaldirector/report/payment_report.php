<?php
include('../db.php');
session_start();

// Get accountant ID from session
$accountant_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

if ($accountant_id === null) {
    die("Accountant ID not found in session.");
}

// Fetch the accountant's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $accountant_id);
$stmt->execute();
$results = $stmt->get_result();
$doctor = $results->fetch_assoc();

if (!$doctor) {
    die("No user found for this accountant ID.");
}

$doctor_firstname = $doctor['firstname'];

// Sorting and filtering logic
$sortColumn = isset($_GET['sort']) ? $_GET['sort'] : 'date_prescribed';
$sortOrder = isset($_GET['order']) ? $_GET['order'] : 'DESC';
$dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Validate sort column and order
$validSortColumns = ['date_prescribed', 'name', 'medicine_price'];
if (!in_array($sortColumn, $validSortColumns)) {
    $sortColumn = 'date_prescribed';
}
$sortOrder = $sortOrder === 'DESC' ? 'DESC' : 'ASC';

// Build SQL query with sorting and filtering
$sql = "SELECT  ps.*, p.*, m.*,d.*
        FROM prescriptions ps
        JOIN patients p ON ps.patient_id = p.patient_id
        JOIN users d ON ps.doctor_id = d.user_id
        JOIN medicines m ON ps.medicine_id = m.medicine_id
        WHERE 1=1";

if (!empty($dateFrom) && !empty($dateTo)) {
    $sql .= " AND ps.date_prescribed BETWEEN ? AND ?";
}
$sql .= " ORDER BY $sortColumn $sortOrder";

$stmt = $conn->prepare($sql);

$types = '';
$params = [];
if (!empty($dateFrom) && !empty($dateTo)) {
    $types .= 'ss';
    $params[] = $dateFrom;
    $params[] = $dateTo;
}
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Calculate total patients and total medicine price
$totalPatients = 0;
$totalMedicinePrice = 0;
while ($row = $result->fetch_assoc()) {
    $totalPatients++;
    $totalMedicinePrice += $row['medicine_price'];
}

// Fetch the result again to display
$result->data_seek(0);
?>

<!DOCTYPE html>
<html lang="en"> 
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Report</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<!-- topbar -->
<?php include '../top_side_footer/topbar.php'; ?>
<!-- end of topbar -->

<!-- sidebar -->
<?php include 'sidebar.php'; ?>
<!-- end of sidebar -->

<!-- start of main area -->
<div id="mainContent" class="main-content">
    <h3>Pharmacy Payment Report</h3>
    <div id="message" style="display:none;" class="alert"></div>

    <!-- Filtering and Sorting Form -->
    <form method="get" action="">
        <div class="form-row">
            <div class="form-group col-md-3">
                <label for="sort">Sort By:</label>
                <select id="sort" name="sort" class="form-control">
                    <option value="date_prescribed" <?php if ($sortColumn == 'date_prescribed') echo 'selected'; ?>>Date Prescribed</option>
                    <option value="medicine_name" <?php if ($sortColumn == 'medicine_name') echo 'selected'; ?>>Medicine Name</option>
                    <option value="medicine_price" <?php if ($sortColumn == 'medicine_price') echo 'selected'; ?>>Medicine Price</option>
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
                <label for="date_from">Date From:</label>
                <input type="date" id="date_from" name="date_from" class="form-control" value="<?php echo htmlspecialchars($dateFrom); ?>">
            </div>
            <div class="form-group col-md-3">
                <label for="date_to">Date To:</label>
                <input type="date" id="date_to" name="date_to" class="form-control" value="<?php echo htmlspecialchars($dateTo); ?>">
            </div>
            <div class="form-group col-md-3">
                <button type="submit" class="btn btn-primary mt-4">Apply Filters</button>
            </div>
        </div>
    </form>

    <!-- Pie Chart -->
    <div class="container mt-5">
        <canvas id="myPieChart"></canvas>
    </div>

    <?php if ($result->num_rows > 0): ?>
        <p>Total Number of Patients: <?php echo $totalPatients; ?></p>
        <p>Total Medicine Price: <?php echo number_format($totalMedicinePrice, 2); ?> </p>
        <table class="table table-striped table-hover table-bordered">
            <thead class="thead-dark">
                <tr>
                    <th>Patient ID</th>
                    <th>Medicine Name</th>
                    <th>Medicine Price</th>
                    <th>Date Prescribed</th>
                </tr>
            </thead>
            <tbody>
    <?php while ($row = $result->fetch_assoc()): ?>
        <tr id='row-<?php echo $row['prescription_id']; ?>'>
            <td><?php echo htmlspecialchars($row['firstname'].' '.$row['lastname'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars($row['medicine_price'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars($row['date_prescribed'], ENT_QUOTES, 'UTF-8'); ?></td>
        </tr>
    <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No requests found.</p>
    <?php endif; ?>

    <?php $conn->close(); ?>
</div>
<!-- end of main content -->

<!-- footer -->
<?php include '../top_side_footer/footer.php'; ?>
<!-- end of footer -->

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>
<script>
function displayMessage(type, message) {
    const messageDiv = document.getElementById('message');
    messageDiv.className = `alert alert-${type}`;
    messageDiv.innerHTML = message;
    messageDiv.style.display = 'block';
}

document.addEventListener('DOMContentLoaded', function() {
    var ctx = document.getElementById('myPieChart').getContext('2d');
    var myPieChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: ['Total Patients', 'Total Medicine Price'],
            datasets: [{
                label: 'Report Data',
                data: [<?php echo $totalPatients; ?>, <?php echo $totalMedicinePrice; ?>],
                backgroundColor: ['#FF6384', '#36A2EB'],
                hoverBackgroundColor: ['#FF6384', '#36A2EB']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
});
</script>
</body>
</html>

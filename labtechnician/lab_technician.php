<?php
include '../db.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

$doctor_id = $_SESSION['user_id'];
$lab_technician_id = $doctor_id;

// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];

// Pagination and search variables
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5; // Default 5 records per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1; // Default page 1
$offset = ($page - 1) * $limit; // Offset calculation

// Capture search input
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Add search filter to SQL query if search input is provided
$search_sql = "";
if (!empty($search)) {
    $search_sql = "AND (p.firstname LIKE ? OR p.patient_id LIKE ?)";
    $search_param = "%" . $search . "%";
}

$showAll = isset($_POST['showAll']) ? $_POST['showAll'] : false;
$dateFilter = $showAll ? "" : " AND lt.test_date = CURDATE()";

// Get the total number of records (for pagination)
$total_sql = "SELECT COUNT(*) AS total 
              FROM lab_tests lt
              JOIN patients p ON lt.patient_id = p.patient_id
              WHERE 1 $dateFilter $search_sql";
$stmt_total = $conn->prepare($total_sql);
if (!empty($search)) {
    $stmt_total->bind_param("ss", $search_param, $search_param);
}
$stmt_total->execute();
$total_result = $stmt_total->get_result();
$total_row = $total_result->fetch_assoc();
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $limit); // Calculate total pages

// Fetch lab tests with pagination and search filter
$sql = "SELECT lt.*, p.firstname, p.lastname, lt.lab_technician_id, lt.submitted
        FROM lab_tests lt
        JOIN patients p ON lt.patient_id = p.patient_id
        WHERE 1 $dateFilter $search_sql
        ORDER BY lt.submitted ASC, lt.test_date DESC
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if (!empty($search)) {
    $stmt->bind_param("ssii", $search_param, $search_param, $limit, $offset);
} else {
    $stmt->bind_param("ii", $limit, $offset);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lab Technician Dashboard</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <link rel="stylesheet" href="../hms_css/clock.css">
</head>
<body>

<!-- header -->
<?php include 'topbar.php'; ?>

<!-- sidebar -->
<?php include 'sidebar.php'; ?>

<!-- main content -->
<div id="mainContent" class="main-content">
    <h3>Lab Tests</h3>

    <!-- Form for search and pagination -->
    <form method="GET" class="form-inline mb-3">
        <input type="text" name="search" placeholder="Search by Name or ID" value="<?= htmlspecialchars($search) ?>" class="form-control mb-2 mr-sm-2">

        <label for="rowsPerPage">Rows per page:</label>
        <select id="rowsPerPage" name="limit" class="form-control mb-2 mr-sm-2">
            <option value="5" <?= $limit == 5 ? 'selected' : '' ?>>5</option>
            <option value="10" <?= $limit == 10 ? 'selected' : '' ?>>10</option>
            <option value="25" <?= $limit == 25 ? 'selected' : '' ?>>25</option>
        </select>

        <button type="submit" class="btn btn-primary mb-2">Search</button>
        <input type="hidden" name="page" value="<?= $page ?>">
    </form>

    <?php if ($result->num_rows > 0): ?>
        <table class="table table-striped table-hover table-bordered">
            <thead class="thead-dark">
                <tr>
                    <th>Patient Name</th>
                    <th>Test Type</th>
                    <th>Test Price</th>
                    <th>Technician ID</th>
                    <th>Test Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php 
                        $lab_test_id = $row['lab_test_id']; 
                        $status = $row['submitted'] == 1 ? "Request Sent" : "Request Unsent";
                        $is_disabled = $row['submitted'] == 1 ? 'disabled' : '';  // Disable button if request is sent
                    ?>
                    <tr id="row_<?php echo $lab_test_id; ?>">
                        <td><?php echo htmlspecialchars($row['firstname']) . ' ' . htmlspecialchars($row['lastname']); ?></td>
                        <td><?php echo htmlspecialchars($row['test_type']); ?></td>
                        <td>
                            <form method="POST" action="send_approval_request.php">
                                <input type="hidden" name="lab_test_id" value="<?php echo $lab_test_id; ?>">
                                <input type="text" name="price" id="price_<?php echo $lab_test_id; ?>" value="<?php echo htmlspecialchars($row['test_price']); ?>" <?php echo $is_disabled; ?>>
                        </td>
                        <td>
                              <input type="text" name="technician_id" id="technician_id_<?php echo $lab_test_id; ?>" value="<?php echo htmlspecialchars($lab_technician_id); ?>" readonly>
                        </td>
                        <td><?php echo htmlspecialchars($row['test_date']); ?></td>
                        <td id="status_<?php echo $lab_test_id; ?>"><?php echo $status; ?></td>
                        <td>
                                <button type="submit" class="btn btn-success" <?php echo $is_disabled; ?>><?php echo $status == "Request Sent" ? "Sent" : "Send Approval Request"; ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <!-- Pagination Controls -->
        <nav>
            <ul class="pagination">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $page - 1 ?>&limit=<?= $limit ?>&search=<?= urlencode($search) ?>">Previous</a>
                    </li>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= $page == $i ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&limit=<?= $limit ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $page + 1 ?>&limit=<?= $limit ?>&search=<?= urlencode($search) ?>">Next</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>

    <?php else: ?>
        <div class="alert alert-info">No lab tests found.</div>
    <?php endif; ?>

    <?php $conn->close(); ?>
</div>

<!-- footer -->
<?php include '../top_side_footer/footer.php'; ?>

<script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="../bootstrap/dist/umd/popper.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>

<script>
    document.getElementById('searchBar').addEventListener('keyup', function() {
        // Get the search input value
        var searchValue = this.value.toLowerCase();
        
        // Get all the rows in the table body
        var tableRows = document.querySelectorAll('table tbody tr');
        
        // Loop through the rows
        tableRows.forEach(function(row) {
            // Check if the row contains the search value
            var rowText = row.textContent.toLowerCase();
            
            if (rowText.includes(searchValue)) {
                row.style.display = ''; // Show the row
            } else {
                row.style.display = 'none'; // Hide the row
            }
        });
    });
</script>

</body>
</html>

<?php
include('../db.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmts = $conn->prepare($sql);
$stmts->bind_param("i", $user_id);
$stmts->execute();
$results = $stmts->get_result();
$doctor = $results->fetch_assoc();
$doctor_firstname = $doctor['firstname'];
// Get accountant ID from session
$accountant_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

if ($accountant_id === null) {
    die("Accountant ID not found in session.");
}

// Handle payment approval or cancellation when form is submitted
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lab_test_id = $_POST['lab_test_id'];
    $action = $_POST['action'];

    if (empty($lab_test_id)) {
        $message = "Invalid input data.";
    } else {
        if ($action === 'approve') {
            // Approve payment
            $sql = "UPDATE lab_tests SET payment_status = 1, accountant_id = ? WHERE lab_test_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $accountant_id, $lab_test_id);

            if ($stmt->execute()) {
                $message = "Payment approved successfully.";
            } else {
                $message = "Failed to approve payment.";
            }
        } elseif ($action === 'cancel') {
            // Cancel payment
            $sql = "UPDATE lab_tests SET submitted = 0, accountant_id = ? WHERE lab_test_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $accountant_id, $lab_test_id);

            if ($stmt->execute()) {
                $message = "Payment canceled successfully.";
            } else {
                $message = "Failed to cancel payment.";
            }
        }
    }
}

// Set up pagination variables
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5; // Default records per page is 5
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1; // Default page is 1
$offset = ($page - 1) * $limit; // Calculate offset

// Capture search input
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Add search filter to SQL query if search input is provided
$search_sql = "";
if (!empty($search)) {
    $search_sql = "AND (test_type LIKE ? OR patient_id LIKE ?)";
    $search_param = "%" . $search . "%";
}

// Get the total number of records (for pagination)
$total_sql = "SELECT COUNT(*) AS total FROM lab_tests WHERE submitted = 1 $search_sql";
$stmt_total = $conn->prepare($total_sql);

if (!empty($search)) {
    $stmt_total->bind_param("ss", $search_param, $search_param);
}
$stmt_total->execute();
$total_result = $stmt_total->get_result();
$total_row = $total_result->fetch_assoc();
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $limit); // Calculate total pages

// Fetch payment requests with pagination and search
$sql = "SELECT * FROM lab_tests WHERE submitted = 1 $search_sql ORDER BY payment_status ASC, test_type ASC LIMIT ? OFFSET ?";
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
    <title>Pharmacy & Lab Totals</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
</head>
<body>

<!-- topbar -->
<?php include 'topbar.php'; ?>
<!-- sidebar -->
<?php include 'sidebar.php'; ?>

<!-- Main content -->
<div id="mainContent" class="main-content">
    <h3>Payment Requests</h3>

    <!-- Display success or error message -->
    <?php if ($message): ?>
        <div id="message" class="alert alert-info"><?php echo $message; ?></div>
    <?php endif; ?>

    <!-- Search form -->
    <form method="GET" id="paginationForm" class="form-inline mb-3">
        <input type="text" name="search" placeholder="Search by Test Type or Patient ID" value="<?= htmlspecialchars($search) ?>" class="form-control mb-2 mr-sm-2">
        
        <label for="rowsPerPage">Rows per page:</label>
        <select id="rowsPerPage" name="limit" class="form-control mb-2 mr-sm-2">
            <option value="5" <?= $limit == 5 ? 'selected' : '' ?>>5</option>
            <option value="25" <?= $limit == 25 ? 'selected' : '' ?>>25</option>
            <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
            <option value="100" <?= $limit == 100 ? 'selected' : '' ?>>100</option>
        </select>

        <button type="submit" class="btn btn-primary mb-2">Search</button>
        <input type="hidden" name="page" value="<?= $page ?>">
    </form>

    <?php if ($result->num_rows > 0): ?>
        <table class="table table-striped table-hover table-bordered">
            <thead class="thead-dark">
                <tr>
                    <th>Patient ID</th>
                    <th>Test Type</th>
                    <th>Test Price</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php
                    $rowClass = $row['payment_status'] == 1 ? 'approved' : '';
                    $action = $row['payment_status'] == 1 ? 'Approved' : "
                        <form method='POST' style='display:inline-block'>
                            <input type='hidden' name='lab_test_id' value='{$row['lab_test_id']}'>
                            <input type='hidden' name='action' value='approve'>
                            <button type='submit' class='btn btn-success'>Approve</button>
                        </form>
                        <form method='POST' style='display:inline-block; margin-left: 5px;'>
                            <input type='hidden' name='lab_test_id' value='{$row['lab_test_id']}'>
                            <input type='hidden' name='action' value='cancel'>
                            <button type='submit' class='btn btn-danger'>Cancel</button>
                        </form>";
                    ?>
                    <tr id='row-<?php echo $row['lab_test_id']; ?>' class='<?php echo $rowClass; ?>'>
                        <td><?php echo htmlspecialchars($row['patient_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['test_type']); ?></td>
                        <td><?php echo htmlspecialchars($row['test_price']); ?></td>
                        <td><?php echo $action; ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <!-- Pagination Controls -->
        <nav>
            <ul class="pagination">
                <!-- Previous Page Link -->
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $page - 1 ?>&limit=<?= $limit ?>&search=<?= urlencode($search) ?>">Previous</a>
                    </li>
                <?php endif; ?>

                <!-- Page Numbers -->
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= $page == $i ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&limit=<?= $limit ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>

                <!-- Next Page Link -->
                <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $page + 1 ?>&limit=<?= $limit ?>&search=<?= urlencode($search) ?>">Next</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    <?php else: ?>
        <p>No payment requests found.</p>
    <?php endif; ?>

    <?php $conn->close(); ?>
</div>
<!-- End of main content -->

<!-- Footer -->
<?php include '../top_side_footer/footer.php'; ?>

<!-- JavaScript to hide message after 3 seconds -->
<script>
    const messageDiv = document.getElementById('message');
    if (messageDiv) {
        setTimeout(() => {
            messageDiv.style.display = 'none';
        }, 3000); // Hide after 3 seconds
    }

    // Handle changing rows per page
    document.getElementById('rowsPerPage').addEventListener('change', function() {
        document.getElementById('paginationForm').submit(); // Submit form when rows per page is changed
    });
</script>

<!-- Bootstrap JS, jQuery -->
<script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="../bootstrap/dist/umd/popper.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>

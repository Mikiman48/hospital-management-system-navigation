<?php
include('../db.php');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

$doctor_id = $_SESSION['user_id'];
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
$accountant = $results->fetch_assoc();

if (!$accountant) {
    die("No user found for this accountant ID.");
}

$doctor_firstname = $accountant['firstname'];

// Pagination and search setup
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5; // Rows per page, default is 5
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1; // Current page number, default is 1
$offset = ($page - 1) * $limit; // Offset calculation

// Capture search input
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Search logic
$search_sql = '';
if (!empty($search)) {
    $search_sql = "AND (patient_id LIKE ? OR date_prescribed LIKE ?)";
    $search_param = "%" . $search . "%";
}

// Get total number of records (for pagination)
$total_sql = "SELECT COUNT(*) AS total FROM prescriptions WHERE submitted = 1 $search_sql";
$stmt_total = $conn->prepare($total_sql);

if (!empty($search)) {
    $stmt_total->bind_param("ss", $search_param, $search_param);
}
$stmt_total->execute();
$total_result = $stmt_total->get_result();
$total_row = $total_result->fetch_assoc();
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $limit); // Calculate total pages

// Fetch prescriptions with pagination and search
$sqls = "SELECT * FROM prescriptions WHERE submitted = 1 $search_sql ORDER BY date_prescribed DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sqls);

if (!empty($search)) {
    $stmt->bind_param("ssii", $search_param, $search_param, $limit, $offset);
} else {
    $stmt->bind_param("ii", $limit, $offset);
}
$stmt->execute();
$result = $stmt->get_result();

// Handle approve and cancel actions when the form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $prescription_id = $_POST['prescription_id'];
    $action = $_POST['action'];

    if ($action == 'approve') {
        // Approve payment
        $sql = "UPDATE prescriptions SET payment_status = 1, accountant_id = ? WHERE prescription_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $accountant_id, $prescription_id);

        if ($stmt->execute()) {
            // Update medicine stock and used only when approved
            $sql = "SELECT medicine_id, amount_prescribed FROM prescriptions WHERE prescription_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $prescription_id);
            $stmt->execute();
            $result = $stmt->get_result();

            while ($row = $result->fetch_assoc()) {
                $medicine_id = $row['medicine_id'];
                $amount_prescribed = $row['amount_prescribed'];

                $sql_update = "UPDATE medicines SET stock = stock - ?, used = used + ? WHERE medicine_id = ?";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->bind_param("iii", $amount_prescribed, $amount_prescribed, $medicine_id);
                $stmt_update->execute();
            }
        }

    } elseif ($action == 'cancel') {
        // Cancel payment without affecting stock or used
        $sql = "UPDATE prescriptions SET submitted = 0, payment_status = 0 WHERE prescription_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $prescription_id);
        $stmt->execute();
    }

    // After processing, refresh the page to reflect changes
    header("Location: medicine_payment.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Payment Requests</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
</head>
<body>
<!-- topbar -->
<?php include 'topbar.php'; ?>
<!-- end of topbar -->

<!-- sidebar -->
<?php include 'sidebar.php'; ?>
<!-- end of sidebar -->

<!-- start of main area -->
<div id="mainContent" class="main-content">
    <h3>Pharmacy Payment Requests</h3>

    <!-- Search and filter form -->
    <form method="GET" id="paginationForm" class="form-inline mb-3">
        <input type="text" name="search" placeholder="Search by Patient ID or Date" value="<?= htmlspecialchars($search) ?>" class="form-control mb-2 mr-sm-2">
        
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
                    <th>Date Prescribed</th>
                    <th>Medicine Price</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['patient_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['date_prescribed']); ?></td>
                        <td><?php echo htmlspecialchars($row['medicine_price']); ?></td>
                        <td>
                            <?php if ($row['payment_status'] == 0): ?>
                                <!-- Form for Approving Payment -->
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="prescription_id" value="<?php echo $row['prescription_id']; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-success">Approve</button>
                                </form>
                                <!-- Form for Cancelling Payment -->
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="prescription_id" value="<?php echo $row['prescription_id']; ?>">
                                    <input type="hidden" name="action" value="cancel">
                                    <button type="submit" class="btn btn-danger ml-2">Cancel</button>
                                </form>
                            <?php else: ?>
                                Approved
                            <?php endif; ?>
                        </td>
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
<!-- end of main content -->

<!-- footer -->
<?php include '../top_side_footer/footer.php'; ?>
<!-- end of footer -->

<!-- Bootstrap JS, jQuery -->
<script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="../bootstrap/dist/umd/popper.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>
</body>
</html>

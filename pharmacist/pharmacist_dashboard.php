<?php
include '../db.php';
session_start();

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

// Set up pagination variables
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5; // Default records per page is 5
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1; // Default page is 1
$offset = ($page - 1) * $limit; // Calculate offset

// Capture search input
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Add search filter to SQL query if search input is provided
$search_sql = "";
if (!empty($search)) {
    $search_sql = "AND (p.firstname LIKE ? OR p.patient_id LIKE ?)";
    $search_param = "%" . $search . "%";
}

// Get the total number of records (for pagination)
$total_sql = "SELECT COUNT(*) AS total FROM prescriptions ps
JOIN patients p ON ps.patient_id = p.patient_id
WHERE ps.payment_status = 0 $search_sql";
$stmt_total = $conn->prepare($total_sql);

if (!empty($search)) {
    $stmt_total->bind_param("ss", $search_param, $search_param);
}
$stmt_total->execute();
$total_result = $stmt_total->get_result();
$total_row = $total_result->fetch_assoc();
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $limit); // Calculate total pages

// Fetch prescriptions and medicine information with pagination and search filter
$sql = "SELECT ps.*, m.medicine_id, m.name, m.price, m.stock, m.used, 
        (m.stock - m.used) AS available_medicine, (m.price * ps.amount_prescribed) AS total_price,
        p.firstname, p.lastname, d.user_id, p.patient_id
        FROM prescriptions ps
        JOIN patients p ON ps.patient_id = p.patient_id
        JOIN users d ON ps.doctor_id = d.user_id
        JOIN medicines m ON ps.medicine_id = m.medicine_id
        WHERE ps.payment_status = 0 $search_sql
        ORDER BY ps.submitted ASC, ps.date_prescribed DESC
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
    <title>Pharmacist Dashboard</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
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
    <h3>Pharmacy Order</h3>

    <div class="real-clock">
        <div class="clock-face">
            <div class="hand hour-hand"></div>
            <div class="hand minute-hand"></div>
            <div class="hand second-hand"></div>
        </div>
    </div>
    <div id="timeDisplay" class="time-display"></div>

    <!-- Search form -->
    <form method="GET" class="form-inline mb-3">
        <input type="text" name="search" placeholder="Search by Name or ID" value="<?= htmlspecialchars($search) ?>" class="form-control mb-2 mr-sm-2">
        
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
                    <th>Patient Name</th>
                    <th>Medicine</th>
                    <th>Medicine Price</th>
                    <th>Total Available Stock</th>
                    <th>Prescribed Medicine (Used)</th>
                    <th>Prescribed Amount</th>
                    <th>Prescribe Date</th>
                    <th>Payment Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php 
                        $prescription_id = $row['prescription_id']; 
                        $status = $row['payment_status'] == 1 ? "Paid" : "Not Paid";
                        $is_disabled = ($row['payment_status'] == 1 || $row['submitted'] == 1) ? 'disabled' : '';  // Disable button if payment is made or request is sent
                        $button_text = $row['submitted'] == 1 ? "Sent" : ($status == "Paid" ? "Paid" : "Send Approval Request"); // Change button text if request is sent
                    ?>
                    <tr id="row_<?php echo $prescription_id; ?>">
                        <td><?php echo $row['firstname'] . ' ' . $row['lastname']; ?></td>
                        <td><?php echo $row['name']; ?></td>
                        <td><?php echo $row['total_price']; ?></td>
                        <td><?php echo $row['stock']; ?></td>
                        <td><?php echo $row['used']; ?></td>
                        <td><?php echo $row['amount_prescribed']; ?></td> <!-- Display prescribed amount -->
                        <td><?php echo $row['date_prescribed']; ?></td>
                        <td id="status_<?php echo $prescription_id; ?>"><?php echo $status; ?></td>
                        <td>
                            <form method="POST" action="send_approval_request.php">
                                <input type="hidden" name="prescription_id" value="<?php echo $prescription_id ; ?>">
                                <input type="hidden" name="pharmacist_id" id="pharmacist_id_<?php echo $prescription_id; ?>" 
                                value="<?php echo isset($row['pharmacist_id']) && !empty($row['pharmacist_id']) ? $row['pharmacist_id'] : $doctor_id; ?>">
                                <button type="submit" class="btn btn-success" <?php echo $is_disabled; ?>>
                                    <?php echo $button_text; ?>
                                </button>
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
        <p>No prescriptions found.</p>
    <?php endif; ?>
</div>

<!-- footer -->
<?php include '../top_side_footer/footer.php'; ?>

<!-- JavaScript -->
<script src="../bootstrap/4.5.2/js/jquery.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
<script src="../hms_js/clock.js"></script>
</body>
</html>

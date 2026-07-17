<?php
session_start(); // Start the session

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

// Include database connection
include '../db.php';
$doctor_id = $_SESSION['user_id'];


// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];
// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get POST input
    $lab_test_id = $_POST['lab_test_id'] ?? null;
    $results = $_POST['result'] ?? null;  // This is an array
    $lab_technician_id = $_POST['lab_technician_id'] ?? null;

    // Validate input
    if (!$lab_test_id || !$results || !$lab_technician_id) {
        $_SESSION['message'] = 'All fields are required.';
        header("Location: lab_result_entry.php");
        exit;
    }

    // Join results array into a single string to store in the database
    $results_string = implode(',', $results);

    // Check if the technician ID exists in the users table
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $lab_technician_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 0) {
        $_SESSION['message'] = 'Invalid Technician ID.';
        header("Location: lab_result_entry.php");
        exit;
    }
    $stmt->close();

    // Prepare and bind to update lab results
    $stmt = $conn->prepare("UPDATE lab_results 
                            SET result = ?, 
                                result_date = NOW(), 
                                lab_technician_id = ?, 
                                submitted = 1 
                            WHERE lab_test_id = ?");
    $stmt->bind_param("sii", $results_string, $lab_technician_id, $lab_test_id);

    // Execute the statement
    if ($stmt->execute()) {
        $_SESSION['message'] = 'Result submitted successfully.';
    } else {
        $_SESSION['message'] = 'Failed to submit result: ' . $stmt->error;
    }

    $stmt->close();
    $conn->close();

    // Redirect back to the lab result entry page
    header("Location: lab_result_entry.php");
    exit;
}

// Pagination and search variables
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5; // Default 5 records per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1; // Default page 1
$offset = ($page - 1) * $limit; // Offset calculation

// Capture search input
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Add search filter to SQL query if search input is provided
$search_sql = "";
if (!empty($search)) {
    $search_sql = "AND (lt.patient_id LIKE ? OR lt.doctor_id LIKE ? OR p.firstname LIKE ? OR p.lastname LIKE ?)";
    $search_param = "%" . $search . "%";
}

// Get total records count for pagination
$total_sql = "SELECT COUNT(*) AS total 
              FROM lab_tests lt
              LEFT JOIN patients p ON lt.patient_id = p.patient_id
              WHERE lt.payment_status = 1 $search_sql";
$stmt_total = $conn->prepare($total_sql);
if (!empty($search)) {
    $stmt_total->bind_param("ssss", $search_param, $search_param, $search_param, $search_param);
}
$stmt_total->execute();
$total_result = $stmt_total->get_result();
$total_row = $total_result->fetch_assoc();
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $limit);

// Fetch lab tests with pagination and search filter
$sql = "SELECT lt.*, lr.result, lr.result_date, lr.submitted, u.user_id AS lab_technician_id, p.firstname, p.lastname 
        FROM lab_tests lt
        LEFT JOIN lab_results lr ON lt.lab_test_id = lr.lab_test_id
        LEFT JOIN users u ON lt.lab_technician_id = u.user_id
        LEFT JOIN patients p ON lt.patient_id = p.patient_id
        WHERE lt.payment_status = 1 $search_sql
        ORDER BY lr.submitted ASC, lt.test_date DESC
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if (!empty($search)) {
    $stmt->bind_param("ssssii", $search_param, $search_param, $search_param, $search_param, $limit, $offset);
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
    <title>Lab Dashboard</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <link rel="stylesheet" href="../hms_css/clock.css">
    <style>
        .search-bar {
            margin-top: 120px;
            width: 250px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<!-- topbar -->
<?php include 'topbar.php'; ?>

<!-- sidebar -->
<?php include 'sidebar.php'; ?>

<!-- Main Content Area -->
<div id="mainContent" class="main-content">
    <div class="container-fluid">
        <h3 class="mt-4">Lab Test Results Entry</h3>

        <!-- Search Bar and Records Per Page -->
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

        <!-- Session Messages -->
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-info message">
                <?php
                echo $_SESSION['message'];
                unset($_SESSION['message']);
                ?>
            </div>
        <?php endif; ?>

        <!-- Lab Results Table -->
        <div class="table-responsive">
            <table class="table table-striped table-hover table-bordered">
                <thead class="thead-dark">
                    <tr>
                        <th>Patient Name</th>
                        <th>Patient ID</th>
                        <th>Doctor ID</th>
                        <th>Test Type</th>
                        <th>Test Price</th>
                        <th>Result</th>
                        <th>Status</th>
                        <th>Lab Technician ID</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?></td>
                                <td><?= htmlspecialchars($row['patient_id']) ?></td>
                                <td><?= htmlspecialchars($row['doctor_id']) ?></td>
                                <td><?= htmlspecialchars($row['test_type']) ?></td>
                                <td><?= htmlspecialchars($row['test_price']) ?></td>

                                <!-- Result Input Field or Display Result -->
                                <td>
                                    <form method="POST" action="lab_result_entry.php">
                                        <input type="hidden" name="lab_test_id" value="<?= htmlspecialchars($row['lab_test_id']) ?>">
                                        
                                        <div id="resultContainer_<?= $row['lab_test_id'] ?>">
                                            <?php if (!empty($row['result']) && $row['submitted'] == 1): ?>
                                                <!-- Display each submitted result -->
                                                <?php
                                                $results = explode(',', $row['result']); // Assuming results are stored as a comma-separated string
                                                foreach ($results as $res): ?>
                                                    <input type="text" class="form-control mb-2" value="<?= htmlspecialchars($res) ?>" disabled>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <!-- For entering new results -->
                                                <div class="input-group mb-2">
                                                    <input type="text" name="result[]" class="form-control" placeholder="Enter result" required>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Button to add more result fields -->
                                        <?php if ($row['submitted'] != 1): ?>
                                            <button type="button" class="btn btn-secondary btn-sm" onclick="addResultField('<?= $row['lab_test_id'] ?>')">Add More Results</button>
                                        <?php endif; ?>
                                </td>

                                <!-- Lab Technician ID Input Field -->
                                <td>
                                    <?php if (!empty($row['result']) && $row['submitted'] == 1): ?>
                                        <?= htmlspecialchars($row['lab_technician_id']) ?>
                                    <?php else: ?>
                                        <input type="text" name="lab_technician_id" class="form-control mb-2" value="<?= htmlspecialchars($row['lab_technician_id']) ?>" required>
                                    <?php endif; ?>
                                </td>

                                <!-- Action Button -->
                                <td>
                                    <?php if ($row['submitted'] == 1): ?>
                                        <button class="btn btn-secondary" disabled>Submitted</button>
                                    <?php else: ?>
                                        <button type="submit" class="btn btn-success">Submit</button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center">No lab tests found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Links -->
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                        <a class="page-link" href="?search=<?= htmlspecialchars($search) ?>&limit=<?= $limit ?>&page=<?= $i ?>">
                            <?= $i ?>
                        </a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
</div>

<!-- JavaScript -->
<script>
// Add dynamic result fields
function addResultField(lab_test_id) {
    var container = document.getElementById('resultContainer_' + lab_test_id);
    var newDiv = document.createElement('div');
    newDiv.classList.add('input-group', 'mb-2');
    
    var newInput = document.createElement('input');
    newInput.type = 'text';
    newInput.name = 'result[]';  // Array notation to handle multiple results
    newInput.classList.add('form-control');
    newInput.placeholder = 'Enter additional result';
    newInput.required = true;
    
    var removeButton = document.createElement('button');
    removeButton.type = 'button';
    removeButton.classList.add('btn', 'btn-danger', 'ml-2');
    removeButton.innerHTML = 'Remove';
    removeButton.onclick = function() {
        container.removeChild(newDiv);
    };

    newDiv.appendChild(newInput);
    newDiv.appendChild(removeButton);
    container.appendChild(newDiv);
}

// Auto-hide session messages
window.addEventListener('load', function() {
    const message = document.querySelector('.message');
    if (message) {
        setTimeout(() => {
            message.style.display = 'none';
        }, 3000);
    }
});
</script>

<!-- footer -->
<?php include '../top_side_footer/footer.php'; ?>

<!-- Bootstrap JS, jQuery -->
<script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="../bootstrap/dist/umd/popper.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>

</body>
</html>

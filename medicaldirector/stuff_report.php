<?php
// 1. Connect to the database
$connection = new mysqli("localhost", "root", "", "finalproject17");

if ($connection->connect_error) {
    die("Connection failed: " . $connection->connect_error);
}

session_start();
// Check if user is logged in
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

// 2. Pagination and Search Logic
$records_per_page = isset($_GET['records_per_page']) ? intval($_GET['records_per_page']) : 10; // Default to 10 if not set
$current_page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($current_page - 1) * $records_per_page;

// Get search term
$search = isset($_GET['search']) ? $connection->real_escape_string($_GET['search']) : '';

// Modify the query to include LIMIT, OFFSET, and WHERE clause
$query = "
SELECT 
    users.user_id, users.firstname, users.lastname, users.gender, users.phone, users.age, users.salary, users.department, roles.role_name,
    schedules.date, schedules.time_from, schedules.time_to
FROM 
    users
JOIN roles ON users.role_id = roles.role_id
LEFT JOIN schedules ON users.user_id = schedules.user_id
WHERE users.firstname LIKE ? OR roles.role_name LIKE ? OR users.user_id LIKE ?
ORDER BY users.lastname ASC
LIMIT $records_per_page OFFSET $offset
";

// Prepare and execute the query
$search_term = "%$search%";
$stmt = $connection->prepare($query);
$stmt->bind_param("sss", $search_term, $search_term, $search_term);
$stmt->execute();
$result = $stmt->get_result();

// Get total records for pagination calculation
$total_records_query = "
SELECT COUNT(*) as total
FROM users
JOIN roles ON users.role_id = roles.role_id
LEFT JOIN schedules ON users.user_id = schedules.user_id
WHERE users.firstname LIKE ? OR roles.role_name LIKE ? OR users.user_id LIKE ?
";
$total_stmt = $connection->prepare($total_records_query);
$total_stmt->bind_param("sss", $search_term, $search_term, $search_term);
$total_stmt->execute();
$total_records_result = $total_stmt->get_result();
$total_records = $total_records_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);

// 3. Group the data by user
$staff = [];
while ($row = $result->fetch_assoc()) {
    $user_id = $row['user_id'];
    if (!isset($staff[$user_id])) {
        $staff[$user_id] = [
            'firstname' => $row['firstname'],
            'lastname' => $row['lastname'],
            'gender' => $row['gender'],
            'phone' => $row['phone'],
            'age' => $row['age'],
            'salary' => $row['salary'],
            'department' => $row['department'],
            'role_name' => $row['role_name'],
            'schedules' => []
        ];
    }
    $staff[$user_id]['schedules'][] = [
        'date' => $row['date'],
        'time_from' => $row['time_from'],
        'time_to' => $row['time_to']
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Report</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <style>
        .table {
            background-color: white;
        }
        .search-container {
            float: right;
            margin-bottom: 10px;
        }
        @media print {
            body * {
                visibility: hidden;
            }
            #printableTable, #printableTable * {
                visibility: visible;
            }
            #printableTable {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
        }
    </style>
</head>
<body>
<!-- topbar-->
<?php include 'topbar.php'; ?>
<!-- end of topbar-->

<!-- sidebar-->
<?php include 'sidebar.php'; ?>
<!-- end of sidebar-->

<!-- start of main content -->
<div id="mainContent" class="main-content">
    <h1>Staff Report</h1>

    <!-- Print and Search Bar -->
    <div class="d-flex justify-content-between mb-3">
        <button onclick="printTable()" class="btn btn-primary mb-3">Print</button>

        <!-- Dropdown for selecting number of records per page -->
        <form method="GET" class="form-inline">
            <label for="records_per_page" class="mr-2">Records per page:</label>
            <select name="records_per_page" id="records_per_page" class="form-control mr-2" onchange="this.form.submit()">
                <option value="5" <?php if ($records_per_page == 5) echo 'selected'; ?>>5</option>
                <option value="10" <?php if ($records_per_page == 10) echo 'selected'; ?>>10</option>
                <option value="25" <?php if ($records_per_page == 25) echo 'selected'; ?>>25</option>
                <option value="50" <?php if ($records_per_page == 50) echo 'selected'; ?>>50</option>
            </select>

            <!-- Search input field -->
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by Name, or ID" class="form-control ml-2">
            <input type="hidden" name="page" value="<?php echo $current_page; ?>">
        </form>
    </div>

    <!-- Table with white background and bordered style -->
    <div id="printableTable">
        <table class="table table-striped table-hover table-bordered" id="staffTable">
            <thead class="thead-dark">
                <tr>
                    <th>Staff Name</th>
                    <th>Role</th>
                    <th>Speciality</th>
                    <th>Gender</th>
                    <th>Phone</th>
                    <th>Age</th>
                    <th>Salary</th>
                    <th>Schedule</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($staff as $staff_member) { ?>
                    <?php 
                    // Determine the number of schedule rows
                    $rowspan = count($staff_member['schedules']); 
                    $first_row = true;
                    ?>
                    <?php foreach ($staff_member['schedules'] as $schedule) { ?>
                        <tr>
                            <?php if ($first_row) { ?>
                                <!-- Only display these cells in the first row for each staff member -->
                                <td rowspan="<?php echo $rowspan; ?>"><?php echo $staff_member['firstname'] . " " . $staff_member['lastname']; ?></td>
                                <td rowspan="<?php echo $rowspan; ?>"><?php echo $staff_member['role_name']; ?></td>
                                <td rowspan="<?php echo $rowspan; ?>"><?php echo $staff_member['department']; ?></td>
                                <td rowspan="<?php echo $rowspan; ?>"><?php echo $staff_member['gender']; ?></td>
                                <td rowspan="<?php echo $rowspan; ?>"><?php echo $staff_member['phone']; ?></td>
                                <td rowspan="<?php echo $rowspan; ?>"><?php echo $staff_member['age']; ?></td>
                                <td rowspan="<?php echo $rowspan; ?>"><?php echo $staff_member['salary']; ?></td>
                            <?php $first_row = false; } ?>
                            <td>
                                <span class="schedule-date"><?php echo $schedule['date']; ?></span>
                                <span class="schedule-time" data-time="<?php echo $schedule['date'] . 'T' . $schedule['time_from']; ?>"></span>
                                - 
                                <span class="schedule-time" data-time="<?php echo $schedule['date'] . 'T' . $schedule['time_to']; ?>"></span>
                            </td>
                        </tr>
                    <?php } ?>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination controls -->
    <nav aria-label="Page navigation">
        <ul class="pagination justify-content-center">
            <!-- Previous button -->
            <?php if ($current_page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $current_page - 1; ?>&records_per_page=<?php echo $records_per_page; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                </li>
            <?php endif; ?>

            <!-- Page number links -->
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php if ($i == $current_page) echo 'active'; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>&records_per_page=<?php echo $records_per_page; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>

            <!-- Next button -->
            <?php if ($current_page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $current_page + 1; ?>&records_per_page=<?php echo $records_per_page; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</div>
<!-- end of main content -->

<!-- footer-->
<?php include '../top_side_footer/footer.php'; ?>

<script src="../bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
<script>
    function printTable() {
        window.print();
    }
</script>
</body>
</html>

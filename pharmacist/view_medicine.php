<?php
include '../db.php';
session_start();

// Ensure the user is logged in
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

// Pagination and filter variables
$per_page = isset($_GET['per_page']) ? intval($_GET['per_page']) : 10; // Default entries per page is 10
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Calculate the offset for the SQL LIMIT clause
$offset = ($page - 1) * $per_page;

// Build the query
$sql = "SELECT * FROM medicines WHERE name LIKE ? OR medicine_id LIKE ? LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$search_term = '%' . $search . '%';
$stmt->bind_param("ssii", $search_term, $search_term, $per_page, $offset);
$stmt->execute();
$result = $stmt->get_result();

// Count total records for pagination
$sql_total = "SELECT COUNT(*) AS total FROM medicines WHERE name LIKE ? OR medicine_id LIKE ?";
$stmt_total = $conn->prepare($sql_total);
$stmt_total->bind_param("ss", $search_term, $search_term);
$stmt_total->execute();
$total_result = $stmt_total->get_result();
$total_row = $total_result->fetch_assoc();
$total_records = $total_row['total'];

$total_pages = ceil($total_records / $per_page);

// Close the connection
$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacist Dashboard</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    
    <!-- Custom Styling for Table -->
    <style>
        body {
            background-color: #f7f7f7;
        }
        .main-content {
            margin-top: 40px;
            padding: 20px;
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        h3 {
            color: #007bff;
            text-align: center;
            margin-bottom: 30px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #007bff;
            color: white;
        }
        tr:hover {
            background-color: #f1f1f1;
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
    <h3>Medicines Stock</h3>
    
    <!-- Search form -->
    <form method="GET" action="">
        <input type="text" name="search" placeholder="Search by name or ID" value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit">Search</button>
    </form>

    <!-- Filter and Pagination -->
    <form method="GET" action="">
        <!-- Per Page Dropdown -->
        <label for="per_page">Show:</label>
        <select name="per_page" id="per_page" onchange="this.form.submit()">
            <option value="5" <?php if ($per_page == 5) echo 'selected'; ?>>5</option>
            <option value="10" <?php if ($per_page == 10) echo 'selected'; ?>>10</option>
            <option value="25" <?php if ($per_page == 25) echo 'selected'; ?>>25</option>
            <option value="50" <?php if ($per_page == 50) echo 'selected'; ?>>50</option>
        </select>
        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
    </form>

    <!-- Medicine Table -->
    <?php if ($result->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Medicine Name</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Manufacture Date</th>
                    <th>Expire Date</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo htmlspecialchars($row['price']); ?></td>
                        <td><?php echo htmlspecialchars($row['stock']); ?></td>
                        <td><?php echo htmlspecialchars($row['mfg_date']); ?></td>
                        <td><?php echo htmlspecialchars($row['exp_date']); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No medicines found.</p>
    <?php endif; ?>

    <!-- Pagination Links -->
    <nav>
        <ul class="pagination">
            <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&per_page=<?php echo $per_page; ?>&search=<?php echo htmlspecialchars($search); ?>">Previous</a>
                </li>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php if ($i == $page) echo 'active'; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>&per_page=<?php echo $per_page; ?>&search=<?php echo htmlspecialchars($search); ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&per_page=<?php echo $per_page; ?>&search=<?php echo htmlspecialchars($search); ?>">Next</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</div>

<!-- footer -->
<?php include '../top_side_footer/footer.php'; ?>

<script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="../bootstrap/dist/umd/popper.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>

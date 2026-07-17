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

// Handle form submission for adding a new medicine
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_medicine'])) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $mfg_date = $_POST['mfg_date'];
    $exp_date = $_POST['exp_date'];

    // Check if the medicine name already exists in the database
    $sql = "SELECT * FROM medicines WHERE name = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Medicine already exists
        $_SESSION['message'] = "The medicine already exists. You can edit it from the list.";
    } else {
        // Check if expiration date is before current date
        $current_date = date('Y-m-d');
        if (strtotime($exp_date) < strtotime($current_date)) {
            $_SESSION['message'] = "The medicine is expired. You cannot add an expired medicine.";
        } elseif (empty($name) || $price < 1 || $stock < 1) {
            die("Invalid input. Please ensure all fields are filled correctly.");
        } else {
            $sql = "INSERT INTO medicines (name, price, stock, mfg_date, exp_date) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                die("Error preparing statement: " . $conn->error);
            }

            $stmt->bind_param("sdiss", $name, $price, $stock, $mfg_date, $exp_date);
            if ($stmt->execute()) {
                $_SESSION['message'] = "Medicine added successfully!";
            } else {
                die("Error executing query: " . $stmt->error);
            }
            $stmt->close();
            header('Location: manage_medicine.php'); // Redirect to prevent form resubmission
            exit();
        }
    }
}

// Handle Delete request
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    $sql = "DELETE FROM medicines WHERE medicine_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $stmt->close();
    $_SESSION['message'] = "Medicine deleted successfully!";
    header('Location: manage_medicine.php');
    exit();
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
    $search_sql = "WHERE (medicine_id LIKE ? OR name LIKE ?)";
    $search_param = "%" . $search . "%";
}

// Get total number of records for pagination
$total_sql = "SELECT COUNT(*) AS total FROM medicines $search_sql";
$stmt_total = $conn->prepare($total_sql);
if (!empty($search)) {
    $stmt_total->bind_param("ss", $search_param, $search_param);
}
$stmt_total->execute();
$total_result = $stmt_total->get_result();
$total_row = $total_result->fetch_assoc();
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $limit); // Calculate total pages

// Fetch medicines with pagination and search
$sql = "SELECT * FROM medicines $search_sql LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if (!empty($search)) {
    $stmt->bind_param("ssii", $search_param, $search_param, $limit, $offset);
} else {
    $stmt->bind_param("ii", $limit, $offset);
}
$stmt->execute();
$result = $stmt->get_result();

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
        .hide {
            display: none;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            width: 400px;
            position: relative;
        }
        .close {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 20px;
            cursor: pointer;
        }
        .btn-primary, .btn-danger {
            margin-right: 10px;
        }
        .table th, .table td {
            vertical-align: middle;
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

    <!-- Message -->
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-info" id="message"><?php echo $_SESSION['message']; ?></div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>

    <!-- Add Medicine Button -->
    <button id="openModalBtn" class="btn btn-primary mb-3">Register Medicine</button>

    <!-- Search form and records per page selection -->
    <form method="GET" class="form-inline mb-3">
        <input type="text" name="search" placeholder="Search by Medicine ID or Name" value="<?= htmlspecialchars($search) ?>" class="form-control mb-2 mr-sm-2">
        
        <label for="rowsPerPage">Records per page:</label>
        <select id="rowsPerPage" name="limit" class="form-control mb-2 mr-sm-2">
            <option value="5" <?= $limit == 5 ? 'selected' : '' ?>>5</option>
            <option value="25" <?= $limit == 25 ? 'selected' : '' ?>>25</option>
            <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
            <option value="100" <?= $limit == 100 ? 'selected' : '' ?>>100</option>
        </select>

        <button type="submit" class="btn btn-primary mb-2">Search</button>
        <input type="hidden" name="page" value="<?= $page ?>">
    </form>

    <!-- Medicine Table -->
    <?php if ($result->num_rows > 0): ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Medicine ID</th>
                    <th>Medicine Name</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Manufacture Date</th>
                    <th>Expire Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['medicine_id']) ?></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= htmlspecialchars($row['price']) ?></td>
                        <td><?= htmlspecialchars($row['stock']) ?></td>
                        <td><?= htmlspecialchars($row['mfg_date']) ?></td>
                        <td><?= htmlspecialchars($row['exp_date']) ?></td>
                        <td>
                            <a href="edit_medicine.php?id=<?= $row['medicine_id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                            <a href="?delete_id=<?= $row['medicine_id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this medicine?')">Delete</a>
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
        <p>No medicines found.</p>
    <?php endif; ?>
</div>
<!-- Add Medicine Modal -->
<div id="medicineModal" class="modal" style="display: none;">
    <div class="modal-content">
        <span class="close" id="closeModalX">&times;</span> <!-- X to close modal -->
        <h4>Add New Medicine</h4>

        <form action="" method="POST">
            <div class="form-group">
                <label for="name">Medicine Name</label>
                <input type="text" class="form-control" id="name" name="name" required>
            </div>
            <div class="form-group">
                <label for="price">Price in birr</label>
                <input type="number" step="0.01" class="form-control" id="price" name="price" required>
            </div>
            <div class="form-group">
                <label for="stock">Stock (total number of medicines)</label>
                <input type="number" class="form-control" id="stock" name="stock" required>
            </div>
            <div class="form-group">
                <label for="mfg_date">Manufacture Date</label>
                <input type="date" class="form-control" id="mfg_date" name="mfg_date" required>
            </div>
            <div class="form-group">
                <label for="exp_date">Expire Date</label>
                <input type="date" class="form-control" id="exp_date" name="exp_date" required>
            </div>
            <button type="submit" name="add_medicine" class="btn btn-primary">Add Medicine</button>
            <button type="button" id="closeModalBtn" class="btn btn-secondary">Cancel</button>
        </form>
    </div>
</div>

<!-- footer -->
<?php include '../top_side_footer/footer.php'; ?>

<!-- JavaScript -->
<script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="../bootstrap/dist/umd/popper.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>

<script>
    // Toggle Modal
    const openModalBtn = document.getElementById('openModalBtn');
    const closeModalBtn = document.getElementById('closeModalBtn');
    const closeModalX = document.getElementById('closeModalX');
    const medicineModal = document.getElementById('medicineModal');

    openModalBtn.addEventListener('click', () => {
        medicineModal.style.display = 'flex';
    });

    closeModalBtn.addEventListener('click', () => {
        medicineModal.style.display = 'none';
    });

    closeModalX.addEventListener('click', () => {
        medicineModal.style.display = 'none';
    });

    window.onclick = function(event) {
        if (event.target === medicineModal) {
            medicineModal.style.display = 'none';
        }
    };

    // Alert message fadeout after 3 seconds
    const message = document.getElementById('message');
    if (message) {
        setTimeout(() => {
            message.style.display = 'none';
        }, 3000);
    }
    
</script>
</body>
</html>

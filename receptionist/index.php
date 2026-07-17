<?php
include('../db.php');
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

// Pagination logic
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5; // Rows per page, default is 5
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;     // Current page number, default is 1
$offset = ($page - 1) * $limit;                            // Offset calculation

// Capture search input
$search = isset($_GET['search']) ? $_GET['search'] : ''; 

// Modify the query to include search logic if a search term is provided
$search_sql = "";
if (!empty($search)) {
    $search_sql = "WHERE patients.patient_id LIKE ? OR patients.firstname LIKE ?";
}

// Fetch the total number of users
$total_sql = "SELECT COUNT(*) AS total FROM patients $search_sql";
$stmt_total = $conn->prepare($total_sql);

if (!empty($search)) {
    $search_param = "%$search%";
    $stmt_total->bind_param("ss", $search_param, $search_param);
}

$stmt_total->execute();
$total_result = $stmt_total->get_result();
$total_row = $total_result->fetch_assoc();
$total_users = $total_row['total'];
$total_pages = ceil($total_users / $limit); // Calculate total pages

// Fetch users with pagination and search logic
$sql = "SELECT patients.patient_id, patients.firstname, patients.middlename, patients.gender 
        FROM patients 

        $search_sql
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
    <title>Receptionist Dashboard</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
    <style>
        .register-form {
            display: none;
            background-color: #f9f9f9;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.2);
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 1001;
            width: 50%;
            max-height: 90%;
            overflow-y: auto;
        }

        .modal-background {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }

        .register-form.active, .modal-background.active {
            display: block;
        }

        .close-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 24px;
            color: #333;
            cursor: pointer;
        }

        .table-container {
            position: relative;
        }

        #search {
            position: absolute;
            right: 0;
            margin-top: -40px;
            width: 300px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>

<!-- Topbar -->
<?php include 'topbar.php'; ?>
<!-- Sidebar -->
<?php include 'sidebar.php'; ?>

<!-- Main Content -->
<div id="mainContent" class="main-content">
    <div class="header">
        <h1>Dashboard</h1>
        <button id="registerNewUserBtn" class="btn btn-primary">Register New patient</button>
    </div>

    <div class="table-container">
        <form method="GET" id="paginationForm">
            <input type="text" id="search" name="search" placeholder="Search by ID or First Name..." value="<?= htmlspecialchars($search) ?>" class="form-control mb-3" style="width: 300px; float: right;">
            
            <!-- Rows per page dropdown -->
            <label for="rowsPerPage">Rows per page:</label>
            <select id="rowsPerPage" name="limit" class="form-control mb-3" style="width: auto; display: inline-block;">
                <option value="5" <?= $limit == 5 ? 'selected' : '' ?>>5</option>
                <option value="25" <?= $limit == 25 ? 'selected' : '' ?>>25</option>
                <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
                <option value="100" <?= $limit == 100 ? 'selected' : '' ?>>100</option>
            </select>
            <input type="hidden" name="page" value="<?= $page ?>">
        </form>

        <?php if(isset($_SESSION['message'])): ?>
            <div id="successMessage" class="alert alert-success">
                <?php 
                    echo $_SESSION['message']; 
                    unset($_SESSION['message']);
                ?>
            </div>
        <?php endif; ?>

        <!-- Users Table -->
        <table id="usersTable" class="table table-bordered">
            <thead>
                <tr>
                    <th>Patient ID</th>
                    <th>First Name</th>
                    <th>Middle Name</th>
                    <th>Gender</th>
                   
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row["patient_id"]) ?></td>
                            <td><?= htmlspecialchars($row["firstname"]) ?></td>
                            <td><?= htmlspecialchars($row["middlename"]) ?></td>
                            <td><?= htmlspecialchars($row["gender"]) ?></td>
                            
                            <td>
                            <a href='view_user.php?id=<?= urlencode($row["patient_id"]) ?>' class='btn btn-info btn-sm'>View</a>
                                <a href='edit_user.php?id=<?= urlencode($row["patient_id"]) ?>' class='btn btn-warning btn-sm'>Update</a>
                                <a href='delete_user.php?id=<?= urlencode($row["patient_id"]) ?>' class='btn btn-danger btn-sm' onclick='return confirm("Are you sure you want to delete this patient?");'>Delete</a>
             </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6">No patients found</td></tr>
                <?php endif; ?>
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
    </div>
</div>




<!-- Modal Background and Registration Form -->
<div class="modal-background" id="modalBackground"></div>
<div id="registerForm" class="register-form">
    <span class="close-btn">&times;</span>
    <h2>Register New Patient</h2>
    <form id="registerUserForm" method="post" action="register_user.php" enctype="multipart/form-data" onsubmit="return validateForm()">
       
    

    <label for="firstname">First Name:</label>
        <input type="text" id="firstname" name="firstname" class="form-control" 
            pattern="[A-Za-z]{2,}" title="First name must be at least 2 letters, Use letters only" required>

        <label for="middlename">Middle Name:</label>
        <input type="text" id="middlename" name="middlename" class="form-control" 
            pattern="[A-Za-z]{2,}" title="Middle name must be at least 2 letters,Use letters only" required>

        <label for="lastname">Last Name:</label>
      
        <input type="text" id="lastname" name="lastname" class="form-control" 
            pattern="[A-Za-z]{2,}" title="lastname must be at least 2 letters, Use letters only" required>

        <label for="gender">Gender:</label>
        <select id="gender" name="gender" class="form-control" required>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
            </select>

             <label for="age">Age:</label>
        <input type="number" id="age" name="age" class="form-control" min="0" required>






    <label for="phone">Phone:</label>
       <input type="text" id="phone" name="phone" class="form-control" 
       pattern="09[0-9]{8}|07[0-9]{8}" 
       title="Phone number must start with 09 or 07 and be 10 digits long" required>

       
        <!-- Region -->
        <label for="region">Region:</label>
        <input type="text" id="region" name="region" class="form-control" required>
        <span id="error-region" style="color: red;"></span>

        <!-- Zone -->
        <label for="zone">Zone:</label>
        <input type="text" id="zone" name="zone" class="form-control" required>
        <span id="error-zone" style="color: red;"></span>

        <!-- Woreda -->
        <label for="woreda">Woreda:</label>
        <input type="text" id="woreda" name="woreda" class="form-control" required>
        <span id="error-woreda" style="color: red;"></span>

        <!-- Kebele -->
        <label for="kebele">Kebele:</label>
        <input type="text" id="kebele" name="kebele" class="form-control" required>
        <span id="error-kebele" style="color: red;"></span>

       
        <button type="submit" class="btn btn-primary mt-3">Register</button>
    </form>
</div>

<!-- JavaScript for handling form validation -->
<script>
    function validateInput(inputId, errorId) {
        const input = document.getElementById(inputId).value;
        const errorMessage = document.getElementById(errorId);
        
        // Clear previous error message
        errorMessage.textContent = '';

        // Regular expression to check if input is all letters
        const lettersPattern = /^[A-Za-z]+$/;

        // Check if the input is letters and has at least 2 characters
        if (lettersPattern.test(input) && input.length >= 2) {
            return true; // Valid input (letters with at least 2 characters)
        } 
        // Check if the input is a number and greater than 0
        else if (!isNaN(input) && parseInt(input) > 0) {
            return true; // Valid input (integer greater than zero)
        } 
        else {
            errorMessage.textContent = 'Must be at least 2 letters or an integer greater than zero.';
            return false; // Invalid input
        }
    }

    function validateForm() {
        // Validate each field by its ID and show the error in the corresponding span
        const regionValid = validateInput('region', 'error-region');
        const zoneValid = validateInput('zone', 'error-zone');
        const woredaValid = validateInput('woreda', 'error-woreda');
        const kebeleValid = validateInput('kebele', 'error-kebele');

        // If all fields are valid, allow form submission; otherwise, prevent it
        return regionValid && zoneValid && woredaValid && kebeleValid;
    }
</script>








<!-- Footer -->
<?php include '../top_side_footer/footer.php'; ?>

<!-- JavaScript for handling form changes -->
<script>
    const searchInput = document.getElementById('search');

    // Submit the form when the user presses the "Enter" key
    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            document.getElementById('paginationForm').submit();
        }
    });

    // Handle changing rows per page
    document.getElementById('rowsPerPage').addEventListener('change', function() {
        document.getElementById('paginationForm').submit();
    });

    // Handle opening and closing of the registration form modal
    const modalBackground = document.getElementById('modalBackground');
    const registerForm = document.getElementById('registerForm');
    const registerNewUserBtn = document.getElementById('registerNewUserBtn');
    const closeBtn = document.querySelector('.close-btn');

    registerNewUserBtn.addEventListener('click', () => {
        modalBackground.classList.add('active');
        registerForm.classList.add('active');
    });

    closeBtn.addEventListener('click', () => {
        modalBackground.classList.remove('active');
        registerForm.classList.remove('active');
    });

    modalBackground.addEventListener('click', () => {
        modalBackground.classList.remove('active');
        registerForm.classList.remove('active');
    });
</script>

<!-- Bootstrap JS, jQuery -->
<script src="bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="bootstrap/dist/umd/popper.min.js"></script>
<script src="bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>
</body>
</html>

<?php $conn->close(); ?>

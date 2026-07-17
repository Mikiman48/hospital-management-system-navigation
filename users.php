<?php
include('db.php');
session_start();

$doctor_id = $_SESSION['user_id'];
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}


// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];

// Get role ID from the dropdown
$role_id = isset($_GET['role']) ? (int)$_GET['role'] : '';

// Pagination logic
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5; // Rows per page, default is 5
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1; // Current page number, default is 1
$offset = ($page - 1) * $limit; // Offset calculation

// Capture search input
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Modify the query to include search logic if a search term is provided
$search_sql = "";
if (!empty($search)) {
    $search_sql = "AND (users.user_id LIKE ? OR users.firstname LIKE ? OR roles.role_name LIKE ?)";
} elseif (!empty($role_id)) {
    $search_sql = "AND users.role_id = ?";
}

// Fetch the total number of users
$total_sql = "SELECT COUNT(*) AS total FROM users 
              JOIN roles ON users.role_id = roles.role_id 
              WHERE 1 $search_sql";
$stmt_total = $conn->prepare($total_sql);

if (!empty($search)) {
    $search_param = "%$search%";
    $stmt_total->bind_param("sss", $search_param, $search_param, $search_param);
} elseif (!empty($role_id)) {
    $stmt_total->bind_param("i", $role_id);
}
$stmt_total->execute();
$total_result = $stmt_total->get_result();
$total_row = $total_result->fetch_assoc();
$total_users = $total_row['total'];
$total_pages = ceil($total_users / $limit); // Calculate total pages

// Fetch users with pagination and search logic
$sql = "SELECT users.user_id, users.firstname, users.middlename, users.gender, roles.role_name 
        FROM users 
        JOIN roles ON users.role_id = roles.role_id
        WHERE 1 $search_sql
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);

if (!empty($search)) {
    $stmt->bind_param("sssii", $search_param, $search_param, $search_param, $limit, $offset);
} elseif (!empty($role_id)) {
    $stmt->bind_param("iii", $role_id, $limit, $offset);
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
    <title>Admin Dashboard</title>
    <link rel="icon" type="image/png" href="images/log.png" />
    <link href="bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="hms_css/sidebar_topbar_footer.css">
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

        /* Show form when active */
        .register-form.active {
            display: block;
        }

        .modal-background.active {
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
            <button id="registerNewUserBtn" class="btn btn-primary">Register New User</button>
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
            <?php if (isset($_SESSION['message'])): ?>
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
                        <th>User ID</th>
                        <th>First Name</th>
                        <th>Middle Name</th>
                        <th>Gender</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row["user_id"]) ?></td>
                                <td><?= htmlspecialchars($row["firstname"]) ?></td>
                                <td><?= htmlspecialchars($row["middlename"]) ?></td>
                                <td><?= htmlspecialchars($row["gender"]) ?></td>
                                <td><?= htmlspecialchars($row["role_name"]) ?></td>
                                <td>
                                    <a href='view_user.php?id=<?= urlencode($row["user_id"]) ?>' class='btn btn-info btn-sm'>View</a>
                                    <a href='edit_user.php?id=<?= urlencode($row["user_id"]) ?>' class='btn btn-warning btn-sm'>Update</a>
                                    <a href='delete_user.php?id=<?= urlencode($row["user_id"]) ?>' class='btn btn-danger btn-sm' onclick='return confirm("Are you sure you want to delete this user?");'>Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">No users found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Pagination Controls -->
            <nav>
                <ul class="pagination">
                    <!-- Previous Page Link -->
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page - 1 ?>&limit=<?= $limit ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($role_id) ?>">Previous</a>
                        </li>
                    <?php endif; ?>

                    <!-- Page Numbers -->
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?= $page == $i ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&limit=<?= $limit ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($role_id) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>

                    <!-- Next Page Link -->
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page + 1 ?>&limit=<?= $limit ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($role_id) ?>">Next</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </div>

    <div class="modal-background" id="modalBackground"></div>
    <div id="registerForm" class="register-form">
        <span class="close-btn">&times;</span>
        <h2>Register New User</h2>
          <form id="registerUserForm" method="post" action="register_user.php" enctype="multipart/form-data">
        <label for="role">Role:</label>
        <select id="role" name="role" class="form-control" required>
            <?php
            // Fetch roles
 $roles_sql = "SELECT role_id, role_name 
              FROM roles 
              WHERE role_name != 'Nurse'";

$roles_result = $conn->query($roles_sql);

if ($roles_result && $roles_result->num_rows > 0) {
    while ($role = $roles_result->fetch_assoc()) {
        echo "<option value='" . htmlspecialchars($role["role_id"]) . "'>"
           . htmlspecialchars($role["role_name"]) .
           "</option>";
    }
}

            ?>
        </select>

        <label for="firstname">First Name:</label>
        <input type="text" id="firstname" name="firstname" class="form-control" 
            pattern="[A-Za-z]{2,}" title="First name must be at least 2 letters, Use letters only" required>

        <label for="middlename">Middle Name:</label>
        <input type="text" id="middlename" name="middlename" class="form-control" 
            pattern="[A-Za-z]{2,}" title="Middle name must be at least 2 letters,Use letters only" required>

        <label for="lastname">Last Name:</label>
      
        <input type="text" id="lastname" name="lastname" class="form-control" 
            pattern="[A-Za-z]{2,}" title="lastname must be at least 2 letters, Use letters only" required>

<label for="email">Email:</label>
<input type="email" id="email" name="email" class="form-control" 
    pattern="[a-zA-Z0-9._%+-]+@(gmail\.com|hotmail\.com|outlook\.com)" 
    title="Email must be a valid @gmail.com, @hotmail.com, or @outlook.com address" required>



        <label for="gender">Gender:</label>
        <select id="gender" name="gender" class="form-control" required>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
        </select>

        <label for="department">Department:</label>
        <input type="text" id="department" name="department" class="form-control" 
            pattern="[A-Za-z]{2,}" title="department must be at least 2 letters,Use letters only" required>
        <label for="age">Age:</label>
        <input type="number" id="age" name="age" class="form-control" min="0" required>

        <label for="salary">Salary:</label>
        <input type="number" id="salary" name="salary" class="form-control" step="0.01"  min="1000" required>

        <label for="phone">Phone:</label>
       <input type="text" id="phone" name="phone" class="form-control" 
       pattern="09[0-9]{8}|07[0-9]{8}" 
       title="Phone number must start with 09 or 07 and be 10 digits long" required>


        <label for="profile_image">Profile Image:</label>
        <div class="image-upload-wrapper">
            <img id="imagePreview" class="image-preview" src="#" alt="Profile Image Preview" style="display: none;">
            <label for="profile_image_input" class="upload-text">Upload Image</label>
            <input type="file" id="profile_image_input" name="profile_image" accept="image/*">
        </div>

        <button type="submit" class="btn btn-primary mt-3">Register User</button>
    </form>
    </div>

    <!-- Footer -->
    <?php include 'top_side_footer/footer.php'; ?>

    <!-- JavaScript for handling form changes -->
    <script>
        const searchInput = document.getElementById('search');

        // Submit the form when the user presses the "Enter" key
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault(); // Prevent the default form submission
                // Get the selected role from the dropdown
                const role = document.getElementById('role').value;
                // Update the URL to include the role parameter
                const url = `?page=1&limit=${document.getElementById('rowsPerPage').value}&search=${encodeURIComponent(searchInput.value)}&role=${encodeURIComponent(role)}`;
                window.location.href = url; // Redirect to the updated URL 
            }
        });

        // Handle changing rows per page
        document.getElementById('rowsPerPage').addEventListener('change', function() {
            document.getElementById('paginationForm').submit(); // Submit form when rows per page is changed
        });

        // Preview the selected profile image
        const imageInput = document.getElementById('profile_image_input');
        const imagePreview = document.getElementById('imagePreview');
        imageInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    imagePreview.src = e.target.result;
                    imagePreview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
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

    <script>
        function confirmDelete() {
            return confirm("Are you sure you want to delete this user?");
        }

        document.addEventListener('DOMContentLoaded', () => {
            const modalBackground = document.getElementById('modalBackground');
            const registerForm = document.getElementById('registerForm');
            const registerNewUserBtn = document.getElementById('registerNewUserBtn');
            const closeBtn = document.querySelector('.close-btn');
            const imageInput = document.getElementById('profile_image_input');
            const imagePreview = document.getElementById('imagePreview');
            //   const registerUserForm = document.getElementById('registerUserForm');

            // Show the form and modal background when the button is clicked
            registerNewUserBtn.addEventListener('click', () => {
                modalBackground.classList.add('active');
                registerForm.classList.add('active');
            });

            // Hide the form and modal background when the close button or background is clicked
            closeBtn.addEventListener('click', () => {
                modalBackground.classList.remove('active');
                registerForm.classList.remove('active');
                registerUserForm.reset(); // Clear the form fields
            });

            modalBackground.addEventListener('click', () => {
                modalBackground.classList.remove('active');
                registerForm.classList.remove('active');
                registerUserForm.reset(); // Clear the form fields
            });

            // Clear the form fields on form submission
            document.getElementById('registerUserForm').addEventListener('submit', function(event) {
                let hasErrors = false;

                // Clear previous error messages
                const errorElements = document.querySelectorAll('.error-message');
                errorElements.forEach(el => el.textContent = '');

                // Validate first name
                const firstname = document.getElementById('firstname').value;
                if (firstname.length <= 1 || !/^[a-zA-Z]+$/.test(firstname)) {
                    document.getElementById('firstnameError').textContent = "First name must be more than 1 letter and contain only letters.";
                    hasErrors = true;
                }

                // Validate middle name
                const middlename = document.getElementById('middlename').value;
                if (middlename.length > 0 && !/^[a-zA-Z]+$/.test(middlename)) {
                    document.getElementById('middlenameError').textContent = "Middle name must contain only letters if provided.";
                    hasErrors = true;
                }

                // Validate last name
                const lastname = document.getElementById('lastname').value;
                if (lastname.length <= 1 || !/^[a-zA-Z]+$/.test(lastname)) {
                    document.getElementById('lastnameError').textContent = "Last name must be more than 1 letter and contain only letters.";
                    hasErrors = true;
                }

                // Validate department
                const department = document.getElementById('department').value;
                if (department.length <= 1 || !/^[a-zA-Z]+$/.test(department)) {
                    document.getElementById('departmentError').textContent = "Department must be more than 1 letter and contain only letters.";
                    hasErrors = true;
                }

                // Validate age
                const age = document.getElementById('age').value;
                if (!/^\d+$/.test(age) || age <= 0) {
                    document.getElementById('ageError').textContent = "Age must be a positive number greater than 0.";
                    hasErrors = true;
                }

                // Validate salary
                const salary = document.getElementById('salary').value;
                if (!/^\d+(\.\d{1,2})?$/.test(salary) || salary <= 0) {
                    document.getElementById('salaryError').textContent = "Salary must be a positive number greater than 0.";
                    hasErrors = true;
                }

                // Validate phone number
                const phone = document.getElementById('phone').value;
                if (!/^(09|07)\d{8}$/.test(phone)) {
                    document.getElementById('phoneError').textContent = "Phone number must be a 10-digit number starting with 09 or 07.";
                    hasErrors = true;
                }

                // Prevent form submission if there are errors
                if (hasErrors) {
                    event.preventDefault();
                } else {
                    setTimeout(() => {
                        this.reset(); // Clear the form fields after submission
                        document.getElementById('modalBackground').classList.remove('active');
                        document.getElementById('registerForm').classList.remove('active');
                    }, 100);
                }
            });
            // Preview the selected image
            imageInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        imagePreview.src = e.target.result;
                        imagePreview.style.display = 'block';
                    }
                    reader.readAsDataURL(file);
                }
            });

            // Auto-hide the success message after 3 seconds
            const successMessage = document.getElementById('successMessage');
            if (successMessage) {
                setTimeout(() => {
                    successMessage.style.display = 'none';
                }, 3000);
            }



        });
    </script>
    <!-- Footer -->
    <?php include 'top_side_footer/footer.php'; ?>

    <!-- Bootstrap JS, jQuery -->
    <script src="bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="bootstrap/dist/umd/popper.min.js"></script>
    <script src="bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="hms_js/doctor.js"></script>
</body>

</html>

<?php $conn->close(); ?>
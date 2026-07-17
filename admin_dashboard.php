<?php
include('db.php');
session_start();

// Ensure that the session is started and user_id is set
if (!isset($_SESSION['user_id'])) {
    die("User is not logged in");
}

$doctor_id = $_SESSION['user_id'];

// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();

if ($doctor) {
    $doctor_firstname = $doctor['firstname'];
} else {
    $doctor_firstname = "No name found";
}

// Fetch roles, counts, and users
$roles = ['Admin', 'Receptionist', 'Doctor', 'Pharmacist', 'Lab Technician', 'Accountant', 'Report Generator', 'Identifier'];
$counts = [];
$users_by_role = [];
$role_ids = [];

foreach ($roles as $role) {
    // Fetch role_id and count of users per role
    $sql = "SELECT r.role_id, COUNT(*) as count FROM users u JOIN roles r ON u.role_id = r.role_id WHERE r.role_name = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $counts[$role] = $row['count'];
    $role_ids[$role] = $row['role_id']; // Fetch the role_id for each role

    // Fetch user details per role
    $sql_users = "SELECT u.username, u.user_id, CONCAT(u.firstname, ' ', u.lastname) as fullname, u.phone FROM users u JOIN roles r ON u.role_id = r.role_id WHERE r.role_name = ?";
    $stmt = $conn->prepare($sql_users);
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $result_users = $stmt->get_result();
    $users_by_role[$role] = $result_users->fetch_all(MYSQLI_ASSOC);
}

// Fetch admin details
$sql = "SELECT u.username, u.user_id FROM users u JOIN roles r ON u.role_id = r.role_id WHERE r.role_name = 'Admin' LIMIT 1";
$result = $conn->query($sql);
$admin = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="icon" type="image/png" href="images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    
	 <link rel="stylesheet" href="Font-Awesome-5.15.4/css/all.min.css">
  <link rel="stylesheet" href="hms_css/sidebar_topbar_footer.css">
    <!-- Custom CSS -->
    <style>
        /* Colorful Card Styling */
        .card {
            border-radius: 10px; 
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
            color: #fff; /* Ensure text is white for contrast */
        }

        .card:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.3);
        }

        /* Specific colors for each role card */
        .card.Admin { background-color: #007bff; } /* Blue for Admin */
        .card.Receptionist { background-color: #28a745; } /* Green for Receptionist */
        .card.Doctor { background-color: #dc3545; } /* Red for Doctor */
        .card.Pharmacist { background-color: #ffc107; } /* Yellow for Pharmacist */
        .card.Lab-Technician { background-color: #17a2b8; } /* Teal for Lab Technician */
        .card.Accountant { background-color: #fd7e14; } /* Orange for Accountant */
        .card.Report-Generator { background-color: #343a40; } /* Dark for Report Generator */
        .card.Identifier { background-color: #6c757d; } /* Grey for Identifier */

        /* Modal Styling */
        .user-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1001;
            justify-content: center;
            align-items: center;
        }

        .user-modal-content {
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            width: 50%;
            max-height: 80vh;
            overflow-y: auto;
        }

        .user-modal table {
            width: 100%;
            border-collapse: collapse;
        }

        .user-modal th, .user-modal td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        .user-modal th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Top Bar -->
    <?php include 'topbar.php'; ?>

    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div id="mainContent" class="main-content">
        <div class="container-fluid">
            <h1 class="mb-4">Admin Dashboard</h1>

            <div class="row">
                <?php foreach ($counts as $role => $count): ?>
                    <div class="col-md-3 mb-4">
                        <div class="card <?php echo str_replace(' ', '-', $role); ?>" data-role-id="<?php echo $role_ids[$role]; ?>" onclick="showUsers('<?php echo $role; ?>')">
                            <div class="card-body">
                                <h3 class="card-title"><?php echo htmlspecialchars($role); ?></h3>
                                <p class="card-text"><?php echo htmlspecialchars($count); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- User Modal -->
    <div id="userModal" class="user-modal">
        <div class="user-modal-content">
            <h4 id="roleTitle"></h4>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Phone</th>
                    </tr>
                </thead>
                <tbody id="userTableBody">
                    <!-- User details will be injected here -->
                </tbody>
            </table>
            <button class="btn btn-primary mt-3" onclick="closeModal()">Close</button>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'top_side_footer/footer.php'; ?>

    <!-- Bootstrap JS, jQuery -->
    <script src="bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="bootstrap/dist/umd/popper.min.js"></script>
    <script src="bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <!-- Custom JS for Table Display -->
    <script>
        const usersByRole = <?php echo json_encode($users_by_role); ?>;

        function showUsers(role) {
            document.getElementById('roleTitle').innerText = role + 's';
            const userTableBody = document.getElementById('userTableBody');
            userTableBody.innerHTML = ''; // Clear existing table rows

            usersByRole[role].forEach(user => {
                const row = document.createElement('tr');

                const idCell = document.createElement('td');
                idCell.textContent = user.user_id;
                row.appendChild(idCell);

                const nameCell = document.createElement('td');
                nameCell.textContent = user.fullname;
                row.appendChild(nameCell);

                const phoneCell = document.createElement('td');
                phoneCell.textContent = user.phone;
                row.appendChild(phoneCell);

                userTableBody.appendChild(row);
            });

            document.getElementById('userModal').style.display = 'flex'; // Show the modal
        }

        function closeModal() {
            document.getElementById('userModal').style.display = 'none'; // Hide the modal
        }

        document.getElementById('hamburgerIcon').addEventListener('click', function () {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');

            sidebar.classList.toggle('sidebar-collapsed');
            mainContent.classList.toggle('main-content-collapsed');
        });
    </script>
</body>
</html>

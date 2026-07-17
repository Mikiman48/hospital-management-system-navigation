<?php
include('../db.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>users Report</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <style>
        /* Add the same styles as in your original file here */
        /* Top Bar, Sidebar, Main Content, Table styling, Footer, Modal, and Custom styles */
    </style>
</head>
<body>

<!-- Top Bar -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <a class="navbar-brand" href="#">
        <img src="images/loggo.png" width="40" height="40" alt="Logo">
    </a>
    <div class="navbar-title">
        Debre Tabor Comprehensive Specialized HOSPITAL MANAGEMENT SYSTEM
    </div>
    <ul class="navbar-nav ml-auto">
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdownMenuLink" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                Admin
            </a>
            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
                <a class="dropdown-item" href="#">Profile</a>
                <a class="dropdown-item" href="#">Settings</a>
                <a class="dropdown-item" href="logout.php">Logout</a>
            </div>
        </li>
    </ul>
</nav>

<!-- Sidebar -->
<div id="sidebar" class="sidebar">
    <div class="hamburger-icon" id="hamburgerIcon">&#9776;</div>
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link" href="admin_dashboard.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="users.php">
                <i class="fas fa-users"></i> Users
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="room.php">
                <i class="fas fa-door-open"></i> Rooms
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="schedule/view_schedule.php">
                <i class="fas fa-calendar-alt"></i> Schedule
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </li>
    </ul>
</div>

<!-- Main Content -->
<div id="mainContent" class="main-content">
    <div class="heade">
        <button id="registerNewusersBtn">Register new users</button>
        <input type="text" id="search" placeholder="Search users...">
    </div>

    <?php if(isset($_SESSION['message'])): ?>
        <div id="successMessage" class="message success">
            <?php 
                echo $_SESSION['message']; 
                unset($_SESSION['message']);
            ?>
        </div>
    <?php endif; ?>

    <div class="table-container">
        <table id="usersTable">
            <thead>
                <tr>
                    <th>user ID</th>
                    <th>First Name</th>
                    <th>Last Name</th>
                    <th>Gender</th>
                    <th>Role</th>
                    <th>Department</th>
                    <th>Age</th>
                    <th>Salary</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Fetch users members
                $sql = "SELECT users.user_id, users.firstname, users.lastname, users.gender, roles.role_name, users.department, users.age, users.salary
                        FROM users
                        JOIN roles ON users.role_id = roles.role_id";
                $result = $conn->query($sql);

                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . $row["user_id"] . "</td>";
                        echo "<td>" . $row["firstname"] . "</td>";
                        echo "<td>" . $row["lastname"] . "</td>";
                        echo "<td>" . $row["gender"] . "</td>";
                        echo "<td>" . $row["role_name"] . "</td>";
                        echo "<td>" . $row["department"] . "</td>";
                        echo "<td>" . $row["age"] . "</td>";
                        echo "<td>" . $row["salary"] . "</td>";
                        echo "<td>
                                <a href='view_user.php?id=" . $row["user_id"] . "'>View</a> |
                                <a href='edit_user.php?id=" . $row["user_id"] . "'>Update</a> |
                                <a href='delete_user.php?id=" . $row["user_id"] . "'>Delete</a>
                              </td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='9'>No users found</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Footer -->
<footer class="footer">
    <p>&copy; <?php echo date("Y"); ?> Admin Dashboard. All Rights Reserved.</p>
</footer>

<!-- Modal for Registration Form -->
<div id="registerForm" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <form id="registerusersForm" method="post" action="register_users.php">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>

            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>

            <label for="role">Role:</label>
            <select id="role" name="role" required>
                <?php
                // Fetch roles
                $sql = "SELECT role_id, role_name FROM roles";
                $result = $conn->query($sql);

                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        echo "<option value='" . $row["role_id"] . "'>" . $row["role_name"] . "</option>";
                    }
                }
                ?>
            </select>

            <label for="firstname">First Name:</label>
            <input type="text" id="firstname" name="firstname" required>

            <label for="lastname">Last Name:</label>
            <input type="text" id="lastname" name="lastname" required>

            <label for="gender">Gender:</label>
            <select id="gender" name="gender" required>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
            </select>

            <label for="department">Department:</label>
            <input type="text" id="department" name="department" required>

            <label for="age">Age:</label>
            <input type="number" id="age" name="age" required>

            <label for="salary">Salary:</label>
            <input type="number" id="salary" name="salary" step="0.01" required>

            <button type="submit">Register</button>
        </form>
    </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

<script>
    // JavaScript to handle the sidebar toggle
    document.getElementById('hamburgerIcon').addEventListener('click', function () {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        sidebar.classList.toggle('sidebar-collapsed');
        mainContent.classList.toggle('main-content-collapsed');
    });

    // JavaScript for modal handling
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('registerForm');
        const btn = document.getElementById('registerNewusersBtn');
        const span = document.getElementsByClassName('close')[0];

        btn.onclick = function () {
            modal.style.display = 'block';
        }

        span.onclick = function () {
            modal.style.display = 'none';
        }

        window.onclick = function (event) {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }
    });
</script>
</body>
</html>

<!-- sidebar.php -->
<div id="sidebar" class="sidebar">
    <div class="hamburger-icon" id="hamburgerIcon">&#9776;</div> <!-- Hamburger Icon -->
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link" href="director_dashboard.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="room.php">
                <i class="fas fa-users"></i> Room
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="view_schedule.php">
                <i class="fas fa-calendar-alt"></i> Schedule
            </a>
        </li>
        <!-- Report Section with Dropdown -->
        <li class="nav-item">
            <a class="nav-link" data-toggle="collapse" href="#reportSubmenu" role="button" aria-expanded="false" aria-controls="reportSubmenu">
                <i class="fas fa-file-alt"></i> Report
            </a>
            <ul class="collapse" id="reportSubmenu">
                <li class="nav-item">
                    <a class="nav-link" href="patient_report.php">Patient Report</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="payment_report.php">Payment Report</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="stuff_report.php">Staff Report</a>
                </li>
            </ul>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="change_username_password.php">
                <i class="fas fa-key"></i> Change Password
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="../logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </li>
    </ul>
</div>

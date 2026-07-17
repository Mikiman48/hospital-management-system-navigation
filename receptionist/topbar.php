<!-- topbar.php -->
<nav class="navbar navbar-expand-lg navbar-dark topbar-box" style="padding-left: 0;">
    <a class="navbar-brand" href="#"style="margin-left: 10px; padding-left: 10px;">
        <img src="../images/log.png" width="40" height="40" alt="Logo">
    </a>
   
    <ul class="navbar-nav ml-auto">
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdownMenuLink" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <img src="../images/doctor.jpeg" alt="Profile Picture" class="profile-picture">
                <?php echo htmlspecialchars($doctor_firstname); ?>
            </a>
            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
               
                <a class="dropdown-item" href="change_username_password.php">Settings</a>
                <a class="dropdown-item" href="../logout.php">Logout</a>
            </div>
        </li>
    </ul>
</nav>


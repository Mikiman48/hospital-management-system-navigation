<?php
include '../db.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DTCSHMS</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
	 <link rel="stylesheet" href="schedule_css/view_shedule.css">
	
	<style>
	body {
    font-family: Arial, sans-serif;
    margin: 0;
    padding: 0;
	background:white;
}

/* Sidebar Container */
.sidebar {
    width: 200px; /* Adjust width as needed */
    background: #2c3e50; /* Gradient background from pink to orange */
    position: fixed;
    color: #ffffff; /* White text color */
    height: 100vh;
    padding: 20px;
    box-sizing: border-box; /* Ensure padding is included in the width */
    text-align: center; /* Center the text inside the sidebar */
}

/* Sidebar List */
.sidebar ul {
    list-style-type: none;
    padding: 0;
    margin: 110px;
    display: flex;
    flex-direction: column; /* Align items vertically */
    align-items: center; /* Center items horizontally */
}

/* Sidebar List Items */
.sidebar ul li {
    margin: 15px 0; /* Spacing between items */
    font-weight: bold;
    font-family: 'Georgia', serif; /* Stylish font style */
}

/* Sidebar Links */
.sidebar ul li a {
    color: #ffffff; /* White text color */
    text-decoration: none;
    display: block; /* Ensure links take up full width */
    padding: 12px 20px; /* Padding for better click area */
    border-radius: 25px; /* Rounded corners for a button-like appearance */
    transition: background 0.3s ease, color 0.3s ease, transform 0.3s ease; /* Smooth transition effects */
    background-color: #ff5722; /* Base background color for links */
}

/* Hover Effect for Links */
.sidebar ul li a:hover {
    background-color: #ff7043; /* Slightly lighter orange on hover */
    color: #ffffff; /* Ensure text color stays white on hover */
    transform: scale(1.05); /* Slightly enlarge link on hover */
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3); /* Add a shadow for a lift effect */
}

/* Active Link Styling */
.sidebar ul li a.active {
    background-color: #00bcd4; /* Bright cyan color for the active link */
    color: #ffffff; /* White text color */
}


.header {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%; /* Full width of the viewport */
    background: purple; /* Ensure background is solid to avoid text overlap */
    z-index: 1000; /* Ensure it stays above other content */
    padding: 10px 0; /* Adjust as needed */
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); /* Optional: Adds a shadow for better separation */
}



.heade {
    display: flex;
    justify-content: space-between;
    margin-top: 40px;
}
.main-content {
    margin-left: 200px;
    padding: 20px;
    padding-top: 80px; /* Adjust based on the header height */
    background: #f4f4f4; /* Adjust as needed */
}

/* Table styling within .main-content */
.main-content table {
    width: 100%;
    border-collapse: collapse;
    border-radius: 12px; /* Rounded corners */
    overflow: hidden; /* Ensures rounded corners are respected */
    margin-top: 20px; /* Space above the table */
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.3); /* Deep shadow for impact */
}

/* Header row styling */
.main-content th {
    background: linear-gradient(135deg, #ff4081, #ff6f61); /* Gradient from pink to coral */
    color: white; /* White text color */
    padding: 15px 20px; /* Padding for spacious look */
    font-size: 18px; /* Larger font size */
    text-align: center; /* Center text */
    font-weight: bold; /* Bold text */
    text-transform: uppercase; /* Uppercase text */
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2); /* Subtle shadow */
}

/* Data cell styling */
.main-content td {
    padding: 15px 20px; /* Padding for spacious look */
    color: purpule; /* green text color */
    font-size: 20px; /* Slightly larger font size */
	font-weight:bold;
    text-align: center; /* Center text */
    position: relative; /* Position for overlay effect */
    overflow: hidden; /* Hide overflowing content */
    border: 2px solid #ddd; /* Light gray border for cells */
}

/* Colorful cell backgrounds */
.main-content td:nth-child(1) {
    background: linear-gradient(green, yellow, red); /*green,yelow,red  */
}

.main-content td:nth-child(2) {
    background: linear-gradient(white, white,white); /* Bright green gradient */
}

.main-content td:nth-child(3) {
    background: linear-gradient(135deg, #2196f3, #1976d2); /* Bright blue gradient */
}

.main-content td:nth-child(4) {
    background: linear-gradient(135deg, #ff5722, #e64a19); /* Bright orange gradient */
}

.main-content td:nth-child(5) {
    background: linear-gradient(135deg, #9c27b0, #7b1fa2); /* Bright purple gradient */
}

/* Hover effect for cells */
.main-content td:hover {
    background: rgba(0, 0, 0, 0.1); /* Slight darkening on hover */
    transition: background 0.3s ease; /* Smooth transition */
}

/* Row coloring */
.main-content tr:nth-child(even) {
    background: #f9f9f9; /* Light gray for even rows */
}

.main-content tr:nth-child(odd) {
    background: #ffffff; /* White for odd rows */
}

/* Hover effect for rows */
.main-content tr:hover {
    background: rgba(0, 0, 0, 0.05); /* Very light gray background on hover */
}


		.message {
    padding: 10px;
    margin-bottom: 20px;
    border-radius: 5px;
    font-size: 16px;
}

.message.success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

</style>
</head>
<body>
<div class="header">
<table>
<tr style="height:10px;width:1300px;border-radius:12px;background: url(../images/tlbb.png) repeat-x left top;">

<td><img src="../images/loggo.png" width="140px" height="100px" align="left" style="margin-left:10px"></td>

<td><img src="../images/des.png" width="1300px" height="100px" style="margin-left:30px;margin-top:0px" align="center"></td>
</tr>
</table>
</div>




    <div class="sidebar">
        <ul>
            
            <li><a href="../admin_dashboard.php"id="usersLink">Dashboard</a></li>
            <li><a href="../users.php"id="usersLink">Users</a></li>
            <li><a href="../room.php"id="usersLink">Rooms</a></li>
            <li><a href="view_schedule.php"id="usersLink">Schedule</a></li>
				<li><a href="logout.php">Logout</a></li>
       
        </ul>
    </div>
    <div class="main-content">
	
		
		 <div class="heade">
        <h1>User shedule</h1>
         </div>
		 <?php if(isset($_SESSION['message'])): ?>
            <div id="successMessage" class="message success">
                <?php 
                    echo $_SESSION['message']; 
                    unset($_SESSION['message']);
                ?>
            </div>
        <?php endif; ?>
	<?php
include('../db.php');
$sql = "SELECT role_id, role_name FROM roles WHERE role_name IN ('Doctor', 'Nurse', 'Receptionist', 'Pharmacist', 'Lab Technician', 'Accountant','identifier')";
$result = $conn->query($sql);

echo '<table border="1">';
echo '<tr><th>User</th><th>View</th></tr>';

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        echo '<tr>';
        echo '<td>' . $row["role_name"] . '</td>';
        echo '<td><a href="view_individual_user_schedule.php?role_id=' . $row["role_id"] . '">View Schedule</a></td>';
        echo '</tr>';
    }
} else {
    echo "0 results";
}
echo '</table>';

$conn->close();?>
	
    </div>
    
	<script>
	document.addEventListener('DOMContentLoaded', () => {
   
    // Hide success message after 3 seconds
    const successMessage = document.getElementById('successMessage');
    if (successMessage) {
        setTimeout(() => {
            successMessage.style.display = 'none';
        }, 3000);
    }
});

	</script>
    
    </body>
</html>
<?php

?>

<?php
include('db.php');
session_start();
$doctor_id = $_SESSION['user_id'];

// Fetch the doctor's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_firstname = $doctor['firstname'];

if (isset($_GET['id'])) {
    $user_id = $_GET['id'];

    // Fetch user details
    $sql = "SELECT users.*, roles.role_name FROM users JOIN roles ON users.role_id = roles.role_id WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!$user) {
        echo "User not found.";
        exit;
  
    }

   // Fetch all roles EXCEPT Nurse
$roles_sql = "SELECT role_id, role_name FROM roles WHERE role_id != 6";
$roles_result = $conn->query($roles_sql);

} else {
    echo "No user ID specified.";
    exit();
}

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $firstname = $_POST['firstname'];
	$middlename = $_POST['middlename'];
    $lastname = $_POST['lastname'];
	$email=$_POST['email'];
    $phone = $_POST['phone'];
    $department = $_POST['department'];
    $salary = $_POST['salary'];
    $age = $_POST['age'];
    $gender = $_POST['gender'];
    $role_id = $_POST['role'];
    $profile_image = $_FILES['profile_image']['name'];

    // Validate phone number
    if (!preg_match('/^(09|07)\d{8}$/', $phone)) {
        echo "Invalid phone number. It must start with 09 or 07 and be 10 digits long.";
        exit;
    }

    // Handle profile image upload if a new image is uploaded
    if ($profile_image) {
        $target_dir = "uploads/";
        $target_file = basename($_FILES["profile_image"]["name"]);

        // Check if file is an image
        $check = getimagesize($_FILES["profile_image"]["tmp_name"]);
        if ($check !== false) {
            // Check if file already exists
            if (file_exists($target_file)) {
                echo "Sorry, file already exists.";
                exit;
            }

            // Check file size (2MB limit)
            if ($_FILES["profile_image"]["size"] > 2097152) {
                
            $_SESSION['message'] = "File is too large.";
            header("Location: users.php");
            exit();
       
            
            }

            // Allow certain file formats
            $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
            if ($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif") {
                echo "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
                exit;
            }

            // Move uploaded file to the "uploads" directory
            if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
                $profile_image_path = $target_file; // Save the path to the image
            } else {
                echo "Sorry, there was an error uploading your file.";
                exit;
            }
        } else {
            echo "File is not an image.";
            exit;
        }
    } else {
        $profile_image_path = $user['profile_image']; // Keep existing image if no new image is uploaded
    }

    // Update user details
    $sql = "UPDATE users SET firstname = ?,middlename = ?, lastname = ?, email = ?,phone = ?, department = ?, salary = ?, age = ?, gender = ?, profile_image = ?, role_id = ? WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssdsdissii", $firstname,$middlename, $lastname,$email, $phone, $department, $salary, $age, $gender, $profile_image_path, $role_id, $user_id);
    $stmt->execute();


    // Redirect back to the users list or show a success message
    $_SESSION['message'] = 'User details updated successfully!';
    header('Location: users.php');
    exit();
}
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
    <style>
        .form-container {
            background-color: #f9f9f9;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.2);
            margin-top: 20px;
        }

        .form-container h2 {
            margin-bottom: 20px;
        }

        .form-group label {
            font-weight: bold;
        }

        .img-thumbnail {
            display: block;
            margin-top: 10px;
        }

        .reset-btn {
            margin-right: 10px;
        }

        .update-btn {
            display: block;
            width: 100%;
            margin-top: 20px;
        }
    </style>
</head>
<body>

<!-- Topbar -->
<?php include 'topbar.php'; ?>
<!-- End of Topbar -->

<!-- Sidebar -->
<?php include 'sidebar.php'; ?>
<!-- End of Sidebar -->

<!-- Main Content -->
<div id="mainContent" class="main-content">
    <div class="container">
        <div class="form-container">
            <h2>Edit User</h2>
            <form method="post" action="edit_user.php?id=<?php echo $user_id; ?>" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="firstname">First Name:</label>
                    <input type="text" id="firstname" name="firstname" class="form-control" value="<?php echo htmlspecialchars($user['firstname']); ?>" required>
                </div>
				 <div class="form-group">
                    <label for="middlename">Middle Name:</label>
                    <input type="text" id="middlename" name="middlename" class="form-control" value="<?php echo htmlspecialchars($user['middlename']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="lastname">Last Name:</label>
                    <input type="text" id="lastname" name="lastname" class="form-control" value="<?php echo htmlspecialchars($user['lastname']); ?>" required>
                </div>
				 <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone:</label>
                    <input type="text" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>" pattern="^(09|07)\d{8}$" title="Phone number must start with 09 or 07 and be 10 digits long." >
                </div>
                <div class="form-group">
                    <label for="department">SpecializATION:</label>
                    <input type="text" id="department" name="department" class="form-control" value="<?php echo htmlspecialchars($user['department']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="salary">Salary:</label>
                    <input type="number" id="salary" name="salary" class="form-control" step="0.01" value="<?php echo htmlspecialchars($user['salary']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="age">Age:</label>
                    <input type="number" id="age" name="age" class="form-control" value="<?php echo htmlspecialchars($user['age']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="gender">Gender:</label>
                    <select id="gender" name="gender" class="form-control" required>
                        <option value="Male" <?php if ($user['gender'] == 'Male') echo 'selected'; ?>>Male</option>
                        <option value="Female" <?php if ($user['gender'] == 'Female') echo 'selected'; ?>>Female</option>
                        <option value="Other" <?php if ($user['gender'] == 'Other') echo 'selected'; ?>>Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="role">Role:</label>
                    <select id="role" name="role" class="form-control" required>
                        <?php while ($role = $roles_result->fetch_assoc()): ?>
                            <option value="<?php echo $role['role_id']; ?>" <?php if ($user['role_id'] == $role['role_id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($role['role_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="profile_image">Profile Image:</label>
                    <input type="file" id="profile_image" name="profile_image" class="form-control">
                    <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile Image" class="img-thumbnail mt-2" width="150">
                </div>
                <button type="submit" class="btn btn-primary update-btn">Update User</button>
            </form>
        </div>
    </div>
</div>
<!-- End of Main Content -->

<!-- Footer -->
<?php include 'top_side_footer/footer.php'; ?>
<!-- End of Footer -->
 <!-- Bootstrap JS, jQuery -->
    <script src="bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="bootstrap/dist/umd/popper.min.js"></script>
    <script src="bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="hms_js/doctor.js"></script>

</body>
</html>

<?php
$conn->close();
?>

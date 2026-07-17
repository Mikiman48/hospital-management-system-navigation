<?php
include('../db.php');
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
    $patient_id = $_GET['id'];

    // Fetch patient details based on patient_id
    $sql = "SELECT * FROM patients WHERE patient_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $patient = $result->fetch_assoc();
    } else {
        echo "No patient found";
        exit;
    }
}

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $firstname = $_POST['firstname'];
    $middlename = $_POST['middlename'];
    $lastname = $_POST['lastname'];
    $gender = $_POST['gender'];
    $age = $_POST['age'];
    $region = $_POST['region'];
    $zone = $_POST['zone'];
    $kebele = $_POST['kebele'];
    $woreda = $_POST['woreda'];
    $phone = $_POST['phone'];
    $profile_image = $_FILES['photo']['name'];

    // Validate phone number
    if (!preg_match('/^(09|07)\d{8}$/', $phone)) {
        echo "Invalid phone number. It must start with 09 or 07 and be 10 digits long.";
        exit;
    }

    // Handle profile image upload if a new image is uploaded
    if ($profile_image) {
        $target_dir = "uploads/";
        $target_file = $target_dir . basename($_FILES["photo"]["name"]);

        // Check if file is an image
        $check = getimagesize($_FILES["photo"]["tmp_name"]);
        if ($check !== false) {
            // Check if file already exists
            if (file_exists($target_file)) {
                echo "Sorry, file already exists.";
                exit;
            }

            // Check file size (2MB limit)
            if ($_FILES["photo"]["size"] > 2097152) {
                echo "Sorry, your file is too large. Maximum size is 2MB.";
                exit;
            }

            // Allow certain file formats
            $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
            if ($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif") {
                echo "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
                exit;
            }

            // Move uploaded file to the "uploads" directory
            if (move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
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
        $profile_image_path = $patient['photo']; // Keep existing image if no new image is uploaded
    }

    // Update patient details
    $sql = "UPDATE patients SET firstname = ?, middlename = ?, lastname = ?, gender = ?, age = ?, region = ?, zone = ?, woreda = ?, kebele = ?, phone = ?, photo = ? WHERE patient_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssississsi", $firstname, $middlename, $lastname, $gender, $age, $region, $zone, $woreda, $kebele, $phone, $profile_image_path, $patient_id);
    $stmt->execute();
    // Redirect back to the users list or show a success message
    $_SESSION['message'] = 'User details updated successfully!';
    header('Location: index.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receptionist Dashboard</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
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
            <h2>Edit Patient information</h2>
            <form method="post" action="edit_user.php?id=<?php echo $patient_id; ?>" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="firstname">First Name:</label>
                    <input type="text" id="firstname" name="firstname" class="form-control" value="<?php echo htmlspecialchars($patient['firstname']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="middlename">Middle Name:</label>
                    <input type="text" id="middlename" name="middlename" class="form-control" value="<?php echo htmlspecialchars($patient['middlename']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="lastname">Last Name:</label>
                    <input type="text" id="lastname" name="lastname" class="form-control" value="<?php echo htmlspecialchars($patient['lastname']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone:</label>
                    <input type="text" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($patient['phone']); ?>" pattern="^(09|07)\d{8}$" title="Phone number must start with 09 or 07 and be 10 digits long." required>
                </div>
                <div class="form-group">
                    <label for="region">Region:</label>
                    <input type="text" id="region" name="region" class="form-control" value="<?php echo htmlspecialchars($patient['region']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="zone">Zone:</label>
                    <input type="text" id="zone" name="zone" class="form-control" value="<?php echo htmlspecialchars($patient['zone']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="woreda">Woreda:</label>
                    <input type="text" id="woreda" name="woreda" class="form-control" value="<?php echo htmlspecialchars($patient['woreda']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="kebele">Kebele:</label>
                    <input type="text" id="kebele" name="kebele" class="form-control" value="<?php echo htmlspecialchars($patient['kebele']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="age">Age:</label>
                    <input type="number" id="age" name="age" class="form-control" value="<?php echo htmlspecialchars($patient['age']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="gender">Gender:</label>
                    <select id="gender" name="gender" class="form-control" required>
                        <option value="Male" <?php if ($patient['gender'] == 'Male') echo 'selected'; ?>>Male</option>
                        <option value="Female" <?php if ($patient['gender'] == 'Female') echo 'selected'; ?>>Female</option>
                        <option value="Other" <?php if ($patient['gender'] == 'Other') echo 'selected'; ?>>Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="photo">Profile Image:</label>
                    <input type="file" id="photo" name="photo" class="form-control">
                    <img src="<?php echo htmlspecialchars($patient['photo']); ?>" alt="Profile Image" class="img-thumbnail mt-2" width="150">
                </div>
                <hr>
                <button type="submit" class="btn btn-primary update-btn">Update User</button>
				
                <a href="view_user.php?id=<?php echo $patient_id; ?>" class="btn btn-secondary">Back</a>

            </form>
        </div>
    </div>
</div>
<!-- End of Main Content -->

<!-- Footer -->
<?php include '../top_side_footer/footer.php'; ?>
<!-- End of Footer -->

<!-- Bootstrap JS, jQuery -->
<script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="../bootstrap/dist/umd/popper.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>

</body>
</html>

<?php
$conn->close();
?>

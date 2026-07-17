<?php
include '../db.php';
session_start();

// Ensure the user is logged in (e.g., check for a valid session or role)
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
$messag="";
// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form inputs
    $name = $_POST['name'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $mfg_date = $_POST['mfg_date'];
    $exp_date = $_POST['exp_date'];

    // Validate inputs
    if (empty($name) || $price <= 10 || $stock < 1) {
        die("Invalid input. Please ensure all fields are filled correctly.");
    }

    // Prepare and execute the SQL statement to insert the new medicine
    $sql = "INSERT INTO medicines (name, price, stock, mfg_date, exp_date) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        die("Error preparing statement: " . $conn->error);
    }

    $stmt->bind_param("sdiss", $name, $price, $stock, $mfg_date, $exp_date);

    if ($stmt->execute()) {
        $message= "Medicine added successfully!";
        // You can also add a redirection here if needed.
    } else {
        die("Error executing query: " . $stmt->error);
    }

    // Close the statement
    $stmt->close();
}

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
    
    <!-- Custom Styling for Form -->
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
        form {
            max-width: 400px;
            margin: 0 auto;
        }


         .hide {
            display: none;
        }
        .form-control {
            border-radius: 5px;
            padding: 10px;
            width: 100%;
            box-shadow: none;
            border: 1px solid #ccc;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #007bff;
            box-shadow: 0 0 5px rgba(0, 123, 255, 0.5);
        }
        .form-group label {
            font-weight: bold;
            color: #333;
        }
        .btn-primary {
            background-color: #007bff;
            border: none;
            padding: 10px;
            width: 100%;
            border-radius: 5px;
        }
        .btn-primary:hover {
            background-color: #0056b3;
        }
        .form-group {
            margin-bottom: 20px;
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
    <h3>Adding Pharmacy to the Stock</h3>
 <?php if (!empty($message)): ?>
                    <div class="alert alert-info"  id="message" ><?php echo $message; ?></div>
                <?php endif; ?>
    <form action="" method="POST">
        <div class="form-group">
            <label for="name">Medicine Name</label>
            <input type="text" class="form-control" id="name" name="name" required>
        </div>
        <div class="form-group">
            <label for="price">Price</label>
            <input type="number" step="0.01" class="form-control" id="price" name="price" required>
        </div>
        <div class="form-group">
            <label for="stock">Stock (number of medicine)</label>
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
        <button type="submit" class="btn btn-primary">Add Medicine</button>
    </form>

</div>

<!-- footer -->
<?php include '../top_side_footer/footer.php'; ?>

<script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="../bootstrap/dist/umd/popper.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>

<script>
 window.addEventListener('load', function() {
            const messageElement = document.getElementById('message');
            if (messageElement) {
                setTimeout(function() {
                    messageElement.classList.add('hide');
                }, 3000); // 30 seconds
            }
        });
</script>
</body>
</html>

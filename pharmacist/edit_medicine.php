<?php
include '../db.php';
session_start();

// Ensure the user is logged in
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

// Fetch the specific medicine details for editing
if (isset($_GET['id'])) {
    $medicine_id = $_GET['id'];
    
    $sql = "SELECT * FROM medicines WHERE medicine_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $medicine_id);
    $stmt->execute();
    $medicine_result = $stmt->get_result();
    
    if ($medicine_result->num_rows > 0) {
        $medicine = $medicine_result->fetch_assoc();
    } else {
        die("Medicine not found.");
    }
} else {
    die("Invalid request.");
}

// Handle form submission for updating the medicine
$message = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_medicine'])) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $mfg_date = $_POST['mfg_date'];
    $exp_date = $_POST['exp_date'];

    if (empty($name) || $price <= 10 || $stock < 1) {
        die("Invalid input. Please ensure all fields are filled correctly.");
    }

    $sql = "UPDATE medicines SET name = ?, price = ?, stock = ?, mfg_date = ?, exp_date = ? WHERE medicine_id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        die("Error preparing statement: " . $conn->error);
    }

    $stmt->bind_param("sdissi", $name, $price, $stock, $mfg_date, $exp_date, $medicine_id);
    if ($stmt->execute()) {
        $message = "Medicine updated successfully!";
    } else {
        die("Error executing query: " . $stmt->error);
    }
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
    <title>Edit Medicine</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>

    <!-- Bootstrap CSS -->
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">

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
        .hide {
            display: none;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .btn-primary, .btn-danger {
            margin-right: 10px;
        }
        .table th, .table td {
            vertical-align: middle;
        }

        .alert {
            margin-top: 20px;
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
    <h3>Edit Medicine</h3>

    <!-- Message -->
    <?php if (!empty($message)): ?>
        <div class="alert alert-info" id="successMessage"><?php echo $message; ?></div>
    <?php endif; ?>

    <!-- Edit Medicine Form -->
    <form action="" method="POST">
        <div class="form-group">
            <label for="name">Medicine Name</label>
            <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($medicine['name']); ?>" required>
        </div>
        <div class="form-group">
            <label for="price">Price</label>
            <input type="number" step="0.01" class="form-control" id="price" name="price" value="<?php echo htmlspecialchars($medicine['price']); ?>" required>
        </div>
        <div class="form-group">
            <label for="stock">Stock</label>
            <input type="number" class="form-control" id="stock" name="stock" value="<?php echo htmlspecialchars($medicine['stock']); ?>" required>
        </div>
        <div class="form-group">
            <label for="mfg_date">Manufacture Date</label>
            <input type="date" class="form-control" id="mfg_date" name="mfg_date" value="<?php echo htmlspecialchars($medicine['mfg_date']); ?>" required>
        </div>
        <div class="form-group">
            <label for="exp_date">Expire Date</label>
            <input type="date" class="form-control" id="exp_date" name="exp_date" value="<?php echo htmlspecialchars($medicine['exp_date']); ?>" required>
        </div>
        <button type="submit" name="update_medicine" class="btn btn-primary">Update Medicine</button>
        <a href="manage_medicine.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<!-- footer -->
<?php include '../top_side_footer/footer.php'; ?>

<!-- JavaScript -->
<script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
<script src="../bootstrap/dist/umd/popper.min.js"></script>
<script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>

<!-- Hide success message after 30 seconds -->
<script>
    setTimeout(function() {
        var messageDiv = document.getElementById('successMessage');
        if (messageDiv) {
            messageDiv.style.display = 'none';
        }
    }, 30000); // 30 seconds
</script>
</body>
</html>

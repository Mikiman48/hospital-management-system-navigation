
<?php
include '../db.php';
session_start();

// Ensure the user is logged in (e.g., check for a valid session or role)
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

// Get form inputs
$name = $_POST['name'];
$price = $_POST['price'];
$stock=$_POST['stock'];
$mfg_date =$_POST['mfg_date'];
$exp_date =$_POST['exp_date'];

// Validate inputs
if (empty($name) || $price <= 10 || $stock < 1  ) {
    die("Invalid input. Please ensure all fields are filled correctly.");
}

// Prepare and execute the SQL statement to insert the new medicine
$sql = "INSERT INTO medicines (name, price, stock,mfg_date,exp_date) VALUES (?, ?, ?,?,?)";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("Error preparing statement: " . $conn->error);
}

$stmt->bind_param("sdiss", $name, $price, $stock, $mfg_date, $exp_date);

if ($stmt->execute()) {
    echo "Medicine added successfully!";
    // Redirect or provide a success message
   
} else {
    die("Error executing query: " . $stmt->error);
}

// Close the statement and connection
$stmt->close();
$conn->close();
?>

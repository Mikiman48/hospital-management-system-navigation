<?php
include('../db.php');
session_start();
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}
// Get accountant ID from session
$accountant_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

if ($accountant_id === null) {
    die("Accountant ID not found in session.");
}

// Fetch the accountant's first name from the users table
$sql = "SELECT firstname FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $accountant_id);
$stmt->execute();
$results = $stmt->get_result();
$doctor = $results->fetch_assoc();

if (!$doctor) {
    die("No user found for this accountant ID.");
}

$doctor_firstname = $doctor['firstname'];

// Fetch payment requests where submitted = 1 and payment_status = 0, sorting unapproved first
$sqls = "SELECT * FROM prescriptions WHERE submitted = 1 AND payment_status = 0 ORDER BY date_prescribed DESC";
$result = $conn->query($sqls);

if (!$result) {
    die("Failed to fetch payment requests.");
}
?>

<!DOCTYPE html>
<html lang="en"> 
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DTCSHMS</title>
    <link rel="icon" type="image/png" href="../images/log.png"/>
    <link href="../bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="../Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="../hms_css/sidebar_topbar_footer.css">
</head>
</head>
<body>
<!-- topbar -->
<?php include '../top_side_footer/topbar.php'; ?>
<!-- end of topbar -->

<!-- sidebar -->
<?php include 'sidebar.php'; ?>
<!-- end of sidebar -->

<!-- start of main area -->
<div id="mainContent" class="main-content">
    <h3>Pharmacy Payment Requests</h3>
    <div id="message" style="display:none;" class="alert"></div>

    <?php if ($result->num_rows > 0): ?>
        <table class="table table-striped table-hover table-bordered">
            <thead class="thead-dark">
                <tr>
                    <th>Patient ID</th>
                    <th>Date Prescribed</th>
                    <th>Medicine Price</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
    <?php while ($row = $result->fetch_assoc()): ?>
        <tr id='row-<?php echo $row['prescription_id']; ?>'>
            <td><?php echo $row['patient_id']; ?></td>
            <td><?php echo $row['date_prescribed']; ?></td>
            <td><?php echo $row['medicine_price']; ?></td>
            <td>
                <?php if ($row['payment_status'] == 0): ?>
                    <button class='btn btn-success' id='approveBtn-<?php echo $row['prescription_id']; ?>' onclick='approvePayment(<?php echo $row['prescription_id']; ?>)'>Approve</button>
                    <button class='btn btn-danger ml-2' id='cancelBtn-<?php echo $row['prescription_id']; ?>' onclick='cancelPayment(<?php echo $row['prescription_id']; ?>)'>Cancel</button>
                <?php else: ?>
                    Approved
                <?php endif; ?>
            </td>
        </tr>
    <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No payment requests found.</p>
    <?php endif; ?>

    <?php $conn->close(); ?>
</div>
<!-- end of main content -->

<!-- footer -->
<?php include '../top_side_footer/footer.php'; ?>
<!-- end of footer -->
 <!-- Bootstrap JS, jQuery -->
 <script src="../bootstrap/jquery-3.5.1.slim.min.js"></script>
    <script src="../bootstrap/dist/umd/popper.min.js"></script>
    <script src="../bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="../hms_js/doctor.js"></script>
<script>
function displayMessage(type, message) {
    const messageDiv = document.getElementById('message');
    messageDiv.className = `alert alert-${type}`;
    messageDiv.innerHTML = message;
    messageDiv.style.display = 'block';
}

function approvePayment(prescription_id) {
    console.log('Approving payment for prescription_id:', prescription_id);
    const approveButton = document.getElementById('approveBtn-' + prescription_id);
    const cancelButton = document.getElementById('cancelBtn-' + prescription_id);
    approveButton.disabled = true;
    approveButton.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Approving...';

    const accountant_id = '<?php echo $accountant_id; ?>';
    const formData = new URLSearchParams();
    formData.append('prescription_id', prescription_id);
    formData.append('accountant_id', accountant_id);

    fetch('', {  // Send the request to the same page
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: formData.toString()
    }).then(response => response.text()).then(data => {
        console.log('Server response:', data);
        if (data === "success") {
            approveButton.innerHTML = 'Approved'; // Change button text to 'Approved'
            approveButton.disabled = true; // Disable the button
            cancelButton.style.display = 'none'; // Hide the cancel button
        } else {
            approveButton.disabled = false;
            approveButton.innerHTML = 'Approve';
            displayMessage('danger', 'Failed to approve payment. Please try again.');
        }
    }).catch(error => {
        console.error('Error:', error);
        approveButton.disabled = false;
        approveButton.innerHTML = 'Approve';
        displayMessage('danger', 'An error occurred. Please try again.');
    });
}

function cancelPayment(prescription_id) {
    console.log('Cancelling payment for prescription_id:', prescription_id);
    const cancelButton = document.getElementById('cancelBtn-' + prescription_id);
    cancelButton.disabled = true;
    cancelButton.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Cancelling...';

    const formData = new URLSearchParams();
    formData.append('prescription_id', prescription_id);

    fetch('', {  // Send the request to the same page
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: formData.toString() + '&action=cancel'
    }).then(response => response.text()).then(data => {
        console.log('Server response:', data);
        if (data === "success") {
            const row = document.getElementById('row-' + prescription_id);
            row.remove(); // Remove the row from the table
            displayMessage('success', 'Payment request cancelled successfully.');
        } else {
            cancelButton.disabled = false;
            cancelButton.innerHTML = 'Cancel';
            displayMessage('danger', 'Failed to cancel payment. Please try again.');
        }
    }).catch(error => {
        console.error('Error:', error);
        cancelButton.disabled = false;
        cancelButton.innerHTML = 'Cancel';
        displayMessage('danger', 'An error occurred. Please try again.');
    });
}
</script>
</body>
</html>

<?php
// Handle approve and cancel actions in the same PHP script
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $prescription_id = $_POST['prescription_id'];
    $accountant_id = $_POST['accountant_id'] ?? null;

    // Check if the action is to approve or cancel
    $action = $_POST['action'] ?? 'approve';

    if ($action == 'approve') {
        // Approve payment action
        if (empty($prescription_id) || empty($accountant_id)) {
            echo "error";
            exit();
        }

        // Check if the payment has already been approved
        $sql = "SELECT payment_status FROM prescriptions WHERE prescription_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $prescription_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        if ($row['payment_status'] == 1) {
            echo "error";
            exit();
        }

        // Update payment status to approved
        $sql = "UPDATE prescriptions SET payment_status = 1, accountant_id = ? WHERE prescription_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $accountant_id, $prescription_id);

        if ($stmt->execute()) {
            // Fetch the prescribed medicines and their amounts
            $sql = "SELECT medicine_id, amount_prescribed FROM prescriptions_medicines WHERE prescription_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $prescription_id);
            $stmt->execute();
            $result = $stmt->get_result();

            // Loop through each medicine to update stock and used columns
            while ($row = $result->fetch_assoc()) {
                $medicine_id = $row['medicine_id'];
                $amount_prescribed = $row['amount_prescribed'];

                // Update the medicines table: decrease stock and increase used
                $sql_update = "UPDATE medicines SET stock = stock - ?, used = used + ? WHERE medicine_id = ?";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->bind_param("iii", $amount_prescribed, $amount_prescribed, $medicine_id);

                if (!$stmt_update->execute()) {
                    echo "error";
                    exit();
                }
                $stmt_update->close();
            }

            echo "success";
        } else {
            echo "error";
        }
    } elseif ($action == 'cancel') {
        // Cancel payment action
        if (empty($prescription_id)) {
            echo "error";
            exit();
        }

        // Update submitted and payment status
        $sql = "UPDATE prescriptions SET submitted = 0, payment_status = 0 WHERE prescription_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $prescription_id);

        if ($stmt->execute()) {
            echo "success";
        } else {
            echo "error";
        }
    }

    $stmt->close();
    $conn->close();
}
?>

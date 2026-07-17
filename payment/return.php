
<?php
session_start();

// Check if Chapa has returned a status in the URL parameters
$status = isset($_GET['status']) ? $_GET['status'] : null;
$tx_ref = isset($_GET['tx_ref']) ? $_GET['tx_ref'] : null;  // Transaction reference
$amount = isset($_GET['amount']) ? $_GET['amount'] : null;  // Amount paid
$phone = isset($_GET['phone']) ? $_GET['phone'] : null;  // Phone number used in payment

// Create Chapa receipt URL (replace 'test' with 'live' for production)
$chapa_receipt_url = "https://checkout.chapa.co/checkout/test-payment-receipt/$tx_ref";

// Log received data for debugging (optional)
file_put_contents('return_log.txt', print_r($_GET, true), FILE_APPEND);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Status</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            padding: 50px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        h1 {
            font-size: 24px;
        }
        .success {
            color: green;
        }
        .failed {
            color: red;
        }
        a {
            text-decoration: none;
            color: #3498db;
            margin-top: 20px;
            display: inline-block;
        }
    </style>

    <script>
        // Redirect to Chapa payment receipt after 5 seconds
        setTimeout(function() {
            window.location.href = "<?php echo $chapa_receipt_url; ?>";
        }, 5000); // 5000ms = 5 seconds
    </script>
</head>
<body>
    <div class="container">
        <?php if ($status == 'success'): ?>
            <h1 class="success">Payment Successful!</h1>
            <p>Thank you for your payment. Your transaction reference is <strong><?php echo htmlspecialchars($tx_ref); ?></strong>.</p>
            <p>Amount Paid: <strong><?php echo htmlspecialchars($amount); ?> ETB</strong></p>
            <p>Phone Number: <strong><?php echo htmlspecialchars($phone); ?></strong></p>
            <p>You will be redirected to your payment receipt shortly.</p>
            <p>If you are not redirected, <a href="<?php echo $chapa_receipt_url; ?>">click here to view your receipt</a>.</p>
        <?php elseif ($status == 'failed'): ?>
            <h1 class="failed">Payment Failed</h1>
            <p>Unfortunately, your payment could not be processed. Please try again.</p>
            <p>If the problem persists, contact our support team with your transaction reference: <strong><?php echo htmlspecialchars($tx_ref); ?></strong>.</p>
            <p><a href="index.php">Return to Home</a></p>
        <?php else: ?>
            <h1>Unknown Payment Status</h1>
            <p>There was an issue processing your payment. Please check your transaction details.</p>
            <a href="index.php">Return to Home</a>
        <?php endif; ?>
    </div>
</body>
</html>

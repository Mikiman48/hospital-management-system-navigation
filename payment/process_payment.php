<?php
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = $_POST['amount'];
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    
    // Unique transaction reference
    $tx_ref = 'TX-' . time();
    
    // Your Chapa API key
    $chapa_api_key = 'CHAPUBK_TEST-TZ1wMHRLRcwFqdChtOCIxpUrqoV5PFPJ';

    // Callback URL after payment
    $callback_url = 'http://localhost/finalp17/payment/callback.php';

    // Payment data
    $data = [
        'amount' => $amount,
        'currency' => 'ETB',
        'tx_ref' => $tx_ref,
        'callback_url' => $callback_url,
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'customization' => [
            'title' => 'Payment for Services',
            'description' => 'Payment for the services provided'
        ]
    ];

    // Initialize cURL
    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, 'https://api.chapa.co/v1/transaction/initialize');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

    $headers = [
        'Authorization: Bearer ' . $chapa_api_key,
        'Content-Type: application/json',
    ];
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    // Execute request and get response
    $response = curl_exec($ch);

    // Handle cURL errors
    if ($response === false) {
        echo "cURL error: " . curl_error($ch);
        curl_close($ch);
        exit();
    }

    curl_close($ch);

    // Decode the response
    $result = json_decode($response, true);

    // Debug the full response from Chapa
    echo "<pre>";
    print_r($result);  // Output the full result for debugging
    echo "</pre>";

    // Check if the payment initialization was successful
    if ($result['status'] === 'success') {
        // Redirect to Chapa checkout page
        header('Location: ' . $result['data']['checkout_url']);
        exit();
    } else {
        echo "Payment initialization failed. Please try again.";
    }
} else {
    echo "Invalid request method.";
}

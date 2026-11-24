<?php

// Sends a trade confirmation email through James's email handler.
function sendTradeConfirmation($email, $tradeDetails)
{
    // Set timezone
    date_default_timezone_set('America/New_York');

    // James's email handler URL
    $url = "http://100.110.65.121/email_handler.php";

    // Validate recipient
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        error_log("Invalid recipient email address.");
        return false;
    }

    // Validate trade information
    $requiredFields = [
        'symbol',
        'action',
        'quantity',
        'price'
    ];

    foreach ($requiredFields as $field) {
        if (!isset($tradeDetails[$field])) {
            error_log("Missing trade information: " . $field);
            return false;
        }
    }

    // Prepare trade information
    $data = [
        'email' => $email,
        'symbol' => $tradeDetails['symbol'],
        'action' => $tradeDetails['action'],
        'quantity' => $tradeDetails['quantity'],
        'price' => $tradeDetails['price']
    ];

    // Initialize cURL
    $ch = curl_init($url);

    if ($ch === false) {
        error_log("Unable to initialize cURL.");
        return false;
    }

    // Configure POST request
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15
    ]);

    // Send trade information to James's server
    $response = curl_exec($ch);

    // Check for connection errors
    if ($response === false) {
        error_log(
            "Email handler connection failed: " .
            curl_error($ch)
        );

        curl_close($ch);
        return false;
    }

    // Get HTTP response code
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    // Check email handler response
    if (
        $httpCode === 200 &&
        trim($response) === 'Email sent successfully.'
    ) 
    
    {
        return true;
    }

    error_log(
        "Trade confirmation email failed. " .
        "HTTP Status: " . $httpCode .
        " Response: " . $response
    );

    return false;
}

?>
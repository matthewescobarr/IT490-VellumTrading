<?php

header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "POST requests only."
    ]);

    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid request."
    ]);

    exit;
}


// ========================================
// MFA PENDING SESSION
// ========================================

if (
    ($data["mfa_required"] ?? false) === true &&
    !empty($data["challenge_id"])
) {
    session_start();

    session_regenerate_id(true);

    $_SESSION["mfa_pending"] = true;
    $_SESSION["challenge_id"] = $data["challenge_id"];

    echo json_encode([
        "success" => true
    ]);

    exit;
}


// ========================================
// NORMAL LOGIN SESSION
// ========================================

if (
    !isset($data["sessionKey"]) ||
    !is_string($data["sessionKey"]) ||
    trim($data["sessionKey"]) === ""
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "A session key is required."
    ]);

    exit;
}


// Validate session key with backend

$payload = json_encode([
    "sessionKey" => $data["sessionKey"]
]);

$options = [
    "http" => [
        "method" => "POST",
        "header" => "Content-Type: application/json\r\n",
        "content" => $payload,
        "timeout" => 5,
        "ignore_errors" => true
    ]
];

$context = stream_context_create($options);

$response = @file_get_contents(
    "http://100.110.65.121/validate_session_handler.php",
    false,
    $context
);

$result = is_string($response)
    ? json_decode($response, true)
    : null;


if (
    !is_array($result) ||
    ($result["valid"] ?? false) !== true
) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "The session key could not be validated."
    ]);

    exit;
}


// Create authenticated PHP session

session_start();

session_regenerate_id(true);

$_SESSION["sessionKey"] = $data["sessionKey"];

echo json_encode([
    "success" => true
]);

?>

<?php
header('Content-Type: application/json');

require_once(__DIR__ . '/path.inc');
require_once(__DIR__ . '/get_host_info.inc');
require_once(__DIR__ . '/rabbitMQLib.inc');

$data = json_decode(file_get_contents("php://input"), true);

if (!$data || empty($data['challenge_id']) || empty($data['otp']))
{
	echo json_encode(["success" => false, "message" => "missing verification info"]);
	exit;
}

$request = ['type' => "verify_otp", "challenge_id" => $data['challenge_id'], "otp" => $data['otp']];

$client = new rabbitMQClient("testRabbitMQ.ini", "testServer");

$response = $client->send_request($request);

echo json_encode($response);

?>

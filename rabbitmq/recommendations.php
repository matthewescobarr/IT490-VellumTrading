<?php
header ('Content-Type: application/json; charset=utf-8');
$allowed_origin = ['http://www.sample.com', 'http://100.115.133.49', 'http://www.vellumtrading.com', 'https://www.vellumtrading.com'];

if(isset($_SERVER['HTTP_ORIGIN']) && in_array($_SERVER['HTTP_ORIGIN'], $allowed_origin, true))
{
	header('Access-Control-Allow-Origin: ' . $_SERVER['HTTP_ORIGIN']);
}

header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if($_SERVER['REQUEST_METHOD'] === 'OPTIONS')
{
	http_response_code(204);
	exit;
}

require_once('path.inc');
require_once('get_host_info.inc');
require_once('rabbitMQLib.inc');

function respond(int $status, array $body): void
{
	http_response_code($status);
	echo json_encode($body, JSON_UNESCAPED_SLASHES);
	exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST')
{
	respond(405, ['success' => false, 'message' => 'use POST with JSON body']);
}

$data = json_decode(file_get_contents('php://input'), true);

if(!is_array($data)) 
{
	respond(400, ['success' => false, 'message' => 'invalid json response']);
}

$sessionKey = trim((string)($data['sessionKey'] ?? ''));

if($sessionKey === '')
{
	respond(401, ['success' => false, 'message' => 'an active session is required']);
}

try 
{
	$dbClient = new rabbitMQClient('testRabbitMQ.ini', 'database');
	$dbResponse = $dbClient->send_request(['type' => 'portfolio', 'action' => 'get', 'sessionKey' => $sessionKey]);
	$candidateResponse = $dbClient->send_request(['type' => 'get_candidate_stocks']);

	if(!is_array($candidateResponse) || ($candidateResponse['success'] ?? false) !== true || !isset($candidateResponse['stocks']) || !is_array($candidateResponse['stocks']))
	{
		error_log('recommendations.php: failed to retrieve candidate stocks: ' . json_encode($candidateResponse));
		respond(502, ['success' => false, 'message' => 'unable to retreive candidate stocks']);
	}
	$candidates = $candidateResponse['stocks'];


	if (!is_array($dbResponse) || ($dbResponse['success'] ?? false) !== true)
	{
		error_log ('recommendations.php: Database response: ' . json_encode($dbResponse));
		respond(502, ['success' => false, 'message' => 'unable to retrieve portfolio']);
	}
	$holdings = $dbResponse['holdings'] ?? [];

	if (!is_array($holdings) || empty($holdings))
	{
		respond (200, ['success' => true, 'hhi' => 0, 'classification' => 'No holdings', 'sector_allocation' => [], 'recommendations' => [], 'message' => 'portfolio has no stock holdigns to analyze']);
	}

	$dmzClient = new rabbitMQClient('testRabbitMQ.ini', 'dmz');

	$dmzResponse = $dmzClient -> send_request (['type' => 'stock_addition', 'holdings' => $holdings]);

	if(!is_array($dmzResponse) || ($dmzResponse['success'] ?? false) !== true || !isset($dmzResponse['holdings']) || !is_array($dmzResponse['holdings']))
	{
		error_log('recommendations.php: DMZ response" ' . json_encode($dmzResponse));

		respond(502, ['success' => false, 'message' => 'unable to retrieve stock prices and industry information']);
	}

	$totalValue = 0;
	$processedHoldings =[];
	$industryValues = []; 

	foreach ($dmzResponse['holdings'] as $holding)
	{
		$quantity = (float)($holding['quantity'] ?? 0);
		$price = (float)($holding['price'] ?? 0);
		if ($quantity <= 0 || $price <= 0)
		{
			continue;
		}
		$symbol = $holding['ticker'] ?? '';
		$industry = $holding['industry'] ?? 'Unknown';
		$marketValue = $quantity * $price;
		$totalValue += $marketValue;
		$industryValues[$industry] = ($industryValues[$industry] ?? 0) + $marketValue;

		$processedHoldings[] = ['ticker' => $symbol, 'quantity' => $quantity, 'price' => $price, 'industry' => $industry, 'market_value' => $marketValue];
	}

	if ($totalValue <= 0)
	{
		respond(502, ['success' => false, 'message' => 'unable to calculate portfolio value from available prices']);
	}

	$hhi = 0;

	foreach ($processedHoldings as $holding)
	{
		$weight = ($holding['market_value'] / $totalValue) * 100;
		$hhi += pow($weight, 2);
	}

	if ($hhi < 1500)
	{
		$classification = 'low concentration';
	}
	elseif ($hhi <= 2500)
	{
		$classification = 'moderate concentration';
	}
	else
	{
		$classification = 'high concentration';
	}

	$sectorAllocation = [];

	foreach ($industryValues as $industry => $value)
	{
		$sectorAllocation[] = ['sector' => $industry, 'percentage' => round(($value / $totalValue) * 100, 2)];
	}

	respond(200, ['success' => true, 'hhi' => round($hhi, 2), 'classification' => $classification, 'total_stock_value' => round($totalValue, 2), 'cash_balance' => $dbResponse['cash_balance'] ?? 0, 'holdings' => $processedHoldings, 'sector_allocation' => $sectorAllocation, 'recommendations' => []]);
}

catch (Throwable $e)
{
	error_log('recommendations.php: ' . $e->getMessage());

	respond(502, ['success' => false, 'message' => 'portfolio diversification service is unavailable']);
}
?>









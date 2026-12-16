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
		respond (200, ['success' => true, 'hhi' => 0, 'classification' => 'No holdings', 'industry_allocation' => [], 'recommendations' => [], 'message' => 'portfolio has no stock holdigns to analyze']);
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

	foreach ($industryValues as $industry => $value)
	{
		$weight = ($value / $totalValue) * 100;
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

	$industryAllocation = [];

	foreach ($industryValues as $industry => $value)
	{
		$industryAllocation[] = ['industry' => $industry, 'percentage' => round(($value / $totalValue) * 100, 2)];
	}

	$ownedSymbols = [];

	foreach ($processedHoldings as $holding)
	{
		$ownedSymbols[strtoupper($holding['ticker'])] = true;
	}

	$rankedCandidates = [];

	foreach ($candidates as $candidate)
	{
		$symbol = strtoupper(trim($candidate['symbol'] ?? ''));
		$companyName = trim($candidate['company_name'] ?? '');
		$industry = trim($candidate['industry'] ?? '');

		if ($symbol === '' || $companyName === '' || $industry === '' || strtolower($industry) === 'unknown' || isset($ownedSymbols[$symbol]))
		{
			continue;
		}
		$currentAllocation = (($industryValues[$industry] ?? 0) / $totalValue) * 100;

		$rankedCandidates[] = ['symbol' => $symbol, 'company_name' => $companyName, 'industry' => $industry, 'current_industry_allocation' => round($currentAllocation, 2), 'reason' => $currentAllocation == 0 ? 'Provides exposure to new industry' : 'adds exposure to an underrepresented industry', 'score' => $currentAllocation];
	}
	usort ($rankedCandidates, function ($a, $b) 
	{
		return $a['score'] <=> $b['score'];
	});

	$recommendations = [];
	$selectedIndustries =[];
	$selectedSymbols = [];

	foreach ($rankedCandidates as $candidate)
	{
		if(isset($selectedIndustries[$candidate['industry']]))
		{
			continue;
		}
		$selectedIndustries[$candidate['industry']] = true;
		$selectedSymbols[$candidate['symbol']] = true;

		unset($candidate['score']);
		$recommendations[] = ['ticker' => $candidate['symbol'], 'company_name' => $candidate['company_name'], 'industry' => $candidate['industry'], 'current_industry_allocation' => $candidate['current_industry_allocation'], 'reason' => $candidate['reason']];

		if(count($recommendations) >= 5)
		{
			break;
		}
	}
	if (count($recommendations) < 5)
	{
		foreach($rankedCandidates as $candidate)
		{
			if(isset($selectedSymbols[$candidate['symbol']]))
			{
				continue;
			}
			unset($candidate['score']);
			$recommendations[] = ['ticker' => $candidate['symbol'], 'company_name' => $candidate['company_name'], 'industry' => $candidate['industry'], 'current_industry_allocation' => $candidate['current_industry_allocation'], 'reason' => $candidate['reason']];
			$selectedSymbols[$candidate['symbol']] = true;

			if (count($recommendations) >= 5)
			{
				break;
			}
		}
	}
	if(!empty($recommendations))
	{
		$priceRequest = [];

		foreach($recommendations as $recommendation)
		{
			$priceRequest[] = ['symbol' => $recommendation['ticker'], 'quantity' => 1];
		}

		$priceResponse = $dmzClient->send_request(['type' => 'stock_addition', 'holdings' => $priceRequest]);

		if (is_array($priceResponse) && ($priceResponse['success'] ?? false) === true && isset($priceResponse['holdings']) && is_array($priceResponse['holdings']))
		{
			$prices = [];
			foreach($priceResponse['holdings'] as $stock)
			{
				$prices[$stock['ticker']] = $stock['price'];
			}
			foreach($recommendations as &$recommendation)
			{
				$recommendation['price'] = $prices[$recommendation['ticker']] ?? null;
			}
			unset($recommendation);
		}
		else
		{
			error_log('recommendation.php: unable to retrieve recommendation prices: ' . json_encode($priceResponse));

			foreach($recommendations as &$recommendation)
			{
				$recommendation['price'] = null;
			}
			unset($recommendation);
		}
	}

	respond(200, ['success' => true, 'hhi' => round($hhi, 2), 'classification' => $classification, 'total_stock_value' => round($totalValue, 2), 'cash_balance' => $dbResponse['cash_balance'] ?? 0, 'holdings' => $processedHoldings, 'industry_allocation' => $industryAllocation, 'recommendations' => $recommendations]);
}

catch (Throwable $e)
{
	error_log('recommendations.php: ' . $e->getMessage());

	respond(502, ['success' => false, 'message' => 'portfolio diversification service is unavailable']);
}
?>









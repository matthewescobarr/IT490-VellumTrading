<?php

function marketDataError($symbol, $code, $message, $httpStatus = null)
{
    return [
        'success' => false,
        'symbol' => $symbol,
        'error' => ['code' => $code, 'message' => $message],
        'http_status' => $httpStatus,
        'source' => 'Alpaca',
    ];
}

// Send a request to Alpaca and return the JSON response
function alpacaRequest($symbol, $path, $parameters = [])
{
    // Tells alpaca what market data to use
    $parameters['feed'] = 'iex';
    // completed url would look like https://data.alpaca.markets/v2/stocks/AAPL/quotes/latest?feed=iex
    $url = 'https://data.alpaca.markets/v2/stocks/' . rawurlencode($symbol)
         . '/' . $path . '?' . http_build_query($parameters);

    // initialize curl request with alpaca
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        // return the response as a string
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        // set the Alpaca API keys for authentication
        CURLOPT_HTTPHEADER => [
            // these keys are gotten when you load your keys before running the lisnter
            'APCA-API-KEY-ID: ' . getenv('ALPACA_API_KEY_ID'),
            'APCA-API-SECRET-KEY: ' . getenv('ALPACA_API_SECRET_KEY'),
        ],
    ]);

    // sends the request to alpaca 
    $body = curl_exec($ch);
    $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    // making it so that the request is logged every time a request is made, successful or not
    error_log("[DMZ] Alpaca request: $symbol | Endpoint: $path | HTTP Status: $httpStatus");

    curl_close($ch);
    // converts the Alpaca response and if not then it will return an empty string
    $data = json_decode($body ?: '', true);

    // checks if the request was successful 
    if ($httpStatus !== 200 || !is_array($data)) {
        return marketDataError($symbol, 'api_error', 'Alpaca request failed.', $httpStatus);
    }

    return ['success' => true, 'data' => $data];
}

// Bid and ask for simulated buy/sell trades
function getStockQuote($symbol)
{
    $symbol = strtoupper(trim($symbol));
    $result = alpacaRequest($symbol, 'quotes/latest');
    if (!$result['success']) {
        return $result;
    } 
    $usedFallback = false;
    $bid = $result['data']['quote']['bp'] ?? null;
    $ask = $result['data']['quote']['ap'] ?? null;
    if (!is_numeric($bid) || !is_numeric($ask) || $bid <= 0 || $ask <= 0 || $bid > $ask)
    {
        $priceResult = getStockPrice($symbol);

        if(!$priceResult['success']) 
        {
            return marketDataError
                (
                    $symbol, 'invalid_quote', 'No valid bid/ask or fallback trade price available.'
                    );
        }
        $lastPrice = (float) $priceResult['price'];

        if (!is_numeric($bid) || $bid <= 0)
        {
            $bid = $lastPrice;
        }

        if(!is_numeric($ask) || $ask <= 0)
        {
            $ask = $lastPrice;
        }

        if ($bid > $ask) 
        {
            $bid = $lastPrice;
            $ask = $lastPrice;
        }

        $usedFallback = true;
    }

    return [
        'success' => true,
        'symbol' => $symbol,
        'bid' => (string) $bid,
        'ask' => (string) $ask,
        'source' => 'Alpaca',
        'retrieved_at' => gmdate('Y-m-d\TH:i:s\Z'),
        'used_fallback' => $usedFallback,
    ];
}

// Last traded price for stock displays
function getStockPrice($symbol)
{
    $symbol = strtoupper(trim($symbol));
    $result = alpacaRequest($symbol, 'trades/latest');
    if (!$result['success']) {
        return $result;
    }

    $price = $result['data']['trade']['p'] ?? null;
    if (!is_numeric($price) || $price <= 0) {
        return marketDataError($symbol, 'invalid_price', 'Alpaca returned an invalid stock price.');
    }

    return [
        'success' => true,
        'symbol' => $symbol,
        'price' => (string) $price,
        'source' => 'Alpaca',
        'retrieved_at' => gmdate('Y-m-d\TH:i:s\Z'),
    ];
}

function getStockIndustry($symbol)
{
    $symbol = strtoupper(trim($symbol));

    $url = 'https://finnhub.io/api/v1/stock/profile2?symbol=' . rawurlencode($symbol);

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            'X-Finnhub-Token: ' . getenv('FINNHUB_API_KEY'),
        ],
    ]);

    $body = curl_exec($ch);
    $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    $data = json_decode($body ?: '', true);
    error_log("[DMZ] Finnhub Profile for $symbol: " . json_encode($data));

    if ($httpStatus !== 200 || empty($data['finnhubIndustry']) || empty($data['name'])) {
        return [
            'success' => false,
            'symbol' => $symbol,
            'error' => 'Unable to retrieve industry information.',
            'http_status' => $httpStatus,
            'source' => 'Finnhub',
        ];
    }

    return [
        'success' => true,
        'symbol' => $symbol,
        'company_name' => $data['name'],
        'industry' => $data['finnhubIndustry'],
        'source' => 'Finnhub',
        'retrieved_at' => gmdate('Y-m-d\TH:i:s\Z'),
    ];
}

function getStockAddition($holdings)
{
    $addedHoldings = [];

    foreach ($holdings as $stock) {
        $symbol = $stock['symbol'];
        $quantity = $stock['quantity'];

        $priceResponse = getStockPrice($symbol);
        $industryResponse = getStockIndustry($symbol);

        error_log("[DMZ] Stock Debug for $symbol: " . "Alpaca=" . json_encode($priceResponse) . " | Finnhub=" . json_encode($industryResponse));
        if (!$priceResponse['success'] || !$industryResponse['success']) {
            return [
                'success' => false,
                'message' => 'Unable to retrieve stock information for ' . $symbol
            ];
        }
        $industry = $industryResponse['success'] ? $industryResponse['industry'] : 'Unknown';

        $addedHoldings[] = [
            'ticker' => $symbol,
            'quantity' => $quantity,
            'price' => $priceResponse['price'],
            'industry' => $industryResponse['industry']
        ];
    }

    return [
        'success' => true,
        'holdings' => $addedHoldings
    ];
}

function getAvailableStocks()
{
    $url = 'https://finnhub.io/api/v1/stock/symbol?exchange=US';

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [
            'X-Finnhub-Token: ' . getenv('FINNHUB_API_KEY'),
        ],
    ]);

    $body = curl_exec($ch);

    $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);

    curl_close($ch);

    if ($httpStatus === 302) {
        if (strpos($redirectUrl, 'https://static2.finnhub.io/') !== 0) {
            return [
                'success' => false,
                'message' => 'Invalid redirect URL.'
            ];
        }

        $ch = curl_init($redirectUrl);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 30,
        ]);

        $body = curl_exec($ch);
        $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);
    }

    $data = json_decode($body ?: '', true);

    if ($httpStatus !== 200 || !is_array($data)) {
        return [
            'success' => false,
            'message' => 'Unable to retrieve available stocks.'
        ];
    }

    $symbols = [];

    foreach ($data as $stock) {
        if ($stock['type'] === 'Common Stock' &&
        $stock['currency'] === 'USD' &&
        in_array($stock['mic'], ['XNYS', 'XNAS'], true)) {
        $symbols[] = $stock['symbol'];
        }
    }

    return [
        'success' => true,
        'symbols' => array_values(array_unique($symbols))
    ];
}

function getStockProfiles($symbols)
{
    $profiles = [];
    
    foreach ($symbols as $symbol) {
        $response = getStockIndustry($symbol);
        if (!$response['success']) {
            continue;
        }

        $profiles[] = [
            'symbol' => $response['symbol'],
            'company_name' => $response['company_name'],
            'industry' => $response['industry']
        ];
    }

    return $profiles;
}

// Closing prices for historical charts
function getHistoricalChart($symbol, $timeframe = '1Day', $start = null, $end = null)
{
    $symbol = strtoupper(trim($symbol));
    $start = $start ?? gmdate('Y-m-d', strtotime('-30 days'));
    $end = $end ?? gmdate('Y-m-d\TH:i:s\Z');

    $result = alpacaRequest($symbol, 'bars', [
        'timeframe' => $timeframe,
        'start' => $start,
        'end' => $end,
        'limit' => 1000,
        'adjustment' => 'raw',
    ]);
    if (!$result['success']) {
        return $result;
    }

    $history = [];
    foreach ($result['data']['bars'] ?? [] as $bar) {
        $history[] = [
            'timestamp' => $bar['t'],
            'close' => (string) $bar['c'],
        ];
    }

    return [
        'success' => true,
        'symbol' => $symbol,
        'timeframe' => $timeframe,
        'bars' => $history,
        'next_page_token' => $result['data']['next_page_token'] ?? null,
        'source' => 'Alpaca',
        'retrieved_at' => gmdate('Y-m-d\TH:i:s\Z'),
    ];
}

// Run this file directly to test Alpaca without RabbitMQ
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $type = $argv[1] ?? 'quote';
    $symbol = $argv[2] ?? 'AAPL';

    switch ($type) {
        case 'quote':
            $response = getStockQuote($symbol);
            break;
        case 'price':
            $response = getStockPrice($symbol);
            break;
        case 'history':
            $response = getHistoricalChart($symbol, $argv[3] ?? '1Day');
            break;
        default:
            $response = marketDataError($symbol, 'invalid_type', 'Use quote, price, or history.');
    }

    echo json_encode($response, JSON_PRETTY_PRINT), PHP_EOL;
    exit($response['success'] ? 0 : 1);
}

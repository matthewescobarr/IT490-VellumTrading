<?php
require_once 'authCheck.php';

$pageTitle = 'Trade Stocks';

// Get the session key from the authenticated session
$sessionKey = $_SESSION['sessionKey'];

// Get the stock symbol from the URL, if one was provided
$symbol = isset($_GET['symbol'])
    ? strtoupper(preg_replace('/[^A-Z]/i', '', $_GET['symbol']))
    : '';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Vellum Trading | <?= htmlspecialchars($pageTitle) ?></title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">

        <div class="container-fluid">

            <a class="navbar-brand" href="index.php">
                Vellum Trading
            </a>

            <!-- Mobile Navigation Toggle -->
            <button class="navbar-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#mainNavbar"
                    aria-controls="mainNavbar"
                    aria-expanded="false"
                    aria-label="Toggle navigation">

                <span class="navbar-toggler-icon"></span>

            </button>

            <!-- Navigation Links -->
            <div class="collapse navbar-collapse" id="mainNavbar">

                <ul class="navbar-nav ms-auto">

                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            Dashboard
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="search.php">
                            Search Stocks
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link active"
                           aria-current="page"
                           href="trade.php">
                            Trade Stocks
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="portfolio.php">
                            Portfolio
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            Logout
                        </a>
                    </li>

                </ul>

            </div>

        </div>

    </nav>


    <!-- Main Content -->
    <main
        class="container page-container mt-4"
        id="tradePage"
        data-session-key="<?= htmlspecialchars(
            $sessionKey,
            ENT_QUOTES,
            'UTF-8'
        ) ?>"
    >

        <section class="card p-4">

            <h1 class="mb-3">Trade Stocks</h1>

            <p class="text-muted">
                Place a simulated buy or sell order using Vellum Trading.
            </p>


            <!-- Trade Form -->
            <form id="tradeForm">

                <!-- Stock Symbol -->
                <div class="mb-3">

                    <label for="tradeSymbol" class="form-label">
                        Stock Ticker
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="tradeSymbol"
                        name="symbol"
                        placeholder="e.g. EZRA"
                        value="<?= htmlspecialchars($symbol, ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="12"
                        required
                    >

                </div>


                <!-- Share Quantity -->
                <div class="mb-3">

                    <label for="tradeQuantity" class="form-label">
                        Number of Shares
                    </label>

                    <input
                        type="number"
                        class="form-control"
                        id="tradeQuantity"
                        name="quantity"
                        min="1"
                        step="1"
                        placeholder="e.g. 3"
                        required
                    >

                </div>


                <!-- Buy or Sell -->
                <div class="mb-3">

                    <label for="tradeAction" class="form-label">
                        Order Type
                    </label>

                    <select
                        class="form-select"
                        id="tradeAction"
                        name="action"
                        required
                    >

                        <option value="buy">Buy</option>
                        <option value="sell">Sell</option>

                    </select>

                </div>


                <!-- Retrieve Stock Price -->
                <div class="mb-3">

                    <button
                        type="button"
                        class="btn btn-outline-primary"
                        id="getTradeQuote"
                    >
                        Get Latest Price
                    </button>

                </div>


                <!-- Estimated Order Value -->
                <div
                    id="tradeQuote"
                    class="card p-3 mb-3"
                    hidden
                >

                    <h2 class="h5 mb-3">
                        Estimated Order Value
                    </h2>

                    <p>
                        Latest available price per share:
                        <strong id="tradePrice">$0.00</strong>
                    </p>

                    <p>
                        Estimated total:
                        <strong id="tradeTotal">$0.00</strong>
                    </p>

                    <p class="text-muted small mb-0"
                       id="tradeQuoteNote">

                        This is an estimate, not a confirmed execution price.

                    </p>

                </div>


                <!-- Submit Trade -->
                <button
                    type="submit"
                    class="btn btn-primary w-100"
                    id="submitTrade"
                >
                    Submit Simulated Trade
                </button>

            </form>


            <!-- Success and Error Messages -->
            <p
                id="tradeMessage"
                class="mt-3"
                role="status"
                aria-live="polite"
            ></p>

        </section>

    </main>


    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Trade JavaScript -->
    <script src="trade.js"></script>

</body>
</html>
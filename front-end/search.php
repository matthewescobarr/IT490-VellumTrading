<?php
// Check that user is logged in and has a valid session key.
require_once 'authCheck.php';

$pageTitle = 'Explore Stocks';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Vellum Trading - <?php echo htmlspecialchars($pageTitle); ?></title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">

            <a class="navbar-brand" href="index.php">Vellum Trading</a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav ms-auto">

                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Dashboard</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link active" href="search.php">Search Stocks</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="trade.php">Trade Stocks</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="portfolio.php">Portfolio</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>

                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="container page-container mt-4">

        <section class="card shadow-sm p-4">

            <h1 class="mb-3">Explore Stocks</h1>

            <h2 class="h4">Search for a Stock</h2>

            <p class="text-muted">
                Enter a stock symbol, such as AAPL or MSFT, to view the latest available price.
            </p>

            <!-- Stock Search Form -->
            <form id="stockSearchForm">

                <div class="mb-3">
                    <label for="stockSearchInput" class="form-label">
                        Stock Symbol
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="stockSearchInput"
                        name="symbol"
                        placeholder="Enter stock symbol, e.g. AAPL"
                        required
                    >
                </div>

                <button
                    type="submit"
                    class="btn btn-primary"
                    id="searchButton"
                >
                    Search
                </button>

                <p id="stockSearchMessage" class="mt-3 mb-0" aria-live="polite"></p>

            </form>

            <!-- Stock Search Result -->
            <div id="stockSearchResult" class="card shadow-sm p-4 mt-4" hidden>

                <h3 id="stockSymbol"></h3>

                <p class="text-muted mb-1">Latest available price:</p>

                <h2 id="stockPrice"></h2>

                <p id="stockSource" class="mb-1"></p>

                <p id="stockUpdated" class="text-muted"></p>

                <div>
                    <a id="tradeLink" href="trade.php" class="btn btn-primary">
                        Trade This Stock
                    </a>
                </div>

            </div>

        </section>

    </main>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Stock Search JavaScript -->
    <script src="search.js" defer></script>

</body>
</html>
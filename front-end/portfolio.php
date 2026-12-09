<?php
// Check that user is logged in and has a valid session key
require_once 'authCheck.php';

// Get the logged-in user's session key
// session_key is used as a backup if sessionKey does not exist
$sessionKey = $_SESSION['sessionKey']
    ?? $_SESSION['session_key']
    ?? '';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Vellum Trading | Portfolio</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="style.css">

</head>

<body>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">

        <div class="container-fluid">

            <!-- Brand -->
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
                        <a class="nav-link" href="trade.php">
                            Trade Stocks
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link active"
                           aria-current="page"
                           href="portfolio.php">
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


    <!-- Main Portfolio Content -->
    <main
        class="container-fluid page-container mt-4"
        id="portfolioPage"
        data-session-key="<?= htmlspecialchars($sessionKey, ENT_QUOTES, 'UTF-8') ?>"
    >

        <!-- Page Heading -->
        <section class="mb-4">

            <h1 class="mb-2">
                My Portfolio
            </h1>

            <p class="text-muted">
                View your virtual cash balance, stock holdings, and portfolio performance.
            </p>

        </section>


        <!-- Portfolio Status Message -->
        <p
            id="portfolioMessage"
            class="mb-3"
            role="status"
            aria-live="polite"
        >
            Loading your portfolio...
        </p>


        <!-- Portfolio Summary -->
        <section class="card p-4 mb-4">

            <h2 class="h4 mb-4">
                Portfolio Summary
            </h2>

            <div class="row g-3">

                <!-- Available Cash -->
                <div class="col-12 col-md-6 col-lg-4">

                    <div class="card p-3 h-100">

                        <p class="text-muted mb-2">
                            Available Cash
                        </p>

                        <h3 id="cashBalance" class="mb-0">
                            —
                        </h3>

                    </div>

                </div>


                <!-- Holdings Value -->
                <div class="col-12 col-md-6 col-lg-4">

                    <div class="card p-3 h-100">

                        <p class="text-muted mb-2">
                            Holdings Value
                        </p>

                        <h3 id="holdingsValue" class="mb-0">
                            —
                        </h3>

                    </div>

                </div>


                <!-- Total Portfolio Value -->
                <div class="col-12 col-md-6 col-lg-4">

                    <div class="card p-3 h-100">

                        <p class="text-muted mb-2">
                            Total Portfolio Value
                        </p>

                        <h3 id="totalPortfolioValue" class="mb-0">
                            —
                        </h3>

                    </div>

                </div>

            </div>

        </section>


        <!-- Individual Stock Holdings -->
        <section class="card p-4 mb-4">

            <h2 class="h4 mb-3">
                My Holdings
            </h2>

            <!-- Responsive Table -->
            <div class="table-responsive">

                <table class="table table-hover table-striped align-middle">

                    <thead class="table-light">

                        <tr>
                            <th scope="col">Stock</th>
                            <th scope="col">Shares</th>
                            <th scope="col">Latest Price</th>
                            <th scope="col">Market Value</th>
                        </tr>

                    </thead>

                    <tbody id="holdingsTableBody">

                        <tr>
                            <td colspan="4" class="text-center text-muted">
                                Loading holdings...
                            </td>
                        </tr>

                    </tbody>

                </table>

            </div>

        </section>


        <!-- Portfolio Performance -->
        <section class="card p-4 mb-4">

            <h2 class="h4 mb-3">
                Portfolio Performance
            </h2>

            <p id="historyMessage" class="text-muted">
                Loading portfolio history...
            </p>

            <!-- Responsive Chart -->
            <div class="chart-container">

                <canvas id="portfolioHistoryChart"></canvas>

            </div>

        </section>

        <section class="container mt-4">

            <div class="card shadow-sm p-4">

            <h3>Portfolio Diversification</h3>

            <p class="text-muted">
                Analyze your investments and learn how to diversify your portfolio.
            </p>

            <button id="analyzePortfolio" class="btn btn-primary">
                Analyze My Portfolio
            </button>

            <div id="loading" class="mt-3" style="display:none;">
                Analyzing your portfolio...
            </div>

            <div id="diversificationResults" class="mt-4">

                <h5>HHI Diversification Score</h5>

                <h2 id="hhiScore">--</h2>

                <p id="hhiStatus"></p>

                <hr>

                <h5>Industry Allocation</h5>

                <div id="industryAllocation"></div>

                <hr>

                <h5>Recommended Stocks</h5>

                <div id="recommendations"></div>

            </div>

        </section>

    </main>


    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Portfolio JavaScript -->
    <script src="portfolio.js"></script>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>
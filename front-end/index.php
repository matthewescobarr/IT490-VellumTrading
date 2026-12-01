<?php
// Check that user is logged in and has a valid session key
require_once 'authCheck.php';

// Get the logged-in user's session key
$sessionKey = $_SESSION['sessionKey']
    ?? $_SESSION['session_key']
    ?? '';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Vellum Trading | Dashboard</title>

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
                        <a class="nav-link active"
                           aria-current="page"
                           href="index.php">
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


    <!-- Main Dashboard Content -->
    <main
        class="container-fluid page-container mt-4"
        id="dashboardPage"
        data-session-key="<?= htmlspecialchars($sessionKey, ENT_QUOTES, 'UTF-8') ?>"
    >

        <!-- Welcome Section -->
        <section class="mb-4">

            <h1 class="mb-2">
                Welcome to Vellum Trading
            </h1>

            <p class="text-muted">
                Explore the stock market, practice trading, and
                stay informed with the latest financial news.
            </p>

        </section>


        <!-- Stock Market News -->
        <section class="card p-4 mb-4">

            <h2 class="h4 mb-3">
                Latest Stock Market News
            </h2>

            <p class="text-muted">
                Stay updated with the latest financial news and
                stock market developments.
            </p>

            <div id="news-list">

                <p class="text-muted">
                    Loading market news...
                </p>

            </div>

        </section>

    </main>


    <!-- Dashboard JavaScript -->
    <script src="index.js"></script>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Stock Market News -->
    <script>

    document.addEventListener("DOMContentLoaded", function () {

        const newsList = document.getElementById("news-list");

        const rssURL = "https://www.cnbc.com/id/100003114/device/rss/rss.html";

        const apiURL =
            "https://api.rss2json.com/v1/api.json?rss_url="
            + encodeURIComponent(rssURL);

        fetch(apiURL)

            .then(response => {

                if (!response.ok) {
                    throw new Error("Unable to retrieve news.");
                }

                return response.json();

            })

            .then(data => {

                newsList.innerHTML = "";

                if (!data.items || data.items.length === 0) {
                    throw new Error("No news available.");
                }

                data.items.slice(0, 5).forEach(article => {

                    const newsItem = document.createElement("div");

                    newsItem.className = "mb-3 pb-3 border-bottom";

                    const title = document.createElement("h6");
                    title.className = "fw-bold";

                    const link = document.createElement("a");

                    link.href = article.link;
                    link.target = "_blank";
                    link.rel = "noopener noreferrer";
                    link.textContent = article.title;

                    link.className = "text-decoration-none";

                    title.appendChild(link);

                    const description = document.createElement("p");

                    description.className = "text-muted small mb-1";

                    description.textContent =
                        article.description
                            ? article.description.replace(/<[^>]*>/g, "").substring(0, 180)
                            : "Read the latest market update.";

                    newsItem.appendChild(title);
                    newsItem.appendChild(description);

                    newsList.appendChild(newsItem);

                });

            })

            .catch(error => {

                newsList.innerHTML =
                    '<p class="text-muted">Market news is currently unavailable. Please try again later.</p>';

                console.error("News error:", error);

            });

    });

    </script>

</body>

</html>
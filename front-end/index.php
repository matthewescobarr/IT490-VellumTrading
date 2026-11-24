<?php
// Check that user is logged in and has a valid session key
require_once 'authCheck.php';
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


    <!-- Main Content -->
    <main class="container page-container mt-4">

        <!-- Dashboard Welcome Section -->
        <section class="mb-4">

            <h1 class="mb-2">
                Welcome to Vellum Trading
            </h1>

            <p class="text-muted">
                Practice buying and selling stocks here with virtual money.
            </p>

        </section>


        <!-- Market News Section -->
        <section class="card p-4" id="stock-news-widget">

            <h2 class="h4 mb-3">
                Latest Market News
            </h2>

            <ul id="news-list" class="list-group list-group-flush">
                <li class="list-group-item text-muted">
                    Loading news...
                </li>
            </ul>

        </section>

    </main>


    <!-- Market News RSS Feed -->
    <script>

        const rssUrl = 'https://www.cnbc.com/id/15839069/device/rss/rss.html';

        const apiUrl =
            `https://api.rss2json.com/v1/api.json?rss_url=${encodeURIComponent(rssUrl)}`;

        fetch(apiUrl)

            .then(response => {

                if (!response.ok) {
                    throw new Error('Unable to retrieve market news.');
                }

                return response.json();

            })

            .then(data => {

                const list = document.getElementById('news-list');

                list.innerHTML = '';

                // Display the top 5 articles
                if (!data.items || data.items.length === 0) {

                    list.textContent = 'No market news is currently available.';
                    return;

                }

                data.items.slice(0, 5).forEach(article => {

                    const item = document.createElement('li');
                    item.className = 'list-group-item py-3';

                    const link = document.createElement('a');
                    link.href = article.link;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    link.textContent = article.title;

                    const date = document.createElement('div');
                    date.className = 'news-date text-muted small mt-1';
                    date.textContent = new Date(article.pubDate).toLocaleDateString();

                    item.appendChild(link);
                    item.appendChild(date);

                    list.appendChild(item);

                });

            })

            .catch(error => {

                document.getElementById('news-list').textContent =
                    'Unable to load stock news. Please try again later.';

                console.error('Error fetching RSS feed:', error);

            });

    </script>


    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>
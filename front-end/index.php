<?php
// Check that user is logged in and has a valid session key.
// Otherwise, redirect to login page.
require_once 'authCheck.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Vellum Trading</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <nav>
        <h2>Vellum Trading</h2>

        <div>
            <a href="index.php">Dashboard</a>
            <a href="search.php">Search Stocks</a>
            <a href="trade.php">Trade Stocks</a>
            <a href="portfolio.php">Portfolio</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <main>

        <h1>Welcome to Vellum Trading</h1>

        <p>
            Practice buying and selling stocks here with virtual money.
        </p>

        <!-- Latest Stock Market News RSS Feed -->
        <div id="stock-news-widget">

            <h3>Latest Market News</h3>

            <ul id="news-list">
                <li>Loading news...</li>
            </ul>

        </div>

    </main>

    <script>

        // CNBC RSS Feed URL
        const rssUrl = 'https://www.cnbc.com/id/15839069/device/rss/rss.html';

        // RSS2JSON API converts RSS into JSON
        const apiUrl = `https://api.rss2json.com/v1/api.json?rss_url=${encodeURIComponent(rssUrl)}`;

        fetch(apiUrl)

            .then(response => {
                if (!response.ok) {
                    throw new Error('Unable to retrieve RSS feed.');
                }

                return response.json();
            })

            .then(data => {

                const list = document.getElementById('news-list');

                list.innerHTML = '';

                // Display the top 5 articles
                data.items.slice(0, 5).forEach(article => {

                    const item = document.createElement('li');

                    // Format publication date
                    const date = article.pubDate
                        ? new Date(article.pubDate)
                        : null;

                    const dateTime = date && !isNaN(date)
                        ? date.toLocaleString([], {
                            month: 'short',
                            day: 'numeric',
                            year: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        })
                        : '';

                    // Create article link
                    const articleLink = document.createElement('a');

                    articleLink.href = article.link;
                    articleLink.target = '_blank';
                    articleLink.rel = 'noopener noreferrer';
                    articleLink.textContent = article.title;

                    // Create publication date
                    const dateSpan = document.createElement('span');

                    dateSpan.className = 'news-date';
                    dateSpan.textContent = dateTime;

                    // Add article and date to list
                    item.appendChild(articleLink);
                    item.appendChild(dateSpan);

                    list.appendChild(item);

                });

                // Handle empty RSS feed
                if (data.items.length === 0) {
                    list.innerHTML = '<li>No news articles available.</li>';
                }

            })

            .catch(error => {

                document.getElementById('news-list').innerHTML =
                    '<li>Unable to load stock news.</li>';

                console.error('Error fetching RSS feed:', error);

            });

    </script>

</body>
</html>
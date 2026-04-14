<?php
session_start();
require 'koneksi.php';
require 'fetch_data.php';
require 'track_views.php';
require 'likes_handler.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: login.php');
    exit;
}

// Only show analytics for the user's own articles or if admin
if ($_SESSION['username'] !== 'admin') {
    // Regular users can only see their own article analytics
    $filter_user = $_SESSION['username'];
} else {
    $filter_user = null;
}

// Get all articles
$articles = [];
if (file_exists('data.csv')) {
    $file = fopen('data.csv', 'r');
    $headers = fgetcsv($file);
    while ($row = fgetcsv($file)) {
        $assoc = array_combine($headers, $row);
        if ($filter_user === null || ($assoc['Username'] ?? '') === $filter_user) {
            $slug = $assoc['Slug'] ?? '';
            $articles[$slug] = [
                'title' => $assoc['Judul'] ?? '',
                'author' => $assoc['Username'] ?? '',
                'category' => $assoc['KPH'] ?? '',
                'date' => $assoc['Date'] ?? '',
                'views' => get_article_views($slug),
                'likes' => get_article_likes($slug) ?? 0,
            ];
        }
    }
    fclose($file);
}

// Get comments count per article
$comments_per_article = [];
if (file_exists('comments.csv')) {
    $file = fopen('comments.csv', 'r');
    while ($row = fgetcsv($file)) {
        $slug = $row[0] ?? '';
        if ($slug && (array_key_exists($slug, $articles) || $filter_user === null)) {
            if (!isset($comments_per_article[$slug])) {
                $comments_per_article[$slug] = 0;
            }
            $comments_per_article[$slug]++;
        }
    }
    fclose($file);
}

// Get bookmarks count per article
$bookmarks_per_article = [];
if (file_exists('bookmarks.csv')) {
    $file = fopen('bookmarks.csv', 'r');
    while ($row = fgetcsv($file)) {
        $slug = $row[1] ?? '';
        if ($slug && array_key_exists($slug, $articles)) {
            if (!isset($bookmarks_per_article[$slug])) {
                $bookmarks_per_article[$slug] = 0;
            }
            $bookmarks_per_article[$slug]++;
        }
    }
    fclose($file);
}

// Calculate total statistics
$total_views = 0;
$total_likes = 0;
$total_comments = 0;
$total_bookmarks = 0;

foreach ($articles as $slug => $article) {
    $total_views += $article['views'];
    $total_likes += $article['likes'];
    $total_comments += $comments_per_article[$slug] ?? 0;
    $total_bookmarks += $bookmarks_per_article[$slug] ?? 0;
}

// Get top articles by views
$top_articles = $articles;
usort($top_articles, function($a, $b) {
    return $b['views'] - $a['views'];
});

// Get traffic by category
$traffic_by_category = [];
foreach ($articles as $slug => $article) {
    $cat = $article['category'];
    if (!isset($traffic_by_category[$cat])) {
        $traffic_by_category[$cat] = 0;
    }
    $traffic_by_category[$cat] += $article['views'];
}
arsort($traffic_by_category);

// Get engagement per article
$engagements = [];
foreach ($articles as $slug => $article) {
    $engagement = ($article['views'] > 0) ? round((($article['likes'] + ($comments_per_article[$slug] ?? 0) + ($bookmarks_per_article[$slug] ?? 0)) / $article['views']) * 100, 2) : 0;
    $engagements[$slug] = [
        'title' => $article['title'],
        'rate' => $engagement,
        'interactions' => $article['likes'] + ($comments_per_article[$slug] ?? 0) + ($bookmarks_per_article[$slug] ?? 0)
    ];
}
usort($engagements, function($a, $b) {
    return $b['rate'] - $a['rate'];
});

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Sora Janten</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="lib/owlcarousel/assets/owl.carousel.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <style>
        .stat-box {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
        }
        .stat-label {
            color: #999;
            font-size: 14px;
            margin-top: 5px;
        }
        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 30px;
        }
        .article-stat-row {
            padding: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .article-stat-row:hover {
            background: #f8f9fa;
        }
    </style>
</head>
<body>
    <?php include 'partials/header.php'; ?>

    <main class="container mt-5">
        <h2 class="mb-4">Analitik</h2>
            <i class="fas fa-chart-line"></i> Analytics <?php echo $_SESSION['username'] !== 'admin' ? '- ' . $_SESSION['name'] : '(Portal Keseluruhan)'; ?>
        </h2>

        <!-- Key Statistics -->
        <div class="row mb-5">
            <div class="col-md-3">
                <div class="stat-box text-center">
                    <div class="stat-number"><?php echo number_format($total_views); ?></div>
                    <div class="stat-label"><i class="fas fa-eye"></i> Total Views</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box text-center">
                    <div class="stat-number"><?php echo number_format($total_likes); ?></div>
                    <div class="stat-label"><i class="fas fa-heart"></i> Total Likes</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box text-center">
                    <div class="stat-number"><?php echo number_format($total_comments); ?></div>
                    <div class="stat-label"><i class="fas fa-comment"></i> Total Comments</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box text-center">
                    <div class="stat-number"><?php echo number_format($total_bookmarks); ?></div>
                    <div class="stat-label"><i class="fas fa-bookmark"></i> Bookmarks</div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Traffic by Category -->
            <div class="col-md-6">
                <div class="stat-box">
                    <h4 class="mb-4">Traffic by Category</h4>
                    <?php if (!empty($traffic_by_category)): ?>
                        <div class="chart-container">
                            <canvas id="categoryChart"></canvas>
                        </div>
                        <div>
                            <?php foreach ($traffic_by_category as $category => $views): ?>
                                <div class="article-stat-row">
                                    <strong><?php echo htmlspecialchars($category); ?></strong>
                                    <span class="badge badge-primary"><?php echo number_format($views); ?> views</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Belum ada data.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Engagement Rate -->
            <div class="col-md-6">
                <div class="stat-box">
                    <h4 class="mb-4">Top Engagement Rates</h4>
                    <?php if (!empty($engagements)): ?>
                        <?php foreach (array_slice($engagements, 0, 5) as $slug => $engagement): ?>
                            <div class="article-stat-row">
                                <div>
                                    <strong><?php echo substr(htmlspecialchars($engagement['title']), 0, 40); ?></strong>
                                    <div class="small text-muted"><?php echo $engagement['interactions']; ?> interactions</div>
                                </div>
                                <div class="text-right">
                                    <strong><?php echo $engagement['rate']; ?>%</strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">Belum ada data.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Top Articles -->
        <div class="stat-box mt-5">
            <h4 class="mb-4">Top Articles by Views</h4>
            <?php if (!empty($top_articles)): ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Judul</th>
                                <th>Views</th>
                                <th>Likes</th>
                                <th>Comments</th>
                                <th>Bookmarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($top_articles, 0, 20) as $slug => $article): ?>
                            <tr style="border-bottom: 1px solid #eee;">
                                <td>
                                    <strong><?php echo substr(htmlspecialchars($article['title']), 0, 50); ?>...</strong>
                                    <div class="small text-muted"><?php echo $article['date']; ?></div>
                                </td>
                                <td><i class="fas fa-eye"></i> <?php echo number_format($article['views']); ?></td>
                                <td><i class="fas fa-heart" style="color: red;"></i> <?php echo $article['likes']; ?></td>
                                <td><i class="fas fa-comment"></i> <?php echo $comments_per_article[$slug] ?? 0; ?></td>
                                <td><i class="fas fa-bookmark"></i> <?php echo $bookmarks_per_article[$slug] ?? 0; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted">Belum ada data.</p>
            <?php endif; ?>
        </div>

        <div class="mt-4">
            <a href="<?php echo $_SESSION['username'] === 'admin' ? 'admin_dashboard.php' : 'dashboard.php'; ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </main>

    <?php include 'partials/footer.php'; ?>

    <script src="https://code.jquery.com/jquery-3.4.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    <?php if (!empty($traffic_by_category)): ?>
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    new Chart(categoryCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode(array_keys($traffic_by_category)); ?>,
            datasets: [{
                data: <?php echo json_encode(array_values($traffic_by_category)); ?>,
                backgroundColor: [
                    '#667eea', '#764ba2', '#f093fb', '#4facfe', '#00f2fe',
                    '#56ab2f', '#a8e063', '#f5576c', '#ffa500', '#ff6b6b'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
    <?php endif; ?>
    </script>

    <script>
    // Theme toggle
    document.addEventListener('DOMContentLoaded', function() {
        function setTheme(mode) {
            if (mode === 'dark') {
                document.body.classList.add('dark-mode');
                document.documentElement.classList.add('dark-mode');
                document.querySelectorAll('.theme-toggle i').forEach(function(el) {
                    el.classList.remove('fa-sun');
                    el.classList.add('fa-moon');
                });
            } else {
                document.body.classList.remove('dark-mode');
                document.documentElement.classList.remove('dark-mode');
                document.querySelectorAll('.theme-toggle i').forEach(function(el) {
                    el.classList.remove('fa-moon');
                    el.classList.add('fa-sun');
                });
            }
            localStorage.setItem('theme', mode);
        }
        var saved = localStorage.getItem('theme');
        if (saved) setTheme(saved);
        document.querySelectorAll('.theme-toggle').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                var current = document.body.classList.contains('dark-mode') ? 'dark' : 'light';
                setTheme(current === 'dark' ? 'light' : 'dark');
            });
        });
    });
    </script>
</body>
</html>

<?php
session_start();
require 'koneksi.php';
require 'fetch_data.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: login.php');
    exit;
}

$current_user = $_SESSION['username'];

// Handle bookmark removal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_bookmark'])) {
    $slug_to_remove = $_POST['remove_bookmark'];
    
    if (file_exists('bookmarks.csv')) {
        $lines = [];
        $file = fopen('bookmarks.csv', 'r');
        while ($row = fgetcsv($file)) {
            if (!(isset($row[0]) && $row[0] === $current_user && isset($row[1]) && $row[1] === $slug_to_remove)) {
                $lines[] = $row;
            }
        }
        fclose($file);
        
        $file = fopen('bookmarks.csv', 'w');
        foreach ($lines as $line) {
            fputcsv($file, $line);
        }
        fclose($file);
    }
    
    header('Location: bookmarks.php');
    exit;
}

// Get user's bookmarks
$bookmarked_articles = [];
if (file_exists('bookmarks.csv')) {
    $file = fopen('bookmarks.csv', 'r');
    while ($row = fgetcsv($file)) {
        if (isset($row[0]) && $row[0] === $current_user && isset($row[1])) {
            $bookmarked_articles[$row[1]] = $row[2] ?? date('Y-m-d H:i:s');
        }
    }
    fclose($file);
}

// Get article details for bookmarked articles
$articles = [];
if (!empty($bookmarked_articles)) {
    $all_articles = recent_articles();
    foreach ($all_articles as $article) {
        if (isset($bookmarked_articles[$article['slug']])) {
            $article['bookmarked_at'] = $bookmarked_articles[$article['slug']];
            $articles[] = $article;
        }
    }
}

// Sort by bookmark date
usort($articles, function($a, $b) {
    return strtotime($b['bookmarked_at']) - strtotime($a['bookmarked_at']);
});

// Pagination
$articles_per_page = 10;
$total_articles = count($articles);
$total_pages = ceil($total_articles / $articles_per_page);
$current_page = max(1, min($total_pages, intval($_GET['page'] ?? 1)));
$offset = ($current_page - 1) * $articles_per_page;
$page_articles = array_slice($articles, $offset, $articles_per_page);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artikel Tersimpan - Sora Janten</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="lib/owlcarousel/assets/owl.carousel.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <?php include 'partials/header.php'; ?>

    <main class="container mt-5">
        <h2 class="mb-4">Bookmark Saya</h2>
            <i class="fas fa-bookmark"></i> Artikel Tersimpan
        </h2>

        <?php if (empty($page_articles)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Anda belum menyimpan artikel apapun. 
                <a href="index.php">Jelajahi artikel</a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($page_articles as $article): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <?php if ($article['image']): ?>
                                <img src="img/<?php echo htmlspecialchars(basename($article['image'])); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($article['title']); ?>" style="height: 200px; object-fit: cover;" onerror="this.src='img/news-500x280-1.jpg'">
                            <?php endif; ?>
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($article['title']); ?></h5>
                                <p class="card-text"><?php echo htmlspecialchars(substr($article['excerpt'], 0, 100)); ?>...</p>
                                <small class="text-muted">
                                    <i class="fas fa-calendar"></i> <?php echo $article['date']; ?> | 
                                    <span class="badge badge-secondary"><?php echo htmlspecialchars($article['category']); ?></span>
                                </small>
                            </div>
                            <div class="card-footer bg-white">
                                <a href="post.php?slug=<?php echo htmlspecialchars($article['slug']); ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-eye"></i> Baca
                                </a>
                                <form method="POST" style="display: inline;">
                                    <button type="submit" name="remove_bookmark" value="<?php echo htmlspecialchars($article['slug']); ?>" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="mt-5">
                    <ul class="pagination justify-content-center">
                        <?php if ($current_page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="bookmarks.php?page=1">Pertama</a>
                            </li>
                            <li class="page-item">
                                <a class="page-link" href="bookmarks.php?page=<?php echo $current_page - 1; ?>">Sebelumnya</a>
                            </li>
                        <?php endif; ?>

                        <?php for ($i = max(1, $current_page - 2); $i <= min($total_pages, $current_page + 2); $i++): ?>
                            <li class="page-item <?php echo $i === $current_page ? 'active' : ''; ?>">
                                <a class="page-link" href="bookmarks.php?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($current_page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="bookmarks.php?page=<?php echo $current_page + 1; ?>">Selanjutnya</a>
                            </li>
                            <li class="page-item">
                                <a class="page-link" href="bookmarks.php?page=<?php echo $total_pages; ?>">Terakhir</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <?php include 'partials/footer.php'; ?>

    <script src="https://code.jquery.com/jquery-3.4.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/js/bootstrap.bundle.min.js"></script>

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

<?php
require 'koneksi.php';
require 'fetch_data.php';

$author_username = $_GET['username'] ?? '';
if (!$author_username) {
    header('Location: index.php');
    exit;
}

// Get author info
$author = get_user($author_username);
if (!$author) {
    header('Location: index.php');
    exit;
}

$author_name = $author['name'] ?? $author_username;
$author_email = $author['email'] ?? '';

// Fetch all articles by this author
$articles = [];
if (file_exists('data.csv')) {
    $file = fopen('data.csv', 'r');
    $headers = fgetcsv($file);
    while ($row = fgetcsv($file)) {
        $assoc = array_combine($headers, $row);
        if (isset($assoc['Username']) && $assoc['Username'] === $author_username) {
            $articles[] = [
                'no' => $assoc['No'] ?? '',
                'title' => $assoc['Judul'] ?? '',
                'slug' => $assoc['Slug'] ?? '',
                'date' => $assoc['Date'] ?? '',
                'category' => $assoc['KPH'] ?? '',
                'image' => $assoc['Gambar'] ?? '',
                'excerpt' => $assoc['Excerpt'] ?? '',
                'content' => $assoc['Isi Berita'] ?? ''
            ];
        }
    }
    fclose($file);
}

// Reverse to show newest first
$articles = array_reverse($articles);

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
    <title>Penulis: <?php echo htmlspecialchars($author_name); ?> - Sora Janten</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="lib/owlcarousel/assets/owl.carousel.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .author-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
            border-radius: 8px;
        }
        .author-avatar {
            width: 100px;
            height: 100px;
            background: rgba(255,255,255,0.3);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 45px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <?php include 'partials/header.php'; ?>

    <main class="container mt-5">
        <!-- Author Header -->
        <div class="author-header">
            <div class="author-avatar">
                <i class="fas fa-user"></i>
            </div>
            <h1><?php echo htmlspecialchars($author_name); ?></h1>
            <p class="mb-0">@<?php echo htmlspecialchars($author_username); ?></p>
            <p class="mt-2"><small><?php echo $total_articles; ?> artikel</small></p>
        </div>

        <!-- Articles -->
        <h3 class="mb-4"><i class="fas fa-newspaper"></i> Artikel oleh <?php echo htmlspecialchars($author_name); ?></h3>

        <?php if (empty($page_articles)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Belum ada artikel dari penulis ini.
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($page_articles as $article): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <?php if ($article['image']): ?>
                                <img src="img/<?php echo htmlspecialchars($article['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($article['title']); ?>" style="height: 200px; object-fit: cover;">
                            <?php endif; ?>
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($article['title']); ?></h5>
                                <p class="card-text"><?php echo htmlspecialchars(substr($article['excerpt'], 0, 100)) . '...'; ?></p>
                                <small class="text-muted">
                                    <i class="fas fa-calendar"></i> <?php echo $article['date']; ?> | 
                                    <span class="badge badge-secondary"><?php echo htmlspecialchars($article['category']); ?></span>
                                </small>
                            </div>
                            <div class="card-footer bg-white">
                                <a href="post.php?slug=<?php echo htmlspecialchars($article['slug']); ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-eye"></i> Baca Selengkapnya
                                </a>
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
                                <a class="page-link" href="author.php?username=<?php echo htmlspecialchars($author_username); ?>&page=1">Pertama</a>
                            </li>
                            <li class="page-item">
                                <a class="page-link" href="author.php?username=<?php echo htmlspecialchars($author_username); ?>&page=<?php echo $current_page - 1; ?>">Sebelumnya</a>
                            </li>
                        <?php endif; ?>

                        <?php for ($i = max(1, $current_page - 2); $i <= min($total_pages, $current_page + 2); $i++): ?>
                            <li class="page-item <?php echo $i === $current_page ? 'active' : ''; ?>">
                                <a class="page-link" href="author.php?username=<?php echo htmlspecialchars($author_username); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($current_page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="author.php?username=<?php echo htmlspecialchars($author_username); ?>&page=<?php echo $current_page + 1; ?>">Selanjutnya</a>
                            </li>
                            <li class="page-item">
                                <a class="page-link" href="author.php?username=<?php echo htmlspecialchars($author_username); ?>&page=<?php echo $total_pages; ?>">Terakhir</a>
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

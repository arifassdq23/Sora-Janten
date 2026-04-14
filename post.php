<?php
include 'koneksi.php';
include 'fetch_data.php';
include 'track_views.php';
include 'likes_handler.php';
include 'bookmarks_handler.php';

$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
$article = !empty($slug) ? get_article_by_slug($slug) : null;

if (!$article) {
    header("Location: index.php");
    exit;
}

// Track view
track_view($slug);

// comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
    $txt = trim($_POST['comment'] ?? '');
    if ($txt !== '') {
        add_comment($slug, $_SESSION['username'] ?? 'Anon', $txt);
        header('Location: post.php?slug=' . urlencode($slug));
        exit;
    }
}

$comments = get_comments($slug);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title><?php echo htmlspecialchars($article['title']); ?> - Sora Janten</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="<?php echo htmlspecialchars($article['excerpt']); ?>" name="description">

    <link href="img/favicon.ico" rel="icon">

    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700;900&display=swap" rel="stylesheet"> 

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.0/css/all.min.css" rel="stylesheet">

    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

    <link href="css/style.css" rel="stylesheet">
</head>

<body>
<?php include 'partials/header.php'; ?>

    <div class="container-fluid py-3">
        <div class="container">
            <nav class="breadcrumb bg-transparent m-0 p-0">
                <a class="breadcrumb-item" href="index.php">Home</a>
                <a class="breadcrumb-item" href="index.php"><?php echo htmlspecialchars($article['category']); ?></a>
                <span class="breadcrumb-item active"><?php echo htmlspecialchars($article['title']); ?></span>
            </nav>
        </div>
    </div>

    <div class="container-fluid py-3">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <article class="mb-3">
                        <h1 class="mb-3"><?php echo htmlspecialchars($article['title']); ?></h1>
                        
                        <div class="mb-3 text-muted">
                            <?php $color = $CATEGORY_COLORS[$article['category']] ?? '#ED1C24'; ?><a class="category-badge" style="background: <?php echo htmlspecialchars($color); ?>" href="news.php?cat=<?php echo urlencode($article['category']); ?>"><?php echo htmlspecialchars($article['category']); ?></a>
                            <span class="ml-2">Tanggal: <?php echo htmlspecialchars($article['date']); ?></span>
                            <span class="ml-2"><i class="fas fa-eye"></i> <?php echo get_article_views($slug); ?> views</span>
                            <?php if (!empty($article['author_name'] ?? '') || !empty($article['author'] ?? '')): ?>
                            <span class="ml-2">Penulis: <a href="author.php?username=<?php echo htmlspecialchars($article['author'] ?? ''); ?>" class="text-primary font-weight-bold"><?php echo htmlspecialchars(($article['author_name'] ?? $article['author']) ?: ''); ?></a></span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($article['image'])): ?>
                            <img class="img-fluid mb-3 news-img" src="<?php echo htmlspecialchars($article['image']); ?>" alt="<?php echo htmlspecialchars($article['title']); ?>" width="700" height="435" loading="lazy" onerror="this.src='img/news-700x435-1.jpg'">
                        <?php endif; ?>

                        <div class="article-content">
                            <?php echo nl2br(htmlspecialchars($article['content'])); ?>
                        </div>

                        <!-- Like and Share Section -->
                        <div class="border-top border-bottom py-3 my-4">
                            <div class="d-flex align-items-center flex-wrap">
                                <button class="btn btn-outline-primary btn-sm mr-3 like-btn" data-slug="<?php echo htmlspecialchars($slug); ?>">
                                    <i class="fas fa-heart"></i> Suka (<span class="like-count"><?php echo get_article_likes($slug); ?></span>)
                                </button>
                                <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']): ?>
                                    <button class="btn btn-outline-warning btn-sm mr-3 bookmark-btn" data-slug="<?php echo htmlspecialchars($slug); ?>" style="<?php echo is_bookmarked($slug, $_SESSION['username']) ? 'color: #ffc107; border-color: #ffc107;' : ''; ?>">
                                        <i class="fas fa-bookmark"></i> <span class="bookmark-text"><?php echo is_bookmarked($slug, $_SESSION['username']) ? 'Tersimpan' : 'Simpan'; ?></span>
                                    </button>
                                <?php endif; ?>
                                <a class="btn btn-outline-secondary btn-sm mr-2" href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" target="_blank">
                                    <i class="fab fa-facebook-f"></i> Facebook
                                </a>
                                <a class="btn btn-outline-info btn-sm mr-2" href="https://twitter.com/intent/tweet?url=<?php echo urlencode($_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode($article['title']); ?>" target="_blank">
                                    <i class="fab fa-twitter"></i> Twitter
                                </a>
                                <a class="btn btn-outline-success btn-sm" href="https://wa.me/?text=<?php echo urlencode($article['title'] . ' ' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" target="_blank">
                                    <i class="fab fa-whatsapp"></i> WhatsApp
                                </a>
                            </div>
                        </div>
                    </article>

                    <!-- comments section -->
                    <div id="comments" class="mt-5">
                        <h4>Komentar</h4>
                        <?php if ($comments): ?>
                            <?php foreach ($comments as $c): ?>
                                <div class="border rounded p-3 mb-2">
                                    <strong><?php echo htmlspecialchars($c['name']); ?></strong>
                                    <small class="text-muted"> - <?php echo htmlspecialchars($c['date']); ?></small>
                                    <div><?php echo nl2br(htmlspecialchars($c['comment'])); ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>Belum ada komentar.</p>
                        <?php endif; ?>

                        <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']): ?>
                            <form method="post" class="mt-3">
                                <div class="form-group">
                                    <label>Tulis Komentar</label>
                                    <textarea name="comment" class="form-control" rows="3" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Kirim</button>
                            </form>
                        <?php else: ?>
                            <p><a href="login.php">Login</a> untuk memberikan komentar.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-4 pt-3 pt-lg-0">
                    <div class="bg-light py-2 px-4 mb-3">
                        <h3 class="m-0"><i class="fas fa-link"></i> Artikel Terkait</h3>
                    </div>
                    <?php
                    $related_articles = get_related_articles($slug, 5);
                    if (!empty($related_articles)):
                        foreach ($related_articles as $r) {
                            $r_slug = htmlspecialchars($r['slug']);
                            ?>
                            <div class="mb-3 pb-3" style="border-bottom: 1px solid #ddd;">
                                <div class="d-flex">
                                    <?php if (!empty($r['image'])): ?>
                                        <img src="<?php echo htmlspecialchars($r['image']); ?>" class="thumb-img mr-2" style="width: 70px; height: 70px; object-fit: cover; border-radius: 4px;" onerror="this.src='img/news-100x100-1.jpg'" alt="">
                                    <?php endif; ?>
                                    <div style="flex: 1;">
                                        <a class="h6" href="post.php?slug=<?php echo $r_slug; ?>"><?php echo htmlspecialchars(substr($r['title'], 0, 50)); ?></a>
                                        <div class="small text-muted">
                                            <span class="badge badge-secondary" style="font-size: 10px;"><?php echo htmlspecialchars($r['category']); ?></span>
                                            <div class="mt-1"><small><?php echo htmlspecialchars($r['date']); ?></small></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php
                        }
                    else:
                    ?>
                        <div class="alert alert-info">
                            <small>Belum ada artikel terkait.</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<?php include 'partials/footer.php'; ?>
    <a href="#" class="btn btn-dark back-to-top"><i class="fa fa-angle-up"></i></a>

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>

    <script src="js/main.js"></script>

    <script>
    $(document).ready(function() {
        // Like button
        $('.like-btn').click(function(e) {
            e.preventDefault();
            var btn = $(this);
            var slug = btn.data('slug');
            
            $.post('likes_handler.php', {
                action: 'like',
                slug: slug
            }, function(data) {
                if (data.success) {
                    btn.find('.like-count').text(data.likes);
                    btn.addClass('btn-primary').removeClass('btn-outline-primary');
                    btn.prop('disabled', true);
                }
            }, 'json');
        });

        // Bookmark button
        $('.bookmark-btn').click(function(e) {
            e.preventDefault();
            var btn = $(this);
            var slug = btn.data('slug');
            
            $.post('bookmarks_handler.php', {
                action: 'toggle',
                slug: slug
            }, function(data) {
                if (data.success) {
                    if (data.bookmarked) {
                        btn.find('.bookmark-text').text('Tersimpan');
                        btn.css('color', '#ffc107').css('border-color', '#ffc107');
                    } else {
                        btn.find('.bookmark-text').text('Simpan');
                        btn.css('color', '').css('border-color', '');
                    }
                }
            }, 'json');
        });
    });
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

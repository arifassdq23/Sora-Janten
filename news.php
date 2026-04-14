<?php
include 'koneksi.php';
include 'fetch_data.php';
include_once 'categories.php';
include 'track_views.php';

// get query and page
$q = isset($_GET['q']) ? strtolower(trim($_GET['q'])) : '';
$cat = isset($_GET['cat']) ? trim($_GET['cat']) : '';
$page = isset($_GET['page']) ? max(1,(int)$_GET['page']) : 1;
$perPage = 10;

$all = public_articles();

// calculate category counts for filter widget (still useful elsewhere)
$counts = [];
foreach($all as $a) {
    $c = $a['category'] ?? '';
    if ($c !== '') $counts[$c] = ($counts[$c] ?? 0) + 1;
}

// filter keyword
if ($q !== '') {
    $all = array_filter($all, function($a) use ($q) {
        return (stripos($a['title'],$q)!==false) || (stripos($a['excerpt'],$q)!==false) || (stripos($a['content'],$q)!==false);
    });
}

// category filter
if ($cat !== '') {
    $all = array_filter($all, function($a) use ($cat) {
        return isset($a['category']) && trim($a['category']) === $cat;
    });
}

$total = count($all);
$pages = ceil($total/$perPage);
$offset = ($page-1)*$perPage;
$slice = array_slice($all,$offset,$perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>News - Sora Janten</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="img/favicon.ico" rel="icon">

    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700;900&display=swap" rel="stylesheet">   

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.0/css/all.min.css" rel="stylesheet">

    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

    <link href="css/style.css" rel="stylesheet">
</head>
<body class="news-page">
<?php include 'partials/header.php'; ?>
<div class="container mt-4">
    <div class="row" style="row-gap:1.5rem;">
        <div class="col-lg-8">
            <h2 class="mb-4" style="color: #003d7a; border-bottom: 3px solid #FFD700; padding-bottom: 10px; font-weight: 700;">News</h2>
            <?php if(count($all) === 0): ?>
                <div class="alert alert-warning">Belum ada artikel untuk ditampilkan. Silakan tambah konten melalui dashboard.</div>
            <?php endif; ?>

            <?php if($q): ?><p class="text-muted mb-3"><i class="fas fa-search"></i> Search results for "<strong><?php echo htmlspecialchars($q); ?></strong>"</p><?php endif; ?>
            <?php if($cat): ?><p class="text-muted mb-3"><i class="fas fa-folder-open"></i> Menampilkan kategori: <strong><?php echo htmlspecialchars($cat); ?></strong></p><?php endif; ?>
            <?php if(empty($slice)): ?>
                <p class="text-muted">No articles found.</p>
            <?php else: ?>
                <div class="news-list">
                    <?php foreach($slice as $l): ?>
                        <?php $slug = htmlspecialchars($l['slug']); ?>
                        <div class="news-item">
                            <div class="news-item-image">
                                <?php if (!empty($l['image'])): 
                                    $news_img = thumb_image($l['image']);
                                    $news_srcset = get_image_srcset($l['image'], [80, 150]);
                                    $news_placeholder = 'data:image/svg+xml;base64,' . base64_encode('<svg width="80" height="80" xmlns="http://www.w3.org/2000/svg"><rect width="100%" height="100%" fill="#f0f0f0"/></svg>');
                                ?>
                                <img src="<?php echo $news_placeholder; ?>" data-src="<?php echo $news_img; ?>" <?php if ($news_srcset): ?>data-srcset="<?php echo $news_srcset; ?>"<?php endif; ?> alt="<?php echo htmlspecialchars($l['title']); ?>" loading="lazy">
                                <?php else: ?>
                                <img src="img/news-80x80-1.jpg" alt="<?php echo htmlspecialchars($l['title']); ?>" loading="lazy">
                                <?php endif; ?>
                            </div>
                            <div class="news-item-content">
                                <div class="news-item-meta">
                                    <?php $color = $CATEGORY_COLORS[$l['category']] ?? '#003d7a'; ?>
                                    <a class="category-badge small" style="background: <?php echo htmlspecialchars($color); ?>" href="news.php?cat=<?php echo urlencode($l['category']); ?>"><?php echo htmlspecialchars($l['category']); ?></a>
                                    <span class="px-1">/</span>
                                    <span class="news-date"><?php echo htmlspecialchars($l['date']); ?></span>
                                    <?php if (!empty($l['author_name'] ?? '') || !empty($l['author'] ?? '')): ?>
                                    <span class="px-1">|</span>
                                    <span class="news-author">oleh <?php echo htmlspecialchars(($l['author_name'] ?? $l['author']) ?: ''); ?></span>
                                    <?php endif; ?>
                                </div>
                                <a href="post.php?slug=<?php echo $slug; ?>" class="news-item-title"><?php echo htmlspecialchars($l['title']); ?></a>
                                <p class="news-item-excerpt"><?php echo htmlspecialchars($l['excerpt']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($pages > 1): ?>
                <nav aria-label="Pagination" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php for($p=1;$p<=$pages;$p++): ?>
                            <li class="page-item <?php echo $p==$page?'active':''; ?>">
                                <a class="page-link" href="news.php?page=<?php echo $p; ?><?php if($q): ?>&q=<?php echo urlencode($q); ?><?php endif; ?><?php if($cat): ?>&cat=<?php echo urlencode($cat); ?><?php endif; ?>"><?php echo $p; ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="col-lg-4">
            <div class="trending-home mb-4">
                <div class="trending-header mb-3">
                    <h5 class="m-0 section-title"><i class="fas fa-fire text-danger"></i> Trending</h5>
                </div>
                <?php $trending = get_trending_articles(6); if(!empty($trending)): ?>
                <div class="list-group list-group-flush">
                    <?php foreach($trending as $t):
                        $t_slug = htmlspecialchars($t['slug']);
                        $t_title = htmlspecialchars($t['title']);
                        $t_category = htmlspecialchars($t['category'] ?? '');
                    ?>
                    <a href="post.php?slug=<?php echo $t_slug; ?>" class="list-group-item list-group-item-action px-0 py-3 border-0 trending-item d-flex align-items-center">
                        <?php if (!empty($t['image'])):
                            $t_img_srcset = get_image_srcset($t['image'], [100, 160]);
                            $t_placeholder = 'data:image/svg+xml;base64,' . base64_encode('<svg width="100" height="70" xmlns="http://www.w3.org/2000/svg"><rect width="100%" height="100%" fill="#f0f0f0"/></svg>');
                        ?>
                        <img src="<?php echo $t_placeholder; ?>" data-src="<?php echo htmlspecialchars($t['image']); ?>" <?php if ($t_img_srcset): ?>data-srcset="<?php echo $t_img_srcset; ?>"<?php endif; ?> width="100" height="70" loading="lazy" class="trending-thumb rounded mr-3" alt="<?php echo $t_title; ?>">
                        <?php endif; ?>
                        <div class="trending-item-body">
                            <div class="font-weight-bold small mb-1 text-dark"><?php echo substr($t_title, 0, 70); ?><?php echo strlen($t_title) > 70 ? '...' : ''; ?></div>
                            <div class="text-secondary small"><?php echo $t_category; ?></div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="bg-white rounded shadow-sm p-4">
                <h5 class="section-title mb-3"><i class="fas fa-bolt mr-2"></i> Highlights</h5>
                <p class="mb-3 text-muted">Dapatkan berita terhangat dan top story tanpa harus scroll jauh.</p>
                <a href="index.php" class="btn btn-outline-dark btn-block">Kembali ke Home</a>
            </div>
        </div>
    </div>
</div>
<?php include 'partials/footer.php'; ?>

<script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
<script src="lib/easing/easing.min.js"></script>
<script src="lib/owlcarousel/owl.carousel.min.js"></script>
<script src="js/lazyload.js"></script>
<script src="js/main.js"></script>
<script src="js/dropdown-handler.js"></script>

<script>
// Theme toggle - include on all pages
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
    if (saved) {
        setTheme(saved);
    }
    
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
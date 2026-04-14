<?php 
include 'koneksi.php';
include 'fetch_data.php';
include_once 'categories.php';
include 'track_views.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Sora Janten</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Free HTML Templates" name="keywords">
    <meta content="Free HTML Templates" name="description">

    <link href="img/favicon.ico" rel="icon">

    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700;900&display=swap" rel="stylesheet"> 

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.0/css/all.min.css" rel="stylesheet">

    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

    <link href="css/style.css?v=20260413" rel="stylesheet">
</head>

<body>
<?php include 'partials/header.php'; ?>

    <!-- main homepage hero section with trending sidebar -->
    <div class="container py-4">
        <div class="row" style="row-gap:1.5rem;">
            <div class="col-lg-8">
                <?php
                $all_reversed = array_reverse(public_articles());
                $hero_articles = array_slice($all_reversed, 0, 4);
                $hero_main = $hero_articles[0] ?? null;
                $hero_secondary = array_slice($hero_articles, 1, 3);
                ?>
                <?php if ($hero_main):
                    $hero_img = !empty($hero_main['image']) ? htmlspecialchars($hero_main['image']) : 'img/news-700x435-1.jpg';
                    $hero_img_2x = !empty($hero_main['image']) ? get_image_2x($hero_main['image']) : 'img/news-700x435-1.jpg';
                    $hero_slug = !empty($hero_main['slug']) ? htmlspecialchars($hero_main['slug']) : '#';
                    $hero_excerpt = !empty($hero_main['excerpt']) ? htmlspecialchars($hero_main['excerpt']) : '';
                    $hero_color = $CATEGORY_COLORS[$hero_main['category']] ?? '#003d7a';
                    $hero_placeholder = 'data:image/svg+xml;base64,' . base64_encode('<svg width="900" height="600" xmlns="http://www.w3.org/2000/svg"><rect width="100%" height="100%" fill="#f0f0f0"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" font-family="Arial" font-size="16" fill="#999">Loading...</text></svg>');
                ?>
                <div class="hero-feature mb-4">
                    <img class="hero-img" src="<?php echo $hero_placeholder; ?>" data-src="<?php echo $hero_img; ?>" data-src-2x="<?php echo $hero_img_2x; ?>" width="900" height="600" loading="lazy" onerror="this.src='img/news-700x435-1.jpg'" alt="<?php echo htmlspecialchars($hero_main['title']); ?>">
                    <div class="hero-overlay">
                        <?php $hero_author = !empty($hero_main['author_name'] ?? '') ? htmlspecialchars($hero_main['author_name'] ?? $hero_main['author']) : 'admin'; ?>
                        <div class="hero-meta d-flex flex-wrap align-items-center text-white small mb-3">
                            <a class="category-badge text-white mr-2" style="background: <?php echo htmlspecialchars($hero_color); ?>" href="news.php?cat=<?php echo urlencode($hero_main['category']); ?>"><?php echo htmlspecialchars($hero_main['category']); ?></a>
                            <span class="hero-meta-separator mr-2">Recent</span>
                            <span class="hero-meta-separator mr-2">oleh <?php echo $hero_author; ?></span>
                            <span><?php echo htmlspecialchars($hero_main['date'] ?? ''); ?></span>
                        </div>
                        <a class="hero-title" href="post.php?slug=<?php echo $hero_slug; ?>"><?php echo htmlspecialchars($hero_main['title']); ?></a>
                        <p class="hero-excerpt mb-3"><?php echo substr($hero_excerpt, 0, 180); ?><?php echo strlen($hero_excerpt) > 180 ? '...' : ''; ?></p>
                        <a class="hero-readmore" href="post.php?slug=<?php echo $hero_slug; ?>">Baca Selengkapnya <i class="fas fa-arrow-right ml-1"></i></a>
                    </div>
                </div>
                <?php endif; ?>

                <div class="row small-feature-grid" style="row-gap:1.25rem;">
                    <?php foreach ($hero_secondary as $sub):
                        $sub_img = !empty($sub['image']) ? thumb_image($sub['image']) : 'img/news-500x280-1.jpg';
                        $sub_img_srcset = !empty($sub['image']) ? get_image_srcset($sub['image'], [300, 500]) : '';
                        $sub_slug = !empty($sub['slug']) ? htmlspecialchars($sub['slug']) : '#';
                        $sub_color = $CATEGORY_COLORS[$sub['category']] ?? '#003d7a';
                    ?>
                    <div class="col-md-4">
                        <div class="article-card small-feature-card">
                            <img class="card-img-top" src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzAwIiBoZWlnaHQ9IjIwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjBmMGYwIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGRvbWluYW50LWJhc2VsaW5lPSJtaWRkbGUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxMiIgZmlsbD0iIzk5OSI+TG9hZGluZy4uLjwvdGV4dD48L3N2Zz4=" data-src="<?php echo $sub_img; ?>" <?php if ($sub_img_srcset): ?>data-srcset="<?php echo $sub_img_srcset; ?>"<?php endif; ?> width="300" height="200" loading="lazy" onerror="this.src='img/news-500x280-1.jpg'" alt="<?php echo htmlspecialchars($sub['title']); ?>">
                            <div class="card-body">
                                <div class="mb-2">
                                    <a class="category-badge small text-white" style="background: <?php echo htmlspecialchars($sub_color); ?>" href="news.php?cat=<?php echo urlencode($sub['category']); ?>"><?php echo htmlspecialchars($sub['category']); ?></a>
                                </div>
                                <h5 class="card-title mb-2"><a href="post.php?slug=<?php echo $sub_slug; ?>"><?php echo htmlspecialchars($sub['title']); ?></a></h5>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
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
                    <a href="news.php" class="btn btn-outline-dark btn-block">Lihat Semua Berita</a>
                </div>
            </div>
        </div>
    </div>
    <div class="container-fluid popular-strip py-4 mb-4">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="popular-banner text-center">
                    <span>TERPOPULER</span>
                </div>
            </div>
        </div>
    </div>
    <div class="container py-3">
        <div class="row" style="row-gap: 1rem;">
                <div class="col-lg-8">
                    <!-- Load More Button above Latest News -->
                    <div class="text-center mb-4">
                        <button id="load-more-btn" class="btn btn-primary">Load More</button>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <div id="latest-section" style="border-left: 4px solid #003d7a; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border-radius: 6px;" class="bg-white py-3 px-4 mb-4">
                                <div class="d-flex align-items-center justify-content-between">
                                    <h3 class="m-0 section-title"><i class="fas fa-newspaper mr-2"></i>Latest News</h3>
                                    <a class="btn btn-sm btn-primary" href="news.php">Lihat Semua →</a>
                                </div>
                            </div>
                        </div>
                        <?php
                        // show 6 latest articles
                        $all_reversed = array_reverse(public_articles());
                        $latestList = array_slice($all_reversed, 0, 6);
                        foreach ($latestList as $l) {
                        ?>
                        <div class="col-lg-6">
    <?php
    $img3 = !empty($l['image']) ? thumb_image($l['image']) : 'img/news-500x280-1.jpg';
    $img3_srcset = !empty($l['image']) ? get_image_srcset($l['image'], [300, 500]) : '';
    $l_slug = !empty($l['slug']) ? htmlspecialchars($l['slug']) : '#';
    $color = $CATEGORY_COLORS[$l['category']] ?? '#003d7a';
    ?>
    <div class="card article-card mb-4">
        <img class="card-img-top news-img" src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNTAwIiBoZWlnaHQ9IjI4MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjBmMGYwIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGRvbWluYW50LWJhc2VsaW5lPSJtaWRkbGUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzk5OSI+TG9hZGluZy4uLjwvdGV4dD48L3N2Zz4=" data-src="<?php echo $img3; ?>" <?php if ($img3_srcset): ?>data-srcset="<?php echo $img3_srcset; ?>"<?php endif; ?> width="500" height="280" loading="lazy" onerror="this.src='img/news-500x280-1.jpg'" alt="<?php echo htmlspecialchars($l['title']); ?>">
        <div class="card-body">
            <div class="mb-1" style="font-size: 13px;">
                <a class="category-badge small" style="background: <?php echo htmlspecialchars($color); ?>" href="news.php?cat=<?php echo urlencode($l['category']); ?>"><?php echo htmlspecialchars($l['category']); ?></a>
                <span class="px-1">/</span>
                <span><?php echo htmlspecialchars($l['date']); ?></span>
                <?php if (!empty($l['author_name'] ?? '') || !empty($l['author'] ?? '')): ?>
                <span class="px-1">|</span>
                <span class="text-primary">oleh <?php echo htmlspecialchars(($l['author_name'] ?? $l['author']) ?: ''); ?></span>
                <?php endif; ?>
            </div>
            <h5 class="card-title"><a href="post.php?slug=<?php echo $l_slug; ?>"><?php echo htmlspecialchars($l['title']); ?></a></h5>
            <p class="card-text mb-0"><?php echo substr(htmlspecialchars($l['excerpt']), 0, 100); ?>...</p>
        </div>
    </div>
</div>
                        <?php } ?>
                    </div>
                </div>
                <div class="col-lg-4 pt-2 pt-lg-0 px-2 px-lg-3">

                    <!-- sidebar categories -->
                    <div class="mb-4 sidebar-section-card">
                        <div class="bg-white py-2 px-4 mb-3">
                            <h3 class="m-0 section-title"><i class="fas fa-th-list"></i> Kategori</h3>
                        </div>
                        <div class="row sidebar-categories">
                            <?php foreach ($CATEGORIES as $cat):
                                $color = $CATEGORY_COLORS[$cat] ?? '#6c757d';
                            ?>
                            <div class="col-6 mb-2">
                                <a href="news.php?cat=<?php echo urlencode($cat); ?>" class="btn btn-block btn-sm text-white" style="background: <?php echo htmlspecialchars($color); ?>"><?php echo htmlspecialchars($cat); ?></a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if (isset($_GET['subscribed'])): ?>
                        <?php if ($_GET['subscribed'] === '1'): ?>
                            <div class="alert alert-success">
                                Terima kasih! Silakan periksa email Anda untuk mengonfirmasi.
                            </div>
                        <?php else: ?>
                            <div class="alert alert-danger">Email tidak valid. Silakan coba lagi.</div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if (isset($_GET['confirmed'])): ?>
                        <?php if ($_GET['confirmed'] === '1'): ?>
                            <div class="alert alert-success">Email Anda telah dikonfirmasi. Terima kasih!</div>
                        <?php else: ?>
                            <div class="alert alert-danger">Link konfirmasi tidak valid atau sudah dipakai.</div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if (isset($_GET['unsub'])): ?>
                        <?php if ($_GET['unsub'] === '1'): ?>
                            <div class="alert alert-success">Anda telah berhenti berlangganan.</div>
                        <?php else: ?>
                            <div class="alert alert-danger">Proses berhenti berlangganan gagal.</div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div class="mb-4">
                        <div style="border-left: 4px solid #003d7a; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border-radius: 6px;" class="bg-white py-3 px-4 mb-3">
                            <h3 class="m-0 section-title">Update Terbaru</h3>
                        </div>
                        <form action="subscribe.php" method="post" class="mb-3">
                            <div class="form-group">
                                <input type="email" name="email" class="form-control" placeholder="Masukkan email Anda" required>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Berlangganan</button>
                        </form>
                        <small class="form-text text-muted">Sudah berlangganan? <a href="unsubscribe.php">Berhenti berlangganan</a></small>
                    </div>

                    <div class="mb-4">
                        <div style="border-left: 4px solid #003d7a; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border-radius: 6px;" class="bg-white py-3 px-4 mb-3">
                            <h3 class="m-0 section-title">Berita Terkini</h3>
                        </div>
                        <ul class="list-unstyled">
                            <?php
                            $recent_items = array_slice(array_reverse(public_articles()), 0, 3);
                            foreach ($recent_items as $ri):
                                $ri_slug = !empty($ri['slug']) ? htmlspecialchars($ri['slug']) : '#';
                            ?>
                            <li class="mb-3"><a href="post.php?slug=<?php echo $ri_slug; ?>" class="text-dark small font-weight-500"><?php echo htmlspecialchars($ri['title']); ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="mb-4">
                        <div style="border-left: 4px solid #003d7a; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border-radius: 6px;" class="bg-white py-3 px-4 mb-3">
                            <h3 class="m-0 section-title">Ikuti Kami</h3>
                        </div>
                        <div class="social-icons mb-2">
                        <a href="#" class="social-icon facebook" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-icon twitter" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-icon instagram" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-icon youtube" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                    </div>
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
    <script src="js/preload-critical.js"></script>
    <script src="js/lazyload.js"></script>

    <script src="js/main.js"></script>
    <script src="js/dropdown-handler.js"></script>
    

    <script>
    // Theme toggle
    document.addEventListener('DOMContentLoaded', function() {
        function setTheme(mode) {
            if (mode === 'dark') {
                document.documentElement.classList.add('dark-mode');
                document.body.classList.add('dark-mode');
                document.querySelectorAll('.theme-toggle i').forEach(function(el) {
                    el.classList.remove('fa-sun');
                    el.classList.add('fa-moon');
                });
            } else {
                document.documentElement.classList.remove('dark-mode');
                document.body.classList.remove('dark-mode');
                document.querySelectorAll('.theme-toggle i').forEach(function(el) {
                    el.classList.remove('fa-moon');
                    el.classList.add('fa-sun');
                });
            }
            localStorage.setItem('theme', mode);
        }
        
        // Restore saved theme preference (set by header.php)
        var saved = localStorage.getItem('theme');
        if (saved) setTheme(saved);
        
        // Update icon state on initial load if header.php already set theme
        var currentTheme = document.body.classList.contains('dark-mode') ? 'dark' : 'light';
        if (currentTheme === 'dark') {
            document.querySelectorAll('.theme-toggle i').forEach(function(el) {
                el.classList.remove('fa-sun');
                el.classList.add('fa-moon');
            });
        }
        
        document.querySelectorAll('.theme-toggle').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                var current = document.body.classList.contains('dark-mode') ? 'dark' : 'light';
                setTheme(current === 'dark' ? 'light' : 'dark');
            });
        });
    });

    // Load More functionality - Improved & Dynamic
    let offset = 6; // Start after the initial 6 articles
    const loadMoreBtn = document.getElementById('load-more-btn');
    
    // Find the correct article container - should be the first .row inside col-lg-8
    const articleContainer = document.querySelector('.col-lg-8 > .row');

    if (loadMoreBtn && articleContainer) {
        loadMoreBtn.addEventListener('click', function() {
            loadMoreBtn.disabled = true;
            loadMoreBtn.textContent = 'Loading...';

            // Fetch more articles dynamically
            fetch(`load_more.php?offset=${offset}&limit=6`)
                .then(response => {
                    if (!response.ok) throw new Error('Network error');
                    return response.json();
                })
                .then(data => {
                    if (data.html && data.html.trim()) {
                        // Insert new articles into container
                        articleContainer.insertAdjacentHTML('beforeend', data.html);
                        offset += 6;
                        loadMoreBtn.disabled = false;
                        loadMoreBtn.textContent = 'Load More';
                        
                        // Reinitialize lazy loading for new images
                        if (typeof lazyLoadImages === 'function') {
                            lazyLoadImages();
                        }
                    } else {
                        // No more articles to load
                        loadMoreBtn.textContent = 'No More Articles';
                        loadMoreBtn.disabled = true;
                        loadMoreBtn.style.opacity = '0.5';
                    }
                })
                .catch(error => {
                    console.error('Error loading more articles:', error);
                    loadMoreBtn.disabled = false;
                    loadMoreBtn.textContent = 'Try Again';
                });
        });
    }
    </script>
</body>
</html>
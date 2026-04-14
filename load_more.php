<?php
include 'koneksi.php';
include 'fetch_data.php';
include_once 'categories.php';

$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 6;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 6;

$all_reversed = array_reverse(public_articles());
$articles = array_slice($all_reversed, $offset, $limit);

if (empty($articles)) {
    echo json_encode(['hasMore' => false, 'html' => '']);
    exit;
}

ob_start();
foreach ($articles as $l) {
    $img3 = !empty($l['image']) ? thumb_image($l['image']) : 'img/news-500x280-1.jpg';
    $img3_srcset = !empty($l['image']) ? get_image_srcset($l['image'], [300, 500]) : '';
    $l_slug = !empty($l['slug']) ? htmlspecialchars($l['slug']) : '#';
    $color = $CATEGORY_COLORS[$l['category']] ?? '#003d7a';

    // Create placeholder for lazy loading
    $placeholder = 'data:image/svg+xml;base64,' . base64_encode('<svg width="500" height="280" xmlns="http://www.w3.org/2000/svg"><rect width="100%" height="100%" fill="#f0f0f0"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" font-family="Arial" font-size="14" fill="#999">Loading...</text></svg>');
    ?>
    <div class="col-lg-6">
        <div class="card article-card mb-4">
            <img class="card-img-top news-img" src="<?php echo $placeholder; ?>" data-src="<?php echo $img3; ?>" <?php if ($img3_srcset): ?>data-srcset="<?php echo $img3_srcset; ?>"<?php endif; ?> width="500" height="280" loading="lazy" onerror="this.src='img/news-500x280-1.jpg'" alt="<?php echo htmlspecialchars($l['title']); ?>">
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
    <?php
}
$html = ob_get_clean();

echo json_encode(['hasMore' => count($articles) == $limit, 'html' => $html]);
?>
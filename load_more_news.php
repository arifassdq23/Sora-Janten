<?php
include 'koneksi.php';
include 'fetch_data.php';
include_once 'categories.php';

// get query and page (ignore category filter)
$q = isset($_GET['q']) ? strtolower(trim($_GET['q'])) : '';
// always show all categories, ignore any ?cat= parameter
$cat = '';
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 10;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;

$all = public_articles();

// filter keyword
if ($q !== '') {
    $all = array_filter($all, function($a) use ($q) {
        return (stripos($a['title'],$q)!==false) || (stripos($a['excerpt'],$q)!==false) || (stripos($a['content'],$q)!==false);
    });
}

// category filtering is dropped completely; we already set $cat to ''

$articles = array_slice($all, $offset, $limit);

if (empty($articles)) {
    echo json_encode(['hasMore' => false, 'html' => '']);
    exit;
}

ob_start();
foreach($articles as $l):
    $slug = htmlspecialchars($l['slug']);
    ?>
    <div class="mb-4 d-flex align-items-start">
        <?php if (!empty($l['image'])): ?>
        <img src="<?php echo thumb_image($l['image']); ?>" alt="" width="120" height="80" style="object-fit:cover; border-radius:4px; margin-right:15px;" loading="lazy">
        <?php else: ?>
        <img src="img/news-80x80-1.jpg" alt="" width="120" height="80" style="object-fit:cover; border-radius:4px; margin-right:15px;" loading="lazy">
        <?php endif; ?>
        <div>
            <h3><a href="post.php?slug=<?php echo $slug; ?>"><?php echo htmlspecialchars($l['title']); ?></a></h3>
            <p class="text-muted mb-0">
                <?php echo htmlspecialchars($l['date']); ?> 
                &middot; 
                <?php $color = $CATEGORY_COLORS[$l['category']] ?? '#003d7a'; ?><a class="category-badge small" style="background: <?php echo htmlspecialchars($color); ?>" href="news.php?cat=<?php echo urlencode($l['category']); ?>"><?php echo htmlspecialchars($l['category']); ?></a>
                <?php if (!empty($l['author_name'] ?? '') || !empty($l['author'] ?? '')): ?>
                &middot; 
                <span class="text-primary">oleh <?php echo htmlspecialchars(($l['author_name'] ?? $l['author']) ?: ''); ?></span>
                <?php endif; ?>
            </p>
            <p><?php echo htmlspecialchars($l['excerpt']); ?></p>
        </div>
    </div>
    <?php
endforeach;
$html = ob_get_clean();

echo json_encode(['hasMore' => count($articles) == $limit, 'html' => $html]);
?>
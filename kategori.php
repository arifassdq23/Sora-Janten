<?php
include 'koneksi.php';
include 'fetch_data.php';
include 'categories.php';

$articles = public_articles();
$counts = [];
foreach ($articles as $a) {
    $cat = $a['category'] ?? '';
    if ($cat) {
        $counts[$cat] = ($counts[$cat] ?? 0) + 1;
    }
}

$category_order = $CATEGORIES;
usort($category_order, function($a, $b) use ($counts) {
    return ($counts[$b] ?? 0) <=> ($counts[$a] ?? 0);
});

function hex_darken($hex, $percent = 0.15) {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    $r = hexdec(substr($hex,0,2));
    $g = hexdec(substr($hex,2,2));
    $b = hexdec(substr($hex,4,2));
    $r = max(0, min(255, (int)($r * (1 - $percent))));
    $g = max(0, min(255, (int)($g * (1 - $percent))));
    $b = max(0, min(255, (int)($b * (1 - $percent))));
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Kategori - Sora Janten</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="img/favicon.ico" rel="icon">

    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.0/css/all.min.css" rel="stylesheet">

    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<?php include 'partials/header.php'; ?>
<div class="container mt-4">
    <h2 class="mb-4">Kategori</h2>
    <?php if(count($articles) === 0): ?>
        <div class="alert alert-warning">Belum ada artikel, jadi kategori belum memiliki konten.</div>
    <?php endif; ?>
    <div class="row">
        <div class="col-md-6">
            <div class="category-grid">
                <?php foreach ($category_order as $c):
                    $base = isset($CATEGORY_COLORS[$c]) ? $CATEGORY_COLORS[$c] : sprintf('#%06X', crc32($c) & 0xFFFFFF);
                    $dark = hex_darken($base, 0.18);
                    $count = isset($counts[$c]) ? $counts[$c] : 0;
                    $style = "background: linear-gradient(135deg, {$base}, {$dark});";
                ?>
                    <a class="category-card<?php echo $count === 0 ? ' category-card-empty' : ''; ?>" href="news.php?cat=<?php echo urlencode($c); ?>" style="<?php echo $style; ?>">
                        <div class="cat-count"><?php echo $count; ?></div>
                        <h4 class="cat-title"><?php echo htmlspecialchars($c); ?></h4>
                        <span class="cat-sub"><?php echo $count > 0 ? 'Lihat semua artikel →' : 'Belum ada artikel'; ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="col-md-6">
            <h5>Top Artikel per Kategori</h5>
            <?php foreach ($category_order as $c): ?>
                <h6 class="mt-3"><?php echo htmlspecialchars($c); ?> <small class="text-muted">(<?php echo $counts[$c] ?? 0; ?>)</small></h6>
                <ul class="pl-3">
                    <?php $found = 0; foreach ($articles as $a) {
                        if (isset($a['category']) && $a['category'] === $c) {
                            $found++;
                            if ($found > 3) break;
                    ?>
                        <li><a href="post.php?slug=<?php echo htmlspecialchars($a['slug']); ?>"><?php echo htmlspecialchars($a['title']); ?></a></li>
                    <?php }
                    }
                    if ($found === 0) echo '<li class="text-muted">Belum ada artikel.</li>'; ?>
                </ul>
            <?php endforeach; ?>
        </div>
    </div>
</div>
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

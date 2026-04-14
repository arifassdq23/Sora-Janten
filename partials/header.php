<?php
// simplified header reuse from index
// ensure session is started so login/profile logic works everywhere
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// basic security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: no-referrer-when-downgrade');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');

$__DAY_NAMES = [
    'Sunday' => 'Minggu',
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat',
    'Saturday' => 'Sabtu',
];
$__MONTH_NAMES = [
    1 => 'Januari',
    2 => 'Februari',
    3 => 'Maret',
    4 => 'April',
    5 => 'Mei',
    6 => 'Juni',
    7 => 'Juli',
    8 => 'Agustus',
    9 => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember',
];
$displayDate = $__DAY_NAMES[date('l')] . ', ' . date('d ') . $__MONTH_NAMES[(int)date('n')] . date(' Y');
?>
<script>
// Restore theme preference from localStorage on page load
(function() {
    const savedTheme = localStorage.getItem('theme') || 'light';
    if (savedTheme === 'dark') {
        document.documentElement.classList.add('dark-mode');
        document.body.classList.add('dark-mode');
    } else {
        document.documentElement.classList.remove('dark-mode');
        document.body.classList.remove('dark-mode');
    }
})();
</script>
<div class="header-top-bar py-2">
    <div class="container-fluid">
        <div class="container d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <a href="index.php" class="navbar-brand mr-4">
                    <h3 class="m-0 text-dark font-weight-bold"><span style="color:#003d7a;">Sora</span> Janten</h3>
                </a>
            <div class="d-none d-lg-block text-muted small header-date">
                <?php echo $displayDate; ?>
            </div>
        </div>
        <form action="news.php" method="get" class="top-search d-none d-md-flex align-items-center">
            <div class="input-group" style="min-width: 320px;">
                <input type="text" name="q" class="form-control" placeholder="Cari Berita" value="<?php echo isset($_GET['q'])?htmlspecialchars($_GET['q']):''; ?>">
                <?php if (isset($_GET['cat']) && $_GET['cat'] !== ''): ?>
                    <input type="hidden" name="cat" value="<?php echo htmlspecialchars($_GET['cat']); ?>">
                <?php endif; ?>
                <div class="input-group-append">
                    <button class="btn btn-outline-secondary" type="submit"><i class="fa fa-search"></i></button>
                </div>
            </div>
        </form>
        <div class="d-flex align-items-center" style="gap: 10px;">
            <a href="#" class="btn btn-sm btn-danger">Network</a>
            <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']): ?>
                <div class="dropdown">
                    <button class="btn btn-link text-dark p-0" type="button" id="userMenu" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-user-circle" style="font-size: 20px;"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right shadow-sm" aria-labelledby="userMenu" style="width: 220px; padding: 0;">
                        <div class="px-3 py-2 text-center border-bottom">
                            <div class="text-secondary small">@<?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></div>
                            <div class="font-weight-bold text-dark"><?php echo htmlspecialchars($_SESSION['name'] ?? $_SESSION['username'] ?? ''); ?></div>
                        </div>
                        <a class="dropdown-item" href="dashboard.php?section=account"><i class="fas fa-user mr-2"></i>Profil Saya</a>
                        <a class="dropdown-item" href="dashboard.php?section=home"><i class="fas fa-pen mr-2"></i>Tulis Artikel</a>
                        <a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt mr-2"></i>Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php" class="btn btn-sm btn-outline-dark">Login</a>
            <?php endif; ?>
            <button class="theme-toggle btn btn-sm btn-link text-dark" title="Toggle theme"><i class="fas fa-sun"></i></button>
        </div>
    </div>
</div>
<div class="container p-0 mb-4">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark py-3 shadow-sm">
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarCollapse" aria-controls="navbarCollapse" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarCollapse">
            <div class="navbar-nav mr-auto">
                <?php
include_once __DIR__ . '/../categories.php';
$current = basename($_SERVER['PHP_SELF']);
function navItem($href, $label) {
    global $current;
    $active = ($current === $href) ? ' active' : '';
    echo "<a href=\"$href\" class=\"nav-item nav-link$active\">$label</a>";
}
navItem('index.php','Home');
navItem('news.php','News');
$headerAll = public_articles();
$headerCounts = [];
foreach ($headerAll as $item) {
    $catName = $item['category'] ?? '';
    if ($catName !== '') $headerCounts[$catName] = ($headerCounts[$catName] ?? 0) + 1;
}
echo '<div class="nav-item dropdown">' . "\n";
echo '<a class="nav-link dropdown-toggle" href="#" id="catMenu" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">Kategori</a>' . "\n";
echo '<div class="dropdown-menu" aria-labelledby="catMenu">';
foreach ($CATEGORIES as $c) {
    $num = isset($headerCounts[$c]) ? (int)$headerCounts[$c] : 0;
    $color = $CATEGORY_COLORS[$c] ?? '#ED1C24';
    echo '<a class="dropdown-item d-flex justify-content-between align-items-center" href="news.php?cat=' . urlencode($c) . '">';
    echo '<span class="category-badge small" style="background: '.htmlspecialchars($color).'">'.htmlspecialchars($c).'</span>';
    echo ' <span class="badge badge-secondary">' . $num . '</span></a>';
}
echo '<div class="dropdown-divider"></div>';
echo '<a class="dropdown-item" href="kategori.php">Lihat Semua Kategori</a>';
echo '</div>';
echo '</div>';
navItem('contact.php','Contact');
?>
            </div>
        </div>
    </nav>
</div>
<?php
include 'koneksi.php';
include 'fetch_data.php';
include 'categories.php';
// Only admin allowed
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || ($_SESSION['username'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add']) && trim($_POST['name']) !== '') {
        $name = trim($_POST['name']);
        $color = trim($_POST['color']) ?: '#ED1C24';
        // append if not exists
        if (!in_array($name, $CATEGORIES)) {
            $CATEGORIES[] = $name;
        }
        $CATEGORY_COLORS[$name] = $color;
        save_categories($CATEGORIES, $CATEGORY_COLORS);
        header('Location: admin_categories.php');
        exit;
    }
    if (isset($_POST['save'])) {
        // reorder/save all
        $new = array_map('trim', $_POST['cat'] ?? []);
        $new = array_values(array_filter($new, function($v){return $v !== ''; }));
        $colors = [];
        foreach ($new as $n) {
            $colors[$n] = $_POST['color_'.$n] ?? ($CATEGORY_COLORS[$n] ?? '#ED1C24');
        }
        save_categories($new, $colors);
        header('Location: admin_categories.php');
        exit;
    }
}

// handle delete via GET
if (isset($_GET['remove'])) {
    $rem = $_GET['remove'];
    $CATEGORIES = array_values(array_filter($CATEGORIES, function($v) use ($rem){ return $v !== $rem; }));
    if (isset($CATEGORY_COLORS[$rem])) unset($CATEGORY_COLORS[$rem]);
    save_categories($CATEGORIES, $CATEGORY_COLORS);
    header('Location: admin_categories.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Kelola Kategori - Admin</title>
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<?php include 'partials/header.php'; ?>
<div class="container mt-4">
    <h2>Kelola Kategori</h2>
    <div class="card mb-3">
        <div class="card-body">
            <form method="post" class="form-inline">
                <input type="text" name="name" class="form-control mr-2" placeholder="Nama kategori" required>
                <input type="color" name="color" class="form-control mr-2" value="#ED1C24">
                <button name="add" class="btn btn-primary">Tambah</button>
            </form>
        </div>
    </div>
    <form method="post">
        <div class="card">
            <div class="card-body">
                <h5>Daftar Kategori</h5>
                <table class="table table-sm">
                    <thead><tr><th>Nama</th><th>Warna</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($CATEGORIES as $c): ?>
                            <tr>
                                <td><input class="form-control" name="cat[]" value="<?php echo htmlspecialchars($c); ?>"></td>
                                <td><input type="color" name="color_<?php echo htmlspecialchars($c); ?>" value="<?php echo htmlspecialchars($CATEGORY_COLORS[$c] ?? '#ED1C24'); ?>"></td>
                                <td><a class="btn btn-sm btn-danger" href="admin_categories.php?remove=<?php echo urlencode($c); ?>" onclick="return confirm('Hapus kategori?')">Hapus</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <button name="save" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </div>
    </form>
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

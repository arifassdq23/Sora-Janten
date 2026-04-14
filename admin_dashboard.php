<?php
session_start();
require 'koneksi.php';
require 'fetch_data.php';
require 'track_views.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['username'] !== 'admin') {
    header('Location: index.php');
    exit;
}

$tab = $_GET['tab'] ?? 'overview';

// Get statistics
$total_users = 0;
$total_articles = 0;
$total_comments = 0;
$total_views = 0;

if (file_exists('users.csv')) {
    $file = fopen('users.csv', 'r');
    while ($row = fgetcsv($file)) {
        if (isset($row[0]) && $row[0] !== 'username') {
            $total_users++;
        }
    }
    fclose($file);
}

if (file_exists('data.csv')) {
    $file = fopen('data.csv', 'r');
    while ($row = fgetcsv($file)) {
        if (isset($row[0]) && $row[0] !== 'No') {
            $total_articles++;
        }
    }
    fclose($file);
}

if (file_exists('comments.csv')) {
    $file = fopen('comments.csv', 'r');
    while ($row = fgetcsv($file)) {
        if (isset($row[0])) {
            $total_comments++;
        }
    }
    fclose($file);
}

if (file_exists('views.csv')) {
    $file = fopen('views.csv', 'r');
    while ($row = fgetcsv($file)) {
        if (isset($row[1])) {
            $total_views += intval($row[1]);
        }
    }
    fclose($file);
}

// Helper functions for article management
function generateSlug($title) {
    return preg_replace('/[^a-z0-9]+/', '-', strtolower($title));
}

function getNextArticleNumber() {
    $csvFile = __DIR__ . '/data.csv';
    if (!file_exists($csvFile) || filesize($csvFile) === 0) {
        return 0;
    }
    $maxNo = 0;
    if (($h = fopen($csvFile, 'r')) !== false) {
        $hdr = fgetcsv($h);
        while (($row = fgetcsv($h)) !== false) {
            if (isset($row[0]) && is_numeric($row[0])) {
                $maxNo = max($maxNo, intval($row[0]));
            }
        }
        fclose($h);
    }
    return $maxNo;
}

function updateArticleInCSV($slug, $newRow) {
    $csvFile = __DIR__ . '/data.csv';
    if (!file_exists($csvFile)) return false;

    $rows = [];
    if (($h = fopen($csvFile, 'r')) !== false) {
        $hdr = fgetcsv($h);
        while (($row = fgetcsv($h)) !== false) {
            if (count($hdr) === count($row)) {
                $data = array_combine($hdr, $row);
                if (isset($data['Slug']) && $data['Slug'] === $slug) {
                    // Admin can update any article
                    $row = $newRow;
                }
            }
            $rows[] = $row;
        }
        fclose($h);
    }

    if (($w = fopen($csvFile, 'w')) !== false) {
        fputcsv($w, ['No','Username','Name','KPH','Judul','Slug','Date','Excerpt','Gambar','Isi Berita']);
        foreach ($rows as $row) {
            fputcsv($w, $row);
        }
        fclose($w);
        return true;
    }
    return false;
}

function addArticleToCSV($newRow) {
    $csvFile = __DIR__ . '/data.csv';
    $writeHeader = !file_exists($csvFile) || filesize($csvFile) === 0;

    $fp = fopen($csvFile, 'a');
    if ($writeHeader) {
        fputcsv($fp, ['No','Username','Name','KPH','Judul','Slug','Date','Excerpt','Gambar','Isi Berita']);
    }
    fputcsv($fp, $newRow);
    fclose($fp);
    return true;
}

// Handle delete action for admin (can delete any article)
if (isset($_GET['delete']) && !empty($_GET['slug'])) {
    $slugToDelete = trim($_GET['slug']);
    if (file_exists('data.csv')) {
        $rows = [];
        if (($h = fopen('data.csv', 'r')) !== false) {
            $hdr = fgetcsv($h);
            while (($row = fgetcsv($h)) !== false) {
                if (count($hdr) === count($row)) {
                    $data = array_combine($hdr, $row);
                    if (isset($data['Slug']) && $data['Slug'] === $slugToDelete) {
                        // Admin can delete any article
                        continue;
                    }
                }
                $rows[] = $row;
            }
            fclose($h);
        }
        // write back without the deleted row
        if (($w = fopen('data.csv', 'w')) !== false) {
            fputcsv($w, $hdr);
            foreach ($rows as $row) {
                fputcsv($w, $row);
            }
            fclose($w);
        }
    }
    header('Location: admin_dashboard.php?tab=articles');
    exit;
}

// Handle delete comment action for admin
if (isset($_GET['delete_comment']) && !empty($_GET['comment_index'])) {
    $commentIndex = intval($_GET['comment_index']);
    if (file_exists('comments.csv')) {
        $rows = [];
        if (($h = fopen('comments.csv', 'r')) !== false) {
            $hdr = fgetcsv($h);
            $index = 0;
            while (($row = fgetcsv($h)) !== false) {
                if ($index !== $commentIndex) {
                    $rows[] = $row;
                }
                $index++;
            }
            fclose($h);
        }
        // write back without the deleted comment
        if (($w = fopen('comments.csv', 'w')) !== false) {
            fputcsv($w, $hdr);
            foreach ($rows as $row) {
                fputcsv($w, $row);
            }
            fclose($w);
        }
    }
    header('Location: admin_dashboard.php?tab=comments');
    exit;
}

// Handle verify user action for admin
if (isset($_GET['verify_user']) && !empty($_GET['username'])) {
    $usernameToVerify = trim($_GET['username']);
    if (file_exists('users.csv')) {
        $rows = [];
        if (($h = fopen('users.csv', 'r')) !== false) {
            $hdr = fgetcsv($h);
            while (($row = fgetcsv($h)) !== false) {
                if (count($hdr) === count($row)) {
                    $data = array_combine($hdr, $row);
                    if (isset($data['username']) && $data['username'] === $usernameToVerify) {
                        $data['verified'] = '1';
                        $row = array_map(function($col) use ($data, $hdr) {
                            $index = array_search($col, $hdr);
                            return $data[$col] ?? '';
                        }, $hdr);
                    }
                }
                $rows[] = $row;
            }
            fclose($h);
        }
        // write back with updated verification
        if (($w = fopen('users.csv', 'w')) !== false) {
            fputcsv($w, $hdr);
            foreach ($rows as $row) {
                fputcsv($w, $row);
            }
            fclose($w);
        }
    }
    header('Location: admin_dashboard.php?tab=users');
    exit;
}

// Handle delete user action for admin
if (isset($_GET['delete_user']) && !empty($_GET['username'])) {
    $usernameToDelete = trim($_GET['username']);
    if ($usernameToDelete !== 'admin' && file_exists('users.csv')) {
        // Remove user from users.csv
        $rows = [];
        if (($h = fopen('users.csv', 'r')) !== false) {
            $hdr = fgetcsv($h);
            while (($row = fgetcsv($h)) !== false) {
                if (count($hdr) === count($row)) {
                    $data = array_combine($hdr, $row);
                    if (isset($data['username']) && $data['username'] !== $usernameToDelete) {
                        $rows[] = $row;
                    }
                }
            }
            fclose($h);
        }
        if (($w = fopen('users.csv', 'w')) !== false) {
            fputcsv($w, $hdr);
            foreach ($rows as $row) {
                fputcsv($w, $row);
            }
            fclose($w);
        }

        // Remove all articles by this user
        if (file_exists('data.csv')) {
            $articleRows = [];
            if (($h = fopen('data.csv', 'r')) !== false) {
                $hdr = fgetcsv($h);
                while (($row = fgetcsv($h)) !== false) {
                    if (count($hdr) === count($row)) {
                        $data = array_combine($hdr, $row);
                        if (isset($data['Username']) && $data['Username'] !== $usernameToDelete) {
                            $articleRows[] = $row;
                        }
                    }
                }
                fclose($h);
            }
            if (($w = fopen('data.csv', 'w')) !== false) {
                fputcsv($w, $hdr);
                foreach ($articleRows as $row) {
                    fputcsv($w, $row);
                }
                fclose($w);
            }
        }
    }
    header('Location: admin_dashboard.php?tab=users');
    exit;
}

// Load existing data for editing (admin can edit any article)
$editMode = false;
$addMode = false;
$editData = ['No'=>'','Username'=>'','Name'=>'','KPH'=>'','Judul'=>'','Slug'=>'','Date'=>'','Excerpt'=>'','Gambar'=>'','Isi Berita'=>''];
if (isset($_GET['edit']) && !empty($_GET['slug'])) {
    $slugToEdit = trim($_GET['slug']);
    if (file_exists('data.csv')) {
        if (($h = fopen('data.csv','r')) !== false) {
            $hdr = fgetcsv($h);
            while (($row = fgetcsv($h)) !== false) {
                if (count($hdr) === count($row)) {
                    $data = array_combine($hdr, $row);
                    if (is_array($data) && isset($data['Slug']) && $data['Slug'] === $slugToEdit) {
                        $editMode = true;
                        $editData = [
                            'No'=>$data['No'] ?? '',
                            'Username'=>$data['Username'] ?? '',
                            'Name'=>$data['Name'] ?? '',
                            'KPH'=>$data['KPH'] ?? '',
                            'Slug'=>$data['Slug'] ?? '',
                            'Date'=>$data['Date'] ?? '',
                            'Excerpt'=>$data['Excerpt'] ?? '',
                            'Gambar'=>$data['Gambar'] ?? '',
                            'Isi Berita'=>$data['Isi Berita'] ?? ''
                        ];
                        break;
                    }
                }
            }
            fclose($h);
        }
    }
} elseif (isset($_GET['add_article'])) {
    $addMode = true;
}

// Handle article form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save_article') {
        $judul = trim($_POST['judul'] ?? '');
        $kph = trim($_POST['kph'] ?? '');
        $excerpt = trim($_POST['excerpt'] ?? '');
        $isi_berita = trim($_POST['isi_berita'] ?? '');
        $gambar = trim($_POST['gambar'] ?? '');

        // Handle file upload
        if (isset($_FILES['gambar_file']) && $_FILES['gambar_file']['error'] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['gambar_file']['tmp_name'];
            $orig = basename($_FILES['gambar_file']['name']);
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif'];
            if (in_array($ext, $allowed)) {
                $gambar = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.\-]/','_', $orig);
                move_uploaded_file($tmp, __DIR__ . '/uploads/' . $gambar);
            }
        }

        if (!empty($judul) && !empty($isi_berita)) {
            $slug = $editMode ? $editData['Slug'] : generateSlug($judul);
            $date = $editMode ? $editData['Date'] : date('Y-m-d H:i:s');
            $no = $editMode ? $editData['No'] : (getNextArticleNumber() + 1);

            $newRow = [
                $no,
                $currentUser,
                $currentUser, // Name (same as username for admin)
                $kph,
                $judul,
                $slug,
                $date,
                $excerpt,
                $gambar,
                $isi_berita
            ];

            if ($editMode) {
                // Update existing article
                updateArticleInCSV($slug, $newRow);
            } else {
                // Add new article
                addArticleToCSV($newRow);
            }

            header('Location: admin_dashboard.php?tab=articles');
            exit;
        }
    }
}

// Get articles data (admin sees all articles for management)
$articles = [];
if (function_exists('recent_articles')) {
    $all_articles = recent_articles();
    foreach ($all_articles as $article) {
        $articles[] = [
            'no' => '',
            'title' => $article['title'] ?? $article['Judul'] ?? '',
            'slug' => $article['slug'] ?? $article['Slug'] ?? '',
            'author' => $article['author_name'] ?? $article['author'] ?? $article['Username'] ?? '',
            'category' => $article['category'] ?? $article['KPH'] ?? '',
            'date' => $article['date'] ?? $article['Date'] ?? '',
            'views' => get_article_views($article['slug'] ?? $article['Slug'] ?? ''),
            'excerpt' => $article['excerpt'] ?? $article['Excerpt'] ?? '',
            'content' => $article['content'] ?? $article['Isi Berita'] ?? '',
            'image' => $article['image'] ?? $article['Gambar'] ?? ''
        ];
    }
} else {
    // Fallback to CSV reading
    if (file_exists('data.csv')) {
        $file = fopen('data.csv', 'r');
        $headers = fgetcsv($file);
        while ($row = fgetcsv($file)) {
            if (count($headers) === count($row)) {
                $assoc = array_combine($headers, $row);
                $articles[] = [
                    'no' => $assoc['No'] ?? '',
                    'title' => $assoc['Judul'] ?? '',
                    'slug' => $assoc['Slug'] ?? '',
                    'author' => $assoc['Username'] ?? '',
                    'category' => $assoc['KPH'] ?? '',
                    'date' => $assoc['Date'] ?? '',
                    'views' => get_article_views($assoc['Slug'] ?? ''),
                    'excerpt' => $assoc['Excerpt'] ?? '',
                    'content' => $assoc['Isi Berita'] ?? '',
                    'image' => $assoc['Gambar'] ?? ''
                ];
            }
        }
        fclose($file);
    }
}

// Get users data
$users = [];
if (file_exists('users.csv')) {
    $file = fopen('users.csv', 'r');
    $headers = fgetcsv($file);
    while ($row = fgetcsv($file)) {
        if (isset($row[0]) && count($headers) === count($row)) {
            $assoc = array_combine($headers, $row);
            $users[] = [
                'username' => $assoc['username'] ?? '',
                'name' => $assoc['name'] ?? '',
                'email' => $assoc['email'] ?? '',
                'verified' => $assoc['verified'] ?? '0'
            ];
        }
    }
    fclose($file);
}

// Get comments data
$comments = [];
if (file_exists('comments.csv')) {
    $file = fopen('comments.csv', 'r');
    while ($row = fgetcsv($file)) {
        if (isset($row[0]) && $row[0] !== '') {
            $comments[] = [
                'slug' => $row[0],
                'name' => $row[1] ?? '',
                'comment' => $row[2] ?? '',
                'date' => $row[3] ?? ''
            ];
        }
    }
    fclose($file);
}

// Reverse articles to show newest first
$articles = array_reverse($articles);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Sora Janten</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="lib/owlcarousel/assets/owl.carousel.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

</head>
<body>
    <?php include 'partials/header.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 admin-sidebar">
                <h5 class="p-3 font-weight-bold">Admin Panel</h5>
                <ul class="admin-nav">
                    <li><a href="admin_dashboard.php?tab=overview" class="<?php echo $tab === 'overview' ? 'active' : ''; ?>"><i class="fas fa-chart-line"></i> Overview</a></li>
                    <li><a href="admin_dashboard.php?tab=articles" class="<?php echo $tab === 'articles' ? 'active' : ''; ?>"><i class="fas fa-newspaper"></i> Artikel</a></li>
                    <li><a href="admin_dashboard.php?tab=users" class="<?php echo $tab === 'users' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Pengguna</a></li>
                    <li><a href="admin_dashboard.php?tab=comments" class="<?php echo $tab === 'comments' ? 'active' : ''; ?>"><i class="fas fa-comments"></i> Komentar</a></li>
                    <li><a href="admin_categories.php" class=""><i class="fas fa-folder"></i> Kategori</a></li>
                    <li><a href="index.php" class=""><i class="fas fa-home"></i> Kembali ke Home</a></li>
                </ul>
            </div>

            <!-- Main Content -->
            <div class="col-md-10">
                <div class="admin-main p-4">
                <div class="d-flex align-items-center mb-4">
                    <h2 class="m-0">Admin Dashboard</h2>
                    <i class="fas fa-cogs ml-3 text-secondary" style="font-size:1.4rem;"></i>
                </div>

                <!-- Overview Tab -->
                <div class="tab-content <?php echo $tab === 'overview' ? 'active' : ''; ?>" id="overview">
                    <h4 class="mb-4">Statistik</h4>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="admin-stat primary">
                                <div class="number"><?php echo $total_articles; ?></div>
                                <div class="label">Total Artikel</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="admin-stat success">
                                <div class="number"><?php echo $total_users; ?></div>
                                <div class="label">Total Pengguna</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="admin-stat warning">
                                <div class="number"><?php echo $total_comments; ?></div>
                                <div class="label">Total Komentar</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="admin-stat info">
                                <div class="number"><?php echo number_format($total_views); ?></div>
                                <div class="label">Total Views</div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5">
                        <h4>Artikel Teratas (Top 5)</h4>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Judul</th>
                                        <th>Penulis</th>
                                        <th>Views</th>
                                        <th>Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Sort articles by views for top articles
                                    $sortedArticles = $articles;
                                    usort($sortedArticles, function($a, $b) {
                                        return intval($b['views']) <=> intval($a['views']);
                                    });
                                    $top_articles = array_slice($sortedArticles, 0, 5);
                                    foreach ($top_articles as $article):
                                    ?>
                                    <tr>
                                        <td><?php echo substr(htmlspecialchars($article['title']), 0, 50); ?>...</td>
                                        <td><?php echo htmlspecialchars($article['author']); ?></td>
                                        <td><i class="fas fa-eye"></i> <?php echo $article['views']; ?></td>
                                        <td><?php echo $article['date']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Articles Tab -->
                <div class="tab-content <?php echo $tab === 'articles' ? 'active' : ''; ?>" id="articles">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="m-0">Daftar Artikel</h4>
                        <a href="admin_dashboard.php?tab=articles&add_article" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Artikel</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Judul</th>
                                    <th>Penulis</th>
                                    <th>Kategori</th>
                                    <th>Views</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($articles as $article): ?>
                                <tr>
                                    <td><?php echo substr(htmlspecialchars($article['title']), 0, 50); ?>...</td>
                                    <td><?php echo htmlspecialchars($article['author']); ?></td>
                                    <td><?php echo htmlspecialchars($article['category']); ?></td>
                                    <td><i class="fas fa-eye"></i> <?php echo $article['views']; ?></td>
                                    <td><?php echo $article['date']; ?></td>
                                    <td>
                                        <a href="post.php?slug=<?php echo htmlspecialchars($article['slug']); ?>" class="btn btn-sm btn-info" target="_blank"><i class="fas fa-eye"></i> Lihat</a>
                                        <a href="admin_dashboard.php?tab=articles&edit&slug=<?php echo htmlspecialchars($article['slug']); ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i> Sunting</a>
                                        <a href="admin_dashboard.php?tab=articles&delete&slug=<?php echo htmlspecialchars($article['slug']); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus artikel ini?')"><i class="fas fa-trash"></i> Hapus</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Article Edit/Add Form -->
                    <?php if ($editMode || $addMode): ?>
                    <div class="mt-4">
                        <h5><?php echo $editMode ? 'Edit Artikel' : 'Tambah Artikel Baru'; ?></h5>
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="save_article">
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="judul">Judul Artikel</label>
                                    <input type="text" class="form-control" id="judul" name="judul" value="<?php echo htmlspecialchars($editData['Judul']); ?>" required>
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="kph">Kategori</label>
                                    <select class="form-control" id="kph" name="kph" required>
                                        <option value="">Pilih Kategori</option>
                                        <?php
                                        $categories = json_decode(file_get_contents('categories.json'), true) ?? [];
                                        foreach ($categories as $cat) {
                                            $selected = ($editData['KPH'] === $cat) ? 'selected' : '';
                                            echo "<option value=\"$cat\" $selected>$cat</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="excerpt">Ringkasan</label>
                                <textarea class="form-control" id="excerpt" name="excerpt" rows="3"><?php echo htmlspecialchars($editData['Excerpt']); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="isi_berita">Isi Berita</label>
                                <textarea class="form-control" id="isi_berita" name="isi_berita" rows="10" required><?php echo htmlspecialchars($editData['Isi Berita']); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="gambar">Gambar (URL)</label>
                                <input type="text" class="form-control" id="gambar" name="gambar" value="<?php echo htmlspecialchars($editData['Gambar']); ?>" placeholder="Masukkan URL gambar">
                                <small class="form-text text-muted">Atau upload file gambar baru di bawah ini</small>
                                <input type="file" class="form-control-file mt-2" id="gambar_file" name="gambar_file" accept="image/*">
                            </div>
                            <button type="submit" class="btn btn-primary">Simpan Artikel</button>
                            <a href="admin_dashboard.php?tab=articles" class="btn btn-secondary ml-2">Batal</a>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Users Tab -->
                <div class="tab-content <?php echo $tab === 'users' ? 'active' : ''; ?>" id="users">
                    <h4 class="mb-4">Daftar Pengguna</h4>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <?php if ($user['verified'] === '1'): ?>
                                            <span class="badge badge-success"><i class="fas fa-check"></i> Terverifikasi</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning"><i class="fas fa-clock"></i> Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($user['verified'] !== '1'): ?>
                                            <a href="admin_dashboard.php?tab=users&verify_user&username=<?php echo urlencode($user['username']); ?>" class="btn btn-sm btn-success" onclick="return confirm('Verifikasi user ini?')"><i class="fas fa-check"></i> Verifikasi</a>
                                        <?php endif; ?>
                                        <?php if ($user['username'] !== 'admin'): ?>
                                            <a href="admin_dashboard.php?tab=users&delete_user&username=<?php echo urlencode($user['username']); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus user ini? Semua artikelnya akan ikut terhapus!')"><i class="fas fa-trash"></i> Hapus</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Comments Tab -->
                <div class="tab-content <?php echo $tab === 'comments' ? 'active' : ''; ?>" id="comments">
                    <h4 class="mb-4">Daftar Komentar</h4>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Pada Artikel</th>
                                    <th>Komentar dari</th>
                                    <th>Komentar</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $commentIndex = 0; ?>
                                <?php foreach (array_slice(array_reverse($comments), 0, 50) as $comment): ?>
                                <tr>
                                    <td><a href="post.php?slug=<?php echo htmlspecialchars($comment['slug']); ?>" target="_blank"><?php echo htmlspecialchars(substr($comment['slug'], 0, 40)); ?>...</a></td>
                                    <td><?php echo htmlspecialchars($comment['name']); ?></td>
                                    <td><?php echo substr(htmlspecialchars($comment['comment']), 0, 100); ?>...</td>
                                    <td><?php echo $comment['date']; ?></td>
                                    <td>
                                        <a href="admin_dashboard.php?tab=comments&delete_comment&comment_index=<?php echo $commentIndex; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus komentar ini?')"><i class="fas fa-trash"></i> Hapus</a>
                                    </td>
                                </tr>
                                <?php $commentIndex++; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

            </div>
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

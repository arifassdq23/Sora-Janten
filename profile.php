<?php
session_start();
require 'koneksi.php';
require 'fetch_data.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: login.php');
    exit;
}

$current_user = $_SESSION['username'];
$current_name = $_SESSION['name'] ?? $current_user;

// Get user info
$user = get_user($current_user);
$user_email = $user['email'] ?? '';
$user_name = $user['name'] ?? $current_name;
$user_bio = $user['bio'] ?? '';
$user_job = $user['pekerjaan'] ?? '';
$user_photo = $user['foto'] ?? '';

// Fetch all articles by this user from CSV
$articles = [];
if (file_exists('data.csv')) {
    $file = fopen('data.csv', 'r');
    $headers = fgetcsv($file);
    while ($row = fgetcsv($file)) {
        $assoc = array_combine($headers, $row);
        if (isset($assoc['Username']) && $assoc['Username'] === $current_user) {
            $articles[] = [
                'title' => $assoc['Judul'] ?? '',
                'slug' => $assoc['Slug'] ?? '',
                'date' => $assoc['Date'] ?? '',
                'category' => $assoc['KPH'] ?? '',
                'image' => $assoc['Gambar'] ?? '',
                'excerpt' => $assoc['Excerpt'] ?? ''
            ];
        }
    }
    fclose($file);
}

// Get comments count by this user
$comments_count = 0;
if (file_exists('comments.csv')) {
    $file = fopen('comments.csv', 'r');
    while ($row = fgetcsv($file)) {
        if (isset($row[1]) && $row[1] === $user_name) {
            $comments_count++;
        }
    }
    fclose($file);
}

// Handle profile update
$update_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_name = $_POST['name'] ?? $user_name;
    $new_email = $_POST['email'] ?? $user_email;
    $new_bio = $_POST['bio'] ?? $user_bio;
    $new_job = $_POST['pekerjaan'] ?? $user_job;
    $new_photo = $user_photo;
    
    // Handle photo upload
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/uploads/avatar/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
        
        $file_ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array(strtolower($file_ext), $allowed)) {
            $new_filename = 'avatar_' . $current_user . '_' . time() . '.' . $file_ext;
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_dir . $new_filename)) {
                $new_photo = $new_filename;
            }
        }
    }
    
    // Update users.csv
    if (file_exists('users.csv')) {
        $lines = [];
        $file = fopen('users.csv', 'r');
        $headers = fgetcsv($file);
        $lines[] = $headers;
        
        while ($row = fgetcsv($file)) {
            $assoc = array_combine($headers, $row);
            if ($assoc['username'] === $current_user) {
                $assoc['name'] = $new_name;
                $assoc['email'] = $new_email;
                $assoc['bio'] = $new_bio;
                $assoc['pekerjaan'] = $new_job;
                $assoc['foto'] = $new_photo;
                $lines[] = array_values($assoc);
            } else {
                $lines[] = $row;
            }
        }
        fclose($file);
        
        // Write back
        $file = fopen('users.csv', 'w');
        foreach ($lines as $line) {
            fputcsv($file, $line);
        }
        fclose($file);
        
        $_SESSION['name'] = $new_name;
        $user_name = $new_name;
        $user_email = $new_email;
        $user_bio = $new_bio;
        $user_job = $new_job;
        $user_photo = $new_photo;
        $update_msg = '<div class="alert alert-success alert-dismissible fade show">Profil berhasil diperbarui!</div>';
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Pengguna - Sora Janten</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="lib/owlcarousel/assets/owl.carousel.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
            border-radius: 8px;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            background: rgba(255,255,255,0.3);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 50px;
            margin-bottom: 15px;
        }
        .stats-card {
            text-align: center;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .stats-number {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
        }
        .stats-label {
            color: #666;
            font-size: 14px;
        }
        .article-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }
        .article-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .article-card img {
            max-width: 100px;
            height: 80px;
            object-fit: cover;
            border-radius: 4px;
            margin-right: 15px;
            float: left;
        }
        .article-title {
            color: #333;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .article-meta {
            font-size: 12px;
            color: #999;
        }
        .edit-form {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <?php include 'partials/header.php'; ?>

    <main class="container mt-5">
        <?php if ($update_msg) echo $update_msg; ?>

        <!-- Profile Header -->
        <div class="profile-header">
            <div class="container">
                <div class="profile-avatar">
                    <?php if ($user_photo): ?>
                        <img src="uploads/avatar/<?php echo htmlspecialchars($user_photo); ?>" alt="<?php echo htmlspecialchars($user_name); ?>" style="width:100%; height:100%; object-fit:cover; border-radius:50%;">
                    <?php else: ?>
                        <i class="fas fa-user"></i>
                    <?php endif; ?>
                </div>
                <h1><?php echo htmlspecialchars($user_name); ?></h1>
                <p class="mb-2">@<?php echo htmlspecialchars($current_user); ?></p>
                <?php if ($user_job): ?>
                    <p class="mb-1"><i class="fas fa-briefcase"></i> <?php echo htmlspecialchars($user_job); ?></p>
                <?php endif; ?>
                <?php if ($user_bio): ?>
                    <p class="mb-0" style="font-size: 14px; opacity: 0.9;"><?php echo htmlspecialchars($user_bio); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="row">
            <!-- Stats Column -->
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number"><?php echo count($articles); ?></div>
                    <div class="stats-label">Artikel Ditulis</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?php echo $comments_count; ?></div>
                    <div class="stats-label">Komentar</div>
                </div>
                <div class="stats-card">
                    <div class="stats-label text-left"><strong>Email:</strong><br><?php echo htmlspecialchars($user_email) ?: 'Tidak diset'; ?></div>
                </div>
                <div class="stats-card">
                    <?php
                    $whatsapp_number = defined('WHATSAPP_NUMBER') ? WHATSAPP_NUMBER : '6281234567890';
                    $whatsapp_message = defined('WHATSAPP_MESSAGE') ? WHATSAPP_MESSAGE : 'Halo, saya butuh bantuan konfirmasi langganan Sora Janten';
                    $whatsapp_link = 'https://wa.me/' . rawurlencode($whatsapp_number) . '?text=' . rawurlencode($whatsapp_message);
                    ?>
                    <div class="stats-label text-left"><strong>Bantuan Konfirmasi</strong><br>
                        Hubungi kami via WhatsApp untuk validasi nomor dan konfirmasi langsung:<br>
                        <a class="btn btn-success btn-sm mt-2" href="<?php echo htmlspecialchars($whatsapp_link); ?>" target="_blank">
                            <i class="fab fa-whatsapp"></i> Chat WA
                        </a>
                        <div class="mt-2"><small>Nomor: +<?php echo htmlspecialchars($whatsapp_number); ?></small></div>
                    </div>
                </div>
            </div>

            <!-- Main Column -->
            <div class="col-md-9">
                <!-- Edit Profile Section -->
                <div class="edit-form">
                    <h4 class="mb-4"><i class="fas fa-edit"></i> Edit Profil</h4>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="username">Username (Tidak bisa diubah)</label>
                                <input type="text" class="form-control" id="username" value="<?php echo htmlspecialchars($current_user); ?>" disabled>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="foto">Foto Profil</label>
                                <input type="file" class="form-control-file" id="foto" name="foto" accept="image/*">
                                <small class="form-text text-muted">Max 5MB, format: JPG, PNG, GIF</small>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="name">Nama Lengkap</label>
                                <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($user_name); ?>" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="email">Email</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user_email); ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="pekerjaan">Pekerjaan / Profesi</label>
                            <input type="text" class="form-control" id="pekerjaan" name="pekerjaan" value="<?php echo htmlspecialchars($user_job); ?>" placeholder="Contoh: Jurnalis, Editor, Penulis Lepas">
                        </div>
                        <div class="form-group">
                            <label for="bio">Biografi / Tentang Saya</label>
                            <textarea class="form-control" id="bio" name="bio" rows="4" placeholder="Tulis sedikit tentang Anda..."><?php echo htmlspecialchars($user_bio); ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                    </form>
                </div>

                <!-- Articles Section -->
                <h4 class="mt-5 mb-4"><i class="fas fa-newspaper"></i> Artikel Anda</h4>
                <?php if (empty($articles)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Anda belum menulis artikel. <a href="dashboard.php">Mulai menulis sekarang</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($articles as $article): ?>
                        <div class="article-card">
                            <?php if ($article['image']): ?>
                                <img src="img/<?php echo htmlspecialchars($article['image']); ?>" alt="<?php echo htmlspecialchars($article['title']); ?>">
                            <?php endif; ?>
                            <div class="article-title"><?php echo htmlspecialchars($article['title']); ?></div>
                            <div class="article-meta">
                                <span class="badge badge-secondary"><?php echo htmlspecialchars($article['category']); ?></span>
                                <span class="ml-2"><i class="far fa-calendar"></i> <?php echo $article['date']; ?></span>
                            </div>
                            <div class="mt-2">
                                <a href="post.php?slug=<?php echo htmlspecialchars($article['slug']); ?>" class="btn btn-sm btn-info">
                                    <i class="fas fa-eye"></i> Lihat
                                </a>
                                <a href="dashboard.php?edit=<?php echo htmlspecialchars($article['slug']); ?>" class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                            </div>
                            <div style="clear: both;"></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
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

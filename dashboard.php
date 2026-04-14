<?php
// Start output buffering to prevent header errors
ob_start();

include 'koneksi.php';
include 'fetch_data.php';
include 'categories.php';
// require login
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: login.php');
    exit;
}

$section = $_GET['section'] ?? 'home';

$csvFile = __DIR__ . '/data.csv';
$errors = [];
$editMode = false;
$editData = ['No'=>'','Username'=>'','Name'=>'','KPH'=>'','Judul'=>'','Slug'=>'','Date'=>'','Excerpt'=>'','Gambar'=>'','Isi Berita'=>''];
$currentUser = $_SESSION['username'] ?? ''; // to know author
// we'll allow dashboard to supply author name separately

// Include header early to set headers before any output
include 'partials/header.php';



// Handle delete action
if (isset($_GET['delete']) && !empty($_GET['slug'])) {
    $slugToDelete = trim($_GET['slug']);
    if (file_exists($csvFile)) {
        $rows = [];
        if (($h = fopen($csvFile, 'r')) !== false) {
            $hdr = fgetcsv($h);
            while (($row = fgetcsv($h)) !== false) {
                if (count($hdr) !== count($row)) {
                    // skip malformed line
                    continue;
                }
                $data = array_combine($hdr, $row);
                if (isset($data['Slug']) && $data['Slug'] === $slugToDelete && isset($data['Username']) && $data['Username'] === $currentUser) {
                    // skip this row
                    continue;
                }
                $rows[] = $row;
            }
            fclose($h);
        }
        // write back without the deleted row
        if (($w = fopen($csvFile, 'w')) !== false) {
            fputcsv($w, $hdr);
            foreach ($rows as $row) {
                fputcsv($w, $row);
            }
            fclose($w);
        }
    }
    header('Location: dashboard.php?section=home');
    exit;
}

// Load existing data for editing
if (isset($_GET['edit']) && !empty($_GET['slug']) && file_exists($csvFile)) {
    $slugToEdit = trim($_GET['slug']);
    if (($h = fopen($csvFile,'r')) !== false) {
        $hdr = fgetcsv($h); // read header
        while (($row = fgetcsv($h)) !== false) {
            if (count($hdr) !== count($row)) {
                continue;
            }
            $data = array_combine($hdr, $row);
            if (is_array($data) && isset($data['Slug']) && $data['Slug'] === $slugToEdit && isset($data['Username']) && $data['Username'] === $currentUser) {
                $editMode = true;
                $editData = [
                    'No'=>$data['No'] ?? '',
                    'Username'=>$data['Username'] ?? '',
                    'Name'=>$data['Name'] ?? '',
                    'KPH'=>$data['KPH'] ?? '',
                    'Judul'=>$data['Judul'] ?? '',
                    'Slug'=>$data['Slug'] ?? '',
                    'Date'=>$data['Date'] ?? '',
                    'Excerpt'=>$data['Excerpt'] ?? '',
                    'Gambar'=>$data['Gambar'] ?? '',
                    'Isi Berita'=>$data['Isi Berita'] ?? ''
                ];
                break;
            }
        }
        fclose($h);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // handle account management forms
    if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
        $new_name = trim($_POST['name'] ?? '');
        $new_email = trim($_POST['email'] ?? '');
        $new_phone = trim($_POST['phone'] ?? '');
        $new_bio = trim($_POST['bio'] ?? '');
        $new_job = trim($_POST['pekerjaan'] ?? '');
        $new_photo = $_POST['existing_foto'] ?? '';
        
        // Handle photo upload
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/uploads/avatar/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            
            $file_ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array(strtolower($file_ext), $allowed)) {
                $new_filename = 'avatar_' . $currentUser . '_' . time() . '.' . $file_ext;
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_dir . $new_filename)) {
                    $new_photo = $new_filename;
                }
            }
        }
        
        // update users.csv
        $usersFile = __DIR__ . '/users.csv';
        if (file_exists($usersFile)) {
            $rows = [];
            $hdr = null;
            if (($h = fopen($usersFile,'r')) !== false) {
                $hdr = fgetcsv($h);
                while (($r = fgetcsv($h)) !== false) $rows[] = $r;
                fclose($h);
            }
            // ensure header includes all fields
            $header = $hdr ?? ['username','password','name','email','verified'];
            if (!in_array('phone', $header)) $header[] = 'phone';
            if (!in_array('bio', $header)) $header[] = 'bio';
            if (!in_array('pekerjaan', $header)) $header[] = 'pekerjaan';
            if (!in_array('foto', $header)) $header[] = 'foto';
            // update rows
            foreach ($rows as &$r) {
                $assoc = array_combine($header, array_merge($r, array_fill(0, max(0, count($header)-count($r)), '')));
                if (($assoc['username'] ?? '') === $currentUser) {
                    $assoc['name'] = $new_name;
                    $assoc['email'] = $new_email;
                    $assoc['phone'] = $new_phone;
                    $assoc['bio'] = $new_bio;
                    $assoc['pekerjaan'] = $new_job;
                    $assoc['foto'] = $new_photo;
                    // rebuild row according to header
                    $newRow = [];
                    foreach ($header as $col) $newRow[] = $assoc[$col] ?? '';
                    $r = $newRow;
                    break;
                }
            }
            // write back
            if (($w = fopen($usersFile,'w')) !== false) {
                fputcsv($w, $header);
                foreach ($rows as $r) fputcsv($w, $r);
                fclose($w);
            }
        }
        header('Location: dashboard.php?section=account&updated=1'); exit;
    }

    if (isset($_POST['action']) && $_POST['action'] === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if ($new === '' || $new !== $confirm) {
            $errors[] = 'Password baru tidak cocok atau kosong.';
        } else {
            // load users and verify
            $usersFile = __DIR__ . '/users.csv';
            if (file_exists($usersFile)) {
                $rows = [];
                $hdr = null;
                if (($h = fopen($usersFile,'r')) !== false) {
                    $hdr = fgetcsv($h);
                    while (($r = fgetcsv($h)) !== false) $rows[] = $r;
                    fclose($h);
                }
                foreach ($rows as &$r) {
                    $assoc = array_combine($hdr, array_merge($r, array_fill(0, max(0, count($hdr)-count($r)), '')));
                    if (($assoc['username'] ?? '') === $currentUser) {
                        $stored = $assoc['password'] ?? '';
                        if ($stored === '' || password_verify($current, $stored)) {
                            $assoc['password'] = password_hash($new, PASSWORD_BCRYPT);
                            foreach ($hdr as $i=>$col) $r[$i] = $assoc[$col] ?? '';
                            break;
                        } else {
                            $errors[] = 'Password saat ini salah.';
                        }
                    }
                }
                if (empty($errors)) {
                    if (($w = fopen($usersFile,'w')) !== false) {
                        fputcsv($w, $hdr);
                        foreach ($rows as $r) fputcsv($w, $r);
                        fclose($w);
                    }
                    header('Location: dashboard.php?section=settings&pw=1'); exit;
                }
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'delete_account') {
        $confirm_user = $_POST['confirm_username'] ?? '';
        $reason = trim($_POST['reason'] ?? '');
        if ($confirm_user !== $currentUser) {
            $errors[] = 'Konfirmasi username tidak sesuai.';
        } elseif ($currentUser === 'admin') {
            $errors[] = 'Akun admin tidak dapat dihapus.';
        } else {
            // log deletion
            $logFile = __DIR__ . '/deletions.csv';
            $fp = fopen($logFile, 'a');
            if (filesize($logFile) === 0) fputcsv($fp, ['username','date','reason']);
            fputcsv($fp, [$currentUser, date('c'), $reason]);
            fclose($fp);
            // remove from users.csv
            $usersFile = __DIR__ . '/users.csv';
            if (file_exists($usersFile)) {
                $rows = [];
                $hdr = null;
                if (($h = fopen($usersFile,'r')) !== false) {
                    $hdr = fgetcsv($h);
                    while (($r = fgetcsv($h)) !== false) $rows[] = $r;
                    fclose($h);
                }
                $newRows = [];
                foreach ($rows as $r) {
                    $assoc = array_combine($hdr, array_merge($r, array_fill(0, max(0, count($hdr)-count($r)), '')));
                    if (($assoc['username'] ?? '') === $currentUser) continue;
                    $newRows[] = $r;
                }
                if (($w = fopen($usersFile,'w')) !== false) {
                    fputcsv($w, $hdr);
                    foreach ($newRows as $r) fputcsv($w, $r);
                    fclose($w);
                }
            }
            // logout and redirect
            session_destroy();
            header('Location: index.php?deleted=1'); exit;
        }
    }

    // ensure profile is complete before allowing publish
    $usersFile = __DIR__ . '/users.csv';
    $user_ok = true;
    if (file_exists($usersFile)) {
        if (($h = fopen($usersFile,'r')) !== false) {
            $hdr = fgetcsv($h);
            while (($r = fgetcsv($h)) !== false) {
                $assoc = array_combine($hdr, array_merge($r, array_fill(0, max(0, count($hdr)-count($r)), '')));
                if (($assoc['username'] ?? '') === $currentUser) {
                    $pname = trim($assoc['name'] ?? '');
                    $pemail = trim($assoc['email'] ?? '');
                    $pphone = trim($assoc['phone'] ?? '');
                    if ($pname === '' || $pemail === '' || $pphone === '') $user_ok = false;
                    break;
                }
            }
            fclose($h);
        }
    } else {
        $user_ok = false;
    }
    if (!$user_ok) {
        $errors[] = 'Lengkapi data diri (nama, email, dan No. Handphone) di Manajemen Akun sebelum menulis.';
    }

    $kph = trim($_POST['kph'] ?? '');
    $judul = trim($_POST['judul'] ?? '');
    $isi = trim($_POST['isi'] ?? '');
    $slugInput = trim($_POST['slug'] ?? '');
    $dateInput = trim($_POST['date'] ?? '');
    $authorName = trim($_POST['author'] ?? '');
    $gambarName = '';
    $username = $currentUser;

    if (empty($kph) || empty($judul) || empty($isi) || empty($authorName)) {
        $errors[] = 'Kategori, judul, isi, dan nama penulis harus diisi.';
    }

    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['gambar']['tmp_name'];
        $orig = basename($_FILES['gambar']['name']);
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        if (in_array($ext, $allowed)) {
            $gambarName = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.\-]/','_', $orig);
            move_uploaded_file($tmp, __DIR__ . '/uploads/' . $gambarName);
        } else {
            $errors[] = 'Format gambar tidak diperbolehkan.';
        }
    }

    if (empty($errors)) {
        // compute slug / date / excerpt
        $slug = $slugInput !== '' ? preg_replace('/[^a-z0-9]+/','-',strtolower($slugInput)) : preg_replace('/[^a-z0-9]+/','-',strtolower($judul));
        $date = $dateInput !== '' ? $dateInput : date('Y-m-d');
        $excerpt = substr(strip_tags($isi), 0, 100);
        
        if ($editMode && !empty($editData['Slug'])) {
            // Update existing article
            $oldSlug = $editData['Slug'];
            $rows = [];
            if (($h = fopen($csvFile, 'r')) !== false) {
                $hdr = fgetcsv($h);
                while (($row = fgetcsv($h)) !== false) {
                    if (count($hdr) !== count($row)) {
                        $rows[] = $row;
                        continue;
                    }
                    $data = array_combine($hdr, $row);
                    if (isset($data['Slug']) && $data['Slug'] === $oldSlug && isset($data['Username']) && $data['Username'] === $currentUser) {
                        // Update this row
                        $row = [$data['No'], $username, $authorName, $kph, $judul, $slug, $date, $excerpt, $gambarName ?: $data['Gambar'], $isi];
                    }
                    $rows[] = $row;
                }
                fclose($h);
            }
            // Write back
            if (($w = fopen($csvFile, 'w')) !== false) {
                fputcsv($w, ['No','Username','Name','KPH','Judul','Slug','Date','Excerpt','Gambar','Isi Berita']);
                foreach ($rows as $row) {
                    fputcsv($w, $row);
                }
                fclose($w);
            }
        } else {
            // Append new article
            $writeHeader = !file_exists($csvFile) || filesize($csvFile) === 0;
            $nextNo = 1;
            if (file_exists($csvFile) && filesize($csvFile) > 0) {
                if (($h = fopen($csvFile,'r')) !== false) {
                    $hdr = fgetcsv($h);
                    $last = null;
                    while (($row = fgetcsv($h)) !== false) {
                        $last = $row;
                    }
                    fclose($h);
                    if ($last && isset($last[0])) {
                        $nextNo = intval($last[0]) + 1;
                    }
                }
            }
            $fp = fopen($csvFile, 'a');
            if ($writeHeader) {
                fputcsv($fp, ['No','Username','Name','KPH','Judul','Slug','Date','Excerpt','Gambar','Isi Berita']);
            }
            fputcsv($fp, [$nextNo, $username, $authorName, $kph, $judul, $slug, $date, $excerpt, $gambarName, $isi]);
            fclose($fp);
        }
        header('Location: dashboard.php');
        exit;
    }
}
?>
<?php
// load current user profile for forms
$profile = ['username'=>'','name'=>'','email'=>'','phone'=>'','bio'=>'','pekerjaan'=>'','foto'=>''];
$usersFile = __DIR__ . '/users.csv';
if (file_exists($usersFile)) {
    if (($h = fopen($usersFile,'r')) !== false) {
        $hdr = fgetcsv($h);
        while (($r = fgetcsv($h)) !== false) {
            $assoc = array_combine($hdr, array_merge($r, array_fill(0, max(0, count($hdr)-count($r)), '')));
            if (($assoc['username'] ?? '') === $currentUser) {
                $profile['username'] = $assoc['username'] ?? '';
                $profile['name'] = $assoc['name'] ?? '';
                $profile['email'] = $assoc['email'] ?? '';
                $profile['phone'] = $assoc['phone'] ?? '';
                $profile['bio'] = $assoc['bio'] ?? '';
                $profile['pekerjaan'] = $assoc['pekerjaan'] ?? '';
                $profile['foto'] = $assoc['foto'] ?? '';
                break;
            }
        }
        fclose($h);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Dashboard - Sora Janten</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.0/css/all.min.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <style>
        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 0;
            margin-bottom: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .dashboard-welcome {
            text-align: center;
        }
        .dashboard-welcome h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .dashboard-welcome p {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-bottom: 0;
        }
        .dashboard-stats {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 20px;
        }
        .stat-card {
            background: rgba(255,255,255,0.1);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            display: block;
        }
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.8;
        }
        .dashboard-nav {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .nav-tabs {
            border: none;
            background: #f8f9fa;
            border-radius: 8px;
            padding: 5px;
        }
        .nav-tabs .nav-link {
            border: none;
            color: #6c757d;
            font-weight: 500;
            padding: 12px 24px;
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        .nav-tabs .nav-link:hover {
            background: #e9ecef;
            color: #495057;
        }
        .nav-tabs .nav-link.active {
            background: #667eea;
            color: white;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
        }
        .dashboard-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: none;
            margin-bottom: 30px;
            overflow: hidden;
        }
        .card-header-custom {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 20px;
            border: none;
        }
        .card-header-custom h4 {
            margin: 0;
            font-weight: 600;
        }
        .card-body-custom {
            padding: 25px;
        }
        .btn-custom-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-custom-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        .form-control-custom {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        .form-control-custom:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .article-card {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }
        .article-card:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-color: #667eea;
        }
        .article-title {
            color: #333;
            text-decoration: none;
            font-weight: 600;
            display: block;
            margin-bottom: 8px;
        }
        .article-title:hover {
            color: #667eea;
        }
        .article-meta {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .article-actions {
            margin-top: 10px;
        }
        .btn-sm-custom {
            padding: 5px 10px;
            font-size: 0.8rem;
            border-radius: 5px;
            margin-right: 5px;
        }
        .custom-file {
            position: relative;
            display: inline-block;
            width: 100%;
            height: calc(1.5em + 0.75rem + 2px);
            margin-bottom: 0;
        }
        .custom-file-input {
            position: relative;
            z-index: 2;
            width: 100%;
            height: calc(1.5em + 0.75rem + 2px);
            margin: 0;
            opacity: 0;
        }
        .custom-file-label {
            position: absolute;
            top: 0;
            right: 0;
            left: 0;
            z-index: 1;
            height: calc(1.5em + 0.75rem + 2px);
            padding: 0.375rem 0.75rem;
            font-weight: 400;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .custom-file-label::after {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            z-index: 3;
            display: block;
            height: calc(1.5em + 0.75rem);
            padding: 0.375rem 0.75rem;
            line-height: 1.5;
            color: #495057;
            content: "Browse";
            background-color: #e9ecef;
            border-left: inherit;
            border-radius: 0 6px 6px 0;
        }
        .custom-file-input:focus ~ .custom-file-label {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .custom-file-input:focus ~ .custom-file-label::after {
            background-color: #667eea;
            color: white;
        }
    </style>
</head>
<body>

<?php
// Get user stats
$userArticles = [];
if (file_exists($csvFile)) {
    if (($h = fopen($csvFile, 'r')) !== false) {
        $hdr = fgetcsv($h);
        while (($row = fgetcsv($h)) !== false) {
            if (count($hdr) !== count($row)) continue;
            $data = array_combine($hdr, $row);
            if (isset($data['Username']) && $data['Username'] === $currentUser) {
                $userArticles[] = $data;
            }
        }
        fclose($h);
    }
}
$totalArticles = count($userArticles);
?>

<!-- Dashboard Header -->
<div class="dashboard-header">
    <div class="container">
        <div class="dashboard-welcome">
            <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
            <p>Selamat datang kembali, <?php echo htmlspecialchars($profile['name'] ?: $currentUser); ?>!</p>
            <div class="dashboard-stats">
                <div class="stat-card">
                    <span class="stat-number"><?php echo $totalArticles; ?></span>
                    <span class="stat-label">Artikel Anda</span>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><i class="fas fa-user"></i></span>
                    <span class="stat-label">Penulis Aktif</span>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><i class="fas fa-chart-line"></i></span>
                    <span class="stat-label">Analytics</span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <!-- Navigation -->
    <div class="dashboard-nav">
        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link <?php echo $section==='home' ? 'active' : ''; ?>" href="dashboard.php?section=home">
                    <i class="fas fa-home"></i> Beranda
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $section==='account' ? 'active' : ''; ?>" href="dashboard.php?section=account">
                    <i class="fas fa-user-cog"></i> Manajemen Akun
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $section==='settings' ? 'active' : ''; ?>" href="dashboard.php?section=settings">
                    <i class="fas fa-cog"></i> Pengaturan
                </a>
            </li>
            <?php if ($currentUser === 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link" href="admin_dashboard.php">
                    <i class="fas fa-shield-alt"></i> Admin Panel
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle"></i>
            <?php foreach ($errors as $e): ?>
                <div><?php echo htmlspecialchars($e); ?></div>
            <?php endforeach; ?>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if ($section === 'home'): ?>
    <div class="dashboard-card">
        <div class="card-header-custom">
            <h4><i class="fas fa-plus-circle"></i> <?php echo $editMode ? 'Edit Artikel' : 'Buat Artikel Baru'; ?></h4>
        </div>
        <div class="card-body-custom">
            <form id="uploadForm" action="" method="post" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold"><i class="fas fa-folder"></i> Kategori</label>
                            <select name="kph" class="form-control form-control-custom" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($CATEGORIES as $c): ?>
                                    <option value="<?php echo htmlspecialchars($c); ?>" <?php echo $editData['KPH'] === $c ? 'selected' : ''; ?>><?php echo htmlspecialchars($c); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold"><i class="fas fa-calendar"></i> Tanggal</label>
                            <input type="date" name="date" class="form-control form-control-custom" value="<?php echo htmlspecialchars($editData['Date']); ?>">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold"><i class="fas fa-heading"></i> Judul Artikel</label>
                    <input type="text" name="judul" class="form-control form-control-custom" value="<?php echo htmlspecialchars($editData['Judul']); ?>" required placeholder="Masukkan judul artikel yang menarik">
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold"><i class="fas fa-user"></i> Nama Penulis</label>
                            <input type="text" name="author" class="form-control form-control-custom" value="<?php echo htmlspecialchars($editData['Name']); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold"><i class="fas fa-link"></i> Slug URL</label>
                            <input type="text" name="slug" class="form-control form-control-custom" value="<?php echo htmlspecialchars($editData['Slug']); ?>" placeholder="otomatis dibuat dari judul">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold"><i class="fas fa-file-alt"></i> Isi Berita</label>
                    <textarea name="isi" class="form-control form-control-custom" rows="8" required placeholder="Tulis isi artikel lengkap di sini..."><?php echo htmlspecialchars($editData['Isi Berita']); ?></textarea>
                </div>

                <?php if ($editMode && !empty($editData['Excerpt'])): ?>
                    <div class="form-group">
                        <label class="font-weight-bold"><i class="fas fa-quote-left"></i> Ringkasan Otomatis</label>
                        <textarea class="form-control form-control-custom" rows="3" readonly><?php echo htmlspecialchars($editData['Excerpt']); ?></textarea>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label class="font-weight-bold"><i class="fas fa-image"></i> Gambar Artikel</label>
                    <?php if ($editMode && !empty($editData['Gambar'])): ?>
                        <div class="mb-3 p-3 bg-light rounded">
                            <small class="text-muted"><i class="fas fa-info-circle"></i> Gambar saat ini: <?php echo htmlspecialchars($editData['Gambar']); ?></small>
                            <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($editData['Gambar']); ?>">
                        </div>
                    <?php endif; ?>
                    <div class="custom-file">
                        <input type="file" name="gambar" accept="image/*" class="custom-file-input" id="gambarInput">
                        <label class="custom-file-label" for="gambarInput">Pilih gambar...</label>
                    </div>
                    <small class="form-text text-muted"><i class="fas fa-lightbulb"></i> Kosongkan jika ingin mempertahankan gambar lama. Format: JPG, PNG, GIF. Max 5MB.</small>
                </div>

                <div class="text-center mt-4">
                    <button id="submitBtn" type="submit" class="btn btn-custom-primary btn-lg">
                        <i class="fas fa-save"></i> <?php echo $editMode ? 'Perbarui Artikel' : 'Simpan Artikel'; ?>
                    </button>
                    <?php if ($editMode): ?>
                        <a href="dashboard.php" class="btn btn-secondary btn-lg ml-2">
                            <i class="fas fa-times"></i> Batal
                        </a>
                    <?php endif; ?>
                    <div id="loading" class="mt-3" style="display:none;">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Menyimpan...</span>
                        </div>
                        <span class="ml-2">Menyimpan artikel...</span>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Daftar Artikel Saya -->
    <div class="dashboard-card">
        <div class="card-header-custom">
            <h4><i class="fas fa-newspaper"></i> Artikel Saya <span class="badge badge-light ml-2"><?php echo count($userArticles); ?></span></h4>
        </div>
        <div class="card-body-custom">
            <?php if (empty($userArticles)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Belum ada artikel</h5>
                    <p class="text-muted">Tulis artikel pertama Anda di form di atas untuk memulai perjalanan menulis Anda.</p>
                    <a href="#uploadForm" class="btn btn-custom-primary">
                        <i class="fas fa-plus"></i> Buat Artikel Pertama
                    </a>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($userArticles as $article): ?>
                    <div class="col-lg-6 col-xl-4 mb-4">
                        <div class="article-card">
                            <?php if (!empty($article['Gambar'])): ?>
                                <div class="mb-3">
                                    <img src="<?php echo htmlspecialchars($article['Gambar']); ?>" alt="Gambar Artikel" class="img-fluid rounded" style="width: 100%; height: 150px; object-fit: cover;">
                                </div>
                            <?php endif; ?>

                            <a href="post.php?slug=<?php echo htmlspecialchars($article['Slug'] ?? ''); ?>" class="article-title" target="_blank">
                                <?php echo htmlspecialchars(substr($article['Judul'] ?? '', 0, 60)); ?><?php echo strlen($article['Judul'] ?? '') > 60 ? '...' : ''; ?>
                            </a>

                            <div class="article-meta mb-2">
                                <span class="badge badge-primary mr-2"><?php echo htmlspecialchars($article['KPH'] ?? ''); ?></span>
                                <small><i class="fas fa-calendar"></i> <?php echo htmlspecialchars($article['Date'] ?? ''); ?></small>
                            </div>

                            <p class="text-muted small mb-3">
                                <?php echo htmlspecialchars(substr($article['Excerpt'] ?? '', 0, 100)); ?><?php echo strlen($article['Excerpt'] ?? '') > 100 ? '...' : ''; ?>
                            </p>

                            <div class="article-actions">
                                <a href="post.php?slug=<?php echo htmlspecialchars($article['Slug'] ?? ''); ?>" class="btn btn-sm-custom btn-outline-info" target="_blank">
                                    <i class="fas fa-eye"></i> Lihat
                                </a>
                                <a href="dashboard.php?section=home&edit&slug=<?php echo htmlspecialchars($article['Slug'] ?? ''); ?>" class="btn btn-sm-custom btn-outline-warning">
                                    <i class="fas fa-edit"></i> Sunting
                                </a>
                                <a href="dashboard.php?section=home&delete&slug=<?php echo htmlspecialchars($article['Slug'] ?? ''); ?>" class="btn btn-sm-custom btn-outline-danger" onclick="return confirm('Yakin hapus artikel ini?')">
                                    <i class="fas fa-trash"></i> Hapus
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php elseif ($section === 'account'): ?>
    <div class="dashboard-card">
        <div class="card-header-custom">
            <h4><i class="fas fa-user-cog"></i> Manajemen Akun — Data Diri</h4>
        </div>
        <div class="card-body-custom">
            <?php if (isset($_GET['updated'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> Profil berhasil diperbarui!
                    <button type="button" class="close" data-dismiss="alert">
                        <span>&times;</span>
                    </button>
                </div>
            <?php endif; ?>

            <form method="post" action="dashboard.php?section=account" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_profile">
                <input type="hidden" name="existing_foto" value="<?php echo htmlspecialchars($profile['foto']); ?>">

                <!-- Foto Profil -->
                <div class="form-group text-center">
                    <label class="font-weight-bold"><i class="fas fa-camera"></i> Foto Profil</label>
                    <div class="mb-3">
                        <?php if ($profile['foto']): ?>
                            <img src="uploads/avatar/<?php echo htmlspecialchars($profile['foto']); ?>" alt="Foto Profil" class="rounded-circle border" style="width: 120px; height: 120px; object-fit: cover; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
                        <?php else: ?>
                            <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center border" style="width: 120px; height: 120px;">
                                <i class="fas fa-user fa-3x text-muted"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="custom-file">
                        <input type="file" class="custom-file-input" name="foto" accept="image/*" id="fotoInput">
                        <label class="custom-file-label" for="fotoInput">Pilih foto baru...</label>
                    </div>
                    <small class="form-text text-muted"><i class="fas fa-info-circle"></i> Max 5MB, format: JPG, PNG, GIF</small>
                </div>

                <!-- Username (Readonly) -->
                <div class="form-group">
                    <label class="font-weight-bold"><i class="fas fa-at"></i> Username</label>
                    <input class="form-control form-control-custom bg-light" value="<?php echo htmlspecialchars($profile['username']); ?>" readonly>
                    <small class="form-text text-muted">Username tidak dapat diubah</small>
                </div>

                <!-- Nama & Email -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold"><i class="fas fa-user"></i> Nama Lengkap</label>
                            <input type="text" name="name" class="form-control form-control-custom" value="<?php echo htmlspecialchars($profile['name']); ?>" required placeholder="Nama lengkap Anda">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold"><i class="fas fa-envelope"></i> Email</label>
                            <input type="email" name="email" class="form-control form-control-custom" value="<?php echo htmlspecialchars($profile['email']); ?>" placeholder="email@domain.com">
                        </div>
                    </div>
                </div>

                <!-- Phone & Pekerjaan -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold"><i class="fas fa-phone"></i> No. Handphone</label>
                            <input type="text" name="phone" class="form-control form-control-custom" value="<?php echo htmlspecialchars($profile['phone']); ?>" placeholder="0812xxxxxxxx">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold"><i class="fas fa-briefcase"></i> Pekerjaan / Profesi</label>
                            <input type="text" name="pekerjaan" class="form-control form-control-custom" value="<?php echo htmlspecialchars($profile['pekerjaan']); ?>" placeholder="Contoh: Jurnalis, Editor, Penulis">
                        </div>
                    </div>
                </div>

                <!-- Bio -->
                <div class="form-group">
                    <label class="font-weight-bold"><i class="fas fa-file-alt"></i> Biografi / Tentang Saya</label>
                    <textarea name="bio" class="form-control form-control-custom" rows="4" placeholder="Tulis sedikit tentang diri Anda, pengalaman, atau minat Anda..."><?php echo htmlspecialchars($profile['bio']); ?></textarea>
                    <small class="form-text text-muted"><i class="fas fa-lightbulb"></i> Biografi akan ditampilkan di profil penulis Anda</small>
                </div>

                <div class="text-center mt-4">
                    <button class="btn btn-custom-primary btn-lg" type="submit">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php elseif ($section === 'settings'): ?>
    <div class="dashboard-card">
        <div class="card-header-custom">
            <h4><i class="fas fa-cog"></i> Pengaturan Akun</h4>
        </div>
        <div class="card-body-custom">
            <?php if (isset($_GET['pw'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> Password berhasil diubah!
                    <button type="button" class="close" data-dismiss="alert">
                        <span>&times;</span>
                    </button>
                </div>
            <?php endif; ?>

            <!-- Ubah Password -->
            <div class="mb-4">
                <h5 class="mb-3"><i class="fas fa-key"></i> Ubah Password</h5>
                <form method="post" action="dashboard.php?section=settings">
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label class="font-weight-bold"><i class="fas fa-lock"></i> Password Saat Ini</label>
                        <input type="password" name="current_password" class="form-control form-control-custom" placeholder="Masukkan password saat ini">
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold"><i class="fas fa-lock-open"></i> Password Baru</label>
                                <input type="password" name="new_password" class="form-control form-control-custom" required placeholder="Minimal 6 karakter">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold"><i class="fas fa-check-double"></i> Konfirmasi Password Baru</label>
                                <input type="password" name="confirm_password" class="form-control form-control-custom" required placeholder="Ulangi password baru">
                            </div>
                        </div>
                    </div>
                    <div class="text-center">
                        <button class="btn btn-custom-primary" type="submit">
                            <i class="fas fa-save"></i> Ubah Password
                        </button>
                    </div>
                </form>
            </div>

            <hr class="my-4">

            <!-- Hapus Akun -->
            <div class="alert alert-danger" role="alert">
                <h5 class="alert-heading"><i class="fas fa-exclamation-triangle"></i> Zona Bahaya</h5>
                <p class="mb-3">Menghapus akun akan menghapus semua data Anda secara permanen. Tindakan ini tidak dapat dibatalkan.</p>
                <form method="post" action="dashboard.php?section=settings">
                    <input type="hidden" name="action" value="delete_account">
                    <div class="form-group">
                        <label class="font-weight-bold"><i class="fas fa-comment"></i> Alasan Penghapusan (opsional, namun membantu)</label>
                        <textarea name="reason" class="form-control form-control-custom" rows="3" placeholder="Contoh: Tidak lagi aktif, privasi, ganti platform..."></textarea>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold"><i class="fas fa-user-times"></i> Konfirmasi Username</label>
                        <input type="text" name="confirm_username" class="form-control form-control-custom" placeholder="<?php echo htmlspecialchars($profile['username']); ?>" required>
                        <small class="form-text text-muted">Ketik username Anda untuk mengonfirmasi penghapusan akun</small>
                    </div>
                    <div class="text-center">
                        <button class="btn btn-danger btn-lg" type="submit" onclick="return confirm('Anda yakin ingin menghapus akun ini? Tindakan ini tidak dapat dibatalkan.')">
                            <i class="fas fa-trash-alt"></i> Hapus Akun Secara Permanen
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($_SESSION['username'] === 'admin' && file_exists($csvFile)): ?>
        <?php
        $rows = [];
        if (($h = fopen($csvFile,'r')) !== false) {
            $headers = fgetcsv($h);
            while (($r = fgetcsv($h)) !== false) {
                $rows[] = $r;
            }
            fclose($h);
        }
        ?>
        <?php if ($rows): ?>
        <div class="dashboard-card">
            <div class="card-header-custom">
                <h4><i class="fas fa-database"></i> Data CSV Terakhir <span class="badge badge-light ml-2"><?php echo count($rows); ?> artikel</span></h4>
            </div>
            <div class="card-body-custom">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-light">
                            <tr>
                                <?php foreach ($headers as $hcol): ?>
                                    <?php
                                    // translate header names
                                    $map = [
                                        'No'=>'No',
                                        'Username'=>'Username',
                                        'Name'=>'Penulis',
                                        'KPH'=>'Kategori',
                                        'Judul'=>'Judul',
                                        'Slug'=>'Slug',
                                        'Date'=>'Tanggal',
                                        'Excerpt'=>'Ringkasan',
                                        'Gambar'=>'Nama Gambar',
                                        'Isi Berita'=>'Isi Berita'
                                    ];
                                    $label = $map[$hcol] ?? $hcol;
                                    ?>
                                    <th><?php echo htmlspecialchars($label); ?></th>
                                <?php endforeach; ?>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <tr>
                                    <?php foreach ($r as $cell): ?><td><?php echo htmlspecialchars($cell); ?></td><?php endforeach; ?>
                                    <td>
                                        <?php if (isset($r[1]) && $r[1] === $currentUser): ?>
                                            <a href="dashboard.php?edit=1" class="btn btn-sm-custom btn-outline-primary" title="Sunting artikel">
                                                <i class="fas fa-edit"></i> Sunting
                                            </a>
                                            <a href="dashboard.php?delete=1" class="btn btn-sm-custom btn-outline-danger" title="Hapus artikel" onclick="return confirm('Yakin ingin menghapus artikel ini?')">
                                                <i class="fas fa-trash"></i> Hapus
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted small"><i class="fas fa-lock"></i> Bukan karya Anda</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php include 'partials/footer.php'; ?>
<script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
<script src="lib/easing/easing.min.js"></script>
<script src="lib/owlcarousel/owl.carousel.min.js"></script>
<script src="js/main.js"></script>
<script>
// Custom file input handling
document.addEventListener('DOMContentLoaded', function() {
    // Handle custom file inputs
    $('.custom-file-input').on('change', function() {
        var fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').html(fileName || 'Pilih file...');
    });

    // Form submission with loading
    var uploadForm = document.getElementById('uploadForm');
    if (uploadForm) {
        uploadForm.addEventListener('submit', function(){
            var btn = document.getElementById('submitBtn');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
            }
            var ld = document.getElementById('loading');
            if (ld) ld.style.display = 'block';
        });
    }

    // Smooth scrolling for anchor links
    $('a[href^="#"]').on('click', function(event) {
        var target = $(this.getAttribute('href'));
        if (target.length) {
            event.preventDefault();
            $('html, body').stop().animate({
                scrollTop: target.offset().top - 100
            }, 500);
        }
    });

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
});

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
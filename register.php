<?php
include 'koneksi.php';
include 'fetch_data.php';

// redirect if already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = trim($_POST['password'] ?? '');
    $pass2 = trim($_POST['password2'] ?? '');

    if ($user === '' || $name === '' || $email === '' || $pass === '' || $pass2 === '') {
        $errors[] = 'Semua kolom harus diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email tidak valid.';
    } elseif ($pass !== $pass2) {
        $errors[] = 'Password tidak cocok.';
    }

    // check existing
    $usersFile = __DIR__ . '/users.csv';
    if (empty($errors)) {
        // migrate existing file if it lacks name/email columns
        if (file_exists($usersFile)) {
            if (($h = fopen($usersFile, 'r')) !== false) {
                $hdr = fgetcsv($h);
                fclose($h);
                if (!in_array('name', $hdr)) {
                    // rewrite with new header
                    $rows = [];
                    if (($h = fopen($usersFile, 'r')) !== false) {
                        $origHdr = fgetcsv($h);
                        while (($r = fgetcsv($h)) !== false) {
                            $rows[] = $r;
                        }
                        fclose($h);
                    }
                    $h = fopen($usersFile, 'w');
                    fputcsv($h, ['username','password','name','email','verified']);
                    foreach ($rows as $r) {
                        fputcsv($h, [$r[0], $r[1], '', '', '0']);
                    }
                    fclose($h);
                }
            }
        }
        if (file_exists($usersFile)) {
            if (($h = fopen($usersFile, 'r')) !== false) {
                $hdr = fgetcsv($h);
                while (($row = fgetcsv($h)) !== false) {
                    if (isset($row[0]) && $row[0] === $user) {
                        $errors[] = 'Username sudah terdaftar.';
                        break;
                    }
                }
                fclose($h);
            }
        }
    }
    if (empty($errors)) {
        // Generate verification token
        $verification_token = bin2hex(random_bytes(32));
        $token_expire = date('Y-m-d H:i:s', strtotime('+24 hours'));
        
        // Store verification token
        $verif_file = __DIR__ . '/email_verification.csv';
        $writeHeader = !file_exists($verif_file) || filesize($verif_file) === 0;
        if (($h = fopen($verif_file, 'a')) !== false) {
            if ($writeHeader) {
                fputcsv($h, ['username', 'token', 'expires', 'created']);
            }
            fputcsv($h, [$user, $verification_token, $token_expire, date('Y-m-d H:i:s')]);
            fclose($h);
        }
        
        // Create user account (not verified yet)
        $writeHeader = !file_exists($usersFile) || filesize($usersFile) === 0;
        if (($h = fopen($usersFile, 'a')) !== false) {
            if ($writeHeader) {
                fputcsv($h, ['username','password','name','email','verified']);
            }
            fputcsv($h, [$user, password_hash($pass, PASSWORD_DEFAULT), $name, $email, '0']);
            fclose($h);
        }
        
        $verify_link = "http://" . $_SERVER['HTTP_HOST'] . "/portal_berita/verify_email.php?token=" . $verification_token;
        
        $success = 'Akun berhasil dibuat! Silakan klik link verifikasi untuk mengaktifkan akun Anda:<br>';
        $success .= '<strong><a href="' . htmlspecialchars($verify_link) . '">Verifikasi Email</a></strong><br>';
        $success .= 'Link verifikasi akan berlaku selama 24 jam.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Daftar - Sora Janten</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.0/css/all.min.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<?php include 'partials/header.php'; ?>
<div class="container vh-100 d-flex align-items-center">
    <div class="row w-100 justify-content-center">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h3 class="card-title text-center mb-4">Buat Akun Baru</h3>
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <?php echo $success; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($errors): ?>
                        <div class="alert alert-danger">
                            <?php foreach ($errors as $e): ?>
                                <div><?php echo htmlspecialchars($e); ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!$success): ?>
                    <form method="post">
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Nama Lengkap</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Ulangi Password</label>
                            <input type="password" name="password2" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Daftar</button>
                    </form>
                    <p class="mt-3 text-center">Sudah punya akun? <a href="login.php">Masuk</a></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'partials/footer.php'; ?>
<script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
<script src="lib/easing/easing.min.js"></script>
<script src="lib/owlcarousel/owl.carousel.min.js"></script>
<script src="js/main.js"></script>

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
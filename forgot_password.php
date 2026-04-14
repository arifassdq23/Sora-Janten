<?php
session_start();
require 'koneksi.php';
include 'fetch_data.php';
include_once 'categories.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_or_username = trim($_POST['email_or_username'] ?? '');
    
    if (!$email_or_username) {
        $error = 'Masukkan email atau username.';
    } else {
        // Find user
        $user_found = null;
        $username = '';
        
        if (file_exists('users.csv')) {
            $file = fopen('users.csv', 'r');
            $headers = fgetcsv($file);
            
            while ($row = fgetcsv($file)) {
                $assoc = array_combine($headers, $row);
                if ($assoc['username'] === $email_or_username || $assoc['email'] === $email_or_username) {
                    $user_found = $assoc;
                    $username = $assoc['username'];
                    break;
                }
            }
            fclose($file);
        }
        
        if (!$user_found) {
            $error =  'Email atau username tidak ditemukan.';
        } else {
            // Generate reset token
            $reset_token = bin2hex(random_bytes(32));
            $token_expire = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store reset token
            $reset_file = 'password_reset.csv';
            $writeHeader = !file_exists($reset_file) || filesize($reset_file) === 0;
            if (($h = fopen($reset_file, 'a')) !== false) {
                if ($writeHeader) {
                    fputcsv($h, ['username', 'token', 'expires', 'created']);
                }
                fputcsv($h, [$username, $reset_token, $token_expire, date('Y-m-d H:i:s')]);
                fclose($h);
            }
            
            $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/portal_berita/reset_password.php?token=" . $reset_token;
            $subject = 'Reset Password Sora Janten';
            $mail_message = "Halo " . htmlspecialchars($user_found['username']) . ",\n\n" .
                            "Kami menerima permintaan reset password untuk akun Anda. Klik tautan berikut untuk membuat password baru:\n\n" .
                            $reset_link . "\n\n" .
                            "Tautan ini akan kedaluwarsa dalam 1 jam. Jika Anda tidak meminta reset password, abaikan email ini.\n\n" .
                            "Terima kasih,\nSora Janten";
            $headers = "From: no-reply@" . $_SERVER['HTTP_HOST'] . "\r\n" .
                       "Reply-To: no-reply@" . $_SERVER['HTTP_HOST'] . "\r\n" .
                       "X-Mailer: PHP/" . phpversion();
            if (!empty($user_found['email'])) {
                @mail($user_found['email'], $subject, $mail_message, $headers);
                $message = 'Link reset password telah dikirim ke email terdaftar. Silakan periksa inbox atau folder spam.';
            } else {
                $message = 'Reset token dibuat, tetapi email tidak tersedia. Silakan hubungi administrator untuk bantuan.';
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Sora Janten</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <?php include 'partials/header.php'; ?>

    <div class="container vh-100 d-flex align-items-center">
        <div class="row w-100 justify-content-center">
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h3 class="card-title text-center mb-4">Lupa Password</h3>
                        
                        <?php if ($message): ?>
                            <div class="alert alert-success">
                                <?php echo $message; ?>
                            </div>
                            <div class="text-center mt-3">
                                <a href="login.php" class="btn btn-primary">Kembali ke Login</a>
                            </div>
                        <?php else: ?>
                            <?php if ($error): ?>
                                <div class="alert alert-danger">
                                    <?php echo htmlspecialchars($error); ?>
                                </div>
                            <?php endif; ?>
                            
                            <form method="post">
                                <div class="form-group">
                                    <label>Email atau Username</label>
                                    <input type="text" name="email_or_username" class="form-control" required>
                                    <small class="form-text text-muted">Masukkan email atau username yang terdaftar.</small>
                                </div>
                                <button type="submit" class="btn btn-primary btn-block">Kirim Link Reset</button>
                            </form>
                            
                            <p class="mt-3 text-center">
                                <a href="login.php">Kembali ke Login</a>
                            </p>
                        <?php endif; ?>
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

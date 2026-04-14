<?php
require 'koneksi.php';

$message = '';
$is_error = false;

$token = $_GET['token'] ?? '';

if (!$token) {
    $message = 'Token verifikasi tidak ditemukan.';
    $is_error = true;
} else {
    // Check if token exists and is valid
    $verified = false;
    $username = '';
    
    if (file_exists('email_verification.csv')) {
        $file = fopen('email_verification.csv', 'r');
        $lines = [];
        $found = false;
        
        while ($row = fgetcsv($file)) {
            if (isset($row[0]) && isset($row[1]) && $row[1] === $token) {
                $expires = $row[2] ?? '';
                $found = true;
                $username = $row[0];
                
                // Check if token is not expired
                if (strtotime($expires) > time()) {
                    $verified = true;
                } else {
                    $is_error = true;
                    $message = 'Link verifikasi telah kadaluarsa. Silakan daftar ulang.';
                }
            } else {
                $lines[] = $row;
            }
        }
        fclose($file);
        
        // If verified, remove token and mark user as verified
        if ($verified && $username) {
            // Write back without this token
            $file = fopen('email_verification.csv', 'w');
            foreach ($lines as $line) {
                fputcsv($file, $line);
            }
            fclose($file);
            
            // Update user record to mark as verified
            if (file_exists('users.csv')) {
                $lines = [];
                $file = fopen('users.csv', 'r');
                $headers = fgetcsv($file);
                
                while ($row = fgetcsv($file)) {
                    $assoc = array_combine($headers, $row);
                    if ($assoc['username'] === $username) {
                        $assoc['verified'] = '1';
                    }
                    $lines[] = array_values($assoc);
                }
                fclose($file);
                
                $file = fopen('users.csv', 'w');
                fputcsv($file, $headers);
                foreach ($lines as $line) {
                    fputcsv($file, $line);
                }
                fclose($file);
            }
            
            $message = 'Email berhasil diverifikasi! Anda sekarang dapat login.';
        } elseif (!$found) {
            $is_error = true;
            $message = 'Token verifikasi tidak valid.';
        }
    } else {
        $is_error = true;
        $message = 'Token verifikasi tidak ditemukan.';
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email - Sora Janten</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <?php include 'partials/header.php'; ?>

    <div class="container vh-100 d-flex align-items-center">
        <div class="row w-100 justify-content-center">
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <?php if ($is_error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle fa-2x mb-3"></i>
                                <h4>Verifikasi Gagal</h4>
                                <p><?php echo htmlspecialchars($message); ?></p>
                                <a href="login.php" class="btn btn-primary">Kembali ke Login</a>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle fa-2x mb-3" style="color: #28a745;"></i>
                                <h4>Verifikasi Berhasil</h4>
                                <p><?php echo htmlspecialchars($message); ?></p>
                                <a href="login.php" class="btn btn-primary">Login Sekarang</a>
                            </div>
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

<?php
session_start();
require 'koneksi.php';

$message = '';
$error = '';
$show_form = false;
$username = '';
$token = $_GET['token'] ?? $_POST['token'] ?? '';

function validate_reset_token($token, &$username, &$show_form, &$error) {
    if (!$token) {
        $error = 'Token reset tidak ditemukan.';
        return false;
    }

    if (!file_exists('password_reset.csv')) {
        $error = 'Token tidak ditemukan. <a href="forgot_password.php">Minta link baru</a>';
        return false;
    }

    $file = fopen('password_reset.csv', 'r');
    $token_valid = false;
    while ($row = fgetcsv($file)) {
        if (isset($row[0]) && isset($row[1]) && $row[1] === $token) {
            $expires = $row[2] ?? '';
            $username = $row[0];
            if (strtotime($expires) > time()) {
                $token_valid = true;
                $show_form = true;
            } else {
                $error = 'Link reset password telah kadaluarsa. <a href="forgot_password.php">Minta link baru</a>';
            }
            break;
        }
    }
    fclose($file);

    if (!$token_valid && !$show_form && !$error) {
        $error = 'Token tidak valid. <a href="forgot_password.php">Minta link baru</a>';
    }

    return $token_valid;
}

validate_reset_token($token, $username, $show_form, $error);

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_password'])) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (!$new_password || !$confirm_password) {
        $error = 'Semua field harus diisi.';
        $show_form = true;
    } elseif ($new_password !== $confirm_password) {
        $error = 'Password tidak cocok.';
        $show_form = true;
    } else if (strlen($new_password) < 6) {
        $error = 'Password minimal 6 karakter.';
        $show_form = true;
    } else {
        // Update password
        if (file_exists('users.csv')) {
            $lines = [];
            $file = fopen('users.csv', 'r');
            $headers = fgetcsv($file);
            
            while ($row = fgetcsv($file)) {
                if (count($headers) === count($row)) {
                    $assoc = array_combine($headers, $row);
                    if (isset($assoc['username']) && $assoc['username'] === $username) {
                        $assoc['password'] = password_hash($new_password, PASSWORD_DEFAULT);
                    }
                    $lines[] = array_values($assoc);
                } else {
                    // Keep malformed rows unchanged to avoid data loss
                    $lines[] = $row;
                }
            }
            fclose($file);
            
            $file = fopen('users.csv', 'w');
            fputcsv($file, $headers);
            foreach ($lines as $line) {
                fputcsv($file, $line);
            }
            fclose($file);
        }
        
        // Remove reset token
        if (file_exists('password_reset.csv')) {
            $file = fopen('password_reset.csv', 'r');
            $remaining = [];
            
            while ($row = fgetcsv($file)) {
                if (!(isset($row[0]) && $row[0] === $username && isset($row[1]) && $row[1] === $token)) {
                    $remaining[] = $row;
                }
            }
            fclose($file);
            
            $file = fopen('password_reset.csv', 'w');
            foreach ($remaining as $line) {
                fputcsv($file, $line);
            }
            fclose($file);
        }
        
        $message = 'Password berhasil direset! Anda sekarang dapat login dengan password baru.';
        $show_form = false;
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Sora Janten</title>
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
                        <h3 class="card-title text-center mb-4">Reset Password</h3>
                        
                        <?php if ($message): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                            </div>
                            <div class="text-center mt-3">
                                <a href="login.php" class="btn btn-primary">Login Sekarang</a>
                            </div>
                        <?php elseif ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($show_form): ?>
                            <form method="post">
                                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                                
                                <div class="form-group">
                                    <label>Password Baru</label>
                                    <input type="password" name="new_password" class="form-control" required>
                                    <small class="form-text text-muted">Minimal 6 karakter</small>
                                </div>
                                
                                <div class="form-group">
                                    <label>Konfirmasi Password</label>
                                    <input type="password" name="confirm_password" class="form-control" required>
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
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

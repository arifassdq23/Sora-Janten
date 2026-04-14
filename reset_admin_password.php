<?php
// Script untuk reset password admin
// Hanya untuk keperluan darurat - hapus setelah digunakan

session_start();

// Cek apakah sudah login sebagai admin
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] && $_SESSION['username'] === 'admin') {
    // Jika sudah login sebagai admin, redirect ke dashboard
    header('Location: dashboard.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if (empty($new_password)) {
        $error = 'Password baru tidak boleh kosong';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password minimal 6 karakter';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok';
    } else {
        // Update password admin di users.csv
        $usersFile = __DIR__ . '/users.csv';

        if (file_exists($usersFile)) {
            $rows = [];
            $hdr = null;

            if (($h = fopen($usersFile, 'r')) !== false) {
                $hdr = fgetcsv($h);
                while (($r = fgetcsv($h)) !== false) {
                    $rows[] = $r;
                }
                fclose($h);
            }

            // Cari dan update admin
            $updated = false;
            foreach ($rows as &$r) {
                $assoc = array_combine($hdr, array_merge($r, array_fill(0, max(0, count($hdr) - count($r)), '')));
                if (($assoc['username'] ?? '') === 'admin') {
                    $assoc['password'] = password_hash($new_password, PASSWORD_BCRYPT);
                    // Rebuild row
                    $newRow = [];
                    foreach ($hdr as $col) {
                        $newRow[] = $assoc[$col] ?? '';
                    }
                    $r = $newRow;
                    $updated = true;
                    break;
                }
            }

            if ($updated) {
                // Write back to file
                if (($w = fopen($usersFile, 'w')) !== false) {
                    fputcsv($w, $hdr);
                    foreach ($rows as $r) {
                        fputcsv($w, $r);
                    }
                    fclose($w);
                    $message = 'Password admin berhasil direset! Silakan login dengan password baru.';
                } else {
                    $error = 'Gagal menyimpan perubahan';
                }
            } else {
                $error = 'User admin tidak ditemukan';
            }
        } else {
            $error = 'File users.csv tidak ditemukan';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password Admin - Sora Janten</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.0/css/all.min.css" rel="stylesheet">
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Roboto', sans-serif;
        }
        .reset-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            padding: 40px;
            max-width: 500px;
            width: 100%;
        }
        .reset-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .reset-header h2 {
            color: #333;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .reset-header p {
            color: #666;
            margin: 0;
        }
        .form-group label {
            font-weight: 500;
            color: #333;
        }
        .btn-reset {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 500;
            width: 100%;
            transition: all 0.3s ease;
        }
        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        .alert {
            border-radius: 8px;
            border: none;
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="reset-card">
                    <div class="reset-header">
                        <i class="fas fa-shield-alt fa-3x text-primary mb-3"></i>
                        <h2>Reset Password Admin</h2>
                        <p>Atur ulang password untuk akun admin</p>
                    </div>

                    <?php if ($message): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <div class="form-group">
                            <label for="new_password">
                                <i class="fas fa-lock"></i> Password Baru
                            </label>
                            <input type="password" id="new_password" name="new_password" class="form-control"
                                   placeholder="Minimal 6 karakter" required>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">
                                <i class="fas fa-check-double"></i> Konfirmasi Password
                            </label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                                   placeholder="Ulangi password baru" required>
                        </div>

                        <button type="submit" class="btn btn-reset">
                            <i class="fas fa-save"></i> Reset Password Admin
                        </button>
                    </form>

                    <div class="back-link">
                        <a href="login.php">
                            <i class="fas fa-arrow-left"></i> Kembali ke Login
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/ajax/libs/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
</body>
</html>
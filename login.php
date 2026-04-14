<?php
include 'koneksi.php';
include 'fetch_data.php';
// redirect if already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
    header('Location: dashboard.php');
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $pass = trim($_POST['password'] ?? '');
    // check users.csv file
    $usersFile = __DIR__ . '/users.csv';
    $found = false;
    $name = '';
    // if file does not exist, allow default admin and create file
    if (!file_exists($usersFile)) {
        if ($user === 'admin' && $pass === 'admin123') {
            $found = true;
            $name = 'Administrator';
            // create file with admin account
            $h = fopen($usersFile, 'a');
            fputcsv($h, ['username','password','name','email']);
            fputcsv($h, ['admin', password_hash('admin123', PASSWORD_DEFAULT), $name, '']);
            fclose($h);
        }
    }
    if (!$found && $user !== '' && $pass !== '' && file_exists($usersFile)) {
        if (($h = fopen($usersFile, 'r')) !== false) {
            // header row
            $hdr = fgetcsv($h);
            while (($row = fgetcsv($h)) !== false) {
                if (isset($row[0]) && $row[0] === $user) {
                    // locate password and name positions
                    if (count($hdr) === count($row)) {
                        $assoc = array_combine($hdr, $row);
                        if ($assoc && password_verify($pass, $assoc['password'])) {
                            $found = true;
                            $name = $assoc['name'] ?? '';
                        }
                    }
                    break;
                }
            }
            fclose($h);
        }
    }
    if ($found) {
        $_SESSION['logged_in'] = true;
        $_SESSION['username'] = $user;
        $_SESSION['name'] = $name;
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Login - Sora Janten</title>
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
                    <h3 class="card-title text-center mb-4">Masuk ke Akun</h3>
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    <form method="post">
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Login</button>
                    </form>
                    <p class="mt-3 text-center">
                        Belum punya akun? <a href="register.php">Daftar</a><br>
                        <a href="forgot_password.php" class="text-muted">Lupa Password?</a>
                    </p>
                    <hr>
                    <div class="text-center">
                        <p>Atau masuk dengan</p>
                        <a href="oauth.php?provider=google" class="btn btn-danger btn-block mb-2"><i class="fab fa-google mr-2"></i>Google</a>
                    </div>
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
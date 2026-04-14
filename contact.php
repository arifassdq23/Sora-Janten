<?php include 'koneksi.php';
include 'fetch_data.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Sora Janten - Hubungi Kami</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <link href="img/favicon.ico" rel="icon">

    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700;900&display=swap" rel="stylesheet">   

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.0/css/all.min.css" rel="stylesheet">

    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

    <link href="css/style.css" rel="stylesheet">
</head>

<body>
    <?php include 'partials/header.php'; ?>
    <div class="container-fluid">
        <div class="container">
            <nav class="breadcrumb bg-transparent m-0 p-0">
                <a class="breadcrumb-item" href="index.php">Home</a>
                <span class="breadcrumb-item active">Contact</span>
            </nav>
        </div>
    </div>
    <div class="container-fluid py-3">
        <div class="container">
            <div class="bg-light py-2 px-4 mb-3">
                <h3 class="m-0">Hubungi Kami</h3>
            </div>
            <div class="row">
                <div class="col-md-5">
                    <div class="bg-light mb-3" style="padding: 30px;">
                        <h6 class="font-weight-bold">Kantor Kami</h6>
                        <p class="m-0">Jl. Cendrawasih II No. 88, Bandung, Jawa Barat</p>
                        <div class="d-flex align-items-center mb-3 mt-3">
                            <i class="fa fa-2x fa-envelope-open text-primary mr-3"></i>
                            <div class="d-flex flex-column">
                                <h6 class="font-weight-bold">Email</h6>
                                <p class="m-0">hello@sorajanten.com</p>
                            </div>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="fa fa-2x fa-phone text-primary mr-3"></i>
                            <div class="d-flex flex-column">
                                <h6 class="font-weight-bold">Telepon</h6>
                                <p class="m-0">(+62) 811 223 3344</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-7">
                    <div class="bg-light mb-3" style="padding: 30px;">
                        <form action="proses_kontak.php" method="POST">
                            <div class="form-row">
                                <div class="col-md-6">
                                    <div class="control-group">
                                        <input type="text" class="form-control p-4" name="nama" placeholder="Nama Anda" required />
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="control-group">
                                        <input type="email" class="form-control p-4" name="email" placeholder="Email Anda" required />
                                    </div>
                                </div>
                            </div>
                            <div class="control-group mt-3">
                                <input type="text" class="form-control p-4" name="subjek" placeholder="Subjek" required />
                            </div>
                            <div class="control-group mt-3">
                                <textarea class="form-control" rows="4" name="pesan" placeholder="Pesan" required></textarea>
                            </div>
                            <div class="mt-3">
                                <button class="btn btn-primary font-weight-semi-bold px-4" style="height: 50px;" type="submit">Kirim Pesan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php include 'partials/footer.php'; ?>

    <a href="#" class="btn btn-dark back-to-top"><i class="fa fa-angle-up"></i></a>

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
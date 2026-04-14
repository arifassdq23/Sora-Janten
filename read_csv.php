<?php
session_start();

// Check if user is admin
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || $_SESSION['username'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// simple script to read data.csv and display articles
$csvFile = __DIR__ . '/data.csv';

if (!file_exists($csvFile)) {
    die('CSV file not found.');
}

$handle = fopen($csvFile, 'r');
$header = fgetcsv($handle);

$rows = [];
while (($data = fgetcsv($handle)) !== false) {
    // make associative array using header
    $rows[] = array_combine($header, $data);
}
fclose($handle);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Daftar Berita dari CSV</title>
    <style>
        body{font-family: Arial, sans-serif;}
        .article{margin-bottom:20px; padding-bottom:10px; border-bottom:1px solid #ccc;}
        .article img{max-width:200px; display:block;}
    </style>
</head>
<body>
<h1>Berita dari file CSV</h1>
<?php foreach ($rows as $row): ?>
    <div class="article">
        <h2><?php echo htmlspecialchars($row['Judul']); ?></h2>
        <?php if (!empty($row['Gambar'])): ?>
            <img src="uploads/<?php echo htmlspecialchars($row['Gambar']); ?>" alt="">
        <?php endif; ?>
        <p><?php echo nl2br(htmlspecialchars($row['Isi Berita'])); ?></p>
    </div>
<?php endforeach; ?>
</body>
</html>

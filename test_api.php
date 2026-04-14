<?php
session_start();

// Check if user is admin
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || $_SESSION['username'] !== 'admin') {
    header('Location: login.php');
    exit;
}

include 'fetch_data.php';

echo "<h2>API Debug Test</h2>";

$articles = recent_articles();

echo "<p><strong>Total articles loaded: " . count($articles) . "</strong></p>";

if (empty($articles)) {
    echo "<p style='color:red;'><strong>❌ Tidak ada data dari API</strong></p>";
    echo "<p>Cek:</p>";
    echo "<ol>";
    echo "<li>Apakah Google Apps Script sudah di-deploy dan public?</li>";
    echo "<li>Apakah Google Sheet sudah ada data?</li>";
    echo "<li>Buka link API langsung di browser: <a href='https://script.google.com/macros/s/AKfycbwxSv8HmShXP5nng9NTAVgnDgGtfzNCXh8liAgsUWjtTcvRC9KrXpr-ioWLGmultck0fw/exec' target='_blank'>Test Link API</a></li>";
    echo "</ol>";
} else {
    echo "<p style='color:green;'><strong>✓ Data berhasil dimuat!</strong></p>";
    echo "<table border='1' cellpadding='10' style='width:100%; margin-top:10px;'>";
    echo "<tr>";
    if (!empty($articles[0])) {
        foreach (array_keys($articles[0]) as $col) {
            echo "<th>" . htmlspecialchars($col) . "</th>";
        }
    }
    echo "</tr>";
    
    foreach ($articles as $row) {
        echo "<tr>";
        foreach ($row as $val) {
            echo "<td>" . htmlspecialchars(substr($val, 0, 50)) . "...</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
}
?>

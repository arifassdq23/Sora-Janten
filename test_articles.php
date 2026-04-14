<?php
session_start();

// Check if user is admin
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || $_SESSION['username'] !== 'admin') {
    header('Location: login.php');
    exit;
}

include 'fetch_data.php';
$arts = recent_articles();
echo "count=".count($arts)."\n";
var_dump(array_slice($arts,0,1));
?>
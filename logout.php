<?php
include 'koneksi.php';
include 'fetch_data.php';
// destroy session and redirect
session_destroy();
header('Location: index.php');
exit;

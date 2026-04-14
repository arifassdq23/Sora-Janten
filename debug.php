<?php
session_start();

// Check if user is admin
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || $_SESSION['username'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$csv=__DIR__.'/data.csv';
if(file_exists($csv)){
    $h=fopen($csv,'r');
    $hdr=fgetcsv($h);
    var_dump($hdr);
    while(($r=fgetcsv($h))!==false){
        var_dump($r);
    }
    fclose($h);
}else{
    echo 'no file';
}

<?php
include 'koneksi.php';
include 'fetch_data.php';
$all = recent_articles();
foreach($all as $idx=> $a){
    if(isset($a['image']) && strpos($a['image'],'uploads')!==false){
        echo "index $idx has image: {$a['image']}\n";
    }
}
echo "Total articles: " . count($all) . "\n";

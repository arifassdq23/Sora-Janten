<?php
// Migration script to normalize categories and ensure Name exists in data.csv
$root = __DIR__ . '/..';
$file = $root . '/data.csv';
if (!file_exists($file)) {
    echo "data.csv not found\n";
    exit(1);
}
$bak = $root . '/data.csv.bak.' . date('YmdHis');
copy($file, $bak);
$fh = fopen($file, 'r');
$hdr = fgetcsv($fh);
$rows = [];
while (($r = fgetcsv($fh)) !== false) {
    $rows[] = $r;
}
fclose($fh);
// normalize header to expected cols
$expected = ['No','Username','Name','KPH','Judul','Slug','Date','Excerpt','Gambar','Isi Berita'];
// build associative rows
$outRows = [];
foreach ($rows as $r) {
    $assoc = [];
    foreach ($hdr as $i => $col) {
        $assoc[$col] = isset($r[$i]) ? $r[$i] : '';
    }
    // ensure username exists
    $username = $assoc['Username'] ?? '';
    // fill Name if missing
    $name = $assoc['Name'] ?? '';
    if (trim($name) === '') {
        $name = $username;
    }
    // normalize category
    $cat = $assoc['KPH'] ?? '';
    $cat = trim($cat);
    if (in_array($cat, ['Kehutanan','Keberlanjutan','Bioproses'], true)) {
        $cat = 'Lingkungan';
    } elseif ($cat === 'Olahraga') {
        $cat = 'Olahraga';
    } elseif ($cat === 'Pendidikan') {
        $cat = 'Pendidikan';
    } else {
        $cat = 'Ekonomi';
    }
    // ensure slug/date/excerpt
    $slug = $assoc['Slug'] ?? '';
    if (trim($slug) === '') {
        $slug = preg_replace('/[^a-z0-9]+/','-',strtolower($assoc['Judul'] ?? ''));
    }
    $date = $assoc['Date'] ?? date('Y-m-d');
    $excerpt = $assoc['Excerpt'] ?? substr(strip_tags($assoc['Isi Berita'] ?? ''), 0, 100);
    $outRows[] = [
        $assoc['No'] ?? '',
        $username,
        $name,
        $cat,
        $assoc['Judul'] ?? '',
        $slug,
        $date,
        $excerpt,
        $assoc['Gambar'] ?? '',
        $assoc['Isi Berita'] ?? ''
    ];
}
// write back
$w = fopen($file, 'w');
fputcsv($w, $expected);
foreach ($outRows as $or) {
    fputcsv($w, $or);
}
fclose($w);
echo "Migration complete. Backup created: " . basename($bak) . "\n";

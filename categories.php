<?php
// Central categories with optional color mapping. Loads from categories.json if present.
$default = [
    'Lingkungan','Ekonomi','Olahraga','Pendidikan'
];

$CATEGORY_COLORS = [
    'Lingkungan' => '#20c997',
    'Ekonomi' => '#fd7e14',
    'Olahraga' => '#ff5722',
    'Pendidikan' => '#FFC107'
];

$jsonFile = __DIR__ . '/categories.json';
$CATEGORIES = $default;
if (file_exists($jsonFile)) {
    $raw = file_get_contents($jsonFile);
    $obj = json_decode($raw, true);
    if (is_array($obj) && isset($obj['categories']) && is_array($obj['categories'])) {
        $CATEGORIES = $obj['categories'];
        if (isset($obj['colors']) && is_array($obj['colors'])) {
            // merge provided colors
            $CATEGORY_COLORS = array_merge($CATEGORY_COLORS, $obj['colors']);
        }
    }
}

function save_categories($categories, $colors = []) {
    $jsonFile = __DIR__ . '/categories.json';
    $payload = [
        'categories' => array_values($categories),
        'colors' => $colors
    ];
    file_put_contents($jsonFile, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

?>

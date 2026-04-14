<?php
include 'koneksi.php';
include 'fetch_data.php';

// Test image URLs from API
echo "<h1>Image URL Debug</h1>";

// Get some articles to test
$articles = public_articles(5);

if (empty($articles)) {
    echo "<p>No articles found from API. Checking CSV fallback...</p>";
    // Test CSV data
    $csvFile = __DIR__ . '/data.csv';
    if (file_exists($csvFile)) {
        echo "<p>CSV file exists. Testing CSV data...</p>";
        $articles = merge_with_csv([]);
        $articles = array_slice($articles, 0, 5);
    }
}

if (empty($articles)) {
    echo "<p>No articles found at all.</p>";
    exit;
}

foreach ($articles as $i => $article) {
    echo "<h3>Article " . ($i + 1) . ": " . htmlspecialchars($article['title']) . "</h3>";
    echo "<p>Original image: " . htmlspecialchars($article['image'] ?? 'No image') . "</p>";

    if (!empty($article['image'])) {
        $debug = debug_image_url($article['image'], "Article " . ($i + 1));

        echo "<ul>";
        echo "<li>Normalized: " . htmlspecialchars($debug['normalized']) . "</li>";
        echo "<li>Thumb: " . htmlspecialchars($debug['thumb']) . "</li>";
        echo "<li>Srcset: " . htmlspecialchars($debug['srcset']) . "</li>";
        echo "<li>Is local: " . ($debug['is_local'] ? 'Yes' : 'No') . "</li>";
        echo "<li>Exists: " . ($debug['exists'] ? 'Yes' : 'No') . "</li>";
        echo "</ul>";

        // Test image display
        echo "<p>Test image:</p>";
        echo "<img src='" . htmlspecialchars($debug['thumb']) . "' style='max-width: 200px; border: 1px solid #ccc;' onerror=\"this.style.border='2px solid red'; this.title='Image failed to load'\">";
    } else {
        echo "<p>No image</p>";
    }

    echo "<hr>";
}
?>
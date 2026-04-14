<?php
// Helper function to track article views
function track_view($slug) {
    // Initialize views.csv if it doesn't exist
    if (!file_exists('views.csv')) {
        $file = fopen('views.csv', 'w');
        fputcsv($file, ['slug', 'view_count']);
        fclose($file);
    }
    
    // Read existing views
    $views = [];
    $file = fopen('views.csv', 'r');
    while ($row = fgetcsv($file)) {
        if (isset($row[0]) && $row[0] !== 'slug') {
            $views[$row[0]] = intval($row[1] ?? 0);
        }
    }
    fclose($file);
    
    // Increment view count for this article
    if (!isset($views[$slug])) {
        $views[$slug] = 0;
    }
    $views[$slug]++;
    
    // Write back to CSV
    $file = fopen('views.csv', 'w');
    fputcsv($file, ['slug', 'view_count']);
    foreach ($views as $s => $count) {
        fputcsv($file, [$s, $count]);
    }
    fclose($file);
}

// Helper function to get trending articles
function get_trending_articles($limit = 5) {
    $trending = [];

    // start with all articles returned by fetch_data (includes data.csv and API)
    if (function_exists('public_articles')) {
        $all = public_articles();
    } elseif (function_exists('recent_articles')) {
        $all = recent_articles();
    } else {
        $all = [];
    }

    // if nothing fetched, give empty list
    if (empty($all)) {
        return $trending;
    }

    // Get views counts
    $views = [];
    if (file_exists('views.csv')) {
        $file = fopen('views.csv', 'r');
        while ($row = fgetcsv($file)) {
            if (isset($row[0]) && $row[0] !== 'slug') {
                $views[$row[0]] = intval($row[1] ?? 0);
            }
        }
        fclose($file);
    }

    // attach view counts to each article
    foreach ($all as $article) {
        $slug = $article['slug'] ?? '';
        if (!$slug) continue;
        $article['views'] = $views[$slug] ?? 0;
        $trending[] = $article;
    }

    // sort by views descending
    usort($trending, function($a, $b) {
        return ($b['views'] ?? 0) - ($a['views'] ?? 0);
    });

    return array_slice($trending, 0, $limit);
}

// Helper function to get views for an article
function get_article_views($slug) {
    if (!file_exists('views.csv')) {
        return 0;
    }
    
    $file = fopen('views.csv', 'r');
    while ($row = fgetcsv($file)) {
        if (isset($row[0]) && $row[0] === $slug) {
            fclose($file);
            return intval($row[1] ?? 0);
        }
    }
    fclose($file);
    return 0;
}
?>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Handle like/unlike actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    $action = $_POST['action'];
    $slug = $_POST['slug'] ?? '';
    
    if (!$slug) {
        echo json_encode(['success' => false, 'message' => 'Invalid article']);
        exit;
    }
    
    // Initialize likes.csv if it doesn't exist
    if (!file_exists('likes.csv')) {
        $file = fopen('likes.csv', 'w');
        fputcsv($file, ['slug', 'like_count']);
        fclose($file);
    }
    
    // Read existing likes
    $likes = [];
    $file = fopen('likes.csv', 'r');
    while ($row = fgetcsv($file)) {
        if (isset($row[0]) && $row[0] !== 'slug') {
            $likes[$row[0]] = intval($row[1] ?? 0);
        }
    }
    fclose($file);
    
    if ($action === 'like') {
        // Increment like count
        if (!isset($likes[$slug])) {
            $likes[$slug] = 0;
        }
        $likes[$slug]++;
        
        // Write back to CSV
        $file = fopen('likes.csv', 'w');
        fputcsv($file, ['slug', 'like_count']);
        foreach ($likes as $s => $count) {
            fputcsv($file, [$s, $count]);
        }
        fclose($file);
        
        echo json_encode(['success' => true, 'likes' => $likes[$slug]]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    exit;
}

// Get likes for an article
function get_article_likes($slug) {
    if (!file_exists('likes.csv')) {
        return 0;
    }
    
    $file = fopen('likes.csv', 'r');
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

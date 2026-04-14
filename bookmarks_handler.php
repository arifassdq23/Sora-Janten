<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Handle bookmark toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    $action = $_POST['action'];
    $slug = $_POST['slug'] ?? '';
    
    if (!$slug || !isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $username = $_SESSION['username'];
    
    // Initialize bookmarks.csv if it doesn't exist
    if (!file_exists('bookmarks.csv')) {
        $file = fopen('bookmarks.csv', 'w');
        fputcsv($file, ['username', 'slug', 'created_at']);
        fclose($file);
    }
    
    // Read existing bookmarks
    $bookmarks = [];
    $file = fopen('bookmarks.csv', 'r');
    while ($row = fgetcsv($file)) {
        if (isset($row[0]) && isset($row[1])) {
            $bookmarks[$username . '|' . $row[1]] = true;
        }
    }
    fclose($file);
    
    $bookmark_key = $username . '|' . $slug;
    $is_bookmarked = isset($bookmarks[$bookmark_key]);
    
    if ($action === 'toggle') {
        if ($is_bookmarked) {
            // Remove bookmark
            $lines = [];
            $file = fopen('bookmarks.csv', 'r');
            while ($row = fgetcsv($file)) {
                if (!(isset($row[0]) && $row[0] === $username && isset($row[1]) && $row[1] === $slug)) {
                    $lines[] = $row;
                }
            }
            fclose($file);
            
            $file = fopen('bookmarks.csv', 'w');
            foreach ($lines as $line) {
                fputcsv($file, $line);
            }
            fclose($file);
            
            echo json_encode(['success' => true, 'bookmarked' => false]);
        } else {
            // Add bookmark
            $file = fopen('bookmarks.csv', 'a');
            fputcsv($file, [$username, $slug, date('Y-m-d H:i:s')]);
            fclose($file);
            
            echo json_encode(['success' => true, 'bookmarked' => true]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    exit;
}

// Get bookmark status for an article
function is_bookmarked($slug, $username) {
    if (!file_exists('bookmarks.csv')) {
        return false;
    }
    
    $file = fopen('bookmarks.csv', 'r');
    while ($row = fgetcsv($file)) {
        if (isset($row[0]) && $row[0] === $username && isset($row[1]) && $row[1] === $slug) {
            fclose($file);
            return true;
        }
    }
    fclose($file);
    return false;
}
?>

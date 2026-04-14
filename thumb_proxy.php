<?php
// Thumbnail proxy for external images
// This helps with lazy loading and provides consistent image sizing

$url = $_GET['url'] ?? '';
$size = (int)($_GET['size'] ?? 300);

// Validate inputs
if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
    header('HTTP/1.1 400 Bad Request');
    exit('Invalid URL');
}

if ($size < 50 || $size > 1000) {
    $size = 300; // Default size
}

// Check if URL is allowed (basic security)
$allowed_domains = [
    'drive.google.com',
    'docs.google.com',
    'lh3.googleusercontent.com',
    'res.cloudinary.com',
    'imgur.com',
    'i.imgur.com',
    'githubusercontent.com',
    'raw.githubusercontent.com'
];

$parsed_url = parse_url($url);
$host = $parsed_url['host'] ?? '';

$allowed = false;
foreach ($allowed_domains as $domain) {
    if (strpos($host, $domain) !== false) {
        $allowed = true;
        break;
    }
}

if (!$allowed) {
    // For unknown domains, redirect to a default placeholder
    header('Location: img/news-300x200-1.jpg');
    exit;
}

// Set cache headers
$cache_time = 3600; // 1 hour
header('Cache-Control: public, max-age=' . $cache_time);
header('Expires: ' . gmdate('D, d M Y H:i:s', time() + $cache_time) . ' GMT');
header('Content-Type: image/jpeg');

// Try to fetch and resize the image
if (function_exists('curl_init')) {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT => 'Sora Janten Thumbnail Proxy/1.0'
    ]);

    $image_data = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($image_data && $http_code == 200) {
        // Check if GD is available for resizing
        if (function_exists('imagecreatefromstring')) {
            $image = imagecreatefromstring($image_data);
            if ($image !== false) {
                $orig_width = imagesx($image);
                $orig_height = imagesy($image);

                // Calculate new dimensions maintaining aspect ratio
                $aspect_ratio = $orig_width / $orig_height;
                if ($orig_width > $orig_height) {
                    $new_width = $size;
                    $new_height = (int)($size / $aspect_ratio);
                } else {
                    $new_height = $size;
                    $new_width = (int)($size * $aspect_ratio);
                }

                // Create resized image
                $resized = imagecreatetruecolor($new_width, $new_height);
                imagecopyresampled($resized, $image, 0, 0, 0, 0, $new_width, $new_height, $orig_width, $orig_height);

                // Output the resized image
                imagejpeg($resized, null, 80);
                imagedestroy($image);
                imagedestroy($resized);
                exit;
            }
        }

        // If GD is not available or image processing fails, output original
        echo $image_data;
        exit;
    }
}

// Fallback: redirect to default image
header('Location: img/news-300x200-1.jpg');
?>
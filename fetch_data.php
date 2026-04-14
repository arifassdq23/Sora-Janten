<?php
// Daftar sumber data Google Apps Script.
// Tambahkan URL endpoint lain ke array ini jika ingin menggabungkan berita dari banyak sumber.
$apiUrls = [
'https://script.google.com/macros/s/AKfycbwxSv8HmShXP5nng9NTAVgnDgGtfzNCXh8liAgsUWjtTcvRC9KrXpr-ioWLGmultck0fw/exec',
];

// Cache configuration
define('CACHE_DIR', __DIR__ . '/cache/');
define('CACHE_TTL', 300); // 5 minutes cache

// Create cache directory if it doesn't exist
if (!is_dir(CACHE_DIR)) {
    mkdir(CACHE_DIR, 0755, true);
}

// Cache helper functions
function get_cache_key($key) {
    return CACHE_DIR . md5($key) . '.cache';
}

function is_cache_valid($cache_file) {
    return file_exists($cache_file) && (time() - filemtime($cache_file)) < CACHE_TTL;
}

function get_cached_data($key) {
    $cache_file = get_cache_key($key);
    if (is_cache_valid($cache_file)) {
        $data = json_decode(file_get_contents($cache_file), true);
        return $data;
    }
    return null;
}

function set_cached_data($key, $data) {
    $cache_file = get_cache_key($key);
    file_put_contents($cache_file, json_encode($data));
}

function clear_expired_cache() {
    if (!is_dir(CACHE_DIR)) return;

    $files = glob(CACHE_DIR . '*.cache');
    foreach ($files as $file) {
        if (!is_cache_valid($file)) {
            unlink($file);
        }
    }
}

function normalize_google_drive_url($url) {
    $url = trim((string) $url);
    if ($url === '' || !preg_match('#^https?://#i', $url)) {
        return $url;
    }

    $parsed = parse_url($url);
    $host = strtolower($parsed['host'] ?? '');
    $path = $parsed['path'] ?? '';
    parse_str($parsed['query'] ?? '', $query);

    if (strpos($host, 'drive.google.com') !== false) {
        if (preg_match('#^/file/d/([^/]+)#', $path, $m)) {
            return 'https://drive.google.com/uc?export=view&id=' . $m[1];
        }
        if ($path === '/open' && !empty($query['id'])) {
            return 'https://drive.google.com/uc?export=view&id=' . $query['id'];
        }
        if ($path === '/uc' && !empty($query['id'])) {
            return 'https://drive.google.com/uc?export=view&id=' . $query['id'];
        }
        if (preg_match('#^/thumbnail#', $path) && !empty($query['id'])) {
            return 'https://drive.google.com/uc?export=view&id=' . $query['id'];
        }
    }

    if (strpos($host, 'docs.google.com') !== false && $path === '/uc' && !empty($query['id'])) {
        return 'https://drive.google.com/uc?export=view&id=' . $query['id'];
    }

    return $url;
}

function normalize_image_path($image) {
    $image = trim((string) $image);
    if ($image === '') {
        return '';
    }

    // Normalize Google Drive shared links into direct view URLs
    if (preg_match('/^https?:\/\//i', $image) && strpos($image, 'google.com') !== false) {
        $image = normalize_google_drive_url($image);
    }

    // Keep external URL, absolute URL, and already-prefixed local paths.
    if (preg_match('/^(https?:)?\/\//i', $image) || strpos($image, '/') === 0 || preg_match('/^(uploads|img)\//i', $image)) {
        return $image;
    }

    // If image filename exists in uploads, use uploads path.
    if (file_exists(__DIR__ . '/uploads/' . $image)) {
        return 'uploads/' . $image;
    }

    // If image exists as-is relative to project root, keep as-is.
    if (file_exists(__DIR__ . '/' . $image)) {
        return $image;
    }

    // Cloudinary URLs tend to be high‑resolution; we can request a wider copy
    // so that small display elements are sharper on retina screens.
    if (preg_match('#https?://res\.cloudinary\.com/([^/]+)/(image|video)/upload/#i', $image)) {
        // insert width transformation after '/upload/' if missing
        if (!preg_match('#/upload/[^/]+w_#i', $image)) {
            $image = preg_replace('#(/upload/)(.*)#i', '\1w_800/\2', $image);
        }
    }

    // For other external URLs (like from spreadsheets), return as-is
    if (preg_match('/^https?:\/\//i', $image)) {
        return $image;
    }

    // Fallback assumption: filename belongs to uploads folder.
    return 'uploads/' . $image;
}

function normalize_article($article) {
    if (!is_array($article)) {
        return [];
    }

    if (empty($article['image']) && !empty($article['Gambar'])) {
        $article['image'] = $article['Gambar'];
    }

    $article['image'] = normalize_image_path($article['image'] ?? '');
    return $article;
}

// Return a smaller thumbnail version of an image URL when possible.
function thumb_image($image) {
    $u = normalize_image_path($image);
    if (preg_match('#/upload/#i', $u)) {
        // Cloudinary URLs - insert width parameter if not present or make smaller
        if (preg_match('#/upload/[^/]+w_([0-9]+)#i', $u, $m)) {
            // replace existing width with 300 (medium size for thumbnails)
            $u = preg_replace('#/upload/[^/]+w_[0-9]+#i', '/upload/w_300,c_limit,q_80', $u);
        } else {
            $u = preg_replace('#(/upload/)(.*)#i', '\1w_300,c_limit,q_80/\2', $u);
        }
    } elseif (preg_match('#^https?://#i', $u)) {
        // External URLs (like from spreadsheets) - create thumbnail proxy
        // This will help with lazy loading and provide consistent sizing
        return 'thumb_proxy.php?url=' . urlencode($u) . '&size=300';
    }
    return $u;
}

// Return image URLs in different sizes for responsive display
function get_image_srcset($image, $sizes = [150, 300]) {
    $srcset = [];
    $normalized = normalize_image_path($image);

    // Handle Cloudinary URLs
    if (preg_match('#/upload/#i', $normalized)) {
        foreach ($sizes as $size) {
            $sized_url = $normalized;
            if (preg_match('#/upload/[^/]+w_([0-9]+)#i', $sized_url)) {
                $sized_url = preg_replace('#/upload/[^/]+w_[0-9]+#i', '/upload/w_' . $size . ',c_limit,q_80', $sized_url);
            } else {
                $sized_url = preg_replace('#(/upload/)(.*)#i', '\1w_' . $size . ',c_limit,q_80/\2', $sized_url);
            }
            $srcset[] = $sized_url . ' ' . $size . 'w';
        }
    } elseif (preg_match('#^https?://#i', $normalized)) {
        // External URLs (spreadsheet images) - use proxy for different sizes
        foreach ($sizes as $size) {
            $proxy_url = 'thumb_proxy.php?url=' . urlencode($normalized) . '&size=' . $size;
            $srcset[] = $proxy_url . ' ' . $size . 'w';
        }
    }

    return implode(', ', $srcset);
}

// Return image URL optimized for high DPI displays
function get_image_2x($image) {
    $u = normalize_image_path($image);
    if (preg_match('#/upload/#i', $u)) {
        if (preg_match('#/upload/[^/]+w_([0-9]+)#i', $u, $m)) {
            $size = (int)$m[1] * 2;
            $u = preg_replace('#/upload/[^/]+w_[0-9]+#i', '/upload/w_' . $size, $u);
        } else {
            $u = preg_replace('#(/upload/)(.*)#i', '\1w_600/\2', $u);
        }
        // Add quality optimization
        if (!preg_match('#/upload/[^/]+q_#i', $u)) {
            $u = preg_replace('#(/upload/)(.*)#i', '\1q_80/\2', $u);
        }
    } elseif (preg_match('#^https?://#i', $u)) {
        // Use proxy for external URLs including Google Drive to provide a more reliable high-DPI image
        return 'thumb_proxy.php?url=' . urlencode($u) . '&size=600';
    }
    return $u;
}

// Check if image URL is accessible (for debugging)
function is_image_accessible($url) {
    if (empty($url)) return false;

    // For local files, check if they exist
    if (!preg_match('/^https?:\/\//i', $url)) {
        return file_exists(__DIR__ . '/' . $url);
    }

    // For external URLs, we can do a quick HEAD request
    // But for performance, we'll just assume they're accessible
    // In production, you might want to implement proper URL validation
    return true;
}

// Debug function to check image URLs
function debug_image_url($image, $context = '') {
    $normalized = normalize_image_path($image);
    $thumb = thumb_image($image);
    $srcset = get_image_srcset($image, [300, 500]);

    error_log("DEBUG [{$context}]: Original: {$image}, Normalized: {$normalized}, Thumb: {$thumb}, Srcset: {$srcset}");

    return [
        'original' => $image,
        'normalized' => $normalized,
        'thumb' => $thumb,
        'srcset' => $srcset,
        'is_local' => !preg_match('/^https?:\/\//i', $normalized),
        'exists' => is_image_accessible($normalized)
    ];
}

/**
 * Read local data.csv and merge any rows not already present in the
 * given $articles array (matching by slug).
 *
 * The returned array preserves existing order and appends unique CSV
 * rows at the end.
 */
function merge_with_csv(array $articles) {
    $csvFile = __DIR__ . '/data.csv';
    if (!file_exists($csvFile)) {
        return $articles;
    }

    // build a map of slugs already seen
    $seen = [];
    foreach ($articles as $a) {
        if (!empty($a['slug'])) {
            $seen[trim($a['slug'])] = true;
        }
    }

    if (($h = fopen($csvFile, 'r')) !== false) {
        $hdr = fgetcsv($h);
        while (($row = fgetcsv($h)) !== false) {
            if (count($hdr) == count($row)) {
                $article = array_combine($hdr, $row);
                if ($article && !empty($article['Slug'])) {
                    $slug = trim($article['Slug']);
                    if (!isset($seen[$slug])) {
                        $seen[$slug] = true;
                        $articles[] = [
                            'title' => $article['Judul'] ?? '',
                            'slug' => $slug,
                            'author_name' => $article['Username'] ?? '',
                            'author' => $article['Name'] ?? '',
                            'category' => $article['KPH'] ?? '',
                            'date' => $article['Date'] ?? '',
                            'excerpt' => $article['Excerpt'] ?? '',
                            'content' => $article['Isi Berita'] ?? '',
                            'image' => normalize_image_path($article['Gambar'] ?? ''),
                        ];
                    }
                }
            }
        }
        fclose($h);
    }

    return $articles;
}

function fetch_articles_from_api($url) {
    if (!function_exists('curl_init')) {
        return [];
    }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error || !$response || $httpCode != 200) {
        return [];
    }

    $data = json_decode($response, true);

    // response might be wrapped in a "data" key or be a plain array of items
    if (is_array($data)) {
        if (isset($data['data']) && is_array($data['data'])) {
            return $data['data'];
        }
        // numeric-indexed array -> return as-is
        $keys = array_keys($data);
        if ($keys === range(0, count($data) - 1)) {
            return $data;
        }
    }

    return [];
}

function get_articles($force_refresh = false) {
    global $apiUrls;

    // For now, disable caching to avoid issues
    // $cache_key = 'articles_' . md5(implode('', $apiUrls));

    // Try to get from cache first
    // if (!$force_refresh) {
    //     $cached_data = get_cached_data($cache_key);
    //     if ($cached_data !== null) {
    //         return $cached_data;
    //     }
    // }

    // Clear expired cache files periodically
    // if (rand(1, 100) === 1) { // 1% chance to clean up
    //     clear_expired_cache();
    // }

    $start_time = microtime(true);

    // Fetch from all API endpoints
    $articles = [];
    $api_data = [];

    foreach ($apiUrls as $url) {
        $data = fetch_articles_from_api($url);

        // Handle different response formats
        if (is_array($data)) {
            if (isset($data['data']) && is_array($data['data'])) {
                $api_data = array_merge($api_data, $data['data']);
            } elseif (array_keys($data) === range(0, count($data) - 1)) {
                // Numeric indexed array
                $api_data = array_merge($api_data, $data);
            }
        }
    }

    // Process API data
    foreach ($api_data as $item) {
        $articles[] = normalize_article($item);
    }

    // Merge with CSV if we have API data
    if (!empty($articles)) {
        $articles = merge_with_csv($articles);
    } else {
        // Fallback to CSV only
        $articles = merge_with_csv([]);
    }

    $fetch_time = microtime(true) - $start_time;
    error_log("Articles fetched in {$fetch_time}s, total: " . count($articles));

    // Cache the results (disabled for now)
    // set_cached_data($cache_key, $articles);

    return $articles;
}

function recent_articles($count = null) {
    static $articles = null;
    if ($articles === null) {
        $articles = get_articles();
    }
    if ($count === null) {
        return $articles;
    }
    return array_slice($articles, -$count);
}

function public_articles($count = null) {
    static $articles = null;
    if ($articles === null) {
        $articles = get_articles();
        // Show all articles for carousel display (removed skip logic)
    }
    if ($count === null) {
        return $articles;
    }
    return array_slice($articles, -$count);
}

function get_article_by_slug($slug) {
    $articles = recent_articles();
    foreach ($articles as $a) {
        if (!empty($a['slug']) && trim($a['slug']) === $slug) {
            return $a;
        }
    }
    return null;
}

// simple comment handling using CSV file stored in workspace
function get_comments($slug) {
    $file = __DIR__ . '/comments.csv';
    $comments = [];
    if (file_exists($file)) {
        if (($h = fopen($file, 'r')) !== false) {
            $headers = fgetcsv($h);
            while (($row = fgetcsv($h)) !== false) {
                $data = array_combine($headers, $row);
                if ($data && isset($data['slug']) && $data['slug'] === $slug) {
                    $comments[] = $data;
                }
            }
            fclose($h);
        }
    }
    return $comments;
}

function add_comment($slug, $name, $comment) {
    $file = __DIR__ . '/comments.csv';
    $writeHeader = !file_exists($file) || filesize($file) === 0;
    if (($h = fopen($file, 'a')) !== false) {
        if ($writeHeader) {
            fputcsv($h, ['slug','name','comment','date']);
        }
        fputcsv($h, [$slug, $name, $comment, date('Y-m-d H:i:s')]);
        fclose($h);
    }
}

// Get related articles based on category and keywords
function get_related_articles($current_slug, $limit = 5) {
    $current_article = get_article_by_slug($current_slug);
    if (!$current_article) {
        return [];
    }
    
    $all_articles = recent_articles();
    $related = [];
    $current_category = $current_article['category'] ?? '';
    $current_keywords = array_filter(explode(' ', strtolower($current_article['title'])));
    
    foreach ($all_articles as $article) {
        if ($article['slug'] === $current_slug) {
            continue;
        }
        
        $score = 0;
        
        // Same category = 3 points
        if ($article['category'] === $current_category) {
            $score += 3;
        }
        
        // Keyword match = 1 point per keyword match
        $article_keywords = array_filter(explode(' ', strtolower($article['title'])));
        $matches = count(array_intersect($current_keywords, $article_keywords));
        $score += $matches;
        
        // Same author = 2 points
        if ($article['author'] === $current_article['author']) {
            $score += 2;
        }
        
        if ($score > 0) {
            $related[] = [
                'article' => $article,
                'score' => $score
            ];
        }
    }
    
    // Sort by score
    usort($related, function($a, $b) {
        return $b['score'] - $a['score'];
    });
    
    // Extract just the articles and limit
    $result = [];
    foreach ($related as $item) {
        $result[] = $item['article'];
        if (count($result) >= $limit) {
            break;
        }
    }
    
    return $result;
}

?>

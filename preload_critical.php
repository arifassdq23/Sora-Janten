<?php
// Preload critical images for better performance
include 'fetch_data.php';

$articles = public_articles(5); // Get first 5 articles for preloading

$critical_images = [];
foreach ($articles as $article) {
    if (!empty($article['image'])) {
        $thumb = thumb_image($article['image']);
        if (!empty($thumb)) {
            $critical_images[] = $thumb;
        }
    }
}

// Only preload first 3 images to avoid too many requests
$critical_images = array_slice($critical_images, 0, 3);
?>

<!-- Preload critical images for better performance -->
<?php foreach ($critical_images as $image): ?>
<link rel="preload" as="image" href="<?php echo htmlspecialchars($image); ?>" fetchpriority="high">
<?php endforeach; ?>

<!-- Preload lazy loading script -->
<link rel="preload" as="script" href="js/lazyload.js">

<!-- DNS prefetch for external image domains -->
<link rel="dns-prefetch" href="//res.cloudinary.com">
<link rel="dns-prefetch" href="//drive.google.com">
<link rel="dns-prefetch" href="//docs.google.com">
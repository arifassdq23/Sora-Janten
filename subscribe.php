<?php
// subscription handler with confirmation link and AJAX support
require_once __DIR__ . '/subscriptions.php';

function send_confirmation_email($email, $token) {
    $host = $_SERVER['HTTP_HOST'];
    $base = "http://{$host}" . dirname($_SERVER['REQUEST_URI']);
    $confirmLink = $base . "/confirm.php?token=" . urlencode($token);
    $unsubLink = $base . "/unsubscribe.php?token=" . urlencode($token);

    $subject = "Konfirmasi Berlangganan Sora Janten";
    $message = "Halo,\n\n" .
               "Silakan klik tautan berikut untuk mengonfirmasi berlangganan Anda:\n" .
               $confirmLink . "\n\n" .
               "Jika Anda tidak ingin menerima email lagi, klik: " . $unsubLink . "\n\n" .
               "Terima kasih,\nSora Janten";
    $headers = "From: no-reply@{$host}\r\n" .
               "Reply-To: no-reply@{$host}\r\n" .
               "X-Mailer: PHP/" . phpversion();
    // suppress errors if mail is not configured
    @mail($email, $subject, $message, $headers);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
              strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        if ($isAjax) {
            echo json_encode(['success' => false, 'message' => 'Email tidak valid']);
            exit;
        }
        header('Location: index.php?subscribed=0');
        exit;
    }

    $sub = add_or_update_subscriber($email);
    send_confirmation_email($email, $sub['token']);

    if ($isAjax) {
        echo json_encode(['success' => true, 'message' => 'Silakan periksa email Anda untuk mengkonfirmasi.']);
        exit;
    }
    header('Location: index.php?subscribed=1');
    exit;
}

// default redirect
header('Location: index.php');
exit;

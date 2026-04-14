<?php
require_once __DIR__ . '/subscriptions.php';

$token = $_GET['token'] ?? '';
if (!$token) {
    header('Location: index.php?confirmed=0');
    exit;
}

if (confirm_subscriber($token)) {
    header('Location: index.php?confirmed=1');
    exit;
} else {
    header('Location: index.php?confirmed=0');
    exit;
}

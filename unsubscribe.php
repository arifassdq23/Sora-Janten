<?php
require_once __DIR__ . '/subscriptions.php';

$token = $_GET['token'] ?? null;
$email = $_POST['email'] ?? null;

if ($token) {
    if (unsubscribe_by_token($token)) {
        header('Location: index.php?unsub=1');
        exit;
    } else {
        header('Location: index.php?unsub=0');
        exit;
    }
} elseif ($email) {
    if (unsubscribe_by_email($email)) {
        header('Location: index.php?unsub=1');
        exit;
    } else {
        header('Location: index.php?unsub=0');
        exit;
    }
} else {
    // show simple form
    ?>
    <!doctype html>
    <html><head><meta charset="utf-8"><title>Unsubscribe</title></head><body>
    <h3>Berhenti Berlangganan</h3>
    <form method="post">
        <label>Email: <input type="email" name="email" required></label>
        <button type="submit">Unsubscribe</button>
    </form>
    </body></html>
    <?php
    exit;
}


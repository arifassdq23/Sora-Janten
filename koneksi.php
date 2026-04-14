<?php
// koneksi database dinonaktifkan karena sekarang menggunakan API Google Sheet
// jika ingin mengaktifkan kembali, sesuaikan kredensial dan pastikan
// database "portal_berita" sudah dibuat di MySQL/MariaDB.

// start session for login/authentication
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$conn = null;

// WhatsApp contact settings
if (!defined('WHATSAPP_NUMBER')) {
    define('WHATSAPP_NUMBER', '6281234567890');
}
if (!defined('WHATSAPP_MESSAGE')) {
    define('WHATSAPP_MESSAGE', 'Halo, saya butuh bantuan konfirmasi langganan Sora Janten');
}

// helper to read user record from users.csv
function get_user($username) {
    $file = __DIR__ . '/users.csv';
    if (!file_exists($file)) return null;
    if (($h = fopen($file,'r')) !== false) {
        $hdr = fgetcsv($h);
        if (!is_array($hdr) || count($hdr) === 0) {
            fclose($h);
            return null;
        }
        while (($row = fgetcsv($h)) !== false) {
            if (!is_array($row) || count($row) !== count($hdr)) {
                continue;
            }
            $assoc = array_combine($hdr, $row);
            if ($assoc && isset($assoc['username']) && $assoc['username'] === $username) {
                fclose($h);
                return $assoc;
            }
        }
        fclose($h);
    }
    return null;
}
?>

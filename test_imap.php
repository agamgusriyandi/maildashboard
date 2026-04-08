<?php
require_once 'includes/db.php';
require_once 'includes/mail_handler.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

$db = Database::getInstance();
$stmt = $db->prepare("SELECT * FROM mail_settings WHERE user_id = 1");
$stmt->execute();
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$settings) {
    die("Settings kosong.");
}

echo "Mencoba tes koneksi IMAP ke: {$settings['imap_host']}:{$settings['imap_port']} dengan user {$settings['imap_user']}...\n";

// Panggil fungsi fetchMails untuk melihat log error aslinya
$result = MailHandler::fetchEmails($settings);

if (is_array($result)) {
    echo "Koneksi BERHASIL! Ditemukan " . count($result) . " email.\n";
} else {
    echo "GAGAL!\n";
    echo $result . "\n";
}
?>

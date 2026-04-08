<?php
/**
 * Script Pengujian SMTP via CLI atau Web.
 * Cara Penggunaan CLI: php test_smtp.php email_tujuan@contoh.com
 */

require_once 'includes/db.php';
require_once 'includes/mail_handler.php';

// Ambil pengaturan milik user admin (user_id = 1)
$db = Database::getInstance();
$stmt = $db->prepare("SELECT * FROM mail_settings WHERE user_id = 1");
$stmt->execute();
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$settings || empty($settings['smtp_host']) || empty($settings['smtp_user'])) {
    die("❌ Error: Konfigurasi SMTP belum diisi. Silakan login ke Dashboard dan simpan pengaturan SMTP Brevo Anda.\n");
}

// Cek apakah dijalankan di CLI atau Browser
$is_cli = php_sapi_name() === 'cli';
$to = 'email_tujuan@contoh.com';

if ($is_cli) {
    if (isset($argv[1])) {
        $to = $argv[1];
    } else {
        echo "⚠️  Peringatan: Email tujuan tidak disertakan.\n";
        echo "💡 Ketik: php test_smtp.php alamat_email_anda@domain.com\n\n";
    }
} else {
    if (isset($_GET['to'])) {
        $to = $_GET['to'];
    } else {
        die("Tambahkan parameter ?to=email_anda@domain.com di URL untuk mencoba.");
    }
}

$subject = "Pengujian SMTP Relay Brevo dari MailApp";
$body = "<h3>Halo!</h3><p>Jika Anda menerima email ini, berarti integrasi SMTP Relay Brevo dengan aplikasi MailApp Anda telah <strong>berhasil</strong>.</p><p><small>Pesan ini dikirim secara otomatis oleh script test_smtp.php</small></p>";

if ($is_cli) {
    echo "Mencoba mengirim email ke: {$to}...\n";
    echo "Menggunakan SMTP Host: {$settings['smtp_host']}:{$settings['smtp_port']}\n";
    echo "Menggunakan SMTP User: {$settings['smtp_user']}\n";
    echo "--------------------------------------------------\n";
}

$result = MailHandler::sendEmail($settings, $to, $subject, $body);

if ($is_cli) {
    if ($result === true) {
        echo "✅ SUKSES: Email berhasil dikirim ke {$to}!\n";
    } else {
        echo "❌ GAGAL: Terjadi kesalahan saat mengirim email.\n";
        echo "Pesan Error: " . $result . "\n";
    }
} else {
    if ($result === true) {
        echo "✅ SUKSES: Email berhasil dikirim ke {$to}!";
    } else {
        echo "❌ GAGAL: Terjadi kesalahan: " . $result;
    }
}
?>

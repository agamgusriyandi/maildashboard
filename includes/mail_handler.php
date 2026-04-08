<?php
/**
 * Mail Handler untuk SMTP dan IMAP
 * Menggunakan PHPMailer untuk pengiriman dan php-imap/php-imap untuk pembacaan inbox.
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Webklex\PHPIMAP\ClientManager;

require_once __DIR__ . '/../vendor/autoload.php';

class MailHandler {
    
    /**
     * Mengirim email via SMTP Brevo
     */
    public static function sendEmail($settings, $to, $subject, $body) {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $settings['smtp_host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $settings['smtp_user'];
            $mail->Password   = $settings['smtp_pass'];
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = $settings['smtp_port'];

            // Brevo menggunakan ID sebagai SMTP User, jadi kita pakai alamat IMAP untuk antarmuka "Pengirim"
            $from = strpos($settings['smtp_user'], '@smtp-brevo.com') !== false ? $settings['imap_user'] : $settings['smtp_user'];
            $mail->setFrom($from, 'MailApp Admin');
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;

            $mail->send();
            return true;
        } catch (Exception $e) {
            return "Error: {$mail->ErrorInfo}";
        }
    }

    /**
     * Menarik email via IMAP Hestia (dengan pure PHP IMAP, tanpa perlu imap extension)
     */
    public static function fetchEmails($settings) {
        try {
            $cm = new ClientManager();
            $client = $cm->make([
                'host'          => $settings['imap_host'],
                'port'          => $settings['imap_port'],
                'encryption'    => 'ssl',
                'validate_cert' => false,
                'username'      => $settings['imap_user'],
                'password'      => $settings['imap_pass'],
                'protocol'      => 'imap'
            ]);

            $client->connect();
            $folder = $client->getFolder('INBOX');

            // Ambil 10 pesan terbaru, diurutkan secara descending (terbaru di atas)
            $messages = $folder->query()->all()->limit(10, 1)->setFetchFlags(false)->get();

            $emails = [];
            foreach ($messages as $message) {
                // Formatting data dari library webklex/php-imap
                $subject = (string) $message->getSubject();

                $from = $message->getFrom()[0]->mail ?? 'Unknown';
                
                $dateObj = $message->getDate();
                $date = $dateObj ? $dateObj[0]->format('Y-m-d H:i') : '';

                $body = $message->getHTMLBody();
                if (empty(trim($body))) {
                    $body = $message->getTextBody();
                }

                $emails[] = [
                    'id'      => $message->getUid(),
                    'subject' => $subject,
                    'from'    => $from,
                    'date'    => $date,
                    'body'    => $body
                ];
            }
            
            $client->disconnect();
            
            // Urutkan manual array dari yang terbaru
            return array_reverse($emails);
        } catch (\Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }
}
?>

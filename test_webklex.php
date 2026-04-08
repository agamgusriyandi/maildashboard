<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/includes/db.php';
use Webklex\PHPIMAP\ClientManager;

$db = Database::getInstance();
$stmt = $db->prepare("SELECT * FROM mail_settings WHERE user_id = 1");
$stmt->execute();
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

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

// Cara mengambil 10 terbaru tanpa download body semua
$all_messages = $folder->query()->all()->setFetchBody(false)->get();
$total = $all_messages->count();
echo "Total: " . $total . "\n";

// Atau gunakan pagination langsung ke halaman terakhir?
// $paginated = $folder->query()->all()->paginate(10, 'DESC'); // jika ada

// Coba gunakan sorting atau fetch order
// IMAP default sort is ascending UID. To get latest, we need descendant limit.
// Let's simply fetch the last 10 messages from the folder.
$latest_messages = $folder->query()->all()->limit(10, max(1, ceil($total/10)))->get();
// actually limit accepts limit and page. 
// If total=138, limit=10, page=14 (items 131-140)
// Let's try:
$latest = $folder->messages()->all()->limit(10, ceil($total/10))->get();
foreach($latest as $m) {
    echo $m->getUid() . " - " . $m->getSubject() . "\n";
}
?>

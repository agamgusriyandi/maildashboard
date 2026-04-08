<?php
/**
 * Main Dashboard
 * Hub pusat untuk membaca, mengirim, dan mengatur email.
 */
require_once 'includes/db.php';
require_once 'includes/mail_handler.php';

// Proteksi Session
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$db = Database::getInstance();

// Ambil Settings Email
$stmt = $db->prepare("SELECT * FROM mail_settings WHERE user_id = ?");
$stmt->execute([$user_id]);
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle Save Settings via POST AJAX
if (isset($_GET['action']) && $_GET['action'] == 'save_settings' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'user_id' => $user_id,
        'imap_host' => $_POST['imap_host'],
        'imap_port' => (int)$_POST['imap_port'],
        'imap_user' => $_POST['imap_user'],
        'imap_pass' => $_POST['imap_pass'],
        'smtp_host' => $_POST['smtp_host'],
        'smtp_port' => (int)$_POST['smtp_port'],
        'smtp_user' => $_POST['smtp_user'],
        'smtp_pass' => $_POST['smtp_pass'],
    ];

    if ($settings) {
        $sql = "UPDATE mail_settings SET imap_host=:imap_host, imap_port=:imap_port, imap_user=:imap_user, imap_pass=:imap_pass, 
                smtp_host=:smtp_host, smtp_port=:smtp_port, smtp_user=:smtp_user, smtp_pass=:smtp_pass WHERE user_id=:user_id";
    } else {
        $sql = "INSERT INTO mail_settings (user_id, imap_host, imap_port, imap_user, imap_pass, smtp_host, smtp_port, smtp_user, smtp_pass) 
                VALUES (:user_id, :imap_host, :imap_port, :imap_user, :imap_pass, :smtp_host, :smtp_port, :smtp_user, :smtp_pass)";
    }
    
    $stmt = $db->prepare($sql);
    $stmt->execute($data);
    echo json_encode(['status' => 'success']);
    exit;
}

// Handle Fetch Emails via AJAX
if (isset($_GET['action']) && $_GET['action'] == 'fetch_mails') {
    if (!$settings) {
        echo json_encode(['status' => 'error', 'message' => 'Settings belum diatur']);
        exit;
    }
    $mails = MailHandler::fetchEmails($settings);
    echo json_encode(['status' => 'success', 'data' => $mails]);
    exit;
}

// Handle Send Email via POST AJAX
if (isset($_GET['action']) && $_GET['action'] == 'send_mail' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$settings) {
        echo json_encode(['status' => 'error', 'message' => 'Settings belum diatur']);
        exit;
    }
    $to = $_POST['to'];
    $subject = $_POST['subject'];
    $body = $_POST['body'];
    
    $result = MailHandler::sendEmail($settings, $to, $subject, $body);
    if ($result === true) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $result]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | MailApp Premium</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; overflow: hidden; }
        .glass { background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(8px); }
        .active-nav { background: rgba(59, 130, 246, 0.1); border-left: 4px solid #3b82f6; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }
    </style>
</head>
<body class="bg-[#0b1120] text-slate-300 h-screen flex flex-col md:flex-row">
    
    <!-- Sidebar -->
    <aside class="w-full md:w-64 bg-[#0f172a] border-r border-slate-800 flex flex-col">
        <div class="p-6 border-b border-slate-800">
            <h1 class="text-xl font-bold text-white tracking-tight">Mail<span class="text-blue-500">App</span></h1>
        </div>
        <nav class="flex-1 p-4 space-y-1">
            <button onclick="switchTab('inbox')" class="w-full flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-slate-800 transition-all text-sm active-nav" id="nav-inbox">
                <span>📥</span> <span>Inbox</span>
            </button>
            <button onclick="switchTab('compose')" class="w-full flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-slate-800 transition-all text-sm" id="nav-compose">
                <span>✉️</span> <span>Tulis Pesan</span>
            </button>
            <button onclick="switchTab('settings')" class="w-full flex items-center space-x-3 px-4 py-3 rounded-xl hover:bg-slate-800 transition-all text-sm" id="nav-settings">
                <span>⚙️</span> <span>Pengaturan</span>
            </button>
        </nav>
        <div class="p-4 border-t border-slate-800 text-xs text-slate-500">
            Logged in as: <span class="text-blue-400"><?= $_SESSION['username'] ?></span>
            <a href="logout.php" class="block mt-2 text-red-400 hover:underline">Keluar</a>
        </div>
    </aside>

    <!-- Content Area -->
    <main class="flex-1 overflow-hidden flex flex-col bg-[#0b1120]">
        
        <!-- Header / Toolbar -->
        <header class="h-16 border-b border-slate-800 flex items-center justify-between px-8 glass sticky top-0 z-10">
            <h2 id="view-title" class="text-lg font-semibold text-white">Inbox</h2>
            <button onclick="refreshMails()" class="text-slate-400 hover:text-white p-2 rounded-lg bg-slate-800/50 hover:bg-slate-800 transition-all">
                🔄 Segarkan
            </button>
        </header>

        <!-- Dynamic Views -->
        <div id="view-inbox" class="flex-1 overflow-y-auto p-4 md:p-8">
            <div id="mail-list" class="space-y-3">
                <div class="animate-pulse flex space-x-4 p-8">
                    <div class="flex-1 space-y-6 py-1">
                        <div class="h-2 bg-slate-800 rounded"></div>
                        <div class="space-y-3">
                            <div class="grid grid-cols-3 gap-4">
                                <div class="h-2 bg-slate-800 rounded col-span-2"></div>
                                <div class="h-2 bg-slate-800 rounded col-span-1"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="view-read" class="hidden flex-1 p-8 overflow-y-auto">
            <div class="glass max-w-4xl mx-auto p-8 rounded-3xl">
                <button onclick="switchTab('inbox')" class="text-slate-400 hover:text-white mb-6 transition-all text-sm">← Kembali ke Inbox</button>
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                    <div>
                        <h3 id="read-subject" class="text-2xl font-bold text-white mb-1"></h3>
                        <p class="text-sm text-slate-400">Dari: <span id="read-from" class="text-blue-400 font-semibold"></span></p>
                    </div>
                    <span id="read-date" class="text-xs font-mono text-slate-500 bg-slate-800/50 px-3 py-1 rounded-full"></span>
                </div>
                <div class="flex gap-3 mb-6 border-b border-slate-700/50 pb-6">
                    <button id="btn-reply" class="bg-blue-600 hover:bg-blue-500 text-white px-5 py-2 rounded-xl text-sm font-semibold transition-all shadow-lg shadow-blue-500/20">↩ Balas Pesan</button>
                </div>
                <div id="read-body" class="bg-slate-900/50 p-6 rounded-2xl text-slate-300 prose prose-invert max-w-none overflow-x-auto text-sm">
                </div>
            </div>
        </div>

        <div id="view-compose" class="hidden flex-1 p-8 overflow-y-auto">
            <div class="glass max-w-2xl mx-auto p-8 rounded-3xl">
                <h3 class="text-xl font-bold text-white mb-6">Tulis Email Baru</h3>
                <form id="compose-form" class="space-y-4">
                    <input type="email" name="to" placeholder="Kepada" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500/50 outline-none">
                    <input type="text" name="subject" placeholder="Subjek" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500/50 outline-none">
                    <textarea name="body" placeholder="Isi pesan..." rows="10" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500/50 outline-none"></textarea>
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-500 text-white font-bold py-3 rounded-xl transition-all">Kirim Email</button>
                </form>
            </div>
        </div>

        <div id="view-settings" class="hidden flex-1 p-8 overflow-y-auto">
            <div class="glass max-w-2xl mx-auto p-8 rounded-3xl">
                <h3 class="text-xl font-bold text-white mb-6">Pengaturan Mail Server</h3>
                <form id="settings-form" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-4">
                            <h4 class="text-sm font-bold text-slate-500 uppercase tracking-widest">IMAP (Inbox)</h4>
                            <input type="text" name="imap_host" value="<?= $settings['imap_host'] ?? '' ?>" placeholder="IMAP Host" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2 outline-none">
                            <input type="number" name="imap_port" value="<?= $settings['imap_port'] ?? '993' ?>" placeholder="IMAP Port" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2 outline-none">
                            <input type="text" name="imap_user" value="<?= $settings['imap_user'] ?? '' ?>" placeholder="IMAP User" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2 outline-none">
                            <input type="password" name="imap_pass" value="<?= $settings['imap_pass'] ?? '' ?>" placeholder="IMAP Pass" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2 outline-none">
                        </div>
                        <div class="space-y-4">
                            <h4 class="text-sm font-bold text-slate-500 uppercase tracking-widest">SMTP (Brevo)</h4>
                            <input type="text" name="smtp_host" value="<?= $settings['smtp_host'] ?? '' ?>" placeholder="SMTP Host" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2 outline-none">
                            <input type="number" name="smtp_port" value="<?= $settings['smtp_port'] ?? '465' ?>" placeholder="SMTP Port" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2 outline-none">
                            <input type="text" name="smtp_user" value="<?= $settings['smtp_user'] ?? '' ?>" placeholder="SMTP User" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2 outline-none">
                            <input type="password" name="smtp_pass" value="<?= $settings['smtp_pass'] ?? '' ?>" placeholder="SMTP Pass" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2 outline-none">
                        </div>
                    </div>
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-500 text-white font-bold py-3 rounded-xl transition-all">Simpan Konfigurasi</button>
                </form>

                <div class="mt-8 pt-8 border-t border-slate-800">
                    <h4 class="text-sm font-bold text-slate-500 uppercase tracking-widest mb-4">Uji Coba Pengiriman SMTP</h4>
                    <div class="flex flex-col md:flex-row gap-4">
                        <input type="email" id="test_email_to" placeholder="Masukkan alamat email pengujian..." class="flex-1 bg-slate-900 border border-slate-700 rounded-xl px-4 py-2 outline-none">
                        <button type="button" onclick="testSMTP()" class="bg-emerald-600 hover:bg-emerald-500 text-white font-bold py-2 px-6 rounded-xl transition-all">Test Kirim</button>
                    </div>
                    <div id="test_smtp_result" class="mt-4 text-sm"></div>
                </div>
            </div>
        </div>
    </main>

    <script>
        let currentMails = []; // State untuk menampung email yang di-fetch

        function switchTab(tab) {
            ['inbox', 'compose', 'settings', 'read'].forEach(t => {
                const el = document.getElementById('view-' + t);
                if (el) el.classList.add('hidden');
                const nav = document.getElementById('nav-' + t);
                if (nav) nav.classList.remove('active-nav');
            });
            document.getElementById('view-' + tab).classList.remove('hidden');
            const targetNav = document.getElementById('nav-' + tab);
            if (targetNav) targetNav.classList.add('active-nav');
            document.getElementById('view-title').innerText = tab.charAt(0).toUpperCase() + tab.slice(1);
            if(tab === 'inbox') refreshMails();
        }

        function openEmail(index) {
            const mail = currentMails[index];
            document.getElementById('read-subject').innerText = mail.subject || '(Tanpa Subjek)';
            document.getElementById('read-from').innerText = mail.from;
            document.getElementById('read-date').innerText = mail.date;
            
            // Set konten HTML ke dalam div
            document.getElementById('read-body').innerHTML = mail.body;

            // Setup tombol balas (Reply)
            document.getElementById('btn-reply').onclick = () => {
                switchTab('compose');
                document.querySelector('input[name="to"]').value = mail.from;
                document.querySelector('input[name="subject"]').value = mail.subject.startsWith('Re:') ? mail.subject : 'Re: ' + mail.subject;
                document.querySelector('textarea[name="body"]').value = '\n\n\n--- Pesan Asli dari ' + mail.from + ' ---\n\n' + mail.body.replace(/<style[^>]*>.*<\/style>/gm, '').replace(/<[^>]*>?/gm, '');
            };

            switchTab('read');
        }

        async function refreshMails() {
            const list = document.getElementById('mail-list');
            list.innerHTML = `<div class="p-8 text-center text-slate-500 italic">Mencoba menarik email baru...</div>`;
            
            try {
                const res = await fetch('index.php?action=fetch_mails');
                const result = await res.json();
                
                if (result.status === 'success') {
                    currentMails = result.data; // Simpan data di state
                    if (currentMails.length === 0) {
                        list.innerHTML = '<div class="p-12 text-center text-slate-500">Inbox kosong. Tidak ada email ditemukan.</div>';
                        return;
                    }
                    list.innerHTML = currentMails.map((m, index) => `
                        <div onclick="openEmail(${index})" class="glass p-5 rounded-2xl hover:bg-slate-800/50 transition-all cursor-pointer border border-transparent hover:border-blue-500/30">
                            <div class="flex justify-between items-start mb-2">
                                <span class="font-bold text-white">${m.from}</span>
                                <span class="text-xs text-slate-500">${m.date}</span>
                            </div>
                            <h4 class="text-sm font-semibold text-blue-400 mb-1">${m.subject || '(Tanpa Subjek)'}</h4>
                            <p class="text-xs text-slate-500 line-clamp-1">${m.body.replace(/<style[^>]*>.*<\/style>/gm, '').replace(/<[^>]*>?/gm, '')}</p>
                        </div>
                    `).join('');
                } else {
                    list.innerHTML = `<div class="p-8 text-red-400 text-center text-sm">${result.message}</div>`;
                }
            } catch (err) {
                list.innerHTML = `<div class="p-8 text-red-500 text-center">Gagal terhubung ke server.</div>`;
            }
        }

        document.getElementById('settings-form').onsubmit = async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const res = await fetch('index.php?action=save_settings', { method: 'POST', body: formData });
            const result = await res.json();
            if(result.status === 'success') alert('Pengaturan disimpan!');
            else alert('Gagal: ' + result.message);
        };

        document.getElementById('compose-form').onsubmit = async (e) => {
            e.preventDefault();
            const btn = e.target.querySelector('button');
            btn.disabled = true; btn.innerText = 'Mengirim...';
            const formData = new FormData(e.target);
            const res = await fetch('index.php?action=send_mail', { method: 'POST', body: formData });
            const result = await res.json();
            btn.disabled = false; btn.innerText = 'Kirim Email';
            if(result.status === 'success') {
                alert('Email berhasil dikirim!');
                e.target.reset();
                switchTab('inbox');
            } else alert('Gagal: ' + result.message);
        };

        async function testSMTP() {
            const to = document.getElementById('test_email_to').value;
            const resultDiv = document.getElementById('test_smtp_result');
            if(!to) {
                alert("Silakan masukkan email tujuan"); return;
            }
            
            resultDiv.innerHTML = '<span class="text-yellow-400">⏳ Mengirim test email... pastikan konfigurasi sudah disimpan.</span>';
            
            const formData = new FormData();
            formData.append('to', to);
            formData.append('subject', 'Test Koneksi SMTP Brevo');
            formData.append('body', '<h3>Berhasil!</h3><p>Jika Anda melihat pesan ini, koneksi SMTP Brevo Anda berfungsi dengan baik.</p><p><small>Dikirim dari Pengaturan MailApp.</small></p>');
            
            try {
                const res = await fetch('index.php?action=send_mail', { method: 'POST', body: formData });
                const result = await res.json();
                if(result.status === 'success') {
                    resultDiv.innerHTML = '<span class="text-emerald-400">✅ Email sukses terkirim ke ' + to + '</span>';
                } else {
                    resultDiv.innerHTML = '<span class="text-red-400">❌ Gagal: ' + result.message + '</span>';
                }
            } catch(err) {
                resultDiv.innerHTML = '<span class="text-red-500">❌ Koneksi gagal, server error.</span>';
            }
        }

        // Initial Load
        refreshMails();
    </script>
</body>
</html>

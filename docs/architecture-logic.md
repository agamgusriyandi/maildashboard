# Agnostic Architectural Logic: Dynamic Mail Dashboard

Dokumen ini menjelaskan logika murni sistem Mail Dashboard agar dapat diimplementasikan ke bahasa pemrograman apa pun (Node.js, Python, Go, dll) dengan prinsip **Anti-Hardcode**.

## 1. Prinsip Konfigurasi Dinamis (Dynamic Config)
**Masalah**: Hardcoding kredensial (SMTP/IMAP) ke file `.php` atau `.env` menyulitkan pengguna non-teknis dan tidak fleksibel.
**Solusi**: Gunakan Database sebagai storage konfigurasi utama.

### Alur Kerja:
1. **Bootstrapping**: Aplikasi mengecek tabel `mail_settings` saat startup.
2. **Context Injection**:
   - Jika ada pengaturan: Masukkan kredensial ke Mail Logic.
   - Jika kosong: Alihkan user ke UI Pengaturan (Settings UI).

## 2. Abstraksi Pengiriman (SMTP Relay Pattern)
Logika pengiriman email harus bersifat "Relay-Ready", memisahkan antara *Message Construction* (isi pesan) dan *Transport Layer* (Relay Service).

**Workflow Agnostik**:
1. Terima data (To, Subject, Body) dari UI.
2. Tarik kredensial SMTP (Host, Port, User, Pass) dari Database.
3. **Sender Override (Deteksi Cerdas)**: Jika SMTP User berupa format ID Sistem (seperti standard API Brevo `...*@smtp-brevo.com*`), timpa variabel `From:` menggunakan alamat email yang terverifikasi (contoh dari `IMAP User`). Hal ini untuk menghindari penolakan Email Provider.
4. Inisialisasi Transport client (PHPMailer / Nodemailer).
5. Gunakan `SMTP_AUTH` dan `SSL/TLS` sesuai port yang dinamis.
6. Kembalikan status (Status: Success/Fail) ke UI via JSON/AJAX.

## 3. Protokol Penarikan (IMAP Fetch Pattern)
Karena penarikan email bisa memakan waktu, gunakan pola **Fetch-on-Demand** atau **Background Workers**.

**Workflow Agnostik**:
1. Request dari Dashboard UI (AJAX).
2. **Pure Socket Implementation (Server Agnostic)**: Hindari penggunaan *library* yang mengikat pada *module* server OS (seperti native `ext-imap` di PHP). Gunakan *library* yang bekerja murni menggunakan Raw TCP Sockets agar aplikasi langsung jalan di OS atau Panel apa pun tanpa masalah environment.
3. Bangun koneksi IMAP string.
3. Ambil daftar UID (Unique ID) dari server email.
4. Lakukan **Limiting** (ambil $X$ email terbaru saja untuk efisiensi).
5. Parse struktur email (HTML/Plain/Attachments).
6. Kembalikan array data yang sudah diformat ke UI.

## 4. Keuntungan Model Ini
- **Portabilitas**: Logika ini identik bisa ditulis di PHP (PDO), Node.js (Sequelize/ImapFlow), atau Python (SQLAlchemy/Imaplib).
- **Scalability**: Mengubah relay (misal dari Brevo ke AWS SES) hanya perlu mengubah satu baris data di database, bukan di baris kode.
- **Security**: Kredensial tidak tersimpan di version control (git).

---
*Created for: reference-logic-pattern*

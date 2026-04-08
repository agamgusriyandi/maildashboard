# MailApp Premium Dashboard

Aplikasi Dashboard Email berbasis PHP untuk mengelola email menggunakan SMTP Relay Brevo dan penarikan IMAP proyek dibuat untuk bahan pembelajaran agar mengerti fungsi dan alur kerja aplikasi email.

## 📌 Daftar Isi
- [Fitur Utama](#-fitur-utama)
- [Role & Alur Sistem](#-role--alur-sistem)
- [Arsitektur Agnostik](#-arsitektur-agnostik)
- [Tech Stack](#-tech-stack)
- [Quick Start](#-quick-start)
- [Struktur Modul](#-struktur-modul)
- [Akun Default](#-akun-default)

---

## ✨ Fitur Utama
- **📤 Pengiriman Email**: Integrasi SMTP Relay (Brevo) untuk pengiriman cepat dan reliabel.
- **📥 Penarikan Email**: Antarmuka IMAP untuk membaca 10 email terbaru secara real-time via AJAX.
- **🔒 Secure Login**: Autentikasi dengan password hashing (Bcrypt).
- **🎨 Modern UI**: Desain Dark Mode & Glassmorphism menggunakan Tailwind CSS.
- **⚙️ Anti-Hardcode Pattern**: Seluruh kredensial email dikelola secara dinamis melalui UI Dashboard tanpa memodifikasi file konfigurasi atau `.env`.

---

## 🔄 Role & Alur Sistem

### Arsitektur Pengiriman
```mermaid
graph LR
    User[User Dashboard] -->|Compose| PHP[mail_handler.php]
    PHP -->|SMTP Auth| Brevo[Brevo SMTP Relay]
    Brevo -->|Relay| ExtServer[Recipient Server]
```

---

## 🏛️ Arsitektur Agnostik
Proyek ini dirancang sebagai **Master Blueprint** untuk implementasi fitur email di bahasa lain. Kami menerapkan pola pemisahan antara logika aplikasi dan data kredensial untuk menghindari *hardcoding*.

> [!TIP]
> Baca selengkapnya tentang logika murni sistem ini di:  
> **[Dokumentasi Arsitektur Logika (Language Agnostic)](file:///www/wwwroot/smailwf.warungforzashop.com/docs/architecture-logic.md)**

---

## 🛠️ Tech Stack
| Komponen | Teknologi |
| :--- | :--- |
| **Frontend** | Tailwind CSS (CDN), Vanilla JS (Fetch API) |
| **Backend** | PHP 8.5 Native |
| **Database** | MySQL (PDO) |
| **Libraries** | PHPMailer, php-imap/php-imap |
| **Fonts** | Inter (Google Fonts) |

---

## 🚀 Quick Start

### 1. Persiapan Database
Pastikan database MySQL bernama `hapuswf` sudah ada, lalu jalankan query di `config.php`.

### 2. Instalasi Dependensi
Jalankan perintah berikut di root direktori:
```bash
composer install
```

### 3. Konfigurasi
Akses aplikasi melalui browser, login, lalu masuk ke menu **Pengaturan** untuk mengisi kredensial IMAP dan SMTP Anda.

---

## 📂 Struktur Modul
```text
.
├── assets/             # Asset CSS & JS
├── docs/               # Dokumentasi sistem & log
├── includes/           # Logika backend (DB, Auth, Mail)
├── vendor/             # Dependensi Composer
├── config.php          # Konfigurasi utama database
├── index.php           # Dashboard utama
└── login.php           # Halaman Login
```

---



---
*Agam Gusriyandi, S.T. | aplikasidagang.co.id*

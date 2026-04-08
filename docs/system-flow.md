# System Flow & Logic

Dokumentasi alur kerja aplikasi Mail Web Sederhana.

## 1. Arsitektur Umum
Aplikasi menggunakan PHP Native dengan integrasi:
- **IMAP**: Untuk menarik data email dari HestiaCP Server.
- **SMTP Relay (Brevo)**: Untuk pengiriman email.
- **MySQL**: Penyimpanan konfigurasi dan data pengguna (**Dynamic Configuration Pattern**).

> [!NOTE]
> Logika mendalam tentang arsitektur ini dapat dibaca di [architecture-logic.md](file:///www/wwwroot/smailwf.warungforzashop.com/docs/architecture-logic.md).

## 2. Alur Pengiriman Email (SMTP Relay)
```mermaid
graph TD
    A[Compose UI] --> B[PHP Logic]
    B --> C[Fetch SMTP Credentials from DB]
    C --> C2[Sender Override: Pakai IMAP Email Jika SMTP Username ID]
    C2 --> D[SMTP Brevo Relay via PHPMailer / Nodemailer]
    D --> E[Recipient Inbox]
```

## 3. Alur Penarikan Email (IMAP Terbaru)
```mermaid
graph TD
    A[Dashboard UI] --> B[Pure TCP Socket IMAP Connection]
    B --> C[Hitung Total Email di Server]
    C --> D[Hitung Pagination untuk Halaman Terakhir]
    D --> E[Fetch 10 Email Terbaru via webklex/php-imap]
    E --> F[Reverse Array untuk Tampilan Terbaru di Atas]
    F --> G[Display to UI]
```

---
*Last updated: 2026-04-08*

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

## 3. Alur Penarikan Email (IMAP)
```mermaid
graph TD
    A[Dashboard UI] --> B[Pure TCP Socket IMAP Connection]
    B --> C[Fetch Email Metadata via webklex/php-imap]
    C --> D[Cache to Local State/DB]
    D --> E[Display to UI]
```

---
*Last updated: 2026-04-08*

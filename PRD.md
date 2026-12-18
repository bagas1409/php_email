# Product Requirements Document (PRD)
## Web Email Receiver & Inbox Manager (`payloads.web.id`) — PHP Native + PostgreSQL

---

## 1. Ringkasan Proyek
Aplikasi web berbasis **PHP Native** dan **PostgreSQL** yang memungkinkan pengguna mendaftar, login, membuat/mengelola alamat email dengan domain `@payloads.web.id`, serta membaca email yang masuk secara langsung melalui dashboard.

Email masuk ditangkap oleh **Cloudflare Email Routing + Email Worker** (tanpa perlu membuka port SMTP `25` di server), lalu diteruskan melalui **HTTPS Webhook** ke aplikasi PHP ini untuk disimpan di PostgreSQL.

---

## 2. Tech Stack
- **Backend:** PHP Native (PHP 8.1+ dengan ekstensi `pdo_pgsql`, `json`, `mbstring`)
- **Database:** PostgreSQL
- **Frontend:** HTML5, Tailwind CSS v4 (CLI), Vanilla JavaScript (`fetch` API untuk refresh inbox)
- **Email Ingestion:** Cloudflare Email Routing + Cloudflare Email Worker (`postal-mime`)

---

## 3. Struktur Folder (`d:\codingan\email\php_email\`)

```text
php_email/
├── PRD.md                      # Dokumen PRD ini
├── package.json                # Konfigurasi npm & script build Tailwind CSS v4 CLI
├── .env.example                # Contoh konfigurasi environment (DB, Webhook Secret)
├── .gitignore                  # Abaikan .env, node_modules, dan file sensitif
│
├── config/
│   └── database.php            # Koneksi PDO ke PostgreSQL & load env
│
├── includes/
│   ├── auth.php                # Helper cek login, session, CSRF token
│   ├── functions.php           # Helper sanitasi HTML, format tanggal, response JSON
│   ├── header.php              # Template header & navbar/sidebar dashboard
│   └── footer.php              # Template footer & script JS umum
│
├── database/
│   └── schema.sql              # Script SQL pembuatan tabel PostgreSQL
│
├── public/                     # Document Root (arah web server / Nginx ke folder ini)
│   ├── index.php               # Redirect ke dashboard (jika login) atau login
│   ├── register.php            # Halaman & proses registrasi user
│   ├── login.php               # Halaman & proses login user
│   ├── logout.php              # Proses logout & hapus session
│   ├── dashboard.php           # Halaman utama dashboard (ringkasan statistik)
│   ├── emails.php              # Menu Email: buat/kelola alamat @payloads.web.id
│   ├── inbox.php               # Halaman daftar & baca isi email masuk
│   │
│   ├── api/
│   │   ├── webhook_email.php   # Endpoint penerima email dari Cloudflare Worker
│   │   ├── get_messages.php    # API JSON untuk auto-refresh daftar email masuk
│   │   └── read_message.php    # API JSON untuk ambil detail email & tandai terbaca
│   │
│   └── assets/
│       ├── css/
│       │   ├── input.css       # Entry point & konfigurasi Tailwind CSS v4 (@import, @source, @theme)
│       │   └── style.css       # Hasil compile Tailwind CSS (di-load di browser)
│       └── js/
│           └── app.js          # Logika copy alamat, auto-refresh inbox, modal baca email
│
└── worker/                     # Kode untuk di-deploy ke Cloudflare Email Worker
    ├── email-worker.js         # Script Worker penerima & penerus email ke webhook PHP
    └── package.json            # Dependency postal-mime untuk Cloudflare Worker
```

---

## 4. Fitur & Alur Pengguna

### A. Autentikasi
1. **Registrasi (`/register.php`)**
   - Input: Username, Password, Konfirmasi Password.
   - Validasi: Username unik (alfanumerik, 3–30 karakter), password minimal 6 karakter.
   - Password disimpan menggunakan `password_hash(..., PASSWORD_DEFAULT)`.
2. **Login (`/login.php`)**
   - Input: Username & Password.
   - Verifikasi via `password_verify()`, regenerasi session ID (`session_regenerate_id(true)`), lalu arahkan ke `/dashboard.php`.
3. **Logout (`/logout.php`)**
   - Menghapus session dan redirect ke `/login.php`.

### B. Dashboard (`/dashboard.php`)
- Menampilkan ringkasan akun user yang sedang login:
  - Total alamat email (`@payloads.web.id`) yang dimiliki.
  - Total seluruh email masuk.
  - Total email yang belum dibaca (*unread*).
- Pintasan cepat menuju menu **Email** dan **Inbox Terbaru**.

### C. Menu Email (`/emails.php`)
- **Buat Alamat Email Baru:**
  - User dapat mengetik prefix kustom (misal: `toko1` → `toko1@payloads.web.id`) atau klik tombol **Generate Acak**.
  - Sistem mengecek keunikan alamat di database sebelum menyimpan.
- **Daftar Alamat Email Milik User:**
  - Menampilkan daftar alamat `@payloads.web.id` milik user tersebut.
  - Tombol **Copy** alamat email, tombol **Buka Inbox**, dan tombol **Hapus Alamat** (menghapus alamat beserta pesannya).

### D. Lihat Email Masuk / Inbox (`/inbox.php`)
- Menampilkan daftar email yang masuk (bisa filter per alamat email atau semua alamat milik user):
  - Kolom: Status (Baru/Sudah Dibaca), Pengirim (`from_name` / `from_address`), Tujuan (`to_address`), Subjek, Waktu Masuk.
- **Baca Detail Email:**
  - Klik email untuk membuka isi pesan.
  - Menampilkan header (Dari, Kepada, Subjek, Tanggal) dan isi pesan (HTML dirender aman di dalam `<iframe sandbox>` atau fallback `body_text`).
  - Otomatis mengubah status `is_read = true` saat dibuka.
- **Auto-Refresh & Hapus:**
  - Tombol refresh manual + auto-polling tiap 10–15 detik via `api/get_messages.php`.
  - Tombol hapus pesan tertentu.

### E. Penerima Email Masuk (`/api/webhook_email.php` + Cloudflare Worker)
1. Email dikirim ke `contoh@payloads.web.id`.
2. **Cloudflare Email Worker** menangkap email, mem-parse pengirim, tujuan, subjek, `body_text`, dan `body_html` menggunakan `postal-mime`.
3. Worker mengirim HTTP `POST` JSON ke `https://<domain-web>/api/webhook_email.php` dengan header `X-Webhook-Secret`.
4. `webhook_email.php` memvalidasi secret token, mencari `to_address` di tabel `mailboxes`, dan jika cocok, menyimpan email ke tabel `messages`.

---

## 5. Desain Database (PostgreSQL — `database/schema.sql`)

1. **Tabel `users`**
   - `id` (`SERIAL PRIMARY KEY`)
   - `username` (`VARCHAR(50) UNIQUE NOT NULL`)
   - `password_hash` (`VARCHAR(255) NOT NULL`)
   - `created_at` (`TIMESTAMP DEFAULT CURRENT_TIMESTAMP`)

2. **Tabel `mailboxes`**
   - `id` (`SERIAL PRIMARY KEY`)
   - `user_id` (`INTEGER REFERENCES users(id) ON DELETE CASCADE`)
   - `address` (`VARCHAR(150) UNIQUE NOT NULL`) — contoh: `budi@payloads.web.id`
   - `created_at` (`TIMESTAMP DEFAULT CURRENT_TIMESTAMP`)

3. **Tabel `messages`**
   - `id` (`SERIAL PRIMARY KEY`)
   - `mailbox_id` (`INTEGER REFERENCES mailboxes(id) ON DELETE CASCADE`)
   - `from_address` (`VARCHAR(255) NOT NULL`)
   - `from_name` (`VARCHAR(255)`)
   - `to_address` (`VARCHAR(255) NOT NULL`)
   - `subject` (`TEXT`)
   - `body_text` (`TEXT`)
   - `body_html` (`TEXT`)
   - `is_read` (`BOOLEAN DEFAULT FALSE`)
   - `received_at` (`TIMESTAMP DEFAULT CURRENT_TIMESTAMP`)

---

## 6. Standar Keamanan
- **Anti SQL Injection:** Seluruh query menggunakan PDO Prepared Statements.
- **Anti XSS:** Output teks di-escape dengan `htmlspecialchars()`; konten HTML email di-render di dalam `<iframe sandbox="">` agar script berbahaya di email tidak dapat mengeksekusi JS di halaman dashboard.
- **Proteksi CSRF:** Setiap form POST (register, login, buat/hapus email) wajib menyertakan CSRF token.
- **Otorisasi Kepemilikan:** User hanya dapat melihat/menghapus `mailboxes` dan `messages` miliknya sendiri (`WHERE user_id = ?`).
- **Validasi Webhook:** `webhook_email.php` wajib menolak request tanpa header `X-Webhook-Secret` yang sesuai.

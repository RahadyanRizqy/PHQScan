# PHQScan — Project Blueprint & Architecture Reference

> **Purpose**: Dokumen cetak biru teknis lengkap untuk **PHQScan (Pelita Hati QR Scan)** — sistem antrean digital **konsultasi wali murid dengan guru terkait** di **Pelita Hati School** berbasis pemindaian **QR Code per kelas (1A–6B)** **tanpa login dan tanpa input nama wali/siswa**, menggunakan **Browser Storage Token (`device_token` UUID v4)**.

---

## 1. Gambaran Umum Proyek

- **Nama Aplikasi**: `PHQScan` (Pelita Hati QR Scan)
- **Domain**: Sistem antrean digital konsultasi wali murid dengan guru kelas untuk **Pelita Hati School** berbasis validasi **QR Code per kelas (`1A`–`6B`)**.
- **Perbedaan Utama dari PHQrueue**:
  - **Tanpa Login & Tanpa Registrasi Wali Murid**: Tidak ada tabel `parents`, tidak ada guard `parent`, dan tidak ada formulir pendaftaran/login untuk wali murid.
  - **Tanpa Input Nama Wali/Siswa**: Field `parent_name` dan `child_name` dihilangkan sepenuhnya dari form scan, kartu antrean (HTML & PNG), serta tabel database.
  - **Identifikasi Perangkat via Browser Storage Token (`device_token` UUID v4)**: Disimpan di `localStorage` dengan sinkronisasi fallback di `IndexedDB` dan cookie non-session (`phqscan_device_token`).
  - **Scan Ulang = Antrean Sebelumnya Hangus (`forfeited`)**: Jika perangkat dengan `device_token` yang sama sudah memiliki antrean aktif (`waiting`/`called`) lalu melakukan scan ulang (di kelas sama maupun kelas berbeda), antrean lama otomatis menjadi `forfeited` (slot lama tidak dikembalikan/mundur) dan nomor baru langsung diterbitkan.
  - **Tanpa Mekanisme Recover**: Jika browser dibersihkan atau memakai perangkat/browser berbeda, terbentuk `device_token` baru yang diperlakukan sebagai perangkat baru dan menerima slot antrean berikutnya.
- **Bahasa UI**: Bahasa Indonesia (dengan label formal Bahasa Inggris pada kartu antrean PNG & poster QR: `Pelita Hati School`, `Queue Card`, `CLASS – {nama_kelas}`).
- **Zona Waktu Tampilan**: `Asia/Jakarta` (WIB).
- **Aktor Sistem**:
  1. **Wali Murid (Publik, Tanpa Login)**: Membuka web app `PHQScan`, memindai QR Code yang tertempel di kelas/ruang guru terkait, langsung menerima & dapat mengunduh tiket **Queue Card PNG** 2 digit (`01`, `02`, dst.), serta melihat kembali kartu aktifnya saat membuka ulang halaman selama `device_token` masih tersimpan.
  2. **Admin / Guru (`admin` guard)**: Login ke `/admin` untuk memantau antrean masuk per kelas (`1A`–`6B`), memanggil (`called`), menyelesaikan (`completed`), menghanguskan (`forfeited`), mereset antrean harian/sesi konsultasi, mengatur status layanan publik (`ON`/`OFF`), serta mengunduh/mencetak QR Code berlogo untuk tiap kelas.

---

## 2. Stack Teknologi & Dependensi

### Backend
- **PHP**: `^8.3`
- **Framework**: `laravel/framework: ^13.17`
- **QR Code**: `chillerlan/php-qrcode: ^6.0` (`QRGdImagePNG` + `EccLevel::H`)
- **Ekstensi PHP Wajib**: `gd` (FreeType + PNG), `pdo_mysql` (atau `pdo_sqlite`), `mbstring`, `intl`
- **Dev & Testing**: `phpunit/phpunit: ^12.5.12`, `laravel/pint: ^1.27`

### Frontend (100% Ter-bundle Lokal, Tanpa CDN Eksternal)
- **Templating**: Laravel Blade
- **CSS**: Tailwind CSS v4 (`tailwindcss: ^4.0.0`, `@tailwindcss/vite: ^4.0.0`)
- **Bundler & Runtime**: Vite v8 (`vite: ^8.0.0`, `laravel-vite-plugin: ^3.1`), Bun
- **Font Lokal**: `Instrument Sans` (weight `400, 500, 600`) via `laravel-vite-plugin/fonts`
- **QR Scanner Client-Side**: `html5-qrcode: ^2.3.8`

### Database & Lingkungan Laragon
- **Database Utama**: MySQL 8 / Laragon (`phqscan` untuk aplikasi, `phqscan_test` untuk pengujian otomatis)
- **Alternatif Ringan**: SQLite (`database/database.sqlite`, contoh konfigurasi tersedia di `.env.example`)

---

## 3. Struktur Direktori & Peta File

```text
PHQScan/
├── app/
│   ├── Enums/
│   │   └── QueueStatus.php                     # Enum status: waiting, called, completed, forfeited
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── PublicQueueController.php       # Portal publik tanpa login, current, scan, PNG stream/download
│   │   │   └── Admin/
│   │   │       ├── AdminAuthController.php     # Login & logout guard admin
│   │   │       ├── AdminDashboardController.php# Statistik status, rekap kelas 1A-6B, 3D toggle ON/OFF
│   │   │       ├── AdminClassController.php    # CRUD kelas, regenerate class_code, download/print QR
│   │   │       └── AdminQueueController.php    # Pantau/filter antrean, ubah status, reset sesi, PNG
│   │   └── Middleware/
│   │       └── EnsureServiceEnabled.php        # Kill-switch layanan publik -> /off (HTTP 503 untuk JSON)
│   ├── Models/
│   │   ├── Admin.php                           # Authenticatable (tabel admins)
│   │   ├── AppSetting.php                      # Key-value settings (tabel app_settings)
│   │   ├── Queue.php                           # Nomor antrean, device_token, status, timestamps
│   │   └── SchoolClass.php                     # Data kelas & generator class_code (tabel classes)
│   └── Services/
│       ├── ServiceStatusService.php            # Status ON/OFF layanan publik
│       ├── QueueService.php                    # Scan & issue (lockForUpdate), forfeit otomatis, update status, reset
│       ├── QueueCardGenerator.php              # Renderer GD+FreeType Queue Card PNG (960x640, tanpa nama)
│       └── QrCodeService.php                   # Generator QR berlogo Pelita Hati (520 preview / 1080 poster)
├── bootstrap/
│   └── app.php                                 # Routing, trustProxies('*'), unencrypted cookie device_token, middleware
├── config/
│   └── auth.php                                # Guard admin (admins) & web (users)
├── database/
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 0001_01_01_000001_create_cache_table.php
│   │   ├── 0001_01_01_000002_create_jobs_table.php
│   │   ├── 2026_12_10_000001_create_admins_table.php
│   │   ├── 2026_12_10_000002_create_classes_table.php
│   │   ├── 2026_12_10_000003_create_queues_table.php
│   │   └── 2026_12_10_000004_create_app_settings_table.php
│   └── seeders/
│       ├── DatabaseSeeder.php                  # Memanggil SchoolClassSeeder + AdminSeeder
│       ├── SchoolClassSeeder.php               # 14 kelas resmi (1A–6B)
│       └── AdminSeeder.php                     # Akun admin/guru default
├── public/images/
│   ├── pelitahati_logo_v2.png                  # Logo utama di tengah QR Code
│   ├── pelitahati_logo_v3.png                  # Fallback logo QR Code
│   └── pelitahati_logo_v4.png                  # Logo header & favicon
├── resources/
│   ├── css/app.css                             # Tailwind v4 + font Instrument Sans
│   ├── js/app.js                               # DeviceTokenStore (localStorage+IndexedDB+cookie), 3-tier QR scanner, 3D switch
│   └── views/
│       ├── layouts/{app,admin}.blade.php
│       ├── queue/portal.blade.php              # Halaman utama scan & kartu antrean wali murid
│       ├── service-off.blade.php               # Halaman fallback /off
│       └── admin/
│           ├── login.blade.php
│           ├── dashboard.blade.php
│           ├── classes/{index,print-qr}.blade.php
│           └── queues/index.blade.php
├── routes/
│   ├── web.php                                 # Seluruh rute publik & admin
│   └── console.php                             # Command artisan phqscan:export-qr
└── tests/Feature/
    ├── PHQScanFlowTest.php                     # Uji seeder, scan, device_token, forfeit saat scan ulang, PNG
    └── AdminPanelAndServiceTest.php            # Uji login admin, status lifecycle, QR 1080, reset sesi, ON/OFF
```

---

## 4. Skema Database & Relasi (ERD)

```text
┌──────────────────┐         ┌──────────────────────────────┐
│     classes      │ 1     N │            queues            │
├──────────────────┤────────▶├──────────────────────────────┤
│ id (PK)          │         │ id (PK)                      │
│ class_name (UQ)  │         │ class_id (FK -> classes.id)  │
│ class_code (UQ)  │         │ device_token (VARCHAR 64)    │
│ timestamps       │         │ queue_number (UINT)          │
└──────────────────┘         │ formatted_number (VARCHAR 10)│
                             │ status (VARCHAR 20)          │
┌──────────────────┐         │ ticket_image_path (nullable) │
│      admins      │         │ scanned_at (TIMESTAMP)       │
├──────────────────┤         │ called_at (nullable)         │
│ id (PK)          │         │ completed_at (nullable)      │
│ name             │         │ forfeited_at (nullable)      │
│ email (UQ)       │         │ timestamps                   │
│ password (hashed)│         │ UQ(class_id, queue_number)   │
│ remember_token   │         │ IDX(device_token, status)    │
│ timestamps       │         │ IDX(class_id, status)        │
└──────────────────┘         └──────────────────────────────┘

┌──────────────────┐
│   app_settings   │
├──────────────────┤
│ key (PK, string) │
│ value (text)     │
│ timestamps       │
└──────────────────┘
```

### Constraint & Indeks Kritis
1. **`queues.class_id` → `classes.id`**: `cascadeOnUpdate()`, `cascadeOnDelete()`.
2. **Composite Unique `queues_class_number_unique(class_id, queue_number)`**: Menjamin tidak pernah ada nomor antrean kembar pada kelas yang sama; nomor pada kelas berbeda masing-masing dimulai dari `01`.
3. **Composite Index `queues_device_status_index(device_token, status)`**: Mempercepat pengecekan antrean aktif milik `device_token` saat scan ulang maupun saat membuka ulang halaman.
4. **Kolom `status`**: Enum `App\Enums\QueueStatus`:
   - `waiting` (*Menunggu*) — status awal setelah scan QR
   - `called` (*Dipanggil*) — guru sedang memanggil giliran antrean
   - `completed` (*Selesai*) — konsultasi telah selesai
   - `forfeited` (*Hangus*) — dihanguskan otomatis saat scan ulang atau manual oleh admin

### Data Seed Awal (`php artisan migrate --seed`)
- **14 Kelas (`SchoolClassSeeder`)**: `1A`, `1B`, `1C`, `2A`, `2B`, `3A`, `3B`, `3C`, `4A`, `4B`, `5A`, `5B`, `6A`, `6B` (masing-masing memiliki `class_code` unik format `PHQ-{KELAS}-{6_CHAR}`).
- **Akun Admin Default (`AdminSeeder`)**:
  - Email: `admin@pelitahati.sch.id`
  - Password: `password123` *(segera ganti di lingkungan produksi)*

---

## 5. Alur Bisnis & Identifikasi Perangkat (`device_token`)

### 5.1. Pembentukan & Persistensi `device_token` di Browser
Dikelola di [resources/js/app.js](./resources/js/app.js):
1. Saat halaman `/` dibuka, client memeriksa penyimpanan secara berurutan:
   1. `localStorage` (`phqscan_device_token`)
   2. Fallback `IndexedDB` (`phqscan_storage` → store `tokens` → key `device_token`)
   3. Fallback cookie non-session (`phqscan_device_token`, `max-age=31536000; SameSite=Lax`, dikecualikan dari `EncryptCookies` di `bootstrap/app.php`)
2. Jika belum ditemukan di ketiganya, client men-generate **UUID v4** (`crypto.randomUUID()` dengan fallback `crypto.getRandomValues()` agar tetap bekerja pada HTTP LAN non-HTTPS).
3. Token tersebut disinkronkan ke ketiga media penyimpanan sehingga tetap bertahan saat refresh maupun tab/browser ditutup.
4. Client otomatis memanggil `GET /queue/current?device_token=<uuid>` (beserta header `X-Device-Token`) untuk menampilkan kartu antrean terbaru milik perangkat tersebut, dan melakukan pembaruan status ringan otomatis setiap 15 detik selama antrean masih aktif.

### 5.2. Mekanisme Scan QR 3 Lapis & Antrean Hangus
Saat `POST /queue/scan` dipanggil dengan `{ class_code, device_token }` ([QueueService::scanAndIssue](./app/Services/QueueService.php)):
1. Validasi `device_token` berformat UUID dan `class_code` terdaftar di tabel `classes`.
2. Dalam `DB::transaction()`:
   - Mengunci seluruh antrean aktif (`waiting` / `called`) milik `device_token` tersebut dengan `lockForUpdate()`.
   - Mengunci baris kelas target (`SchoolClass::whereKey(...)->lockForUpdate()`).
   - **Jika perangkat sudah memiliki antrean aktif (di kelas sama maupun berbeda)**:
     - Seluruh antrean aktif sebelumnya diubah menjadi **`forfeited`** dengan mencatat `forfeited_at = now()`, dan gambar PNG lamanya diperbarui berstatus *Hangus*.
     - Baris lama tetap tersimpan di database sehingga **slot nomor lama tidak dikembalikan/mundur**.
   - Menghitung slot berikutnya di kelas target: `max(queue_number) + 1` (termasuk antrean yang `forfeited` dan `completed`).
   - Membuat record `Queue` baru dengan `status = waiting`, `formatted_number = str_pad($next, 2, '0', STR_PAD_LEFT)`, `scanned_at = now()`.
   - Merender gambar **Queue Card PNG (`960×640`)** dan menyimpannya ke disk `public`.
3. **Tanpa Fitur Recover**: Jika pengguna membersihkan data/cache browser atau berpindah perangkat/browser, terbentuk UUID baru sehingga sistem menerbitkan slot antrean baru tanpa mencari/mengembalikan nomor lama.
4. **Peringatan Wajib di UI**: Banner peringatan selalu ditampilkan di portal publik:
   > *"Scan ulang akan menghanguskan nomor antrean sebelumnya, dan pembersihan data browser akan mereset antrean."*

---

## 6. Spesifikasi Gambar Server-Side (PHP GD + FreeType)

### 6.1. Queue Card PNG ([QueueCardGenerator](./app/Services/QueueCardGenerator.php))
- **Dimensi**: `960 × 640` px, mempertahankan visual frame `PHQrueue` (latar luar `#F8FAFC`, kartu dalam `#FFFFFF` padding `28px`, bingkai 3px `#1E293B`, strip aksen atas `#2563EB`).
- **Konten Kartu (Tanpa Nama Wali/Siswa)**:
  1. `Pelita Hati School` (20pt bold biru)
  2. `Queue Card` (26pt bold slate-500)
  3. `{formatted_number}` (160pt bold slate-900, misal `01`)
  4. `CLASS – {class_name}` (34pt bold slate-700)
  5. Footer: Kiri `Status: {Menunggu|Dipanggil|Selesai|Hangus}` (berwarna sesuai status) & Kanan `{dd MMM YYYY, HH:mm} WIB`.

### 6.2. QR Code Kelas Berlogo ([QrCodeService](./app/Services/QrCodeService.php))
- Menggunakan `chillerlan/php-qrcode` (`QRGdImagePNG`, `EccLevel::H`, version 4, `addLogoSpace = true`), nearest-neighbor scaling, serta logo `public/images/pelitahati_logo_v2.png` di tengah.
- Preview 520×520 PNG data URI di grid admin & poster cetak, serta download poster siap cetak **`1080 × 1080` px** (`QR-CLASS-{CLASS}.png`).
- Ekspor massal CLI: `php artisan phqscan:export-qr`.

---

## 7. Daftar Rute HTTP ([routes/web.php](./routes/web.php))

### Publik (Tanpa Login)
| Method | URI | Name | Middleware | Keterangan |
|---|---|---|---|---|
| `GET` | `/up` | — | — | Health check Laravel |
| `GET` | `/off` | `service.off` | — | Halaman layanan nonaktif |
| `GET` | `/` | `home` | `service.enabled` | Halaman scan QR & kartu antrean wali murid |
| `GET` | `/queue/current` | `queue.current` | `service.enabled` | JSON kartu antrean terbaru berdasarkan `device_token` |
| `POST` | `/queue/scan` | `queue.scan` | `service.enabled` | Proses scan QR + hanguskan aktif lama + terbitkan slot baru |
| `GET` | `/queue/ticket-image` | `queue.image` | `service.enabled` | Stream PNG Queue Card milik `device_token` |
| `GET` | `/queue/download` | `queue.download` | `service.enabled` | Download `Queue-Card-{CLASS}-{NO}.png` milik `device_token` |

### Admin / Guru (`/admin`, di luar `service.enabled`)
| Method | URI | Name | Middleware | Keterangan |
|---|---|---|---|---|
| `GET` | `/admin/login` | `admin.login` | `guest:admin` | Halaman login admin/guru |
| `POST` | `/admin/login` | `admin.login.attempt` | `guest:admin` | Proses autentikasi admin/guru |
| `POST` | `/admin/logout` | `admin.logout` | `auth:admin` | Logout admin |
| `GET` | `/admin` | `admin.dashboard` | `auth:admin` | Ringkasan statistik, rekap 14 kelas, 3D switch ON/OFF |
| `PATCH` | `/admin/service-status` | `admin.service.toggle` | `auth:admin` | Toggle layanan publik ON/OFF |
| `GET` | `/admin/classes` | `admin.classes.index` | `auth:admin` | Grid 14 kelas & preview QR Code |
| `POST` | `/admin/classes` | `admin.classes.store` | `auth:admin` | Tambah kelas baru |
| `PUT` | `/admin/classes/{schoolClass}` | `admin.classes.update` | `auth:admin` | Edit nama/kode kelas |
| `POST` | `/admin/classes/{schoolClass}/regenerate-code` | `admin.classes.regenerate-code` | `auth:admin` | Regenerate `class_code` |
| `DELETE` | `/admin/classes/{schoolClass}` | `admin.classes.destroy` | `auth:admin` | Hapus kelas kosong |
| `GET` | `/admin/classes/{schoolClass}/qr-download` | `admin.classes.qr-download` | `auth:admin` | Download poster QR PNG `1080×1080` |
| `GET` | `/admin/classes/{schoolClass}/qr-print` | `admin.classes.qr-print` | `auth:admin` | Halaman cetak poster QR kelas |
| `GET` | `/admin/queues` | `admin.queues.index` | `auth:admin` | Pantau & filter antrean per kelas/status/token |
| `PATCH` | `/admin/queues/{queue}/status` | `admin.queues.status` | `auth:admin` | Ubah status (`waiting`/`called`/`completed`/`forfeited`) |
| `DELETE` | `/admin/queues/reset` | `admin.queues.reset` | `auth:admin` | Reset antrean harian (semua kelas / kelas terpilih) |
| `DELETE` | `/admin/queues/{queue}` | `admin.queues.destroy` | `auth:admin` | Hapus satu entri antrean & PNG |
| `GET` | `/admin/queues/{queue}/image` | `admin.queues.image` | `auth:admin` | Lihat PNG Queue Card |
| `GET` | `/admin/queues/{queue}/download` | `admin.queues.download` | `auth:admin` | Download PNG Queue Card |

---

## 8. Menjalankan di Laragon & Pengujian

1. Pastikan MySQL Laragon aktif dan database `phqscan` (serta `phqscan_test` untuk PHPUnit) tersedia.
2. Instal dependensi & build aset frontend:
   ```bash
   bun install
   bun --bun run build
   ```
3. Jalankan migrasi & seeder:
   ```bash
   php artisan migrate --seed
   ```
4. Jalankan server pengembangan atau buka lewat Laragon virtual host:
   ```bash
   php artisan serve
   ```
5. Jalankan suite pengujian otomatis:
   ```bash
   php artisan test --compact
   ```

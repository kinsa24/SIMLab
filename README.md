# SIM Lab

Sistem Informasi Manajemen Laboratorium (SIM Lab) Jurusan Teknik Informatika dan Komputer, Fakultas Teknik, Universitas Negeri Makassar (JTIK FT UNM).

**Stack:** Laravel 13 · Vue 3 · Inertia.js · TypeScript · Tailwind CSS · MySQL

Dokumen ini adalah panduan lengkap untuk memasang (deploy) SIM Lab ke server produksi. Untuk menjalankan di komputer sendiri, lihat bagian [Pengembangan lokal](#pengembangan-lokal).

---

## Daftar isi

1. [Prasyarat server](#1-prasyarat-server)
2. [Ringkasan urutan deploy](#2-ringkasan-urutan-deploy)
3. [Ambil kode & pasang dependency](#3-ambil-kode--pasang-dependency)
4. [Konfigurasi `.env` produksi](#4-konfigurasi-env-produksi)
5. [Build frontend](#5-build-frontend)
6. [Siapkan database & migrasi](#6-siapkan-database--migrasi)
7. [Akun admin pertama](#7-akun-admin-pertama)
8. [Storage link & izin folder](#8-storage-link--izin-folder)
9. [Cache & optimasi](#9-cache--optimasi)
10. [Web server & HTTPS](#10-web-server--https)
11. [Layanan latar](#11-layanan-latar)
12. [Email OTP](#12-email-otp)
13. [Keamanan yang sudah diterapkan](#13-keamanan-yang-sudah-diterapkan)
14. [Checklist setelah deploy](#14-checklist-setelah-deploy)
15. [Backup](#15-backup)
16. [Update aplikasi (deploy ulang)](#16-update-aplikasi-deploy-ulang)
17. [Pengembangan lokal](#17-pengembangan-lokal)
18. [Troubleshooting](#18-troubleshooting)

---

## 1. Prasyarat server

Siapkan server Linux (Ubuntu 22.04/24.04 direkomendasikan) dengan:

| Kebutuhan | Versi minimal | Keterangan |
|---|---|---|
| PHP | 8.3 | CLI + FPM |
| Composer | 2.x | Manajer dependency PHP |
| Node.js | 20.19+ (atau 22 LTS) | Untuk build aset (Vite 8) |
| MySQL | 8.0 | Database utama |
| Nginx / Apache | versi stabil | Document root ke `public/` |
| Git | versi stabil | Untuk mengambil kode |
| cron | — | Menjalankan scheduler |
| Supervisor | — | Menjaga queue worker & Reverb tetap hidup |
| `mysqldump` | — | Untuk backup database |

### Versi Node.js

Konfigurasi Vite projeto ini memakai `import.meta.dirname` (butuh **Node.js >= 20.11**) dan **Vite 8** (butuh **Node.js >= 20.19** atau **22.12+**). Nilai tersebut juga dicatat pada `engines` di `package.json`. Gunakan Node.js 22 LTS agar aman.

### Ekstensi PHP yang wajib

```bash
php -m
```

Pastikan tersedia: `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `gd`, `hash`, `mbstring`, `openssl`, `pdo`, `pdo_mysql`, `session`, `tokenizer`, `xml`, `zip`.

`gd` dan `zip` dibutuhkan untuk pembuatan PDF dan impor/ekspor Excel. Tanpa keduanya, fitur tersebut akan error.

Instalasi contoh di Ubuntu:

```bash
sudo apt update
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring \
  php8.3-xml php8.3-curl php8.3-zip php8.3-gd php8.3-bcmath php8.3-intl \
  unzip git nginx mysql-server supervisor
```

Cek versi:

```bash
php -v          # harus 8.3+
composer -V
node -v         # harus 20.19+ (disarankan 22 LTS)
mysql --version
```

---

## 2. Ringkasan urutan deploy

```text
1. Ambil kode          → git clone
2. Pasang backend      → composer install --no-dev --optimize-autoloader
3. Siapkan .env        → cp .env.example .env && php artisan key:generate
4. Build frontend      → npm ci && npm run build
5. Database            → buat DB, php artisan migrate --force
6. Akun admin          → php artisan admin:create
7. Storage link        → php artisan storage:link
8. Cache               → php artisan config:cache / route:cache / view:cache
9. Web server & HTTPS  → Nginx/Apache, document root ke public/
10. Layanan latar      → queue worker, scheduler, Reverb
11. Email & keamanan   → SMTP, pastikan APP_DEBUG=false
12. Backup             → database + storage/app
```

Jangan lompat urutan: `.env` harus siap **sebelum** `npm run build`, karena variabel `VITE_*` ikut tertanam ke aset.

---

## 3. Ambil kode & pasang dependency

### 3.1 Ambil kode

```bash
sudo mkdir -p /var/www/simlab
sudo chown -R $USER:$USER /var/www/simlab
git clone <URL-REPOSITORY> /var/www/simlab
cd /var/www/simlab
```

Atau unggah file proyek lewat SFTP ke `/var/www/simlab`.

### 3.2 Pasang dependency PHP

```bash
composer install --no-dev --optimize-autoloader
```

`--no-dev` tidak memasang paket pengujian (PHPUnit, Pint, dll.) di produksi.

---

## 4. Konfigurasi `.env` produksi

### 4.1 Buat file `.env`

```bash
cp .env.example .env
php artisan key:generate
```

`php artisan key:generate` mengisi `APP_KEY`. **Jangan bagikan** nilai `APP_KEY` dan **jangan commit** file `.env`.

### 4.2 Nilai wajib untuk produksi

| Variabel | Nilai produksi |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://domain-anda` |
| `APP_KEY` | hasil `php artisan key:generate` (jangan dibagikan) |
| `LOG_LEVEL` | `warning` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | `localhost` |
| `DB_PORT` | `3306` |
| `DB_DATABASE` | `simlab` |
| `DB_USERNAME` | user database khusus aplikasi |
| `DB_PASSWORD` | password kuat |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` (wajib bila HTTPS sudah aktif) |
| `SESSION_ENCRYPT` | `true` |
| `SESSION_SAME_SITE` | `lax` |
| `FILESYSTEM_DISK` | `local` (file privat tetap di `storage/app`) |
| `QUEUE_CONNECTION` | `database` |
| `CACHE_STORE` | `database` |
| `BROADCAST_CONNECTION` | `reverb` |
| `BROADCAST_QUEUED` | `false` |

`APP_ENV=production` dan `APP_DEBUG=false` wajib agar stack trace tidak tampil ke pengguna dan perilaku produksi aktif.

### 4.3 Realtime (Reverb)

Isi juga variabel berikut agar fitur realtime (badge sidebar, status transaksi) berjalan:

```env
REVERB_APP_ID=...
REVERB_APP_KEY=...
REVERB_APP_SECRET=...
REVERB_HOST="domain-anda"
REVERB_PORT=443
REVERB_SCHEME=https

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

`VITE_REVERB_*` dibaca saat **build** (`npm run build`). Kalau nilainya diubah, frontend harus di-build ulang. Tanpa Reverb, aplikasi tetap berjalan, hanya fitur realtime yang mati.

### 4.4 Amankan file `.env`

```bash
chmod 600 .env
```

Pastikan `.env` hanya bisa dibaca user aplikasi, tidak dapat diakses lewat web.

---

## 5. Build frontend

```bash
npm ci
npm run build
```

- `npm ci` memakai `package-lock.json` agar versi paket persis sama.
- `npm run build` menghasilkan aset di `public/build/`.
- Jalankan setelah `.env` final (lihat 4.3).

Kalau ingin membuang dependency pengembangan setelah build (opsional):

```bash
npm prune --omit=dev
```

---

## 6. Siapkan database & migrasi

### 6.1 Buat database dan user

Masuk ke MySQL sebagai root:

```bash
sudo mysql
```

```sql
CREATE DATABASE simlab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'simlab'@'localhost' IDENTIFIED BY 'PASSWORD_KUAT';
GRANT ALL PRIVILEGES ON simlab.* TO 'simlab'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Sesuaikan `DB_USERNAME` dan `DB_PASSWORD` di `.env`.

### 6.2 Jalankan migrasi

```bash
php artisan migrate --force
```

`--force` diperlukan karena `APP_ENV=production`.

### 6.3 Data awal (opsional, sekali saja)

```bash
php artisan db:seed --force
```

Perintah ini hanya mengisi data master: kategori FAQ dan informasi publik (panduan, laboratorium, halaman tentang). **Akun admin tidak dibuat oleh seeder** — lihat bagian berikut. Seeder data master tidak idempoten, jadi jangan dijalankan berulang atau akan membuat data ganda.

---

## 7. Akun admin pertama

Akun admin pertama dibuat secara interaktif agar password tidak pernah tersimpan di kode atau repositori:

```bash
php artisan admin:create
```

Command akan menanyakan:

1. Username admin (NIP/identitas),
2. Nama lengkap,
3. Email,
4. Password (input tersembunyi, minimal 8 karakter).

Password langsung di-hash oleh model dan tidak ditulis ke file mana pun. Untuk mengganti password admin yang sudah ada, jalankan command yang sama dengan username yang sama (akun akan diperbarui).

> Jangan memakai akun contoh atau password default. Selalu buat akun dengan password kuat dan unik.

---

## 8. Storage link & izin folder

### 8.1 Buat symlink

```bash
php artisan storage:link
```

Perintah ini membuat `public/storage` → `storage/app/public`.

**Wajib**, karena banyak gambar disimpan di disk `public` dan ditampilkan lewat `asset('storage/...')`: foto barang, laboratorium, inventaris, foto profil, berita, hero, dan struktur organisasi. Tanpa symlink, semua gambar tersebut 404.

Catatan:

- Cukup sekali per server. Kalau link sudah ada, perintah tidak merusak apa pun.
- Folder `public/templates/` (template impor Excel) tidak butuh symlink karena langsung berada di `public/`.
- Sebagian shared hosting memblokir symlink; jika `storage:link` gagal, minta hosting mengizinkannya.

### 8.2 Izin folder

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

Sesuaikan `www-data` dengan user web server Anda (`nginx`, `apache`, dll.).

---

## 9. Cache & optimasi

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Atau setara dengan:

```bash
php artisan optimize
```

**Setiap kali mengubah `.env`**, jalankan ulang:

```bash
php artisan config:cache
```

Untuk membersihkan semua cache:

```bash
php artisan optimize:clear
```

---

## 10. Web server & HTTPS

### 10.1 Aturan dasar

- Arahkan **document root ke folder `public/`**, bukan root proyek.
- **Wajib HTTPS.** Middleware `SecurityHeaders` mengirim HSTS saat request terdeteksi HTTPS.
- Jika di belakang reverse proxy/load balancer, aktifkan **trusted proxy** agar skema HTTPS terdeteksi. Tanpa itu cookie `Secure` dan HSTS tidak berjalan.
- Batasi akses ke `storage/`, `.env`, dan file konfigurasi lain lewat konfigurasi web server.

### 10.2 Contoh konfigurasi Nginx

```nginx
server {
    listen 80;
    server_name domain-anda;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl;
    server_name domain-anda;

    root /var/www/simlab/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/domain-anda/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/domain-anda/privkey.pem;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Setelah mengubah konfigurasi:

```bash
sudo nginx -t
sudo systemctl reload nginx
```

---

## 11. Layanan latar

Tiga layanan sebaiknya berjalan di produksi.

### 11.1 Queue worker

Notifikasi dan event diproses lewat queue (driver `database`).

Jalankan dengan Supervisor, contoh `/etc/supervisor/conf.d/simlab-queue.conf`:

```ini
[program:simlab-queue]
command=php /var/www/simlab/artisan queue:work --tries=3 --timeout=120
directory=/var/www/simlab
autostart=true
autorestart=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/simlab/storage/logs/queue.log
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start simlab-queue
```

### 11.2 Scheduler

Tambahkan satu baris cron untuk user aplikasi:

```cron
* * * * * cd /var/www/simlab && php artisan schedule:run >> /dev/null 2>&1
```

### 11.3 Reverb (realtime)

Jalankan `php artisan reverb:start` lewat Supervisor, contoh `/etc/supervisor/conf.d/simlab-reverb.conf`:

```ini
[program:simlab-reverb]
command=php /var/www/simlab/artisan reverb:start --host=localhost --port=8080
directory=/var/www/simlab
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/simlab/storage/logs/reverb.log
```

Agar klien tersambung lewat HTTPS, proksikan WebSocket di Nginx:

```nginx
location /app {
    proxy_pass http://localhost:8080;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "upgrade";
    proxy_set_header Host $host;
}
```

Sesuaikan `REVERB_PORT=443`, `REVERB_SCHEME=https`, lalu **build ulang frontend** (`npm run build`) karena nilai `VITE_REVERB_*` tertanam saat build.

---

## 12. Email OTP

Reset password mandiri memakai OTP lewat email. Nilai bawaan `MAIL_MAILER=log` **tidak mengirim email** (hanya menulis ke log). Isi SMTP produksi di `.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_SCHEME=tls
MAIL_FROM_ADDRESS=noreply@domain-anda
MAIL_FROM_NAME="SIM Lab"
```

Setelah mengubah, jalankan `php artisan config:cache`.

---

## 13. Keamanan yang sudah diterapkan

- Guard terpisah per peran: `admin`, `laboran`, `mahasiswa`, `dosen`.
- Middleware peran (`admin`, `laboran`, `user`, `mahasiswa`, `dosen`) pada semua area.
- Rate limit login per akun + IP dengan lockout bertingkat, throttle registrasi, dan throttle transaksi.
- CSRF aktif (Laravel default) dan `AuthenticateSession` pada area mahasiswa/dosen.
- Upload divalidasi tipe dan ukuran; file pendukung/foto disimpan di disk privat dan diunduh lewat otorisasi pemilik.
- Password di-hash dan atribut sensitif disembunyikan dari serialisasi.
- Header keamanan: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `X-Permitted-Cross-Domain-Policies`, HSTS (saat HTTPS), `X-Powered-By` dihapus.
- `Content-Security-Policy` berbasis nonce: script inline dan `@routes` Ziggy memakai nonce, font di-self-host, allowlist Cloudflare Insights, Google Maps, dan WebSocket Reverb. Header dilewati saat Vite dev server aktif (`public/hot`).
- Origin WebSocket Reverb di CSP dibaca dari `config/reverb.php`, sedangkan browser memakai `VITE_REVERB_*`. Pastikan keduanya identik dan build ulang frontend setelah `REVERB_*` berubah.
- Channel broadcast privat memakai guard dan tipe akun.

---

## 14. Checklist setelah deploy

- [ ] Buat akun admin dengan `php artisan admin:create`; jangan memakai password default.
- [ ] Uji login tiap peran: admin, laboran, mahasiswa, dosen.
- [ ] Uji unduh file privat sebagai pemilik; pastikan pengguna lain mendapat 404.
- [ ] Uji reset password OTP sampai email benar-benar terkirim.
- [ ] Pastikan `APP_ENV=production` dan `APP_DEBUG=false` sehingga stack trace tidak tampil saat error.
- [ ] Pastikan `APP_URL` memakai `https://` dan HTTPS aktif.
- [ ] Pastikan gambar tampil (bukti `storage:link` + izin benar).
- [ ] Pastikan fitur realtime berjalan (Reverb + WebSocket).
- [ ] Aktifkan backup database dan folder `storage/app`.

---

## 15. Backup

Data yang wajib dibackup:

1. **Database MySQL** (`simlab`) — user, barang, inventaris, transaksi, dll.
2. **Folder `storage/app`** — foto request, file pendukung peminjaman, gambar barang.
3. **File `.env`** — berisi `APP_KEY`, kredensial database dan SMTP. Simpan terenkripsi.

### 15.1 Backup manual

```bash
# Database
mysqldump --single-transaction -u simlab -p simlab | gzip > /backup/simlab-$(date +%F).sql.gz

# File
tar -czf /backup/simlab-storage-$(date +%F).tar.gz -C /var/www/simlab storage/app
```

### 15.2 Backup terjadwal (cron)

Simpan kredensial di `~/.my.cnf` agar password tidak tampil di cron:

```ini
[client]
user=simlab
password=PASSWORD_DB
```

```cron
0 2 * * * mysqldump --single-transaction simlab | gzip > /backup/db/simlab-$(date +\%F).sql.gz
30 2 * * * tar -czf /backup/files/simlab-storage-$(date +\%F).tar.gz -C /var/www/simlab storage/app
```

Aturan penting:

- Simpan backup **di luar server aplikasi** (offsite: S3, Google Drive, atau server lain).
- **Enkripsi** backup karena berisi data pribadi.
- Jangan taruh backup di `public/` dan jangan commit ke Git.
- **Uji restore** secara berkala — backup yang belum pernah dicoba restore belum tentu bisa dipakai.

Alternatif: paket `spatie/laravel-backup` untuk backup terjadwal dari Laravel dengan notifikasi dan retensi otomatis.

---

## 16. Update aplikasi (deploy ulang)

Untuk merilis perubahan kode ke server yang sudah berjalan:

```bash
cd /var/www/simlab
php artisan down                       # opsional: mode maintenance

git pull
composer install --no-dev --optimize-autoloader
npm ci
npm run build

php artisan migrate --force
php artisan optimize:clear
php artisan optimize

sudo supervisorctl restart simlab-queue simlab-reverb
php artisan up                         # jika tadi down
```

Catatan:

- `storage:link` cukup sekali; jalankan lagi hanya jika symlink hilang.
- `npm run build` wajib setiap kali ada perubahan frontend atau nilai `VITE_*`.
- `queue:restart`/restart Supervisor diperlukan agar worker memakai kode baru.
- Jalankan `php artisan admin:create` hanya bila perlu menambah/mengganti akun admin.

---

## 17. Pengembangan lokal

Untuk menjalankan di komputer sendiri:

```bash
composer install
copy .env.example .env        # Windows
# cp .env.example .env        # Linux/macOS
php artisan key:generate
php artisan migrate
php artisan storage:link
npm install
```

Konfigurasi lokal memakai SQLite secara bawaan (`DB_CONNECTION=sqlite`). Untuk MySQL, sesuaikan variabel `DB_*` di `.env`.

Membuat akun admin di lokal:

```bash
php artisan admin:create
```

Menjalankan semua layanan pengembangan sekaligus (server, queue, Reverb, Vite):

```bash
composer dev
```

Atau terpisah:

```bash
php artisan serve
npm run dev
```

Data master lokal (kategori FAQ + informasi publik):

```bash
php artisan db:seed
```

Untuk mengisi admin dari variabel lingkungan (khusus non-produksi):

```bash
ADMIN_NIP=... ADMIN_PASSWORD=... ADMIN_NAME="..." php artisan db:seed --class=AdminSeeder
```

Pemeriksaan sebelum commit:

```bash
php artisan test
vendor/bin/pint --test
node_modules/.bin/vue-tsc --noEmit
npm run build
```

---

## 18. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| Gambar 404 / rusak | Symlink `public/storage` belum ada | `php artisan storage:link`, cek izin `storage/app/public` |
| Perubahan `.env` tidak berpengaruh | Konfigurasi masih ter-cache | `php artisan config:cache` (atau `optimize:clear`) |
| Error 500 setelah deploy | Cache lama / izin folder | `php artisan optimize:clear`, cek izin `storage` & `bootstrap/cache` |
| Realtime tidak jalan | Reverb mati atau `VITE_REVERB_*` salah saat build | Jalankan Reverb, perbaiki `.env`, `npm run build` ulang |
| Notifikasi/queue tidak diproses | Worker mati | Cek Supervisor: `sudo supervisorctl status simlab-queue` |
| Email OTP tidak terkirim | `MAIL_MAILER=log` | Isi SMTP produksi, lalu `php artisan config:cache` |
| Impor/ekspor Excel gagal | Ekstensi `zip`/`gd` tidak ada | Instal `php8.3-zip` dan `php8.3-gd`, restart PHP-FPM |
| Aset CSS/JS 404 | Belum build atau `public/build` hilang | `npm ci && npm run build` |
| Halaman tampil tanpa gaya | `APP_URL` salah | Perbaiki `APP_URL`, `php artisan config:cache`, build ulang |
| `admin:create` menolak password | Password kurang dari 8 karakter | Gunakan password minimal 8 karakter |
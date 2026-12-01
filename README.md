# Sistem Informasi Rapor SMK

Aplikasi pengelolaan dan cetak rapor Sekolah Menengah Kejuruan (SMK) berbasis **Laravel 13**, **Livewire 4**, **Tailwind CSS**, dan **SQLite**.

---

## Fitur Utama

- **Multi Tahun Ajaran, 4 Periode Rapor, & Seting Layout PDF**:
  - Mendukung 4 periode per tahun ajaran: **Tengah Semester Gasal**, **Akhir Semester Gasal**, **Tengah Semester Genap**, dan **Akhir Semester Genap**.
  - Salin struktur mata pelajaran per tingkat & jurusan antar tahun ajaran.
  - Seting layout PDF per periode: margin (atas, kanan, bawah, kiri dalam mm), *insert page break* (setelah mapel ke-N, sebelum kokurikuler, ekstrakurikuler, ketidakhadiran/catatan, atau tanda tangan), serta kustomisasi tampil/tidaknya dan teks header rapor.
- **Manajemen Jurusan, Rombel, & Kurikulum Dinamis (Admin)**:
  - Pengelolaan **Data Jurusan** dan pengelompokan **Rombongan Belajar (Kelas)** dalam jurusan (antarmuka modal tambah/edit).
  - Pengelolaan **Master Mata Pelajaran** beserta **Import Excel & Unduh Template Mapel**.
  - Pengaturan **Mapel per Tingkat (X, XI, XII) & Jurusan**, termasuk **Mapel Pilihan** (`C. Mata Pelajaran Pilihan`) yang dapat berbeda nama pada setiap tahun ajaran, tingkat, dan jurusan.
  - **Kenaikan Kelas** dari kelas asal ke kelas tujuan pada tahun ajaran berikutnya.
- **Manajemen Data Guru, Murid, & Mutasi**:
  - Pengelolaan **Data Guru & Admin** beserta **Import Excel Data Guru** (update otomatis berdasarkan email).
  - Pilihan jenis nomor identitas (`NIP`, `NBM`, `NIY`, `NUPTK`, atau kustom organisasi/yayasan) untuk **Kepala Sekolah** dan **Wali Kelas/Guru**.
  - Pengelolaan **Data Murid** dengan modal tambah/edit biodata lengkap (18 poin) serta **Import Excel Data Murid** sesuai format `referensi/revisi/Input data siswa.xlsx` (*update or create* berdasarkan **NIS**).
  - Status Murid (`Aktif`, `Keluar`, `Mutasi`) dan menu khusus **Mutasi / Keluar Murid** (mencatat tanggal mutasi, periode rapor terakhir, sekolah tujuan, dan alasan; murid yang sudah mutasi/keluar otomatis tidak muncul di daftar kelas pada event rapor selanjutnya).
- **Upload Nilai Excel (Guru Mapel & Wali Kelas)**:
  - **Guru Mapel** dapat mengunduh template `.xlsx` `[nis, nama, nilai]` dan mengunggah nilai untuk kelas & mapel yang diampunya.
  - **Wali Kelas** dapat mengunduh template dan mengunggah nilai seluruh murid di kelas perwaliannya berdasarkan mata pelajaran pada kurikulum kelas tersebut.
  - Sistem hanya mengolah `nis` dan `nilai` (`nama` sebagai panduan visual) dan membentuk **Capaian Kompetensi** otomatis berdasarkan rentang nilai.
- **Ekstrakurikuler & Cetak Dokumen PDF**:
  - Menu khusus **Ekstrakurikuler** untuk menginput nilai/predikat dan keterangan ekstrakurikuler; murid yang memiliki nilai otomatis tampil di bagian Ekstrakurikuler pada rapor.
  - **Wali Kelas** melengkapi Kokurikuler, Catatan Wali Kelas, Ketidakhadiran, dan Keputusan Kenaikan Kelas (Semester Genap), lalu mencetak PDF satuan maupun massal per kelas:
    1. **Cover & Data Sekolah** (`RAPOR MURID`, logo Tut Wuri Handayani, identitas sekolah).
    2. **Keterangan Tentang Diri Murid** (18 poin identitas murid, kotak Foto 3x4, dan TTD Kepala Sekolah dalam **1 halaman A4**).
    3. **Rapor Murid** (Semester Gasal tanpa TTD Kepala Sekolah; Semester Genap dengan Keputusan Kenaikan Kelas dan TTD Kepala Sekolah; footer selalu di bagian bawah halaman).

---

## Persyaratan Sistem

- **PHP** `^8.3` dengan ekstensi: `pdo_sqlite`, `sqlite3`, `mbstring`, `xml`, `zip`, `gd`, `fileinfo`, `ctype`, `json`, `bcmath`
- **Composer** `^2.x`
- **Node.js** `>= 20` & **npm** / **pnpm**
- **SQLite** `3.x`

---

## Instalasi Lokal (Development)

1. **Clone repositori & masuk ke direktori proyek**
   ```bash
   git clone <url-repositori> rapor
   cd rapor
   ```

2. **Install dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install
   ```

3. **Siapkan file environment & kunci aplikasi**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Pastikan konfigurasi database pada `.env` menggunakan SQLite:
   ```env
   DB_CONNECTION=sqlite
   ```

4. **Siapkan database SQLite, jalankan migrasi & seeder**
   ```bash
   touch database/database.sqlite
   php artisan migrate --seed
   ```

   *(Opsional)* Isi data demo lengkap (jurusan `TKJ`/`RPL`, 3 kelas X/XI/XII, 15 murid, kurikulum per tingkat + mapel pilihan, penugasan guru, nilai, ekstrakurikuler, dan data rapor Gasal/Genap):
   ```bash
   php artisan db:seed --class=DemoSeeder
   ```

5. **Build aset frontend**
   ```bash
   npm run build
   ```

6. **Jalankan server pengembangan**
   ```bash
   php artisan serve
   ```
   Akses aplikasi melalui `http://127.0.0.1:8000`.

### Akun Bawaan Seeder

| Peran | Email | Kata Sandi | Seeder |
| :--- | :--- | :--- | :--- |
| Admin | `admin@smk.test` | `password` | `DatabaseSeeder` |
| Guru Mapel & Wali Kelas `X TKJ 1` | `guru@smk.test` | `password` | `DatabaseSeeder` |
| Guru & Wali Kelas `XI RPL 1` | `guru2@smk.test` | `password` | `DemoSeeder` |
| Guru & Wali Kelas `XII TKJ 1` | `guru3@smk.test` | `password` | `DemoSeeder` |

> **Penting:** Segera ubah kata sandi akun bawaan sebelum digunakan di lingkungan produksi.

---

## Pengujian

Jalankan seluruh pengujian otomatis (PHPUnit):
```bash
php artisan test
```

---

## Panduan Deployment (Production)

Panduan berikut ditujukan untuk server Linux (Ubuntu/Debian) dengan **Nginx + PHP-FPM** dan database **SQLite**.

### 1. Persiapan Server

Pastikan PHP 8.3+ beserta ekstensi yang dibutuhkan (`php-sqlite3`, `php-gd`, `php-zip`, `php-xml`, `php-mbstring`), Nginx, Composer, dan Node.js sudah terpasang.

### 2. Deploy Kode & Build Produksi

```bash
cd /var/www/rapor
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

### 3. Konfigurasi `.env` Production

```env
APP_NAME="Sistem Rapor SMK"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://rapor.sekolahanda.sch.id

DB_CONNECTION=sqlite
DB_DATABASE=/var/www/rapor/database/database.sqlite
DB_FOREIGN_KEYS=true
DB_JOURNAL_MODE=WAL
DB_BUSY_TIMEOUT=5000
DB_SYNCHRONOUS=NORMAL

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

Generate key jika belum ada, buat file database jika baru, lalu jalankan migrasi:
```bash
php artisan key:generate --force
touch database/database.sqlite
php artisan migrate --force
# Jalankan seeder hanya pada instalasi awal:
# php artisan db:seed --force
```

### 4. Optimasi Cache Laravel

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link
```

### 5. Hak Akses Direktori (Permission)

Karena menggunakan **SQLite** dengan mode `WAL`, web server (`www-data`) harus memiliki akses tulis ke **folder `database/`** (bukan hanya file `.sqlite`, karena SQLite membuat file `-wal` dan `-shm`), serta ke `storage/` dan `bootstrap/cache/`:

```bash
sudo chown -R www-data:www-data /var/www/rapor/storage /var/www/rapor/bootstrap/cache /var/www/rapor/database
sudo chmod -R 775 /var/www/rapor/storage /var/www/rapor/bootstrap/cache /var/www/rapor/database
```

### 6. Contoh Konfigurasi Nginx

```nginx
server {
    listen 80;
    server_name rapor.sekolahanda.sch.id;
    root /var/www/rapor/public;

    index index.php;
    charset utf-8;

    client_max_body_size 16M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Aktifkan konfigurasi Nginx dan pasang SSL (misalnya dengan Certbot):
```bash
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d rapor.sekolahanda.sch.id
```

### 7. Backup Database SQLite

Gunakan perintah `sqlite3 .backup` agar backup tetap konsisten meskipun aplikasi sedang berjalan dengan mode `WAL`:
```bash
sqlite3 /var/www/rapor/database/database.sqlite ".backup '/var/backups/rapor-$(date +%F).sqlite'"
```

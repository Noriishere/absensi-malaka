# Absensi MALAKA

Aplikasi absensi kegiatan berbasis QR dinamis untuk **UKM MALAKA (Mahasiswa Melawan Narkotika)**, Universitas Buana Perjuangan Karawang.

## Fitur Utama

- **Autentikasi khusus NIM:** login menggunakan NIM dan password, tanpa registrasi mandiri. Akun dibuat oleh BPH/admin (satuan atau import CSV), anggota nonaktif ditolak masuk, dan password awal wajib diganti saat login pertama.
- **3 Peran Pengguna:**
  - **Anggota (`user`):** absen via scan QR atau kode manual, melihat riwayat dan persentase kehadiran sendiri, mengubah profil dan password.
  - **BPH (`admin`):** kelola divisi, anggota (tambah/ubah/nonaktifkan/reset password/import CSV), kegiatan, layar proyektor QR, daftar hadir, koreksi status manual, serta rekap dan ekspor Excel/PDF.
  - **Super Admin (`super_admin`):** seluruh hak BPH ditambah manajemen peran admin, periode kepengurusan, dan pengaturan identitas organisasi.
- **QR & Kode Manual Dinamis (30 Detik):** QR dan kode manual 6 karakter diturunkan dari rahasia terenkripsi per kegiatan dan berganti otomatis setiap 30 detik (dengan masa tenggang 1 slot sebelumnya). Layar proyektor BPH menampilkan QR besar, kode manual, hitung mundur tersinkron ke jam server, dan jumlah hadir secara live.
- **Scan Kamera & Cadangan Kode Manual:** halaman absen mobile-first menggunakan kamera browser (`html5-qrcode`) dengan tab kode manual sebagai cadangan apabila izin kamera ditolak atau koneksi non-HTTPS.
- **Rekap & Ekspor Laporan:** daftar hadir per kegiatan dengan koreksi status (`Hadir`, `Terlambat`, `Izin`, `Sakit`, `Alpa`) dan jejak pengubah, matriks rekap per periode/rentang tanggal/divisi, serta ekspor ke **Excel (`.xlsx`)** dan **PDF** berkop logo MALAKA.

## Stack Teknologi

- **Backend:** Laravel 13, PHP 8.3+ (diuji di PHP 8.5), Livewire 3 + Volt
- **Frontend:** Blade, Tailwind CSS v4, Alpine.js, `html5-qrcode`
- **QR & Ekspor:** `chillerlan/php-qrcode`, `barryvdh/laravel-dompdf`, OpenXML `.xlsx` generator berbasis `zlib`
- **Database:** MySQL (default lokal) / SQLite (`:memory:` untuk test)
- **Pengujian & Gaya Kode:** Pest 5, Laravel Pint

## Prasyarat

- PHP 8.3+ dengan ekstensi `pdo_mysql`, `gd`, `dom`, `mbstring`, dan `zlib`
- Composer
- Node.js & npm
- MySQL 8+ (atau MariaDB)

## Instalasi Lokal

1. Pasang dependency PHP dan JavaScript:
   ```bash
   composer install
   npm install
   ```

2. Salin file konfigurasi dan buat application key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Sesuaikan koneksi MySQL di `.env` (pastikan database `absensi_malaka` sudah dibuat):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=absensi_malaka
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. Jalankan migrasi dan seeder awal:
   ```bash
   php artisan migrate --seed
   ```

5. Build asset frontend dan jalankan server lokal:
   ```bash
   npm run build
   php artisan serve
   ```
   Untuk mode pengembangan dengan hot-reload Vite, jalankan `npm run dev` di terminal terpisah.

## Akun Awal (Seeder)

Setelah menjalankan `php artisan migrate --seed`, masuk sebagai Super Admin dengan kredensial berikut:

- **NIM:** `superadmin`
- **Password:** `password`

Saat login pertama kali, sistem otomatis mengarahkan ke halaman ganti password wajib sebelum dapat mengakses beranda.

## Pengujian & Format Kode

Test suite berjalan di SQLite `:memory:` sesuai `phpunit.xml`, sehingga tidak menghapus data di database MySQL lokal.

```bash
php artisan test
vendor/bin/pint
```

## Catatan Deploy Produksi

- **HTTPS wajib aktif:** akses kamera HP lewat browser (`navigator.mediaDevices.getUserMedia`) hanya diizinkan pada origin `https://` (atau `localhost`). Tanpa HTTPS, anggota otomatis diarahkan menggunakan tab **Kode manual**.
- Pastikan `.env` produksi menggunakan `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`, asset sudah dibuild dengan `npm run build`, dan asset statis Livewire sudah dipublish (`php artisan livewire:publish --assets`) agar server web (Nginx/Apache) tidak mengembalikan `404` pada file `.js` Livewire.
- Zona waktu aplikasi sudah diatur ke `Asia/Jakarta` dan locale ke `id`.

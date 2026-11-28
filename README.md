# PawCare — Pet Hotel & Grooming

Aplikasi fullstack berbasis Laravel 12 untuk booking pet hotel dan grooming, pengelolaan data, monitoring penitipan, riwayat grooming, dan pengingat jadwal otomatis. Kebutuhan diturunkan dari PR-01 sampai PR-22 pada dokumen PawCare.

## Teknologi

- Laravel 12, PHP 8.2+, MySQL 8+
- Blade, HTML, CSS responsif, JavaScript ringan
- Scheduler Laravel untuk pengingat harian
- Notifikasi database dan email SMTP
- Docker Compose untuk development dan VPS

## Cakupan fitur yang diimplementasikan

| Kebutuhan | Implementasi |
|---|---|
| PR-01/02 Akun dan akses | Registrasi pelanggan, login/logout, role `customer` dan `admin`, middleware untuk panel admin |
| PR-03/04 Profil hewan | Tambah, ubah, lihat, dan hapus data yang belum punya riwayat booking; nama, jenis, ras, usia, catatan, interval grooming opsional |
| PR-05 Katalog layanan | Pet hotel/grooming dan tarif ditampilkan kepada pelanggan |
| PR-06/07 Booking | Pet hotel dengan tanggal masuk/keluar; grooming dari slot yang dibuat admin |
| PR-08 Status booking | Pelanggan melihat detail, jadwal, estimasi biaya, status dan monitoring |
| PR-09 Ketersediaan | Kapasitas hotel per rentang malam, kapasitas slot grooming, jadwal tutup, pengecekan di dalam transaksi dengan row lock |
| PR-10 Data pelanggan/hewan | Admin melihat profil pelanggan, hewan, serta riwayat booking |
| PR-11 Layanan/tarif | Admin membuat, mengubah, menonaktifkan, dan menghapus layanan yang belum dipakai |
| PR-12 Jadwal/kapasitas | Admin mengatur slot grooming, kapasitas slot, dan periode penutupan pet hotel; kapasitas hotel harian berada di data layanan |
| PR-13 Siklus booking | Admin mengonfirmasi, memulai layanan/penitipan, menyelesaikan, membatalkan, atau menolak booking sesuai status; pelanggan dapat membatalkan saat menunggu |
| PR-14/15 Monitoring | Petugas mencatat kondisi umum, aktivitas, dan waktu makan; pelanggan melihat linimasa per booking hotel |
| PR-16 Foto monitoring | Foto opsional disimpan secara privat dan hanya dapat dilihat pemilik booking atau admin |
| PR-17/18 Riwayat grooming | Menandai grooming selesai membuat catatan layanan per hewan yang dapat dilihat pelanggan |
| PR-19/20 Interval otomatis | Menggunakan interval yang diisi saat menyelesaikan booking, interval profil hewan, interval default layanan, lalu default 14 hari |
| PR-21 Pengiriman pengingat | Scheduler harian mengirim email dan notifikasi dalam aplikasi sekali saat jatuh tempo; pengingat dibatalkan bila ada booking grooming baru sebelum tanggal tersebut |
| PR-22 Tampilan pengingat | Pengingat tampil di dashboard, daftar pengingat, dan notifikasi dengan tautan booking ulang |

Pengingat hanya memberi informasi jadwal perawatan. Tidak ada diagnosis medis, sensor/IoT, atau penilaian kesehatan hewan.

## Batas fitur

Sesuai dokumen, versi ini tidak memuat pembayaran online, notifikasi WhatsApp, ulasan/penilaian, analitik lanjutan, layanan selain pet hotel dan grooming, atau diagnosis medis. Pembayaran mengikuti kebijakan pengelola dan dikonfirmasi di luar aplikasi. Harga dan kapasitas layanan tidak diisi dengan angka asumsi karena dokumen tidak menetapkan tarif usaha.

## Jalankan dengan Docker

1. Salin `.env.example` menjadi `.env`.
2. Untuk Compose, atur `DB_HOST=db`, `APP_URL=http://pawcare.test`, dan `SESSION_SECURE_COOKIE=false` untuk lokal. Ganti `DB_PASSWORD` serta `MYSQL_ROOT_PASSWORD` dengan password unik. Isi SMTP (`MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`) agar email reset kata sandi dan pengingat dapat terkirim. Jangan gunakan kredensial contoh pada hosting publik.
   Pastikan hostname lokal diarahkan ke komputer sendiri dengan menambahkan `127.0.0.1 pawcare.test` ke file hosts jika belum ada.
3. Jalankan:

   ```bash
   docker compose up -d --build
   docker compose exec app php artisan key:generate
   docker compose up -d --force-recreate app
   docker compose exec app php artisan migrate --force
   ```

4. Buat akun admin lewat prompt interaktif:

   ```bash
   docker compose exec app php artisan pawcare:make-admin admin@domainanda.id
   ```

   Kata sandi diminta secara tersembunyi. Tidak ada akun admin default yang berisiko tertinggal di production.
   Setelah masuk ke panel, gunakan menu **Pengelola** untuk membuat, memperbarui, atau mencabut akun admin lain. Akun yang sedang digunakan dan admin terakhir tidak dapat dihapus.
5. Buka `http://pawcare.test`, masuk sebagai admin, lalu tambahkan katalog, tarif, kapasitas, dan slot jadwal sesuai operasional pengelola. Nginx menerima koneksi di port 80; Apache tetap dapat diakses langsung melalui `http://localhost:8080`.
6. Tambahkan cron pada host agar scheduler Laravel berjalan setiap menit (pengingat dikirim pukul 09.00 Asia/Jakarta):

   ```cron
   * * * * * cd /path/ke/pawcare-laravel && docker compose exec -T app php artisan schedule:run >> /dev/null 2>&1
   ```

## Deploy pada shared hosting atau VPS

1. Siapkan PHP 8.2+, Composer 2, MySQL 8, serta ekstensi PHP: `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, dan `bcmath`.
2. Upload source dan jalankan `composer install --no-dev --prefer-dist --optimize-autoloader`.
3. Salin `.env.example` ke `.env` dan isi nilai produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, database MySQL, SMTP, serta `SESSION_SECURE_COOKIE=true`. Jalankan `php artisan key:generate` setelah `.env` tersedia.
4. Atur document root domain ke folder `public/`. Jangan paparkan folder proyek, `storage/`, maupun `.env` sebagai document root.
5. Pastikan PHP dapat menulis ke `storage/` dan `bootstrap/cache/`, lalu jalankan:

   ```bash
   php artisan migrate --force
   php artisan storage:link
   php artisan optimize
   php artisan pawcare:make-admin admin@domainanda.id
   ```

6. Pasang cron scheduler:

   ```cron
   * * * * * cd /path/absolut/pawcare-laravel && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
   ```

7. Pastikan HTTPS aktif, SMTP diizinkan provider, zona waktu server Asia/Jakarta, serta backup database dan file `storage/` dijadwalkan.

### Catatan operasional

- Pet hotel ditagih per malam; tanggal keluar tidak dihitung sebagai malam inap.
- Kapasitas pet hotel diatur pada data layanan. Pengelola dapat menutup rentang tanggal melalui menu Jadwal.
- Slot grooming harus dibuat pada menu Jadwal. Aplikasi menolak jadwal yang bertumpuk dan slot yang sudah penuh.
- Pengingat dibentuk ketika admin menandai grooming selesai. Scheduler perlu berjalan, dan SMTP harus valid untuk mengirim email.
- Foto monitoring tersimpan privat. Akses file melewati pemeriksaan role dan kepemilikan booking.
- `.env` mengandung rahasia dan tidak boleh dimasukkan ke repositori.

## Struktur utama

- `app/Http/Controllers/Customer` — portal pelanggan, profil hewan, booking
- `app/Http/Controllers/Admin` — panel pengelolaan
- `app/Services/BookingAvailability.php` — validasi kapasitas dan jadwal
- `app/Console/Commands/SendGroomingReminders.php` — pengiriman reminder
- `database/migrations` — skema akun, hewan, layanan, booking, monitoring, riwayat, reminder
- `resources/views` — tampilan Blade


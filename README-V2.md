# PawCare V2 — revisi alur booking

Basis: source code ZIP dari pengguna (Laravel 12, Blade, MySQL, Docker Compose).

## Perubahan
- Beranda menampilkan dua kategori: Pet Hotel dan Grooming. Katalog dapat difilter; paket, tarif dan fasilitas tetap dikelola admin melalui kolom deskripsi yang sudah ada.
- Booking 4 langkah: paket, profil kucing, jadwal, konfirmasi/pembayaran. Slot Grooming diambil melalui endpoint terautentikasi. Biaya dihitung kembali oleh backend.
- Profil kucing memiliki `cat_class` (ras/nonras) dan `coat_type` (short/long). Data lama tidak diisi otomatis; pelanggan melengkapinya sebelum booking berikutnya.
- `config/booking.php`: jam kerja, interval, buffer, kapasitas bersama, durasi tambahan bulu panjang, hari tutup, dan batas reservasi. Data jadwal lama dipertahankan. Slot baru tidak perlu dibuat dalam tabel `service_schedules`.
- Grooming menyimpan perkiraan selesai dan akhir waktu reservasi termasuk buffer. Kapasitas dihitung lintas paket. Hotel dihitung per malam, dengan kapasitas gabungan semua paket. Lock pada baris paket di dalam transaksi MySQL menserialisasi pembuatan booking melalui controller baru.
- Menu dan endpoint mutasi jadwal admin dihilangkan. Harga/fasilitas/durasi paket tetap dapat dikelola admin.
- Midtrans, OAuth Google, riwayat, pengingat, monitoring dan Docker tetap tersedia sebagai integrasi lama. Checkout mencegah pembuatan token baru untuk booking batal/ditolak.

## Asumsi operasional (ubah sebelum produksi)
`config/booking.php`: 09:00–17:00 setiap hari, interval 30 menit, buffer 15 menit, 1 groomer, 5 kandang bersama, check-in 14:00, check-out 12:00, maksimum 30 malam, booking hingga 30 hari ke depan, tambahan 30 menit bulu panjang. Tidak ada perubahan tarif maupun penghapusan paket lama otomatis; nonaktifkan paket berlebih dari admin. Harga tidak dibedakan menurut ras karena belum ada aturan bisnis.

## Pemasangan ke project yang sudah berjalan
1. Cadangkan source dan database. Jangan jalankan `migrate:fresh`, `db:wipe` atau `docker compose down -v`.
2. Salin isi ZIP ke project lama (merge/overwrite file), pertahankan `.env`, `.git`, serta volume database/storage lama. Arsip tidak berisi `.env`, vendor, atau database.
3. Sesuaikan `config/booking.php`. Pastikan kapasitas yang baru sesuai dengan reservasi lama. Bila ada jadwal penutupan lama, pindahkan tanggal penutupan ke konfigurasi; tabel jadwal lama tidak lagi menjadi sumber ketersediaan.
4. `docker compose up -d --build app`
5. `docker compose exec app php artisan optimize:clear`
6. `docker compose exec app php artisan migrate --force`
7. `docker compose exec app php artisan route:list --path=booking`
8. Uji di database staging dahulu sebelum deploy production.

## Verifikasi dan batasan
- PHP lint dilakukan, tetapi dependency `vendor` dan Composer tidak tersedia di lingkungan pengerjaan; migrasi, rendering Blade, database/MySQL, OAuth dan Midtrans belum diuji end-to-end.
- Pemesanan hotel diperiksa saat submit, belum ada kalender ketersediaan langsung. Status tracking lama dipertahankan; status siap dijemput tersendiri belum dibuat.
- Pending Midtrans tetap memegang kapasitas sampai status terminal diterima atau dibatalkan. Belum ada expiry/reconciliation otomatis 15 menit; jangan melepaskan slot berdasarkan timer lokal tanpa verifikasi gateway.
- Reservasi tidak mengizinkan grooming bertumpuk untuk kucing yang sama; kapasitas >1 menggunakan hitung overlap konservatif (dapat menolak beberapa slot yang sebenarnya dapat dialokasikan).
- Kapasitas hotel menggunakan pool bersama, bukan inventaris kamar per tipe. Perubahan asumsi kapasitas tidak otomatis memigrasi booking lama.
- Belum mengimplementasikan reschedule mandiri, pelaporan pendapatan baru, notifikasi siap jemput, atau verifikasi email baru. Fitur lama dipertahankan.

## Checklist UAT
- Buka katalog tanpa login; klik paket, login dan kembali ke booking.
- Tambahkan/ubah kucing ras/nonras, pendek/panjang; pastikan profil tersimpan.
- Pilih grooming; cek estimasi dan slot yang overlap; coba submit bersamaan dari dua akun (MySQL).
- Pilih hotel beberapa malam; cek tarif, batas kapasitas dan tanggal check-out.
- Uji Midtrans sandbox: sukses, gagal, expired, callback duplikat, batal lalu callback terlambat; uji tunai.
- Uji akses booking/profil milik pengguna lain, admin, monitoring dan histori.
- Uji UI pada HP dan desktop. Pastikan migration berjalan di salinan database produksi.

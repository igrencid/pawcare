# PawCare V9 — release candidate

## Baseline dan batasan
Paket dibangun ulang dari ZIP V8 (`934e160` baseline), patch koreksi (`11edcfd`) dan `pawcare-v8-email-hotfix.patch`. Bukan checkout langsung dari production. Patch harus cocok dengan file V8+hotfix yang benar; jika tidak cocok, berhenti. Tidak ada penggantian `.env`, APP_KEY, API Resend, Midtrans atau Google OAuth. Tidak ada deployment aktual atau pengiriman nyata selama pembuatan paket.

## Instalasi tanpa pengujian lokal
1. Pastikan `main` benar-benar berisi hotfix V8 dan tidak ada perubahan lokal. Dari WSL:

```sh
cd ~/perkuliahan/pawcare
git status --short
git fetch origin
git switch main
git pull --ff-only origin main
git switch -c v9-release
# Sesuaikan lokasi ZIP dan extract ke /tmp/pawcare-v9.
python3 /tmp/pawcare-v9/apply-v9.py
# Periksa diff dan commit, tidak perlu build/test Docker lokal.
git diff --check
git add -A
git commit -m "feat: PawCare V9 operations and stability"
git push -u origin v9-release
```

2. Jalankan cloud CI exact commit: `gh run list --branch v9-release --commit "$(git rev-parse HEAD)" --limit 5`. Bila tidak otomatis muncul: `gh workflow run pawcare-v8-ci.yml --ref v9-release`. Pantau run terbaru `gh run watch --exit-status`. CI menguji regression, MySQL synthetic upgrade V8 ke V9, kompilasi Blade dan route, serta screenshot desktop/mobile. Buka artifact screenshot untuk review visual. Tidak ada kredensial production dalam CI.
3. Jalankan `bash scripts/v9-deploy-preflight.sh` (read-only). Script tidak menghapus image, tidak melakukan migration atau deploy. Periksa slot registry (PawCare sebelumnya memiliki cap 50), pertahankan image production aktif dan rollback. Hindari deployment tambahan yang sama.

## Database dan worker
- Buat backup Railway production terbaru yang dapat dipulihkan, simpan secara privat. Periksa migration sebelumnya; target **24** total jika V8 memiliki 23. Jika production masih 21, dua migration V8 dan satu V9 perlu diterapkan secara berurutan. Lakukan rehearsal pada clone terisolasi; jangan upload data pelanggan ke CI.
- Gunakan runtime V9 di Railway (Dockerfile.worker) atau one-off runner cloud privat dengan APP_KEY lama dan koneksi DB yang benar. `php artisan migrate --force` lalu `php artisan migrate:status` dan `php artisan pawcare:release-check --production` untuk web environment. Worker dapat memakai release-check tanpa flag production apabila tidak memiliki Midtrans/HTTP settings; web wajib melakukan check production. Migration bukan bagian dari Docker build.
- Jangan hidupkan worker sebelum antrean lama diperiksa. Jika worker belum tersedia, ikuti README-V8-DEPLOY.md untuk provisioning service `pawcare-worker`. Satu replica, nonaktifkan sleep, source yang sama. Pertahankan scheduler `php artisan schedule:work --verbose --no-interaction`. Vercel Hobby tidak cocok untuk kebutuhan cron per menit. Jika client memakai layanan komersial gunakan hosting yang sesuai. Worker menambah biaya. Periksa heartbeat di dashboard, serta uji pengingat pada akun milik sendiri. Email operasional tetap dicoba langsung setelah commit dan tidak perlu membuka log atau menunggu worker. Resend gagal/uncertain tidak dianggap delivered; retry tetap membutuhkan worker. Tidak ada pengiriman ulang historis otomatis.
- V9 menambah email verifikasi bertanda tangan (default otomatis saat register production; `PAWCARE_AUTO_VERIFY_EMAIL=false` menonaktifkan otomatis). Akun lama tetap bisa masuk dan dapat meminta verifikasi lewat dashboard. Bukan enforcement verifikasi pada booking, untuk menghindari lockout/regresi. Pertahankan API key Resend serta MAIL_MAILER, MAIL_FROM_ADDRESS yang sudah benar.

## Promosi ke production
Setelah CI sukses, backup/rehearsal/migration dan worker siap, cek screenshot dan registry. `git switch main && git merge --ff-only v9-release && git push origin main`. Vercel Git integration membangun otomatis. Jangan jalankan `vercel --prod` bersamaan. Periksa `vercel ls --environment production` dan `vercel inspect https://www.pawcare.web.id`. Uji website serta email pickup, completion, monitoring, perubahan jadwal, reminder. Gunakan akun uji, bukan pelanggan nyata. Jangan membuat tag final sebelum UAT. Jika build gagal, baca log deployment spesifik, bukan push ulang tanpa diagnosis.

## Perilaku baru dan keputusan
- Reschedule mandiri: hanya confirmed/unpaid/pay_at_store, belum mulai. Harga dan durasi hotel tetap; kapasitas divalidasi lagi dengan service locks, booking sendiri dikecualikan. Booking online/lunas harus ditangani pengelola. Event email memakai ID unik per perubahan.
- Riwayat status baru dicatat sejak migration; tidak merekonstruksi histori lama. Alasan pembatalan opsional dan dapat dilihat pemilik booking. Pengarsipan tidak menghapus transaksi.
- Laporan per tanggal dibuat mencakup arsip, count, nilai booking lunas dan refund counts. Bukan pendapatan neto, tidak menghitung biaya provider atau nilai refund parsial. CSV kompatibel Excel; cetak/PDF lewat browser maksimal 500 baris, CSV lengkap. Bukan file .xlsx atau PDF server-generated.
- Pengaturan bisnis: jam buka/tutup, hari kerja grooming/Day Care, tanggal libur, alamat, WhatsApp, dan galeri URL HTTPS. Booking lama tidak diubah. Galeri belum memiliki upload objek sendiri; gunakan hosting gambar terpercaya. Pengaturan dibatasi Gate manage-staff.
- Rating satu per booking selesai; pemilik dapat mengubah ulasannya. Katalog hanya menampilkan agregat rating, bukan komentar publik yang belum dimoderasi.
- Google Calendar pribadi: sinkronisasi eksplisit lewat tombol existing Google Calendar; event ID stabil, perubahan dan pembatalan diproses pada sync berikutnya. Recurrence personal menggunakan occurrence berikutnya, bukan recurring Google event otomatis. Sinkronisasi dibatasi 10 item/15 detik per request. Bukan continuous sync. Integrasi Google aktual belum diuji. Pengingat rekomendasi grooming lama tetap harian, pengingat pribadi H-1 jam dengan worker.
- PWA manifest dan icon, service worker network-only. Tidak menyimpan halaman privat atau data pembayaran di cache. Tidak ada offline booking atau web push. Installability perlu pengujian browser.
- UI refinement meliputi CSS bersama, hero, dashboard, detail booking, laporan, pengaturan, foto monitoring, form dan katalog. Tidak ada redesign pixel-by-pixel semua halaman. Mobile/desktop screenshot belum dihasilkan sampai CI.
- Voucher/promo, loyalty dan multi-outlet **belum diimplementasikan**. Perlu aturan diskon, penebusan, refund, ledger loyalty, dan isolasi outlet serta kapasitas per outlet. Jangan mengaktifkan fitur keuangan baru tanpa regression test. Audit security, performance, load dan concurrency aktual juga belum selesai; target Core Web Vitals belum diukur.

## Rollback
Rollback web ke deployment V8 yang sudah terverifikasi, pertahankan APP_KEY dan DB. Rollback worker jika perlu; periksa antrean dan reminder sebelum menghidupkan worker lama. Migration V9 additive; jangan drop tabel atau restore backup secara membabi buta (transaksi baru mungkin sudah ada). Pastikan data tetap utuh.

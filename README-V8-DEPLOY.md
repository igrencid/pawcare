# PawCare V8 — panduan release cloud

Baseline: `934e160634ff489d8d9f2aeebc2483ac65519721`. V8 menambah dua migration (target 23 migration total apabila production V7 memiliki 21). Tidak ada perubahan pada migration lama atau kredensial. Paket ini tidak pernah menjalankan migration Railway production, mengirim email nyata, atau melakukan deployment. PHP lint dan pemeriksaan paket dilakukan; PHPUnit, MySQL dan browser CI baru akan menghasilkan bukti setelah workflow dijalankan di GitHub.

## 1. CI cloud, tanpa Docker lokal

Jalankan installer pada repository yang bersih dan masih di commit baseline. Installer membandingkan hash, membuat backup file yang akan diganti di luar repository dan tidak mengubah `.env`, `.vercel`, database, atau Git remote. Setelah itu:

```sh
cd ~/perkuliahan/pawcare
git switch -c v8-release
git add -A
git diff --cached --check && git commit -m "feat: PawCare V8 reliable email reminders and UI refinement"
git push -u origin v8-release
```

Pastikan `.github/workflows/pawcare-v8-ci.yml` ikut ter-commit. Jika GitHub menolak update workflow, gunakan kredensial yang memiliki izin workflow yang sesuai; jangan memasukkan token ke command history atau chat.

Buka GitHub Actions, workflow `PawCare V8 CI` untuk branch `v8-release`. Workflow menguji PHPUnit, migration MySQL baru, kompilasi Blade/route dan browser desktop/mobile dengan data sintetis; screenshot tersedia sebagai artifact `pawcare-browser-screenshots`. CI tidak memakai database production dan tidak memanggil API nyata. Lulus CI bukan bukti bahwa email benar-benar masuk Gmail. Periksa screenshot sebelum promosi release. `vercel.json` menonaktifkan auto-deployment branch `v8-release` untuk menghemat registry; konfirmasi pengaturan Git Vercel dan tidak ada build tak terduga. Jangan menyambungkan Preview ke database production. Jika ingin preview Vercel, buat project/environment terisolasi dan database staging sendiri serta email sandbox, dengan mempertimbangkan kuota registry.

## Koreksi V8 setelah commit 1ac2752

Terapkan patch koreksi pada branch `v8-release` sebelum deployment. Tidak ada migration tambahan di luar dua migration V8. Email operasional baru dipicu setelah transaksi berhasil dan menggunakan Resend yang sama (`MAIL_MAILER=resend`, `RESEND_API_KEY`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`). Invoice tetap jalur Laravel + outbox; scheduler diperlukan untuk invoice, pengingat dan retry. `PAWCARE_IMMEDIATE_NOTIFICATIONS` default aktif di luar testing; jangan set false di web production. Jangan mengganti API key yang masih valid. Pastikan alamat pengirim terverifikasi dan API key mengizinkan pengiriman ke penerima eksternal. Batas timeout request 10 detik untuk Resend; verifikasi runtime hosting dan webhook Midtrans. Kegagalan atau hasil ambigu tidak boleh ditampilkan sebagai email delivered.

Sebelum mengaktifkan worker, tinjau antrean pending V7 (jenis, umur, booking dan status) dan preferensi pengingat lama. Jangan mengaktifkan pengiriman massal yang sudah basi. Event historis berstatus sent/cancelled/review tidak otomatis diputar ulang. Jangan mengirim ulang tanpa pemeriksaan Resend. Pengingat yang sudah dibatalkan tidak diproses. Untuk perubahan preferensi lama, komunikasikan kebijakan baru kepada pelanggan; jangan gunakan pengingat sebagai kanal promosi.

## 2. Backup dan provisioning worker

Setelah CI hijau, verifikasi schema production saat ini (21 migration, semua Ran) dan buat backup Railway terbaru yang dapat dipulihkan. Jadwalkan maintenance yang terkoordinasi, lindungi callback pembayaran; jangan gunakan `migrate:fresh` atau `migrate:rollback` pada production. Idealnya lakukan rehearsal terhadap clone database production di environment Railway staging (privat, tanpa email worker dan tanpa credential Midtrans produksi), lalu jalankan migration baru. Jangan menyimpan dump data pelanggan di GitHub atau artifact CI.

Di Railway buat service **baru** di project/environment yang sama dengan MySQL. Jangan mengganti service MySQL. Hubungkan repo yang sama (`igrencid/pawcare`), pilih branch `v8-release` dan satu replica. Jangan aktifkan public domain pada worker, dan nonaktifkan sleep/serverless untuk service scheduler. Atur service Variables:

| Variable | Nilai |
|---|---|
| RAILWAY_DOCKERFILE_PATH | Dockerfile.worker |
| APP_ENV | production |
| APP_DEBUG | false |
| APP_URL | https://www.pawcare.web.id |
| APP_TIMEZONE | Asia/Jakarta |
| APP_KEY | Salin APP_KEY production yang **sama**, jangan generate baru |
| DB_CONNECTION | mysql |
| DB_HOST | Referensi host private service MySQL (mis. `${{MySQL.MYSQLHOST}}`, sesuaikan nama service) |
| DB_PORT | Referensi port private service MySQL (mis. `${{MySQL.MYSQLPORT}}`) |
| DB_DATABASE | Referensi MYSQLDATABASE service MySQL |
| DB_USERNAME | Referensi MYSQLUSER service MySQL |
| DB_PASSWORD | Referensi MYSQLPASSWORD service MySQL |
| CACHE_STORE | database |
| SESSION_DRIVER | database |
| QUEUE_CONNECTION | database |
| PAWCARE_REMINDERS_ENABLED | true |
| MAIL_MAILER | resend |
| RESEND_API_KEY | Secret Resend yang valid |
| MAIL_FROM_ADDRESS | Alamat pengirim pada domain yang sudah diverifikasi Resend |
| MAIL_FROM_NAME | PawCare |
| LOG_CHANNEL | stderr |
| PAWCARE_MONITORING_DISK | database |
| PAWCARE_STAFF_MANAGER_IDS | 7 (pastikan admin masih benar) |

Gunakan Railway variable reference UI untuk DB, jangan mengetik password dalam Git. Tambahkan setting Google OAuth/Calendar yang diperlukan apabila worker harus menyinkronkan rekomendasi lama; jangan gunakan credential sandbox untuk production atau sebaliknya. Worker tidak memerlukan port HTTP. Jika tersedia, set `Pre-Deploy Command` menjadi `php artisan migrate --force && php artisan pawcare:release-check` **hanya setelah backup, CI, rehearsal dan maintenance siap**. Start command default Dockerfile adalah `php artisan schedule:work --verbose --no-interaction`. Jangan memakai build command untuk migration. Jika pre-deploy command tidak tersedia, lakukan migration via shell Railway service yang terhubung pada DB production setelah pemeriksaan, sebelum start worker/web V8. Tidak perlu Docker build di WSL.

Periksa log Railway: semua migration DONE, 23 tercatat, scheduler berjalan dan `PawCare V8 scheduler heartbeat` muncul tiap menit. Worker dapat mengirim antrean lama yang masih pending ketika aktif; periksa antrean sebelum start dan setujui pengiriman yang masih relevan. V8 tidak otomatis replay email yang sudah cancelled/review/sent atau Health Alert historis. Jangan mengulang event lama secara massal.

## 3. Resend dan deployment web

Verifikasi pengirim dan domain di Resend. Buat webhook untuk `https://www.pawcare.web.id/webhooks/resend`, pilih event sent, delivered, delivery_delayed, bounced, complained, failed, suppressed jika tersedia. Salin signing secret `whsec_...` ke Vercel production sebagai `RESEND_WEBHOOK_SECRET` (bukan API key). Endpoint baru aktif setelah web V8 terpasang; jika Resend mengharuskan endpoint aktif dulu, buat webhook setelah deployment, lalu redeploy sekali untuk konfigurasi secret bila dibutuhkan atau buat endpoint staging dulu. Jangan mengirim secret ke chat. Webhook memverifikasi raw body, timestamp dan signature. Delivery record baru dapat dilihat di Admin → Pengiriman email. Tidak menyimpan body webhook atau alamat penerima dalam tabel tracking.

Vercel: pertahankan environment production V7 termasuk APP_KEY, Midtrans, Resend, SESSION_SECURE_COOKIE=true, PAWCARE_MONITORING_DISK=database, PAWCARE_STAFF_MANAGER_IDS=7, DB Railway yang benar. Jangan gunakan `db` (host Docker lokal). Periksa kapasitas registry dengan `vercel vcr image ls dockerfile 2>&1 | grep -c 'image_'`. Jangan hapus image aktif/rollback. Jika kuota penuh, gunakan dashboard/provider untuk mengidentifikasi image yang benar-benar tidak digunakan atau sesuaikan plan sebelum deploy. Vercel Hobby hanya untuk nonkomersial; gunakan plan sesuai penggunaan client. Worker Railway membutuhkan resource dan dapat dikenai biaya.

Setelah CI, backup, migration dan worker terverifikasi, serta konfigurasi web siap:

```sh
git switch main
git merge --ff-only v8-release
git push origin main
vercel ls --environment production
vercel inspect https://www.pawcare.web.id
```

GitHub memicu deployment otomatis apabila terhubung. Jangan menjalankan `vercel --prod` tambahan. Konfigurasi V8 menghapus cron Vercel agar hanya worker Railway yang menjalankan scheduler, jadi jangan promote web V8 sebelum worker berjalan. Endpoint cron lama tetap tersedia dengan secret untuk penanganan operasional. Hindari menambahkan worker kedua pada database yang sama tanpa desain locking bersama.

## 4. Verifikasi setelah deploy

- Admin login, booking detail, pengamatan normal/attention/urgent, pickup, selesai, customer notification dan tampilan smartphone.
- Buat pengingat pribadi memakai akun uji milik sendiri: contoh jadwal 14:00 WIB, lead 60 menit, target 13:00 WIB. Untuk pengujian cepat, gunakan jadwal beberapa menit di masa depan; aplikasi mencoba mengirim pada siklus berikutnya karena jendela satu jam sudah lewat. Pastikan tidak ada pengiriman sebelum waktu target normal dan tidak ada duplikasi saat scheduler berjalan lagi.
- Email baru Health Alert dan tindak lanjut, pickup, completed, status lain dan personal reminder harus masuk Gmail akun uji. Periksa status provider di dashboard Resend dan Admin → Pengiriman email. `Delivered` = server penerima menerima pesan, bukan jaminan inbox atau dibaca. Periksa Spam/Promotions dan domain DNS.
- Jangan mengirim email ulang berstatus `review` sebelum melihat dashboard Resend. Retry kegagalan eksplisit dibatasi 3. Timeout/5xx/claim stale memerlukan pemeriksaan agar tidak menduplikasi pesan. Invoice lama masih menggunakan transport Laravel; tracking webhook baru mencakup event operasional V8 dan personal reminder, bukan invoice/legacy daily reminder. Resend idempotency key tidak menjamin exactly-once tanpa batas waktu.
- Pengingat rekomendasi grooming lama tetap mempertahankan jadwal harian dan Google Calendar. Untuk tanggal + jam serta H-1 jam gunakan **Pengingat pribadi**. Pengingat pribadi bukan booking dan belum sinkron ke Google Calendar; recurrence mingguan/bulanan sederhana; jika tanggal bulanan tidak ada, gunakan tanggal terakhir bulan tersebut. Pengingat aktif dikirim melalui kedua channel; preferensi channel lama tidak lagi digunakan. Informasikan perubahan ini kepada pelanggan dan sediakan pembatalan pengingat sebelum worker diaktifkan. Jika worker down sampai jadwal lewat, occurrence dianggap expired; tidak ada email telat yang dikirim sebagai pengingat mendatang.
- Urgent tetap membutuhkan kontak langsung pemilik/dokter; email bukan saluran darurat.
- Tag `v8.0.0` hanya setelah UAT dan integrasi aktual lulus.

## 5. Rollback

Jika web V8 gagal, gunakan deployment V7 yang diketahui sehat dari Vercel (pastikan image masih tersedia), bukan drop database. Hentikan/rollback worker V8 jika ia menyebabkan masalah pengiriman. Jangan restore snapshot ke production tanpa rencana mempertahankan transaksi baru dan rekonsiliasi Midtrans; dua migration V8 bersifat additive. Pastikan V7 cron kembali aktif bila worker dihentikan. Tabel V8 dapat dibiarkan untuk menjaga riwayat pengingat. Jaga APP_KEY dan database backup.

## Batasan

Paket ini berfokus pada UI kontrol form global, monitoring, notifikasi, pengingat dan pengiriman email. Bukan redesign pixel-by-pixel seluruh halaman. Belum dilakukan visual review nyata, pengujian load/concurrency, audit penetrasi, validasi domain email dan deliverability aktual, atau deployment cloud. Koreksi email menambah notifikasi atas perubahan status pembayaran yang telah diverifikasi; verifikasi signature dan status provider tetap dipertahankan. Email akun password V7 belum memiliki verifikasi email wajib; sebelum operasional publik perlu menilai mitigasi penyalahgunaan (rate limit, verifikasi email, kuota). Admin delivery center bersifat read-only, review/resend manual melalui provider belum diotomatisasi. Tidak ada fitur web push atau WhatsApp. Perubahan jadwal booking tidak ditambahkan karena V7 tidak memiliki alur reschedule booking yang terpisah. Pengujian cloud merupakan gate release, bukan formalitas.

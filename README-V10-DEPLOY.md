# PawCare V10 — Clear & responsive UI

## Baseline dan scope
Patch dibuat dari `pawcare-v9-release-candidate.zip` (source V9 yang pengguna pasang sebagai commit `2c14db3`). Perubahan presentation layer, asset, CI dan preflight. Tidak mengubah app/controllers, models, services, routes, payment gateway, Resend, Google OAuth, scheduler atau database migrations. Tidak ada migration baru V10. Seluruh halaman yang memakai `layouts.app` mendapatkan design system baru; halaman prioritas juga diubah markup/layout-nya. Admin login dan error layout yang terpisah diselaraskan. Bukan redesign manual pixel-per-pixel setiap halaman. Tidak ada fotografi fasilitas buatan atau klaim bisnis baru.

## Instalasi (WSL, tanpa build/test lokal)
1. Pastikan repository bersih (`git status --short`) dan main telah memuat V9. Extract ZIP ke `/tmp/pawcare-v10`.
2. `git switch main && git pull --ff-only origin main && git switch -c v10-release`
3. `git apply --check /tmp/pawcare-v10/pawcare-v10.patch && git apply /tmp/pawcare-v10/pawcare-v10.patch`
4. `git diff --check && git add -A && git commit -m "feat: PawCare V10 clear responsive design system" && git push -u origin v10-release`
5. `gh run list --branch v10-release --commit "$(git rev-parse HEAD)" --limit 3` lalu `gh run watch <RUN_ID> --exit-status` dengan ID run terbaru. Jangan memakai CI commit lama. Nama workflow di branch V10 adalah PawCare V10 CI; nama di branch default mungkin masih V9. Workflow file tetap `pawcare-v8-ci.yml` untuk kompatibilitas preflight.
6. Jika sukses, unduh screenshot dan laporan axe melalui Actions artifact `pawcare-browser-screenshots`. Periksa laporan aksesibilitas dan screenshot; keberhasilan CI tidak otomatis berarti WCAG AA atau skor 95/100.

## Promosi production
Vercel preview `v10-release` tidak otomatis dibangun. Tidak perlu `vercel --prod` jika integrasi Git main aktif. Jalankan `bash scripts/v10-deploy-preflight.sh` pada branch release, pastikan registry cukup dan CI terbaru lulus. Script read-only.

**Penting:** database production terakhir terverifikasi masih 21 migration (V7). V10 tetap membutuhkan semua 24 migration V9. Jalankan pemeriksaan schema read-only dengan host/port/nama database/pengguna Railway yang valid, misalnya dari dashboard Railway. Script akan meminta password secara tersembunyi; tidak menyimpannya dalam repository:

```bash
RAILWAY_DB_HOST=HOST_RAILWAY RAILWAY_DB_PORT=PORT_RAILWAY RAILWAY_DB_NAME=railway RAILWAY_DB_USER=root bash scripts/v10-check-schema.sh
```

Ganti host dan port dengan endpoint publik Railway yang sudah diverifikasi. Memakai image mysql:8.4 hanya untuk query read-only, bukan build/test aplikasi lokal. Jika pemeriksaan gagal karena migration belum lengkap, selesaikan migration V9 sesuai panduan V9, dengan backup terbaru dan maintenance, kemudian periksa ulang. Jangan jalankan migrate:fresh atau rollback tabel. Script tidak membuat atau mengubah tabel.

Setelah CI, review visual, schema check, dan konfigurasi hosting sesuai (worker tetap diperlukan untuk reminder), jalankan:

```bash
git switch main && git merge --ff-only v10-release && git push origin main
vercel ls --environment production
vercel inspect https://www.pawcare.web.id
```

Pertahankan image active dan rollback. Jika gagal karena registry penuh, bersihkan hanya image yang dipastikan tidak digunakan. Tidak perlu backup schema tambahan hanya karena patch UI ini (tidak ada perubahan database); jika migration lama masih diperlukan, backup terbaru tetap direkomendasikan. Jangan ubah APP_KEY/API key/Resend/Midtrans/Google OAuth. Vercel Hobby tidak boleh diasumsikan sesuai untuk penggunaan komersial. Jika UI bermasalah, rollback deployment ke versi V9 yang benar-benar sehat; jangan menghapus database.

## Validasi
- Pemeriksaan sintaks PHP sumber, JS, Bash, YAML, JSON, CSS dan patch dilakukan di environment pembuatan paket.
- Fixture HTML sintetis memakai CSS/JS aktual, diuji Chromium pada 320,390,768,1024,1100,1440,1920 px. Preview fixture bukan render Laravel/production.
- CI lama dipertahankan (PHPUnit, MySQL upgrade, Blade/route compile, browser smoke). CI V10 menambah cakupan rute pada 320 dan 1440, sampel rute pada viewport tambahan serta Chromium/Firefox/WebKit; menguji overflow, menu, sidebar, upload preview dan keyboard Escape. Axe report disimpan untuk review; WebKit adalah mesin browser, bukan bukti uji Safari pada perangkat nyata. Tidak ada data production/API nyata dalam CI.
- Pemeriksaan usability dengan pengguna nyata, manual screen-reader/keyboard menyeluruh, WCAG 2.2 AA, field Core Web Vitals, iOS/Android fisik, pengiriman email aktual, dan semua alur business end-to-end belum dijalankan. Skor kualitas 95/100 adalah target, bukan hasil. UI tidak memperbaiki worker yang belum aktif atau email provider yang gagal.
- Tidak ada fitur baru booking, transaksi, loyalty, voucher, multi-outlet, bahasa tambahan, atau upload aset bisnis. Desain mendukung teks Indonesia; bahasa tambahan memerlukan lokalisasi terpisah. Foto fasilitas memanfaatkan konfigurasi dan aset yang ada. Tidak semua halaman memiliki perubahan markup khusus.

PAWCARE STATIC ANIMATED SERVICE IMAGES

Isi paket ini adalah file pengganti dan 10 aset SVG animasi dari lampiran.

PASANG
1. Ekstrak folder pawcare-static ke root repository PawCare (folder yang berisi app/, public/, resources/).
2. Izinkan file-file di dalam paket menimpa file dengan path yang sama.
3. Pastikan kolom services.image_path sudah ada di database Production. Kolom ini sudah ditambahkan lewat query Railway sebelumnya.
4. Commit dan push ke main agar Vercel deploy ulang.
5. Buka Admin > Data layanan > Edit layanan. Pilih ilustrasi animasi lalu Simpan perubahan.
6. Beranda menampilkan tiga layanan aktif pertama, dengan ilustrasi animasi sesuai pilihan layanan.

CATATAN
- Ini memakai aset statis di public/images/services; tidak menggunakan unggah file maupun R2.
- Untuk mengganti pilihan ilustrasi, admin cukup pilih salah satu kartu animasi yang tersedia.
- Gambar lama dengan path R2/lokal otomatis memakai ilustrasi default sampai layanan diedit dan disimpan.
- StoreLayananRequest juga menyelaraskan kolom interval ke default_reminder_interval_days.

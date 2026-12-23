# Perbaikan nomor seri riwayat pemakaian ban

Perintah hanya melengkapi `nomor_seri` yang null/kosong/whitespace pada `stock_ban_usage_histories`. Nomor yang sudah terisi tidak diganti. Tidak perlu migrasi tambahan.

Simulasi untuk satu aktiva (cocok persis dengan `unit_name` riwayat):

```sh
php artisan ban:perbaiki-nomor-seri --aktiva=JKT700173
```

Terapkan setelah memeriksa laporan dan membuat backup database:

```sh
php artisan ban:perbaiki-nomor-seri --aktiva=JKT700173 --apply
```

Hilangkan `--aktiva` untuk memeriksa/memperbaiki seluruh aktiva:

```sh
php artisan ban:perbaiki-nomor-seri
php artisan ban:perbaiki-nomor-seri --apply
```

Saat apply, hentikan aktivitas/worker yang mengubah stok agar sumber audit tetap konsisten. Perintah menghitung ulang bukti dan menggunakan transaksi serta lock baris riwayat. Jalankan kembali tanpa `--apply` setelah selesai untuk memverifikasi hasil.

## Bukti dan batasan

- Mengikuti `source_type` dan `source_id` stok, bukan mencari ban lain dengan merek/ukuran sama.
- Menggunakan rekonstruksi snapshot pemakaian dari audit dan stok sumber; perubahan nomor seri sesudah pemakaian dibalik agar nomor sekarang tidak keliru disalin ke pemakaian lama.
- Mencocokkan ID audit jika tersedia, tanggal dan aktiva; jika bukti tidak lengkap atau hasilnya lebih dari satu nomor, status `unresolved` dan tidak diubah.
- Pemakaian aktif tanpa audit hanya dapat dicocokkan jika tanggal dan aktivanya sama dengan stok aktif. Perubahan langsung di database tanpa audit tidak dapat dibuktikan.
- Salinan pada `pemakaian_ban` dengan sumber riwayat yang sama ikut diisi jika kosong. Jika salinan sudah memiliki nomor berbeda dari bukti, kedua baris dilewati.
- Tanggal, kondisi, siklus, dan stok sumber tidak diubah. Tidak mengisi merek/ukuran/nama ban yang juga mungkin kosong pada snapshot lama.

Laporan JSONL pada `storage/logs/ban-nomor-seri-*.jsonl` berisi nilai sebelum perubahan, salinan pemakaian terkait, stok anchor, ID audit, dan hasil/usulan. Batasi akses laporan seperti akses log aplikasi. Simpan salinannya di tempat aman sebelum redeploy.

Jika proses gagal, transaksi dibatalkan; baris usulan yang sudah tertulis pada laporan belum tentu diterapkan. Skrip tidak memiliki perintah rollback otomatis; backup database dan nilai awal pada laporan tersedia untuk pemulihan terkontrol.

## Verifikasi lokal

Simulasi JKT700173: 21 riwayat, 7 repairable, 14 unchanged, 0 unresolved. Data belum diterapkan oleh skrip ini.

Pengujian:

```sh
php vendor/phpunit/phpunit/phpunit tests/Unit/TireCycleAuditTest.php tests/Feature/AuditTireUsageCyclesTest.php
```

7 tests, 44 assertions lolos. Meliputi dry run, apply pada SQLite in-memory, nomor seri historis yang berbeda dari nomor sekarang, salinan terkait, filter aktiva, konflik, tidak menimpa nomor terisi, dan pengulangan tanpa perubahan. Ada deprecation dari dependency Laravel Excel pada PHP 8.4 saat boot aplikasi.

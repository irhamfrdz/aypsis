# Audit dan perbaikan siklus pemakaian ban

## Sumber bukti dan temuan

Riwayat lama belum menyimpan kondisi/siklus. Audit log hanya mencatat kolom yang berubah, sehingga replay maju saja kehilangan kolom yang tidak berubah atau baseline sebelum audit pertama. Skrip menggabungkan replay maju dan mundur pada kejadian audit yang sama. Stok terkini menjadi anchor; setiap perubahan kondisi/jumlah kanisir di antaranya dibalik untuk mendapatkan nilai saat pemakaian lama. Jika masih ada konflik, baris dilewati.

Untuk stok tanpa audit, hanya pemakaian yang masih aktif dengan tanggal dan aktiva yang sama yang dapat dicocokkan dengan snapshot stok aktif. Nilai tersebut tidak dipakai untuk pemakaian lain. Rekonstruksi mengandalkan kelengkapan pencatatan aplikasi; perubahan langsung ke database tanpa audit tidak dapat dibuktikan oleh skrip.

Audit JSON menyimpan tanggal UTC. Backfill lama memotong string UTC sehingga beberapa tanggal mundur sehari. Koreksi tanggal hanya diizinkan jika ID audit cocok dan tanggal lama sama dengan tanggal mentah dari bukti yang setelah konversi menunjukkan tanggal pemakaian yang sama. Tanggal dikonversi ke Asia/Jakarta. Salinan tanggal pada `pemakaian_ban` ikut diperbaiki dalam transaksi yang sama, jika nilai sebelumnya konsisten.

`jumlah_masak` adalah jumlah proses kanisir yang dicatat aplikasi. Ban yang dibeli sudah kanisir dapat memiliki `kondisi=kanisir` dan `jumlah_masak=0`; ini tidak diubah menjadi ban asli.

Layanan snapshot juga diperbaiki agar migrasi lama tetap bisa memanggilnya sebelum kolom siklus tersedia, serta memakai tanggal Jakarta saat backfill.

## Menjalankan

Backup database dan jalankan pada salinan terlebih dahulu. Hentikan aktivitas stok selama apply agar bukti audit tidak berubah di tengah proses.

```sh
php artisan migrate --path=database/migrations/2026_12_23_000002_add_tire_cycle_to_stock_ban_usage_histories.php
php artisan ban:audit-siklus
```

Tanpa opsi, perintah hanya membaca database dan menulis laporan JSONL pada `storage/logs/ban-siklus-*.jsonl`. Laporan berisi nilai awal riwayat, stok anchor, ID audit yang diperiksa, usulan, dan nilai awal salinan pemakaian terkait. Batasi akses laporan sebagaimana akses log aplikasi.

- `repairable`: ada bukti yang cocok dan nilai dapat dilengkapi/dikoreksi.
- `unresolved`: bukti tidak ditemukan, tidak lengkap, atau bertentangan. Tidak diubah.
- `unchanged`: nilai sudah sesuai hasil rekonstruksi.

Setelah laporan diperiksa:

```sh
php artisan ban:audit-siklus --apply
```

Apply menghitung ulang bukti, menulis dan melakukan flush laporan sebelum memperbarui baris, dan memakai transaksi serta lock baris riwayat. Jika gagal, transaksi dibatalkan; laporan yang sempat tertulis dapat memuat usulan yang akhirnya tidak diterapkan. Jalankan ulang mode simulasi sesudah apply untuk verifikasi.

Tidak menghapus riwayat, menambah pemakaian yang hilang, menghapus duplikasi, atau mengubah kondisi stok sumber. Kolom siklus hanya tersedia pada `stock_ban_usage_histories`; tabel `pemakaian_ban` saat ini hanya diselaraskan tanggalnya.

## Hasil database lokal ? 23 Desember 2026

- Migrasi kolom siklus berhasil.
- 766 riwayat diperbaiki: 695 dicocokkan melalui audit, 71 melalui stok pemakaian aktif.
- 151 tanggal riwayat dan 151 salinan pada `pemakaian_ban` dikoreksi dari tanggal mentah UTC ke Jakarta.
- Hasil kondisi/siklus: asli/0 = 139; kanisir/0 = 234; kanisir/1 = 293; kanisir/2 = 90; kanisir/3 = 10.
- Audit ulang: 0 repairable, 0 unresolved, 766 unchanged.
- Perbandingan sebelum/sesudah: 766 baris tetap ada, tidak ada perubahan di luar usulan; 151 salinan tanggal sesuai; 633 baris stok sumber tetap sama.
- Backup nilai awal dan usulan apply: `storage/logs/ban-siklus-20261223-102751-d0a27b01.jsonl`.
- Verifikasi ulang: `storage/logs/ban-siklus-20261223-102802-880acf60.jsonl`.

Hasil ini hanya mewakili database lokal pada waktu eksekusi. Database server perlu diaudit secara terpisah.

## Pengujian

```sh
php vendor/phpunit/phpunit/phpunit tests/Unit/TireCycleAuditTest.php tests/Feature/AuditTireUsageCyclesTest.php
```

6 tests, 24 assertions lolos. Pengujian integrasi memakai SQLite in-memory dan memverifikasi dry run, apply, salinan tanggal, pengulangan tanpa perubahan, serta stok sumber tetap sama. Pengujian unit meliputi pemisahan siklus lama/baru, replay mundur, bukti bertentangan, koreksi UTC dengan ID audit, dan kanisir bawaan dengan hitungan lokal nol. PHP 8.4 memunculkan 28 deprecation dari dependency Laravel Excel saat boot aplikasi; tidak ada kegagalan test.

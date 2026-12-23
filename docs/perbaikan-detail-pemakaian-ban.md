# Melengkapi detail pemakaian ban seluruh aktiva

Tidak memerlukan migrasi tambahan. Secara default memeriksa SEMUA riwayat dalam `stock_ban_usage_histories`, termasuk mobil dan alat berat. Kolom yang dapat dilengkapi: `nama_ban`, `merk`, `ukuran`, `nomor_seri`, `nomor_bukti_pakai`, `penerima_id`, `penerima_name`, `unit_name`, dan `keterangan`.

```sh
# Simulasi seluruh aktiva: tidak mengubah database
php artisan ban:perbaiki-detail-pemakaian

# Setelah backup database dan pemeriksaan laporan
php artisan ban:perbaiki-detail-pemakaian --apply

# Opsional: satu aktiva berdasarkan unit_name persis
php artisan ban:perbaiki-detail-pemakaian --aktiva=JKT700173
```

Sebelum apply di production, deploy kode terbaru, backup database, dan hentikan aktivitas/worker yang mengubah stok. Jalankan simulasi dahulu. Setelah apply jalankan ulang simulasi dan periksa sampel di aplikasi. Hasil production dapat berbeda dari lokal.

## Aturan

- Hanya mengisi null/kosong/whitespace. Tidak menimpa kolom riwayat yang sudah terisi. Tanggal, kondisi/siklus, identitas sumber, dan referensi aktiva tidak diubah oleh perintah ini.
- Bukti diambil dari stok sumber yang sama, melalui rekonstruksi audit maju/mundur. ID audit, tanggal, dan aktiva dicocokkan. Nomor seri/merek yang berubah setelah pemakaian dibalik untuk mengambil nilai historis, bukan langsung memakai nilai saat ini.
- Nama tipe ban, penerima, dan aktiva menggunakan master TERKINI berdasarkan ID yang ditemukan pada snapshot historis (atau ID penerima pada riwayat yang sudah terisi). Ini adalah pelengkapan label referensi, bukan rekonstruksi ejaan nama master pada masa lalu.
- Bukti yang bertentangan atau tidak ada tidak ditebak. Bukti pakai tidak diambil dengan menebak dari keterangan bebas. Kolom yang berhasil dibuktikan dapat diisi meskipun kolom lain pada baris yang sama belum memiliki bukti.
- Pemakaian aktif tanpa audit hanya cocok jika tanggal dan aktiva sama dengan stok aktif. Perubahan database langsung tanpa audit tidak dapat dibuktikan.
- Salinan pemakaian terkait di `pemakaian_ban` ikut dilengkapi untuk kolom yang diperbaiki pada riwayat. `nama_ban` dipetakan ke `nama_barang`. Nilai `Ban` di salinan tersebut diperlakukan sebagai placeholder hanya jika nama ban riwayat kosong: layanan sinkronisasi lama memang menghasilkan fallback ini.
- Jika kolom salinan sudah memiliki nilai berbeda dari bukti, seluruh usulan pada baris itu dilewati dan dilaporkan sebagai konflik. Salinan yang kosong untuk riwayat yang sudah lengkap tidak disinkronkan oleh perintah ini.
- Tidak menghapus duplikasi, menambah pemakaian hilang, atau mengubah stok sumber. Mencakup riwayat ban luar Jakarta/Batam pada tabel riwayat tersebut; tidak mengubah transaksi ban dalam, ring, atau velg di tabel lain.

## Laporan dan pemulihan

Laporan JSONL disimpan pada `storage/logs/ban-detail-pemakaian-*.jsonl`. Berisi nilai awal, salinan terkait, stok anchor, ID audit yang diperiksa, `proposed`, dan `unresolved_fields`.

`repairable` berarti setidaknya ada satu kolom yang bisa dilengkapi, bukan seluruh kolom sudah terbukti. `unresolved` berarti masih ada kolom kosong tetapi tidak ada usulan yang dapat diterapkan, atau salinan terkait bertentangan. `unchanged` berarti tidak ada kolom sasaran yang kosong. Karena sebagian kolom opsional, hasil akhir tidak harus memiliki unresolved nol.

Apply memakai transaksi dan lock riwayat/salinan terkait. Nilai sebelum perubahan ditulis dan di-flush sebelum update. Kegagalan membatalkan transaksi; laporan yang sudah tertulis mungkin masih berisi usulan yang tidak jadi diterapkan. Simpan backup database dan laporan di luar penyimpanan sementara server. Tidak ada rollback otomatis.

## Verifikasi lokal

Simulasi 766 riwayat: 307 repairable, 290 unresolved, 169 unchanged. Data belum diterapkan. Laporan awal: `storage/logs/ban-detail-pemakaian-20261223-110118-d61a866d.jsonl`.

```sh
php vendor/phpunit/phpunit/phpunit tests/Unit/TireCycleAuditTest.php tests/Feature/AuditTireUsageCyclesTest.php
```

7 tests, 58 assertions lolos. Pengujian integrasi memakai SQLite in-memory dan mencakup merek historis berbeda dari merek terkini, pelengkapan tipe/ukuran/salinan, placeholder nama, dry run, apply, filter aktiva, nilai terisi tetap, stok sumber tetap, konflik, dan pengulangan tanpa perubahan tambahan. Dependency Laravel Excel memunculkan deprecation pada PHP 8.4, tanpa kegagalan test.

# Ekspor nomor terakhir seluruh menu

```sh
php artisan nomor:export-terakhir
```

File Excel dibuat pada `storage/app/exports/nomor-terakhir-*.xlsx`. Tidak memerlukan migrasi. Perintah hanya membaca database, tidak memanggil generator nomor, tidak menambah transaksi, dan tidak menaikkan counter.

Lokasi dan anggaran memori dapat ditentukan:

```sh
php artisan nomor:export-terakhir --output=storage/app/exports/rekap-nomor.xlsx --memory-limit=512M
```

File tujuan harus baru; file yang sudah ada tidak ditimpa. Pengaturan memori hanya berlaku pada proses perintah ini. Untuk database lebih besar gunakan anggaran yang sesuai kapasitas server, misalnya `--memory-limit=1G`.

## Isi Excel

1. **Petunjuk**: definisi dan batas pembacaan.
2. **Terakhir per kolom**: label menu turunan nama tabel, tabel/kolom sumber, nomor terakhir dicatat, ID atau created_at pengurutan, waktu pencatatan, dan jumlah nomor terisi.
3. **Urutan per pola**: nomor terakhir dicatat dan nomor dengan blok angka terbesar dalam pola yang sama.
4. **Counter penomoran**: nilai registri `nomor_terakhir` dan daftar `kode_nomor`, terpisah dari dokumen aktual.
5. **Inventaris kolom**: semua kolom penomoran yang ditemukan, termasuk kolom pada tabel tanpa id/created_at yang tidak bisa diurutkan.

## Arti nomor terakhir

Transaksi terakhir dicatat memakai ID terbesar yang nomornya terisi. Jika tidak ada ID, memakai created_at; timestamp sama tidak menjamin urutan. Ini bukan tanggal bisnis terbaru atau transaksi yang terakhir diedit.

Nomor urut terbesar hanya dibandingkan dalam kelompok pola yang sama, tanpa konversi ke integer PHP agar digit panjang tetap akurat. ODS dikenali khusus sebagai `ODS + MMYY + 6 digit urutan`, sehingga periode berbeda dipisah. Contoh ODS1226000009 lebih besar urutannya daripada ODS1226000002 walaupun nomor kedua baru diinput.

Format lain dikelompokkan berdasarkan awalan, akhiran, dan panjang blok digit terakhir. Bulan/tahun yang menyatu dengan digit urut tanpa pemisah belum tentu dikenali sebagai periode tersendiri. Angka terbesar pada sheet ini adalah hasil pembacaan pola, bukan jaminan urutan bisnis atau nomor berikutnya. Counter dapat berbeda karena nomor manual, pembatalan, penghapusan, atau generator bersama.

## Cakupan

Memindai seluruh tabel database untuk kolom bernama `nomor_*`, `no_*`, `kode_*`, `kode`, `number`, atau berakhiran `_number`. Mencakup kolom dokumen utama dan referensinya pada tabel lain; bukan satu baris per menu navigasi. Kolom dengan nama lain tidak otomatis tercakup. Nomor identitas, rekening, kontak, NPWP, dan BPJS dikecualikan menurut nama kolom. Tabel yang tidak memiliki kolom nomor konvensional tidak muncul.

Nama menu adalah label turunan nama tabel, bukan hasil pemetaan satu per satu ke label sidebar. Setiap baris menyertakan tabel dan kolom agar asalnya bisa diperiksa. Data soft-deleted tetap disertakan karena nomornya pernah dipakai; penghapusan permanen tidak dapat direkonstruksi dari ekspor ini.

Semua nilai Excel ditulis sebagai teks: nol depan tetap ada dan isi yang dimulai `=` tidak dieksekusi sebagai formula. Simpan hasil di lokasi internal; rekap ini berisi referensi transaksi.

Untuk hasil antar tabel yang konsisten, hentikan sementara input transaksi atau jalankan pada snapshot database. Ekspor tidak mengunci seluruh aplikasi dan tidak mengubah konfigurasi database.

## Pengujian

```sh
php vendor/phpunit/phpunit/phpunit tests/Feature/ExportLastDocumentNumbersTest.php
```

Pengujian memakai SQLite in-memory: nomor terakhir berbeda dari urutan terbesar, periode ODS, soft-deleted, counter tidak berubah, kolom rekening dikecualikan, digit sangat panjang, tabel tanpa pengurutan, file XLSX dapat dibaca, formula disimpan sebagai teks, dan file lama tidak ditimpa.

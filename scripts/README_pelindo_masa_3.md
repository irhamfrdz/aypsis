# Tarif RC masa 3 Tanjung Pinang

Dari root proyek, jalankan:

```bash
php artisan pelindo:seed-masa-3
```

Perintah memakai koneksi database aplikasi sesuai konfigurasi lingkungan tempat dijalankan. Perintah menambahkan atau memperbarui baris `masa 3` di `pricelist_pelindos`, khusus lokasi Tanjung Pinang untuk ukuran 20 dan 40 kaki, masing-masing status full dan empty. Tarif seluruh kombinasi tersebut Rp20.000 per hari dan status aktif.

Perintah boleh diulang; baris yang sudah cocok diperbarui tanpa menambahkan baris baru. Tarif kegiatan atau lokasi lain tidak diubah. Jalankan satu proses pada satu waktu.

Setelah menjalankan perintah, buka ulang form Invoice ATB jenis Pelindo, pilih kapal/voyage JP atau PJ dan lokasi Tanjung Pinang, lalu Tagihan RC. Masa 3 mengikuti ukuran kontainer dan menampilkan full/empty seperti kegiatan RC lainnya. Isi jumlah hari pada kolom Itm; 3 hari menghasilkan Rp60.000 per baris masa 3 yang ditagih. Biaya dapat dikeluarkan menggunakan tombol yang tersedia.

Jumlah hari masa 3 diisi manual. Perubahan ini tidak menetapkan tanggal mulai masa 3 atau mengubah pembagian hari otomatis pada Tagihan Penumpukan. Karena menggunakan service dan komponen bersama, dukungan RC masa 3 juga tersedia pada form Biaya Kapal.

Invoice lama yang hanya dibuka atau dicetak tetap menggunakan rincian tersimpan; formulir yang diedit dan disimpan mengikuti perhitungan server dari pricelist aktif. Perintah ini tidak menghitung ulang invoice lama.

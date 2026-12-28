# Aturan sesi absensi

## Aktivasi

1. Jalankan `php artisan migrate` setelah memasang kode baru.
2. Buka Master Jam Kerja dan tentukan jadwal aktif untuk setiap departemen.
3. Isi batas masuk lebih awal dan batas pulang lebih lambat dalam menit (default keduanya 60).
4. Pilih jadwal fleksibel untuk departemen tanpa penilaian terlambat/pulang cepat.
5. Isi jam lembur, atau pilih **s/d selesai** jika jam pulang belum ditentukan.

Data baru dari PWA, API push, ADMS, sinkronisasi mesin, dan impor file diproses oleh aturan sesi yang sama. Perubahan jadwal berlaku pada pengolahan log berikutnya; log yang sudah tersimpan tidak otomatis ditulis ulang.

## Penentuan sesi

- Jenis asal Masuk/Pulang tetap menjadi petunjuk; jam saja tidak mengganti pilihan karyawan.
- Masuk pertama pada tanggal kerja tetap reguler, termasuk terlambat pukul 14.00 atau setelahnya.
- Masuk lebih awal dari batas tetap disimpan sebagai Masuk dan diberi keterangan perlu diperiksa.
- Masuk lagi pada rentang lembur setelah ada Masuk reguler menjadi Mulai Lembur. Jika Pulang reguler terlewat, sesi ditandai belum lengkap.
- Pulang menutup sesi lembur terbuka dalam 24 jam terakhir, termasuk keesokan pagi, selama belum ada Masuk reguler baru.
- Masuk pada hari berikutnya membuka sesi reguler baru; tidak digunakan untuk menggantikan Pulang Lembur yang terlewat.
- Pulang reguler setelah batas tetap Pulang dan ditandai untuk diperiksa; tidak otomatis menjadi lembur.
- Pilihan eksplisit Istirahat/Mulai Lembur/Pulang Lembur dari PWA atau mesin dipertahankan. Ketidaksesuaian jadwal atau urutan diberi penanda.
- Jadwal yang tidak tersedia dan scan yang ambigu tetap disimpan dengan penanda pemeriksaan. Tidak ada jam yang dikarang untuk melengkapi sesi.
- Waktu aktual tidak dibulatkan ke 09.00. Toleransi diterapkan saat menghitung keterlambatan.

`tipe_asal` dan `waktu_asal` menyimpan data sebelum pengolahan. Tanggal kerja hasil pengolahan disimpan terpisah dari waktu aktual. Lihat Data Absensi dan detail log untuk penanda pemeriksaan.

## Izin pulang cepat

Approval membuat log Pulang pada jam yang disetujui jika belum ada Pulang aktual pada tanggal tersebut. Log ini diberi sumber **Persetujuan Izin**. Approval gagal jika jam izin tidak valid. Rekap dan ekspor membandingkan Pulang aktual dengan jam izin: izin 15.00 tidak membebaskan Pulang 14.00 dari selisih 60 menit.

## Data lama dan kiriman yang terlambat tiba

Kiriman terlambat otomatis memeriksa ulang log berikutnya dalam 24 jam yang sudah memiliki metadata jenis asal. Untuk data lama tanpa metadata, atau untuk menerapkan perubahan jadwal pada periode lama, periksa ulang secara kronologis:

```bash
php artisan attendance:reclassify --from=2026-12-01 --to=2026-12-28 --nik=0133
php artisan attendance:reclassify --from=2026-12-01 --to=2026-12-28 --nik=0133 --apply
```

Tanpa `--apply`, perubahan hanya disimulasikan lalu dibatalkan. Hapus `--nik` untuk seluruh karyawan dalam periode. Perintah mempertahankan waktu aktual serta log manual/persetujuan. Gunakan jadwal yang sesuai periode yang diperiksa; master belum menyimpan versi historis jadwal. Data asli yang sudah hilang akibat pembulatan atau klasifikasi pada versi lama tidak direkonstruksi.

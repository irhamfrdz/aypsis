# Pertimbangan Pembaruan ERP AYPSIS

**Perihal:** Dampak pembangunan ulang dan alasan mempertahankan aplikasi saat ini selama pembaruan bertahap  
**Ditujukan kepada:** SPV dan Tim Manajemen  
**Tanggal:** 22 Desember 2026  
**Dasar:** Dokumen PETA_KONSOLIDASI_ERP.md, BAHAN_DISKUSI_IT.md, serta hasil pemeriksaan kode dan database lokal AYPSIS.

## 1. Rekomendasi utama

Tujuan penyederhanaan ERP layak dilanjutkan: menu lebih mudah digunakan, proses lebih konsisten, dan pemeliharaan lebih terarah. Berdasarkan pemeriksaan yang sudah dilakukan, pendekatan yang disarankan adalah **mempertahankan aplikasi saat ini sebagai sistem operasional sambil memperbaiki atau mengganti modul secara bertahap**.

Pembangunan aplikasi baru tetap menjadi pilihan apabila evaluasi lanjutan membuktikan manfaatnya lebih besar. Namun, penggantian seluruh aplikasi dan migrasi sekaligus belum memiliki dasar validasi yang cukup pada tahap ini.

Penyatuan menu, penyatuan proses, dan penyatuan tabel merupakan tiga keputusan berbeda. Pengguna bisa memperoleh satu halaman kerja yang lebih ringkas dengan tetap mempertahankan tabel serta aturan khusus setiap jenis transaksi.

## 2. Temuan yang perlu menjadi dasar keputusan

Angka berikut berasal dari database lokal saat pemeriksaan. Jumlah data dapat berbeda dari snapshot yang digunakan dalam dokumen awal.

| Temuan | Hasil pemeriksaan | Implikasi terhadap rencana |
|---|---|---|
| Cakupan database | 423 tabel | Perubahan perlu memetakan tabel utama, item, histori, dan relasi; jumlah tabel saja bukan bukti bahwa aplikasi harus dibangun ulang. |
| Master vendor | Vendor amprahan 453 baris, asuransi 8, bengkel 3, supir 4; vendor sewa kontainer 0 | Asumsi lima master vendor kosong perlu diperbarui sebelum konsolidasi. |
| Ketergantungan vendor | 6.008 baris stok merujuk vendor amprahan, 501 asuransi merujuk vendor asuransi, dan 555 perbaikan merujuk vendor bengkel | Pemindahan master harus mempertahankan identitas vendor dan semua referensi transaksi. |
| Uang Jalan utama | 8.425 baris: 7.565 sumber muat dan 860 bongkar Jakarta | Penyatuan sebagian sudah berjalan; rencana baru perlu memanfaatkan kondisi tersebut. |
| Master Tarif terpadu | Halaman pemilih jenis tarif sudah tersedia dalam kode | Perlu diuji dan disempurnakan sebelum memutuskan membangun ulang fitur sejenis. |
| Kandidat tabel kosong | Pricelist rit, pranota surat jalan, pranota uang jalan bongkaran, dan pembayaran invoice aktivitas lain masing-masing memiliki 1 baris | Daftar penghapusan perlu ditinjau; sedikit data tetap dapat memiliki nilai histori dan relasi. |
| Daftar menu yatim | Dari 20 nama route yang disebut, 15 ditemukan; 5 yang tidak ditemukan dilindungi pemeriksaan keberadaan route | Temuan inventaris perlu divalidasi menggunakan route Laravel yang efektif. |

Temuan tersebut menunjukkan bahwa perencanaan perlu menggunakan baseline yang sudah diperbarui. Perbedaan dengan dokumen awal dapat berasal dari snapshot data maupun metode identifikasi; penyebab historisnya belum dipastikan.

## 3. Dampak negatif pembangunan ulang seluruh aplikasi

Dampak berikut merupakan risiko yang perlu dikelola, bukan kepastian bahwa pembangunan ulang akan gagal.

| Risiko | Alasan | Dampak terhadap perusahaan |
|---|---|---|
| Aturan bisnis terlewat | Aturan saat ini tersebar pada controller, model, observer, validasi, permission, dan laporan; seluruhnya belum menjadi spesifikasi yang terverifikasi | Aplikasi baru dapat berhasil menyimpan transaksi tetapi menghasilkan approval, nominal, atau status yang berbeda. |
| Riwayat transaksi kehilangan hubungan | Dokumen operasional terhubung ke uang jalan, pranota, pembayaran, dan jurnal melalui ID sumber | Penelusuran transaksi lama, bukti pembayaran, dan laporan dapat menjadi tidak lengkap. |
| Kesalahan perhitungan pembayaran | Pembayaran OB memiliki DP dan struktur alokasi yang berbeda dari Uang Jalan | Salah nilai kas keluar, sisa tagihan, atau pencatatan akun. |
| Beban pengembangan ganda | Aplikasi lama tetap membutuhkan penanganan masalah dan kebutuhan operasional selama aplikasi baru dibangun | Kapasitas tim terbagi; pengembangan dan dukungan pengguna dapat saling menghambat. |
| Pekerjaan berulang | Beberapa target konsolidasi sudah tersedia sebagian pada aplikasi saat ini | Waktu pengembangan terserap untuk membuat ulang kemampuan yang bisa disempurnakan. |
| Ruang lingkup bertambah | Kebutuhan rinci sering baru terlihat ketika alur lama dipetakan dan dibandingkan dengan aplikasi baru | Jadwal dan anggaran sulit dipastikan sebelum inventaris proses selesai. |
| Integrasi dan dokumen pendukung terputus | Endpoint AJAX, integrasi absensi, cetakan, ekspor, lampiran, dan tautan langsung juga merupakan bagian sistem | Aktivitas pendukung bisa terganggu meskipun halaman transaksi utama sudah berjalan. |
| Beban adaptasi pengguna | Seluruh bagian harus memahami tampilan, langkah kerja, dan istilah baru | Pada masa transisi dapat terjadi perlambatan input dan peningkatan kebutuhan pendampingan. |

Belum ada estimasi biaya atau durasi yang dapat dipertanggungjawabkan untuk kedua pilihan. Estimasi perlu didasarkan pada daftar proses, kemampuan tim, cakupan pengujian, dan hasil proyek percontohan.

## 4. Dampak negatif konsolidasi jika dilakukan terlalu luas

### 4.1. Form dan proses menjadi semakin rumit

Satu form untuk banyak jenis transaksi membutuhkan aturan field wajib, status, penomoran, dan approval berdasarkan jenis serta cabang. Apabila semua perbedaan dimasukkan tanpa desain yang jelas, kode memiliki banyak percabangan dan staf menghadapi lebih banyak pilihan yang berpotensi salah.

Pada AYPSIS, Surat Jalan muat dan bongkar memiliki perbedaan nama nomor, sumber order/manifest, field penerima, status pembayaran, dan checkpoint. Kesamaan sebagian kolom belum cukup untuk menyimpulkan keduanya dapat memakai satu proses penuh.

### 4.2. Identitas data lama dapat bertabrakan

ID yang sama pada dua tabel vendor dapat mewakili perusahaan berbeda. Memindahkan data dengan mempertahankan ID tanpa pemetaan dapat menghubungkan transaksi ke vendor yang salah. Konsolidasi memerlukan pemetaan tabel asal dan ID lama ke ID baru, berikut pengalihan semua referensinya.

### 4.3. Perbedaan tipe data dapat mengubah hasil

Kolom dengan nama sama belum tentu memiliki tipe, kapasitas nominal, format dokumen, atau nilai status yang sama. Pemeriksaan menemukan perbedaan decimal, JSON/text, dan enum pada sejumlah kandidat. Migrasi harus memastikan data tidak terpotong dan arti status tetap dipertahankan.

### 4.4. Kesalahan pada modul terpadu dapat memengaruhi lebih banyak proses

Jika berbagai jenis pembayaran memakai satu aturan yang keliru, dampaknya dapat meluas ke beberapa kelompok transaksi sekaligus. Pemisahan aturan per jenis tetap dibutuhkan meskipun aksesnya berada pada satu halaman.

### 4.5. Pembatasan akses cabang dapat melemah

Filter cabang pada tampilan tidak cukup menjadi kontrol akses. Setiap proses baca, ubah, approval, cetak, dan ekspor perlu memeriksa hak pengguna di sisi server. Konsolidasi perlu menjaga batas kewenangan yang sudah ditetapkan perusahaan.

### 4.6. Menu lebih sedikit belum tentu berarti aplikasi lebih cepat

Performa dipengaruhi query, indeks, volume data, dan proses laporan. Tabel gabungan yang semakin besar dapat memerlukan indeks dan pola query baru. Perbaikan performa perlu diukur pada halaman atau laporan yang bermasalah.

## 5. Risiko tambahan jika perpindahan dilakukan sekaligus

Migrasi sekaligus memungkinkan seluruh pengguna berpindah ke sistem baru pada satu waktu. Strategi ini membutuhkan kesiapan seluruh modul dalam satu jadwal penghentian dan pembukaan sistem.

| Risiko perpindahan sekaligus | Penjelasan |
|---|---|
| Penghentian operasional lebih lama dari rencana | Durasi transfer, validasi, dan penanganan kesalahan baru dapat diperkirakan setelah simulasi dengan data lengkap. |
| Gangguan meluas ke seluruh bagian | Jika modul yang saling bergantung belum cocok, beberapa departemen dapat terhambat bersamaan. |
| Data berubah selama pemindahan | Input pada aplikasi lama setelah penyalinan awal perlu dipindahkan lagi atau dibatasi melalui waktu penghentian input yang jelas. |
| Rollback semakin sulit setelah input baru | Backup sebelum migrasi tidak memuat transaksi yang kemudian dibuat pada aplikasi baru. Kembali ke sistem lama memerlukan rekonsiliasi transaksi tersebut. |
| Pemeriksaan dan dukungan menumpuk | Semua bagian membutuhkan verifikasi laporan dan pendampingan pada periode yang sama. |

Migrasi penuh untuk simulasi dapat dilakukan lebih dahulu tanpa langsung memindahkan seluruh pengguna. Keputusan perpindahan sekaligus sebaiknya menunggu hasil simulasi, UAT, rekonsiliasi, dan latihan rollback.

## 6. Alasan mempertahankan aplikasi saat ini

### A. Menjaga kesinambungan operasional

Aplikasi saat ini memiliki data operasional dan hubungan transaksi yang dapat diperiksa. Mempertahankannya selama pembaruan memungkinkan perbaikan dibatasi pada modul tertentu, sehingga perusahaan memiliki lebih banyak pilihan penjadwalan dan pemulihan apabila terjadi masalah.

Keberadaan data aktif belum membuktikan seluruh fungsi lama benar. Fungsi yang bermasalah tetap perlu diperbaiki dan diuji.

### B. Menggunakan aturan lama sebagai bahan validasi

Alur, cetakan, laporan, dan hubungan data lama dapat menjadi pembanding untuk menyusun spesifikasi pengganti bersama pemilik proses. Selisih hasil perlu ditentukan apakah merupakan kesalahan implementasi baru atau koreksi atas perilaku lama.

### C. Memanfaatkan investasi yang sudah tersedia

Uang Jalan sudah mendukung beberapa sumber Surat Jalan dan halaman Master Tarif terpadu sudah ada. Menyempurnakan kemampuan tersebut dapat mengurangi pekerjaan yang harus dibuat ulang, setelah kelengkapan dan kualitasnya diuji.

### D. Memberikan manfaat lebih awal

Perapian kelompok menu, penamaan, pencarian, dan navigasi dapat dikerjakan tanpa menunggu seluruh database dirancang ulang. Manfaat dapat dievaluasi bersama pengguna sebelum melakukan perubahan yang lebih besar.

### E. Membatasi ruang lingkup kegagalan dan pengujian

Perubahan satu modul memungkinkan tim memusatkan pengujian dan pendampingan pada proses yang jelas. Pendekatan ini tetap membutuhkan pemeriksaan integrasi dengan modul lain.

### F. Menjaga akses histori selama transisi

Aplikasi lama dapat tetap menjadi sarana penelusuran transaksi dan pembanding laporan. Setelah suatu modul digantikan, akses lama dapat dibatasi menjadi baca saja. Harus ditentukan satu sistem yang berwenang mencatat setiap proses pada setiap tahap agar tidak terjadi input ganda.

### G. Memberi dasar estimasi yang lebih realistis

Satu proyek percontohan dapat menunjukkan kebutuhan pemetaan data, waktu pengujian, kesulitan integrasi, dan beban adaptasi pengguna. Hasil nyata tersebut menjadi dasar keputusan untuk modul berikutnya.

## 7. Kekurangan mempertahankan aplikasi lama

Pilihan ini juga memiliki konsekuensi yang perlu ditangani.

| Kekurangan | Tindakan yang diperlukan |
|---|---|
| Struktur dan duplikasi lama masih membatasi perubahan | Tetapkan batas modul dan tangani duplikasi berdasarkan dampak, bukan sekadar jumlah file. |
| Proses perapian dapat berlangsung tanpa akhir | Tetapkan ruang lingkup, penanggung jawab, dan kriteria selesai untuk setiap tahap. |
| Pola lama dan baru dapat bercampur | Tentukan konvensi bersama untuk validasi, status, penomoran, izin, dan integrasi. |
| Dua versi modul dapat menimbulkan input ganda | Tentukan sumber data utama dan tutup input versi lama saat modul baru diaktifkan. |
| Kerusakan lama bisa tetap terbawa | Gunakan persetujuan pemilik proses dan pengujian hasil; jangan menyalin perilaku lama tanpa evaluasi. |

Mempertahankan aplikasi berarti menyediakan jalur pembaruan yang terkendali. Bagian yang terbukti sulit dipertahankan tetap dapat ditulis ulang.

## 8. Rencana pelaksanaan yang disarankan

| Tahap | Pekerjaan | Syarat melanjutkan |
|---|---|---|
| 1. Perbarui baseline | Cocokkan modul, tabel, relasi, route, pengguna, dan proses aktif dengan kondisi aktual | Daftar cakupan dan pemilik proses disepakati. |
| 2. Rapikan penggunaan | Perbaiki navigasi, evaluasi Master Tarif yang tersedia, dan tinjau route duplikat terverifikasi | Alur pengguna dan hak akses lulus pengujian. |
| 3. Pilih modul percontohan | Pilih berdasarkan manfaat, kompleksitas, dan dependensi | Spesifikasi, pemetaan data, dan kriteria penerimaan disepakati. |
| 4. Perbaiki atau bangun pengganti | Pisahkan aturan modul dengan tetap menjaga integrasi | Alur transaksi dan hasil perhitungan lulus pengujian. |
| 5. Simulasikan perpindahan | Gunakan salinan data lengkap; cocokkan jumlah, nilai, status, relasi, dokumen, dan laporan | Tidak ada selisih yang belum dijelaskan; UAT dan rollback disetujui. |
| 6. Aktifkan modul | Pindahkan kewenangan input, dampingi pengguna, dan pantau hasil | Pemilik proses menyetujui hasil operasional. |
| 7. Pensiunkan bagian lama | Batasi akses sesuai kebutuhan arsip dan alihkan seluruh pemanggil | Histori tetap dapat ditelusuri dan dependensi sudah dialihkan. |

Keputusan penggabungan tabel dilakukan pada tahap pemetaan modul, setelah manfaat dan dependensinya jelas. Tabel tidak dipensiunkan hanya karena kosong atau tidak memiliki tautan sidebar.

## 9. Kapan pembangunan aplikasi baru lebih tepat?

Pembangunan baru dapat diprioritaskan apabila evaluasi menunjukkan satu atau beberapa kondisi berikut:

- Kebutuhan bisnis utama berubah besar dan alur saat ini tidak lagi sesuai.
- Keterbatasan arsitektur, dukungan teknologi, atau performa telah dibuktikan dan sulit diselesaikan melalui perubahan bertahap.
- Biaya memperbaiki modul tertentu terbukti lebih besar daripada menggantinya dengan hasil yang setara atau lebih baik.
- Spesifikasi proses, pemetaan data, kapasitas tim, anggaran, dan pengujian tersedia untuk mendukung perpindahan.

Pemeriksaan saat ini belum mencakup pembandingan biaya dua strategi, pengukuran performa menyeluruh, atau pengujian seluruh alur. Karena itu, belum dapat disimpulkan bahwa mengganti seluruh aplikasi lebih menguntungkan.

## 10. Usulan keputusan untuk pembahasan

**Usulan:** lanjutkan tujuan konsolidasi melalui pembaruan bertahap, pertahankan aplikasi saat ini sebagai sistem operasional selama transisi, dan gunakan hasil modul percontohan untuk menentukan kebutuhan pembangunan baru berikutnya.

Hal yang perlu diputuskan dalam rapat:

1. Sasaran utama: kemudahan penggunaan, konsistensi proses, performa, atau pengurangan biaya pemeliharaan, beserta ukuran keberhasilannya.
2. Modul percontohan dan penanggung jawab bisnis yang menyetujui alurnya.
3. Cakupan histori yang harus tersedia, batas penghentian input, dan pembagian kewenangan sistem selama transisi.
4. Kriteria penerimaan berdasarkan jumlah data, nominal, relasi, laporan, hak akses, dan UAT.
5. Syarat perpindahan dan pemulihan apabila hasil belum memenuhi kriteria.

## Sumber dan batasan

- Dokumen awal: PETA_KONSOLIDASI_ERP.md dan BAHAN_DISKUSI_IT.md, tanggal 22 Desember 2026.
- Laporan teknis pendukung: [Verifikasi Konsolidasi ERP](VERIFIKASI_KONSOLIDASI_ERP.md), mencakup inventaris 423 tabel dan bukti perbandingan terpilih.
- Pemeriksaan dilakukan pada kode checkout dan database lokal AYPSIS; database produksi serta backup asli yang disebut dokumen awal tidak diperiksa.
- Pemeriksaan belum merupakan UAT seluruh aplikasi, audit keamanan menyeluruh, atau rekonsiliasi seluruh jurnal. Angka merupakan kondisi saat audit dan bukan jaminan kondisi berikutnya.

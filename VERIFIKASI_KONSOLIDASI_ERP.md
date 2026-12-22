# Verifikasi rencana konsolidasi ERP AYPSIS

Tanggal pemeriksaan: 22 Desember 2026. Sumber: kedua dokumen SPV di Downloads, kode checkout lokal, dan koneksi MySQL proyek ke `127.0.0.1:3306/aypsis` (MySQL 8.4.2).

## Kesimpulan

Konsolidasi menu masuk akal, tetapi daftar penghapusan dan asumsi data pada dokumen perlu direvisi. Empat dari lima master vendor sudah berisi data dan memiliki referensi transaksi. Beberapa tabel yang ditulis kosong juga sudah berisi data. Uang Jalan telah menggabungkan sumber muat dan bongkar Jakarta di tabel utama; halaman Master Tarif terpadu juga sudah tersedia di kode.

Ini adalah audit inventaris, skema, relasi terpilih, dan pembacaan alur kode; bukan pengujian end-to-end seluruh ERP atau rekonsiliasi akuntansi. Database produksi/Railway dan file backup yang disebut SPV tidak diperiksa. Perbedaan hitungan dapat disebabkan snapshot berbeda atau metode penghitungan dokumen. Penyebab historis tidak bisa dipastikan dari hitungan saat ini.

## Metode dan batas pemeriksaan

- Semua 423 tabel dihitung memakai `COUNT(*)`, termasuk baris soft-delete. Semua kolom dan foreign key terdaftar dibaca dari `information_schema`. Hitungan dilakukan berurutan, bukan satu snapshot transaksi lintas semua tabel.
- Route Laravel diamati saat registrasi sebelum penimpaan dan setelah bootstrap, sehingga prefix grup, nama otomatis resource, serta prefix `/api` ikut dihitung. Tidak ada request bisnis yang dijalankan. Route cache tidak aktif saat audit.
- Link literal `route('...')` pada elemen anchor/form dua layout dibandingkan dengan route efektif; komentar Blade/HTML diabaikan. Ini menghitung referensi template, bukan jumlah menu yang terlihat bagi setiap pengguna. Permission dan kondisi Blade memengaruhi tampilan.
- Pemeriksaan relasi data fokus pada semua foreign key ke lima master vendor dan distribusi sumber Uang Jalan. Tidak menyatakan semua relasi seluruh ERP bersih.
- Tidak ada migration, perubahan data bisnis, atau perubahan source aplikasi. Script audit hanya membaca database dan menyimpan artefak lokal di `storage/app`.

## Ringkasan angka

| Komponen | Dokumen SPV | Hasil lokal | Penilaian |
|---|---:|---:|---|
| Tabel database | 423 | 423 | Sesuai |
| Permissions | 1.334 | 1.334 | Sesuai |
| Tabel mengandung `pricelist` | 35 | 35 | Sesuai; termasuk tabel pendukung/history |
| `menu_registries` | Tidak ada | Tidak ada | Sesuai |
| Route | 2.083 | 2.722 registrasi; 2.694 efektif | Perlu menyamakan definisi; resource diekspansi Laravel |
| Link dua layout | 179 / 175 unik | 177 / 173 unik | Metode anchor/form; bukan hasil render user |
| Nama route link tidak ditemukan | 20 | 5 | Lima dilindungi `Route::has`; 15 lainnya ada |
| Duplikasi route | 75 | 29 kunci method/domain/URI identik | HEAD tidak dihitung terpisah; ada 28 registrasi berlebih |

Registrasi: `routes/web.php` 2.686, `routes/api.php` 33, framework/lainnya 3. Total efektif mencakup semuanya. Angka duplikasi 29 adalah kunci method, sedangkan resource PUT/PATCH dapat berbagi satu objek route sehingga jumlah objek yang tertimpa 28. Audit ini belum menghitung seluruh potensi overlap pola seperti `{id}` versus `{pembayaranPranotaRit}` ke dalam angka tersebut.

Empat nama link yang berulang sesuai dokumen: logout, pergerakan-kapal.index, tagihan-lolo-batam.index, tagihan-lolo-batam-v2.index. Logout tersebar di dua layout, sehingga bukan otomatis dua menu pada satu layar.

## Temuan yang mengubah keputusan implementasi

### 1. Master vendor aktif, bukan lima tabel kosong

| Tabel | Dokumen | Database |
|---|---:|---:|
| vendor_amprahans | 0 | 453 |
| vendor_asuransi | 0 | 8 |
| vendor_bengkel | 0 | 3 |
| vendor_supirs | 0 | 4 |
| vendor_kontainer_sewas | 0 | 0 |

Terdapat 6.008 baris stok amprahan dengan referensi vendor; 501 asuransi; 555 perbaikan; 334 tagihan supir vendor; 43 invoice vendor; 42 pranota vendor; dan 37 pembayaran vendor. Semua referensi non-null pada 11 foreign key ke tabel vendor yang diperiksa tidak memiliki orphan pada waktu audit. Tabel vendor yang berisi data tidak boleh diperlakukan sebagai tabel kosong.

Bukti kode: `app/Http/Controllers/AsuransiTandaTerimaController.php:375` melakukan join vendor_asuransi dan `:528` memvalidasi keberadaannya. `app/Http/Controllers/PerbaikanKontainerController.php:106` memvalidasi vendor_bengkel. Model `TagihanSupirVendor` dan `InvoiceTagihanVendor` memakai relasi vendor_supirs.

Jika vendor disatukan, perlu pemetaan `(tabel_asal, id_lama) -> id_vendor_baru`, pemindahan semua FK/validasi/join, serta rekonsiliasi referensi. Satu vendor mungkin memiliki beberapa kategori; aturan itu perlu diputuskan sebelum memilih desain kategori tunggal.

### 2. Kandidat penghapusan ternyata tidak kosong

`pricelist_rit` berisi 1 baris; `pranota_surat_jalans` 1; `pranota_uang_jalan_bongkarans` 1 beserta 2 item; `pembayaran_invoice_aktivitas_lain` 1. Dokumen menyatakan keempatnya 0. Menonaktifkan route lama berbeda dari menghapus tabel beserta histori.

`users` berisi 404 baris, berbeda dari angka 0 pada beberapa pemetaan dokumen. Ini juga alasan untuk memeriksa ulang akurasi inventaris awal.

### 3. Uang Jalan utama sudah mencakup muat dan bongkar

`app/Models/UangJalan.php:17` dan relasi mulai `:53` mendukung `surat_jalan_id`, `surat_jalan_bongkaran_id`, dan `surat_jalan_bongkaran_batam_id`.

Database utama memiliki 8.425 baris: 7.565 merujuk muat, 860 merujuk bongkar Jakarta, 0 bongkar Batam; tidak ditemukan baris dengan lebih dari satu sumber non-null. Jadi klaim bahwa bongkar hanya memiliki 2 data tidak menggambarkan keseluruhan transaksi bongkar: 2 itu berada di tabel terpisah `uang_jalan_bongkarans`.

Sebelum migrasi dua data tersebut, cek apakah transaksi sama telah dicatat di uang_jalans dan bagaimana pranota bongkaran merujuknya. Jangan menyalin tanpa deduplikasi dan pemetaan ID. Penambahan discriminator sumber harus mempertimbangkan relasi yang sudah ada. `UangJalanObserver` juga memperbarui total pranota.

### 4. Penyatuan tampilan Master Tarif sudah ada

`routes/web.php:1250` menyediakan `master.tarif.index`, membaca `config/master_tarif.php`, memfilter izin, dan merender `resources/views/master/tarif/index.blade.php`. View menyediakan pemilih jenis tarif dan iframe untuk modul terkait. Layout juga menangani mode frame. Target penyatuan layar tarif perlu dievaluasi sebagai fitur yang sudah ada, kemudian diuji kelengkapan kategori dan hak aksesnya.

Keberadaan kode ini belum membuktikan seluruh alur setiap kategori lulus uji browser. Penyatuan tabel tarif merupakan pekerjaan terpisah.

### 5. Menu yatim dan route ganda banyak salah klasifikasi

Dari 20 nama route pada daftar menu yatim SPV, 15 ditemukan di koleksi Laravel. Nama resource dan nama grup bertingkat tidak dapat ditentukan hanya dengan pencarian teks deklarasi `name()`.

Lima yang tidak ada adalah `voyage.index`, `jadwal-kapal.index`, `status-kapal.index`, `log-aktivitas-kapal.index`, dan `monitoring-kapal.index`. Link berada di `resources/views/layouts/app.blade.php:1771` sampai sekitar 1803 dan masing-masing dilindungi `Route::has`. Pada kondisi saat ini, kelimanya tidak ditampilkan, bukan tautan rusak yang pasti diklik user.

Contoh salah duplikasi: login web `/login` berbeda dari `/api/login`; route `/` dalam grup pembayaran memiliki prefix masing-masing; beberapa `Route::resource` yang sama didefinisikan memakai `only` dan middleware per aksi. Audit runtime masih menemukan duplikasi nyata, termasuk stock-ban, import karyawan/pengirim, dan tanda-terima-tanpa-surat-jalan.

Angka 458 route tanpa sidebar bukan bukti fitur mati. Daftar SPV sendiri memuat endpoint mesin absensi, halaman publik, opsi AJAX, onboarding, dan resource. Penghapusan membutuhkan penelusuran pemanggil dan pemakaian, bukan keberadaan sidebar saja.

### 6. Skema serupa belum berarti kompatibel

Perbandingan kolom berikut memakai nama seluruh kolom dengan Jaccard: irisan / gabungan. Ini metrik eksplisit audit, bukan klaim setara dengan persentase kolom inti SPV. ID/timestamp ikut dihitung. Daftar kolom khusus dan perbedaan tipe ada dalam JSON ringkasan.

| Pasangan | Kolom A/B | Nama sama | Jaccard | Tipe berbeda pada nama sama |
|---|---:|---:|---:|---:|
| surat_jalans / surat_jalan_bongkarans | 72/72 | 51 | 54.8% | 12 |
| surat_jalans / surat_jalan_batams | 72/68 | 61 | 77.2% | 13 |
| uang_jalans / uang_jalan_bongkarans | 22/20 | 20 | 90.9% | 11 |
| uang_jalans / uang_jalan_batams | 22/19 | 18 | 78.3% | 10 |
| tanda_terima_tanpa_surat_jalan / tanda_terima_tanpa_surat_jalan_batams | 62/53 | 52 | 82.5% | 30 |
| tanda_terimas_lcl / tanda_terima_lcl_batams | 49/26 | 24 | 47.1% | 3 |
| pengirims / penerimas | 12/13 | 8 | 47.1% | 0 |
| tujuans / tujuan_kegiatan_utamas | 15/20 | 7 | 25.0% | 0 |

Surat Jalan muat dan bongkar berbeda nama nomor (`no_surat_jalan` / `nomor_surat_jalan`), identitas penerima, order/manifest, status pembayaran, dan checkpoint. Nama kolom sama pun dapat memiliki enum berbeda. Pada Uang Jalan, nominal decimal(15,2) di tabel lama berbeda dari decimal(12,2) di utama; batas nominal harus diperiksa saat migrasi.

Tanda terima tanpa SJ memiliki perbedaan JSON/text, ukuran nominal dan tipe ID. LCL Batam memiliki 26 kolom dibanding 49 di utama, sehingga angka kemiripan 90% perlu definisi ulang. Master Tujuan membutuhkan mapping `uang_jalan_20` ke `uang_jalan_20ft`, `antar_20` ke `antar_lokasi_20ft`, dan seterusnya.

Dokumen menyebut `DocumentNumberService`, tetapi pencarian kelas/pemakaiannya di app tidak menemukan service tersebut. Contoh generator yang nyata: `SuratJalanController::generateNomorSuratJalan` di baris 1035 dan `UangJalan::generateNomorUangJalan`. Inventaris penomoran harus menelusuri model/controller/service aktual per modul.

### 7. Pembayaran terpadu membutuhkan lebih dari satu header generik

Pembayaran Uang Jalan memakai SoftDeletes, item pranota pivot, serta item akun. Pembayaran OB memiliki kumpulan ID pranota JSON, DP, akun DP/bank, dan rincian supir. Keduanya memakai CoaTransactionService, tetapi perhitungan dan posting jurnal berada juga pada controller. Lihat `PembayaranPranotaObController.php:204`, `:279`, dan `:661`, serta model `PembayaranPranotaUangJalan` dan `PembayaranPranotaOb`.

Satu layar pemilihan jenis pranota bisa dilakukan bertahap dengan mempertahankan handler tiap jenis. Penyatuan tabel harus menjaga alokasi pembayaran, potongan DP, status, riwayat batal/soft-delete, nomor bukti, dan identitas sumber jurnal. Audit ini tidak memverifikasi keseimbangan seluruh jurnal atau menyatakan data keuangan telah direkonsiliasi.

### 8. Salah nama tabel dan pemisahan domain

`naik_kapals` memang tidak ada, tetapi `naik_kapal` ada dan berisi 17.434 baris. `prospek_batam` tidak ada, tetapi `prospek_batams` ada (0 baris). Keduanya tidak boleh dianggap fitur tanpa tabel hanya karena perbedaan penamaan. `invoices`, `agen_kapals`, dan dua nama persis daftar tagihan sewa yang disebut dokumen memang tidak ditemukan; database masih memiliki tabel backup daftar tagihan sewa.

Pemisahan FCL/LCL, master kontainer/stok, dan pranota stok/BPJS sebaiknya dipertahankan selama audit bisnis lanjutan. Nama tabel atau jumlah kolom tidak cukup untuk menyimpulkan arti aset, hutang/piutang, atau efek stoknya.

## Penilaian 11 kelompok rencana

| Kelompok | Hasil penilaian | Langkah berikutnya |
|---|---|---|
| 1. Surat Jalan | Kandidat layar terpadu; schema/status/nomor belum seragam | Petakan kontrak field dan workflow tiap cabang/kegiatan sebelum migrasi |
| 2. Tanda Terima | Versi Batam kosong pada kandidat yang diperiksa; tipe dokumen/field berbeda | Satukan akses per jenis; jaga FCL/LCL dan dokumen/approval |
| 3. Uang Jalan | Konsolidasi sebagian sudah berjalan | Audit dua data legacy dan pranotanya; gunakan dukungan sumber yang sudah ada |
| 4. Pembayaran Pranota | Aturan OB/UJ berbeda nyata | UI terpadu dahulu; pertahankan posting dan handler per jenis |
| 5. Pranota/Tagihan | Sebagian klaim kosong salah | Keluarkan pranota yang berisi data dari daftar hapus langsung |
| 6. Invoice/Aktivitas | Nama tabel sebagian benar tidak ada; pembayaran invoice tidak kosong | Telusuri route aktif dan relasi payment-invoice sebelum pensiun |
| 7. Prospek/Manifest/BL | Salah nama prospek_batam dan naik_kapals | Gunakan tabel aktual; jaga proses dan dokumen pengiriman terpisah |
| 8. Tarif | 35 tabel benar; UI terpadu sudah ada; rit berisi data | Uji cakupan halaman Master Tarif yang ada dan pemanggil pricelist |
| 9. Vendor | Asumsi lima kosong tidak berlaku | Pertahankan data; rancang pemetaan identitas dan semua referensi |
| 10. Tujuan/Mitra | Tujuan 3/124 sesuai; penerima bertambah menjadi 3.624 | Mapping nama field/ID dan pemeriksaan nilai; pengirim/penerima belum digabung |
| 11. Kontainer/SDM | Kontainer 1.391, stok 1.206; karyawan 1.709 dan non-tetap 21 | Validasi model bisnis dan payroll; tidak ada dasar migrasi langsung |

## Urutan implementasi yang direkomendasikan

1. Perbarui baseline dokumen dengan hasil audit, pisahkan inventaris literal dari route/menu efektif, dan sepakati keputusan tiap kelompok dengan pemilik proses.
2. Tinjau 29 kunci route duplikat, perbedaan middleware, nama route, dan referensi view sebelum membersihkannya. Periksa pula overlap parameter dan nama route yang sama untuk URL berbeda.
3. Uji halaman Master Tarif yang sudah ada. Rancang navigasi terpadu modul lain tanpa memindahkan data terlebih dahulu; pertahankan izin per jenis dan pembatasan cabang.
4. Pilih satu pilot migrasi terbatas setelah mapping field, ID, nomor, status, dan dependensi disepakati. Uang Jalan legacy merupakan kandidat evaluasi, bukan persetujuan migrasi otomatis.
5. Untuk setiap migrasi: siapkan cadangan dan rollback, hitung baris dan total nominal sebelum/sesudah, pastikan relasi dan histori benar, uji buat/edit/approval/bayar/batal/cetak/export/report, lalu UAT pemilik proses. Pensiunkan tabel setelah seluruh pemanggil dialihkan dan hasil direkonsiliasi.

## Lampiran A — perbandingan klaim jumlah data eksplisit

Angka diambil dari penyebutan nama tabel berkode diikuti hitungan dalam tanda kurung pada dua dokumen. Ini tidak mengekstrak semua hitungan pada tabel Markdown pemetaan; inventaris database lengkap ada di Lampiran D.

| Tabel | Dokumen | COUNT(*) lokal | Status |
|---|---:|---:|---|
| `asuransi_tanda_terimas` | 501 | 501 | Sesuai |
| `bls` | 20801 | 20433 | Berbeda |
| `invoice_aktivitas_lain` | 1577 | 1570 | Berbeda |
| `karyawan_tidak_tetaps` | 21 | 21 | Sesuai |
| `karyawans` | 1641 | 1709 | Berbeda |
| `kontainers` | 1395 | 1391 | Berbeda |
| `manifests` | 25982 | 23236 | Berbeda |
| `master_kapals` | 54 | 54 | Sesuai |
| `master_pricelist_demurrages` | 0 | 0 | Sesuai |
| `master_pricelist_sewa_kontainers` | 9 | 9 | Sesuai |
| `master_pricelist_uang_jalan` | 0 | 0 | Sesuai |
| `pembayaran_aktivitas_atbs` | 0 | 0 | Sesuai |
| `pembayaran_aktivitas_lains` | 1700 | 1762 | Berbeda |
| `pembayaran_invoice_aktivitas_lain` | 0 | 1 | Berbeda |
| `pembayaran_pranota_batams` | 100 | 98 | Berbeda |
| `pembayaran_pranota_bpjs` | 31 | 31 | Sesuai |
| `pembayaran_pranota_cat` | 27 | 27 | Sesuai |
| `pembayaran_pranota_lemburs` | 10 | 10 | Sesuai |
| `pembayaran_pranota_ob_antar_gudangs` | 70 | 69 | Berbeda |
| `pembayaran_pranota_obs` | 218 | 217 | Berbeda |
| `pembayaran_pranota_ongkos_truks` | 8 | 8 | Sesuai |
| `pembayaran_pranota_rit_keneks` | 35 | 35 | Sesuai |
| `pembayaran_pranota_rits` | 35 | 35 | Sesuai |
| `pembayaran_pranota_stocks` | 190 | 188 | Berbeda |
| `pembayaran_pranota_surat_jalan` | 0 | 0 | Sesuai |
| `pembayaran_pranota_uang_jalan_batams` | 0 | 0 | Sesuai |
| `pembayaran_pranota_uang_jalan_bongkarans` | 0 | 0 | Sesuai |
| `pembayaran_pranota_uang_jalans` | 1215 | 1210 | Berbeda |
| `penerimas` | 3519 | 3624 | Berbeda |
| `pengirims` | 1084 | 1084 | Sesuai |
| `pranota_bpjs_headers` | 26 | 26 | Sesuai |
| `pranota_stocks` | 1027 | 989 | Berbeda |
| `pranota_surat_jalans` | 0 | 1 | Berbeda |
| `pranota_uang_jalan_batams` | 0 | 0 | Sesuai |
| `pranota_uang_jalan_bongkarans` | 0 | 1 | Berbeda |
| `pranota_uang_jalans` | 1373 | 1369 | Berbeda |
| `pranota_uang_keneks` | 0 | 0 | Sesuai |
| `pranota_uang_rit_batams` | 0 | 0 | Sesuai |
| `pranota_uang_rit_keneks` | 50 | 50 | Sesuai |
| `pranota_uang_rits` | 50 | 50 | Sesuai |
| `pricelist_cat` | 0 | 0 | Sesuai |
| `pricelist_rit` | 0 | 1 | Berbeda |
| `pricelist_sewa_kontainers` | 0 | 0 | Sesuai |
| `prospek` | 11020 | 11297 | Berbeda |
| `stock_kontainers` | 1206 | 1206 | Sesuai |
| `surat_jalan_approvals` | 7679 | 7917 | Berbeda |
| `surat_jalan_batams` | 0 | 0 | Sesuai |
| `surat_jalan_bongkaran_batams` | 3710 | 3747 | Berbeda |
| `surat_jalan_bongkaran_tanjung_pinangs` | 0 | 0 | Sesuai |
| `surat_jalan_bongkarans` | 1371 | 1442 | Berbeda |
| `surat_jalan_tarik_kosong_batams` | 2387 | 2381 | Berbeda |
| `surat_jalans` | 7751 | 7917 | Berbeda |
| `tagihan_lolo_batam_v2` | 0 | 0 | Sesuai |
| `tagihan_lolo_batams` | 2 | 2 | Sesuai |
| `tagihan_pelindos` | 0 | 0 | Sesuai |
| `tanda_terima_bongkarans` | 863 | 863 | Sesuai |
| `tanda_terima_lcl_batams` | 0 | 0 | Sesuai |
| `tanda_terima_tanpa_surat_jalan` | 1918 | 1914 | Berbeda |
| `tanda_terima_tanpa_surat_jalan_batams` | 0 | 0 | Sesuai |
| `tanda_terimas` | 7626 | 7894 | Berbeda |
| `tanda_terimas_lcl` | 4221 | 4485 | Berbeda |
| `tujuan_kegiatan_utamas` | 124 | 124 | Sesuai |
| `tujuans` | 3 | 3 | Sesuai |
| `uang_jalan_adjustments` | 334 | 334 | Sesuai |
| `uang_jalan_approval_requests` | 7 | 7 | Sesuai |
| `uang_jalan_batams` | 0 | 0 | Sesuai |
| `uang_jalan_bongkarans` | 2 | 2 | Sesuai |
| `uang_jalans` | 8509 | 8425 | Berbeda |
| `vendor_amprahans` | 0 | 453 | Berbeda |
| `vendor_asuransi` | 0 | 8 | Berbeda |
| `vendor_bengkel` | 0 | 3 | Berbeda |
| `vendor_invoices` | 0 | 0 | Sesuai |
| `vendor_kontainer_sewas` | 0 | 0 | Sesuai |
| `vendor_supirs` | 0 | 4 | Berbeda |

## Lampiran B — duplikasi method/domain/URI terverifikasi

| Method | URI akhir | Baris routes/web.php |
|---|---|---|
| POST | `master/pengirim-import` | 1263, 3688 |
| POST | `master/karyawan/import-dpp` | 1358, 1380 |
| GET | `biaya-kapal/get-containers-by-voyage` | 3090, 3113 |
| GET | `stock-ban` | 3398, 7509 |
| GET | `stock-ban/create` | 3407, 7512 |
| POST | `stock-ban` | 3410, 7515 |
| GET | `stock-ban/{stock_ban}` | 3416, 7560 |
| GET | `stock-ban/{stock_ban}/edit` | 3419, 7563 |
| PUT | `stock-ban/{stock_ban}` | 3422, 7566 |
| PUT | `stock-ban/{stock_ban}/masak` | 3425, 7521 |
| PUT | `stock-ban/{stock_ban}/hilang` | 3431, 7536 |
| DELETE | `stock-ban/{stock_ban}` | 3437, 7575 |
| GET | `pranota-uang-jalan-bongkaran` | 4706, 4822 |
| GET | `pranota-ob` | 4711, 4722 |
| GET | `surat-jalan-bongkaran/{suratJalanBongkaran}/download` | 4912, 5034 |
| GET | `surat-jalan-bongkaran/print-ba/{bl}` | 4978, 5029 |
| GET | `pembayaran-pranota-rit` | 5213, 6007 |
| GET | `pembayaran-pranota-rit/create` | 5216, 6010 |
| POST | `pembayaran-pranota-rit` | 5219, 6016 |
| GET | `pembayaran-pranota-rit/generate-nomor` | 5222, 6013 |
| GET | `tanda-terima-tanpa-surat-jalan` | 5678, 5733 |
| GET | `tanda-terima-tanpa-surat-jalan/create` | 5678, 5733 |
| POST | `tanda-terima-tanpa-surat-jalan` | 5678, 5733 |
| GET | `tanda-terima-tanpa-surat-jalan/{tanda_terima_tanpa_surat_jalan}` | 5678, 5733 |
| GET | `tanda-terima-tanpa-surat-jalan/{tanda_terima_tanpa_surat_jalan}/edit` | 5678, 5733 |
| PUT | `tanda-terima-tanpa-surat-jalan/{tanda_terima_tanpa_surat_jalan}` | 5678, 5733 |
| PATCH | `tanda-terima-tanpa-surat-jalan/{tanda_terima_tanpa_surat_jalan}` | 5678, 5733 |
| DELETE | `tanda-terima-tanpa-surat-jalan/{tanda_terima_tanpa_surat_jalan}` | 5678, 5733 |
| GET | `ob` | 6411, 6638 |

## Lampiran C — referensi vendor terverifikasi

| Tabel anak | Kolom | Master | Non-null | Orphan |
|---|---|---|---:|---:|
| aktivitas_lainnya | vendor_id | vendor_bengkel | 0 | 0 |
| asuransi_tanda_terimas | vendor_asuransi_id | vendor_asuransi | 501 | 0 |
| invoice_tagihan_vendors | vendor_id | vendor_supirs | 43 | 0 |
| master_pricelist_vendor_supirs | vendor_id | vendor_supirs | 7 | 0 |
| pembayaran_pranota_vendor_supirs | vendor_id | vendor_supirs | 37 | 0 |
| perbaikan_kontainers | vendor_bengkel_id | vendor_bengkel | 555 | 0 |
| pranota_invoice_vendor_supirs | vendor_id | vendor_supirs | 42 | 0 |
| pranota_ongkos_truks | vendor_id | vendor_supirs | 0 | 0 |
| stock_amprahans | vendor_amprahan_id | vendor_amprahans | 6008 | 0 |
| tagihan_supir_vendors | vendor_id | vendor_supirs | 334 | 0 |
| vendor_invoices | vendor_id | vendor_kontainer_sewas | 0 | 0 |

## Lampiran D — inventaris seluruh tabel

| Tabel | Baris COUNT(*) |
|---|---:|
| `absensi_deletion_marks` | 21 |
| `absensis` | 169792 |
| `adms_commands` | 6 |
| `aktivitas_lainnya` | 0 |
| `akun_coa` | 432 |
| `alat_berats` | 17 |
| `apd_return_histories` | 0 |
| `approval_tanda_terima_2_exports` | 3 |
| `approval_tanda_terima_2_fcl_shippers` | 1 |
| `approval_tanda_terima_2_goods` | 346 |
| `approval_tanda_terima_2_incomplete_marks` | 33 |
| `approval_tanda_terima_2_orders` | 56 |
| `approval_tanda_terima_2_shipper_overrides` | 134 |
| `armada_unavailabilities` | 0 |
| `asset_karyawan_histories` | 0 |
| `assets` | 450 |
| `asuransi_tanda_terimas` | 501 |
| `audit_logs` | 433141 |
| `banks` | 13 |
| `beritas` | 2 |
| `biaya_bensin` | 413 |
| `biaya_kapal_air` | 977 |
| `biaya_kapal_barang` | 923 |
| `biaya_kapal_buruh_batams` | 441 |
| `biaya_kapal_buruh_bongkars` | 70 |
| `biaya_kapal_demurrages` | 1 |
| `biaya_kapal_dokumens` | 54 |
| `biaya_kapal_freights` | 2 |
| `biaya_kapal_klaims` | 28 |
| `biaya_kapal_labuh_tambat` | 890 |
| `biaya_kapal_lolos` | 2 |
| `biaya_kapal_meratus` | 346 |
| `biaya_kapal_meratus_stages` | 8 |
| `biaya_kapal_nota_returs` | 0 |
| `biaya_kapal_operasional_items` | 0 |
| `biaya_kapal_operasionals` | 237 |
| `biaya_kapal_opp_opt_manifest` | 0 |
| `biaya_kapal_opp_opts` | 922 |
| `biaya_kapal_pelindos` | 11 |
| `biaya_kapal_perijinan` | 214 |
| `biaya_kapal_perijinan_details` | 214 |
| `biaya_kapal_perijinan_karantinas` | 0 |
| `biaya_kapal_perlengkapan` | 205 |
| `biaya_kapal_storages` | 20 |
| `biaya_kapal_stuffing` | 105 |
| `biaya_kapal_tanggal_bayars` | 144 |
| `biaya_kapal_tanto` | 17 |
| `biaya_kapal_temas` | 703 |
| `biaya_kapal_temas_stages` | 38 |
| `biaya_kapal_tenaga_kerjas` | 4392 |
| `biaya_kapal_thcs` | 3 |
| `biaya_kapal_tkbm` | 716 |
| `biaya_kapal_trucking` | 102 |
| `biaya_kapal_umums` | 1 |
| `biaya_kapals` | 1087 |
| `bls` | 20433 |
| `bpjs_effective_values` | 0 |
| `buruhs` | 36 |
| `cabangs` | 3 |
| `cache` | 5 |
| `cache_locks` | 0 |
| `cek_kendaraans` | 5671 |
| `chat_faqs` | 1 |
| `chats` | 3 |
| `coa_transactions` | 9417 |
| `crew_checklists` | 3108 |
| `cutis` | 12 |
| `daftar_tagihan_kontainer_sewa_backup_20251111_165207` | 765 |
| `daftar_tagihan_kontainer_sewa_backup_bulatkan_20251111_170143` | 765 |
| `daftar_tagihan_kontainer_sewa_backup_bulatkan_20251111_171053` | 765 |
| `daftar_tagihan_kontainer_sewa_backup_bulatkan_20251111_171157` | 765 |
| `departemens` | 16 |
| `divisis` | 10 |
| `dokumen_perijinan_kapals` | 0 |
| `failed_jobs` | 0 |
| `gaji_supir_batams` | 76 |
| `gate_in_aktivitas_details` | 0 |
| `gate_in_petikemas_details` | 0 |
| `gate_ins` | 0 |
| `gerak_voyages` | 0 |
| `gps_daily_distances` | 1757 |
| `gps_histories` | 75462 |
| `gudang_positions` | 0 |
| `gudangs` | 26 |
| `hari_liburs` | 0 |
| `history_kontainers` | 42273 |
| `invoice_aktivitas_lain` | 1570 |
| `invoice_aktivitas_lain_listrik` | 9 |
| `invoice_aktivitas_lain_pembayaran` | 5 |
| `invoice_aktivitas_lain_utilities` | 12 |
| `invoice_atb_items` | 70 |
| `invoice_atbs` | 46 |
| `invoice_kanisir_ban_items` | 579 |
| `invoice_kanisir_bans` | 50 |
| `invoice_kas_pinang_items` | 0 |
| `invoice_kas_pinangs` | 0 |
| `invoice_tagihan_vendors` | 43 |
| `jadwal_kapal_berlabuh_universals` | 0 |
| `jam_kerjas` | 6 |
| `jenis_barangs` | 460 |
| `jobs` | 152 |
| `jurnal_entries` | 0 |
| `jurnal_opp_opt_manifest_items` | 0 |
| `jurnal_opp_opts` | 0 |
| `kapal_abk_assignments` | 0 |
| `kapal_spkbms` | 24 |
| `kapals` | 0 |
| `karyawan_apd_transactions` | 0 |
| `karyawan_approval_requests` | 1 |
| `karyawan_family_members` | 844 |
| `karyawan_tidak_tetaps` | 21 |
| `karyawans` | 1709 |
| `kelola_bbm` | 4 |
| `klasifikasi_biayas` | 56 |
| `kode_nomor` | 21 |
| `kontainer_perjalanans` | 1082 |
| `kontainer_sewas` | 0 |
| `kontainers` | 1391 |
| `kwitansi_details` | 1 |
| `kwitansis` | 1 |
| `langsir_batams` | 2376 |
| `lokasi_absensi_karyawan` | 1578 |
| `lokasi_absensis` | 9 |
| `manifest_shipper_details` | 224 |
| `manifest_sugengs` | 7 |
| `manifests` | 23236 |
| `master_chasis_batams` | 51 |
| `master_customer_buruhs` | 18 |
| `master_dokumen_kapal_alexindos` | 76 |
| `master_group_bp_jamsosteks` | 0 |
| `master_gudang_amprahans` | 2 |
| `master_gudang_bans` | 5 |
| `master_item_kwitansis` | 34 |
| `master_jadwal_kapal_berlabuhs` | 1 |
| `master_jenis_layanan_pelabuhans` | 0 |
| `master_kapals` | 54 |
| `master_kartu_bensin_batam_histories` | 45 |
| `master_kartu_bensin_batams` | 4 |
| `master_kegiatans` | 18 |
| `master_lwbp_lamas` | 16 |
| `master_nama_barang_amprahans` | 347 |
| `master_pelabuhans` | 0 |
| `master_pelayanan_pelabuhans` | 0 |
| `master_penerima_bukti_potong_pph` | 99 |
| `master_pengirim_penerima` | 1629 |
| `master_pricelist_air_tawar` | 47 |
| `master_pricelist_biaya_storage_pelindo_tarif_massas` | 7 |
| `master_pricelist_biaya_storage_pelindos` | 4 |
| `master_pricelist_biaya_storages` | 4 |
| `master_pricelist_biaya_trucking` | 6 |
| `master_pricelist_demurrages` | 0 |
| `master_pricelist_freights` | 2 |
| `master_pricelist_kanisir_bans` | 1 |
| `master_pricelist_labuh_tambat` | 126 |
| `master_pricelist_langsir_batams` | 7 |
| `master_pricelist_lemburs` | 2 |
| `master_pricelist_lolo_batams` | 2 |
| `master_pricelist_lolos` | 6 |
| `master_pricelist_ob` | 4 |
| `master_pricelist_ob_antar_gudang` | 28 |
| `master_pricelist_sewa_kontainers` | 9 |
| `master_pricelist_uang_jalan` | 0 |
| `master_pricelist_vendor_supirs` | 8 |
| `master_rumus_bpjs` | 61 |
| `master_terminals` | 0 |
| `master_tujuan_kirim` | 11 |
| `master_tunjangans` | 0 |
| `master_type_bon_amprahans` | 23 |
| `master_uang_lemburs` | 5 |
| `meratus_dp_references` | 0 |
| `meratus_dp_temas_settlements` | 0 |
| `merk_bans` | 53 |
| `mesin_users` | 0 |
| `mesins` | 4 |
| `migrations` | 1870 |
| `mobils` | 117 |
| `naik_kapal` | 17434 |
| `nama_stock_bans` | 25 |
| `nomor_terakhir` | 24 |
| `notifications` | 53235 |
| `order_batams` | 0 |
| `orders` | 6276 |
| `pajaks` | 12 |
| `password_reset_tokens` | 0 |
| `payroll_uang_makans` | 108 |
| `pekerjaans` | 57 |
| `pelamar_karyawans` | 36 |
| `pemakaian_ban` | 1095 |
| `pembatalan_surat_jalans` | 37 |
| `pembayaran_aktivitas_atbs` | 0 |
| `pembayaran_aktivitas_lainnya_supir` | 0 |
| `pembayaran_aktivitas_lains` | 1762 |
| `pembayaran_biaya_kapal_items` | 95 |
| `pembayaran_biaya_kapals` | 97 |
| `pembayaran_invoice_aktivitas_lain` | 1 |
| `pembayaran_invoice_pivot` | 1520 |
| `pembayaran_ob_akun_items` | 36 |
| `pembayaran_obs` | 218 |
| `pembayaran_pranota` | 0 |
| `pembayaran_pranota_batam_akun_items` | 257 |
| `pembayaran_pranota_batam_items` | 95 |
| `pembayaran_pranota_batams` | 98 |
| `pembayaran_pranota_bpjs` | 31 |
| `pembayaran_pranota_bpjs_items` | 31 |
| `pembayaran_pranota_bpjs_parts` | 612 |
| `pembayaran_pranota_cat` | 27 |
| `pembayaran_pranota_cat_akun_items` | 11 |
| `pembayaran_pranota_cat_items` | 27 |
| `pembayaran_pranota_items` | 0 |
| `pembayaran_pranota_lembur_items` | 10 |
| `pembayaran_pranota_lemburs` | 10 |
| `pembayaran_pranota_ob_akun_items` | 48 |
| `pembayaran_pranota_ob_antar_gudang_akun_items` | 37 |
| `pembayaran_pranota_ob_antar_gudangs` | 69 |
| `pembayaran_pranota_obs` | 217 |
| `pembayaran_pranota_ongkos_truk_akun_items` | 2 |
| `pembayaran_pranota_ongkos_truk_items` | 8 |
| `pembayaran_pranota_ongkos_truks` | 8 |
| `pembayaran_pranota_rit_items` | 35 |
| `pembayaran_pranota_rit_kenek_items` | 35 |
| `pembayaran_pranota_rit_keneks` | 35 |
| `pembayaran_pranota_rits` | 35 |
| `pembayaran_pranota_stock_akun_items` | 146 |
| `pembayaran_pranota_stock_items` | 188 |
| `pembayaran_pranota_stocks` | 188 |
| `pembayaran_pranota_surat_jalan` | 0 |
| `pembayaran_pranota_uang_jalan_akun_items` | 9 |
| `pembayaran_pranota_uang_jalan_batam_items` | 0 |
| `pembayaran_pranota_uang_jalan_batams` | 0 |
| `pembayaran_pranota_uang_jalan_bongkaran_items` | 0 |
| `pembayaran_pranota_uang_jalan_bongkarans` | 0 |
| `pembayaran_pranota_uang_jalan_items` | 1362 |
| `pembayaran_pranota_uang_jalans` | 1210 |
| `pembayaran_pranota_uang_rit` | 0 |
| `pembayaran_pranota_vendor_supir_coa_items` | 6 |
| `pembayaran_pranota_vendor_supir_items` | 37 |
| `pembayaran_pranota_vendor_supirs` | 37 |
| `pembayaran_uang_muka` | 0 |
| `pembayaran_uang_muka_supir_details` | 0 |
| `pembayaran_uang_rits` | 0 |
| `pembayarans` | 0 |
| `pembelian_bbm_batams` | 0 |
| `penerimas` | 3624 |
| `pengembalian_asset` | 0 |
| `pengembalian_asset_items` | 0 |
| `pengirims` | 1084 |
| `pengisian_tanggal_dokumens` | 0 |
| `perbaikan_kontainers` | 555 |
| `perencanaan_lemburs` | 5 |
| `pergerakan_kapal` | 192 |
| `perincians` | 16736 |
| `permission_role` | 668 |
| `permissions` | 1334 |
| `permohonan_amprahan_items` | 17 |
| `permohonan_amprahans` | 14 |
| `permohonan_izins` | 156 |
| `permohonan_pinjaman_karyawans` | 0 |
| `persetujuan_absensi_lemburs` | 10 |
| `persetujuan_absensi_lupas` | 119 |
| `personal_access_tokens` | 30 |
| `posisis` | 0 |
| `pranota_atbs` | 0 |
| `pranota_biaya_bensins` | 143 |
| `pranota_bpjs_details` | 610 |
| `pranota_bpjs_headers` | 26 |
| `pranota_gaji_supir_batam_items` | 14 |
| `pranota_gaji_supir_batams` | 2 |
| `pranota_invoice_vendor_supirs` | 42 |
| `pranota_lembur_karyawan_headers` | 53 |
| `pranota_lembur_karyawans` | 323 |
| `pranota_lembur_surat_jalan` | 195 |
| `pranota_lemburs` | 11 |
| `pranota_ob_antar_gudang_items` | 528 |
| `pranota_ob_antar_gudangs` | 69 |
| `pranota_ob_items` | 16121 |
| `pranota_ob_muat_temas` | 3 |
| `pranota_ob_muat_temas_items` | 159 |
| `pranota_obs` | 243 |
| `pranota_ongkos_truk_items` | 528 |
| `pranota_ongkos_truks` | 8 |
| `pranota_perbaikan_kontainers` | 28 |
| `pranota_puml_potongans` | 736 |
| `pranota_pumls` | 11 |
| `pranota_stocks` | 989 |
| `pranota_surat_jalan_items` | 0 |
| `pranota_surat_jalans` | 1 |
| `pranota_tagihan_cat` | 3 |
| `pranota_tagihan_cat_items` | 0 |
| `pranota_tagihan_cats` | 0 |
| `pranota_tagihan_lain_lain_batam_items` | 113 |
| `pranota_tagihan_lain_lain_batams` | 43 |
| `pranota_uang_jalan_batam_items` | 0 |
| `pranota_uang_jalan_batams` | 0 |
| `pranota_uang_jalan_bongkaran_items` | 2 |
| `pranota_uang_jalan_bongkarans` | 1 |
| `pranota_uang_jalan_items` | 8425 |
| `pranota_uang_jalans` | 1369 |
| `pranota_uang_kenek_details` | 0 |
| `pranota_uang_kenek_summary` | 0 |
| `pranota_uang_keneks` | 0 |
| `pranota_uang_makan_details` | 1060 |
| `pranota_uang_makans` | 13 |
| `pranota_uang_rit_batam_items` | 0 |
| `pranota_uang_rit_batams` | 0 |
| `pranota_uang_rit_kenek_details` | 199 |
| `pranota_uang_rit_keneks` | 50 |
| `pranota_uang_rit_supir_details` | 1461 |
| `pranota_uang_rits` | 50 |
| `pricelist_biaya_dokumen` | 2 |
| `pricelist_buruh` | 11 |
| `pricelist_buruh_bongkars` | 3 |
| `pricelist_cat` | 0 |
| `pricelist_gate_ins` | 0 |
| `pricelist_meratus` | 20 |
| `pricelist_opp_opts` | 20 |
| `pricelist_pelindos` | 74 |
| `pricelist_perijinans` | 2 |
| `pricelist_rit` | 1 |
| `pricelist_sewa_kontainers` | 0 |
| `pricelist_tanto` | 7 |
| `pricelist_tarif_history` | 150 |
| `pricelist_temas` | 14 |
| `pricelist_thcs` | 2 |
| `pricelist_tkbms` | 6 |
| `pricelist_uang_jalan_batam` | 50 |
| `prospek` | 11297 |
| `prospek_batams` | 0 |
| `prospek_kapal` | 0 |
| `prospek_kapal_kontainers` | 0 |
| `purchase_order_items` | 6 |
| `purchase_orders` | 4 |
| `push_subscriptions` | 9 |
| `realisasi_uang_muka` | 0 |
| `rincian_kontainer_pelindos` | 7464 |
| `riwayat_utang_karyawans` | 278 |
| `role_user` | 2 |
| `roles` | 7 |
| `saldo_cutis` | 50 |
| `saldo_utang_karyawans` | 26 |
| `sertifikat_kapals` | 25 |
| `sessions` | 737 |
| `shipper_consignees` | 3509 |
| `stock_amprahan_usages` | 7150 |
| `stock_amprahans` | 8006 |
| `stock_ban_dalam_usages` | 1010 |
| `stock_ban_dalams` | 113 |
| `stock_ban_luar_batams` | 50 |
| `stock_ban_usage_histories` | 766 |
| `stock_bans` | 889 |
| `stock_kontainers` | 1206 |
| `stock_ring_velgs` | 4 |
| `stock_velgs` | 5 |
| `stowage_plans` | 30 |
| `surat_jalan_approvals` | 7917 |
| `surat_jalan_arrivals` | 0 |
| `surat_jalan_batams` | 0 |
| `surat_jalan_bongkaran_batams` | 3747 |
| `surat_jalan_bongkaran_driver_progress` | 0 |
| `surat_jalan_bongkaran_tanjung_pinangs` | 0 |
| `surat_jalan_bongkarans` | 1442 |
| `surat_jalan_driver_progress` | 0 |
| `surat_jalan_tarik_kosong_batams` | 2381 |
| `surat_jalans` | 7917 |
| `tagihan_cat` | 74 |
| `tagihan_lain_lain_batam_sequences` | 25 |
| `tagihan_lain_lain_batams` | 113 |
| `tagihan_lolo_batam_items` | 0 |
| `tagihan_lolo_batam_v2` | 0 |
| `tagihan_lolo_batam_v2_items` | 0 |
| `tagihan_lolo_batam_v2_sequences` | 0 |
| `tagihan_lolo_batams` | 2 |
| `tagihan_ob` | 691 |
| `tagihan_pelindo_items` | 0 |
| `tagihan_pelindos` | 0 |
| `tagihan_supir_vendors` | 334 |
| `tanda_terima_asset` | 448 |
| `tanda_terima_asset_fotos` | 1 |
| `tanda_terima_batams` | 0 |
| `tanda_terima_bongkaran_batams` | 0 |
| `tanda_terima_bongkarans` | 863 |
| `tanda_terima_dimensi_items` | 3552 |
| `tanda_terima_lcl` | 75 |
| `tanda_terima_lcl_batam_items` | 0 |
| `tanda_terima_lcl_batams` | 0 |
| `tanda_terima_lcl_items` | 10586 |
| `tanda_terima_lcl_kontainer_pivot` | 4455 |
| `tanda_terima_surat_jalan_tarik_kosong_batams` | 0 |
| `tanda_terima_tanpa_surat_jalan` | 1914 |
| `tanda_terima_tanpa_surat_jalan_batams` | 0 |
| `tanda_terimas` | 7894 |
| `tanda_terimas_lcl` | 4485 |
| `temas_dp_meratus_settlements` | 0 |
| `temas_dp_references` | 17 |
| `terms` | 12 |
| `tipe_akuns` | 15 |
| `tipe_barangs` | 0 |
| `tipe_stock_bans` | 0 |
| `tire_installation_logs` | 229 |
| `tire_wheel_installations` | 182 |
| `tt_lcl_batam_kontainer_pivot` | 0 |
| `tujuan_kegiatan_utamas` | 124 |
| `tujuans` | 3 |
| `type_gaji_karyawan` | 14 |
| `uang_jalan_adjustments` | 334 |
| `uang_jalan_approval_requests` | 7 |
| `uang_jalan_batams` | 0 |
| `uang_jalan_bongkarans` | 2 |
| `uang_jalans` | 8425 |
| `uang_lembur_rules` | 18 |
| `uang_lemburs` | 0 |
| `uang_makans` | 90 |
| `user_feature_permissions` | 4247 |
| `user_permissions` | 7372 |
| `users` | 404 |
| `vendor_amprahans` | 453 |
| `vendor_asuransi` | 8 |
| `vendor_bengkel` | 3 |
| `vendor_invoices` | 0 |
| `vendor_kontainer_sewas` | 0 |
| `vendor_supirs` | 4 |
| `wa_broadcasts` | 0 |
| `wa_phone_overrides` | 0 |
| `wa_templates` | 3 |

## Artefak dan cara mengulang

Jalankan dari root proyek: `php storage/app/verify_erp_consolidation.php`, lalu `php storage/app/verify_erp_relations.php`, lalu `python storage/app/summarize_erp_consolidation.py`. Script Python memerlukan dua dokumen asli di Downloads.

Bukti JSON: `storage/app/erp_consolidation_evidence.json` (route, schema, FK, hitungan), `storage/app/erp_consolidation_relations.json` (agregat relasi), dan `storage/app/erp_consolidation_summary.json` (perbandingan dokumen). Artefak tidak menyalin isi transaksi atau kredensial.

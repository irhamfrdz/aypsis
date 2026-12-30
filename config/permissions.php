<?php

/**
 * Sistem Permission Sederhana AYPSIS
 *
 * Permission Structure:
 * - dashboard: Akses dashboard (semua user)
 * - master-data: Akses semua menu master data
 * - user-approval: Persetujuan user baru
 * - tagihan-kontainer: Menu tagihan kontainer sewa
 *
 * Sub-permissions untuk master data:
 * - master-karyawan
 * - master-user
 * - master-kontainer
 * - master-pricelist-sewa-kontainer
 * - master-tujuan
 * - master-kegiatan
 * - master-permission
 * - master-mobil
 */

return [
    'modules' => [
        'ob-palka-pipa' => [
            'name' => 'OB Palka/Pipa',
            'description' => 'Pengelolaan operasional OB Palka dan Pipa',
            'required' => true,
            'sub_modules' => [
                'ob-palka-pipa-view' => 'Lihat OB Palka/Pipa',
                'ob-palka-pipa-create' => 'Tambah OB Palka/Pipa',
                'ob-palka-pipa-update' => 'Ubah OB Palka/Pipa',
                'ob-palka-pipa-delete' => 'Hapus OB Palka/Pipa',
            ],
        ],
        'approval-lembur-hrd' => [
            'name' => 'Approval Lembur HRD',
            'description' => 'Pemeriksaan absensi lembur di luar perencanaan PIC',
            'required' => true,
            'sub_modules' => [
                'approval-lembur-hrd-view' => 'Lihat Approval Lembur HRD',
                'approval-lembur-hrd-approve' => 'Setujui / Tolak Lembur HRD',
            ],
        ],
        'master-perencanaan-lembur' => [
            'name' => 'Master Perencanaan Lembur',
            'description' => 'Pengelolaan rencana lembur karyawan',
            'required' => true,
            'sub_modules' => [
                'master-perencanaan-lembur-view' => 'Lihat Perencanaan Lembur',
                'master-perencanaan-lembur-create' => 'Tambah Perencanaan Lembur',
                'master-perencanaan-lembur-update' => 'Ubah Perencanaan Lembur',
                'master-perencanaan-lembur-delete' => 'Hapus Perencanaan Lembur',
            ],
        ],
        'rekap-premi-abk' => [
            'name' => 'REKAP PREMI ABK',
            'description' => 'Akses laporan rekap premi Anak Buah Kapal',
            'required' => true,
            'sub_modules' => [
                'rekap-premi-abk-view' => 'Lihat Rekap Premi ABK',
                'rekap-premi-abk-create' => 'Tambah Data Premi ABK',
                'rekap-premi-abk-update' => 'Edit Detail Premi ABK',
            ],
        ],
        'tunjangan-umkm' => [
            'name' => 'TUNJANGAN UMKM',
            'description' => 'Akses halaman Tunjangan UMKM',
            'required' => true,
            'sub_modules' => ['tunjangan-umkm-view' => 'Lihat Tunjangan UMKM'],
        ],
        'pembayaran-aktivitas-atb' => [
            'name' => 'Pembayaran Aktivitas ATB',
            'description' => 'Pembayaran langsung aktivitas ATB dan pencatatan jurnal kas bank',
            'required' => true,
            'sub_modules' => [
                'pembayaran-aktivitas-atb-view' => 'Lihat Pembayaran Aktivitas ATB',
                'pembayaran-aktivitas-atb-create' => 'Buat Pembayaran Aktivitas ATB',
                'pembayaran-aktivitas-atb-update' => 'Ubah Pembayaran Aktivitas ATB',
                'pembayaran-aktivitas-atb-delete' => 'Hapus Pembayaran Aktivitas ATB',
                'pembayaran-aktivitas-atb-approve' => 'Setujui Pembayaran Aktivitas ATB',
                'pembayaran-aktivitas-atb-print' => 'Cetak Pembayaran Aktivitas ATB',
            ],
        ],
        'pengisian-tanggal-dokumen' => [
            'name' => 'Pengisian Tanggal Dokumen',
            'description' => 'Akses dan kelola tanggal dokumen',
            'required' => true,
            'sub_modules' => [
                'pengisian-tanggal-dokumen-manage' => 'Akses dan kelola Pengisian Tanggal Dokumen',
            ],
        ],
        'invoice-kas-pinang' => [
            'name' => 'Invoice Kas Pinang',
            'description' => 'Pencatatan kas internal cabang Pinang',
            'required' => true,
            'sub_modules' => [
                'invoice-kas-pinang-view' => 'Lihat dan cetak Invoice Kas Pinang',
                'invoice-kas-pinang-create' => 'Buat Invoice Kas Pinang',
                'invoice-kas-pinang-update' => 'Ubah Invoice Kas Pinang',
                'invoice-kas-pinang-delete' => 'Hapus Invoice Kas Pinang',
            ],
        ],
        'invoice-atb' => [
            'name' => 'Invoice ATB',
            'description' => 'Pembuatan dan pencatatan Invoice Alat Berat',
            'required' => true,
            'sub_modules' => [
                'invoice-atb-view' => 'Lihat dan cetak Invoice ATB',
                'invoice-atb-create' => 'Buat Invoice ATB',
                'invoice-atb-update' => 'Ubah Invoice ATB dan masukkan ke pranota',
                'invoice-atb-delete' => 'Hapus Invoice ATB',
            ],
        ],
        'surat-jalan-bongkaran-tanjung-pinang' => [
            'name' => 'Surat Jalan Bongkaran Tanjung Pinang',
            'description' => 'Kelola surat jalan bongkaran Tanjung Pinang',
            'required' => true,
            'sub_modules' => [
                'surat-jalan-bongkaran-tanjung-pinang-view' => 'Lihat dan cetak Surat Jalan Bongkaran Tanjung Pinang',
                'surat-jalan-bongkaran-tanjung-pinang-create' => 'Buat Surat Jalan Bongkaran Tanjung Pinang',
                'surat-jalan-bongkaran-tanjung-pinang-update' => 'Ubah Surat Jalan Bongkaran Tanjung Pinang',
                'surat-jalan-bongkaran-tanjung-pinang-delete' => 'Hapus Surat Jalan Bongkaran Tanjung Pinang',
            ],
        ],
        'pembayaran-pranota-bpjs' => [
            'name' => 'Pembayaran Pranota BPJS',
            'description' => 'Pelunasan dan riwayat pembayaran pranota BPJS',
            'required' => true,
            'sub_modules' => [
                'pembayaran-pranota-bpjs-view' => 'Lihat Pembayaran Pranota BPJS',
                'pembayaran-pranota-bpjs-create' => 'Buat Pembayaran Pranota BPJS',
            ],
        ],
        'dashboard' => [
            'name' => 'Dashboard',
            'description' => 'Akses halaman dashboard',
            'required' => false, // Semua user bisa akses
        ],
        'purchase-order' => [
            'name' => 'Purchase Order',
            'description' => 'Kelola pesanan pembelian dan rincian item',
            'required' => true,
            'sub_modules' => [
                'purchase-order-view' => 'Lihat Purchase Order',
                'purchase-order-create' => 'Tambah Purchase Order',
                'purchase-order-update' => 'Ubah Purchase Order',
                'purchase-order-delete' => 'Hapus Purchase Order',
            ],
        ],
        'jurnal-opp-opt' => [
            'name' => 'Jurnal OPT/OPP',
            'description' => 'Kelola jurnal saldo dan kredit OPT/OPP yang berdiri sendiri',
            'required' => true,
            'sub_modules' => [
                'jurnal-opp-opt-view' => 'Lihat Jurnal OPT/OPP',
                'jurnal-opp-opt-create' => 'Tambah Jurnal OPT/OPP',
                'jurnal-opp-opt-update' => 'Ubah Jurnal OPT/OPP',
                'jurnal-opp-opt-delete' => 'Hapus Jurnal OPT/OPP',
            ],
        ],
        'master-data' => [
            'name' => 'Master Data',
            'description' => 'Akses menu master data',
            'required' => true,
            'sub_modules' => [
                'master-karyawan' => 'Manajemen Karyawan',
                'master-group-bp-jamsostek' => 'Manajemen Group BP Jamsostek',
                'master-user' => 'Manajemen User',
                'master-kontainer' => 'Manajemen Kontainer',
                'master-pricelist-sewa-kontainer' => 'Pricelist Sewa Kontainer',
                'master-pricelist-cat' => 'Pricelist CAT',
                'master-pricelist-lolo-batam' => 'Pricelist LOLO Batam',
                'master-pricelist-langsir-batam' => 'Pricelist Langsir Batam',
                'master-pricelist-pelindo' => 'Pricelist Pelindo',
                'master-pricelist-biaya-storage-pelindo' => 'Pricelist Biaya Storage Pelindo',
                'master-pricelist-buruh-bongkar' => 'Pricelist Buruh Bongkar',
                'master-tujuan' => 'Manajemen Tujuan',
                'master-kegiatan' => 'Manajemen Kegiatan',
                'master-permission' => 'Manajemen Permission',
                'master-mobil' => 'Manajemen Mobil',
                'master-chasis-batam' => 'Manajemen Chasis Batam',
                'master-tunjangan' => 'Manajemen Tunjangan',
                'master-type-gaji-karyawan' => 'Manajemen Type Gaji Karyawan',
                'master-shipper-consignee' => 'Manajemen Shipper Consignee',
                'master-penerima-bukti-potong-pph' => 'Manajemen Penerima Bukti Potong PPh',
                'master-wa-templates' => 'Manajemen WA Templates',
                'master-wa-broadcast' => 'Manajemen WA Broadcast',
                'master-type-bon-amprahan' => 'Manajemen Type Bon Amprahan',
                'master-nama-barang-amprahan' => 'Manajemen Nama Barang Amprahan',
                'master-jadwal-kapal-berlabuh' => 'Manajemen Jadwal Kapal Berlabuh',
                'master-asset' => 'Manajemen Asset',
            ],
        ],
        'user-approval' => [
            'name' => 'Persetujuan User',
            'description' => 'Menyetujui user baru',
            'required' => true,
        ],
        'approval-absensi-lupa' => [
            'name' => 'Persetujuan Absensi Lupa',
            'description' => 'Menu Persetujuan Absensi Lupa',
            'required' => true,
            'sub_modules' => [
                'approval-absensi-lupa-view' => 'View Persetujuan Absensi Lupa',
                'approval-absensi-lupa-create' => 'Buat Persetujuan Absensi Lupa',
                'approval-absensi-lupa-edit' => 'Edit Persetujuan Absensi Lupa',
                'approval-absensi-lupa-delete' => 'Hapus Persetujuan Absensi Lupa',
                'approval-absensi-lupa-approve' => 'Setuju Persetujuan Absensi Lupa',
            ],
        ],
        'tagihan-kontainer' => [
            'name' => 'Tagihan Kontainer Sewa',
            'description' => 'Menu tagihan kontainer sewa',
            'required' => true,
        ],
        'pembayaran-pranota-ongkos-truk' => [
            'name' => 'Pembayaran Pranota Ongkos Truk',
            'description' => 'Menu pembayaran pranota ongkos truk',
            'required' => true,
            'sub_modules' => [
                'pembayaran-pranota-ongkos-truk-view' => 'View Pembayaran',
                'pembayaran-pranota-ongkos-truk-create' => 'Buat Pembayaran',
                'pembayaran-pranota-ongkos-truk-edit' => 'Edit Pembayaran',
                'pembayaran-pranota-ongkos-truk-delete' => 'Hapus Pembayaran',
            ],
        ],
        'pembayaran-pranota-batam' => [
            'name' => 'Pembayaran Pranota Batam',
            'description' => 'Pembayaran gabungan biaya kapal, tagihan Batam dan stock amprahan Batam',
            'required' => true,
            'sub_modules' => [
                'pembayaran-pranota-batam-view' => 'Lihat Pembayaran',
                'pembayaran-pranota-batam-create' => 'Buat Pembayaran',
                'pembayaran-pranota-batam-edit' => 'Edit Pembayaran',
            ],
        ],
        'pranota-stock' => [
            'name' => 'Pranota Stock Amprahan',
            'description' => 'Menu riwayat pranota stock amprahan',
            'required' => true,
            'sub_modules' => [
                'pranota-stock-view' => 'View Riwayat',
                'pranota-stock-create' => 'Buat Pranota',
                'pranota-stock-print' => 'Cetak Pranota',
                'pranota-stock-delete' => 'Hapus Pranota',
            ],
        ],
        'pranota-perbaikan-kontainer' => [
            'name' => 'Pranota Perbaikan Kontainer',
            'description' => 'Menu riwayat pranota perbaikan kontainer',
            'required' => true,
            'sub_modules' => [
                'pranota-perbaikan-kontainer-view' => 'View Riwayat',
                'pranota-perbaikan-kontainer-create' => 'Buat Pranota',
                'pranota-perbaikan-kontainer-update' => 'Edit Pranota',
                'pranota-perbaikan-kontainer-delete' => 'Hapus Pranota',
                'pranota-perbaikan-kontainer-print' => 'Cetak Pranota',
            ],
        ],
        'pranota-uang-makan' => [
            'name' => 'Pranota Uang Makan',
            'description' => 'Menu Pranota Uang Makan',
            'required' => true,
            'sub_modules' => [
                'pranota-uang-makan-view' => 'View Pranota Uang Makan',
                'pranota-uang-makan-create' => 'Buat Pranota Uang Makan',
                'pranota-uang-makan-edit' => 'Edit Pranota Uang Makan',
                'pranota-uang-makan-delete' => 'Hapus Pranota Uang Makan',
                'pranota-uang-makan-print' => 'Cetak Pranota Uang Makan',
            ],
        ],
        'pranota-puml' => [
            'name' => 'Riwayat Pranota PUML',
            'description' => 'Menu Riwayat Pranota PUML',
            'required' => true,
            'sub_modules' => [
                'pranota-puml-view' => 'View Riwayat Pranota PUML',
                'pranota-puml-create' => 'Buat Pranota PUML',
                'pranota-puml-update' => 'Edit Pranota PUML',
                'pranota-puml-delete' => 'Hapus Pranota PUML',
            ],
        ],
        'pranota-biaya-bensin' => [
            'name' => 'Pranota Biaya Bensin',
            'description' => 'Menu Pranota Biaya Bensin',
            'required' => true,
            'sub_modules' => [
                'pranota-biaya-bensin-view' => 'View Pranota Biaya Bensin',
                'pranota-biaya-bensin-create' => 'Buat Pranota Biaya Bensin',
                'pranota-biaya-bensin-update' => 'Edit Pranota Biaya Bensin',
                'pranota-biaya-bensin-delete' => 'Hapus Pranota Biaya Bensin',
                'pranota-biaya-bensin-print' => 'Cetak Pranota Biaya Bensin',
            ],
        ],
        'tagihan-pelindo' => [
            'name' => 'Tagihan Pelindo',
            'description' => 'Menu tagihan pelindo',
            'required' => true,
            'sub_modules' => [
                'tagihan-pelindo-view' => 'View Tagihan',
                'tagihan-pelindo-create' => 'Buat Tagihan',
                'tagihan-pelindo-edit' => 'Edit Tagihan',
                'tagihan-pelindo-delete' => 'Hapus Tagihan',
            ],
        ],
        'tagihan-lolo-batam-v2' => [
            'name' => 'Tagihan LOLO Batam Ver2',
            'description' => 'Input manual tagihan LOLO Batam Ver2',
            'required' => true,
            'sub_modules' => [
                'tagihan-lolo-batam-v2-view' => 'Lihat Tagihan LOLO Batam Ver2',
                'tagihan-lolo-batam-v2-create' => 'Tambah Tagihan LOLO Batam Ver2',
                'tagihan-lolo-batam-v2-update' => 'Edit Tagihan LOLO Batam Ver2',
                'tagihan-lolo-batam-v2-delete' => 'Hapus Tagihan LOLO Batam Ver2',
                'tagihan-lolo-batam-v2-print' => 'Cetak Tagihan LOLO Batam Ver2',
            ],
        ],
        'tagihan-lolo-batam' => [
            'name' => 'Tagihan LOLO Batam',
            'description' => 'Menu tagihan LOLO Batam',
            'required' => true,
            'sub_modules' => [
                'tagihan-lolo-batam-view' => 'View Tagihan LOLO Batam',
                'tagihan-lolo-batam-create' => 'Buat Tagihan LOLO Batam',
                'tagihan-lolo-batam-update' => 'Edit Tagihan LOLO Batam',
                'tagihan-lolo-batam-delete' => 'Hapus Tagihan LOLO Batam',
                'tagihan-lolo-batam-approve' => 'Approve Tagihan LOLO Batam',
                'tagihan-lolo-batam-print' => 'Cetak Tagihan LOLO Batam',
                'tagihan-lolo-batam-export' => 'Export Tagihan LOLO Batam',
            ],
        ],
        'tagihan-service-kendaraan-batam' => [
            'name' => 'Tagihan Lain Lain Batam',
            'description' => 'Menu tagihan lain lain Batam',
            'required' => true,
            'sub_modules' => [
                'tagihan-service-kendaraan-batam-view' => 'Lihat Tagihan Lain Lain Batam',
                'tagihan-service-kendaraan-batam-create' => 'Tambah Tagihan Lain Lain Batam',
                'tagihan-service-kendaraan-batam-update' => 'Edit Tagihan Lain Lain Batam',
                'tagihan-service-kendaraan-batam-delete' => 'Hapus Tagihan Lain Lain Batam',
            ],
        ],
        'pranota-tagihan-lain-lain-batam' => [
            'name' => 'Pranota Tagihan Lain Lain Batam',
            'description' => 'Menu pranota tagihan Lain Lain Batam',
            'required' => true,
            'sub_modules' => [
                'pranota-tagihan-lain-lain-batam-view' => 'Lihat Pranota Tagihan Lain Lain Batam',
                'pranota-tagihan-lain-lain-batam-create' => 'Buat Pranota Tagihan Lain Lain Batam',
                'pranota-tagihan-lain-lain-batam-delete' => 'Hapus Pranota Tagihan Lain Lain Batam',
            ],
        ],
        'pranota-lolo-batam' => [
            'name' => 'Pranota LOLO Batam',
            'description' => 'Menu pranota LOLO Batam',
            'required' => true,
            'sub_modules' => [
                'pranota-lolo-batam-view' => 'View Pranota LOLO Batam',
                'pranota-lolo-batam-create' => 'Buat Pranota LOLO Batam',
                'pranota-lolo-batam-update' => 'Edit Pranota LOLO Batam',
                'pranota-lolo-batam-delete' => 'Hapus Pranota LOLO Batam',
                'pranota-lolo-batam-approve' => 'Approve Pranota LOLO Batam',
                'pranota-lolo-batam-print' => 'Cetak Pranota LOLO Batam',
                'pranota-lolo-batam-export' => 'Export Pranota LOLO Batam',
            ],
        ],
        'pembelian-bbm-batam' => [
            'name' => 'Pembelian BBM Batam',
            'description' => 'Menu pembelian BBM Batam',
            'required' => true,
            'sub_modules' => [
                'pembelian-bbm-batam-view' => 'View Pembelian BBM Batam',
                'pembelian-bbm-batam-create' => 'Buat Pembelian BBM Batam',
                'pembelian-bbm-batam-edit' => 'Edit Pembelian BBM Batam',
                'pembelian-bbm-batam-delete' => 'Hapus Pembelian BBM Batam',
            ],
        ],
        'master-kartu-bensin-batam' => [
            'name' => 'Master Kartu Bensin Batam',
            'description' => 'Menu master kartu bensin Batam',
            'required' => true,
            'sub_modules' => [
                'master-kartu-bensin-batam-view' => 'View Kartu Bensin Batam',
                'master-kartu-bensin-batam-create' => 'Buat Kartu Bensin Batam',
                'master-kartu-bensin-batam-edit' => 'Edit Kartu Bensin Batam',
                'master-kartu-bensin-batam-delete' => 'Hapus Kartu Bensin Batam',
            ],
        ],
        'pranota-topup-kartu-bensin-batam' => [
            'name' => 'Pranota Top Up Kartu Bensin Batam',
            'description' => 'Menu daftar pranota top up kartu bensin Batam',
            'required' => true,
            'sub_modules' => [
                'pranota-topup-kartu-bensin-batam-view' => 'Lihat Pranota Top Up Kartu Bensin Batam',
            ],
        ],
        'gaji-supir-batam' => [
            'name' => 'Gaji Supir Batam',
            'description' => 'Menu Gaji Supir Batam',
            'required' => true,
            'sub_modules' => [
                'gaji-supir-batam-view' => 'View Gaji Supir Batam',
                'gaji-supir-batam-create' => 'Buat Gaji Supir Batam',
                'gaji-supir-batam-edit' => 'Edit Gaji Supir Batam',
                'gaji-supir-batam-delete' => 'Hapus Gaji Supir Batam',
                'gaji-supir-batam-export' => 'Export Gaji Supir Batam',
            ],
        ],
        'pranota-gaji-supir-batam' => [
            'name' => 'Pranota Gaji Supir Batam',
            'description' => 'Menu Pranota Gaji Supir Batam',
            'required' => true,
            'sub_modules' => [
                'pranota-gaji-supir-batam-view' => 'Lihat Pranota Gaji Supir Batam',
                'pranota-gaji-supir-batam-create' => 'Buat Pranota Gaji Supir Batam',
                'pranota-gaji-supir-batam-delete' => 'Hapus Pranota Gaji Supir Batam',
            ],
        ],
        'report-kerja-supir-batam' => [
            'name' => 'Report Kerja Supir Batam',
            'description' => 'Menu Report Kerja Supir Batam',
            'required' => true,
            'sub_modules' => [
                'report-kerja-supir-batam-view' => 'View Report Kerja Supir Batam',
            ],
        ],
        'report-history-cuti' => [
            'name' => 'Report History Cuti',
            'description' => 'Menu Report History Cuti',
            'required' => true,
            'sub_modules' => [
                'report-history-cuti-view' => 'View Report History Cuti',
            ],
        ],
        'payroll' => [
            'name' => 'Payroll',
            'description' => 'Menu Payroll Karyawan',
            'required' => true,
            'sub_modules' => [
                'payroll-view' => 'View Payroll',
                'payroll-create' => 'Buat Payroll',
                'payroll-edit' => 'Edit Payroll',
                'payroll-delete' => 'Hapus Payroll',
                'payroll-uang-karyawan-view' => 'View Data Uang Karyawan',
                'payroll-uang-karyawan-create' => 'Buat Data Uang Karyawan',
                'payroll-uang-karyawan-edit' => 'Edit Data Uang Karyawan',
                'payroll-uang-karyawan-delete' => 'Hapus Data Uang Karyawan',
            ],
        ],
        'absensi' => [
            'name' => 'Absensi',
            'description' => 'Menu Absensi Karyawan',
            'required' => true,
            'sub_modules' => [
                'absensi-view' => 'View Absensi',
                'absensi-create' => 'Buat Absensi',
                'absensi-edit' => 'Edit Absensi',
                'absensi-delete' => 'Hapus Absensi',
                'absensi-rekap' => 'Rekap Absensi',
            ],
        ],
        'hrd-dashboard' => [
            'name' => 'Dashboard HRD',
            'description' => 'Menu Dashboard HRD',
            'required' => true,
            'sub_modules' => [
                'hrd-dashboard-view' => 'View Dashboard HRD',
                'hrd-dashboard-export' => 'Export Rekap HRD',
            ],
        ],
        'data-karyawan' => [
            'name' => 'Data Uang Makan & Cuti',
            'description' => 'Menu Uang Makan dan Cuti',
            'required' => true,
            'sub_modules' => [
                'data-uang-makan-view' => 'View Uang Makan',
                'data-uang-makan-create' => 'Buat Uang Makan',
                'data-uang-makan-edit' => 'Edit Uang Makan',
                'data-uang-makan-delete' => 'Hapus Uang Makan',
                'data-cuti-view' => 'View Cuti',
                'data-cuti-create' => 'Buat Cuti',
                'data-cuti-edit' => 'Edit Cuti',
                'data-cuti-delete' => 'Hapus Cuti',
            ],
        ],
        'chatbox' => [
            'name' => 'Chatbox Management',
            'description' => 'Kelola obrolan pengunjung dari landing page',
            'required' => true,
            'sub_modules' => [
                'chatbox-view' => 'View Chatbox',
                'chatbox-create' => 'Buat Chat/FAQ',
                'chatbox-edit' => 'Edit Chat/FAQ',
                'chatbox-delete' => 'Hapus Chat/FAQ',
            ],
        ],
        'permohonan-amprahan' => [
            'name' => 'Permintaan Amprahan',
            'description' => 'Menu Permintaan Amprahan ABK',
            'required' => true,
            'sub_modules' => [
                'permohonan-amprahan-view' => 'View Permohonan Amprahan',
                'permohonan-amprahan-create' => 'Create Permohonan Amprahan',
                'permohonan-amprahan-update' => 'Update Permohonan Amprahan',
                'permohonan-amprahan-delete' => 'Delete Permohonan Amprahan',
                'permohonan-amprahan-approve' => 'Approve Permohonan Amprahan',
                'permohonan-amprahan-print' => 'Print Permohonan Amprahan',
                'permohonan-amprahan-export' => 'Export Permohonan Amprahan',
            ],
        ],
        'permohonan-pinjaman-karyawan' => [
            'name' => 'Permohonan Pinjaman Karyawan',
            'description' => 'Pengajuan dan persetujuan pinjaman karyawan',
            'required' => true,
            'sub_modules' => [
                'permohonan-pinjaman-karyawan-view' => 'View Permohonan Pinjaman Karyawan',
                'permohonan-pinjaman-karyawan-create' => 'Create Permohonan Pinjaman Karyawan',
                'permohonan-pinjaman-karyawan-approve' => 'Approve Permohonan Pinjaman Karyawan',
            ],
        ],
        'riwayat-pasang-ban' => [
            'name' => 'Riwayat Pasang Ban',
            'description' => 'Menu Riwayat Pemasangan Ban',
            'required' => true,
            'sub_modules' => [
                'riwayat-pasang-ban-view' => 'View Riwayat Pasang Ban',
                'riwayat-pasang-ban-export' => 'Export Riwayat Pasang Ban',
            ],
        ],
    ],

    'menu_permissions' => [
        'data-uang-makan' => ['data-uang-makan-view'],
        'data-cuti' => ['data-cuti-view'],
        // Dashboard - semua user bisa akses
        'dashboard' => [],

        // Master Data - butuh permission master-data atau sub-module specific
        'master' => ['master-data'],

        // User Approval - butuh master-user atau user-approval
        'user-approval' => ['master-user', 'user-approval'],

        // Persetujuan Absensi Lupa
        'approval-absensi-lupa' => ['approval-absensi-lupa-view'],

        // Tagihan Kontainer - butuh tagihan-kontainer
        'tagihan-kontainer' => ['tagihan-kontainer'],

        // Pembayaran Pranota Ongkos Truk - butuh pembayaran-pranota-ongkos-truk-view
        'pembayaran-pranota-ongkos-truk' => ['pembayaran-pranota-ongkos-truk-view'],

        // Pranota Stock Amprahan - butuh pranota-stock-view
        'pranota-stock' => ['pranota-stock-view'],
        'pembayaran-pranota-batam' => ['pembayaran-pranota-batam-view'],

        // Pranota Perbaikan Kontainer - butuh pranota-perbaikan-kontainer-view
        'pranota-perbaikan-kontainer' => ['pranota-perbaikan-kontainer-view'],

        // Pranota Uang Makan - butuh pranota-uang-makan-view
        'pranota-uang-makan' => ['pranota-uang-makan-view'],

        // Pranota PUML - butuh pranota-puml-view
        'pranota-puml' => ['pranota-puml-view'],

        // Pranota Biaya Bensin - butuh pranota-biaya-bensin-view
        'pranota-biaya-bensin' => ['pranota-biaya-bensin-view'],

        // Tagihan Pelindo - butuh tagihan-pelindo-view
        'tagihan-pelindo' => ['tagihan-pelindo-view'],

        // Tagihan LOLO Batam - butuh tagihan-lolo-batam-view
        'tagihan-lolo-batam' => ['tagihan-lolo-batam-view'],
        'tagihan-lolo-batam-v2' => ['tagihan-lolo-batam-v2-view'],

        // Tagihan Lain Lain Batam
        'tagihan-service-kendaraan-batam' => ['tagihan-service-kendaraan-batam-view'],

        // Pranota LOLO Batam - butuh pranota-lolo-batam-view
        'pranota-lolo-batam' => ['pranota-lolo-batam-view'],

        // Pembelian BBM Batam - butuh pembelian-bbm-batam-view
        'pembelian-bbm-batam' => ['pembelian-bbm-batam-view'],

        // Master Kartu Bensin Batam - butuh master-kartu-bensin-batam-view
        'master-kartu-bensin-batam' => ['master-kartu-bensin-batam-view'],
        'pranota-topup-kartu-bensin-batam' => ['pranota-topup-kartu-bensin-batam-view'],

        // Gaji Supir Batam - butuh gaji-supir-batam-view
        'gaji-supir-batam' => ['gaji-supir-batam-view'],
        'pranota-gaji-supir-batam' => ['pranota-gaji-supir-batam-view'],

        // Report Kerja Supir Batam - butuh report-kerja-supir-batam-view
        'report-kerja-supir-batam' => ['report-kerja-supir-batam-view'],

        // Report History Cuti
        'report-history-cuti' => ['report-history-cuti-view'],

        // Payroll
        'payroll' => ['payroll-view'],
        'payroll-uang-karyawan' => ['payroll-uang-karyawan-view'],

        // Absensi
        'absensi' => ['absensi-view'],
        'absensi-rekap' => ['absensi-rekap'],
        'hrd-dashboard' => ['hrd-dashboard-view', 'hrd-dashboard-export'],

        // Chatbox
        'chatbox' => ['chatbox-view', 'chatbox-create', 'chatbox-edit', 'chatbox-delete'],

        // Permintaan Amprahan
        'permohonan-amprahan' => ['permohonan-amprahan-view'],
        'permohonan-pinjaman-karyawan' => ['permohonan-pinjaman-karyawan-view'],

        // Master Asset
        'master-asset' => ['master-asset-view', 'master-asset-create', 'master-asset-update', 'master-asset-delete', 'asset-view', 'asset-create', 'asset-update', 'asset-delete'],

        // Riwayat Pasang Ban
        'riwayat-pasang-ban' => ['riwayat-pasang-ban-view'],
    ],
];

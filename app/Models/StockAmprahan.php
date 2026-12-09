<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockAmprahan extends Model
{
    use \Illuminate\Database\Eloquent\Factories\HasFactory;

    public const KATEGORI_UTAMA = [
        'ATK & Perlengkapan Kantor',
        'Bahan Habis Pakai & Pelumas',
        'Ban, Velg & Roda',
        'Jasa Perbaikan & Pemeliharaan',
        'K3 & P3K',
        'Kebersihan & Sanitasi',
        'Listrik & Elektronik',
        'Material & Konstruksi',
        'Mesin & Peralatan',
        'Operasional & Administrasi',
        'Peralatan & Perkakas',
        'Perlengkapan Kapal & Umum',
        'Pompa & Perpipaan',
        'Rumah Tangga & Konsumsi',
        'Suku Cadang Mesin & Kendaraan',
    ];

    protected $fillable = [
        'purchase_order_item_id',
        'nomor_bukti',
        'tanggal_beli',
        'type_amprahan',
        'jenis_transaksi',
        'kategori_utama',
        'type_bon_amprahan_id',
        'status_pranota',
        'master_nama_barang_amprahan_id',
        'nama_barang',
        'type_barang',
        'harga_satuan',
        'adjustment',
        'jumlah',
        'satuan',
        'lokasi',
        'lokasi_penyimpanan',
        'gudang',
        'keterangan',
        'vendor_amprahan_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'jumlah' => 'decimal:3',
        'harga_satuan' => 'decimal:2',
        'adjustment' => 'decimal:2',
        'tanggal_beli' => 'date',
    ];

    public function masterNamaBarangAmprahan()
    {
        return $this->belongsTo(MasterNamaBarangAmprahan::class, 'master_nama_barang_amprahan_id');
    }

    public function typeBonAmprahan()
    {
        return $this->belongsTo(MasterTypeBonAmprahan::class, 'type_bon_amprahan_id');
    }

    public function vendorAmprahan()
    {
        return $this->belongsTo(VendorAmprahan::class, 'vendor_amprahan_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function usages()
    {
        return $this->hasMany(StockAmprahanUsage::class, 'stock_amprahan_id');
    }
}

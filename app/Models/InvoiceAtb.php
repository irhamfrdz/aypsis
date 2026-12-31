<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoiceAtb extends Model
{
    public const JENIS_BIAYA = [
        'pelindo' => 'Biaya Pelindo',
        'buruh' => 'Biaya Buruh',
        'tally' => 'Biaya Tally',
        'trucking' => 'Biaya Trucking',
        'delivery_terminal' => 'Biaya Delivery Terminal',
        'forklift' => 'Biaya Forklift',
        'service_forklift' => 'Biaya Perbaikan Alat Berat dan Kendaraan',
        'klaim_barang' => 'Biaya Klaim Barang',
        'karantina' => 'Biaya Karantina',
        'komisi' => 'Biaya Komisi',
        'gaji_karyawan' => 'Biaya Gaji Karyawan',
        'pengiriman_dokumen' => 'Biaya Pengiriman Dokumen',
        'stripping' => 'Biaya Stripping',
    ];

    protected $fillable = [
        'nomor_invoice', 'tanggal_transaksi', 'arus_kas', 'akun_kas_id', 'akun_lawan_id', 'penerima',
        'referensi', 'total', 'status', 'catatan', 'created_by', 'jenis_biaya', 'pelindo_data', 'nama_kapal', 'no_voyage',
    ];

    protected $casts = [
        'pelindo_data' => 'array',
        'tanggal_transaksi' => 'date',
        'total' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceAtbItem::class)->orderBy('id');
    }

    public function pranotaAtb(): BelongsTo
    {
        return $this->belongsTo(PranotaAtb::class);
    }

    public function akunKas(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'akun_kas_id');
    }

    public function akunLawan(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'akun_lawan_id');
    }
}

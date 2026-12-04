<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceAtbItem extends Model
{
    protected $fillable = ['manifest_id', 'nomor_bl', 'nomor_kontainer', 'tanggal_kirim', 'keterangan', 'catatan_perbaikan', 'mobil_id', 'alat_berat_id', 'karyawan_id', 'karyawan_tidak_tetap_id', 'uraian', 'jumlah', 'satuan', 'harga_satuan', 'subtotal'];

    protected $casts = [
        'tanggal_kirim' => 'date:Y-m-d',
        'jumlah' => 'decimal:2',
        'harga_satuan' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(InvoiceAtb::class, 'invoice_atb_id');
    }
}

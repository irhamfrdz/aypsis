<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembayaranPranotaBatam extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['tanggal_pembayaran' => 'date', 'total_pembayaran' => 'decimal:2', 'total_dokumen' => 'decimal:2', 'penyesuaian' => 'decimal:2'];

    public function items()
    {
        return $this->hasMany(PembayaranPranotaBatamItem::class, 'pembayaran_id');
    }

    public function bankCoa()
    {
        return $this->belongsTo(Coa::class, 'bank_coa_id');
    }

    public function biayaCoa()
    {
        return $this->belongsTo(Coa::class, 'biaya_coa_id');
    }

    public function akunItems()
    {
        return $this->hasMany(PembayaranPranotaBatamAkunItem::class, 'pembayaran_id')->orderBy('id');
    }
}

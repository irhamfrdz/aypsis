<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PremiAbk extends Model
{
    protected $table = 'premi_abks';

    protected $fillable = [
        'karyawan_id', 'nik', 'nama_abk', 'bagian', 'jumlah', 'tanggal',
        'no_kbj', 'kapal_id', 'nama_kapal', 'keterangan', 'masa', 'rekap_premi_abk_id',
        'bpjs_tk_aktif', 'potongan_bpjs_tk', 'bpjs_tk_snapshot',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'decimal:2',
        'bpjs_tk_aktif' => 'boolean',
        'potongan_bpjs_tk' => 'decimal:2',
        'bpjs_tk_snapshot' => 'array',
    ];

    public function rekap()
    {
        return $this->belongsTo(RekapPremiAbk::class, 'rekap_premi_abk_id');
    }

    public function getJumlahBersihAttribute(): float
    {
        return (round((float) $this->jumlah * 100) - round((float) $this->potongan_bpjs_tk * 100)) / 100;
    }
}

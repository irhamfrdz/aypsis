<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PremiAbk extends Model
{
    protected $table = 'premi_abks';

    protected $fillable = [
        'karyawan_id', 'nik', 'nama_abk', 'bagian', 'jumlah', 'tanggal',
        'no_kbj', 'kapal_id', 'nama_kapal', 'keterangan', 'masa', 'rekap_premi_abk_id',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'decimal:2',
    ];

    public function rekap()
    {
        return $this->belongsTo(RekapPremiAbk::class, 'rekap_premi_abk_id');
    }
}

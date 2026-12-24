<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PremiAbk extends Model
{
    protected $table = 'premi_abks';

    protected $fillable = [
        'karyawan_id', 'nik', 'nama_abk', 'bagian', 'jumlah', 'tanggal',
        'no_kbj', 'kapal_id', 'nama_kapal', 'keterangan', 'masa',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'decimal:2',
    ];
}

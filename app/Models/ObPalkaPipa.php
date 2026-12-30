<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ObPalkaPipa extends Model
{
    use SoftDeletes;

    protected $table = 'ob_palka_pipas';

    public const JENIS = ['palka' => 'Palka', 'pipa' => 'Pipa'];

    protected $fillable = [
        'tanggal', 'jenis', 'nama_kapal', 'no_voyage', 'nama_supir', 'nomor_polisi',
        'asal', 'tujuan', 'jumlah', 'tarif', 'total', 'keterangan', 'created_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'decimal:2',
        'tarif' => 'decimal:2',
        'total' => 'decimal:2',
    ];
}

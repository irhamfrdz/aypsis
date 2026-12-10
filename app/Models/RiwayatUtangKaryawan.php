<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiwayatUtangKaryawan extends Model
{
    use HasFactory;

    protected $table = 'riwayat_utang_karyawans';

    protected $fillable = [
        'karyawan_id',
        'tanggal',
        'tipe',
        'nominal',
        'referensi',
        'nomor_accurate',
        'keterangan',
        'bank_coa_id',
        'nama_bank_karyawan',
        'no_rekening_karyawan',
        'rincian_coa',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'nominal' => 'decimal:2',
        'rincian_coa' => 'array',
    ];

    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function bankCoa()
    {
        return $this->belongsTo(Coa::class, 'bank_coa_id');
    }
}

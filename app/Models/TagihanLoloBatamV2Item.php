<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TagihanLoloBatamV2Item extends Model
{
    protected $table = 'tagihan_lolo_batam_v2_items';

    protected $fillable = ['nomor_kontainer', 'size', 'tanggal_lolo', 'kegiatan', 'tarif', 'jumlah', 'total', 'operator_karyawan_id', 'operator'];

    protected $casts = ['tanggal_lolo' => 'date', 'tarif' => 'decimal:2', 'jumlah' => 'integer', 'total' => 'decimal:2'];
}

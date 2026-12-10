<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TagihanLoloBatamV2 extends Model
{
    protected $table = 'tagihan_lolo_batam_v2';

    protected $fillable = ['nomor_tagihan', 'tanggal_tagihan', 'vendor', 'kapal', 'voyage', 'keterangan', 'total_tagihan', 'created_by', 'updated_by'];

    protected $casts = ['tanggal_tagihan' => 'date', 'total_tagihan' => 'decimal:2'];

    public function items(): HasMany
    {
        return $this->hasMany(TagihanLoloBatamV2Item::class, 'tagihan_id');
    }
}

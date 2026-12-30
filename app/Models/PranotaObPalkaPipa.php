<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PranotaObPalkaPipa extends Model
{
    protected $fillable = ['nomor_pranota', 'tanggal', 'total', 'status', 'created_by'];

    protected $casts = ['tanggal' => 'date', 'total' => 'decimal:2'];

    public function transactions(): HasMany
    {
        return $this->hasMany(ObPalkaPipa::class);
    }
}

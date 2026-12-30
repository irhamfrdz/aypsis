<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RekapPremiAbk extends Model
{
    protected $fillable = ['tanggal'];

    protected $casts = ['tanggal' => 'date'];

    public function setTanggalAttribute($value): void
    {
        $this->attributes['tanggal'] = \Carbon\Carbon::parse($value)->toDateString();
    }

    public function premis()
    {
        return $this->hasMany(PremiAbk::class);
    }
}

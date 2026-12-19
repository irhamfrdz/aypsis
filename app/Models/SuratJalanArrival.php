<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SuratJalanArrival extends Model
{
    public const DOCUMENTS = [
        'muatan' => SuratJalan::class,
        'bongkaran' => SuratJalanBongkaran::class,
        'bongkaran_batam' => SuratJalanBongkaranBatam::class,
    ];

    public const LOCATIONS = [
        'gudang_customer' => 'Gudang Customer',
        'pelabuhan' => 'Pelabuhan',
    ];

    protected $guarded = ['id'];

    protected $casts = ['arrived_at' => 'datetime'];
}

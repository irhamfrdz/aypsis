<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembayaranPranotaBatamItem extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['subtotal' => 'decimal:2'];
}

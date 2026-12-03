<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PranotaAtb extends Model
{
    protected $fillable = ['nomor_pranota', 'tanggal', 'catatan', 'total', 'status', 'created_by'];

    protected $casts = ['tanggal' => 'date', 'total' => 'decimal:2'];

    public function invoices()
    {
        return $this->hasMany(InvoiceAtb::class);
    }
}

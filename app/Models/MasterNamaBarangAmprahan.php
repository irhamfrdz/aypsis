<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterNamaBarangAmprahan extends Model
{
    use \Illuminate\Database\Eloquent\Factories\HasFactory;

    protected $fillable = [
        'nama_barang',
        'kategori',
        'status',
    ];
}

<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerencanaanLembur extends Model
{
    use Auditable;

    protected $table = 'perencanaan_lemburs';

    protected $fillable = ['karyawan_id', 'nik', 'tanggal', 'jam_mulai', 'jam_selesai', 'keterangan', 'created_by'];

    protected $casts = ['tanggal' => 'date'];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class ApprovalLemburHrd extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_kerja' => 'date', 'waktu' => 'datetime', 'decided_at' => 'datetime', 'rencana_snapshot' => 'array', 'revision' => 'integer',
    ];

    public function setTanggalKerjaAttribute($value): void
    {
        $this->attributes['tanggal_kerja'] = \Carbon\Carbon::parse($value)->toDateString();
    }

    public function absensi()
    {
        return $this->belongsTo(Absensi::class);
    }

    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class);
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function employeeByNik()
    {
        return $this->belongsTo(Karyawan::class, 'nik', 'nik');
    }
}

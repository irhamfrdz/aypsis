<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class JadwalKapalBerlabuhUniversal extends Model
{
    use Auditable;

    protected $table = 'jadwal_kapal_berlabuh_universals';

    protected $fillable = [
        'master_kapal_id', 'nama_kapal', 'no_voyage', 'tanggal_etd', 'estimasi_hari',
        'tanggal_eta', 'posisi', 'keterangan', 'status', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'tanggal_etd' => 'date',
        'tanggal_eta' => 'date',
        'estimasi_hari' => 'integer',
    ];

    public function kapal()
    {
        return $this->belongsTo(MasterKapal::class, 'master_kapal_id');
    }

    public function getDisplayVoyageAttribute(): string
    {
        $voyage = trim((string) $this->no_voyage);
        if (preg_match('/^[A-Z]+(\d+)(PJ|JP|JB|BJ)\d{2,4}$/', strtoupper($voyage), $matches)) {
            return $matches[1].' '.(['PJ' => 'JP', 'BJ' => 'JB'][$matches[2]] ?? $matches[2]);
        }

        return $voyage;
    }
}

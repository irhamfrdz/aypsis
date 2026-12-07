<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    use Auditable, HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'absensis';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'karyawan_id',
        'nik',
        'waktu',
        'tanggal_kerja_manual',
        'tipe',
        'mesin_id',
        'keterangan',
        'verify_mode',
        'latitude',
        'longitude',
        'device',
        'detail_lokasi',
        'foto',
        'status',
        'attendance_uuid',
        'gps_accuracy',
        'payload_integrity',
        'device_time',
        'server_time',
        'sync_time',
        'server_received_at',
        'server_processed_at',
        'timezone',
        'device_id',
        'app_version',
        'os_version',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'waktu' => 'datetime',
        'device_time' => 'datetime',
        'server_time' => 'datetime',
        'sync_time' => 'datetime',
        'server_received_at' => 'datetime',
        'server_processed_at' => 'datetime',
    ];

    /**
     * Get the employee that owns the attendance log.
     */
    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function karyawanByNik()
    {
        return $this->belongsTo(Karyawan::class, 'nik', 'nik');
    }

    public function karyawanTidakTetapByNik()
    {
        return $this->belongsTo(KaryawanTidakTetap::class, 'nik', 'nik');
    }

    /**
     * Get the machine that generated the attendance log.
     */
    public function mesin()
    {
        return $this->belongsTo(Mesin::class, 'mesin_id');
    }

    public static function workDateSql(): string
    {
        return \App\Helpers\AttendanceWorkDate::sql((new static)->getConnection()->getDriverName());
    }

    public function scopeWorkDates($query, $start, $end = null)
    {
        $start = \Carbon\Carbon::parse($start)->startOfDay();
        $end = \Carbon\Carbon::parse($end ?? $start)->startOfDay();

        return $query->where('absensis.waktu', '>=', $start)
            ->where('absensis.waktu', '<', $end->copy()->addDays(2))
            ->whereRaw('('.static::workDateSql().') BETWEEN ? AND ?', [$start->toDateString(), $end->toDateString()]);
    }

    /**
     * Booted function to trigger notifications on created event.
     */
    protected static function booted()
    {
        static::saving(function ($absensi) {
            if ($absensi->waktu !== null && ($absensi->isDirty('waktu') || $absensi->isDirty('tipe'))) {
                $absensi->waktu = \App\Helpers\AttendanceTime::normalize($absensi->waktu, (string) $absensi->tipe);
            }
        });

        static::created(function ($absensi) {
            // Kirim notifikasi hanya ke user 'adit' dan 'kiky'
            $users = \App\Models\User::whereIn('username', ['adit', 'kiky'])->get();

            $karyawanNama = $absensi->karyawan
                ? $absensi->karyawan->nama_lengkap
                : 'Karyawan NIK: '.$absensi->nik;
            $waktuFormatted = $absensi->waktu instanceof \Carbon\Carbon
                ? $absensi->waktu->format('H:i:s')
                : \Carbon\Carbon::parse($absensi->waktu)->format('H:i:s');

            $title = "Absensi Baru: {$absensi->tipe}";
            $body = "{$karyawanNama} telah melakukan absen {$absensi->tipe} pukul {$waktuFormatted}.";

            foreach ($users as $user) {
                // Notifikasi web/database
                $user->notify(new \App\Notifications\AbsensiMasukNotification($absensi));

                // Notifikasi HP/Expo Push
                if ($user->expo_push_token) {
                    \App\Services\ExpoNotificationService::send(
                        $user->expo_push_token,
                        $title,
                        $body,
                        ['absensi_id' => $absensi->id, 'nik' => $absensi->nik]
                    );
                }
            }
        });
    }
}

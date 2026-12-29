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
        'tipe_asal',
        'waktu_asal',
        'session_review_reason',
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
    public static function sessionMetadataAvailable(): bool
    {
        return \Illuminate\Support\Facades\Schema::hasColumn('absensis', 'session_review_reason');
    }

    public static function checkoutTimeSql(): string
    {
        $checkout = "LOWER(REPLACE(tipe, '_', ' ')) IN ('pulang', 'keluar', 'check out', 'out')";
        $fallback = "MAX(CASE WHEN $checkout THEN waktu ELSE NULL END)";
        if (! \Illuminate\Support\Facades\Schema::hasColumn('absensis', 'device')) {
            return $fallback;
        }

        return "COALESCE(MAX(CASE WHEN $checkout AND (device IS NULL OR device != 'Persetujuan Izin') THEN waktu ELSE NULL END), $fallback)";
    }

    protected static function booted()
    {
        static::creating(function ($absensi) {
            if (! static::sessionMetadataAvailable()) {
                return;
            }
            $absensi->tipe_asal ??= $absensi->tipe;
            $absensi->waktu_asal ??= $absensi->waktu;
            // Manual corrections and approved permissions already carry an explicit work date.
            if ($absensi->tanggal_kerja_manual || $absensi->status === 'Manual' || in_array($absensi->device, ['Manual Approval', 'Persetujuan Izin'], true)) {
                return;
            }
            $sessions = app(\App\Services\AttendanceSessionService::class);
            $decision = $sessions->classify(
                (string) $absensi->nik, $absensi->waktu->format('Y-m-d H:i:s'),
                (string) $absensi->tipe_asal, $absensi->karyawan_id, $sessions->isMachineScan($absensi)
            );
            $absensi->fill($decision);
        });

        static::saving(function ($absensi) {
            $approval = app(\App\Services\OvertimePlanApprovalService::class);
            if ($approval->available() && (! $absensi->exists || $absensi->isDirty(['nik', 'karyawan_id', 'waktu', 'tipe', 'tanggal_kerja_manual']))) {
                $absensi->lembur_requires_review = $approval->isOvertime((string) $absensi->tipe);
            }
            if ($absensi->waktu !== null && ($absensi->isDirty('waktu') || $absensi->isDirty('tipe'))) {
                $absensi->waktu = \App\Helpers\AttendanceTime::normalize($absensi->waktu, (string) $absensi->tipe);
            }
        });

        static::saved(function ($absensi) {
            if ($absensi->wasRecentlyCreated || $absensi->wasChanged(['nik', 'karyawan_id', 'waktu', 'tipe', 'tanggal_kerja_manual'])) {
                app(\App\Services\OvertimePlanApprovalService::class)->sync($absensi);
                app(\App\Services\OvertimePlanApprovalService::class)->syncRelated($absensi);
            }
        });

        static::created(function ($absensi) {
            if (static::sessionMetadataAvailable()) {
                app(\App\Services\AttendanceSessionService::class)->reconcileFollowing($absensi);
            }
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

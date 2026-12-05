<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class AttendanceApprovalAccess
{
    public const PERMISSION_TABLES = ['permohonan_izins', 'cutis', 'persetujuan_absensi_lupas', 'persetujuan_absensi_lemburs'];

    private static function isHrd(User $user): bool
    {
        return in_array('HRD', [
            strtoupper(trim($user->karyawan?->pekerjaan ?? '')),
            strtoupper(trim($user->karyawan?->divisi ?? '')),
        ], true);
    }

    public static function scopeEmployee(Builder $query, User $user): Builder
    {
        if (self::isHrd($user)) {
            return $query;
        }

        $picId = $user->karyawan?->id;

        return $picId === null ? $query->whereRaw('1 = 0') : $query->where('karyawans.pic_absensi_id', $picId);
    }

    public static function authorizePermission(User $user, string $table, int $id, bool $pendingOnly = true): object
    {
        abort_unless($user->can('approval-absensi-view'), 403);
        abort_unless(in_array($table, self::PERMISSION_TABLES, true), 422, 'Jenis permohonan tidak valid.');
        $picId = $user->karyawan?->id;
        $isHrd = self::isHrd($user);
        abort_if(! $isHrd && $picId === null, 403);
        $query = DB::table($table)->where('id', $id);
        if (! $isHrd) {
            $query->whereExists(function ($query) use ($table, $picId) {
                $query->selectRaw('1')->from('karyawans')->where('pic_absensi_id', $picId)
                    ->where(function ($query) use ($table) {
                        $query->whereColumn('karyawans.id', $table.'.karyawan_id');
                        if ($table === 'permohonan_izins') {
                            $query->orWhere(function ($query) use ($table) {
                                $query->whereNull($table.'.karyawan_id')->whereColumn('karyawans.nik', $table.'.nik');
                            });
                        }
                    });
            });
        }
        $record = ($pendingOnly ? $query->lockForUpdate() : $query)->first();
        abort_unless($record, 403, 'Permohonan ini hanya dapat diakses oleh PIC terkait.');
        if ($pendingOnly) {
            abort_unless(in_array(strtolower(trim($record->status)), ['pending', 'menunggu persetujuan', 'menunggu', 'pending spv', 'pending hrd'], true),
                409, 'Permohonan ini sudah diproses.');
        }

        return $record;
    }

    public static function pendingQuery(User $user): Builder
    {
        $picId = $user->karyawan?->id;

        return DB::table('absensis as a')
            ->join('karyawans as k', function ($join) {
                $join->on('a.karyawan_id', '=', 'k.id')
                    ->orWhere(function ($query) {
                        $query->whereNull('a.karyawan_id')->whereColumn('a.nik', 'k.nik');
                    });
            })
            ->select('a.*', 'k.nama_lengkap', 'k.divisi', 'k.pekerjaan')
            ->where('a.status', 'PERSETUJUAN')
            ->when($picId !== null,
                fn ($query) => $query->where('k.pic_absensi_id', $picId),
                fn ($query) => $query->whereRaw('1 = 0'));
    }

    public static function authorizePending(User $user, int $attendanceId): void
    {
        abort_unless($user->can('approval-absensi-view'), 403);
        abort_unless(self::pendingQuery($user)->where('a.id', $attendanceId)->exists(), 403,
            'Permintaan ini hanya dapat diproses oleh PIC persetujuan absensi terkait.');
    }
}

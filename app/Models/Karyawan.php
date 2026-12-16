<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class Karyawan extends Model
{
    use Auditable, HasFactory;

    public const NIK_PATTERN = '/\AA[0-9]{4}\z/';

    public static function nikAliases(string $nik): array
    {
        $nik = trim($nik);
        if (preg_match('/\A[0-9]{4}\z/', $nik)) {
            return [$nik, 'A'.$nik];
        }

        $uppercase = strtoupper($nik);
        if (preg_match(self::NIK_PATTERN, $uppercase)) {
            return array_values(array_unique([$nik, $uppercase, substr($uppercase, 1)]));
        }

        return [$nik];
    }

    public function scopeMatchingNik(Builder $query, string $nik): Builder
    {
        $column = $this->qualifyColumn('nik');

        return $query->whereIn($column, self::nikAliases($nik))
            ->orderByRaw("CASE WHEN {$column} = ? THEN 0 ELSE 1 END", [trim($nik)]);
    }

    public static function nikRules(mixed $value, ?self $employee = null): array
    {
        $unique = Rule::unique('karyawans', 'nik');
        if ($employee !== null) {
            $unique->ignore($employee->id);
            if ($value === $employee->nik) {
                return ['required', 'string', $unique];
            }
        }

        return [
            'bail', 'required', 'string', 'regex:'.self::NIK_PATTERN, $unique,
            function ($attribute, $value, $fail) use ($employee) {
                $legacy = self::where('nik', substr($value, 1));
                if ($employee !== null) {
                    $legacy->whereKeyNot($employee->id);
                }
                if ($legacy->exists()) {
                    $fail('NIK sudah terdaftar dalam format lama.');
                }
            },
        ];
    }

    protected $table = 'karyawans';

    protected $fillable = [
        'user_id', 'nik', 'nama_panggilan', 'nama_lengkap', 'plat', 'email', 'ktp', 'kk',
        'alamat', 'rt_rw', 'kelurahan', 'kecamatan', 'kabupaten', 'provinsi', 'kode_pos',
        'alamat_lengkap', 'tempat_lahir', 'tanggal_lahir', 'no_hp', 'jenis_kelamin',
        'status_perkawinan', 'agama', 'divisi', 'departemen', 'pekerjaan', 'posisi', 'penempatan', 'tanggal_masuk', 'tanggal_berhenti',
        'tanggal_masuk_sebelumnya', 'tanggal_berhenti_sebelumnya', 'tanggal_akhir_kontrak', 'catatan', 'catatan_pekerjaan', 'status_pajak',
        'nama_bank', 'bank_cabang', 'akun_bank', 'atas_nama', 'jkn', 'dpp_jkn', 'status_jkn', 'group_jkn', 'tipe_jkn', 'no_ketenagakerjaan', 'dpp_bp_jamsostek', 'status_bp_jamsostek', 'group_bp_jamsostek', 'tipe_bp_jamsostek', 'cabang_bpjs', 'no_sim',
        'sim_berlaku_mulai', 'sim_berlaku_sampai',
        'tanggal_terbit_mcu', 'tanggal_akhir_mcu',
        'cabang', 'nik_supervisor', 'supervisor', 'verification_status', 'verified_by', 'verified_at', 'nominal_uang_makan', 'tunjangan', 'grup', 'grup_bpjs',
        'has_fingerprint', 'has_photo', 'is_special_case', 'pic_absensi_id',
    ];

    protected $dates = [
        'tanggal_lahir', 'tanggal_masuk', 'tanggal_berhenti', 'tanggal_masuk_sebelumnya', 'tanggal_berhenti_sebelumnya',
        'sim_berlaku_mulai', 'sim_berlaku_sampai', 'verified_at',
    ];

    protected $casts = [
        'is_special_case' => 'boolean',
        'tanggal_lahir' => 'date',
        'tanggal_masuk' => 'date',
        'tanggal_akhir_kontrak' => 'date',
        'tanggal_berhenti' => 'date',
        'tanggal_masuk_sebelumnya' => 'date',
        'tanggal_berhenti_sebelumnya' => 'date',
        'sim_berlaku_mulai' => 'date',
        'sim_berlaku_sampai' => 'date',
        'tanggal_terbit_mcu' => 'date',
        'tanggal_akhir_mcu' => 'date',
        'verified_at' => 'datetime',
        'tunjangan' => 'array',
        'grup' => 'array',
        'grup_bpjs' => 'array',
    ];

    public function kapalAbk()
    {
        return $this->belongsToMany(MasterKapal::class, 'kapal_abk_assignments', 'karyawan_id', 'kapal_id')->withTimestamps();
    }

    // In this codebase users table has nullable karyawan_id; keep inverse relation here.
    public function user()
    {
        return $this->hasOne(User::class, 'karyawan_id', 'id');
    }

    public function picAbsensi()
    {
        return $this->belongsTo(self::class, 'pic_absensi_id');
    }

    public function uangMakans()
    {
        return $this->morphMany(UangMakan::class, 'karyawan', 'tipe_karyawan', 'karyawan_id');
    }

    public function uangMakanTerbaru()
    {
        return $this->morphOne(UangMakan::class, 'karyawan', 'tipe_karyawan', 'karyawan_id')->latestOfMany('tanggal');
    }

    public function payrollUangMakan()
    {
        return $this->morphMany(PayrollUangMakan::class, 'karyawan', 'tipe_karyawan', 'karyawan_id');
    }

    /**
     * Get the user who created/inputted this karyawan
     */
    public function getCreatorNameAttribute(): string
    {
        $creatorLog = $this->auditLogs()->whereIn('action', ['created', 'imported'])->orderBy('created_at', 'asc')->first();

        return $creatorLog ? $creatorLog->getUserDisplayName() : '-';
    }

    public function crewChecklists()
    {
        return $this->hasMany(CrewEquipment::class, 'karyawan_id', 'id');
    }

    public function familyMembers()
    {
        return $this->hasMany(KaryawanFamilyMember::class);
    }

    public function saldoCutis()
    {
        return $this->hasMany(SaldoCuti::class)->orderBy('tahun', 'desc');
    }

    public function isAbk(): bool
    {
        return strtolower((string) ($this->divisi ?? '')) === 'abk' || strtolower((string) ($this->pekerjaan ?? '')) === 'abk';
    }

    /**
     * Format date attribute to specified format
     */
    public function formatAsDate(string $attribute, string $format = 'Y-m-d'): ?string
    {
        $value = $this->getAttribute($attribute);

        if (! $value) {
            return null;
        }

        // If it's already a Carbon instance
        if ($value instanceof \Carbon\Carbon) {
            return $value->format($format);
        }

        // If it's a string, try to parse it
        try {
            return \Carbon\Carbon::parse($value)->format($format);
        } catch (\Exception $e) {
            // If parsing fails, return the original value
            return $value;
        }
    }

    /**
     * Generate the next available NIK in the A1514–A9999 range.
     */
    public static function generateNextNik(): string
    {
        $used = self::pluck('nik')->map(fn ($nik) => strtoupper($nik))->flip();
        for ($number = 1514; $number <= 9999; $number++) {
            $nik = 'A'.$number;
            if (! $used->has($nik) && ! $used->has($number)) {
                return $nik;
            }
        }

        throw new \RuntimeException('Rentang NIK A1514–A9999 sudah habis.');
    }

    public function saldoUtang()
    {
        return $this->hasOne(SaldoUtangKaryawan::class, 'karyawan_id');
    }

    public function absensi()
    {
        return $this->hasMany(Absensi::class, 'karyawan_id', 'id');
    }

    public function riwayatUtang()
    {
        return $this->hasMany(RiwayatUtangKaryawan::class, 'karyawan_id');
    }

    public function permohonanPinjaman()
    {
        return $this->hasMany(PermohonanPinjamanKaryawan::class, 'karyawan_id');
    }

    /**
     * Cek apakah karyawan dikecualikan (bebas) dari perhitungan keterlambatan.
     * Bebas keterlambatan untuk penempatan kerja:
     * JAKARTA PELABUHAN, GARASI JAKARTA, JAKARTA PELABUHAN 1, serta variasinya.
     */
    public function isExemptFromTerlambat(): bool
    {
        $penempatan = strtolower(trim($this->penempatan ?? ''));
        if ($penempatan === '') {
            return false;
        }

        $exemptList = [
            'jakarta pelabuhan',
            'jakarta pelabhuhan',
            'garasi jakarta',
            'garasai jakarta',
            'jakarta pelabuhan 1',
            'pelabuhan',
            'garasi',
            'pelabuhan 1',
            '1',
        ];

        if (in_array($penempatan, $exemptList, true)) {
            return true;
        }

        if (str_contains($penempatan, 'pelabuhan') || str_contains($penempatan, 'pelabhuhan')) {
            return true;
        }

        if (str_contains($penempatan, 'garasi') || str_contains($penempatan, 'garasai')) {
            return true;
        }

        return false;
    }
}

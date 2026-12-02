<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'assets';

    protected $fillable = [
        'source_table',
        'source_id',
        'kode_asset',
        'nama_asset',
        'nama_merk',
        'spesifikasi',
        'kategori',
        'tanggal_perolehan',
        'kuantitas',
        'satuan',
        'tanggal_kadaluarsa',
        'kondisi',
        'status',
        'karyawan_id',
        'tanggal_tanda_terima',
        'nomor_seri',
        'nomor_seri_items',
        'lokasi',
        'lokasi_asset',
        'kapal_id',
        'vendor',
        'nomor_faktur',
        'foto',
        'lampiran',
        'keterangan',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'nomor_seri_items' => 'array',
        'tanggal_perolehan' => 'date',
        'tanggal_kadaluarsa' => 'date',
        'tanggal_tanda_terima' => 'date',
    ];

    public function getTanggalReportAttribute(): ?\Carbon\CarbonInterface
    {
        return $this->tanggal_perolehan ?? $this->tanggal_tanda_terima ?? $this->created_at;
    }

    public function getDaftarNomorSeriAttribute(): array
    {
        return $this->nomor_seri_items ?? ($this->nomor_seri
            ? [['nomor' => $this->nomor_seri, 'ukuran' => null]]
            : []);
    }

    public function getNomorSeriDisplayAttribute(): string
    {
        return implode('; ', array_map(fn ($item) => $item['nomor'].(! empty($item['ukuran']) ? ' ('.$item['ukuran'].')' : ''), $this->daftar_nomor_seri));
    }

    public const KATEGORI_OPTIONS = [
        'APD',
        'Elektronik',
        'Elektronik & IT',
        'Kendaraan',
        'Alat Berat',
        'Mesin & Peralatan',
        'Furniture & Fixture',
        'Bangunan & Properti',
        'Lain-lain',
        'Keselamatan',
        'Navigasi',
        'Buku',
        'Perlengkapan',
        'Peta',
    ];

    public const KATEGORI_KAPAL_OPTIONS = [
        'APD',
        'Keselamatan',
        'Navigasi',
        'Buku',
        'Perlengkapan',
        'Peta',
    ];

    public const KONDISI_OPTIONS = [
        'Baik',
        'Rusak Ringan',
        'Rusak Berat',
        'Afkir',
    ];

    public const KONDISI_KAPAL_OPTIONS = [
        'Belum diketahui',
        'Bagus',
        'Baru',
        'Bekas',
        'Bekas/Bagus',
        'Expired Batrai',
        'Kurang',
        'Kurang Bagus',
        'Perlu Servis',
        'Rusak',
        'SPC/Rusak',
    ];

    public const STATUS_OPTIONS = [
        'Tersedia',
        'Digunakan',
        'Dalam Pemeliharaan',
        'Dipinjam',
        'Dijual',
        'Dihapuskan',
    ];

    public const LOKASI_OPTIONS = [
        'Jakarta',
        'Batam',
        'Di kapal',
        'Di bawa oleh karyawan',
    ];

    public const LOKASI_ASSET_OPTIONS = [
        'JKT',
        'BTM',
        'PNG',
    ];

    public const LOKASI_ASSET_KAPAL_OPTIONS = [
        '2 DECK',
        'ACOMODATION',
        'ANJUNGAN',
        'BATH AND AFTER',
        'BRIDGE',
        'CABIN',
        'CABIN F/P PALKA',
        'CO2 ROOM',
        'DAPUR',
        'DECK',
        'DECK BAWAH',
        'DECK KANAN',
        'DECK KIRI',
        'EMERGENCY ROOM',
        'ENGINE ROOM',
        'GALERY KABIN',
        'HALUAN',
        'KAPAL',
        'LAMBUNG KANAN',
        'LAMBUNG KIRI',
        'MAIN DECK',
        'PETA ROOM',
        'RALLING',
        'SHIP',
        'THIRD DECK',
        'TWEEN DECK KIRI',
    ];

    /**
     * Relationship to Karyawan pemegang asset
     */
    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function tandaTerima(): HasOne
    {
        return $this->hasOne(TandaTerimaAsset::class);
    }

    public function kapal(): BelongsTo
    {
        return $this->belongsTo(MasterKapal::class, 'kapal_id');
    }

    /**
     * Relationship to User creator
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relationship to User updater
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Generate next asset code
     */
    public static function generateNextKode(): string
    {
        $lastAsset = self::withTrashed()
            ->orderBy('id', 'desc')
            ->first();

        if (! $lastAsset) {
            return 'AST-0001';
        }

        // Try extracting numeric portion
        if (preg_match('/AST-(\d+)/', $lastAsset->kode_asset, $matches)) {
            $nextNumber = intval($matches[1]) + 1;

            return 'AST-'.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
        }

        return 'AST-'.str_pad((string) ($lastAsset->id + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Badge CSS class for Status
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'Tersedia' => 'bg-green-100 text-green-800 border-green-200',
            'Digunakan' => 'bg-blue-100 text-blue-800 border-blue-200',
            'Dalam Pemeliharaan' => 'bg-amber-100 text-amber-800 border-amber-200',
            'Dipinjam' => 'bg-purple-100 text-purple-800 border-purple-200',
            'Dijual' => 'bg-gray-100 text-gray-800 border-gray-200',
            'Dihapuskan' => 'bg-red-100 text-red-800 border-red-200',
            default => 'bg-gray-100 text-gray-800 border-gray-200',
        };
    }

    /**
     * Badge CSS class for Kondisi
     */
    public function getKondisiBadgeClassAttribute(): string
    {
        return match ($this->kondisi) {
            'Baik' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'Rusak Ringan' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
            'Rusak Berat' => 'bg-red-100 text-red-800 border-red-200',
            'Afkir' => 'bg-zinc-100 text-zinc-800 border-zinc-200',
            default => 'bg-gray-100 text-gray-800 border-gray-200',
        };
    }
}

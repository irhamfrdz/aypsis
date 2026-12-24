<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PembayaranAktivitasLain extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'palka_ke_area',
        'palka_qty',
        'palka_gudang_id',
        'palka_details',
        'jenis_barang_palka',
        'no_kartu_ob',
        'palka_supir_id',
        'palka_kapal_id',
        'palka_plat',
        'nomor',
        'nomor_accurate',
        'tanggal',
        'jenis_aktivitas',
        'lokasi',
        'pph_persen',
        'pph_nominal',
        'pph_manual',
        'jenis_penyesuaian',
        'tipe_penyesuaian',
        'tipe_penyesuaian_detail',
        'sub_jenis_kendaraan',
        'nomor_polisi',
        'nomor_polisi_list',
        'kendaraan_details',
        'nomor_voyage',
        'no_surat_jalan',
        'penerima',
        'keterangan',
        'jumlah',
        'debit_kredit',
        'metode_pembayaran',
        'akun_coa_id',
        'akun_details',
        'gunakan_debit_kredit_per_akun',
        'akun_bank_id',
        'akun_pph_id',
        'invoice_ids',
        'status',
        'approved_by',
        'approved_at',
        'created_by',
    ];

    protected $casts = [
        'palka_qty' => 'decimal:3',
        'palka_details' => 'array',
        'tanggal' => 'date',
        'jumlah' => 'integer',
        'pph_persen' => 'decimal:1',
        'pph_nominal' => 'integer',
        'pph_manual' => 'boolean',
        'grand_total' => 'integer',
        'tipe_penyesuaian' => 'array',
        'tipe_penyesuaian_detail' => 'array',
        'nomor_polisi_list' => 'array',
        'kendaraan_details' => 'array',
        'akun_details' => 'array',
        'gunakan_debit_kredit_per_akun' => 'boolean',
        'approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $payment): void {
            if ($payment->jenis_aktivitas !== 'Pembayaran Pengantaran Palka') {
                foreach (['palka_ke_area', 'palka_qty', 'palka_gudang_id', 'palka_details', 'palka_supir_id', 'palka_kapal_id', 'palka_plat', 'no_kartu_ob'] as $field) {
                    if ($payment->getAttribute($field) !== null) {
                        $payment->setAttribute($field, null);
                    }
                }
            }
            if ($payment->jenis_aktivitas !== 'Pembayaran Pengantaran Palka' && $payment->jenis_barang_palka !== null) {
                $payment->jenis_barang_palka = null;
            }
            $manual = in_array($payment->jenis_aktivitas, ['Pembayaran Kendaraan', 'Pembayaran Lain Lain'], true)
                && (float) $payment->pph_persen > 0
                && (bool) $payment->pph_manual;
            $payment->pph_manual = $manual;
            $totals = self::calculateTotals(
                (int) $payment->jumlah,
                $payment->jenis_aktivitas,
                $payment->pph_persen === null ? null : (float) $payment->pph_persen,
                $manual ? (int) $payment->pph_nominal : null,
                (float) $payment->pph_persen === 2.5 ? self::serviceMemoAmount($payment->akun_details ?? []) : null
            );

            $payment->pph_nominal = $totals['pph_nominal'];
            $payment->grand_total = $totals['grand_total'];
        });
    }

    public static function serviceMemoAmount(array $akunDetails): int
    {
        return (int) collect($akunDetails)
            ->filter(fn ($detail) => preg_match('/\bjasa\b/iu', (string) ($detail['memo'] ?? '')) === 1)
            ->sum('nominal');
    }

    public static function calculateTotals(int $jumlah, ?string $jenisAktivitas, ?float $pphPersen, ?int $manualPphNominal = null, ?int $taxableAmount = null): array
    {
        $pphNominal = in_array($jenisAktivitas, ['Pembayaran Kendaraan', 'Pembayaran Lain Lain'], true)
            ? ($manualPphNominal ?? (int) round(($taxableAmount ?? $jumlah) * ($pphPersen ?? 0) / 100))
            : 0;

        if ($pphNominal < 0 || $pphNominal > $jumlah) {
            throw new \InvalidArgumentException('Nominal PPh harus berada antara 0 dan jumlah pembayaran.');
        }

        return [
            'pph_nominal' => $pphNominal,
            'grand_total' => $jumlah - $pphNominal,
        ];
    }

    public static function requiresDoubleBook(?string $jenisAktivitas, ?string $lokasi): bool
    {
        return ! ($jenisAktivitas === 'Pembayaran Kendaraan' && $lokasi === 'batam');
    }

    public function usesDoubleBook(): bool
    {
        return self::requiresDoubleBook($this->jenis_aktivitas, $this->lokasi);
    }

    public function palkaSupir()
    {
        return $this->belongsTo(Karyawan::class, 'palka_supir_id');
    }

    public function palkaKapal()
    {
        return $this->belongsTo(MasterKapal::class, 'palka_kapal_id');
    }

    public function palkaGudang()
    {
        return $this->belongsTo(Gudang::class, 'palka_gudang_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function akunCoa()
    {
        return $this->belongsTo(Coa::class, 'akun_coa_id');
    }

    public function akunBank()
    {
        return $this->belongsTo(Coa::class, 'akun_bank_id');
    }

    public function akunPph()
    {
        return $this->belongsTo(Coa::class, 'akun_pph_id');
    }

    public function invoices()
    {
        return $this->belongsToMany(
            InvoiceAktivitasLain::class,
            'pembayaran_invoice_pivot',
            'pembayaran_id',
            'invoice_id'
        )->withPivot('jumlah_dibayar')->withTimestamps();
    }

    public function coaTransactions()
    {
        return $this->hasMany(CoaTransaction::class, 'nomor_referensi', 'nomor');
    }

    public static function generateNomor()
    {
        $year = date('Y');
        $month = date('m');
        $prefix = "PAL/{$year}/{$month}/";

        // lockForUpdate() ensures that inside an active DB transaction no other
        // concurrent request can read the same last record before we insert ours,
        // preventing duplicate-nomor race conditions.
        $lastRecord = self::withTrashed()->where('nomor', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderBy('nomor', 'desc')
            ->first();

        if ($lastRecord) {
            $lastNumber = (int) substr($lastRecord->nomor, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix.str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterKartuBensinBatamHistory extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::updating(function (self $history) {
            if ($history->isDirty(['master_kartu_bensin_batam_id', 'nomor_pranota', 'tanggal', 'tipe', 'nominal', 'biaya_admin'])) {
                $history->assertNotPaidByBatam();
            }
        });
        static::deleting(fn (self $history) => $history->assertNotPaidByBatam());
    }

    public function assertNotPaidByBatam(): void
    {
        if (\Illuminate\Support\Facades\Schema::hasColumn('pembayaran_pranota_batam_items', 'topup_kartu_bensin_id')
            && PembayaranPranotaBatamItem::where('topup_kartu_bensin_id', $this->id)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'pembayaran' => 'Pranota top up sudah dibayar melalui Pembayaran Pranota Batam. Ubah pembayaran terlebih dahulu sebelum mengubah atau menghapus pranota.',
            ]);
        }
    }

    protected $table = 'master_kartu_bensin_batam_histories';

    protected $fillable = [
        'master_kartu_bensin_batam_id',
        'nomor_transaksi',
        'nomor_pranota',
        'penerima_id',
        'nomor_rekening',
        'biaya_admin',
        'tanggal',
        'tipe',
        'nominal',
        'saldo_sebelum',
        'saldo_sesudah',
        'keterangan',
        'created_by',
    ];

    protected $casts = [
        'tanggal' => 'datetime',
        'nominal' => 'decimal:2',
        'biaya_admin' => 'decimal:2',
        'saldo_sebelum' => 'decimal:2',
        'saldo_sesudah' => 'decimal:2',
    ];

    // Relationships
    public function card()
    {
        return $this->belongsTo(MasterKartuBensinBatam::class, 'master_kartu_bensin_batam_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function penerima()
    {
        return $this->belongsTo(Karyawan::class, 'penerima_id');
    }
}

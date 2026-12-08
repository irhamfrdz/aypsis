<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BiayaKapal extends Model
{
    use Auditable, SoftDeletes, \App\Traits\ProtectsBatamPaymentSource;

    public function pelindoDetail()
    {
        return $this->hasOne(BiayaKapalPelindo::class);
    }

    public function pelindoDetails()
    {
        return $this->hasMany(BiayaKapalPelindo::class)->orderBy('id');
    }

    protected $table = 'biaya_kapals';

    protected $fillable = [
        'tanggal',
        'nomor_invoice',
        'nomor_referensi',
        'nama_kapal',
        'no_voyage',
        'no_bl',
        'jenis_biaya',
        'lokasi',
        'vendor_id',
        'nominal',
        'pelindo_biaya_admin_nota',
        'pelindo_biaya_materai',
        'pelindo_biaya_kebersihan',
        'pelindo_jumlah_palka',
        'pelindo_biaya_palka',
        'adjustment',
        'dp',
        'sisa_pembayaran',
        'penerima',
        'nama_vendor',
        'nomor_rekening',
        'bank_id',
        'keterangan',
        'bukti',
        'ppn',
        'pph',
        'total_biaya',
        'pph_dokumen',
        'grand_total_dokumen',
        'status_pembayaran',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'nominal' => 'decimal:2',
        'pelindo_biaya_admin_nota' => 'decimal:2',
        'pelindo_biaya_materai' => 'decimal:2',
        'pelindo_biaya_kebersihan' => 'decimal:2',
        'pelindo_jumlah_palka' => 'integer',
        'pelindo_biaya_palka' => 'decimal:2',
        'adjustment' => 'decimal:2',
        'dp' => 'decimal:2',
        'sisa_pembayaran' => 'decimal:2',
        'ppn' => 'decimal:2',
        'pph' => 'decimal:2',
        'total_biaya' => 'decimal:2',
        'pph_dokumen' => 'decimal:2',
        'grand_total_dokumen' => 'decimal:2',
        'nama_kapal' => 'array',
        'no_voyage' => 'array',
        'no_bl' => 'array',
        'status_pembayaran' => 'string',
    ];

    // Accessors
    public function getFormattedNominalAttribute()
    {
        return 'Rp '.number_format($this->nominal, 0, ',', '.');
    }

    public function getDisplayNamaKapalAttribute()
    {
        if (is_array($this->nama_kapal)) {
            return implode(', ', $this->nama_kapal);
        }

        return (string) $this->nama_kapal;
    }

    public function getDisplayNoVoyageAttribute()
    {
        if (is_array($this->no_voyage)) {
            return implode(', ', $this->no_voyage);
        }

        return (string) $this->no_voyage;
    }

    public function getDisplayNoBlAttribute()
    {
        if (is_array($this->no_bl)) {
            return implode(', ', $this->no_bl);
        }

        return (string) $this->no_bl;
    }

    public function getStatusLabelAttribute()
    {
        $status = $this->status_pembayaran ?? 'pending';
        switch ($status) {
            case 'paid':
                return '<span class="px-2 py-1 text-xs font-semibold leading-tight text-green-700 bg-green-100 rounded-full">Lunas</span>';
            case 'cancelled':
                return '<span class="px-2 py-1 text-xs font-semibold leading-tight text-red-700 bg-red-100 rounded-full">Dibatalkan</span>';
            default:
                return '<span class="px-2 py-1 text-xs font-semibold leading-tight text-yellow-700 bg-yellow-100 rounded-full">Belum Lunas</span>';
        }
    }

    public function getJenisBiayaLabelAttribute()
    {
        // Use relationship to get nama from klasifikasi_biayas table
        return $this->klasifikasiBiaya->nama ?? $this->jenis_biaya;
    }

    public function getBuktiArrayAttribute()
    {
        if (empty($this->bukti)) {
            return [];
        }

        $decoded = json_decode($this->bukti, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        return [$this->bukti];
    }

    public function getBuktiFotoAttribute()
    {
        if ($this->bukti && in_array(pathinfo($this->bukti, PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png'])) {
            return asset('storage/'.$this->bukti);
        }

        return null;
    }

    public function getBuktiPdfAttribute()
    {
        if ($this->bukti && pathinfo($this->bukti, PATHINFO_EXTENSION) === 'pdf') {
            return asset('storage/'.$this->bukti);
        }

        return null;
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status_pembayaran', 'pending');
    }

    public function scopePaid($query)
    {
        return $query->where('status_pembayaran', 'paid');
    }

    public function scopeBahanBakar($query)
    {
        return $query->where('jenis_biaya', 'bahan_bakar');
    }

    public function scopePelabuhan($query)
    {
        return $query->where('jenis_biaya', 'pelabuhan');
    }

    public function scopePerbaikan($query)
    {
        return $query->where('jenis_biaya', 'perbaikan');
    }

    public function scopeAwakKapal($query)
    {
        return $query->where('jenis_biaya', 'awak_kapal');
    }

    public function scopeAsuransi($query)
    {
        return $query->where('jenis_biaya', 'asuransi');
    }

    public function scopeLainnya($query)
    {
        return $query->where('jenis_biaya', 'lainnya');
    }

    public function scopeByNamaKapal($query, $namaKapal)
    {
        return $query->where('nama_kapal', $namaKapal);
    }

    public function scopeByPeriode($query, $startDate, $endDate)
    {
        return $query->whereBetween('tanggal', [$startDate, $endDate]);
    }

    // Relationships
    public function pembayarans()
    {
        return $this->belongsToMany(PembayaranBiayaKapal::class, 'pembayaran_biaya_kapal_items', 'biaya_kapal_id', 'pembayaran_biaya_kapal_id')
            ->withPivot('nominal', 'payment_mode', 'dp_item_id', 'nilai_tagihan', 'sisa_setelah_bayar')
            ->withTimestamps();
    }

    public function barangDetails()
    {
        return $this->hasMany(BiayaKapalBarang::class, 'biaya_kapal_id');
    }

    public function tanggalBayarDetails()
    {
        return $this->hasMany(BiayaKapalTanggalBayar::class, 'biaya_kapal_id');
    }

    public function klasifikasiBiaya()
    {
        return $this->belongsTo(KlasifikasiBiaya::class, 'jenis_biaya', 'kode');
    }

    public function vendor()
    {
        return $this->belongsTo(\App\Models\PricelistBiayaDokumen::class, 'vendor_id');
    }

    public function airDetails()
    {
        return $this->hasMany(BiayaKapalAir::class, 'biaya_kapal_id');
    }

    public function tkbmDetails()
    {
        return $this->hasMany(BiayaKapalTkbm::class, 'biaya_kapal_id');
    }

    public function operasionalDetails()
    {
        return $this->hasMany(BiayaKapalOperasional::class, 'biaya_kapal_id');
    }

    public function truckingDetails()
    {
        return $this->hasMany(BiayaKapalTrucking::class, 'biaya_kapal_id');
    }

    public function stuffingDetails()
    {
        return $this->hasMany(BiayaKapalStuffing::class, 'biaya_kapal_id');
    }

    public function perlengkapanDetails()
    {
        return $this->hasMany(BiayaKapalPerlengkapan::class, 'biaya_kapal_id');
    }

    public function dokumens()
    {
        return $this->hasMany(\App\Models\BiayaKapalDokumen::class, 'biaya_kapal_id');
    }

    public function labuhTambatDetails()
    {
        return $this->hasMany(BiayaKapalLabuhTambat::class, 'biaya_kapal_id');
    }

    public function oppOptDetails()
    {
        return $this->hasMany(BiayaKapalOppOpt::class, 'biaya_kapal_id');
    }

    public function thcDetails()
    {
        return $this->hasMany(BiayaKapalThc::class, 'biaya_kapal_id');
    }

    public function loloDetails()
    {
        return $this->hasMany(BiayaKapalLolo::class, 'biaya_kapal_id');
    }

    public function storageDetails()
    {
        return $this->hasMany(BiayaKapalStorage::class, 'biaya_kapal_id');
    }

    public function freightDetails()
    {
        return $this->hasMany(BiayaKapalFreight::class, 'biaya_kapal_id');
    }

    public function perijinanDetails()
    {
        return $this->hasMany(BiayaKapalPerijinan::class, 'biaya_kapal_id');
    }

    public function meratusDetails()
    {
        return $this->hasMany(BiayaKapalMeratus::class, 'biaya_kapal_id');
    }

    public function temasDetails()
    {
        return $this->hasMany(BiayaKapalTemas::class, 'biaya_kapal_id');
    }

    public function tantoDetails()
    {
        return $this->hasMany(BiayaKapalTanto::class, 'biaya_kapal_id');
    }

    public function demurrageDetails()
    {
        return $this->hasMany(BiayaKapalDemurrage::class, 'biaya_kapal_id');
    }

    public function notaReturDetails()
    {
        return $this->hasMany(BiayaKapalNotaRetur::class, 'biaya_kapal_id');
    }

    public function tenagaKerjaDetails()
    {
        return $this->hasMany(BiayaKapalTenagaKerja::class, 'biaya_kapal_id');
    }

    public function buruhBongkar()
    {
        return $this->hasOne(BiayaKapalBuruhBongkar::class, 'biaya_kapal_id');
    }

    public function buruhBongkarDetails()
    {
        return $this->hasMany(BiayaKapalBuruhBongkar::class, 'biaya_kapal_id');
    }

    public function buruhBatamDetails()
    {
        return $this->hasMany(BiayaKapalBuruhBatam::class, 'biaya_kapal_id');
    }

    public function bank()
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function umumDetails()
    {
        return $this->hasMany(BiayaKapalUmum::class, 'biaya_kapal_id');
    }

    public function klaimDetails()
    {
        return $this->hasMany(BiayaKapalKlaim::class, 'biaya_kapal_id');
    }
}

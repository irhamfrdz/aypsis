<?php

namespace App\Console\Commands;

use App\Models\BiayaBensin;
use App\Models\GajiSupirBatam;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecalculateGajiSupirBatamBensin extends Command
{
    protected $signature = 'gaji-supir-batam:recalculate-bensin
        {gaji_id : ID gaji yang akan dicocokkan dengan transaksi bensin pada periodenya}
        {--apply : Simpan perhitungan; tanpa opsi ini hanya pratinjau}';

    protected $description = 'Hitung ulang potongan bensin dan total gaji supir Batam berdasarkan tanggal transaksi saat ini';

    public function handle(): int
    {
        $id = filter_var($this->argument('gaji_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $this->error('ID gaji harus berupa bilangan bulat positif.');

            return self::FAILURE;
        }

        return DB::transaction(function () use ($id) {
            $gaji = GajiSupirBatam::with('karyawan')->lockForUpdate()->find($id);
            if (! $gaji || ! $gaji->tanggal_mulai || ! $gaji->tanggal_selesai) {
                $this->error('Gaji tidak ditemukan atau tanggal periode belum lengkap.');

                return self::FAILURE;
            }
            if ($gaji->status_pembayaran === 'PAID' || $gaji->pranotaItem()->exists()) {
                $this->error('Gaji sudah dibayar atau masuk pranota. Koreksi melalui alur pranota/pembayaran agar nominal terkait tetap sesuai.');

                return self::FAILURE;
            }
            $start = $gaji->tanggal_mulai->toDateString();
            $end = $gaji->tanggal_selesai->toDateString();
            $fuel = BiayaBensin::where('karyawan_id', $gaji->karyawan_id)
                ->whereBetween('tanggal', [$start, $end])->orderBy('tanggal')->orderBy('id')->lockForUpdate()->get();
            $cents = fn ($amount) => (int) round((float) $amount * 100);
            // Keep the same fixed driver rate used by GajiSupirBatamController::calculate.
            $fuelCents = $fuel->sum(fn ($row) => (int) round((float) $row->liter * 13800 * 100));
            $subtotalCents = $cents($gaji->gaji_pokok) + $cents($gaji->uang_malam_libur) - $fuelCents;
            $deductionCents = $gaji->is_potongan_5_persen ? (int) round($subtotalCents * 0.05) : 0;
            $changes = [
                'biaya_bensin' => $fuelCents / 100,
                'nominal_potongan_5_persen' => $deductionCents / 100,
                'total_gaji' => ($subtotalCents - $deductionCents) / 100,
            ];
            $rupiah = fn ($amount) => 'Rp '.number_format((float) $amount, 2, ',', '.');
            $this->info('Gaji #'.$gaji->id.' / '.($gaji->karyawan?->nama_lengkap ?? $gaji->karyawan_id).' / '.$start.' s.d. '.$end);
            $this->table(['Transaksi', 'Tanggal', 'Liter', 'Potongan @ Rp 13.800'], $fuel->map(fn ($row) => [
                $row->nomor_transaksi, $row->tanggal->format('d/m/Y'), $row->liter, $rupiah((float) $row->liter * 13800),
            ])->all());
            $this->table(['Kolom', 'Tersimpan', 'Hasil perhitungan'], collect($changes)->map(fn ($value, $key) => [
                $key, $rupiah($gaji->$key), $rupiah($value),
            ])->values()->all());
            if (! $this->option('apply')) {
                $this->info('PRATINJAU: tidak ada data diubah. Gunakan --apply untuk menyimpan hasil ini.');

                return self::SUCCESS;
            }
            $gaji->fill($changes);
            if ($gaji->isDirty()) {
                $gaji->save();
                $this->info('Potongan bensin dan total gaji berhasil diperbarui.');
            } else {
                $this->info('Data sudah sesuai; tidak ada perubahan.');
            }

            return self::SUCCESS;
        });
    }
}

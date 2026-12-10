<?php

namespace App\Console\Commands;

use App\Models\BiayaBensin;
use App\Models\GajiSupirBatam;
use App\Models\PranotaGajiSupirBatam;
use App\Models\PranotaGajiSupirBatamItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecalculateGajiSupirBatamBensin extends Command
{
    protected $signature = 'gaji-supir-batam:recalculate-bensin
        {gaji_id : ID gaji yang akan dicocokkan dengan transaksi bensin pada periodenya}
        {--apply : Simpan perhitungan; tanpa opsi ini hanya pratinjau}
        {--sync-pranota : Sinkronkan nominal item dan total pranota yang belum dibayar}';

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
            $items = PranotaGajiSupirBatamItem::where('gaji_supir_batam_id', $gaji->id)->lockForUpdate()->get();
            $this->line('Status pembayaran: '.$gaji->status_pembayaran);
            $this->line('Pranota terkait: '.($items->isEmpty() ? 'Tidak ada' : $items->pluck('pranota_id')->unique()->implode(', ')));
            $this->table(['Transaksi', 'Tanggal', 'Liter', 'Potongan @ Rp 13.800'], $fuel->map(fn ($row) => [
                $row->nomor_transaksi, $row->tanggal->format('d/m/Y'), $row->liter, $rupiah((float) $row->liter * 13800),
            ])->all());
            $this->table(['Kolom', 'Tersimpan', 'Hasil perhitungan'], collect($changes)->map(fn ($value, $key) => [
                $key, $rupiah($gaji->$key), $rupiah($value),
            ])->values()->all());
            if (! $this->option('apply')) {
                $this->info('PRATINJAU: tidak ada data diubah. Gunakan --apply untuk menyimpan; tambahkan --sync-pranota jika sudah masuk pranota belum dibayar.');

                return self::SUCCESS;
            }
            $gaji->fill($changes);
            if ($gaji->status_pembayaran === 'PAID') {
                if (! $gaji->isDirty()) {
                    $this->info('Gaji sudah dibayar dan nominal gaji sudah sesuai. Tidak ada data diubah.');

                    return self::SUCCESS;
                }
                $this->error('Gaji #'.$gaji->id.' berstatus PAID. Koreksi selisih melalui proses pembayaran/penyesuaian; script tidak mengubah nominal gaji yang sudah dibayar.');

                return self::FAILURE;
            }
            if ($items->isNotEmpty() && ! $this->option('sync-pranota')) {
                $this->error('Gaji #'.$gaji->id.' masuk pranota #'.$items->pluck('pranota_id')->unique()->implode(', #').'. Jalankan ulang dengan --apply --sync-pranota untuk menyelaraskan gaji dan pranota yang belum dibayar.');

                return self::FAILURE;
            }
            $pranotas = collect();
            $allItems = collect();
            if ($items->isNotEmpty()) {
                $pranotas = PranotaGajiSupirBatam::whereIn('id', $items->pluck('pranota_id'))->orderBy('id')->lockForUpdate()->get();
                if ($pranotas->count() !== $items->pluck('pranota_id')->unique()->count()) {
                    $this->error('Pranota induk tidak ditemukan. Periksa keterkaitan item sebelum koreksi.');

                    return self::FAILURE;
                }
                $allItems = PranotaGajiSupirBatamItem::whereIn('pranota_id', $pranotas->pluck('id'))->orderBy('id')->lockForUpdate()->get();
                $relatedSalaries = GajiSupirBatam::whereIn('id', $allItems->pluck('gaji_supir_batam_id'))->orderBy('id')->lockForUpdate()->get();
                if ($relatedSalaries->contains(fn ($salary) => $salary->status_pembayaran === 'PAID')) {
                    $this->error('Pranota terkait memuat gaji yang sudah dibayar. Koreksi melalui proses pembayaran/penyesuaian.');

                    return self::FAILURE;
                }
                foreach ($items as $item) {
                    if ($cents($item->pph) < 0 || $cents($item->bpjs) < 0 || $cents($changes['total_gaji']) < $cents($item->pph) + $cents($item->bpjs)) {
                        $this->error('Total gaji baru tidak mencukupi PPh/BPJS pada pranota. Periksa potongan pranota terlebih dahulu.');

                        return self::FAILURE;
                    }
                }
            }
            if ($gaji->isDirty()) {
                $gaji->save();
                $this->info('Potongan bensin dan total gaji berhasil diperbarui.');
            } else {
                $this->info('Data sudah sesuai; tidak ada perubahan.');
            }
            foreach ($items as $item) {
                $newTotal = ($cents($changes['total_gaji']) - $cents($item->pph) - $cents($item->bpjs)) / 100;
                $this->line('Item pranota #'.$item->id.': '.$rupiah($item->total_gaji).' -> '.$rupiah($newTotal).' (PPh/BPJS tetap).');
                $item->update(['total_gaji' => $newTotal]);
                $allItems->firstWhere('id', $item->id)->total_gaji = $newTotal;
            }
            foreach ($pranotas as $pranota) {
                $newTotal = $allItems->where('pranota_id', $pranota->id)->sum(fn ($item) => $cents($item->total_gaji)) / 100;
                $this->line('Pranota '.$pranota->nomor_pranota.': '.$rupiah($pranota->total_gaji).' -> '.$rupiah($newTotal));
                $pranota->update(['total_gaji' => $newTotal]);
            }

            return self::SUCCESS;
        }, 3);
    }
}

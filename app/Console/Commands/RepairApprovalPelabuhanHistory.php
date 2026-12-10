<?php

namespace App\Console\Commands;

use App\Models\Gudang;
use App\Models\HistoryKontainer;
use App\Models\TandaTerima;
use App\Services\ApprovalPelabuhanHistoryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RepairApprovalPelabuhanHistory extends Command
{
    protected $signature = 'approval-pelabuhan:repair-history
        {no_surat_jalan : Nomor surat jalan pada tanda terima yang sudah approved}
        {--gudang= : Nama gudang approval, CY SUNKEL atau SS JKT}
        {--apply : Simpan koreksi; tanpa opsi ini hanya pratinjau}';

    protected $description = 'Pulihkan history approval pelabuhan yang terlewat tanpa menggandakan pergerakan';

    public function handle(ApprovalPelabuhanHistoryService $service): int
    {
        return DB::transaction(function () use ($service) {
            $receipts = TandaTerima::where('no_surat_jalan', $this->argument('no_surat_jalan'))->lockForUpdate()->get();
            if ($receipts->count() !== 1) {
                $this->error('Harus ditemukan tepat satu tanda terima untuk nomor surat jalan ini.');

                return self::FAILURE;
            }
            $receipt = $receipts->first();
            $warehouse = Gudang::where('nama_gudang', $this->option('gudang'))->where('status', 'aktif')
                ->whereIn('nama_gudang', ['CY SUNKEL', 'SS JKT'])->first();
            if (! $warehouse || $receipt->approval_pelabuhan_status !== 'approved' || ! $receipt->tanggal || ! $receipt->updated_by) {
                $this->error('Pastikan tanda terima sudah approved, tanggal dan approver tersedia, serta --gudang sesuai pilihan approval.');

                return self::FAILURE;
            }
            $receipt->loadMissing('suratJalan');
            $numbers = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) ($receipt->no_kontainer ?: $receipt->suratJalan?->no_kontainer))))));
            if ($numbers === []) {
                $this->error('Nomor kontainer tidak tersedia.');

                return self::FAILURE;
            }
            $this->table(['Surat Jalan', 'Kontainer', 'Tanggal History', 'Gudang Tujuan'], [[
                $receipt->no_surat_jalan, implode(', ', $numbers), $receipt->tanggal->toDateString(), $warehouse->nama_gudang,
            ]]);
            if (! $this->option('apply')) {
                $this->info('PRATINJAU: tidak ada data diubah. Tambahkan --apply untuk menyimpan.');

                return self::SUCCESS;
            }
            $service->sync($receipt, $warehouse->id, $receipt->tanggal->toDateString(), $receipt->updated_by);
            foreach ($numbers as $number) {
                $latest = HistoryKontainer::where('nomor_kontainer', $number)->orderByDesc('tanggal_kegiatan')->orderByDesc('id')->first();
                $this->line($number.': history terbaru '.$latest?->tanggal_kegiatan?->toDateString().' / '.Gudang::find($latest?->gudang_id)?->nama_gudang);
            }
            $this->info('History approval dan posisi akhir berhasil disinkronkan.');

            return self::SUCCESS;
        });
    }
}

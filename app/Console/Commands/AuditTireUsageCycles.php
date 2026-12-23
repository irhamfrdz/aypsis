<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\StockBan;
use App\Models\StockBanLuarBatam;
use App\Services\TireCycleAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditTireUsageCycles extends Command
{
    protected $signature = 'ban:audit-siklus {--apply : Apply supported repairs; default is read-only}';

    protected $description = 'Audit and recover historical tire condition/retread cycles from audit logs';

    public function handle(TireCycleAudit $audit): int
    {
        foreach (['audit_logs', 'stock_ban_usage_histories'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->error("Missing table: {$table}");

                return self::FAILURE;
            }
        }
        if (! Schema::hasColumns('stock_ban_usage_histories', ['kondisi', 'jumlah_masak'])) {
            $this->error('Run php artisan migrate first.');

            return self::FAILURE;
        }
        $path = storage_path('logs/ban-siklus-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.jsonl');
        $file = fopen($path, 'x');
        if (! $file) {
            $this->error('Cannot create audit report.');

            return self::FAILURE;
        }
        $counts = ['repairable' => 0, 'unresolved' => 0, 'unchanged' => 0];
        try {
            DB::transaction(function () use ($audit, $file, &$counts) {
                DB::table('stock_ban_usage_histories')->select('source_type', 'source_id')->distinct()
                    ->orderBy('source_type')->orderBy('source_id')->get()->each(function ($source) use ($audit, $file, &$counts) {
                        $type = match ($source->source_type) {
                            'stock_bans' => StockBan::class,
                            'stock_ban_luar_batams' => StockBanLuarBatam::class,
                            default => null,
                        };
                        $logs = $type ? AuditLog::where('auditable_type', $type)->where('auditable_id', $source->source_id)->orderBy('id')->get() : collect();
                        $stock = $type && Schema::hasTable($source->source_type)
                            ? DB::table($source->source_type)->where('id', $source->source_id)->first() : null;
                        $candidates = $audit->candidates($logs, $stock ? (array) $stock : []);
                        $query = DB::table('stock_ban_usage_histories')->where('source_type', $source->source_type)->where('source_id', $source->source_id);
                        if ($this->option('apply')) {
                            $query->lockForUpdate();
                        }
                        foreach ($query->get() as $history) {
                            $result = $audit->resolve($history, $candidates);
                            $linked = null;
                            if (isset($result['proposed']['tanggal_digunakan']) && Schema::hasTable('pemakaian_ban')) {
                                $linkedQuery = DB::table('pemakaian_ban')->where('source_table', 'stock_ban_usage_histories')->where('source_id', $history->id);
                                if ($this->option('apply')) {
                                    $linkedQuery->lockForUpdate();
                                }
                                $linked = $linkedQuery->first();
                                if ($linked && ! in_array($audit->date($linked->tanggal_digunakan), [$audit->date($history->tanggal_digunakan), $result['proposed']['tanggal_digunakan']], true)) {
                                    $result = ['status' => 'unresolved', 'reason' => 'Linked usage date conflicts with evidence'];
                                }
                            }
                            $counts[$result['status']]++;
                            $line = json_encode(['before' => $history, 'linked_before' => $linked, 'result' => $result, 'audit_ids' => $logs->pluck('id')->all(), 'stock_anchor' => $stock], JSON_THROW_ON_ERROR).PHP_EOL;
                            if (fwrite($file, $line) !== strlen($line) || ! fflush($file)) {
                                throw new \RuntimeException('Cannot persist audit backup/report.');
                            }
                            if ($this->option('apply') && $result['status'] === 'repairable') {
                                DB::table('stock_ban_usage_histories')->where('id', $history->id)->update($result['proposed'] + ['updated_at' => now()]);
                                if ($linked) {
                                    DB::table('pemakaian_ban')->where('id', $linked->id)->update(['tanggal_digunakan' => $result['proposed']['tanggal_digunakan'], 'updated_at' => now()]);
                                }
                            }
                        }
                    });
            });
        } finally {
            fclose($file);
            $this->info("Report / before values: {$path}");
        }
        $this->info(($this->option('apply') ? 'APPLY: ' : 'DRY RUN: ').json_encode($counts));

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\StockBan;
use App\Models\StockBanLuarBatam;
use App\Services\TireCycleAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RepairTireUsageSerials extends Command
{
    protected $signature = 'ban:perbaiki-nomor-seri {--aktiva= : Exact unit_name in usage history} {--apply : Apply repairs; default is dry run}';

    protected $description = 'Recover blank historical tire serials from matched audited usage snapshots';

    protected string $reportPrefix = 'ban-nomor-seri';

    protected function resolve(TireCycleAudit $audit, object $history, array $candidates): array
    {
        return $audit->resolveSerial($history, $candidates);
    }

    protected function linkedField(string $field): string
    {
        return $field;
    }

    protected function linkedIsBlank(string $field, mixed $value, object $history): bool
    {
        return trim((string) $value) === '';
    }

    public function handle(TireCycleAudit $audit): int
    {
        if (! Schema::hasTable('stock_ban_usage_histories') || ! Schema::hasTable('audit_logs')) {
            $this->error('Required history/audit tables are missing.');

            return self::FAILURE;
        }
        $path = storage_path('logs/'.$this->reportPrefix.'-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.jsonl');
        $file = fopen($path, 'x');
        if (! $file) {
            $this->error('Cannot create backup/report.');

            return self::FAILURE;
        }
        $counts = ['repairable' => 0, 'unresolved' => 0, 'unchanged' => 0];
        try {
            DB::transaction(function () use ($audit, $file, &$counts) {
                $query = DB::table('stock_ban_usage_histories')->orderBy('id');
                if ($this->option('aktiva') !== null) {
                    $query->where('unit_name', $this->option('aktiva'));
                }
                if ($this->option('apply')) {
                    $query->lockForUpdate();
                }
                foreach ($query->get() as $history) {
                    $type = match ($history->source_type) {
                        'stock_bans' => StockBan::class,
                        'stock_ban_luar_batams' => StockBanLuarBatam::class,
                        default => null,
                    };
                    $logs = $type ? AuditLog::where('auditable_type', $type)->where('auditable_id', $history->source_id)->orderBy('id')->get() : collect();
                    $stock = $type && Schema::hasTable($history->source_type)
                        ? DB::table($history->source_type)->where('id', $history->source_id)->first() : null;
                    $result = $this->resolve($audit, $history, $audit->candidates($logs, $stock ? (array) $stock : []));
                    $linked = null;
                    if ($result['status'] === 'repairable' && Schema::hasTable('pemakaian_ban')) {
                        $linkedQuery = DB::table('pemakaian_ban')->where('source_table', 'stock_ban_usage_histories')->where('source_id', $history->id);
                        if ($this->option('apply')) {
                            $linkedQuery->lockForUpdate();
                        }
                        $linked = $linkedQuery->first();
                        foreach ($result['proposed'] as $field => $value) {
                            $target = $this->linkedField($field);
                            if ($linked && ! $this->linkedIsBlank($field, $linked->$target ?? null, $history)
                                && trim((string) $linked->$target) !== trim((string) $value)) {
                                $result = ['status' => 'unresolved', 'reason' => 'Linked field conflicts with evidence: '.$target];
                                break;
                            }
                        }
                    }
                    $counts[$result['status']]++;
                    $line = json_encode(['before' => $history, 'linked_before' => $linked, 'stock_anchor' => $stock, 'audit_ids' => $logs->pluck('id')->all(), 'result' => $result], JSON_THROW_ON_ERROR).PHP_EOL;
                    if (fwrite($file, $line) !== strlen($line) || ! fflush($file)) {
                        throw new \RuntimeException('Cannot persist backup/report.');
                    }
                    if ($this->option('apply') && $result['status'] === 'repairable') {
                        DB::table('stock_ban_usage_histories')->where('id', $history->id)->update($result['proposed'] + ['updated_at' => now()]);
                        if ($linked) {
                            $patch = [];
                            foreach ($result['proposed'] as $field => $value) {
                                $target = $this->linkedField($field);
                                if ($this->linkedIsBlank($field, $linked->$target ?? null, $history)) {
                                    $patch[$target] = $value;
                                }
                            }
                            if ($patch !== []) {
                                DB::table('pemakaian_ban')->where('id', $linked->id)->update($patch + ['updated_at' => now()]);
                            }
                        }
                    }
                }
            });
        } finally {
            fclose($file);
            $this->info("Report / before values: {$path}");
        }
        $this->info(($this->option('apply') ? 'APPLY: ' : 'DRY RUN: ').json_encode($counts));

        return self::SUCCESS;
    }
}

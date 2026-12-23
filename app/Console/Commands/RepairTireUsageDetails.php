<?php

namespace App\Console\Commands;

use App\Services\TireCycleAudit;
use App\Services\TireUsageDetailsRepair;

class RepairTireUsageDetails extends RepairTireUsageSerials
{
    protected $signature = 'ban:perbaiki-detail-pemakaian {--aktiva= : Exact unit_name; omit for ALL assets} {--apply : Apply evidenced blank-field repairs; default is dry run}';

    protected $description = 'Recover missing tire usage details for all assets from source audit evidence';

    protected string $reportPrefix = 'ban-detail-pemakaian';

    protected function resolve(TireCycleAudit $audit, object $history, array $candidates): array
    {
        return app(TireUsageDetailsRepair::class)->resolve($audit, $history, $candidates);
    }

    protected function linkedField(string $field): string
    {
        return $field === 'nama_ban' ? 'nama_barang' : $field;
    }

    protected function linkedIsBlank(string $field, mixed $value, object $history): bool
    {
        // The existing sync service writes this fallback when nama_ban is blank.
        return parent::linkedIsBlank($field, $value, $history)
            || ($field === 'nama_ban' && $value === 'Ban' && trim($history->nama_ban ?? '') === '');
    }
}

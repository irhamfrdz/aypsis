<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Models\MasterRumusBpjs;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PremiAbkMasterBpjs
{
    private function normalize($value): string
    {
        return mb_strtoupper(trim(preg_replace('/\s+/', ' ', (string) $value)));
    }

    private function compact($value): string
    {
        return preg_replace('/[\s_-]+/', '', $this->normalize($value));
    }

    private function amount($value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }
        return (float) str_replace(',', '.', str_replace('.', '', (string) $value));
    }

    private function resolve($record, string $date)
    {
        foreach ($record->bpjs_effective_values ?? [] as $schedule) {
            if ($schedule['valid_from'] <= $date && $schedule['valid_until'] >= $date) {
                $record->forceFill($schedule['values']);
            }
        }
        return $record;
    }

    public function quote(Karyawan $employee, string $date): ?array
    {
        if (! Schema::hasTable('master_rumus_bpjs')) {
            return null;
        }
        $employee = clone $employee;
        BpjsEffectiveValues::attach(collect([$employee]));
        $this->resolve($employee, $date);
        $group = $this->compact($employee->group_bp_jamsostek);
        $dpp = $this->amount($employee->dpp_bp_jamsostek);
        if ($group === '' || $dpp <= 0) {
            return null;
        }
        $identity = 'Karyawan_'.$employee->id;
        $type = $this->normalize($employee->tipe_bp_jamsostek);
        $branch = $this->normalize($employee->cabang_bpjs);
        $records = MasterRumusBpjs::where('jenis', 'jamsostek')->get()->filter(fn ($r) =>
            $this->compact($r->group_name) === $group && (! $r->employee_targets || in_array($identity, $r->employee_targets, true)));
        if ($type !== '') {
            $typed = $records->filter(fn ($r) => $this->normalize($r->tipe) === $type);
            $category = in_array($type, ['CREW', 'BPU-CREW'], true) ? 'bpu_crew' : (str_contains($group, 'PPU') ? 'ppu' : 'bpu_non_crew');
            $records = $typed->isNotEmpty() ? $typed : $records->filter(fn ($r) => ! $this->normalize($r->tipe) && $r->jamsostekCategory() === $category);
        } elseif ($records->map(fn ($r) => $this->normalize($r->tipe))->unique()->count() > 1) {
            throw ValidationException::withMessages(['bpjs_tk_aktif' => 'Tipe BPJS TK karyawan belum jelas; lengkapi tipe di Master Karyawan.']);
        }
        $personal = $records->filter(fn ($r) => in_array($identity, $r->employee_targets ?? [], true)
            && (! $this->normalize($r->cabang_bpjs) || $this->normalize($r->cabang_bpjs) === $branch));
        $exactBranch = $records->filter(fn ($r) => $branch !== '' && $this->normalize($r->cabang_bpjs) === $branch);
        $general = $records->filter(fn ($r) => ! $this->normalize($r->cabang_bpjs));
        $records = $personal->isNotEmpty() ? $personal : ($exactBranch->isNotEmpty() ? $exactBranch : ($general->isNotEmpty() ? $general : ($branch === '' ? $records : collect())));
        if ($records->isEmpty()) {
            return null;
        }
        if ($records->count() !== 1) {
            throw ValidationException::withMessages(['bpjs_tk_aktif' => 'Terdapat lebih dari satu rumus BPJS TK yang cocok; periksa Master Rumus BPJS.']);
        }
        $formula = $records->first();
        BpjsEffectiveValues::attach(collect([$formula]));
        $this->resolve($formula, $date);
        $tiers = collect($formula->hutang_tiers ?? []);
        $category = $formula->jamsostekCategory();
        $amount = 0;
        if (! in_array($this->compact($type), ['NONKARY', 'NONKARYUMKMNONPP'], true)) {
            if ($category === 'bpu_crew') {
                $tier = $tiers->first(fn ($tier) => abs($this->amount($tier['dpp'] ?? 0) - $dpp) < 0.005);
                if (! $tier) {
                    throw ValidationException::withMessages(['bpjs_tk_aktif' => 'DPP BPJS TK tidak ditemukan pada tabel potongan CREW di Master Rumus BPJS.']);
                }
                $discount = $formula->diskon_status === 'ada' && (float) $formula->diskon_nilai > 0
                    && ! in_array($identity, $formula->diskon_pengecualian ?? [], true);
                $amount = $this->amount(! $discount && isset($tier['potongan_tanpa_diskon']) ? $tier['potongan_tanpa_diskon'] : ($tier['potongan'] ?? 0));
            } elseif ($category === 'ppu') {
                $amount = (float) $formula->jht_hutang / 100 * $dpp;
                $age = $employee->tanggal_lahir ? Carbon::parse($employee->tanggal_lahir)->diffInYears(Carbon::parse($date)) : null;
                if (! ((float) $formula->jp_max_age > 0 && $age !== null && $age >= (float) $formula->jp_max_age)) {
                    $jpDpp = (float) $formula->jp_max_dpp > 0 ? min($dpp, (float) $formula->jp_max_dpp) : $dpp;
                    $amount += (float) $formula->jp_hutang / 100 * $jpDpp;
                }
            } else {
                $tier = $tiers->filter(fn ($tier) => $this->amount($tier['dpp'] ?? 0) <= $dpp)
                    ->sortByDesc(fn ($tier) => $this->amount($tier['dpp'] ?? 0))->first();
                $amount = $tier ? $this->amount($tier['potongan'] ?? 0) : (float) ($formula->jht_hutang ?: $formula->hutang_persen) / 100 * $dpp;
            }
        }
        return ['amount' => round($amount, 2), 'snapshot' => [
            'sumber' => 'master', 'label' => 'Master Rumus BPJS #'.$formula->id,
            'rumus_id' => $formula->id, 'tanggal' => $date, 'dpp' => $dpp,
            'group' => $employee->group_bp_jamsostek, 'tipe' => $employee->tipe_bp_jamsostek,
            'nominal' => round($amount, 2),
        ]];
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $normalize = fn ($value) => preg_replace('/[\s_-]+/u', '', mb_strtoupper((string) $value));
            $records = DB::table('master_rumus_bpjs')->where('jenis', 'jamsostek')->whereNull('deleted_at')->get();
            $target = $records->filter(fn ($row) => $normalize($row->group_name) === 'CILANDAKHL');
            if ($target->isEmpty() || $target->contains(fn ($row) => $normalize($row->tipe) === 'NONKARYPBM')) {
                return;
            }

            // Reuse a general PBM formula, including its rates, tiers and discount.
            // Personal employee rules must never become a general group formula.
            $sources = $records->filter(fn ($row) => $normalize($row->tipe) === 'NONKARYPBM'
                && empty(json_decode($row->employee_targets ?? 'null', true)));
            if ($sources->isEmpty()) {
                throw new RuntimeException('Rumus NON KARY-PBM belum tersedia untuk disalin ke CILANDAK-HL.');
            }
            $ignored = array_flip(['id', 'group_name', 'created_at', 'updated_at', 'created_by', 'updated_by', 'diskon_pengecualian']);
            $signatures = $sources->map(fn ($row) => json_encode(array_diff_key((array) $row, $ignored)))->unique();
            if ($signatures->count() > 1) {
                throw new RuntimeException('Terdapat beberapa rumus NON KARY-PBM berbeda. Tentukan rumus untuk CILANDAK-HL terlebih dahulu.');
            }
            $source = $sources->first();
            $data = (array) $source;
            unset($data['id']);
            $data['group_name'] = 'CILANDAK-HL';
            $data['tipe'] = 'NON KARY-PBM';
            if (array_key_exists('diskon_pengecualian', $data)) {
                $data['diskon_pengecualian'] = '[]';
            }
            foreach (['created_at', 'updated_at'] as $column) {
                if (array_key_exists($column, $data)) {
                    $data[$column] = now();
                }
            }
            $id = DB::table('master_rumus_bpjs')->insertGetId($data);
            if (Schema::hasTable('bpjs_effective_values')) {
                $schedules = DB::table('bpjs_effective_values')->where('target_type', 'App\\Models\\MasterRumusBpjs')
                    ->where('target_id', $source->id)->get();
                foreach ($schedules as $schedule) {
                    $copy = (array) $schedule;
                    unset($copy['id']);
                    $copy['target_id'] = $id;
                    DB::table('bpjs_effective_values')->insert($copy);
                }
            }
        });
    }

    public function down(): void
    {
        // Keep the formula: employees and saved BPJS documents may already use it.
    }
};

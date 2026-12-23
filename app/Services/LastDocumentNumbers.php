<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LastDocumentNumbers
{
    public function isNumberColumn(string $column): bool
    {
        return (bool) preg_match('/^(nomor_|no_|kode_)|^(kode|number)$|_number$/i', $column)
            && ! preg_match('/ktp|rekening|telepon|telpon|telp|telephone|phone|hp$|whatsapp|npwp|bpjs|jkn|jamsostek|ketenagakerjaan|passport|paspor|kartu_keluarga|kk$/i', $column);
    }

    public function pattern(string $value): array
    {
        // ODS uses MMYY plus a six-digit sequence, not one ten-digit sequence.
        if (preg_match('/^(ODS)(\d{2})(\d{2})(\d{6})$/', $value, $m)) {
            return [$m[1].$m[2].$m[3].'######', $m[4]];
        }
        if (preg_match('/^(.*?)(\d+)(\D*)$/u', $value, $m)) {
            return [$m[1].str_repeat('#', strlen($m[2])).$m[3], $m[2]];
        }

        return ['Tanpa urutan numerik', null];
    }

    public function compareDigits(string $a, string $b): int
    {
        $a = ltrim($a, '0') ?: '0';
        $b = ltrim($b, '0') ?: '0';

        return strlen($a) <=> strlen($b) ?: strcmp($a, $b);
    }

    public function collect(): array
    {
        $summary = [];
        $patterns = [];
        $inventory = [];
        foreach (Schema::getTableListing() as $table) {
            if (in_array($table, ['nomor_terakhir', 'kode_nomor'], true)) {
                continue;
            }
            $columns = Schema::getColumnListing($table);
            $numbers = array_values(array_filter($columns, fn ($c) => $this->isNumberColumn($c)));
            if ($numbers === []) {
                continue;
            }
            $sort = in_array('id', $columns, true) ? 'id' : (in_array('created_at', $columns, true) ? 'created_at' : null);
            $date = in_array('created_at', $columns, true) ? 'created_at' : null;
            foreach ($numbers as $column) {
                $inventory[] = [Str::headline(Str::singular($table)), $table, $column, $sort ?: '-', $sort ? 'Dipindai' : 'Dilewati: tidak ada id/created_at'];
            }
            if (! $sort) {
                continue;
            }
            $state = [];
            $query = DB::table($table)->select(array_unique(array_merge($numbers, [$sort], $date ? [$date] : [])))->orderBy($sort);
            // Includes soft-deleted rows: their document numbers have been used.
            foreach ($query->cursor() as $row) {
                foreach ($numbers as $column) {
                    $value = trim((string) ($row->$column ?? ''));
                    if ($value === '') {
                        continue;
                    }
                    [$pattern, $digits] = $this->pattern($value);
                    $entry = ['number' => $value, 'key' => (string) $row->$sort, 'date' => $date ? (string) $row->$date : ''];
                    $s = &$state[$column];
                    if (! isset($s)) {
                        $s = ['count' => 0, 'groups' => []];
                    }
                    $s['count']++;
                    $s['last'] = $entry;
                    $g = &$s['groups'][$pattern];
                    if (! isset($g)) {
                        $g = ['count' => 0, 'max' => $entry, 'digits' => $digits];
                    }
                    $g['count']++;
                    $g['last'] = $entry;
                    if ($digits !== null && $this->compareDigits($digits, $g['digits']) > 0) {
                        $g['digits'] = $digits;
                        $g['max'] = $entry;
                    }
                    unset($g, $s);
                }
            }
            foreach ($numbers as $column) {
                $s = $state[$column] ?? null;
                $summary[] = [Str::headline(Str::singular($table)), $table, $column, $s['last']['number'] ?? '', $sort, $s['last']['key'] ?? '', $s['last']['date'] ?? '', (string) ($s['count'] ?? 0)];
                foreach ($s['groups'] ?? [] as $pattern => $g) {
                    $patterns[] = [$table, $column, $pattern, $g['last']['number'], $g['digits'] !== null ? $g['max']['number'] : '', $g['digits'] ?? '', $g['last']['key'], (string) $g['count']];
                }
            }
        }
        $counters = [];
        foreach (['nomor_terakhir', 'kode_nomor'] as $table) {
            if (Schema::hasTable($table)) {
                $columns = Schema::getColumnListing($table);
                $wanted = array_values(array_intersect(['id', 'modul', 'kode', 'nama', 'nomor_terakhir', 'keterangan', 'updated_at'], $columns));
                foreach (DB::table($table)->select($wanted)->get() as $row) {
                    $counters[] = [$table, (string) ($row->id ?? ''), $row->modul ?? $row->kode ?? '', $row->nama ?? '', (string) ($row->nomor_terakhir ?? ''), $row->keterangan ?? '', (string) ($row->updated_at ?? '')];
                }
            }
        }

        return compact('summary', 'patterns', 'inventory', 'counters');
    }
}

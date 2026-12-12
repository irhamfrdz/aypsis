<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Models\PranotaBpjsDetail;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TunjanganUmkmCalculationService
{
    public function entries(Collection $employees, array $ranges): Collection
    {
        $entries = collect();
        $ongkosRows = app(ReportOngkosTrukService::class)->rows($ranges['uang_jalan']['start'], $ranges['uang_jalan']['end']);
        $bpjsDetails = PranotaBpjsDetail::with('header')->where('tipe_karyawan', Karyawan::class)
            ->whereIn('karyawan_id', $employees->pluck('id'))
            ->whereHas('header', fn ($query) => $query
                ->where('tanggal_pranota', '>=', $ranges['bpjs']['start']->toDateString())
                ->where('tanggal_pranota', '<', $ranges['bpjs']['end']->copy()->addDay()->toDateString()))
            ->get()->groupBy('karyawan_id');
        $ritService = app(RitSuratJalanService::class);
        foreach ($employees as $employee) {
            $add = function ($component, $date, $amount, $count = 0, $obType = null, $source = null) use ($entries, $employee) {
                $entries->push(['employee_id' => $employee->id, 'component' => $component,
                    'tanggal' => $date ? Carbon::parse($date)->toDateString() : '', 'nominal' => (float) $amount,
                    'jumlah' => $count, 'jenis_ob' => $obType, 'sumber' => $source]);
            };
            $names = collect([$employee->nama_lengkap, $employee->nama_panggilan])
                ->map(fn ($name) => mb_strtoupper(trim((string) $name)))->filter()->unique()->all();
            if ($names) {
                $start = $ranges['rit']['start'];
                $end = $ranges['rit']['end'];
                foreach ([$ritService->regular($start, $end), $ritService->bongkaran($start, $end)] as $source => $query) {
                    $trips = $query->with('tandaTerima')->where(function ($query) use ($names) {
                        $query->whereIn(DB::raw('UPPER(TRIM(supir))'), $names)->orWhereIn(DB::raw('UPPER(TRIM(supir2))'), $names);
                    })->get();
                    foreach ($trips as $trip) {
                        $dates = $source === 0
                            ? [$trip->tandaTerima?->tanggal, $trip->kegiatan === 'bongkaran' ? $trip->tanggal_tanda_terima : null, $trip->tanggal_checkpoint, $trip->status === 'approved' ? $trip->tanggal_surat_jalan : null]
                            : [$trip->tandaTerima?->tanggal_tanda_terima, $trip->tanggal_checkpoint];
                        $date = collect($dates)->first(fn ($date) => $date && Carbon::parse($date)->betweenIncluded($start, $end));
                        $add('rit', $date, 85000, 1);
                    }
                }
                $regular = DB::table('pranota_ob_items as i')->join('pranota_obs as p', 'p.id', '=', 'i.pranota_ob_id')
                    ->where('p.tanggal_ob', '>=', $ranges['ob']['start']->toDateString())
                    ->where('p.tanggal_ob', '<', $ranges['ob']['end']->copy()->addDay()->toDateString())
                    ->whereIn(DB::raw('UPPER(TRIM(i.supir))'), $names)->get(['p.tanggal_ob', 'i.biaya', 'i.item_type']);
                foreach ($regular as $item) {
                    $type = match ($item->item_type) {
                        \App\Models\NaikKapal::class => 'muat', \App\Models\Bl::class => 'bongkar', default => 'reguler',
                    };
                    $add('ob', $item->tanggal_ob, $item->biaya, 1, $type, 'OB Reguler');
                }
                $antarGudang = DB::table('tagihan_ob')
                    ->where('tanggal_ob', '>=', $ranges['ob']['start']->toDateString())
                    ->where('tanggal_ob', '<', $ranges['ob']['end']->copy()->addDay()->toDateString())
                    ->whereIn(DB::raw('UPPER(TRIM(nama_supir))'), $names)
                    ->whereExists(function ($query) {
                        $query->selectRaw('1')->from('pranota_ob_antar_gudang_items as i')
                            ->join('pranota_ob_antar_gudangs as p', 'p.id', '=', 'i.pranota_ob_antar_gudang_id')
                            ->whereColumn('i.tagihan_ob_id', 'tagihan_ob.id');
                    })->get(['tanggal_ob', 'biaya']);
                foreach ($antarGudang as $item) {
                    $add('ob', $item->tanggal_ob, $item->biaya, 1, 'antar_gudang', 'OB Antar Gudang');
                }
                foreach ($ongkosRows as $item) {
                    if (in_array(mb_strtoupper(trim((string) ($item['supir'] ?? ''))), $names, true)) {
                        $add('uang_jalan', $item['tanggal'] ?? null, $item['uang_jalan']);
                    }
                }
            }
            foreach ($bpjsDetails->get($employee->id, collect()) as $detail) {
                $values = $detail->rincian_bpjs;
                $jht = $values !== null ? (float) ($values['noncrew_jht_biaya'] ?? 0) : (float) $detail->jht_biaya;
                $biaya = $values !== null ? (float) ($values['noncrew_jkk_tunjangan'] ?? 0) + (float) ($values['noncrew_jkm_tunjangan'] ?? 0)
                    : (float) $detail->jkk_tunjangan + (float) $detail->jkm_tunjangan;
                $add('bpjs', $detail->header->tanggal_pranota, $jht);
                $add('bpjs_biaya', $detail->header->tanggal_pranota, $biaya);
            }
        }

        return $entries;
    }
}

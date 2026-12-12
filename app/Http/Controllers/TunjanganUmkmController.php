<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TunjanganUmkmController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $request->validate(['search' => 'nullable|string|max:255']);
        $search = trim((string) $request->input('search', ''));
        $showKaryawan = $request->boolean('hitung');
        $karyawans = $showKaryawan
            ? Karyawan::query()
                ->whereRaw('UPPER(TRIM(pekerjaan)) IN (?, ?)', ['SUPIR TRUCK', 'SUPIR TRAILER'])
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('nama_lengkap', 'like', '%'.$search.'%')
                            ->orWhere('nik', 'like', '%'.$search.'%');
                    });
                })
                ->orderBy('nama_lengkap')->orderBy('id')
                ->paginate(25, ['id', 'nik', 'nama_lengkap', 'pekerjaan', 'cabang', 'departemen'])
                ->appends(['hitung' => 1, 'search' => $search])
            : null;

        if ($request->ajax() && $showKaryawan) {
            return response()->json([
                'html' => view('tunjangan-umkm._karyawan', compact('karyawans'))->render(),
                'total' => number_format($karyawans->total(), 0, ',', '.'),
            ]);
        }

        return view('tunjangan-umkm.index', compact('showKaryawan', 'karyawans', 'search'));
    }

    public function calculate(Request $request): JsonResponse
    {
        $rules = [
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'ob_type' => ['sometimes', Rule::in(['all', 'reguler', 'muat', 'bongkar', 'antar_gudang'])],
            'ob_choices' => 'sometimes|array|max:10000',
            'ob_choices.*' => [Rule::in(['all', 'reguler', 'muat', 'bongkar', 'antar_gudang'])],
            'excluded_dates' => 'sometimes|array|max:10000',
            'excluded_dates.*' => ['required', 'string', 'distinct', 'regex:/^\d+_(rit|ob|uang_jalan|bpjs|bpjs_biaya)_(\d{4}-\d{2}-\d{2}|undated)$/'],
            'karyawan_ids' => 'required|array|min:1|max:100',
            'karyawan_ids.*' => ['required', 'integer', 'distinct', Rule::exists('karyawans', 'id')],
        ];
        foreach (['ob', 'uang_jalan', 'bpjs'] as $component) {
            $rules[$component.'_start_date'] = 'required|date_format:Y-m-d';
            $rules[$component.'_end_date'] = 'required|date_format:Y-m-d|after_or_equal:'.$component.'_start_date';
        }
        $data = $request->validate($rules);
        $obType = $data['ob_type'] ?? 'all';
        $obChoices = $data['ob_choices'] ?? [];
        $excludedDates = array_fill_keys($data['excluded_dates'] ?? [], true);
        $employees = Karyawan::whereIn('id', $data['karyawan_ids'])
            ->whereRaw('UPPER(TRIM(pekerjaan)) IN (?, ?)', ['SUPIR TRUCK', 'SUPIR TRAILER'])
            ->orderBy('nama_lengkap')->get(['id', 'nik', 'nama_lengkap', 'nama_panggilan']);
        if ($employees->count() !== count($data['karyawan_ids'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'karyawan_ids' => 'Pilih karyawan SUPIR TRUCK atau SUPIR TRAILER.',
            ]);
        }
        $start = Carbon::createFromFormat('Y-m-d', $data['start_date'])->startOfDay();
        $end = Carbon::createFromFormat('Y-m-d', $data['end_date'])->endOfDay();
        $ranges = ['rit' => ['start' => $start, 'end' => $end]];
        foreach (['ob', 'uang_jalan', 'bpjs'] as $component) {
            $ranges[$component] = [
                'start' => Carbon::createFromFormat('Y-m-d', $data[$component.'_start_date'])->startOfDay(),
                'end' => Carbon::createFromFormat('Y-m-d', $data[$component.'_end_date'])->endOfDay(),
            ];
        }
        $allEntries = app(\App\Services\TunjanganUmkmCalculationService::class)->entries($employees, $ranges);
        $rows = $employees->map(function ($employee) use ($allEntries, $obType, $obChoices, $excludedDates) {
            $entries = $allEntries->where('employee_id', $employee->id);
            $obDates = $entries->where('component', 'ob')->pluck('tanggal')->unique()->sort();
            $choiceFor = fn ($date) => $obChoices[$employee->id.'_'.$date] ?? $obType;
            $entries = $entries->filter(fn ($entry) => $entry['component'] !== 'ob'
                || $choiceFor($entry['tanggal']) === 'all'
                || ($choiceFor($entry['tanggal']) === 'reguler' && $entry['jenis_ob'] !== 'antar_gudang')
                || $choiceFor($entry['tanggal']) === $entry['jenis_ob']);
            $isExcluded = fn ($component, $date) => isset($excludedDates[$employee->id.'_'.$component.'_'.($date ?: 'undated')]);
            $includedEntries = $entries->reject(fn ($entry) => $isExcluded($entry['component'], $entry['tanggal']));
            $details = [];
            foreach (['rit', 'ob', 'uang_jalan', 'bpjs', 'bpjs_biaya', 'total'] as $component) {
                $componentEntries = $component === 'total' ? $includedEntries : $entries->where('component', $component);
                $details[$component] = $componentEntries->groupBy(fn ($entry) => $entry['tanggal'].'|'.($component === 'ob' ? $entry['sumber'] : ''))
                    ->map(function ($items) use ($component, $isExcluded) {
                        $detail = ['tanggal' => $items->first()['tanggal'], 'nominal' => round($items->sum('nominal'), 2)];
                        if ($component !== 'total') {
                            $detail['excluded'] = $isExcluded($component, $detail['tanggal']);
                        }
                        if ($component === 'ob') {
                            $detail['sumber'] = $items->first()['sumber'];
                        }

                        return $detail;
                    })->sortBy('tanggal')->values()->all();
            }
            $obDetails = collect($details['ob']);
            foreach ($obDates as $date) {
                if (! $obDetails->contains('tanggal', $date)) {
                    $obDetails->push(['tanggal' => $date, 'nominal' => 0, 'sumber' => 'Tidak ada OB sesuai pilihan', 'excluded' => $isExcluded('ob', $date)]);
                }
            }
            $seenDates = [];
            $details['ob'] = $obDetails->sortBy('tanggal')->map(function ($detail) use (&$seenDates, $choiceFor) {
                if (! isset($seenDates[$detail['tanggal']])) {
                    $detail['ob_choice'] = $choiceFor($detail['tanggal']);
                    $seenDates[$detail['tanggal']] = true;
                }

                return $detail;
            })->values()->all();
            $sum = fn ($component) => round($includedEntries->where('component', $component)->sum('nominal'), 2);

            return ['id' => $employee->id, 'nik' => $employee->nik, 'nama' => $employee->nama_lengkap,
                'jumlah_rit' => $includedEntries->where('component', 'rit')->sum('jumlah'), 'tarif' => 85000, 'total_rit' => $sum('rit'),
                'jumlah_ob' => $includedEntries->where('component', 'ob')->sum('jumlah'), 'total_ob' => $sum('ob'),
                'jumlah_ob_antar_gudang' => $includedEntries->where('component', 'ob')->where('jenis_ob', 'antar_gudang')->sum('jumlah'),
                'total_uang_jalan' => $sum('uang_jalan'), 'total_bpjs' => $sum('bpjs'), 'total_bpjs_biaya' => $sum('bpjs_biaya'),
                'details' => $details, 'total' => round($includedEntries->sum('nominal'), 2)];
        });

        return response()->json([
            'html' => view('tunjangan-umkm._calculation', compact('rows', 'ranges'))->render(),
            'ob_type' => $obType,
            'rows' => $rows, 'total_rit' => $rows->sum('jumlah_rit'),
            'total_nominal_rit' => $rows->sum('total_rit'), 'total_ob' => $rows->sum('total_ob'), 'total_uang_jalan' => $rows->sum('total_uang_jalan'),
            'total_tunjangan' => $rows->sum('total'),
            'total_bpjs' => $rows->sum('total_bpjs'),
            'total_bpjs_biaya' => $rows->sum('total_bpjs_biaya'),
            'jumlah_ob' => $rows->sum('jumlah_ob'),
        ]);
    }
}

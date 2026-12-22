<?php

namespace App\Http\Controllers;

use App\Models\GpsDailyDistance;
use App\Services\VehicleObCountService;
use App\Services\RitSuratJalanService;
use App\Services\VehicleAmprahanUsageService;
use App\Services\VehiclePaymentUsageService;
use App\Services\VehicleTireReplacementService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DashboardPerjalananKendaraanController extends Controller
{
    public function explainRanking(Request $request)
    {
        $validated = $request->validate([
            'vehicle' => ['required', 'string', 'max:50'],
            'driver' => ['nullable', 'string', 'max:100'],
            'period' => ['required', 'string', 'max:50'],
            'metrics' => ['required', 'array', 'min:1', 'max:6'],
            'metrics.*.name' => ['required', 'string', 'max:60'],
            'metrics.*.rank' => ['required', 'integer', 'min:1'],
            'metrics.*.total' => ['required', 'integer', 'min:1'],
            'metrics.*.value' => ['required', 'string', 'max:40'],
            'metrics.*.unit' => ['required', 'string', 'max:20'],
            'metrics.*.better' => ['required', 'in:higher,lower'],
        ]);

        $metrics = collect($validated['metrics'])->map(fn ($metric) => sprintf(
            '- %s: peringkat %d dari %d, nilai %s %s. %s',
            $metric['name'], $metric['rank'], $metric['total'], $metric['value'], $metric['unit'],
            $metric['better'] === 'lower' ? 'Nilai lebih rendah lebih baik.' : 'Nilai lebih tinggi lebih baik.'
        ))->implode("\n");

        try {
            $response = Http::timeout(60)->post(rtrim(config('services.ollama.url'), '/').'/api/chat', [
                'model' => config('services.ollama.model', 'llama3.2:3b'),
                'stream' => false,
                'keep_alive' => '10m',
                'options' => ['num_predict' => 180, 'temperature' => 0.35],
                'messages' => [
                    ['role' => 'system', 'content' => 'Tulis satu paragraf penjelasan Bahasa Indonesia yang alami dan mengalir. Jelaskan posisi kendaraan memakai angka dan pembanding yang tersedia. Perhatikan arah baik/buruk pada setiap variabel: peringkat 1 berarti posisi terbaik, bukan selalu angka terbesar. Idle lebih lama, lebih banyak pergantian ban/velg, dan lebih banyak pemakaian servis/barang dianggap lebih buruk. Jarak, hari bergerak, dan jumlah rit yang lebih tinggi dianggap lebih baik. Jangan mengarang sebab atau fakta di luar data. Maksimal 70 kata.'],
                    ['role' => 'user', 'content' => "Jelaskan ranking kendaraan {$validated['vehicle']} dengan supir ".($validated['driver'] ?: 'tidak tercatat')." pada periode {$validated['period']}. Data peringkat terbaik ke terburuk:\n{$metrics}"],
                ],
            ]);

            if (! $response->successful()) {
                Log::warning('Ollama ranking explanation request failed.', ['http_status' => $response->status(), 'api_error' => mb_substr((string) data_get($response->json(), 'error', ''), 0, 500)]);

                return response()->json(['message' => 'Ollama gagal membuat penjelasan. Pastikan service dan model aktif.'], 502);
            }

            $text = $response->json('message.content');
            if (! is_string($text) || trim($text) === '') {
                return response()->json(['message' => 'Ollama mengirim jawaban kosong.'], 502);
            }

            return response()->json(['explanation' => trim($text)]);
        } catch (\Throwable $exception) {
            Log::warning('Ollama ranking explanation request failed.', ['message' => $exception->getMessage()]);

            return response()->json(['message' => 'Ollama tidak bisa dihubungi. Pastikan service aktif di server.'], 502);
        }
    }

    public function index(Request $request, RitSuratJalanService $ritService)
    {
        $activeTab = $request->validate(['tab' => ['nullable', 'in:ranking,detail']])['tab'] ?? 'ranking';
        $search = trim($request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? '');
        $ukuran = $request->validate([
            'ukuran' => ['nullable', 'in:semua,panjang,pendek,belum_diisi'],
        ])['ukuran'] ?? 'semua';
        $hasReport = $request->hasAny(['tanggal_dari', 'tanggal_sampai']);
        $tanggalDari = (string) $request->query('tanggal_dari', '');
        $tanggalSampai = (string) $request->query('tanggal_sampai', '');
        $vehicleStats = collect();
        $dailyTotals = collect();
        $totalDistance = 0.0;
        $maxVehicleDistance = 0.0;
        $maxDailyDistance = 0.0;
        $rankings = collect();

        if ($hasReport) {
            $dates = $request->validate([
                'tanggal_dari' => ['required', 'date_format:Y-m-d'],
                'tanggal_sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
            ]);

            $tanggalDari = $dates['tanggal_dari'];
            $tanggalSampai = $dates['tanggal_sampai'];

            $vehicleStats = GpsDailyDistance::query()
                ->select('mobil_id')
                ->selectRaw('SUM(distance_km) as total_km, COUNT(*) as days_with_data, SUM(CASE WHEN distance_km > 0 THEN 1 ELSE 0 END) as moving_days, SUM(idle_seconds) as idle_seconds, COUNT(idle_seconds) as days_with_idle_data')
                ->whereBetween('date', [$tanggalDari, $tanggalSampai])
                ->where('point_count', '>', 0)
                ->groupBy('mobil_id')
                ->with('mobil.karyawan')
                ->get()
                ->sortByDesc(fn ($row) => (float) $row->total_km)
                ->values();

            // Expense and tire history remains visible even without GPS points.
            $vehicles = \App\Models\Mobil::with('karyawan')->get();
            $amprahanUsages = app(VehicleAmprahanUsageService::class)->forVehicles(
                $vehicles->modelKeys(), $tanggalDari, $tanggalSampai
            );
            $vehiclePayments = app(VehiclePaymentUsageService::class)->forVehicles(
                $vehicles, $tanggalDari, $tanggalSampai
            );
            $tireReplacements = app(VehicleTireReplacementService::class)->summarize(
                $vehicles->modelKeys(), $tanggalDari, $tanggalSampai
            );
            $historyIds = $amprahanUsages->keys()->merge($vehiclePayments->keys())
                ->merge($tireReplacements->keys())->unique();
            $missingIds = $historyIds->diff($vehicleStats->pluck('mobil_id'));
            foreach ($vehicles->whereIn('id', $missingIds) as $vehicle) {
                $row = new GpsDailyDistance([
                    'mobil_id' => $vehicle->id, 'distance_km' => 0,
                ]);
                $row->forceFill([
                    'total_km' => 0, 'days_with_data' => 0, 'moving_days' => 0,
                    'idle_seconds' => null, 'days_with_idle_data' => 0,
                ])->setRelation('mobil', $vehicle);
                $vehicleStats->push($row);
            }

            if ($ukuran !== 'semua') {
                $vehicleStats = $vehicleStats->filter(function ($row) use ($ukuran) {
                    $size = strtolower(trim((string) $row->mobil?->ukuran_tractor_head));

                    return $ukuran === 'belum_diisi'
                        ? ! in_array($size, ['panjang', 'pendek'], true)
                        : $size === $ukuran;
                })->values();
            }

            if ($search !== '') {
                $normalize = fn ($value) => preg_replace('/\s+/u', '', mb_strtolower((string) $value));
                $needle = $normalize($search);
                $vehicleStats = $vehicleStats->filter(fn ($row) => collect([
                    $row->mobil?->nomor_polisi, $row->mobil?->no_kir, $row->mobil?->kode_no,
                    $row->mobil?->karyawan?->nama_lengkap, $row->mobil?->karyawan?->nama_panggilan,
                ])->contains(fn ($value) => str_contains($normalize($value), $needle)))->values();
            }

            if ($vehicleStats->isNotEmpty()) {
                $start = Carbon::parse($tanggalDari)->startOfDay();
                $end = Carbon::parse($tanggalSampai)->endOfDay();
                $ritCounts = [];
                $plateVariants = [];

                foreach ([$ritService->regular($start, $end), $ritService->bongkaran($start, $end)] as $query) {
                    $counts = $query
                        ->whereNotNull('no_plat')
                        ->where('no_plat', '!=', '')
                        ->selectRaw('no_plat, COUNT(*) as rit_count')
                        ->groupBy('no_plat')
                        ->get();

                    foreach ($counts as $count) {
                        $plate = preg_replace('/[^A-Z0-9]/', '', strtoupper($count->no_plat));
                        if ($plate !== '') {
                            $ritCounts[$plate] = ($ritCounts[$plate] ?? 0) + (int) $count->rit_count;
                            $plateVariants[$plate][] = $count->no_plat;
                        }
                    }
                }

                $vehiclePlates = $vehicleStats
                    ->map(fn ($row) => preg_replace('/[^A-Z0-9]/', '', strtoupper($row->mobil?->nomor_polisi ?? '')))
                    ->filter()
                    ->unique();
                $matchingPlates = $vehiclePlates
                    ->flatMap(fn ($plate) => $plateVariants[$plate] ?? [])
                    ->unique()
                    ->values()
                    ->all();
                $ritDetails = [];

                if ($matchingPlates !== []) {
                    foreach (['regular', 'bongkaran'] as $type) {
                        $suratJalans = $ritService->{$type}($start, $end)
                            ->whereIn('no_plat', $matchingPlates)
                            ->select($type === 'regular'
                                ? ['id', 'no_plat', 'tanggal_checkpoint', 'tanggal_tanda_terima', 'tanggal_surat_jalan', 'no_surat_jalan', 'kegiatan', 'status', 'supir', 'supir2', 'pengirim', 'tujuan_pengambilan']
                                : ['id', 'no_plat', 'tanggal_checkpoint', 'nomor_surat_jalan', 'kegiatan', 'supir', 'supir2', 'pengirim', 'tujuan_pengambilan'])
                            ->with($type === 'regular' ? ['tandaTerima', 'pengirimRelation'] : ['tandaTerima'])
                            ->get();

                        foreach ($suratJalans as $suratJalan) {
                            $plate = preg_replace('/[^A-Z0-9]/', '', strtoupper($suratJalan->no_plat));
                            $dateCandidates = [
                                $suratJalan->tanggal_checkpoint,
                                $type === 'regular' ? $suratJalan->tandaTerima?->tanggal : $suratJalan->tandaTerima?->tanggal_tanda_terima,
                                $type === 'regular' && $suratJalan->kegiatan === 'bongkaran' ? $suratJalan->tanggal_tanda_terima : null,
                                $type === 'regular' && $suratJalan->status === 'approved' ? $suratJalan->tanggal_surat_jalan : null,
                            ];
                            $date = collect($dateCandidates)->first(fn ($candidate) => $candidate
                                && Carbon::parse($candidate)->betweenIncluded($start, $end));

                            $ritDetails[$plate][] = [
                                'tanggal' => $date ? Carbon::parse($date)->format('d/m/Y') : '-',
                                'tanggal_sort' => $date ? Carbon::parse($date)->toDateString() : '',
                                'nomor' => $type === 'regular' ? $suratJalan->no_surat_jalan : $suratJalan->nomor_surat_jalan,
                                'jenis' => $type === 'regular' ? 'Surat jalan' : 'Bongkaran',
                                'kegiatan' => $suratJalan->kegiatan,
                                'supir' => $suratJalan->supir ?: $suratJalan->supir2,
                                'pengirim' => $type === 'regular'
                                    ? ($suratJalan->pengirimRelation?->nama_pengirim ?: $suratJalan->pengirim)
                                    : $suratJalan->pengirim,
                                'tujuan_ambil' => $suratJalan->tujuan_pengambilan,
                            ];
                        }
                    }
                }

                $obCounts = app(VehicleObCountService::class)->forVehicles(
                    $vehicleStats->pluck('mobil'), $tanggalDari, $tanggalSampai
                );

                foreach ($vehicleStats as $row) {
                    $row->ob_count = $obCounts->get($row->mobil_id, 0);
                    $row->amprahan_usages = $amprahanUsages->get($row->mobil_id, collect());
                    $row->vehicle_payments = $vehiclePayments->get($row->mobil_id, collect());
                    $row->vehicle_expense_count = $row->amprahan_usages->count() + $row->vehicle_payments->count();
                    $tires = $tireReplacements->get($row->mobil_id, ['replacement_count' => 0, 'tire_count' => 0]);
                    $row->tire_replacement_count = $tires['replacement_count'];
                    $row->tire_count = $tires['tire_count'];
                    $row->tire_details = $tires['details'] ?? collect();
                    $plate = preg_replace('/[^A-Z0-9]/', '', strtoupper($row->mobil?->nomor_polisi ?? ''));
                    $row->rit_count = $ritCounts[$plate] ?? 0;
                    $row->rit_details = collect($ritDetails[$plate] ?? [])
                        ->sortByDesc('tanggal_sort')
                        ->values();
                }
            }

            $dailyTotals = GpsDailyDistance::query()
                ->when($search !== '' || $ukuran !== 'semua', fn ($query) => $query->whereIn('mobil_id', $vehicleStats->pluck('mobil_id')))
                ->select('date')
                ->selectRaw('SUM(distance_km) as total_km, COUNT(*) as vehicle_count')
                ->whereBetween('date', [$tanggalDari, $tanggalSampai])
                ->where('point_count', '>', 0)
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            $totalDistance = (float) $vehicleStats->sum('total_km');
            $maxVehicleDistance = (float) $vehicleStats->max('total_km');
            $maxDailyDistance = (float) $dailyTotals->max('total_km');

            $rankingMetrics = [
                'total_km' => ['label' => 'Jarak tempuh', 'unit' => 'km', 'direction' => 'desc', 'better' => 'higher'],
                'moving_days' => ['label' => 'Hari bergerak', 'unit' => 'hari', 'direction' => 'desc', 'better' => 'higher'],
                'idle_seconds' => ['label' => 'Durasi idle', 'unit' => 'jam', 'direction' => 'asc', 'better' => 'lower'],
                'rit_count' => ['label' => 'Jumlah rit', 'unit' => 'rit', 'direction' => 'desc', 'better' => 'higher'],
                'tire_replacement_count' => ['label' => 'Pergantian ban & velg', 'unit' => 'kali', 'direction' => 'asc', 'better' => 'lower'],
                'usage_count' => ['label' => 'Barang / pembayaran kendaraan', 'unit' => 'kali', 'direction' => 'asc', 'better' => 'lower'],
            ];

            foreach ($rankingMetrics as $key => $metric) {
                $rankings->put($key, $vehicleStats
                    ->filter(fn ($row) => ! in_array($key, ['total_km', 'moving_days', 'idle_seconds'], true) || $row->days_with_data > 0)
                    ->sortBy(fn ($row) => (float) ($key === 'usage_count' ? $row->vehicle_expense_count : $row->{$key}), SORT_REGULAR, $metric['direction'] === 'desc')
                    ->values()
                    ->map(fn ($row, $index) => [
                        'rank' => $index + 1,
                        'vehicle' => $row->mobil?->nomor_polisi ?: 'Kendaraan #'.$row->mobil_id,
                        'value' => (float) match ($key) {
                            'usage_count' => $row->vehicle_expense_count,
                            'idle_seconds' => ((float) $row->idle_seconds) / 3600,
                            default => $row->{$key},
                        },
                    ])->all());
            }
            $rankings = collect($rankingMetrics)->map(fn ($metric, $key) => [
                'label' => $metric['label'],
                'unit' => $metric['unit'],
                'better' => $metric['better'],
                'rows' => collect($rankings->get($key, [])),
            ]);
        }

        return view('dashboard-perjalanan-kendaraan.index', compact(
            'hasReport', 'tanggalDari', 'tanggalSampai', 'vehicleStats', 'dailyTotals',
            'totalDistance', 'maxVehicleDistance', 'maxDailyDistance', 'rankings', 'search', 'ukuran', 'activeTab'
        ));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\GpsDailyDistance;
use App\Models\Mobil;
use App\Services\GpsIdService;
use Illuminate\Http\Request;

class GpsTrackingController extends Controller
{
    protected $gpsService;

    public function __construct(GpsIdService $gpsService)
    {
        $this->gpsService = $gpsService;
    }

    /**
     * Tampilkan halaman Live Tracking Peta
     */
    public function index()
    {
        // Ambil semua mobil yang sudah didaftarkan IMEI GPS-nya beserta data supir
        $mobils = Mobil::with('karyawan')
            ->whereNotNull('imei_gps')
            ->where('imei_gps', '!=', '')
            ->get();

        $todayDistances = GpsDailyDistance::whereIn('mobil_id', $mobils->pluck('id'))
            ->whereDate('date', today())
            ->pluck('distance_km', 'mobil_id');

        $googleMapsApiKey = env('GOOGLE_MAPS_API_KEY', '');

        return view('gps-tracking.index', compact('mobils', 'googleMapsApiKey', 'todayDistances'));
    }

    /**
     * Endpoint API untuk Ajax call mendapatkan koordinat terbaru dari semua mobil
     */
    public function getLatestLocations()
    {
        $mobils = Mobil::with('karyawan')
            ->whereNotNull('imei_gps')
            ->where('imei_gps', '!=', '')
            ->get();

        $todayDistances = GpsDailyDistance::whereIn('mobil_id', $mobils->pluck('id'))
            ->whereDate('date', today())
            ->pluck('distance_km', 'mobil_id');

        $imeis = $mobils->pluck('imei_gps')->filter()->toArray();
        $bulkGpsData = ! empty($imeis) ? $this->gpsService->getLatestLocationsBulk($imeis) : [];

        $nopols = $mobils->pluck('nomor_polisi')->filter()->toArray();
        $activeSjs = \DB::table('surat_jalans as sj')
            ->select('sj.*', \DB::raw("'Muatan' as tipe_sj"))
            ->whereIn('sj.no_plat', $nopols)
            ->whereIn('sj.status', ['draft', 'belum masuk checkpoint', 'sudah_checkpoint', 'completed'])
            ->selectSub(function ($query) {
                $query->selectRaw('COUNT(*)')
                    ->from('tanda_terimas')
                    ->whereColumn('tanda_terimas.surat_jalan_id', 'sj.id')
                    ->where('tanda_terimas.approval_pelabuhan_status', 'approved');
            }, 'completion_receipts');
        $activeSjs = $this->getTrackingSuratJalans($activeSjs, 'muatan');

        $activeSjBongkarans = \DB::table('surat_jalan_bongkarans as sjb')
            ->select('sjb.*', \DB::raw("'Bongkaran' as tipe_sj"))
            ->whereIn('sjb.no_plat', $nopols)
            ->whereIn('sjb.status', ['draft', 'belum masuk checkpoint', 'sudah_checkpoint', 'completed'])
            ->selectSub(function ($query) {
                $query->selectRaw('COUNT(*)')
                    ->from('tanda_terima_bongkarans')
                    ->whereColumn('tanda_terima_bongkarans.surat_jalan_bongkaran_id', 'sjb.id');
            }, 'completion_receipts');
        $activeSjBongkarans = $this->getTrackingSuratJalans($activeSjBongkarans, 'bongkaran');

        $activeSjBatam = \DB::table('surat_jalan_bongkaran_batams as sjbb')
            ->select('sjbb.*', \DB::raw("'Bongkaran Batam' as tipe_sj"))
            ->whereIn('sjbb.no_plat', $nopols)
            ->whereIn('sjbb.status', ['draft', 'belum masuk checkpoint', 'sudah_checkpoint', 'completed'])
            ->selectSub(function ($query) {
                $query->selectRaw('COUNT(*)')
                    ->from('tanda_terima_bongkaran_batams')
                    ->whereColumn('tanda_terima_bongkaran_batams.surat_jalan_bongkaran_id', 'sjbb.id');
            }, 'completion_receipts');
        $activeSjBatam = $this->getTrackingSuratJalans($activeSjBatam, 'bongkaran_batam');

        $locations = [];

        foreach ($mobils as $mobil) {
            $gpsData = $bulkGpsData[$mobil->imei_gps] ?? null;

            // Jika request API berhasil dan mengembalikan koordinat
            if ($gpsData && isset($gpsData['status']) && $gpsData['status']) {
                $payload = $gpsData['message']['data'] ?? [];

                $statusText = 'Berhenti';
                if (($payload['speed'] ?? 0) > 0) {
                    $statusText = 'Berjalan';
                } elseif (isset($payload['acc']) && $payload['acc'] == 'ON') {
                    $statusText = 'Mesin Menyala';
                }

                $sjList = $activeSjs->get($mobil->nomor_polisi) ?? collect();
                $sjbList = $activeSjBongkarans->get($mobil->nomor_polisi) ?? collect();
                $sjbatamList = $activeSjBatam->get($mobil->nomor_polisi) ?? collect();

                // Tampilkan SJ belum selesai lebih dahulu, disusul riwayat selesai terbaru.
                $allActiveSj = $sjList->concat($sjbList)->concat($sjbatamList)
                    ->sortByDesc('created_at')
                    ->sortBy(fn ($sj) => (int) $this->isSuratJalanCompleted($sj))
                    ->values();

                $info_sjs = [];
                foreach ($allActiveSj as $activeSj) {
                    $isBongkaran = isset($activeSj->nomor_surat_jalan);
                    $info_sjs[] = [
                        'no_surat_jalan' => $isBongkaran ? $activeSj->nomor_surat_jalan : $activeSj->no_surat_jalan,
                        'tujuan' => in_array($activeSj->tipe_sj, ['Muatan', 'Bongkaran']) ? ($activeSj->tujuan_pengambilan ?? '-') : ($activeSj->tujuan_pengiriman ?? '-'),
                        'no_kontainer' => $activeSj->no_kontainer ?? '-',
                        'jenis_barang' => $activeSj->jenis_barang ?? '-',
                        'tipe' => $activeSj->tipe_sj,
                        'selesai' => $this->isSuratJalanCompleted($activeSj),
                        'kedatangan' => [
                            'gudang_customer' => isset($activeSj->arrival_gudang_customer)
                                ? \Carbon\Carbon::parse($activeSj->arrival_gudang_customer)->format('d/m/Y H:i') : null,
                            'pelabuhan' => isset($activeSj->arrival_pelabuhan)
                                ? \Carbon\Carbon::parse($activeSj->arrival_pelabuhan)->format('d/m/Y H:i') : null,
                        ],
                    ];
                }

                $locations[] = [
                    'mobil_id' => $mobil->id,
                    'nomor_polisi' => $mobil->nomor_polisi,
                    'merek' => $mobil->merek,
                    'jenis' => $mobil->jenis,
                    'supir' => $mobil->karyawan ? ($mobil->karyawan->nama_panggilan ?? $mobil->karyawan->nama_lengkap) : 'Tidak Ada Supir',
                    'lat' => $payload['latitude'] ?? null,
                    'lng' => $payload['longitude'] ?? null,
                    'speed' => $payload['speed'] ?? 0,
                    'distance_today_km' => (float) ($todayDistances[$mobil->id] ?? 0),
                    'status' => $statusText,
                    'alamat' => $payload['address'] ?? $payload['location'] ?? null,
                    'last_update' => $payload['last_update'] ?? now()->format('Y-m-d H:i:s'),
                    'info_sjs' => $info_sjs,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data' => $locations,
        ]);
    }

    private function getTrackingSuratJalans(\Illuminate\Database\Query\Builder $query, ?string $type = null): \Illuminate\Support\Collection
    {
        $trackingQuery = \DB::query()->fromSub($query, 'tracking_sjs')->select('tracking_sjs.*');
        if ($type !== null) {
            foreach (array_keys(\App\Models\SuratJalanArrival::LOCATIONS) as $location) {
                $trackingQuery->selectSub(function ($arrival) use ($type, $location) {
                    $arrival->from('surat_jalan_arrivals')->select('arrived_at')
                        ->whereColumn('document_id', 'tracking_sjs.id')
                        ->where('document_type', $type)->where('location', $location)->limit(1);
                }, 'arrival_'.$location);
            }
        }

        return $trackingQuery
            ->where(function ($query) {
                $query->where(function ($query) {
                    $query->where('status', '!=', 'completed')->where('completion_receipts', 0);
                })->orWhereRaw('COALESCE(updated_at, created_at) >= ?', [now()->subDays(14)]);
            })
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('no_plat');
    }

    private function isSuratJalanCompleted(object $sj): bool
    {
        return $sj->status === 'completed' || (int) $sj->completion_receipts > 0;
    }

    /**
     * Dapatkan riwayat pergerakan GPS untuk sebuah mobil (maks. 2 minggu)
     */
    public function getHistory($mobil_id)
    {
        // Hitung batas waktu mulai diam
        // Menggunakan waktu saat data ditarik
        $mobil = Mobil::findOrFail($mobil_id);

        $history = \App\Models\GpsHistory::where('mobil_id', $mobil_id)
            ->where('recorded_at', '>=', now()->subDays(14))
            ->orderBy('recorded_at', 'asc')
            ->get();

        $dailyDistances = GpsDailyDistance::where('mobil_id', $mobil_id)
            ->whereDate('date', '>=', today()->subDays(13))
            ->orderByDesc('date')
            ->get(['date', 'distance_km', 'point_count']);

        // Logika untuk mendeteksi berapa hari mobil tidak bergerak dari posisi terakhir
        $lastLocation = $history->last();
        $daysNotMoving = 0;

        if ($lastLocation) {
            // Cari dari belakang ke depan, kapan mobil terakhir memiliki kecepatan > 0 atau berubah posisi signifikan
            // Namun untuk lebih mudah, cek kapan terakhir kali bergerak (speed > 0)
            $lastMoved = $history->where('speed', '>', 0)->last();

            if ($lastMoved) {
                $daysNotMoving = $lastMoved->recorded_at->diffInDays(now());
            } else {
                // Jika tidak pernah bergerak sama sekali dalam riwayat ini
                $firstRecord = $history->first();
                $daysNotMoving = $firstRecord ? $firstRecord->recorded_at->diffInDays(now()) : 0;
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'mobil' => [
                    'nomor_polisi' => $mobil->nomor_polisi,
                    'merek' => $mobil->merek,
                ],
                'days_not_moving' => floor($daysNotMoving),
                'daily_distances' => $dailyDistances->map(fn ($daily) => [
                    'date' => $daily->date,
                    'distance_km' => (float) $daily->distance_km,
                    'point_count' => $daily->point_count,
                ]),
                'history' => $history->map(function ($item) {
                    return [
                        'lat' => $item->lat,
                        'lng' => $item->lng,
                        'speed' => $item->speed,
                        'status' => $item->status,
                        'recorded_at' => $item->recorded_at->format('Y-m-d H:i:s'),
                        'alamat' => $item->alamat,
                    ];
                }),
            ],
        ]);
    }
}

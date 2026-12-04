<?php

namespace App\Http\Controllers;

use App\Exports\SuratJalanBongkaranTableExport;
use App\Models\Manifest;
use App\Models\MasterKapal;
use App\Models\MasterKegiatan;
use App\Models\MasterPricelistLoloBatam;
use App\Models\SuratJalanBongkaranBatam;
use App\Models\TujuanKegiatanUtama;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class SuratJalanBongkaranBatamController extends Controller
{
    private const TIPE_KONTAINER_ORDER = "CASE UPPER(TRIM(manifests.tipe_kontainer)) WHEN 'LCL' THEN 1 WHEN 'FCL BOOKING' THEN 2 WHEN 'FCL' THEN 3 WHEN 'CARGO' THEN 4 ELSE 5 END";

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:surat-jalan-bongkaran-batam-view', ['only' => ['index', 'show']]);
        $this->middleware('permission:surat-jalan-bongkaran-batam-create', ['only' => ['create', 'store', 'storeBulk']]);
        $this->middleware('permission:surat-jalan-bongkaran-batam-update', ['only' => ['edit', 'update']]);
        $this->middleware('permission:surat-jalan-bongkaran-batam-delete', ['only' => ['destroy']]);
    }

    /**
     * Show the form for selecting kapal and voyage.
     */
    public function selectShip(Request $request)
    {
        // Get unique kapal names from Manifest table with normalization
        $kapals = Manifest::select('nama_kapal')
            ->whereNotNull('nama_kapal')
            ->where('nama_kapal', '!=', '')
            ->get()
            ->map(function ($item) {
                // Normalize: remove dots after KM/KMP, trim spaces, uppercase
                return trim(str_replace(['KM.', 'KMP.'], ['KM', 'KMP'], strtoupper($item->nama_kapal)));
            })
            ->unique()
            ->sort()
            ->values();

        // Get voyages for selected kapal
        $voyages = collect();
        if ($request->filled('nama_kapal')) {
            $voyages = Manifest::where('nama_kapal', 'LIKE', '%'.str_replace(['KM ', 'KMP '], ['%', '%'], $request->nama_kapal).'%')
                ->select('no_voyage')
                ->whereNotNull('no_voyage')
                ->distinct()
                ->orderBy('no_voyage')
                ->get()
                ->pluck('no_voyage');
        }

        $target = $request->get('target', 'list');
        $targetRoute = $target === 'dashboard'
            ? route('surat-jalan-bongkaran-batam.dashboard')
            : route('surat-jalan-bongkaran-batam.list');

        return view('surat-jalan-bongkaran-batam.select-ship', compact('kapals', 'voyages', 'targetRoute'));
    }

    /**
     * Get voyages for a specific kapal via AJAX.
     */
    public function getVoyages(Request $request)
    {
        $nama_kapal = $request->query('nama_kapal');

        if (! $nama_kapal) {
            return response()->json(['success' => false, 'message' => 'Nama kapal is required'], 400);
        }

        // Normalize the search term for flexible matching
        $kapalClean = strtolower(str_replace('.', '', $nama_kapal));

        $voyages = Manifest::select('no_voyage')
            ->where(function ($q) use ($nama_kapal, $kapalClean) {
                $q->where('nama_kapal', $nama_kapal)
                    ->orWhereRaw("LOWER(REPLACE(nama_kapal, '.', '')) like ?", ["%{$kapalClean}%"]);
            })
            ->whereNotNull('no_voyage')
            ->distinct()
            ->orderBy('no_voyage', 'desc')
            ->pluck('no_voyage');

        return response()->json([
            'success' => true,
            'voyages' => $voyages,
        ]);
    }

    /**
     * Get sizes for multiple containers via AJAX.
     */
    public function checkContainerSizes(Request $request)
    {
        $no_kontainers = $request->input('no_kontainers', []);

        if (empty($no_kontainers) || ! is_array($no_kontainers)) {
            return response()->json(['success' => true, 'sizes' => []]);
        }

        // Clean container numbers
        $cleanedNumbers = array_map(function ($no) {
            return preg_replace('/[^A-Za-z0-9]/', '', $no);
        }, $no_kontainers);

        $cleanedNumbers = array_filter(array_unique($cleanedNumbers));

        // First check in stock_kontainers
        $stockSizes = \App\Models\StockKontainer::whereIn('nomor_seri_gabungan', $cleanedNumbers)
            ->whereNotNull('ukuran')
            ->pluck('ukuran', 'nomor_seri_gabungan')
            ->toArray();

        // Find which ones are still missing
        $missingNumbers = array_diff($cleanedNumbers, array_keys($stockSizes));

        $kontainerSizes = [];
        if (! empty($missingNumbers)) {
            // Check in kontainers for the missing ones
            $kontainerSizes = \App\Models\Kontainer::whereIn('nomor_seri_gabungan', $missingNumbers)
                ->whereNotNull('ukuran')
                ->pluck('ukuran', 'nomor_seri_gabungan')
                ->toArray();
        }

        // Merge results
        $allSizes = array_merge($stockSizes, $kontainerSizes);

        // Map back to original input strings (ignoring punctuation differences)
        $result = [];
        foreach ($no_kontainers as $original) {
            if (! $original) {
                continue;
            }
            $clean = preg_replace('/[^A-Za-z0-9]/', '', $original);
            if (isset($allSizes[$clean])) {
                $result[$original] = $allSizes[$clean];
            }
        }

        return response()->json([
            'success' => true,
            'sizes' => $result,
        ]);
    }

    /**
     * Display a listing of the resource.
     */
    public function dashboard(Request $request)
    {
        $selectedKapal = $request->nama_kapal;
        $selectedVoyage = $request->no_voyage;

        if (! $selectedKapal || ! $selectedVoyage) {
            return redirect()->route('surat-jalan-bongkaran-batam.index', ['target' => 'dashboard']);
        }

        $statsQuery = Manifest::query();
        if ($selectedKapal) {
            $kapalClean = strtolower(str_replace('.', '', $selectedKapal));
            $statsQuery->where(function ($q) use ($selectedKapal, $kapalClean) {
                $q->where('manifests.nama_kapal', $selectedKapal)
                    ->orWhereRaw("LOWER(REPLACE(manifests.nama_kapal, '.', '')) like ?", ["%{$kapalClean}%"]);
            });
        }
        if ($selectedVoyage) {
            $statsQuery->where('manifests.no_voyage', $selectedVoyage);
        }

        $totalManifest = (clone $statsQuery)->count();
        $sudahSj = (clone $statsQuery)->whereHas('suratJalanBongkaranBatam')->count();
        $belumSj = $totalManifest - $sudahSj;

        $leadtimeQuery = clone $statsQuery;
        $avgLeadtimeData = collect(\DB::select('
            SELECT AVG(TIMESTAMPDIFF(HOUR, m.created_at, sj.created_at)) as avg_hours
            FROM manifests m
            JOIN surat_jalan_bongkaran_batams sj ON sj.manifest_id = m.id
            '.($selectedKapal || $selectedVoyage ? 'WHERE ' : '').'
            '.($selectedKapal ? "m.nama_kapal = '{$selectedKapal}' " : '').'
            '.($selectedKapal && $selectedVoyage ? 'AND ' : '').'
            '.($selectedVoyage ? "m.no_voyage = '{$selectedVoyage}'" : '').'
        '))->first();

        $avgHours = $avgLeadtimeData->avg_hours ? round($avgLeadtimeData->avg_hours) : 0;
        $avg_leadtime_days = floor($avgHours / 24);
        $avg_leadtime_hours = $avgHours % 24;

        // Chart Data: Tipe Kontainer
        $chartTipeKontainer = (clone $statsQuery)
            ->select('tipe_kontainer', \DB::raw('count(*) as total'))
            ->groupBy('tipe_kontainer')
            ->get();

        $stats = (object) [
            'total_manifest' => $totalManifest,
            'sudah_sj' => $sudahSj,
            'belum_sj' => $belumSj,
            'avg_leadtime_days' => $avg_leadtime_days,
            'avg_leadtime_hours' => $avg_leadtime_hours,
        ];

        return view('surat-jalan-bongkaran-batam.dashboard', compact('selectedKapal', 'selectedVoyage', 'stats', 'chartTipeKontainer'));
    }

    public function index(Request $request)
    {
        // Get selected kapal and voyage from request for filter functionality
        $selectedKapal = $request->nama_kapal;
        $selectedVoyage = $request->no_voyage;

        // Check mode: 'surat_jalan' or 'bl' (default)
        $mode = $request->get('mode', 'bl');

        if ($mode === 'surat_jalan') {
            // Show Surat Jalan Bongkaran data
            $query = SuratJalanBongkaranBatam::query()->with(['tagihanLoloItem', 'operatorLoloKaryawan'])
                ->where('surat_jalan_bongkaran_batams.lokasi', 'batam');

            // Filter by selected kapal and voyage if provided
            if ($selectedKapal) {
                $kapalClean = strtolower(str_replace('.', '', $selectedKapal));
                $query->where(function ($q) use ($selectedKapal, $kapalClean) {
                    $q->where('surat_jalan_bongkaran_batams.nama_kapal', $selectedKapal)
                        ->orWhereRaw("LOWER(REPLACE(surat_jalan_bongkaran_batams.nama_kapal, '.', '')) like ?", ["%{$kapalClean}%"]);
                });
            }
            if ($selectedVoyage) {
                $query->where('surat_jalan_bongkaran_batams.no_voyage', $selectedVoyage);
            }

            // Filter by container types.
            if ($request->filled('types')) {
                $types = (array) $request->types;
                $query->where(function ($q) use ($types) {
                    $q->whereIn('surat_jalan_bongkaran_batams.jenis_pengiriman', $types)
                        ->orWhereIn('surat_jalan_bongkaran_batams.tipe_kontainer', $types);
                });
            }

            // Search in surat jalan bongkaran (ignore punctuation)
            if ($request->filled('search')) {
                // Split search by comma for multiple simultaneous searches (OR condition)
                $searchTerms = array_filter(array_map('trim', explode(',', $request->search)));

                $query->where(function ($q) use ($searchTerms) {
                    foreach ($searchTerms as $search) {
                        // Remove all punctuation from search term
                        $searchClean = preg_replace('/[^\p{L}\p{N}\s]/u', '', $search);

                        $q->orWhere(function ($sq) use ($search, $searchClean) {
                            // Normal search (with punctuation)
                            $sq->where('surat_jalan_bongkaran_batams.nomor_surat_jalan', 'like', "%{$search}%")
                                ->orWhere('surat_jalan_bongkaran_batams.no_kontainer', 'like', "%{$search}%")
                                ->orWhere('surat_jalan_bongkaran_batams.no_seal', 'like', "%{$search}%")
                                ->orWhere('surat_jalan_bongkaran_batams.term', 'like', "%{$search}%")
                                ->orWhere('surat_jalan_bongkaran_batams.jenis_barang', 'like', "%{$search}%")
                                ->orWhere('surat_jalan_bongkaran_batams.supir', 'like', "%{$search}%")
                                ->orWhere('surat_jalan_bongkaran_batams.no_plat', 'like', "%{$search}%")
                                ->orWhere('surat_jalan_bongkaran_batams.tipe_kontainer', 'like', "%{$search}%")
                                ->orWhere('surat_jalan_bongkaran_batams.jenis_pengiriman', 'like', "%{$search}%")
                                // Search without punctuation
                                ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(surat_jalan_bongkaran_batams.nomor_surat_jalan, '-', ''), '.', ''), ',', ''), '/', ''), ' ', ''), '(', ''), ')', '') LIKE ?", ["%{$searchClean}%"])
                                ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(surat_jalan_bongkaran_batams.no_kontainer, '-', ''), '.', ''), ',', ''), '/', ''), ' ', ''), '(', ''), ')', '') LIKE ?", ["%{$searchClean}%"])
                                ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(surat_jalan_bongkaran_batams.no_seal, '-', ''), '.', ''), ',', ''), '/', ''), ' ', ''), '(', ''), ')', '') LIKE ?", ["%{$searchClean}%"])
                                ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(surat_jalan_bongkaran_batams.no_plat, '-', ''), '.', ''), ',', ''), '/', ''), ' ', ''), '(', ''), ')', '') LIKE ?", ["%{$searchClean}%"]);
                        });
                    }
                });
            }

            $suratJalans = $query->select('surat_jalan_bongkaran_batams.*')
                ->leftJoin('manifests', 'surat_jalan_bongkaran_batams.manifest_id', '=', 'manifests.id')
                ->orderByRaw(self::TIPE_KONTAINER_ORDER)
                ->orderByRaw('ISNULL(manifests.nomor_urut), CAST(manifests.nomor_urut AS UNSIGNED) ASC, manifests.nomor_urut ASC')
                ->paginate(25);
            $tarifLoloBatam = MasterPricelistLoloBatam::aktif()->orderByDesc('id')->get(['size', 'tarif'])
                ->unique('size')->mapWithKeys(fn ($tarif) => [(string) $tarif->size => (float) $tarif->tarif]);
            $manifests = new LengthAwarePaginator([], 0, 25); // Empty paginated collection for Manifest mode
        } else {
            // Show Manifest data - default mode
            $query = Manifest::query();
            // Join with terms table to fetch human friendly term name
            $query->leftJoin('terms as t', 'manifests.term', '=', 't.kode')
                ->select('manifests.*', 't.nama_status as term_nama')
                ->with('suratJalanBongkaranBatam.operatorLoloKaryawan');

            // Filter by selected kapal and voyage if provided
            if ($selectedKapal) {
                $kapalClean = strtolower(str_replace('.', '', $selectedKapal));
                $query->where(function ($q) use ($selectedKapal, $kapalClean) {
                    $q->where('manifests.nama_kapal', $selectedKapal)
                        ->orWhereRaw("LOWER(REPLACE(manifests.nama_kapal, '.', '')) like ?", ["%{$kapalClean}%"]);
                });
            }
            if ($selectedVoyage) {
                $query->where('manifests.no_voyage', $selectedVoyage);
            }

            // Filter by container types.
            if ($request->filled('types')) {
                $types = (array) $request->types;
                $query->whereIn('manifests.tipe_kontainer', $types);
            }

            // Search in Manifest data (ignore punctuation)
            if ($request->filled('search')) {
                // Split search by comma for multiple simultaneous searches (OR condition)
                $searchTerms = array_filter(array_map('trim', explode(',', $request->search)));

                $query->where(function ($q) use ($searchTerms) {
                    foreach ($searchTerms as $search) {
                        // Remove all punctuation from search term
                        $searchClean = preg_replace('/[^\p{L}\p{N}\s]/u', '', $search);

                        $q->orWhere(function ($sq) use ($search, $searchClean) {
                            // Normal search (with punctuation)
                            $sq->where('nomor_bl', 'like', "%{$search}%")
                                ->orWhere('nomor_kontainer', 'like', "%{$search}%")
                                ->orWhere('no_seal', 'like', "%{$search}%")
                                ->orWhere('term', 'like', "%{$search}%")
                                ->orWhere('nama_barang', 'like', "%{$search}%")
                                ->orWhere('penerima', 'like', "%{$search}%")
                                ->orWhere('tipe_kontainer', 'like', "%{$search}%")
                                ->orWhereHas('suratJalanBongkaranBatam', function ($sqq) use ($search) {
                                    $sqq->where('nomor_surat_jalan', 'like', "%{$search}%");
                                })
                                // Search without punctuation
                                ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(nomor_bl, '-', ''), '.', ''), ',', ''), '/', ''), ' ', ''), '(', ''), ')', '') LIKE ?", ["%{$searchClean}%"])
                                ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(nomor_kontainer, '-', ''), '.', ''), ',', ''), '/', ''), ' ', ''), '(', ''), ')', '') LIKE ?", ["%{$searchClean}%"])
                                ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(no_seal, '-', ''), '.', ''), ',', ''), '/', ''), ' ', ''), '(', ''), ')', '') LIKE ?", ["%{$searchClean}%"]);
                        });
                    }
                });
            }

            $manifests = $query->orderByRaw(self::TIPE_KONTAINER_ORDER)
                ->orderByRaw('ISNULL(manifests.nomor_urut), CAST(manifests.nomor_urut AS UNSIGNED) ASC, manifests.nomor_urut ASC')->paginate(25);
            $suratJalans = new LengthAwarePaginator([], 0, 25); // Empty paginated collection for Surat Jalan mode
            $tarifLoloBatam = collect();
        }

        // Get data for modal form
        $karyawanSupirs = \App\Models\Karyawan::where('divisi', 'supir')
            ->whereNull('tanggal_berhenti')
            ->whereIn('cabang', ['BTM', 'BATAM'])
            ->orderBy('nama_panggilan')
            ->get(['id', 'nama_lengkap', 'nama_panggilan', 'plat']);

        $tujuanKegiatanUtamas = \App\Models\TujuanKegiatanUtama::whereNotNull('ke')
            ->orderBy('ke')
            ->get();

        $pricelistUangJalanBatams = \App\Models\PricelistUangJalanBatam::activeBbm()->orderBy('expedisi')->orderBy('ring')->get();

        $masterKegiatans = MasterKegiatan::where('type', 'kegiatan surat jalan')
            ->where('status', 'aktif')
            ->orderBy('nama_kegiatan')
            ->get();

        $terms = \App\Models\Term::orderBy('kode')->get();
        $gudangs = \App\Models\Gudang::orderBy('nama_gudang')->get();

        $buntutAypList = \App\Models\Mobil::where('jenis', 'like', '%buntut%')
            ->orderBy('no_kir')
            ->orderBy('nomor_polisi')
            ->get(['id', 'nomor_polisi', 'no_kir', 'jenis']);

        $chasisBatamList = \App\Models\MasterChasisBatam::orderBy('kode')->get(['id', 'kode', 'tipe']);

        $karyawanOperators = \App\Models\Karyawan::whereNull('tanggal_berhenti')
            ->where(function ($query) {
                $query->where('pekerjaan', 'like', '%FORKLIFT%')
                    ->orWhere('pekerjaan', 'like', '%CRANE%')
                    ->orWhere('pekerjaan', 'like', '%ALAT BERAT%');
            })
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'pekerjaan']);

        // --- DASHBOARD STATS CALCULATION ---
        $statsQuery = Manifest::query();
        if ($selectedKapal) {
            $kapalClean = strtolower(str_replace('.', '', $selectedKapal));
            $statsQuery->where(function ($q) use ($selectedKapal, $kapalClean) {
                $q->where('manifests.nama_kapal', $selectedKapal)
                    ->orWhereRaw("LOWER(REPLACE(manifests.nama_kapal, '.', '')) like ?", ["%{$kapalClean}%"]);
            });
        }
        if ($selectedVoyage) {
            $statsQuery->where('manifests.no_voyage', $selectedVoyage);
        }

        $totalManifest = (clone $statsQuery)->count();
        $sudahSj = (clone $statsQuery)->whereHas('suratJalanBongkaranBatam')->count();
        $belumSj = $totalManifest - $sudahSj;

        $leadtimeQuery = (clone $statsQuery)
            ->join('surat_jalan_bongkaran_batams as sj', 'manifests.id', '=', 'sj.manifest_id')
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, manifests.created_at, sj.created_at)) as avg_leadtime_hours')
            ->first();

        $avgLeadtimeHours = $leadtimeQuery->avg_leadtime_hours ?? 0;
        $avgLeadtimeDays = $avgLeadtimeHours > 0 ? floor($avgLeadtimeHours / 24) : 0;
        $remainingHours = $avgLeadtimeHours > 0 ? round($avgLeadtimeHours % 24) : 0;

        $stats = (object) [
            'total_manifest' => $totalManifest,
            'sudah_sj' => $sudahSj,
            'belum_sj' => $belumSj,
            'avg_leadtime_days' => $avgLeadtimeDays,
            'avg_leadtime_hours' => $remainingHours,
            'persentase_selesai' => $totalManifest > 0 ? round(($sudahSj / $totalManifest) * 100, 1) : 0,
        ];
        // -----------------------------------

        return view('surat-jalan-bongkaran-batam.index', compact('suratJalans', 'manifests', 'karyawanSupirs', 'karyawanOperators', 'tujuanKegiatanUtamas', 'pricelistUangJalanBatams', 'masterKegiatans', 'terms', 'selectedKapal', 'selectedVoyage', 'gudangs', 'stats', 'buntutAypList', 'chasisBatamList', 'tarifLoloBatam'));
    }

    public function penarikanIndex(Request $request)
    {
        $selectedKapal = $request->nama_kapal;
        $selectedVoyage = $request->no_voyage;

        $query = SuratJalanBongkaranBatam::query()
            ->where('lokasi', 'batam');

        // Filter by selected kapal and voyage if provided
        if ($selectedKapal) {
            $kapalClean = strtolower(str_replace('.', '', $selectedKapal));
            $query->where(function ($q) use ($selectedKapal, $kapalClean) {
                $q->where('nama_kapal', $selectedKapal)
                    ->orWhereRaw("LOWER(REPLACE(nama_kapal, '.', '')) like ?", ["%{$kapalClean}%"]);
            });
        }
        if ($selectedVoyage) {
            $query->where('no_voyage', $selectedVoyage);
        }

        // Filter by types (FCL, LCL, Cargo)
        if ($request->filled('types')) {
            $types = (array) $request->types;
            $query->where(function ($q) use ($types) {
                $q->whereIn('jenis_pengiriman', $types)
                    ->orWhereIn('tipe_kontainer', $types);
            });
        }

        // Search in surat jalan bongkaran (ignore punctuation)
        if ($request->filled('search')) {
            $search = $request->search;
            $searchClean = preg_replace('/[^\p{L}\p{N}\s]/u', '', $search);

            $query->where(function ($q) use ($search, $searchClean) {
                $q->where('nomor_surat_jalan', 'like', "%{$search}%")
                    ->orWhere('no_kontainer', 'like', "%{$search}%")
                    ->orWhere('no_seal', 'like', "%{$search}%")
                    ->orWhere('term', 'like', "%{$search}%")
                    ->orWhere('jenis_barang', 'like', "%{$search}%")
                    ->orWhere('supir', 'like', "%{$search}%")
                    ->orWhere('no_plat', 'like', "%{$search}%")
                    ->orWhere('tipe_kontainer', 'like', "%{$search}%")
                    ->orWhere('jenis_pengiriman', 'like', "%{$search}%")
                    ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(nomor_surat_jalan, '-', ''), '.', ''), ',', ''), '/', ''), ' ', ''), '(', ''), ')', '') LIKE ?", ["%{$searchClean}%"])
                    ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(no_kontainer, '-', ''), '.', ''), ',', ''), '/', ''), ' ', ''), '(', ''), ')', '') LIKE ?", ["%{$searchClean}%"])
                    ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(no_seal, '-', ''), '.', ''), ',', ''), '/', ''), ' ', ''), '(', ''), ')', '') LIKE ?", ["%{$searchClean}%"])
                    ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(no_plat, '-', ''), '.', ''), ',', ''), '/', ''), ' ', ''), '(', ''), ')', '') LIKE ?", ["%{$searchClean}%"]);
            });
        }

        $suratJalans = $query->orderBy('created_at', 'desc')->paginate(25);

        // Get dropdown lists for filters
        $ships = SuratJalanBongkaranBatam::select('nama_kapal')
            ->whereNotNull('nama_kapal')
            ->distinct()
            ->orderBy('nama_kapal')
            ->pluck('nama_kapal');

        $voyages = [];
        if ($selectedKapal) {
            $voyages = SuratJalanBongkaranBatam::select('no_voyage')
                ->where('nama_kapal', $selectedKapal)
                ->whereNotNull('no_voyage')
                ->distinct()
                ->orderBy('no_voyage')
                ->pluck('no_voyage');
        }

        return view('surat-jalan-bongkaran-batam.penarikan', compact('suratJalans', 'selectedKapal', 'selectedVoyage', 'ships', 'voyages'));
    }

    /**
     * Export data to Excel.
     */
    public function export(Request $request)
    {
        $selectedKapal = $request->nama_kapal;
        $selectedVoyage = $request->no_voyage;
        $mode = $request->get('mode', 'bl');

        if ($mode === 'surat_jalan') {
            $query = SuratJalanBongkaranBatam::with(['manifest.prospek', 'manifest.shipperJb', 'manifest.shipperConsignee', 'manifest.shipperDetails'])
                ->leftJoin('manifests', 'surat_jalan_bongkaran_batams.manifest_id', '=', 'manifests.id')
                ->select('surat_jalan_bongkaran_batams.*')
                ->where('surat_jalan_bongkaran_batams.lokasi', 'batam');
            if ($selectedKapal) {
                $kapalClean = strtolower(str_replace('.', '', $selectedKapal));
                $query->where(function ($q) use ($selectedKapal, $kapalClean) {
                    $q->where('surat_jalan_bongkaran_batams.nama_kapal', $selectedKapal)
                        ->orWhereRaw("LOWER(REPLACE(surat_jalan_bongkaran_batams.nama_kapal, '.', '')) like ?", ["%{$kapalClean}%"]);
                });
            }
            if ($selectedVoyage) {
                $query->where('surat_jalan_bongkaran_batams.no_voyage', $selectedVoyage);
            }
            if ($request->filled('types')) {
                $types = (array) $request->types;
                $query->where(function ($q) use ($types) {
                    $q->whereIn('surat_jalan_bongkaran_batams.jenis_pengiriman', $types)
                        ->orWhereIn('surat_jalan_bongkaran_batams.tipe_kontainer', $types);
                });
            }
            if ($request->filled('search')) {
                $search = $request->search;
                $searchClean = preg_replace('/[^\p{L}\p{N}\s]/u', '', $search);
                $query->where(function ($q) use ($search) {
                    $q->where('surat_jalan_bongkaran_batams.nomor_surat_jalan', 'like', "%{$search}%")
                        ->orWhere('surat_jalan_bongkaran_batams.no_kontainer', 'like', "%{$search}%")
                        ->orWhere('surat_jalan_bongkaran_batams.no_seal', 'like', "%{$search}%")
                        ->orWhere('surat_jalan_bongkaran_batams.term', 'like', "%{$search}%")
                        ->orWhere('surat_jalan_bongkaran_batams.jenis_barang', 'like', "%{$search}%")
                        ->orWhere('surat_jalan_bongkaran_batams.supir', 'like', "%{$search}%")
                        ->orWhere('surat_jalan_bongkaran_batams.no_plat', 'like', "%{$search}%");
                });
            }
            // Keep the Excel order aligned with the type and BL order shown in the list.
            $data = $query
                ->orderByRaw(self::TIPE_KONTAINER_ORDER)
                ->orderByRaw('ISNULL(manifests.nomor_urut), CAST(manifests.nomor_urut AS UNSIGNED) ASC, manifests.nomor_urut ASC')
                ->orderBy('surat_jalan_bongkaran_batams.created_at', 'desc')
                ->get();
            $filename = 'Surat_Jalan_Bongkaran_Batam_'.str_replace(' ', '_', $selectedKapal).'_'.str_replace('/', '-', $selectedVoyage).'.xlsx';
        } else {
            $query = Manifest::with(['prospek', 'shipperJb', 'shipperConsignee', 'shipperDetails']);
            $query->leftJoin('terms as t', 'manifests.term', '=', 't.kode')
                ->select('manifests.*', 't.nama_status as term_nama');
            if ($selectedKapal) {
                $kapalClean = strtolower(str_replace('.', '', $selectedKapal));
                $query->where(function ($q) use ($selectedKapal, $kapalClean) {
                    $q->where('manifests.nama_kapal', $selectedKapal)
                        ->orWhereRaw("LOWER(REPLACE(manifests.nama_kapal, '.', '')) like ?", ["%{$kapalClean}%"]);
                });
            }
            if ($selectedVoyage) {
                $query->where('manifests.no_voyage', $selectedVoyage);
            }
            if ($request->filled('types')) {
                $types = (array) $request->types;
                $query->whereIn('manifests.tipe_kontainer', $types);
            }
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('nomor_bl', 'like', "%{$search}%")
                        ->orWhere('nomor_kontainer', 'like', "%{$search}%")
                        ->orWhere('no_seal', 'like', "%{$search}%")
                        ->orWhere('term', 'like', "%{$search}%")
                        ->orWhere('nama_barang', 'like', "%{$search}%")
                        ->orWhere('penerima', 'like', "%{$search}%");
                });
            }
            // Keep the Excel order aligned with the type and BL order shown in the list.
            $data = $query
                ->orderByRaw(self::TIPE_KONTAINER_ORDER)
                ->orderByRaw('ISNULL(manifests.nomor_urut), CAST(manifests.nomor_urut AS UNSIGNED) ASC, manifests.nomor_urut ASC')
                ->orderBy('manifests.nomor_bl', 'asc')
                ->orderBy('manifests.created_at', 'desc')
                ->get();
            $filename = 'Manifest_Bongkaran_Batam_'.str_replace(' ', '_', $selectedKapal).'_'.str_replace('/', '-', $selectedVoyage).'.xlsx';
        }

        return Excel::download(new SuratJalanBongkaranTableExport($data, $mode, $selectedKapal, $selectedVoyage), $filename);
    }

    /**
     * Show the form for selecting kapal and voyage before creating.
     */
    public function selectKapal(Request $request)
    {
        // Get unique kapal names from BLs table
        $kapals = Manifest::select('nama_kapal')
            ->whereNotNull('nama_kapal')
            ->distinct()
            ->orderBy('nama_kapal')
            ->get()
            ->map(function ($bl, $index) {
                return (object) [
                    'id' => $index + 1, // Use incremental ID
                    'nama_kapal' => $bl->nama_kapal,
                ];
            });

        // Get BL data based on selected kapal
        $bls = collect();
        if ($request->filled('nama_kapal')) {
            $bls = Manifest::where('nama_kapal', $request->nama_kapal)
                // Exclude BLs with nama_barang that are placeholders
                ->whereRaw("LOWER(COALESCE(nama_barang, '')) NOT LIKE ?", ['%empty%'])
                ->whereRaw("LOWER(COALESCE(nama_barang, '')) NOT LIKE ?", ['%kosong%'])
                ->whereRaw("TRIM(COALESCE(nama_barang, '')) NOT IN ('-', '')")
                ->distinct()
                ->get(['no_voyage', 'nomor_bl'])
                ->groupBy('no_voyage');
        }

        return view('surat-jalan-bongkaran-batam.select-kapal', compact('kapals', 'bls'));
    }

    /**
     * Get BL data based on kapal selection (AJAX endpoint)
     */
    public function getBlData(Request $request)
    {
        if (! $request->filled('nama_kapal')) {
            return response()->json(['voyages' => [], 'bls' => []]);
        }

        // Find selected kapal by nama_kapal
        $selectedKapalName = $request->nama_kapal;
        if (! $selectedKapalName) {
            return response()->json(['voyages' => [], 'bls' => []]);
        }

        // Get BL data for this kapal with container information
        $bls = Manifest::where('nama_kapal', $selectedKapalName)
            ->whereNotNull('no_voyage')
            ->whereNotNull('nomor_kontainer')
            // Exclude BLs with nama_barang indicating empty values
            ->whereRaw("LOWER(COALESCE(nama_barang, '')) NOT LIKE ?", ['%empty%'])
            ->whereRaw("LOWER(COALESCE(nama_barang, '')) NOT LIKE ?", ['%kosong%'])
            ->whereRaw("TRIM(COALESCE(nama_barang, '')) NOT IN ('-', '')")
            ->get(['no_voyage', 'nomor_bl', 'nomor_kontainer', 'tipe_kontainer', 'size_kontainer', 'no_seal', 'nama_barang']);

        // Group by voyage and get unique voyages
        $voyages = $bls->pluck('no_voyage')->unique()->values();

        // Get container data grouped by voyage
        $blsByVoyage = $bls->groupBy('no_voyage')->map(function ($items) {
            return $items->map(function ($item) {
                // Format: "nomor_bl - nomor_kontainer (tipe_kontainer)"
                $display = '';
                if ($item->nomor_bl) {
                    $display = $item->nomor_bl.' - ';
                }
                $display .= $item->nomor_kontainer;
                if ($item->size_kontainer) {
                    $display .= ' ('.strtoupper($item->size_kontainer).')';
                } elseif ($item->tipe_kontainer) {
                    $display .= ' ('.strtoupper($item->tipe_kontainer).')';
                }

                return [
                    'id' => $item->id,
                    'value' => $item->nomor_kontainer,
                    'text' => $display,
                    'nomor_bl' => $item->nomor_bl,
                    'nomor_kontainer' => $item->nomor_kontainer,
                    'no_seal' => $item->no_seal,
                    'size' => $item->size_kontainer ?: $item->tipe_kontainer,
                    'nama_barang' => $item->nama_barang,
                ];
            })->values();
        });

        return response()->json([
            'voyages' => $voyages,
            'bls' => $blsByVoyage,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        // Validate that kapal and voyage are provided
        $request->validate([
            'nama_kapal' => 'required|string',
            'no_voyage' => 'required|string',
        ]);

        // Get unique kapal names from BLs table
        $kapals = Manifest::select('nama_kapal')
            ->whereNotNull('nama_kapal')
            ->distinct()
            ->orderBy('nama_kapal')
            ->get()
            ->map(function ($bl, $index) {
                return (object) [
                    'id' => $index + 1,
                    'nama_kapal' => $bl->nama_kapal,
                ];
            });

        // Get karyawan dengan divisi supir untuk dropdown supir
        $karyawanSupirs = \App\Models\Karyawan::where('divisi', 'supir')
            ->whereNull('tanggal_berhenti')
            ->whereIn('cabang', ['BTM', 'BATAM'])
            ->orderBy('nama_panggilan')
            ->get(['id', 'nama_lengkap', 'nama_panggilan', 'plat']);

        // Get tujuan kegiatan utama untuk dropdown tujuan pengambilan
        $tujuanKegiatanUtamas = \App\Models\TujuanKegiatanUtama::whereNotNull('ke')
            ->orderBy('ke')
            ->get();

        // Get master kegiatans dengan type kegiatan surat jalan untuk dropdown aktifitas
        $masterKegiatans = MasterKegiatan::where('type', 'kegiatan surat jalan')
            ->where('status', 'aktif')
            ->orderBy('nama_kegiatan')
            ->get();

        // Get terms untuk dropdown term pembayaran
        $terms = \App\Models\Term::orderBy('kode')->get();

        // Get selected kapal name and voyage from request
        $selectedKapalName = $request->nama_kapal;
        $noVoyage = $request->no_voyage;
        $selectedContainer = null;
        $selectedBl = null;

        // Find kapal object for backward compatibility with view
        $selectedKapal = null;
        $kapalId = null;
        if ($selectedKapalName) {
            $selectedKapal = (object) ['nama_kapal' => $selectedKapalName];
            // Find kapal_id from master_kapals table
            $masterKapal = MasterKapal::where('nama_kapal', $selectedKapalName)->first();
            if ($masterKapal) {
                $kapalId = $masterKapal->id;
            }
        }

        // If bl_id is passed, use it directly to fetch selectedBl and container data
        if ($request->filled('bl_id') && $selectedKapalName) {
            $selectedBl = Manifest::where('nama_kapal', $selectedKapalName)
                ->where('no_voyage', $noVoyage)
                ->where('id', $request->bl_id)
                ->first(['id', 'nomor_bl', 'nomor_kontainer', 'no_seal', 'tipe_kontainer', 'size_kontainer', 'pengirim', 'penerima', 'alamat_pengiriman', 'pelabuhan_tujuan', 'nama_barang']);
            if ($selectedBl) {
                $selectedContainer = (object) [
                    'id' => $selectedBl->id,
                    'nomor_kontainer' => $selectedBl->nomor_kontainer ?? null,
                    'no_seal' => $selectedBl->no_seal ?? null,
                    'tipe_kontainer' => $selectedBl->tipe_kontainer ?? null,
                    'size_kontainer' => $selectedBl->size_kontainer ?? null,
                    'pengirim' => $selectedBl->pengirim ?? null,
                    'penerima' => $selectedBl->penerima ?? null,
                    'alamat_pengiriman' => $selectedBl->alamat_pengiriman ?? null,
                    'pelabuhan_tujuan' => $selectedBl->pelabuhan_tujuan ?? null,
                    'nama_barang' => $selectedBl->nama_barang ?? null,
                    'nomor_bl' => $selectedBl->nomor_bl ?? null,
                ];
            }
        }

        // If no_bl is passed, it might be either a container number (nomor_kontainer) or the BL number (nomor_bl) itself.
        if ($request->filled('no_bl') && $selectedKapalName) {
            $rawNoBlInput = $request->filled('no_kontainer') ? $request->no_kontainer : $request->no_bl;

            // Try to find by container number first
            $selectedContainer = Manifest::where('nama_kapal', $selectedKapalName)
                ->where('no_voyage', $noVoyage)
                ->where('nomor_kontainer', $rawNoBlInput)
                ->first(['id', 'nomor_bl', 'nomor_kontainer', 'no_seal', 'tipe_kontainer', 'size_kontainer', 'pengirim', 'penerima', 'alamat_pengiriman', 'pelabuhan_tujuan', 'nama_barang']);

            if ($selectedContainer) {
                $selectedBl = Manifest::where('nama_kapal', $selectedKapalName)
                    ->where('no_voyage', $noVoyage)
                    ->where('nomor_kontainer', $rawNoBlInput)
                    ->first(['id', 'nomor_bl']);
            } else {
                // Fallback: try to find by BL number (nomor_bl)
                $selectedBl = Manifest::where('nama_kapal', $selectedKapalName)
                    ->where('no_voyage', $noVoyage)
                    ->where('nomor_bl', $rawNoBlInput)
                    ->first(['id', 'nomor_bl', 'nomor_kontainer', 'no_seal', 'tipe_kontainer', 'size_kontainer', 'pengirim', 'penerima', 'alamat_pengiriman', 'pelabuhan_tujuan', 'nama_barang']);

                if ($selectedBl) {
                    $selectedContainer = (object) [
                        'id' => $selectedBl->id,
                        'nomor_kontainer' => $selectedBl->nomor_kontainer ?? null,
                        'no_seal' => $selectedBl->no_seal ?? null,
                        'tipe_kontainer' => $selectedBl->tipe_kontainer ?? null,
                        'size_kontainer' => $selectedBl->size_kontainer ?? null,
                        'pengirim' => $selectedBl->pengirim ?? null,
                        'penerima' => $selectedBl->penerima ?? null,
                        'alamat_pengiriman' => $selectedBl->alamat_pengiriman ?? null,
                        'pelabuhan_tujuan' => $selectedBl->pelabuhan_tujuan ?? null,
                        'nama_barang' => $selectedBl->nama_barang ?? null,
                        'nomor_bl' => $selectedBl->nomor_bl ?? null,
                    ];
                }
            }
        }

        $buntutAypList = \App\Models\Mobil::where('jenis', 'like', '%buntut%')
            ->orderBy('no_kir')
            ->orderBy('nomor_polisi')
            ->get(['id', 'nomor_polisi', 'no_kir', 'jenis']);

        $chasisBatamList = \App\Models\MasterChasisBatam::orderBy('kode')->get(['id', 'kode', 'tipe']);

        return view('surat-jalan-bongkaran-batam.create', compact(
            'kapals', 'selectedKapal', 'noVoyage', 'selectedContainer', 'selectedBl', 'karyawanSupirs', 'tujuanKegiatanUtamas', 'masterKegiatans', 'terms', 'kapalId', 'buntutAypList', 'chasisBatamList'
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->merge(['biaya_lolo' => str_replace('.', '', (string) $request->input('biaya_lolo', ''))]);
        try {
            $validatedData = $request->validate([
                'kapal_id' => 'nullable|integer',
                'nama_kapal' => 'nullable|string|max:255',
                'no_voyage' => 'nullable|string|max:255',
                'no_bl' => 'nullable|string|max:255',
                'nomor_surat_jalan' => 'required|string|max:255|unique:surat_jalan_bongkaran_batams',
                'tanggal_surat_jalan' => 'required|date',
                'lanjut_muat' => 'nullable|string|in:ya,tidak',
                'menggunakan_lolo' => 'required|in:ya,tidak,1,0,true,false',
                'tipe_operator_lolo' => 'required_if:menggunakan_lolo,ya|nullable|in:AYP,VENDOR',
                'operator_lolo_karyawan_id' => 'required_if:tipe_operator_lolo,AYP|nullable|exists:karyawans,id',
                'operator_lolo_vendor' => 'required_if:tipe_operator_lolo,VENDOR|nullable|string|max:255',
                'biaya_lolo' => 'nullable|numeric|min:0',
                'nomor_sj_sebelumnya' => 'required_if:lanjut_muat,ya|nullable|string|max:255',
                'term' => 'nullable|string|max:255',
                'ring' => 'nullable|string|max:255',
                'aktifitas' => 'nullable|string',
                'pengirim' => 'nullable|string|max:255',
                'penerima' => 'nullable|string|max:255',
                'jenis_barang' => 'nullable|string|max:1000',
                'tujuan_alamat' => 'nullable|string|max:255',
                'tujuan_pengambilan' => 'nullable|string|max:255',
                'tujuan_pengiriman' => 'nullable|string|max:255',
                'jenis_pengiriman' => 'nullable|string|max:100',
                'tanggal_ambil_barang' => 'nullable|date',
                'supir' => 'nullable|string|max:255',
                'no_plat' => 'nullable|string|max:50',
                'no_kontainer' => 'nullable|string|max:100',
                'manifest_id' => 'nullable|integer|exists:manifests,id',
                'no_seal' => 'nullable|string|max:100',
                'size' => 'nullable|string|max:50',
                'buntut_asal' => 'nullable|string|in:AYP,PB',
                'buntut_plat_kir' => 'nullable|string|max:255',
                'karton' => 'nullable|string|in:ya,tidak',
                'plastik' => 'nullable|string|in:ya,tidak',
                'terpal' => 'nullable|string|in:ya,tidak',
                'rit' => 'nullable|string|in:menggunakan_rit,tidak_menggunakan_rit',
                'uang_jalan_type' => 'nullable|string|in:full,setengah,titip_bon,tidak_ada',
                'uang_jalan_extra' => 'nullable|numeric|min:0',
                'keterangan_uang_jalan' => 'nullable|string',
                'uang_jalan_keterangan' => 'nullable|string',
                'tagihan_ayp' => 'nullable|boolean',
                'tagihan_atb' => 'nullable|boolean',
                'tagihan_pb' => 'nullable|boolean',
                'gudang_tujuan' => 'required|integer|exists:gudangs,id',
                'keterangan' => 'nullable|string',
                'uang_jalan_nominal' => 'nullable|numeric|min:0',
                'f_e' => 'nullable|string|in:Full,Empty',
            ], [
                'menggunakan_lolo.required' => 'Pilihan Menggunakan LOLO wajib diisi (Ya atau Tidak).',
                'menggunakan_lolo.in' => 'Pilihan Menggunakan LOLO harus Ya atau Tidak.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal.',
                    'errors' => $e->errors(),
                ], 422);
            }
            throw $e;
        }

        $buntutAsal = $request->buntut_asal ?? 'AYP';
        if ($buntutAsal === 'AYP') {
            if (! $this->isValidBuntutAyp($request->buntut_plat_kir)) {
                $errorMsg = 'Data tidak ada, silahkan periksa kembali';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $errorMsg,
                        'errors' => ['buntut_plat_kir' => [$errorMsg]],
                    ], 422);
                }

                return back()->withErrors(['buntut_plat_kir' => $errorMsg])->withInput();
            }
        }

        $validatedData['input_by'] = Auth::id();
        $validatedData['lokasi'] = 'batam';
        $validatedData['lanjut_muat'] = ($request->lanjut_muat === 'ya');
        $validatedData['menggunakan_lolo'] = in_array(strtolower((string) $request->menggunakan_lolo), ['ya', '1', 'true'], true);
        if (! $validatedData['menggunakan_lolo']) {
            $validatedData['biaya_lolo'] = null;
            $validatedData['tipe_operator_lolo'] = null;
            $validatedData['operator_lolo_karyawan_id'] = null;
            $validatedData['operator_lolo_vendor'] = null;
        } elseif ($validatedData['tipe_operator_lolo'] === 'AYP') {
            $validatedData['operator_lolo_vendor'] = null;
        } else {
            $validatedData['operator_lolo_karyawan_id'] = null;
        }
        $validatedData['buntut_asal'] = $buntutAsal;
        $validatedData['buntut_plat_kir'] = $request->buntut_plat_kir;

        if (! isset($validatedData['uang_jalan_nominal']) || $validatedData['uang_jalan_nominal'] === null) {
            $validatedData['uang_jalan_nominal'] = 0;
        }

        $validatedData['tanpa_uang_jalan'] = $request->has('tanpa_uang_jalan') ? 1 : 0;

        try {
            DB::beginTransaction();

            $suratJalanBongkaran = SuratJalanBongkaranBatam::create($validatedData);

            // Update StockKontainer gudang if provided
            if ($request->filled('gudang_tujuan') && ! empty($validatedData['no_kontainer'])) {
                $kontainer = \App\Models\StockKontainer::where('nomor_seri_gabungan', $validatedData['no_kontainer'])
                    ->latest()
                    ->first();
                if ($kontainer) {
                    $oldGudangId = $kontainer->gudangs_id;
                    $kontainer->update(['gudangs_id' => $request->gudang_tujuan]);

                    if ($oldGudangId != $request->gudang_tujuan) {
                        $now = now();
                        $userId = Auth::id();
                        $gudang = \App\Models\Gudang::find($request->gudang_tujuan);
                        $gudangName = $gudang ? $gudang->nama_gudang : '-';

                        if ($oldGudangId) {
                            \App\Models\HistoryKontainer::create([
                                'nomor_kontainer' => $validatedData['no_kontainer'],
                                'tipe_kontainer' => 'bongkaran',
                                'jenis_kegiatan' => 'Keluar',
                                'tanggal_kegiatan' => $now,
                                'gudang_id' => $oldGudangId,
                                'keterangan' => 'Pindah ke gudang '.$gudangName.' (SJ Bongkaran Batam: '.$validatedData['nomor_surat_jalan'].')',
                                'created_by' => $userId,
                            ]);
                        }

                        \App\Models\HistoryKontainer::create([
                            'nomor_kontainer' => $validatedData['no_kontainer'],
                            'tipe_kontainer' => 'bongkaran',
                            'jenis_kegiatan' => 'Masuk',
                            'tanggal_kegiatan' => $now,
                            'gudang_id' => $request->gudang_tujuan,
                            'keterangan' => 'Masuk dari SJ Bongkaran Batam: '.$validatedData['nomor_surat_jalan'],
                            'created_by' => $userId,
                        ]);
                    }
                }
            }

            DB::commit();

            $redirectKapal = $request->has('current_filter_kapal') ? $request->current_filter_kapal : $request->nama_kapal;
            $redirectVoyage = $request->has('current_filter_voyage') ? $request->current_filter_voyage : $request->no_voyage;

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Surat Jalan Bongkaran Batam berhasil dibuat.',
                    'redirect' => route('surat-jalan-bongkaran-batam.list', [
                        'nama_kapal' => $redirectKapal,
                        'no_voyage' => $redirectVoyage,
                    ]),
                ]);
            }

            return redirect()->route('surat-jalan-bongkaran-batam.list', [
                'nama_kapal' => $redirectKapal,
                'no_voyage' => $redirectVoyage,
            ])->with('success', 'Surat Jalan Bongkaran Batam berhasil dibuat.');

        } catch (\Exception $e) {
            DB::rollback();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan: '.$e->getMessage(),
                ], 500);
            }

            return back()->withInput()->with('error', 'Terjadi kesalahan: '.$e->getMessage());
        }
    }

    /**
     * Store multiple surat jalan bongkaran batam at once (bulk create).
     */
    public function storeBulk(Request $request)
    {
        $rows = $request->input('rows', []);
        $namaKapal = $request->input('nama_kapal', '');
        $noVoyage = $request->input('no_voyage', '');
        $lokasi = $request->input('lokasi', 'batam');
        $tujuanPengambilan = $request->input('tujuan_pengambilan', '');
        $f_e = $request->input('f_e', 'Full');

        if (empty($rows)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada data yang dikirim.',
            ], 422);
        }

        $successCount = 0;
        $errors = [];
        $failedRows = [];

        // Map valid karyawans (separated by division) and kendaraans to validate and auto-correct bulk data
        $supirMap = [];
        $karyawanSupirs = \App\Models\Karyawan::where('divisi', 'supir')->get(['nama_panggilan', 'nama_lengkap']);
        foreach ($karyawanSupirs as $k) {
            if ($k->nama_panggilan) {
                $supirMap[strtolower(trim($k->nama_panggilan))] = $k->nama_panggilan;
            }
            if ($k->nama_lengkap) {
                $supirMap[strtolower(trim($k->nama_lengkap))] = $k->nama_panggilan ?: $k->nama_lengkap;
            }
        }

        $allKendaraansMap = [];
        foreach (\App\Models\Mobil::all(['nomor_polisi']) as $m) {
            if ($m->nomor_polisi) {
                $allKendaraansMap[strtolower(trim(str_replace(' ', '', $m->nomor_polisi)))] = $m->nomor_polisi;
            }
        }

        try {
            DB::beginTransaction();

            foreach ($rows as $index => $row) {
                $rowNumber = $index + 1;
                $nomorSuratJalan = trim($row['nomor_surat_jalan'] ?? '');

                if (empty($nomorSuratJalan)) {
                    $errors[] = "Baris {$rowNumber}: Nomor Surat Jalan wajib diisi.";
                    $failedRows[] = $row['_original_line'] ?? '';

                    continue;
                }

                $rowVoyage = trim($row['no_voyage'] ?? $noVoyage);
                if (empty($rowVoyage)) {
                    $errors[] = "Baris {$rowNumber}: Nomor Voyage wajib diisi.";
                    $failedRows[] = $row['_original_line'] ?? '';

                    continue;
                }

                // Manual alias mapping for old invalid data
                $aliasSupir = [
                    'taufik' => 'TAUFIK H',
                    'andrisyah' => 'ANDRIYANSYAH',
                ];

                // Check Supir in Master Karyawan (divisi supir)
                if (! empty($row['supir'])) {
                    $supirKey = strtolower(trim($row['supir']));

                    if (isset($aliasSupir[$supirKey])) {
                        $supirKey = strtolower(trim($aliasSupir[$supirKey]));
                    }

                    if (isset($supirMap[$supirKey])) {
                        $row['supir'] = $supirMap[$supirKey];
                    } else {
                        $errors[] = "Baris {$rowNumber}: Supir '{$row['supir']}' tidak terdaftar di Master Karyawan dengan divisi Supir.";
                    }
                }

                // Check No Plat in Master Kendaraan and auto-correct formatting
                if (! empty($row['no_plat'])) {
                    $platClean = strtolower(trim(str_replace(' ', '', $row['no_plat'])));
                    if (isset($allKendaraansMap[$platClean])) {
                        $row['no_plat'] = $allKendaraansMap[$platClean];
                    } else {
                        $errors[] = "Baris {$rowNumber}: No Plat '{$row['no_plat']}' tidak terdaftar di Master Kendaraan.";
                    }
                }

                // Process Sumber Buntut & PLAT/KIR
                $rawBuntutAsal = strtoupper(trim($row['buntut_asal'] ?? ''));
                $buntutAsal = in_array($rawBuntutAsal, ['PB', 'AYP']) ? $rawBuntutAsal : 'AYP';

                $buntutPlatKirAyp = trim($row['buntut_plat_kir_ayp'] ?? '');
                $buntutPlatKirPb = trim($row['buntut_plat_kir_pb'] ?? '');

                if ($buntutAsal === 'PB') {
                    $buntutPlatKir = $buntutPlatKirPb !== '' ? $buntutPlatKirPb : $buntutPlatKirAyp;
                    // Buntut PB tidak memiliki master, otomatis berhasil
                } else {
                    $buntutPlatKir = $buntutPlatKirAyp !== '' ? $buntutPlatKirAyp : $buntutPlatKirPb;
                    // Buntut AYP wajib ada di master jika diisi
                    if (! empty($buntutPlatKir) && ! $this->isValidBuntutAyp($buntutPlatKir)) {
                        $errors[] = "Baris {$rowNumber}: Data PLAT / KIR Buntut AYP '{$buntutPlatKir}' tidak ada di master, silahkan periksa kembali.";
                    }
                }

                // Check Menggunakan LOLO
                $rawLolo = strtolower(trim($row['menggunakan_lolo'] ?? ''));
                if ($rawLolo === '') {
                    $errors[] = "Baris {$rowNumber}: Kolom Menggunakan LOLO wajib diisi ('Ya' atau 'Tidak').";
                } elseif (! in_array($rawLolo, ['ya', 'tidak', '1', '0', 'true', 'false'], true)) {
                    $errors[] = "Baris {$rowNumber}: Kolom Menggunakan LOLO bernilai '{$row['menggunakan_lolo']}'. Harus 'Ya' atau 'Tidak'.";
                }

                // If there are errors in this row regarding karyawan/kendaraan, skip to next row
                if (! empty($errors)) {
                    // Check if current row caused errors by matching row number prefix
                    $rowHasError = false;
                    foreach ($errors as $err) {
                        if (str_starts_with($err, "Baris {$rowNumber}:")) {
                            $rowHasError = true;
                            break;
                        }
                    }
                    if ($rowHasError) {
                        $failedRows[] = $row['_original_line'] ?? '';

                        continue;
                    }
                }

                // Check uniqueness
                if (SuratJalanBongkaranBatam::where('nomor_surat_jalan', $nomorSuratJalan)->exists()) {
                    $errors[] = "Baris {$rowNumber}: Nomor Surat Jalan '{$nomorSuratJalan}' sudah ada di database.";
                    $failedRows[] = $row['_original_line'] ?? '';

                    continue;
                }

                try {
                    $noKontainerOrBl = trim($row['no_kontainer'] ?? '');

                    // Find matching manifest
                    $manifest = null;
                    if (! empty($noKontainerOrBl)) {
                        $query = Manifest::query();
                        if (! empty($namaKapal)) {
                            // Normalize name search
                            $kapalClean = strtolower(str_replace('.', '', $namaKapal));
                            $query->where(function ($q) use ($namaKapal, $kapalClean) {
                                $q->where('nama_kapal', $namaKapal)
                                    ->orWhereRaw("LOWER(REPLACE(nama_kapal, '.', '')) like ?", ["%{$kapalClean}%"]);
                            });
                        }
                        if (! empty($rowVoyage)) {
                            $query->where('no_voyage', $rowVoyage);
                        }

                        $query->where(function ($q) use ($noKontainerOrBl) {
                            if (preg_match('/([A-Z]{4}\d{7})/i', $noKontainerOrBl, $matches)) {
                                $containerPart = strtoupper($matches[1]);
                                $q->where('nomor_kontainer', 'LIKE', '%'.$containerPart.'%');
                            } else {
                                $q->where('nomor_kontainer', 'LIKE', '%'.$noKontainerOrBl.'%')
                                    ->orWhere('nomor_bl', 'LIKE', '%'.$noKontainerOrBl.'%');
                            }
                        });

                        $manifests = $query->get();
                        if ($manifests->count() > 1 && strpos($noKontainerOrBl, '/') !== false) {
                            $parts = explode('/', $noKontainerOrBl);
                            $suffix = trim(end($parts));
                            $exactBl = $manifests->first(fn ($m) => strtolower(trim($m->nomor_bl)) === strtolower($suffix));
                            $manifest = $exactBl ?: $manifests->first();
                        } else {
                            $manifest = $manifests->first();
                        }
                    }

                    if (empty($manifest)) {
                        $containerName = empty($noKontainerOrBl) ? 'kosong' : $noKontainerOrBl;

                        // Suggest available voyages for this container
                        $voyageSuggestion = '';
                        if (! empty($noKontainerOrBl)) {
                            $availableVoyages = \App\Models\Manifest::where('nomor_kontainer', 'LIKE', '%'.$noKontainerOrBl.'%')
                                ->orWhere('nomor_bl', 'LIKE', '%'.$noKontainerOrBl.'%')
                                ->pluck('no_voyage')
                                ->unique()
                                ->filter()
                                ->implode(', ');

                            if ($availableVoyages) {
                                $voyageSuggestion = " (Tersedia di voyage: {$availableVoyages})";
                            }
                        }

                        $errors[] = "Baris {$rowNumber}: Nomor Kontainer/BL '{$containerName}' tidak ditemukan pada kapal {$namaKapal} dan voyage {$rowVoyage}.{$voyageSuggestion}";
                        $failedRows[] = $row['_original_line'] ?? '';

                        continue;
                    }

                    // If manifest is found, autofill missing fields
                    $finalNoKontainer = $manifest ? $manifest->nomor_kontainer : $noKontainerOrBl;
                    $finalNoSeal = $manifest ? $manifest->no_seal : null;
                    $finalSize = $manifest ? $manifest->size_kontainer : null;
                    $finalNoBl = $manifest ? $manifest->nomor_bl : null;
                    $finalPengirim = $manifest ? $manifest->pengirim : null;
                    $finalPenerima = $manifest ? $manifest->penerima : null;
                    $finalJenisBarang = $manifest ? $manifest->nama_barang : null;
                    $finalTujuanAlamat = $manifest ? $manifest->alamat_pengiriman : null;
                    $finalTerm = $manifest ? $manifest->term : null;
                    $finalJenisPengiriman = $manifest ? $manifest->tipe_kontainer : null;
                    $manifestId = $manifest ? $manifest->id : null;

                    // Calculate Uang Jalan
                    $uangJalanNominal = 0;
                    $finalRing = null;

                    $rowLokasi = strtolower(trim($row['lokasi'] ?? '')) ?: $lokasi;
                    if (! in_array($rowLokasi, ['batam', 'jakarta'])) {
                        $rowLokasi = $lokasi;
                    }
                    $rowTujuan = trim($row['tujuan_pengiriman'] ?? ($row['tujuan_pengambilan'] ?? '')) ?: $tujuanPengambilan;
                    $rowFE = trim($row['f_e'] ?? '') ?: $f_e;

                    if (! empty($rowTujuan)) {
                        if ($rowLokasi === 'batam') {
                            // Parse requested expedisi/ring if provided in format "Lokasi (Ring X - EXPEDISI)" or "Lokasi (EXPEDISI)"
                            $requestedExpedisi = null;
                            $requestedRing = null;
                            $searchTujuan = trim($rowTujuan);
                            if (preg_match('/^(.*?)\s*\((?:Ring\s+(\d+)\s*-\s*)?([A-Za-z0-9]+)\)$/i', $searchTujuan, $matches)) {
                                $searchTujuan = trim($matches[1]);
                                $requestedRing = ! empty($matches[2]) ? trim($matches[2]) : null;
                                $requestedExpedisi = strtoupper(trim($matches[3]));
                            }

                            // Find Pricelist Uang Jalan Batam
                            $pricelistItems = \App\Models\PricelistUangJalanBatam::activeBbm()->get();
                            $matchedItem = null;
                            foreach ($pricelistItems as $item) {
                                if (! $item->wilayah) {
                                    continue;
                                }

                                // Skip if user explicitly provided expedisi/ring but it doesn't match
                                if ($requestedExpedisi && strtoupper($item->expedisi) !== $requestedExpedisi) {
                                    continue;
                                }
                                if ($requestedRing && (string) $item->ring !== $requestedRing) {
                                    continue;
                                }

                                $originalSubWilayahs = array_map('trim', explode(',', $item->wilayah));
                                $lowerSubWilayahs = array_map('strtolower', $originalSubWilayahs);

                                $idx = array_search(strtolower($searchTujuan), $lowerSubWilayahs);
                                if ($idx !== false) {
                                    $matchedItem = $item;
                                    // Use the exact case from database so UI dropdowns match perfectly
                                    $rowTujuan = $originalSubWilayahs[$idx];
                                    break;
                                }
                            }

                            if ($matchedItem) {
                                $finalRing = (string) $matchedItem->ring;
                                // Determine size (default to 20 if empty)
                                $is20ft = true;
                                if (! empty($finalSize)) {
                                    $normSize = strtolower(str_replace(' ', '', $finalSize));
                                    if (strpos($normSize, '40') !== false) {
                                        $is20ft = false;
                                    }
                                }
                                $isFull = (strtolower($rowFE) === 'full' || strtolower($rowFE) === 'f');

                                if ($is20ft) {
                                    $uangJalanNominal = $isFull ? ($matchedItem->tarif_20ft_full ?? 0) : ($matchedItem->tarif_20ft_empty ?? 0);
                                } else {
                                    $uangJalanNominal = $isFull ? ($matchedItem->tarif_40ft_full ?? 0) : ($matchedItem->tarif_40ft_empty ?? 0);
                                }
                            }
                        } else {
                            // Jakarta location
                            $tujuanUtama = \App\Models\TujuanKegiatanUtama::where('ke', $rowTujuan)->first();
                            if ($tujuanUtama) {
                                $is20ft = true;
                                if (! empty($finalSize)) {
                                    $normSize = strtolower(str_replace(' ', '', $finalSize));
                                    if (strpos($normSize, '40') !== false) {
                                        $is20ft = false;
                                    }
                                }
                                if ($is20ft) {
                                    $uangJalanNominal = $tujuanUtama->uang_jalan_20ft ?? 0;
                                } else {
                                    $uangJalanNominal = $tujuanUtama->uang_jalan_40ft ?? 0;
                                }
                            }
                        }
                    }

                    SuratJalanBongkaranBatam::create([
                        'nomor_surat_jalan' => $nomorSuratJalan,
                        'tanggal_surat_jalan' => ! empty($row['tanggal_surat_jalan']) ? $row['tanggal_surat_jalan'] : now()->toDateString(),
                        'no_kontainer' => $finalNoKontainer,
                        'no_seal' => $finalNoSeal,
                        'size' => $finalSize,
                        'no_bl' => $finalNoBl,
                        'supir' => $row['supir'] ?? null,
                        'no_plat' => $row['no_plat'] ?? null,
                        'buntut_asal' => $buntutAsal,
                        'buntut_plat_kir' => $buntutPlatKir ?: null,
                        'pengirim' => $finalPengirim,
                        'penerima' => $finalPenerima,
                        'jenis_barang' => $finalJenisBarang,
                        'tujuan_alamat' => $finalTujuanAlamat,
                        'tujuan_pengambilan' => $rowTujuan,
                        'tujuan_pengiriman' => $rowTujuan,
                        'uang_jalan_nominal' => $uangJalanNominal,
                        'f_e' => $rowLokasi === 'batam' ? $rowFE : null,
                        'ring' => $finalRing,
                        'term' => $finalTerm,
                        'aktifitas' => $row['aktifitas'] ?? null,
                        'jenis_pengiriman' => $finalJenisPengiriman,
                        'manifest_id' => $manifestId,
                        'nama_kapal' => $namaKapal,
                        'no_voyage' => $rowVoyage,
                        'lokasi' => $rowLokasi,
                        'menggunakan_lolo' => in_array(strtolower((string) ($row['menggunakan_lolo'] ?? '')), ['ya', '1', 'true'], true),
                        'input_by' => Auth::id(),
                    ]);
                    $successCount++;
                } catch (\Exception $e) {
                    $errors[] = "Baris {$rowNumber}: ".$e->getMessage();
                    $failedRows[] = $row['_original_line'] ?? '';
                }
            }

            // Always commit to save the successful ones
            DB::commit();

            return response()->json([
                'success' => empty($errors),
                'message' => empty($errors)
                    ? "{$successCount} surat jalan berhasil dibuat."
                    : "Proses selesai sebagian. {$successCount} berhasil disimpan, namun terdapat ".count($errors).' error yang harus diperbaiki.',
                'success_count' => $successCount,
                'error_count' => count($errors),
                'errors' => $errors,
                'failed_rows' => $failedRows,
                'redirect' => route('surat-jalan-bongkaran-batam.list', [
                    'nama_kapal' => $namaKapal,
                    'no_voyage' => $noVoyage,
                ]),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(SuratJalanBongkaranBatam $suratJalanBongkaran)
    {
        $suratJalanBongkaran->load(['inputBy', 'bl']);

        return view('surat-jalan-bongkaran-batam.show', compact('suratJalanBongkaran'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(SuratJalanBongkaranBatam $suratJalanBongkaran)
    {
        $kapals = MasterKapal::orderBy('nama_kapal')->get();
        $terms = \App\Models\Term::orderBy('kode')->get();
        $masterKegiatans = MasterKegiatan::where('type', 'kegiatan surat jalan')->where('status', 'aktif')->orderBy('nama_kegiatan')->get();
        $tujuanKegiatanUtamas = TujuanKegiatanUtama::orderBy('ke')->get();

        $karyawanSupirs = \App\Models\Karyawan::where('divisi', 'supir')
            ->whereNull('tanggal_berhenti')
            ->whereIn('cabang', ['BTM', 'BATAM'])
            ->orderBy('nama_panggilan')
            ->get(['id', 'nama_panggilan', 'nama_lengkap', 'plat']);

        $pricelistUangJalanBatams = \App\Models\PricelistUangJalanBatam::activeBbm()->orderBy('expedisi')->orderBy('ring')->get();
        $gudangs = \App\Models\Gudang::orderBy('nama_gudang')->get();

        $buntutAypList = \App\Models\Mobil::where('jenis', 'like', '%buntut%')
            ->orderBy('no_kir')
            ->orderBy('nomor_polisi')
            ->get(['id', 'nomor_polisi', 'no_kir', 'jenis']);

        $chasisBatamList = \App\Models\MasterChasisBatam::orderBy('kode')->get(['id', 'kode', 'tipe']);

        $selectedGudangId = null;
        if (! empty($suratJalanBongkaran->no_kontainer)) {
            $kontainer = \App\Models\StockKontainer::where('nomor_seri_gabungan', $suratJalanBongkaran->no_kontainer)
                ->latest()
                ->first();
            if ($kontainer) {
                $selectedGudangId = $kontainer->gudangs_id;
            }
        }

        return view('surat-jalan-bongkaran-batam.edit', compact(
            'suratJalanBongkaran',
            'kapals',
            'terms',
            'masterKegiatans',
            'tujuanKegiatanUtamas',
            'karyawanSupirs',
            'gudangs',
            'selectedGudangId',
            'pricelistUangJalanBatams',
            'buntutAypList',
            'chasisBatamList'
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, SuratJalanBongkaranBatam $suratJalanBongkaran)
    {
        $request->merge(['biaya_lolo' => str_replace('.', '', (string) $request->input('biaya_lolo', ''))]);
        try {
            $validatedData = $request->validate([
                'kapal_id' => 'nullable|integer',
                'nama_kapal' => 'nullable|string|max:255',
                'no_voyage' => 'nullable|string|max:255',
                'no_bl' => 'nullable|string|max:255',
                'nomor_surat_jalan' => 'required|string|max:255|unique:surat_jalan_bongkaran_batams,nomor_surat_jalan,'.$suratJalanBongkaran->id,
                'tanggal_surat_jalan' => 'required|date',
                'lanjut_muat' => 'nullable|string|in:ya,tidak',
                'menggunakan_lolo' => 'required|in:ya,tidak,1,0,true,false',
                'tipe_operator_lolo' => 'required_if:menggunakan_lolo,ya|nullable|in:AYP,VENDOR',
                'operator_lolo_karyawan_id' => 'required_if:tipe_operator_lolo,AYP|nullable|exists:karyawans,id',
                'operator_lolo_vendor' => 'required_if:tipe_operator_lolo,VENDOR|nullable|string|max:255',
                'biaya_lolo' => 'nullable|numeric|min:0',
                'nomor_sj_sebelumnya' => 'required_if:lanjut_muat,ya|nullable|string|max:255',
                'term' => 'nullable|string|max:255',
                'ring' => 'nullable|string|max:255',
                'aktifitas' => 'nullable|string',
                'pengirim' => 'nullable|string|max:255',
                'penerima' => 'nullable|string|max:255',
                'jenis_barang' => 'nullable|string|max:1000',
                'tujuan_alamat' => 'nullable|string|max:255',
                'tujuan_pengambilan' => 'nullable|string|max:255',
                'tujuan_pengiriman' => 'nullable|string|max:255',
                'jenis_pengiriman' => 'nullable|string|max:100',
                'tanggal_ambil_barang' => 'nullable|date',
                'supir' => 'nullable|string|max:255',
                'no_plat' => 'nullable|string|max:50',
                'no_kontainer' => 'nullable|string|max:100',
                'no_seal' => 'nullable|string|max:100',
                'size' => 'nullable|string|max:50',
                'buntut_asal' => 'nullable|string|in:AYP,PB',
                'buntut_plat_kir' => 'nullable|string|max:255',
                'karton' => 'nullable|string|in:ya,tidak',
                'plastik' => 'nullable|string|in:ya,tidak',
                'terpal' => 'nullable|string|in:ya,tidak',
                'rit' => 'nullable|string|in:menggunakan_rit,tidak_menggunakan_rit',
                'uang_jalan_type' => 'nullable|string|in:full,setengah,titip_bon,tidak_ada',
                'uang_jalan_extra' => 'nullable|numeric|min:0',
                'keterangan_uang_jalan' => 'nullable|string',
                'uang_jalan_keterangan' => 'nullable|string',
                'tagihan_ayp' => 'nullable|boolean',
                'tagihan_atb' => 'nullable|boolean',
                'tagihan_pb' => 'nullable|boolean',
                'gudang_tujuan' => 'required|integer|exists:gudangs,id',
                'keterangan' => 'nullable|string',
                'uang_jalan_nominal' => 'nullable|numeric|min:0',
                'f_e' => 'nullable|string|in:Full,Empty',
            ], [
                'menggunakan_lolo.required' => 'Pilihan Menggunakan LOLO wajib diisi (Ya atau Tidak).',
                'menggunakan_lolo.in' => 'Pilihan Menggunakan LOLO harus Ya atau Tidak.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal.',
                    'errors' => $e->errors(),
                ], 422);
            }

            return back()->withErrors($e->errors())->withInput();
        }

        $buntutAsal = $request->buntut_asal ?? 'AYP';
        if ($buntutAsal === 'AYP') {
            if (! $this->isValidBuntutAyp($request->buntut_plat_kir)) {
                $errorMsg = 'Data tidak ada, silahkan periksa kembali';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $errorMsg,
                        'errors' => ['buntut_plat_kir' => [$errorMsg]],
                    ], 422);
                }

                return back()->withErrors(['buntut_plat_kir' => $errorMsg])->withInput();
            }
        }

        try {
            $validatedData['lanjut_muat'] = ($request->lanjut_muat === 'ya');
            $validatedData['menggunakan_lolo'] = in_array(strtolower((string) $request->menggunakan_lolo), ['ya', '1', 'true'], true);
            if (! $validatedData['menggunakan_lolo']) {
                $validatedData['biaya_lolo'] = null;
                $validatedData['tipe_operator_lolo'] = null;
                $validatedData['operator_lolo_karyawan_id'] = null;
                $validatedData['operator_lolo_vendor'] = null;
            } elseif ($validatedData['tipe_operator_lolo'] === 'AYP') {
                $validatedData['operator_lolo_vendor'] = null;
            } else {
                $validatedData['operator_lolo_karyawan_id'] = null;
            }
            $validatedData['buntut_asal'] = $buntutAsal;
            $validatedData['buntut_plat_kir'] = $request->buntut_plat_kir;

            if (! isset($validatedData['uang_jalan_nominal']) || $validatedData['uang_jalan_nominal'] === null) {
                $validatedData['uang_jalan_nominal'] = 0;
            }

            $validatedData['tanpa_uang_jalan'] = $request->has('tanpa_uang_jalan') ? 1 : 0;

            DB::beginTransaction();

            $suratJalanBongkaran->update($validatedData);

            // Update StockKontainer gudang if provided
            if ($request->filled('gudang_tujuan') && ! empty($validatedData['no_kontainer'])) {
                $kontainer = \App\Models\StockKontainer::where('nomor_seri_gabungan', $validatedData['no_kontainer'])
                    ->latest()
                    ->first();
                if ($kontainer) {
                    $oldGudangId = $kontainer->gudangs_id;
                    $kontainer->update(['gudangs_id' => $request->gudang_tujuan]);

                    if ($oldGudangId != $request->gudang_tujuan) {
                        $now = now();
                        $userId = Auth::id();
                        $gudang = \App\Models\Gudang::find($request->gudang_tujuan);
                        $gudangName = $gudang ? $gudang->nama_gudang : '-';

                        if ($oldGudangId) {
                            \App\Models\HistoryKontainer::create([
                                'nomor_kontainer' => $validatedData['no_kontainer'],
                                'tipe_kontainer' => 'bongkaran',
                                'jenis_kegiatan' => 'Keluar',
                                'tanggal_kegiatan' => $now,
                                'gudang_id' => $oldGudangId,
                                'keterangan' => 'Pindah ke gudang '.$gudangName.' (Edit SJ Bongkaran Batam: '.$validatedData['nomor_surat_jalan'].')',
                                'created_by' => $userId,
                            ]);
                        }

                        \App\Models\HistoryKontainer::create([
                            'nomor_kontainer' => $validatedData['no_kontainer'],
                            'tipe_kontainer' => 'bongkaran',
                            'jenis_kegiatan' => 'Masuk',
                            'tanggal_kegiatan' => $now,
                            'gudang_id' => $request->gudang_tujuan,
                            'keterangan' => 'Masuk dari Edit SJ Bongkaran Batam: '.$validatedData['nomor_surat_jalan'],
                            'created_by' => $userId,
                        ]);
                    }
                }
            }

            DB::commit();

            $redirectKapal = $request->has('current_filter_kapal') ? $request->current_filter_kapal : $request->nama_kapal;
            $redirectVoyage = $request->has('current_filter_voyage') ? $request->current_filter_voyage : $request->no_voyage;

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Surat Jalan Bongkaran Batam berhasil diperbarui.',
                    'redirect' => route('surat-jalan-bongkaran-batam.list', [
                        'nama_kapal' => $redirectKapal,
                        'no_voyage' => $redirectVoyage,
                    ]),
                ]);
            }

            return redirect()->route('surat-jalan-bongkaran-batam.list', [
                'nama_kapal' => $redirectKapal,
                'no_voyage' => $redirectVoyage,
            ])->with('success', 'Surat Jalan Bongkaran Batam berhasil diperbarui.');

        } catch (\Exception $e) {
            DB::rollback();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan: '.$e->getMessage(),
                ], 500);
            }

            return back()->withInput()->with('error', 'Terjadi kesalahan: '.$e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SuratJalanBongkaranBatam $suratJalanBongkaran)
    {
        try {
            DB::beginTransaction();

            $suratJalanBongkaran->delete();

            DB::commit();

            return redirect()->route('surat-jalan-bongkaran-batam.list')
                ->with('success', 'Surat Jalan Bongkaran Batam berhasil dihapus.');

        } catch (\Exception $e) {
            DB::rollback();

            return back()->with('error', 'Terjadi kesalahan: '.$e->getMessage());
        }
    }

    public function print(SuratJalanBongkaranBatam $suratJalanBongkaran)
    {
        $suratJalanBongkaran->load(['inputBy', 'bl']);

        $pageNumber = 1;
        $totalPages = 1;

        if ($suratJalanBongkaran->bl_id) {
            $suratJalansForSameBl = SuratJalanBongkaranBatam::where('bl_id', $suratJalanBongkaran->bl_id)
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            $totalPages = $suratJalansForSameBl->count();

            foreach ($suratJalansForSameBl as $index => $sj) {
                if ($sj->id == $suratJalanBongkaran->id) {
                    $pageNumber = $index + 1;
                    break;
                }
            }
        }

        return view('surat-jalan-bongkaran-batam.print', compact('suratJalanBongkaran', 'pageNumber', 'totalPages'));
    }

    public function printFromBl($bl)
    {
        $manifest = Manifest::findOrFail($bl);

        $printData = new \stdClass;
        $printData->tanggal_berangkat = $manifest->tanggal_berangkat ?? now()->format('Y-m-d');
        $printData->tanggal_surat_jalan = now()->format('Y-m-d');

        $printData->no_voyage = $manifest->no_voyage ?? '';
        $printData->nama_kapal = $manifest->nama_kapal ?? '';
        $printData->no_plat = '';
        $printData->no_bl = $manifest->nomor_bl ?? '';
        $printData->no_kontainer = $manifest->nomor_kontainer ?? '';
        $printData->jenis_pengiriman = 'IMPORT';
        $printData->jenis_barang = $manifest->nama_barang ?? '';
        $printData->penerima = $manifest->penerima ?? '';
        $printData->tujuan_pengambilan = '';
        $printData->no_seal = $manifest->no_seal ?? '';
        $printData->pelabuhan_tujuan = $manifest->pelabuhan_tujuan ?? $manifest->pelabuhan_bongkar ?? '';
        $printData->tujuan_pengiriman = $manifest->pelabuhan_tujuan ?? $manifest->pelabuhan_bongkar ?? '';
        $printData->size_kontainer = $manifest->size_kontainer ?? '';
        $printData->tipe_kontainer = $manifest->tipe_kontainer ?? 'FCL';
        $printData->kuantitas = $manifest->kuantitas ?? '';
        $printData->satuan = $manifest->satuan ?? '';
        $printData->nomor_urut = $manifest->nomor_urut ?? '';

        $printData->bl = $manifest;
        $printData->kapal = null;

        return view('surat-jalan-bongkaran-batam.print-from-bl', compact('printData'));
    }

    public function printBa($bl)
    {
        $manifest = Manifest::findOrFail($bl);

        $baData = new \stdClass;
        $baData->id = $manifest->id;
        $baData->nomor_ba = 'BA/'.date('Y/m/d').'/'.str_pad($manifest->id, 4, '0', STR_PAD_LEFT);
        $baData->tanggal_ba = $manifest->tanggal_berangkat ? $manifest->tanggal_berangkat->format('Y-m-d') : now()->format('Y-m-d');
        $baData->manifest = $manifest;

        return view('surat-jalan-bongkaran-batam.print-ba', compact('baData'));
    }

    public function downloadPdf(SuratJalanBongkaranBatam $suratJalanBongkaran)
    {
        $suratJalanBongkaran->load(['inputBy', 'bl']);

        $pageNumber = 1;
        $totalPages = 1;

        if ($suratJalanBongkaran->bl_id) {
            $suratJalansForSameBl = SuratJalanBongkaranBatam::where('bl_id', $suratJalanBongkaran->bl_id)
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->get();
            $totalPages = $suratJalansForSameBl->count();
            foreach ($suratJalansForSameBl as $index => $sj) {
                if ($sj->id == $suratJalanBongkaran->id) {
                    $pageNumber = $index + 1;
                    break;
                }
            }
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('surat-jalan-bongkaran-batam.print', compact('suratJalanBongkaran', 'pageNumber', 'totalPages'));
        $pdf->setPaper([0, 0, 609.4488, 396.8504], 'portrait');

        return $pdf->download('Surat_Jalan_Bongkaran_'.$suratJalanBongkaran->nomor_surat_jalan.'.pdf');
    }

    public function getSuratJalanById($id)
    {
        try {
            $suratJalan = SuratJalanBongkaranBatam::with('manifest')->find($id);
            if (! $suratJalan) {
                return response()->json(['error' => 'Surat Jalan not found'], 404);
            }

            // Fetch gudang_tujuan from StockKontainer
            $gudangTujuanId = '';
            if (! empty($suratJalan->no_kontainer)) {
                $kontainer = \App\Models\StockKontainer::where('nomor_seri_gabungan', $suratJalan->no_kontainer)
                    ->latest()
                    ->first();
                if ($kontainer) {
                    $gudangTujuanId = $kontainer->gudangs_id ?? '';
                }
            }

            return response()->json([
                'id' => $suratJalan->id,
                'bl_id' => $suratJalan->bl_id,
                'nama_kapal' => $suratJalan->nama_kapal ?? '',
                'no_voyage' => $suratJalan->no_voyage ?? '',
                'nomor_surat_jalan' => $suratJalan->nomor_surat_jalan,
                'tanggal_surat_jalan' => $suratJalan->tanggal_surat_jalan && is_object($suratJalan->tanggal_surat_jalan) ? $suratJalan->tanggal_surat_jalan->format('Y-m-d') : $suratJalan->tanggal_surat_jalan,
                'term' => $suratJalan->term ?? '',
                'ring' => $suratJalan->ring ?? '',
                'aktifitas' => $suratJalan->aktifitas ?? '',
                'pengirim' => $suratJalan->pengirim ?? '',
                'penerima' => $suratJalan->penerima ?? '',
                'jenis_barang' => $suratJalan->jenis_barang ?? '',
                'nama_barang_manifest' => ($suratJalan->manifest ? $suratJalan->manifest->nama_barang : ''),
                'tujuan_alamat' => $suratJalan->tujuan_alamat ?? '',
                'tujuan_pengambilan' => $suratJalan->tujuan_pengambilan ?? '',
                'tujuan_pengiriman' => $suratJalan->tujuan_pengiriman ?? '',
                'gudang_tujuan' => $gudangTujuanId,
                'jenis_pengiriman' => $suratJalan->jenis_pengiriman ?? '',
                'tanggal_ambil_barang' => $suratJalan->tanggal_ambil_barang && is_object($suratJalan->tanggal_ambil_barang) ? $suratJalan->tanggal_ambil_barang->format('Y-m-d') : $suratJalan->tanggal_ambil_barang,
                'supir' => $suratJalan->supir ?? '',
                'no_plat' => $suratJalan->no_plat ?? '',
                'kenek' => $suratJalan->kenek ?? '',
                'krani' => $suratJalan->krani ?? '',
                'no_kontainer' => $suratJalan->no_kontainer ?? '',
                'no_seal' => $suratJalan->no_seal ?? '',
                'no_bl' => $suratJalan->no_bl ?? '',
                'size' => $suratJalan->size ?? '',
                'buntut_asal' => $suratJalan->buntut_asal ?? 'AYP',
                'buntut_plat_kir' => $suratJalan->buntut_plat_kir ?? '',
                'karton' => $suratJalan->karton ?? 'tidak',
                'plastik' => $suratJalan->plastik ?? 'tidak',
                'terpal' => $suratJalan->terpal ?? 'tidak',
                'rit' => $suratJalan->rit ?? 'menggunakan_rit',
                'uang_jalan_type' => $suratJalan->uang_jalan_type ?? 'full',
                'uang_jalan_nominal' => $suratJalan->uang_jalan_nominal ?? 0,
                'tanpa_uang_jalan' => $suratJalan->tanpa_uang_jalan ?? 0,
                'lokasi' => $suratJalan->lokasi ?? '',
                'f_e' => $suratJalan->f_e ?? 'Full',
                'menggunakan_lolo' => $suratJalan->menggunakan_lolo ? 1 : 0,
                'tipe_operator_lolo' => $suratJalan->tipe_operator_lolo,
                'operator_lolo_karyawan_id' => $suratJalan->operator_lolo_karyawan_id,
                'operator_lolo_vendor' => $suratJalan->operator_lolo_vendor,
                'biaya_lolo' => $suratJalan->biaya_lolo,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to fetch Surat Jalan data'], 500);
        }
    }

    public function getManifestById($id)
    {
        try {
            $manifest = Manifest::find($id);
            if (! $manifest) {
                return response()->json(['error' => 'Manifest not found'], 404);
            }

            return response()->json([
                'id' => $manifest->id,
                'nomor_bl' => $manifest->nomor_bl,
                'nomor_manifest' => $manifest->nomor_manifest,
                'nama_kapal' => $manifest->nama_kapal,
                'no_voyage' => $manifest->no_voyage,
                'nomor_kontainer' => $manifest->nomor_kontainer,
                'no_seal' => $manifest->no_seal,
                'tipe_kontainer' => $manifest->tipe_kontainer ?? '',
                'size_kontainer' => $manifest->size_kontainer,
                'nama_barang' => $manifest->nama_barang,
                'tonnage' => $manifest->tonnage ?? '',
                'volume' => $manifest->volume ?? '',
                'status_bongkar' => $manifest->status_bongkar ?? '',
                'term' => $manifest->term ?? '',
                'term_nama' => \App\Models\Term::where('kode', $manifest->term)->value('nama_status') ?? '',
                'pengirim' => $manifest->pengirim ?? '',
                'penerima' => $manifest->penerima ?? '',
                'alamat_pengiriman' => $manifest->alamat_pengiriman ?? '',
                'pelabuhan_tujuan' => $manifest->pelabuhan_tujuan ?? '',
                'jenis_pengiriman' => $manifest->jenis_pengiriman ?? '',
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to fetch Manifest data'], 500);
        }
    }

    /**
     * Validasi apakah data PLAT/KIR Buntut AYP terdaftar di master
     */
    private function isValidBuntutAyp(?string $val): bool
    {
        if (empty($val)) {
            return false;
        }

        $val = trim($val);

        // 1. Cek MasterChasisBatam
        if (\App\Models\MasterChasisBatam::where('kode', $val)->exists()) {
            return true;
        }

        // 2. Cek Mobil berjenis buntut
        $buntutMobils = \App\Models\Mobil::where('jenis', 'like', '%buntut%')->get(['nomor_polisi', 'no_kir']);
        foreach ($buntutMobils as $b) {
            $plat = trim($b->nomor_polisi ?? '');
            $kir = trim($b->no_kir ?? '');
            $formattedVal = ($plat && $plat !== '-' && $plat !== '0' && $kir && $kir !== '-')
                ? "$plat / $kir"
                : ($plat && $plat !== '-' && $plat !== '0' ? $plat : $kir);

            if (strcasecmp($val, $formattedVal) === 0 ||
                ($plat && strcasecmp($val, $plat) === 0) ||
                ($kir && strcasecmp($val, $kir) === 0)) {
                return true;
            }
        }

        return false;
    }
}

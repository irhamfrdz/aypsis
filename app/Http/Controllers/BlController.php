<?php

namespace App\Http\Controllers;

use App\Models\Bl;
use App\Models\Kontainer;
use App\Models\MasterKapal;
use App\Models\Prospek;
use App\Models\StockKontainer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class BlController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a listing of BL records.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Log filter parameters untuk debugging
        \Log::info('BL Index Filter Parameters:', [
            'nama_kapal' => $request->get('nama_kapal'),
            'no_voyage' => $request->get('no_voyage'),
            'kapal' => $request->get('kapal'),
            'voyage' => $request->get('voyage'),
            'search' => $request->get('search'),
            'all_params' => $request->all(),
        ]);

        $query = Bl::with(['prospek.suratJalan']);

        // Filter berdasarkan search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nomor_bl', 'like', "%{$search}%")
                    ->orWhere('nomor_kontainer', 'like', "%{$search}%")
                    ->orWhere('no_voyage', 'like', "%{$search}%")
                    ->orWhere('nama_kapal', 'like', "%{$search}%")
                    ->orWhere('nama_barang', 'like', "%{$search}%");
            });
        }

        // Filter berdasarkan kapal
        if ($request->filled('kapal')) {
            $kapal = trim($request->kapal);
            // Remove dots and use LIKE to handle inconsistencies
            $kapalPattern = str_replace('.', '', $kapal);
            $query->where(DB::raw('REPLACE(nama_kapal, ".", "")'), 'LIKE', "%{$kapalPattern}%");
            \Log::info("Filter by kapal (flexible): {$kapal} -> pattern: {$kapalPattern}");
        }

        // Filter berdasarkan nama_kapal (dari select page)
        if ($request->filled('nama_kapal')) {
            $namaKapal = trim($request->nama_kapal);
            // Remove dots and use LIKE to handle inconsistencies
            $kapalPattern = str_replace('.', '', $namaKapal);
            $query->where(DB::raw('REPLACE(nama_kapal, ".", "")'), 'LIKE', "%{$kapalPattern}%");
            \Log::info("Filter by nama_kapal (flexible): {$namaKapal} -> pattern: {$kapalPattern}");
        }

        // Filter berdasarkan voyage
        if ($request->filled('voyage')) {
            $voyage = trim($request->voyage);
            $query->where('no_voyage', $voyage);
            \Log::info("Filter by voyage (exact): {$voyage}");
        }

        // Filter berdasarkan no_voyage (dari select page)
        if ($request->filled('no_voyage')) {
            $noVoyage = trim($request->no_voyage);
            $query->where('no_voyage', $noVoyage);
            \Log::info("Filter by no_voyage (exact): {$noVoyage}");
        }

        // Filter berdasarkan tanpa_size
        if ($request->filled('tanpa_size') && $request->tanpa_size == '1') {
            $query->where(function ($q) {
                $q->whereNull('size_kontainer')
                    ->orWhere('size_kontainer', '');
            });
            \Log::info('Filter by tanpa_size: active');
        }

        if ($request->get('duplikat') == '1') {
            $query->whereNotNull('bls.nomor_bl')
                ->whereRaw("TRIM(bls.nomor_bl) NOT IN ('', '-')")
                ->whereExists(function ($subquery) {
                    $subquery->selectRaw('1')
                        ->from('bls as duplicate_bl')
                        ->whereColumn('duplicate_bl.id', '!=', 'bls.id')
                        ->whereRaw('TRIM(duplicate_bl.nomor_bl) = TRIM(bls.nomor_bl)');
                });
        }

        // Sort berdasarkan parameter
        $sortBy = $request->get('sort', $request->get('duplikat') == '1' ? 'nomor_bl' : 'created_at');
        $sortDirection = $request->get('direction', $request->get('duplikat') == '1' ? 'asc' : 'desc');

        $allowedSorts = ['created_at', 'nomor_bl', 'nomor_kontainer', 'nama_kapal', 'no_voyage', 'nama_barang', 'tonnage', 'volume', 'max_tv'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDirection);
        }

        // Log SQL query
        $sql = $query->toSql();
        $bindings = $query->getBindings();
        \Log::info("BL Query SQL: {$sql}", ['bindings' => $bindings]);

        // Calculate unique container sizes for the current filter
        $sizeCounts = [
            '20ft' => 0,
            '40ft' => 0,
        ];

        $cloneQuery = clone $query;
        $uniqueContainers = $cloneQuery->reorder() // Clear previous group by conflicting orderings
            ->select('nomor_kontainer', 'size_kontainer')
            ->whereNotNull('nomor_kontainer')
            ->where('nomor_kontainer', '!=', '')
            ->groupBy('nomor_kontainer', 'size_kontainer')
            ->get();

        $sizeCounts['20ft'] = $uniqueContainers->where('size_kontainer', '20')->count();
        $sizeCounts['40ft'] = $uniqueContainers->where('size_kontainer', '40')->count();

        $bls = $query->paginate(15)->withQueryString();

        \Log::info("BL Query Results: {$bls->count()} records found, Total: {$bls->total()}");

        return view('bl.index', compact('bls', 'sizeCounts'));
    }

    /**
     * Show the form for selecting kapal and voyage.
     */
    public function select()
    {
        $user = Auth::user();

        // Get ships from master data
        $masterKapals = MasterKapal::orderBy('nama_kapal')->get();

        return view('bl.select', compact('masterKapals'));
    }

    public function getVoyageByKapal(Request $request)
    {
        $namaKapal = $request->input('nama_kapal');

        if (! $namaKapal) {
            return response()->json([
                'success' => false,
                'message' => 'Nama kapal tidak ditemukan',
            ]);
        }

        // Hapus "KM." atau "KM" dari awal nama kapal untuk pencarian yang lebih fleksibel
        $kapalClean = preg_replace('/^KM\.?\s*/i', '', $namaKapal);

        // Ambil voyage unik dari tabel bls berdasarkan nama kapal
        // Gunakan LIKE untuk menangani perbedaan format (KM. vs KM)
        $voyages = Bl::where(function ($query) use ($namaKapal, $kapalClean) {
            $query->where('nama_kapal', $namaKapal)
                ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
        })
            ->whereNotNull('no_voyage')
            ->distinct()
            ->orderBy('no_voyage', 'desc')
            ->pluck('no_voyage')
            ->toArray();

        return response()->json([
            'success' => true,
            'voyages' => $voyages,
        ]);
    }

    /**
     * Show the form for creating a new BL.
     */
    public function create(Request $request)
    {
        $user = Auth::user();

        $namaKapal = $request->get('nama_kapal');
        $noVoyage = $request->get('no_voyage');

        if (! $namaKapal || ! $noVoyage) {
            return redirect()->route('bl.select')->with('error', 'Silakan pilih kapal dan voyage terlebih dahulu');
        }

        return view('bl.create', compact('namaKapal', 'noVoyage'));
    }

    /**
     * Store a newly created BL.
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        // Validate input
        $request->validate([
            'nama_kapal' => 'required|string|max:255',
            'no_voyage' => 'required|string|max:50',
            'nomor_kontainer' => 'required|string|max:50',
            'nomor_bl' => 'nullable|string|max:100',
            'no_seal' => 'nullable|string|max:50',
            'tipe_kontainer' => 'nullable|string|max:50',
            'size_kontainer' => 'nullable|string|max:20',
            'nama_barang' => 'nullable|string',
            'pengirim' => 'nullable|string|max:255',
            'penerima' => 'nullable|string|max:255',
            'tonnage' => 'nullable|numeric',
            'volume' => 'nullable|numeric',
            'kuantitas' => 'nullable|integer',
            'satuan' => 'nullable|string|max:50',
            'term' => 'nullable|string|max:50',
        ]);

        try {
            $data = $request->all();
            $data['created_by'] = Auth::id();
            $data['updated_by'] = Auth::id();
            $data['status_bongkar'] = 'Belum Bongkar';

            $bl = Bl::create($data);

            return redirect()->route('bl.index', [
                'nama_kapal' => $bl->nama_kapal,
                'no_voyage' => $bl->no_voyage,
            ])->with('success', "BL dengan nomor kontainer {$bl->nomor_kontainer} berhasil dibuat.");

        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal menyimpan BL: '.$e->getMessage());
        }
    }

    /**
     * Display the specified BL.
     */
    public function show(Bl $bl)
    {
        $user = Auth::user();

        $bl->load('prospek');

        return view('bl.show', compact('bl'));
    }

    /**
     * Update the nomor_bl field for a BL record.
     */
    public function updateNomorBl(Request $request, Bl $bl)
    {
        $user = Auth::user();

        // Check permission
        if (! in_array($user->role, ['admin', 'user_admin'])) {
            $hasPermission = DB::table('user_permissions')
                ->join('permissions', 'user_permissions.permission_id', '=', 'permissions.id')
                ->where('user_permissions.user_id', $user->id)
                ->where('permissions.name', 'bl-edit')
                ->exists();

            if (! $hasPermission) {
                return response()->json(['error' => 'Tidak memiliki akses untuk mengupdate BL'], 403);
            }
        }

        // Validate input
        $request->validate([
            'nomor_bl' => 'nullable|string|max:255',
        ]);

        try {
            $bl->update([
                'nomor_bl' => $request->nomor_bl,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Nomor BL berhasil diupdate',
                'nomor_bl' => $bl->nomor_bl ?: '-',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupdate nomor BL: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update status bongkar for a BL
     */
    public function updateStatusBongkar(Request $request, Bl $bl)
    {
        $user = Auth::user();

        // Check permission
        if (! in_array($user->role, ['admin', 'user_admin'])) {
            $hasPermission = DB::table('user_permissions')
                ->join('permissions', 'user_permissions.permission_id', '=', 'permissions.id')
                ->where('user_permissions.user_id', $user->id)
                ->where('permissions.name', 'bl-edit')
                ->exists();

            if (! $hasPermission) {
                return response()->json(['error' => 'Tidak memiliki akses untuk mengupdate BL'], 403);
            }
        }

        // Validate input
        $request->validate([
            'status_bongkar' => 'required|in:Sudah Bongkar,Belum Bongkar',
        ]);

        try {
            $bl->update([
                'status_bongkar' => $request->status_bongkar,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Status bongkar berhasil diupdate',
                'status_bongkar' => $bl->status_bongkar,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupdate status bongkar: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update size kontainer for a BL
     */
    public function updateSizeKontainer(Request $request, Bl $bl)
    {
        $user = Auth::user();

        // Check permission
        if (! in_array($user->role, ['admin', 'user_admin'])) {
            $hasPermission = DB::table('user_permissions')
                ->join('permissions', 'user_permissions.permission_id', '=', 'permissions.id')
                ->where('user_permissions.user_id', $user->id)
                ->where('permissions.name', 'bl-edit')
                ->exists();

            if (! $hasPermission) {
                return response()->json(['error' => 'Tidak memiliki akses untuk mengupdate BL'], 403);
            }
        }

        // Validate input
        $request->validate([
            'size_kontainer' => 'nullable|in:20,40,45',
        ]);

        try {
            $bl->update([
                'size_kontainer' => $request->size_kontainer,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Size kontainer berhasil diupdate',
                'size_kontainer' => $bl->size_kontainer,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupdate size kontainer: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Bulk update size kontainer for BLs based on kapal and voyage
     */
    public function bulkUpdateSize(Request $request)
    {
        $user = Auth::user();
        if (! in_array($user->role, ['admin', 'user_admin'])) {
            $hasPermission = DB::table('user_permissions')
                ->join('permissions', 'user_permissions.permission_id', '=', 'permissions.id')
                ->where('user_permissions.user_id', $user->id)
                ->where('permissions.name', 'bl-edit')
                ->exists();
            if (! $hasPermission) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
        }

        $request->validate([
            'nama_kapal' => 'required|string',
            'no_voyage' => 'required|string',
        ]);

        try {
            $nama_kapal = $request->nama_kapal;
            $no_voyage = $request->no_voyage;

            Log::info('BulkUpdateSize start', ['nama_kapal' => $nama_kapal, 'no_voyage' => $no_voyage]);

            // Use same flexible logic as index()
            $kapalPattern = str_replace('.', '', $nama_kapal);

            $bls = Bl::where(function ($q) use ($nama_kapal, $kapalPattern) {
                $q->where('nama_kapal', $nama_kapal)
                    ->orWhere(DB::raw('REPLACE(nama_kapal, ".", "")'), 'LIKE', "%{$kapalPattern}%");
            })
                ->where('no_voyage', $no_voyage)
                ->get();

            Log::info('BulkUpdateSize: Found '.$bls->count().' BL records');

            $updatedCount = 0;
            $notFoundCount = 0;
            $alreadyMatchCount = 0;

            foreach ($bls as $bl) {
                if (! $bl->nomor_kontainer) {
                    Log::info("BL ID {$bl->id} has no container number");

                    continue;
                }

                $nomorKontainer = trim($bl->nomor_kontainer);
                $ukuran = null;

                // Seek in StockKontainer
                $stock = StockKontainer::where('nomor_seri_gabungan', $nomorKontainer)->first();
                if ($stock) {
                    $ukuran = $stock->ukuran;
                    $source = 'Stock';
                }

                if (! $ukuran) {
                    // Seek in Kontainer
                    $kontainer = Kontainer::where('nomor_seri_gabungan', $nomorKontainer)->first();
                    if ($kontainer) {
                        $ukuran = $kontainer->ukuran;
                        $source = 'Master';
                    }
                }

                if ($ukuran) {
                    // Normalize ukuran: strip "ft" or " feet" and trim
                    $normalizedUkuran = trim(str_ireplace(['ft', 'feet', ' '], '', $ukuran));

                    if ($bl->size_kontainer != $normalizedUkuran) {
                        Log::info("Updating BL ID {$bl->id} container {$nomorKontainer}: {$bl->size_kontainer} -> {$normalizedUkuran} (from {$source})");
                        $bl->update(['size_kontainer' => $normalizedUkuran]);
                        $updatedCount++;
                    } else {
                        $alreadyMatchCount++;
                    }
                } else {
                    $notFoundCount++;
                    // Optional: log which ones were not found to help user
                    // Log::info("Container {$nomorKontainer} not found in master tables");
                }
            }

            Log::info('BulkUpdateSize finished', [
                'updated' => $updatedCount,
                'already_match' => $alreadyMatchCount,
                'not_found' => $notFoundCount,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Selesai. {$updatedCount} size diperbarui, {$alreadyMatchCount} sudah sesuai, {$notFoundCount} tidak ditemukan di master.",
                'updated_count' => $updatedCount,
            ]);
        } catch (\Exception $e) {
            Log::error('Error in bulkUpdateSize: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Validate containers for bulk operations
     */
    public function validateContainers(Request $request)
    {
        $user = Auth::user();

        // Check permission
        if (! in_array($user->role, ['admin', 'user_admin'])) {
            $hasPermission = DB::table('user_permissions')
                ->join('permissions', 'user_permissions.permission_id', '=', 'permissions.id')
                ->where('user_permissions.user_id', $user->id)
                ->where('permissions.name', 'bl-edit')
                ->exists();

            if (! $hasPermission) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:bls,id',
        ]);

        $bls = Bl::whereIn('id', $request->ids)->get();

        // Check if all selected items have the same container number
        $containerNumbers = $bls->pluck('nomor_kontainer')->filter()->unique();
        $hasDifferentContainers = $containerNumbers->count() > 1;

        // Check if any items don't have container numbers
        $hasNoContainer = $bls->whereNull('nomor_kontainer')->count() > 0 ||
                         $bls->where('nomor_kontainer', '')->count() > 0;

        $containerInfo = '';
        if ($hasDifferentContainers) {
            $containerInfo = "Nomor kontainer yang ditemukan:\n".$containerNumbers->implode("\n");
        }

        return response()->json([
            'success' => true,
            'has_different_containers' => $hasDifferentContainers,
            'has_no_container' => $hasNoContainer,
            'container_info' => $containerInfo,
            'selected_count' => $bls->count(),
        ]);
    }

    /**
     * Get PT Pengirim list from tanda_terima based on selected BL container numbers
     */
    public function getPtPengirim(Request $request)
    {
        try {
            $ids = $request->input('ids', []);

            if (empty($ids)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada BL yang dipilih.',
                ]);
            }

            // Get BLs and their container numbers
            $bls = Bl::whereIn('id', $ids)->get();
            $nomorKontainers = $bls->pluck('nomor_kontainer')->filter()->unique()->values();

            if ($nomorKontainers->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'BL yang dipilih tidak memiliki nomor kontainer.',
                ]);
            }

            // Query from tanda_terimas table (regular tanda terima)
            $ptListTerimas = \DB::table('tanda_terimas')
                ->select(
                    'pengirim',
                    'nama_barang',
                    \DB::raw('COUNT(*) as jumlah_kontainer'),
                    \DB::raw('COALESCE(SUM(tonase), 0) as total_tonnage'),
                    \DB::raw('COALESCE(SUM(meter_kubik), 0) as total_volume')
                )
                ->whereIn('no_kontainer', $nomorKontainers)
                ->whereNotNull('pengirim')
                ->where('pengirim', '!=', '')
                ->whereNotNull('nama_barang')
                ->where('nama_barang', '!=', '')
                ->groupBy('pengirim', 'nama_barang')
                ->get();

            // Query from tanda_terimas_lcl - join with kontainer pivot and items
            $ptListLcl = \DB::table('tanda_terimas_lcl as tt')
                ->join('tanda_terima_lcl_kontainer_pivot as pivot', 'tt.id', '=', 'pivot.tanda_terima_lcl_id')
                ->join('tanda_terima_lcl_items as items', 'tt.id', '=', 'items.tanda_terima_lcl_id')
                ->select(
                    'tt.nama_pengirim as pengirim',
                    'items.nama_barang',
                    \DB::raw('COUNT(DISTINCT pivot.nomor_kontainer) as jumlah_kontainer'),
                    \DB::raw('COALESCE(SUM(items.tonase), 0) as total_tonnage'),
                    \DB::raw('COALESCE(SUM(items.meter_kubik), 0) as total_volume')
                )
                ->whereIn('pivot.nomor_kontainer', $nomorKontainers)
                ->whereNotNull('tt.nama_pengirim')
                ->where('tt.nama_pengirim', '!=', '')
                ->whereNotNull('items.nama_barang')
                ->where('items.nama_barang', '!=', '')
                ->groupBy('tt.nama_pengirim', 'items.nama_barang')
                ->get();

            // Query from tanda_terima_tanpa_surat_jalan table
            $ptListTanpaSJ = \DB::table('tanda_terima_tanpa_surat_jalan')
                ->select(
                    'pengirim',
                    'nama_barang',
                    \DB::raw('COUNT(*) as jumlah_kontainer'),
                    \DB::raw('COALESCE(SUM(tonase), 0) as total_tonnage'),
                    \DB::raw('COALESCE(SUM(meter_kubik), 0) as total_volume')
                )
                ->whereIn('no_kontainer', $nomorKontainers)
                ->whereNotNull('pengirim')
                ->where('pengirim', '!=', '')
                ->whereNotNull('nama_barang')
                ->where('nama_barang', '!=', '')
                ->groupBy('pengirim', 'nama_barang')
                ->get();

            // Merge all results
            $ptList = $ptListTerimas->merge($ptListLcl)->merge($ptListTanpaSJ);

            // Group by pengirim and nama_barang again after merge to combine duplicates
            $ptListGrouped = $ptList->groupBy(function ($item) {
                return $item->pengirim.'|'.$item->nama_barang;
            })->map(function ($group) {
                return [
                    'pengirim' => $group->first()->pengirim,
                    'nama_barang' => $group->first()->nama_barang,
                    'jumlah_kontainer' => $group->sum('jumlah_kontainer'),
                    'total_tonnage' => round($group->sum('total_tonnage'), 2),
                    'total_volume' => round($group->sum('total_volume'), 2),
                ];
            })->values()->sortBy('pengirim')->values();

            return response()->json([
                'success' => true,
                'pt_list' => $ptListGrouped,
                'container_numbers' => $nomorKontainers,
            ]);
        } catch (\Exception $e) {
            \Log::error('Error in getPtPengirim: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Bulk split selected BL records - create new BL with same container but different tonnage
     */
    public function bulkSplit(Request $request)
    {
        $user = Auth::user();

        // Check permission
        if (! in_array($user->role, ['admin', 'user_admin'])) {
            $hasPermission = DB::table('user_permissions')
                ->join('permissions', 'user_permissions.permission_id', '=', 'permissions.id')
                ->where('user_permissions.user_id', $user->id)
                ->where('permissions.name', 'bl-edit')
                ->exists();

            if (! $hasPermission) {
                return redirect()->back()->with('split_error', 'Tidak memiliki akses untuk melakukan operasi ini.');
            }
        }

        $request->validate([
            'ids' => 'required|string',
            'pt_pengirim' => 'required|string',
            'keterangan' => 'required|string|max:1000',
        ]);

        $ids = json_decode($request->input('ids'), true);

        if (empty($ids)) {
            return redirect()->back()->with('split_error', 'Tidak ada item yang dipilih.');
        }

        $ptPengirim = $request->pt_pengirim;

        // Get BL data that matches the selected PT Pengirim from the selected BLs
        $ptMatchingBl = Bl::whereIn('id', $ids)
            ->where(function ($query) use ($ptPengirim) {
                $query->where('pengirim', $ptPengirim)
                    ->orWhereHas('prospek', function ($q) use ($ptPengirim) {
                        $q->where('pengirim', $ptPengirim);
                    });
            })
            ->whereNotNull('tonnage')
            ->whereNotNull('volume')
            ->first();

        if (! $ptMatchingBl) {
            return redirect()->back()->with('split_error', 'Tidak ada data BL yang sesuai dengan PT Pengirim "'.$ptPengirim.'" yang dipilih. Pastikan BL yang dipilih memiliki data PT Pengirim tersebut.');
        }

        // Get tonnage, volume, nama_barang, and term from the matching BL
        $tonnageDipindah = $ptMatchingBl->tonnage;
        $volumeDipindah = $ptMatchingBl->volume;
        $namaBarangDipindah = $ptMatchingBl->nama_barang ?? 'Barang '.$ptPengirim;
        $termBaru = $ptMatchingBl->term ?? null;

        $newBlNumbers = [];
        $errors = [];
        $warnings = [];

        DB::beginTransaction();

        try {
            // Get ALL BLs with the same container number from selected BL
            $firstSelectedBl = Bl::whereIn('id', $ids)->first();

            if (! $firstSelectedBl) {
                DB::rollBack();

                return redirect()->route('bl.index')
                    ->with('split_error', 'BL yang dipilih tidak ditemukan.');
            }

            $nomorKontainer = $firstSelectedBl->nomor_kontainer;

            if (! $nomorKontainer) {
                DB::rollBack();

                return redirect()->route('bl.index')
                    ->with('split_error', 'BL tidak memiliki nomor kontainer.');
            }

            // Get the specific BL record that has the selected PT Pengirim
            $blWithPtPengirim = Bl::where('nomor_kontainer', $nomorKontainer)
                ->where('nama_kapal', $firstSelectedBl->nama_kapal)
                ->where('no_voyage', $firstSelectedBl->no_voyage)
                ->where('pengirim', $ptPengirim)
                ->first();

            if (! $blWithPtPengirim) {
                DB::rollBack();

                return redirect()->route('bl.index')
                    ->with('split_error', 'Tidak ditemukan BL dengan PT Pengirim "'.$ptPengirim.'" di kontainer ini.');
            }

            // Generate new BL number with suffix
            $baseNomorBl = $firstSelectedBl->nomor_bl ?: 'BL-AUTO';
            $counter = 1;
            $newNomorBl = $baseNomorBl.'-SPLIT'.$counter;

            // Check if BL number already exists, if so increment counter
            while (Bl::where('nomor_bl', $newNomorBl)->exists()) {
                $counter++;
                $newNomorBl = $baseNomorBl.'-SPLIT'.$counter;
            }

            // Create new BL record - copy the BL with selected PT Pengirim
            $newBl = Bl::create([
                'nomor_bl' => $newNomorBl,
                'nomor_kontainer' => $blWithPtPengirim->nomor_kontainer,
                'tipe_kontainer' => $blWithPtPengirim->tipe_kontainer,
                'size_kontainer' => $blWithPtPengirim->size_kontainer,
                'no_seal' => $blWithPtPengirim->no_seal,
                'nama_kapal' => $blWithPtPengirim->nama_kapal,
                'no_voyage' => $blWithPtPengirim->no_voyage,
                'pelabuhan_asal' => $blWithPtPengirim->pelabuhan_asal,
                'pelabuhan_tujuan' => $blWithPtPengirim->pelabuhan_tujuan,
                'pengirim' => $blWithPtPengirim->pengirim,
                'penerima' => $blWithPtPengirim->penerima,
                'nama_barang' => $blWithPtPengirim->nama_barang,
                'tonnage' => $blWithPtPengirim->tonnage,
                'volume' => $blWithPtPengirim->volume,
                'kuantitas' => $blWithPtPengirim->kuantitas,
                'satuan' => $blWithPtPengirim->satuan,
                'term' => $blWithPtPengirim->term,
                'prospek_id' => $blWithPtPengirim->prospek_id,
                'keterangan' => $request->keterangan.' [Dipecah dari kontainer: '.$nomorKontainer.' - PT: '.$ptPengirim.']',
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            // Delete the original BL record with the selected PT Pengirim
            // because it has been moved to the new BL
            $blWithPtPengirim->delete();

            $newBlNumbers[] = $newNomorBl;

            DB::commit();

            if (empty($newBlNumbers)) {
                return redirect()->route('bl.index', $request->query())
                    ->with('split_error', 'Tidak ada BL yang dapat dipecah.');
            }

            $successMessage = 'Berhasil memecah BL dengan data PT '.$ptPengirim.' ke BL baru dengan nomor '.$newNomorBl.'.';

            return redirect()->route('bl.index', $request->query())
                ->with('split_success', $successMessage)
                ->with('new_bl_numbers', $newBlNumbers);

        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->route('bl.index', $request->query())
                ->with('split_error', 'Terjadi kesalahan saat memecah BL: '.$e->getMessage())
                ->with('split_errors', [$e->getMessage()]);
        }
    }

    /**
     * Get BL data by kapal and voyage (API endpoint)
     */
    public function getByKapalVoyage(Request $request)
    {
        $user = Auth::user();

        // Check permission
        if (! in_array($user->role, ['admin', 'user_admin'])) {
            $hasPermission = DB::table('user_permissions')
                ->join('permissions', 'user_permissions.permission_id', '=', 'permissions.id')
                ->where('user_permissions.user_id', $user->id)
                ->where('permissions.name', 'bl-view')
                ->exists();

            if (! $hasPermission) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        $request->validate([
            'nama_kapal' => 'required|string',
            'no_voyage' => 'required|string',
        ]);

        $bls = Bl::with(['prospek.suratJalan'])
            ->where('nama_kapal', $request->nama_kapal)
            ->where('no_voyage', $request->no_voyage)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $bls,
            'count' => $bls->count(),
        ]);
    }

    /**
     * Download template Excel untuk import BL
     */
    public function downloadTemplate()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        // Set document properties
        $spreadsheet->getProperties()
            ->setCreator('Aypsis System')
            ->setTitle('Template Import BL')
            ->setDescription('Template untuk import data Bill of Lading');

        // Header columns
        $headers = [
            'A1' => 'Nomor BL',
            'B1' => 'Nomor Kontainer*',
            'C1' => 'No Seal',
            'D1' => 'Nama Kapal*',
            'E1' => 'No Voyage*',
            'F1' => 'Tanggal Berangkat',
            'G1' => 'Pelabuhan Asal',
            'H1' => 'Pelabuhan Tujuan',
            'I1' => 'Nama Barang',
            'J1' => 'Pengirim',
            'K1' => 'Penerima',
            'L1' => 'Alamat Pengiriman',
            'M1' => 'Contact Person',
            'N1' => 'Tipe Kontainer',
            'O1' => 'Ukuran Kontainer',
            'P1' => 'Tonnage',
            'Q1' => 'Volume',
            'R1' => 'Satuan',
            'S1' => 'Kuantitas',
            'T1' => 'Term',
            'U1' => 'Supir OB',
            'V1' => 'Tanggal Muat',
            'W1' => 'Jam Muat',
            'X1' => 'Prospek ID',
            'Y1' => 'Keterangan',
        ];

        // Set headers with styling
        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $sheet->getStyle($cell)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('4472C4');
            $sheet->getStyle($cell)->getFont()->getColor()->setRGB('FFFFFF');
            $sheet->getStyle($cell)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        }

        // Add example data
        $exampleData = [
            [
                'BL-'.date('Ymd').'-001',
                'CONT'.date('Ymd').'001',
                'SEAL001',
                'KM SINAR HARAPAN',
                'SH001',
                date('Y-m-d'),
                'Batam',
                'Jakarta',
                'Elektronik',
                'PT. Supplier Electronics',
                'PT. ABC Indonesia',
                'Jl. Raya Industri No. 123, Batam',
                'Budi Santoso (08123456789)',
                '20 FT',
                '20x8x8.6',
                15.500,
                25.750,
                'Ton/m³',
                100,
                'COD',
                'Budi Santoso',
                date('Y-m-d'),
                '08:00',
                1,
                'Contoh data BL untuk import',
            ],
            [
                'BL-'.date('Ymd').'-002',
                'CONT'.date('Ymd').'002',
                'SEAL002',
                'KM CAHAYA LAUT',
                'CL002',
                date('Y-m-d'),
                'Jakarta',
                'Surabaya',
                'Makanan & Minuman',
                'CV. Produsen Makanan',
                'CV. XYZ Trading',
                'Jl. Mangga Dua Raya No. 456, Jakarta',
                'Ahmad Wijaya (08234567890)',
                '40 FT',
                '40x8x8.6',
                25.000,
                45.300,
                'Ton/m³',
                200,
                'Credit 30',
                'Ahmad Wijaya',
                date('Y-m-d'),
                '14:30',
                2,
                'Contoh data BL kedua',
            ],
        ];

        $row = 2;
        foreach ($exampleData as $data) {
            $col = 'A';
            foreach ($data as $value) {
                $sheet->setCellValue($col.$row, $value);
                $col++;
            }
            $row++;
        }

        // Auto-size columns
        foreach (range('A', 'Y') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Add instructions sheet
        $instructionSheet = $spreadsheet->createSheet();
        $instructionSheet->setTitle('Petunjuk');

        $instructions = [
            ['PETUNJUK PENGGUNAAN TEMPLATE IMPORT BL'],
            [''],
            ['Kolom yang wajib diisi (bertanda *):'],
            ['- Nama Kapal: Nama kapal yang mengangkut *'],
            ['- No Voyage: Nomor voyage/pelayaran *'],
            [''],
            ['Kolom Opsional:'],
            ['- Nomor Kontainer: Jika kosong akan otomatis diisi CARGO-1, CARGO-2, dst'],
            ['- Nomor BL, No Seal, Pelabuhan, dll: Boleh dikosongkan'],
            [''],
            ['Format Data:'],
            ['- Tonnage: Angka desimal dengan titik (contoh: 15.500)'],
            ['- Volume: Angka desimal dengan titik (contoh: 25.750)'],
            ['- Kuantitas: Angka bulat (contoh: 100)'],
            [''],
            ['Catatan:'],
            ['- Hapus baris contoh sebelum import'],
            ['- Pastikan format sesuai dengan petunjuk'],
            ['- Status bongkar otomatis akan diset "Belum Bongkar"'],
            ['- Periksa data sebelum melakukan import'],
        ];

        $row = 1;
        foreach ($instructions as $instruction) {
            $instructionSheet->setCellValue('A'.$row, $instruction[0]);
            if ($row === 1) {
                $instructionSheet->getStyle('A'.$row)->getFont()->setBold(true)->setSize(14);
            }
            $row++;
        }
        $instructionSheet->getColumnDimension('A')->setWidth(80);

        // Set active sheet back to data sheet
        $spreadsheet->setActiveSheetIndex(0);

        // Create Excel file
        $filename = 'template_bl_'.date('Y-m-d').'.xlsx';

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$filename.'"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    /**
     * Import BL from Excel file
     */
    public function import(Request $request)
    {
        $user = Auth::user();

        // Check permission
        if (! in_array($user->role, ['admin', 'user_admin'])) {
            $hasPermission = DB::table('user_permissions')
                ->join('permissions', 'user_permissions.permission_id', '=', 'permissions.id')
                ->where('user_permissions.user_id', $user->id)
                ->where('permissions.name', 'bl-create')
                ->exists();

            if (! $hasPermission) {
                return redirect()->back()->with('error', 'Tidak memiliki akses untuk import BL');
            }
        }

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ], [
            'file.required' => 'File wajib dipilih',
            'file.mimes' => 'Format file harus .xlsx, .xls, atau .csv',
            'file.max' => 'Ukuran file maksimal 10MB',
        ]);

        try {
            $file = $request->file('file');
            $extension = $file->getClientOriginalExtension();

            $importedCount = 0;
            $errors = [];
            $warnings = []; // Non-blocking issues, e.g., container size not found in DB
            $rowNumber = 1;
            // Map nomorKontainer => array of pengirim seen for that nomor
            $containerNumbersSeen = [];

            // Get next cargo number for auto-generated container numbers
            $lastCargoNumber = Bl::where('nomor_kontainer', 'LIKE', 'CARGO-%')
                ->orderBy('nomor_kontainer', 'desc')
                ->value('nomor_kontainer');

            $nextCargoNumber = 1;
            if ($lastCargoNumber) {
                $parts = explode('-', $lastCargoNumber);
                if (count($parts) > 1 && is_numeric($parts[1])) {
                    $nextCargoNumber = (int) $parts[1] + 1;
                }
            }

            \Log::info('Starting BL import', ['extension' => $extension, 'file' => $file->getClientOriginalName(), 'nextCargoNumber' => $nextCargoNumber]);

            if ($extension === 'csv') {
                // Handle CSV import with semicolon delimiter
                $handle = fopen($file->getRealPath(), 'r');

                if (! $handle) {
                    throw new \Exception('Tidak dapat membuka file CSV');
                }

                // Read header row and build header map for robust mapping
                $header = fgetcsv($handle, 0, ';');
                // Normalize header values for basic validation
                $normalizedHeader = array_map(function ($h) {
                    return strtolower(trim(preg_replace('/\s+/', ' ', $h ?? '')));
                }, (array) $header);

                // Build header -> index map
                $headerMap = [];
                foreach ($normalizedHeader as $idx => $colName) {
                    $clean = $colName;
                    // Remove asterisks and parentheses content, replace _ and - with space
                    $clean = str_replace('*', '', $clean);
                    $clean = preg_replace('/\s*\([^\)]*\)\s*/', ' ', $clean);
                    $clean = str_replace(['_', '-'], ' ', $clean);
                    $clean = trim(preg_replace('/\s+/', ' ', $clean));
                    $headerMap[$clean] = $idx;
                }
                // Check if critical columns exist in header
                $requiredHeaderKeywords = ['nama', 'kapal', 'voyage', 'kontainer'];
                foreach (['kapal', 'voyage'] as $keyword) {
                    $found = false;
                    foreach ($normalizedHeader as $h) {
                        if (strpos($h, $keyword) !== false) {
                            $found = true;
                            break;
                        }
                    }
                    if (! $found) {
                        $errors[] = "Header CSV tidak mengandung kolom yang mengindikasikan '{$keyword}' - periksa nama kolom: ".implode(', ', $header);
                    }
                }
                $rowNumber++;

                \Log::info('CSV Header', ['header' => $header]);

                while (($row = fgetcsv($handle, 0, ';')) !== false) {
                    try {
                        // Skip completely empty rows
                        $filteredRow = array_filter($row, function ($value) {
                            return ! empty(trim($value));
                        });

                        if (empty($filteredRow)) {
                            $rowNumber++;

                            continue;
                        }

                        \Log::info("Row $rowNumber data", ['row' => $row, 'count' => count($row)]);

                        // Pastikan array memiliki minimal 15 kolom
                        if (count($row) < 15) {
                            $errors[] = "Baris {$rowNumber}: Format CSV tidak lengkap (hanya ".count($row).' kolom, minimal 15 kolom). Header: '.implode(', ', array_map('trim', (array) $header));
                            $rowNumber++;

                            continue;
                        }

                        // Use headerMap when available to locate columns robustly
                        // 0: nomor_bl
                        // 1: nomor_kontainer
                        // 2: no_seal
                        // 3: nama_kapal
                        // 4: no_voyage
                        // 5: pelabuhan_asal
                        // 6: pelabuhan_tujuan
                        // 7: nama_barang
                        // 8: pengirim
                        // 9: penerima
                        // 10: alamat_pengiriman
                        // 11: contact_person
                        // 12: tipe_kontainer
                        // 13: ukuran_kontainer
                        // 14: tonnage
                        // 15: volume
                        // 16: satuan
                        // 17: kuantitas
                        // 18: term
                        // 19: supir_ob
                        // 20: tanggal_muat
                        // 21: jam_muat
                        // 22: prospek_id
                        // 23: keterangan

                        $getCol = function ($aliases, $defaultIndex = null) use ($row, $headerMap) {
                            foreach ((array) $aliases as $alias) {
                                $key = strtolower(trim(preg_replace('/\s+/', ' ', $alias)));
                                if (array_key_exists($key, $headerMap)) {
                                    $idx = $headerMap[$key];

                                    return isset($row[$idx]) ? trim($row[$idx]) : null;
                                }
                            }
                            // fallback: use default index if provided
                            if (is_numeric($defaultIndex) && isset($row[$defaultIndex])) {
                                return trim($row[$defaultIndex]);
                            }

                            return null;
                        };

                        // Resolve important fields using header aliases with fallback indexes (original template positions)
                        $nomorKontainer = $getCol(['nomor kontainer', 'nomor_kontainer', 'nomor kontainer*'], 1);
                        $namaKapal = $getCol(['nama kapal', 'nama_kapal', 'nama kapal*'], 3);
                        $noVoyage = $getCol(['no voyage', 'no_voyage', 'no voyage*'], 4);
                        $sizeKontainerFromFile = $getCol(['ukuran kontainer', 'ukuran_kontainer', 'ukuran kontainer*', 'size kontainer'], 13);

                        // Prepare short row preview for diagnostics
                        $rowPreview = 'nomor_kontainer='.($nomorKontainer ?? '-').', nama_kapal='.($namaKapal ?? '-').', no_voyage='.($noVoyage ?? '-');

                        // Auto-generate container number if empty - fill with literal 'cargo'
                        if (empty($nomorKontainer)) {
                            $nomorKontainer = 'cargo';
                        }

                        // Check duplicate container numbers within the same uploaded file
                        // Allow same nomor_kontainer if pengirim is different
                        $pengirim = $getCol(['pengirim', 'pengirim*'], 8) ?: '';
                        if (! empty($nomorKontainer)) {
                            $existingPengirimList = $containerNumbersSeen[$nomorKontainer] ?? [];
                            // Normalize pengirim for comparison
                            $normalizedPengirim = mb_strtolower(trim($pengirim ?? ''));
                            $matchFound = false;
                            foreach ($existingPengirimList as $ep) {
                                if (mb_strtolower(trim($ep)) === $normalizedPengirim) {
                                    $matchFound = true;
                                    break;
                                }
                            }
                            if ($matchFound) {
                                // Do not block import for duplicate container numbers even when pengirim is the same.
                                // Add a non-blocking warning instead and continue to insert the row.
                                $warnings[] = "Baris {$rowNumber}: Duplikat nomor kontainer di file dengan pengirim sama: {$nomorKontainer}. Baris ini akan diimport juga. ({$rowPreview})";
                            }
                            // Record the pengirim occurrence regardless to keep track of duplicates
                            $containerNumbersSeen[$nomorKontainer][] = $pengirim;
                        }

                        // Auto-fill size kontainer from database if not provided in file; allow using file size if present
                        $autoFilledSize = $this->getContainerSize($nomorKontainer, $sizeKontainerFromFile);
                        if ($autoFilledSize['warning'] === 'not_found_in_db') {
                            $warnings[] = "Baris {$rowNumber}: Kontainer {$nomorKontainer} tidak ditemukan di master data (kontainers/stock_kontainers). ".(empty($autoFilledSize['size']) ? 'Data akan disimpan tanpa ukuran.' : 'Data akan disimpan menggunakan ukuran dari file Excel.')." ({$rowPreview})";
                        } elseif (empty($autoFilledSize['size']) && stripos($nomorKontainer, 'cargo') === false && stripos($nomorKontainer, 'kargo') === false) {
                            // If size is still null and it's not a cargo, maybe it was found in DB but size was null
                            $warnings[] = "Baris {$rowNumber}: ukuran kontainer tidak ditemukan di database untuk nomor {$nomorKontainer} dan tidak ada ukuran yang disertakan pada file. Data akan tetap disimpan tanpa ukuran. ({$rowPreview})";
                        }

                        // Validate required fields (now only kapal and voyage since container is auto-generated)
                        if (empty($namaKapal) || empty($noVoyage)) {
                            $errors[] = "Baris {$rowNumber}: Nama Kapal dan No Voyage wajib diisi ({$rowPreview})";
                            $rowNumber++;

                            continue;
                        }

                        $tonnage = null;
                        // Determine tonnage/volume using header aliases and robust parsing
                        $tonnageRaw = $getCol(['tonnage', 'tonnage (ton)', 'tonnage*'], 14);
                        if (isset($tonnageRaw) && $tonnageRaw !== '') {
                            $rawTrimmed = trim($tonnageRaw);
                            if (is_numeric($rawTrimmed)) {
                                $tonnage = (float) $rawTrimmed;
                            } else {
                                // Smart number parsing: detect thousand separators vs decimal separators
                                // Pattern: commas followed by exactly 3 digits = thousand separator (e.g., 4,000 or 1,234,567)
                                // Pattern: dots followed by exactly 3 digits = thousand separator (e.g., 4.000 or 1.234.567)
                                $cleaned = $rawTrimmed;
                                if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $cleaned)) {
                                    // EN format: 1,234,567 or 1,234,567.89
                                    $cleaned = str_replace(',', '', $cleaned);
                                } elseif (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $cleaned)) {
                                    // ID format: 1.234.567 or 1.234.567,89
                                    $cleaned = str_replace('.', '', $cleaned);
                                    $cleaned = str_replace(',', '.', $cleaned);
                                } elseif (strpos($cleaned, ',') !== false && strpos($cleaned, '.') === false) {
                                    // Only comma present: treat as decimal if NOT followed by exactly 3 digits at end
                                    if (preg_match('/,\d{3}$/', $cleaned)) {
                                        $cleaned = str_replace(',', '', $cleaned); // thousand separator
                                    } else {
                                        $cleaned = str_replace(',', '.', $cleaned); // decimal separator
                                    }
                                } elseif (strpos($cleaned, '.') !== false && strpos($cleaned, ',') === false) {
                                    // Only dot present: treat as decimal (already valid)
                                    $cleaned = $cleaned;
                                } else {
                                    // Fallback: remove dots, replace comma with dot
                                    $cleaned = str_replace('.', '', $cleaned);
                                    $cleaned = str_replace(',', '.', $cleaned);
                                }
                                if (! is_numeric($cleaned)) {
                                    $errors[] = "Baris {$rowNumber}: Nilai tonnage tidak valid ('{$tonnageRaw}') ({$rowPreview})";
                                    $tonnage = null;
                                } else {
                                    $tonnage = (float) $cleaned;
                                }
                            }
                        }

                        $volume = null;
                        $volumeRaw = $getCol(['volume', 'volume (m3)', 'volume*'], 15);
                        if (isset($volumeRaw) && $volumeRaw !== '') {
                            $rawTrimmed = trim($volumeRaw);
                            if (is_numeric($rawTrimmed)) {
                                $volume = (float) $rawTrimmed;
                            } else {
                                // Smart number parsing (same logic as tonnage)
                                $cleaned = $rawTrimmed;
                                if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $cleaned)) {
                                    $cleaned = str_replace(',', '', $cleaned);
                                } elseif (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $cleaned)) {
                                    $cleaned = str_replace('.', '', $cleaned);
                                    $cleaned = str_replace(',', '.', $cleaned);
                                } elseif (strpos($cleaned, ',') !== false && strpos($cleaned, '.') === false) {
                                    if (preg_match('/,\d{3}$/', $cleaned)) {
                                        $cleaned = str_replace(',', '', $cleaned);
                                    } else {
                                        $cleaned = str_replace(',', '.', $cleaned);
                                    }
                                } elseif (strpos($cleaned, '.') !== false && strpos($cleaned, ',') === false) {
                                    $cleaned = $cleaned;
                                } else {
                                    $cleaned = str_replace('.', '', $cleaned);
                                    $cleaned = str_replace(',', '.', $cleaned);
                                }
                                if (! is_numeric($cleaned)) {
                                    $errors[] = "Baris {$rowNumber}: Nilai volume tidak valid ('{$volumeRaw}') ({$rowPreview})";
                                    $volume = null;
                                } else {
                                    $volume = (float) $cleaned;
                                }
                            }
                        }

                        // Check tanggal_muat (if present) parsing
                        $tanggalMuatRaw = $getCol(['tanggal muat', 'tanggal_muat'], 20);
                        if (! empty($tanggalMuatRaw)) {
                            try {
                                $tanggalMuat = Carbon::parse($tanggalMuatRaw);
                            } catch (\Exception $e) {
                                $errors[] = "Baris {$rowNumber}: Format tanggal muat tidak valid ('{$tanggalMuatRaw}') ({$rowPreview})";
                            }
                        }

                        // Validate prospek_id if provided
                        $prospekId = $getCol(['prospek id', 'prospek_id'], 22);
                        if (! empty($prospekId)) {
                            $prospekId = trim($prospekId);
                            if (! is_numeric($prospekId) || ! Prospek::find($prospekId)) {
                                $errors[] = "Baris {$rowNumber}: Prospek dengan ID '{$prospekId}' tidak ditemukan ({$rowPreview})";
                            }
                        }

                        // For debugging convenience, prepare a short row preview for possible error messages
                        $rowPreview = 'nomor_kontainer='.($nomorKontainer ?? '-').', nama_kapal='.($namaKapal ?? '-').', no_voyage='.($noVoyage ?? '-');

                        // Create BL record
                        Bl::create([
                            'nomor_bl' => $getCol(['nomor bl', 'nomor_bl'], 0) ?: null,
                            'nomor_kontainer' => $nomorKontainer,
                            'no_seal' => $getCol(['no seal', 'no_seal'], 2) ?: null,
                            'nama_kapal' => $namaKapal,
                            'no_voyage' => $noVoyage,
                            'tanggal_berangkat' => $getCol(['tanggal berangkat', 'tanggal_berangkat'], 5) ?: null,
                            'pelabuhan_asal' => $getCol(['pelabuhan asal', 'pelabuhan_asal'], 6) ?: null,
                            'pelabuhan_tujuan' => $getCol(['pelabuhan tujuan', 'pelabuhan_tujuan'], 7) ?: null,
                            'nama_barang' => $getCol(['nama barang', 'nama_barang'], 8) ?: null,
                            'pengirim' => $pengirim ?: $getCol(['pengirim'], 9),
                            'penerima' => $getCol(['penerima'], 10) ?: null,
                            'alamat_pengiriman' => $getCol(['alamat pengiriman', 'alamat_pengiriman'], 11) ?: null,
                            'contact_person' => $getCol(['contact person', 'contact_person'], 12) ?: null,
                            'tipe_kontainer' => $getCol(['tipe kontainer', 'tipe_kontainer'], 13) ?: null,
                            'size_kontainer' => $autoFilledSize['size'],
                            'tonnage' => $tonnage,
                            'volume' => $volume,
                            'satuan' => $getCol(['satuan'], 17) ?: null,
                            'kuantitas' => $getCol(['kuantitas'], 18) ? (int) $getCol(['kuantitas'], 18) : null,
                            'term' => $getCol(['term'], 19) ?: null,
                            'supir_ob' => $getCol(['supir ob', 'supir_ob'], 20) ?: null,
                            'status_bongkar' => 'Belum Bongkar',
                        ]);

                        // Imported BLs have no prospek_id. A reused container number
                        // does not prove that any existing prospek has been loaded.

                        $importedCount++;
                    } catch (\Exception $e) {
                        $errors[] = "Baris {$rowNumber}: ".$e->getMessage()." ({$rowPreview})";
                    }

                    $rowNumber++;
                }

                fclose($handle);
            } else {
                // Handle Excel import using PhpSpreadsheet
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getRealPath());
                $worksheet = $spreadsheet->getActiveSheet();
                $highestRow = $worksheet->getHighestRow();

                // Build header map from first row to support header-aware mapping
                $highestCol = $worksheet->getHighestColumn();
                $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestCol);
                $xlsHeaderMap = [];
                for ($col = 1; $col <= $highestColumnIndex; $col++) {
                    $headerVal = $worksheet->getCellByColumnAndRow($col, 1)->getValue();
                    if ($headerVal !== null) {
                        $clean = strtolower(trim(preg_replace('/\s+/', ' ', (string) $headerVal)));
                        // Remove asterisk markers and parentheses content, replace _ and - with space
                        $clean = str_replace('*', '', $clean);
                        $clean = preg_replace('/\s*\([^\)]*\)\s*/', ' ', $clean);
                        $clean = str_replace(['_', '-'], ' ', $clean);
                        $clean = trim(preg_replace('/\s+/', ' ', $clean));
                        $xlsHeaderMap[$clean] = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
                    }
                }

                $getXlsCell = function ($aliases, $fallbackCell) use ($worksheet, $xlsHeaderMap) {
                    foreach ((array) $aliases as $alias) {
                        $key = strtolower(trim(preg_replace('/\s+/', ' ', $alias)));
                        if (isset($xlsHeaderMap[$key])) {
                            $col = $xlsHeaderMap[$key];

                            return $worksheet->getCell("{$col}{ROW}")->getValue();
                        }
                    }

                    // replace {ROW} at call time
                    return null;
                };

                for ($row = 2; $row <= $highestRow; $row++) {
                    try {
                        // Resolve using header mapping whenever possible with fallback to original column letters
                        $nomorKontainer = null;
                        if (isset($xlsHeaderMap['nomor kontainer'])) {
                            $col = $xlsHeaderMap['nomor kontainer'];
                            $nomorKontainer = $worksheet->getCell("{$col}{$row}")->getValue();
                        } else {
                            $nomorKontainer = $worksheet->getCell("B{$row}")->getValue();
                        }

                        $namaKapal = null;
                        if (isset($xlsHeaderMap['nama kapal'])) {
                            $col = $xlsHeaderMap['nama kapal'];
                            $namaKapal = $worksheet->getCell("{$col}{$row}")->getValue();
                        } else {
                            $namaKapal = $worksheet->getCell("D{$row}")->getValue();
                        }

                        $noVoyage = null;
                        if (isset($xlsHeaderMap['no voyage'])) {
                            $col = $xlsHeaderMap['no voyage'];
                            $noVoyage = $worksheet->getCell("{$col}{$row}")->getValue();
                        } else {
                            $noVoyage = $worksheet->getCell("E{$row}")->getValue();
                        }

                        $sizeKontainerFromFile = null;
                        if (isset($xlsHeaderMap['ukuran kontainer'])) {
                            $col = $xlsHeaderMap['ukuran kontainer'];
                            $sizeKontainerFromFile = $worksheet->getCell("{$col}{$row}")->getValue();
                        } else {
                            $sizeKontainerFromFile = $worksheet->getCell("N{$row}")->getValue();
                        }

                        // Prepare short row preview for diagnostics
                        $rowPreview = 'nomor_kontainer='.($nomorKontainer ?? '-').', nama_kapal='.($namaKapal ?? '-').', no_voyage='.($noVoyage ?? '-');

                        // Skip empty rows
                        if (empty($namaKapal) && empty($noVoyage)) {
                            continue;
                        }

                        // Auto-generate container number if empty - fill with literal 'cargo'
                        if (empty($nomorKontainer)) {
                            $nomorKontainer = 'cargo';
                        }

                        // Check duplicate container numbers within the same uploaded file
                        // Allow same nomor_kontainer if pengirim is different
                        $pengirim = null;
                        if (isset($xlsHeaderMap['pengirim'])) {
                            $col = $xlsHeaderMap['pengirim'];
                            $pengirim = $worksheet->getCell("{$col}{$row}")->getValue();
                        } else {
                            $pengirim = $worksheet->getCell("I{$row}")->getValue();
                        }
                        if (! empty($nomorKontainer)) {
                            $existingPengirimList = $containerNumbersSeen[$nomorKontainer] ?? [];
                            $normalizedPengirim = mb_strtolower(trim($pengirim ?? ''));
                            $matchFound = false;
                            foreach ($existingPengirimList as $ep) {
                                if (mb_strtolower(trim($ep)) === $normalizedPengirim) {
                                    $matchFound = true;
                                    break;
                                }
                            }
                            if ($matchFound) {
                                // Do not block import for duplicate container numbers even when pengirim is the same.
                                // Add a non-blocking warning instead and continue to import the row.
                                $warnings[] = "Baris {$row}: Duplikat nomor kontainer di file dengan pengirim sama: {$nomorKontainer}. Baris ini akan diimport juga. ({$rowPreview})";
                            }
                            // Record the pengirim occurrence regardless to keep track of duplicates
                            $containerNumbersSeen[$nomorKontainer][] = $pengirim;
                        }

                        // Auto-fill size kontainer from database if not provided in file; allow using file size if present
                        $autoFilledSize = $this->getContainerSize($nomorKontainer, $sizeKontainerFromFile);
                        if ($autoFilledSize['warning'] === 'not_found_in_db') {
                            $warnings[] = "Baris {$row}: Kontainer {$nomorKontainer} tidak ditemukan di master data (kontainers/stock_kontainers). ".(empty($autoFilledSize['size']) ? 'Data akan disimpan tanpa ukuran.' : 'Data akan disimpan menggunakan ukuran dari file Excel.')." ({$rowPreview})";
                        } elseif (empty($autoFilledSize['size']) && stripos($nomorKontainer, 'cargo') === false && stripos($nomorKontainer, 'kargo') === false) {
                            $warnings[] = "Baris {$row}: ukuran kontainer tidak ditemukan di database untuk nomor {$nomorKontainer} dan tidak ada ukuran yang disertakan pada file. Data akan tetap disimpan tanpa ukuran. ({$rowPreview})";
                        }

                        // Validate required fields (now only kapal and voyage since container is auto-generated)
                        if (empty($namaKapal) || empty($noVoyage)) {
                            $errors[] = "Baris {$row}: Nama Kapal dan No Voyage wajib diisi ({$rowPreview})";

                            continue;
                        }

                        // Validate tonnage and volume
                        $rawTonnage = null;
                        if (isset($xlsHeaderMap['tonnage'])) {
                            $col = $xlsHeaderMap['tonnage'];
                            $rawTonnage = $worksheet->getCell("{$col}{$row}")->getValue();
                        } else {
                            $rawTonnage = $worksheet->getCell("O{$row}")->getValue();
                        }
                        $tonnage = null;
                        if (isset($rawTonnage) && $rawTonnage !== '') {
                            if (is_float($rawTonnage) || is_int($rawTonnage) || is_numeric(trim($rawTonnage))) {
                                $tonnage = (float) trim($rawTonnage);
                            } else {
                                // Smart number parsing: detect thousand separators vs decimal separators
                                $cleaned = trim($rawTonnage);
                                if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $cleaned)) {
                                    $cleaned = str_replace(',', '', $cleaned);
                                } elseif (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $cleaned)) {
                                    $cleaned = str_replace('.', '', $cleaned);
                                    $cleaned = str_replace(',', '.', $cleaned);
                                } elseif (strpos($cleaned, ',') !== false && strpos($cleaned, '.') === false) {
                                    if (preg_match('/,\d{3}$/', $cleaned)) {
                                        $cleaned = str_replace(',', '', $cleaned);
                                    } else {
                                        $cleaned = str_replace(',', '.', $cleaned);
                                    }
                                } elseif (strpos($cleaned, '.') !== false && strpos($cleaned, ',') === false) {
                                    $cleaned = $cleaned;
                                } else {
                                    $cleaned = str_replace('.', '', $cleaned);
                                    $cleaned = str_replace(',', '.', $cleaned);
                                }
                                if (! is_numeric($cleaned)) {
                                    $errors[] = "Baris {$row}: Nilai tonnage tidak valid ('{$rawTonnage}') ({$rowPreview})";
                                } else {
                                    $tonnage = (float) $cleaned;
                                }
                            }
                        }

                        $rawVolume = null;
                        if (isset($xlsHeaderMap['volume'])) {
                            $col = $xlsHeaderMap['volume'];
                            $rawVolume = $worksheet->getCell("{$col}{$row}")->getValue();
                        } else {
                            $rawVolume = $worksheet->getCell("P{$row}")->getValue();
                        }
                        $volume = null;
                        if (isset($rawVolume) && $rawVolume !== '') {
                            if (is_float($rawVolume) || is_int($rawVolume) || is_numeric(trim($rawVolume))) {
                                $volume = (float) trim($rawVolume);
                            } else {
                                // Smart number parsing (same logic as tonnage)
                                $cleaned = trim($rawVolume);
                                if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $cleaned)) {
                                    $cleaned = str_replace(',', '', $cleaned);
                                } elseif (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $cleaned)) {
                                    $cleaned = str_replace('.', '', $cleaned);
                                    $cleaned = str_replace(',', '.', $cleaned);
                                } elseif (strpos($cleaned, ',') !== false && strpos($cleaned, '.') === false) {
                                    if (preg_match('/,\d{3}$/', $cleaned)) {
                                        $cleaned = str_replace(',', '', $cleaned);
                                    } else {
                                        $cleaned = str_replace(',', '.', $cleaned);
                                    }
                                } elseif (strpos($cleaned, '.') !== false && strpos($cleaned, ',') === false) {
                                    $cleaned = $cleaned;
                                } else {
                                    $cleaned = str_replace('.', '', $cleaned);
                                    $cleaned = str_replace(',', '.', $cleaned);
                                }
                                if (! is_numeric($cleaned)) {
                                    $errors[] = "Baris {$row}: Nilai volume tidak valid ('{$rawVolume}') ({$rowPreview})";
                                } else {
                                    $volume = (float) $cleaned;
                                }
                            }
                        }

                        // Validate tanggal muat if present
                        $tanggalMuatCell = null;
                        if (isset($xlsHeaderMap['tanggal muat'])) {
                            $col = $xlsHeaderMap['tanggal muat'];
                            $tanggalMuatCell = $worksheet->getCell("{$col}{$row}")->getValue();
                        } else {
                            $tanggalMuatCell = $worksheet->getCell("U{$row}")->getValue();
                        }
                        if (! empty($tanggalMuatCell)) {
                            try {
                                Carbon::parse($tanggalMuatCell);
                            } catch (\Exception $e) {
                                $errors[] = "Baris {$row}: Format tanggal muat tidak valid ('{$tanggalMuatCell}') ({$rowPreview})";
                            }
                        }

                        // Validate prospek_id if provided
                        $prospekCell = null;
                        if (isset($xlsHeaderMap['prospek id'])) {
                            $col = $xlsHeaderMap['prospek id'];
                            $prospekCell = $worksheet->getCell("{$col}{$row}")->getValue();
                        } else {
                            $prospekCell = $worksheet->getCell("W{$row}")->getValue();
                        }
                        if (! empty($prospekCell)) {
                            $prospekId = trim($prospekCell);
                            if (! is_numeric($prospekId) || ! Prospek::find($prospekId)) {
                                $errors[] = "Baris {$row}: Prospek dengan ID '{$prospekCell}' tidak ditemukan ({$rowPreview})";
                            }
                        }

                        // Parse kuantitas - integer
                        $kuantitasRaw = null;
                        if (isset($xlsHeaderMap['kuantitas'])) {
                            $col = $xlsHeaderMap['kuantitas'];
                            $kuantitasRaw = $worksheet->getCell("{$col}{$row}")->getValue();
                        } else {
                            $kuantitasRaw = $worksheet->getCell("S{$row}")->getValue();
                        }
                        $kuantitas = null;
                        if (! empty($kuantitasRaw) && is_numeric($kuantitasRaw)) {
                            $kuantitas = (int) $kuantitasRaw;
                        }

                        // For debugging convenience, prepare a short row preview for possible error messages
                        $rowPreview = 'nomor_kontainer='.($nomorKontainer ?? '-').', nama_kapal='.($namaKapal ?? '-').', no_voyage='.($noVoyage ?? '-');

                        // Handle tanggal_berangkat - convert Excel serial date to MySQL date
                        $tanggalBerangkatRaw = (isset($xlsHeaderMap['tanggal berangkat']) ? ($worksheet->getCell("{$xlsHeaderMap['tanggal berangkat']}{$row}")->getValue() ?: null) : ($worksheet->getCell("F{$row}")->getValue() ?: null));
                        $tanggalBerangkat = null;
                        if (! empty($tanggalBerangkatRaw)) {
                            try {
                                // Check if it's an Excel serial date number
                                if (is_numeric($tanggalBerangkatRaw)) {
                                    $tanggalBerangkat = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($tanggalBerangkatRaw)->format('Y-m-d');
                                } else {
                                    // Try to parse as string date
                                    $tanggalBerangkat = Carbon::parse($tanggalBerangkatRaw)->format('Y-m-d');
                                }
                            } catch (\Exception $e) {
                                \Log::warning("Baris {$row}: Gagal konversi tanggal berangkat '{$tanggalBerangkatRaw}': ".$e->getMessage());
                                $tanggalBerangkat = null;
                            }
                        }

                        // Create BL record
                        Bl::create([
                            'nomor_bl' => (isset($xlsHeaderMap['nomor bl']) ? ($worksheet->getCell("{$xlsHeaderMap['nomor bl']}{$row}")->getValue() ?: null) : ($worksheet->getCell("A{$row}")->getValue() ?: null)),
                            'nomor_kontainer' => $nomorKontainer,
                            'no_seal' => (isset($xlsHeaderMap['no seal']) ? ($worksheet->getCell("{$xlsHeaderMap['no seal']}{$row}")->getValue() ?: null) : ($worksheet->getCell("C{$row}")->getValue() ?: null)),
                            'nama_kapal' => $namaKapal,
                            'no_voyage' => $noVoyage,
                            'tanggal_berangkat' => $tanggalBerangkat,
                            'pelabuhan_asal' => (isset($xlsHeaderMap['pelabuhan asal']) ? ($worksheet->getCell("{$xlsHeaderMap['pelabuhan asal']}{$row}")->getValue() ?: null) : ($worksheet->getCell("G{$row}")->getValue() ?: null)),
                            'pelabuhan_tujuan' => (isset($xlsHeaderMap['pelabuhan tujuan']) ? ($worksheet->getCell("{$xlsHeaderMap['pelabuhan tujuan']}{$row}")->getValue() ?: null) : ($worksheet->getCell("H{$row}")->getValue() ?: null)),
                            'nama_barang' => (isset($xlsHeaderMap['nama barang']) ? ($worksheet->getCell("{$xlsHeaderMap['nama barang']}{$row}")->getValue() ?: null) : ($worksheet->getCell("I{$row}")->getValue() ?: null)),
                            'pengirim' => $pengirim ?: (isset($xlsHeaderMap['pengirim']) ? ($worksheet->getCell("{$xlsHeaderMap['pengirim']}{$row}")->getValue() ?: null) : ($worksheet->getCell("J{$row}")->getValue() ?: null)),
                            'penerima' => (isset($xlsHeaderMap['penerima']) ? ($worksheet->getCell("{$xlsHeaderMap['penerima']}{$row}")->getValue() ?: null) : ($worksheet->getCell("K{$row}")->getValue() ?: null)),
                            'alamat_pengiriman' => (isset($xlsHeaderMap['alamat pengiriman']) ? ($worksheet->getCell("{$xlsHeaderMap['alamat pengiriman']}{$row}")->getValue() ?: null) : ($worksheet->getCell("L{$row}")->getValue() ?: null)),
                            'contact_person' => (isset($xlsHeaderMap['contact person']) ? ($worksheet->getCell("{$xlsHeaderMap['contact person']}{$row}")->getValue() ?: null) : ($worksheet->getCell("M{$row}")->getValue() ?: null)),
                            'tipe_kontainer' => (isset($xlsHeaderMap['tipe kontainer']) ? ($worksheet->getCell("{$xlsHeaderMap['tipe kontainer']}{$row}")->getValue() ?: null) : ($worksheet->getCell("N{$row}")->getValue() ?: null)),
                            'size_kontainer' => $autoFilledSize['size'],
                            'tonnage' => $tonnage,
                            'volume' => $volume,
                            'satuan' => (isset($xlsHeaderMap['satuan']) ? ($worksheet->getCell("{$xlsHeaderMap['satuan']}{$row}")->getValue() ?: null) : ($worksheet->getCell("S{$row}")->getValue() ?: null)),
                            'kuantitas' => $kuantitas,
                            'term' => (isset($xlsHeaderMap['term']) ? ($worksheet->getCell("{$xlsHeaderMap['term']}{$row}")->getValue() ?: null) : ($worksheet->getCell("U{$row}")->getValue() ?: null)),
                            'supir_ob' => (isset($xlsHeaderMap['supir ob']) ? ($worksheet->getCell("{$xlsHeaderMap['supir ob']}{$row}")->getValue() ?: null) : ($worksheet->getCell("V{$row}")->getValue() ?: null)),
                            'status_bongkar' => 'Belum Bongkar',
                        ]);

                        // Imported BLs have no prospek_id. A reused container number
                        // does not prove that any existing prospek has been loaded.

                        $importedCount++;
                    } catch (\Exception $e) {
                        $errors[] = "Baris {$row}: ".$e->getMessage()." ({$rowPreview})";
                    }
                }
            }

            $message = "Berhasil import {$importedCount} data BL.";

            \Log::info('Import completed', [
                'imported' => $importedCount,
                'errors' => count($errors),
                'error_details' => $errors,
            ]);

            if (! empty($errors)) {
                $errorCount = count($errors);

                if ($importedCount > 0) {
                    // Partial success - some imported, some failed
                    \Log::warning("Partial import success: {$importedCount} imported, {$errorCount} failed");
                    $firstErrors = array_slice($errors, 0, 3);
                    $firstErrorsMsg = implode('; ', $firstErrors);
                    $moreErrors = max(0, $errorCount - count($firstErrors));
                    $detailsSummary = $firstErrorsMsg.($moreErrors > 0 ? "; dan {$moreErrors} error lainnya" : '');

                    return redirect()->route('bl.index')
                        ->with('warning', "Import selesai dengan peringatan: {$importedCount} data berhasil diimport, {$errorCount} data gagal. Contoh error: {$detailsSummary}")
                        ->with('import_errors', $errors)
                        ->with('import_warnings', $warnings);
                } else {
                    // Complete failure - nothing imported
                    \Log::error("Import completely failed: {$errorCount} errors");
                    $firstErrors = array_slice($errors, 0, 5);
                    $firstErrorsMsg = implode('; ', $firstErrors);

                    return redirect()->route('bl.index')
                        ->with('error', "Import gagal! Tidak ada data yang berhasil diimport. Total {$errorCount} error. Contoh: {$firstErrorsMsg}")
                        ->with('import_errors', $errors)
                        ->with('import_warnings', $warnings);
                }
            }

            if (empty($errors) && ! empty($warnings)) {
                // All rows imported but with non-blocking warnings (e.g., size not found). Show as a warning message.
                $warningCount = count($warnings);
                $firstWarnings = array_slice($warnings, 0, 3);
                $firstWarningsMsg = implode('; ', $firstWarnings);
                $moreWarnings = max(0, $warningCount - count($firstWarnings));
                $detailsSummary = $firstWarningsMsg.($moreWarnings > 0 ? "; dan {$moreWarnings} peringatan lainnya" : '');

                return redirect()->route('bl.index')
                    ->with('warning', "Import selesai dengan peringatan: {$importedCount} data berhasil diimport, {$warningCount} peringatan. Contoh peringatan: {$detailsSummary}")
                    ->with('import_warnings', $warnings);
            }

            \Log::info("Import fully successful: {$importedCount} records");

            return redirect()->route('bl.index')->with('success', $message);

        } catch (\Exception $e) {
            \Log::error('Import exception caught', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->back()
                ->with('error', 'Gagal import data: '.$e->getMessage())
                ->withInput();
        }
    }

    /**
     * Get unique ships for export filter
     */
    public function getShips()
    {
        $ships = Bl::whereNotNull('nama_kapal')
            ->distinct()
            ->pluck('nama_kapal')
            ->sort()
            ->values();

        return response()->json(['ships' => $ships]);
    }

    /**
     * Get voyages for specific ship
     */
    public function getVoyages(Request $request)
    {
        $voyages = Bl::where('nama_kapal', $request->nama_kapal)
            ->whereNotNull('no_voyage')
            ->distinct()
            ->pluck('no_voyage')
            ->sort()
            ->values();

        return response()->json(['voyages' => $voyages]);
    }

    /**
     * Export BL data to Excel
     */
    public function export(Request $request)
    {
        $user = Auth::user();

        $query = Bl::with(['prospek.suratJalan']);

        // Filter berdasarkan search (Matched with index logic)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nomor_bl', 'like', "%{$search}%")
                    ->orWhere('nomor_kontainer', 'like', "%{$search}%")
                    ->orWhere('no_voyage', 'like', "%{$search}%")
                    ->orWhere('nama_kapal', 'like', "%{$search}%")
                    ->orWhere('nama_barang', 'like', "%{$search}%");
            });
        }

        // Filter berdasarkan kapal (Matched with index logic)
        if ($request->filled('kapal')) {
            $kapal = trim($request->kapal);
            $kapalPattern = str_replace('.', '', $kapal);
            $query->where(DB::raw('REPLACE(nama_kapal, ".", "")'), 'LIKE', "%{$kapalPattern}%");
        }

        // Filter berdasarkan nama_kapal (Matched with index logic)
        if ($request->filled('nama_kapal')) {
            $namaKapal = trim($request->nama_kapal);
            $kapalPattern = str_replace('.', '', $namaKapal);
            $query->where(DB::raw('REPLACE(nama_kapal, ".", "")'), 'LIKE', "%{$kapalPattern}%");
        }

        // Filter berdasarkan voyage (Matched with index logic)
        if ($request->filled('voyage')) {
            $voyage = trim($request->voyage);
            $query->where('no_voyage', $voyage);
        }

        // Filter berdasarkan no_voyage (Matched with index logic)
        if ($request->filled('no_voyage')) {
            $noVoyage = trim($request->no_voyage);
            $query->where('no_voyage', $noVoyage);
        }

        // Get data
        $bls = $query->with(['createdBy', 'updatedBy', 'supir', 'prospek.suratJalan'])->orderBy('created_at', 'desc')->get();

        // Define all available columns
        $availableColumns = [
            'id' => 'ID',
            'nomor_bl' => 'Nomor BL',
            'nomor_kontainer' => 'Nomor Kontainer',
            'no_seal' => 'No Seal',
            'nama_kapal' => 'Nama Kapal',
            'no_voyage' => 'No Voyage',
            'tanggal_berangkat' => 'Tanggal Berangkat',
            'pelabuhan_asal' => 'Pelabuhan Asal',
            'pelabuhan_tujuan' => 'Pelabuhan Tujuan',
            'nama_barang' => 'Nama Barang',
            'tipe_kontainer' => 'Tipe Kontainer',
            'size_kontainer' => 'Size Kontainer',
            'tonnage' => 'Tonnage (Ton)',
            'volume' => 'Volume (m³)',
            'max_tv' => 'T/V Compare',
            'kuantitas' => 'Kuantitas',
            'satuan' => 'Satuan',
            'term' => 'Term',
            'pengirim' => 'Pengirim',
            'penerima' => 'Penerima',
            'no_surat_jalan' => 'No. Surat Jalan',
            'alamat_pengiriman' => 'Alamat Pengiriman',
            'contact_person' => 'Contact Person',
            'asal_kontainer' => 'Asal Kontainer',
            'ke' => 'Ke',
            'penerimaan' => 'Penerimaan',
            'status_bongkar' => 'Status Bongkar',
            'sudah_ob' => 'Sudah OB',
            'tanggal_ob' => 'Tanggal OB',
            'catatan_ob' => 'Catatan OB',
            'supir_ob' => 'Supir OB',
            'supir_id' => 'Supir ID',
            'sudah_tl' => 'Sudah TL',
            'prospek_id' => 'Prospek ID',
            'created_by' => 'Created By',
            'updated_by' => 'Updated By',
            'created_at' => 'Tanggal Dibuat',
            'updated_at' => 'Tanggal Update',
        ];

        // Get selected columns
        $selectedColumns = array_values(array_intersect(
            $request->input('columns', array_keys($availableColumns)),
            array_keys($availableColumns)
        ));

        // Create filename with filters
        $filename = 'bl_export_'.date('Y-m-d_H-i-s');
        if ($request->filled('nama_kapal')) {
            $filename .= '_'.str_replace(' ', '_', $request->nama_kapal);
        }
        if ($request->filled('no_voyage')) {
            $filename .= '_voyage_'.$request->no_voyage;
        }
        $filename .= '.xlsx';

        // Create Excel file
        return $this->createExcelExport($bls, $availableColumns, $selectedColumns, $filename);
    }

    /**
     * Create Excel export file
     */
    private function createExcelExport($bls, $availableColumns, $selectedColumns, $filename)
    {
        // Create new spreadsheet
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data BL');

        // Set headers
        $headers = [];
        foreach ($selectedColumns as $column) {
            $headers[] = $availableColumns[$column] ?? $column;
        }

        // Write headers to first row
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col.'1', $header);

            // Style header
            $sheet->getStyle($col.'1')->getFont()->setBold(true);
            $sheet->getStyle($col.'1')->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE6E6E6');
            $sheet->getStyle($col.'1')->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $col++;
        }

        // Write data rows
        $row = 2;
        foreach ($bls as $bl) {
            $col = 'A';
            foreach ($selectedColumns as $column) {
                $value = '';
                switch ($column) {
                    case 'tonnage':
                        $value = $bl->tonnage ? number_format($bl->tonnage, 3, '.', '') : '';
                        break;
                    case 'volume':
                        $value = $bl->volume ? number_format($bl->volume, 3, '.', '') : '';
                        break;
                    case 'max_tv':
                        $value = $bl->max_tv ? number_format($bl->max_tv, 3, '.', '') : '';
                        break;
                    case 'kuantitas':
                        $value = $bl->kuantitas ? number_format($bl->kuantitas, 0) : '';
                        break;
                    case 'sudah_ob':
                        $value = $bl->sudah_ob ? 'Ya' : 'Tidak';
                        break;
                    case 'sudah_tl':
                        $value = $bl->sudah_tl ? 'Ya' : 'Tidak';
                        break;
                    case 'tanggal_ob':
                        $value = $bl->tanggal_ob ? $bl->tanggal_ob->format('d/m/Y H:i') : '';
                        break;
                    case 'tanggal_berangkat':
                        // tanggal_berangkat is usually string, but check if it casts to date
                        $value = $bl->tanggal_berangkat ? Carbon::parse($bl->tanggal_berangkat)->format('d/m/Y') : '';
                        break;
                    case 'created_at':
                        $value = $bl->created_at ? $bl->created_at->format('d/m/Y H:i') : '';
                        break;
                    case 'updated_at':
                        $value = $bl->updated_at ? $bl->updated_at->format('d/m/Y H:i') : '';
                        break;
                    case 'alamat_pengiriman':
                        $value = $bl->alamat_pengiriman ? strip_tags($bl->alamat_pengiriman) : '';
                        break;
                    case 'no_surat_jalan':
                        $value = ($bl->prospek && $bl->prospek->suratJalan) ? $bl->prospek->suratJalan->no_surat_jalan : '';
                        break;
                    case 'created_by':
                        $value = $bl->createdBy ? $bl->createdBy->name : ($bl->created_by ?? '');
                        break;
                    case 'updated_by':
                        $value = $bl->updatedBy ? $bl->updatedBy->name : ($bl->updated_by ?? '');
                        break;
                    case 'supir_id':
                        // If we want to show the supir's name for supir_id, we can, but columns list says "Supir ID"
                        // However, user probably prefers name if available.
                        // But we also have 'supir_ob' column which is string.
                        // Let's output supir->name for supir_id if relation exists, else id.
                        $value = $bl->supir ? $bl->supir->nama : ($bl->supir_id ?? '');
                        break;
                    default:
                        // Handle all other fields safely
                        if (isset($bl->$column)) {
                            $value = $bl->$column ?? '';
                        } else {
                            $value = '';
                        }
                        break;
                }

                $sheet->setCellValue($col.$row, $value);
                $col++;
            }
            $row++;
        }

        // Auto-size columns
        foreach ($sheet->getColumnIterator() as $column) {
            $sheet->getColumnDimension($column->getColumnIndex())->setAutoSize(true);
        }

        // Create Excel writer
        $writer = new Xlsx($spreadsheet);

        // Set headers for download
        $filename = 'BL_Export_'.date('Y-m-d_H-i-s').'.xlsx';

        return response()->stream(function () use ($writer) {
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment;filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Get container size from stock_kontainers or kontainers table
     */
    private function getContainerSize($nomorKontainer, $sizeFromFile = null)
    {
        // Skip auto-fill for auto-generated cargo containers (case-insensitive)
        if (stripos($nomorKontainer, 'cargo') !== false || stripos($nomorKontainer, 'kargo') !== false) {
            return [
                'size' => ! empty($sizeFromFile) ? trim($sizeFromFile) : null,
                'warning' => null,
            ];
        }

        \Log::info("Searching container size for: {$nomorKontainer}");

        // First, try to find in stock_kontainers table
        $stockKontainer = StockKontainer::where('nomor_seri_gabungan', $nomorKontainer)->first();

        if (! $stockKontainer) {
            // Try searching by parts if the number is formatted or needs parsing
            $cleanNomor = str_replace([' ', '-'], '', $nomorKontainer);
            \Log::info("Clean nomor: {$cleanNomor}, length: ".strlen($cleanNomor));

            if (strlen($cleanNomor) === 11) {
                // Standard format: ABCD1234567 (4+6+1)
                $awalan = substr($cleanNomor, 0, 4);
                $seri = substr($cleanNomor, 4, 6);
                $akhiran = substr($cleanNomor, 10, 1);
            } elseif (strlen($cleanNomor) === 10) {
                // Alternative format: ABCD123456 (4+5+1)
                $awalan = substr($cleanNomor, 0, 4);
                $seri = substr($cleanNomor, 4, 5);
                $akhiran = substr($cleanNomor, 9, 1);
            } else {
                \Log::info('Unsupported nomor format length: '.strlen($cleanNomor));
                $awalan = $seri = $akhiran = null;
            }

            if ($awalan && $seri && $akhiran) {
                \Log::info("Searching by parts: awalan={$awalan}, seri={$seri}, akhiran={$akhiran}");

                $stockKontainer = StockKontainer::where('awalan_kontainer', $awalan)
                    ->where('nomor_seri_kontainer', $seri)
                    ->where('akhiran_kontainer', $akhiran)
                    ->first();
            }
        }

        if ($stockKontainer) {
            \Log::info('Found in stock_kontainers: '.($stockKontainer->ukuran ?? 'NULL'));

            return [
                'size' => ! empty($sizeFromFile) ? trim($sizeFromFile) : $stockKontainer->ukuran,
                'warning' => null,
            ];
        }

        // If not found in stock_kontainers, try kontainers table
        // Note: kontainers table uses 'nomor_seri_gabungan' and 'ukuran' columns
        $kontainer = Kontainer::where('nomor_seri_gabungan', $nomorKontainer)->first();

        if (! $kontainer) {
            // Try searching by parts
            $cleanNomor = str_replace([' ', '-'], '', $nomorKontainer);

            if (strlen($cleanNomor) === 11) {
                $awalan = substr($cleanNomor, 0, 4);
                $seri = substr($cleanNomor, 4, 6);
                $akhiran = substr($cleanNomor, 10, 1);
            } elseif (strlen($cleanNomor) === 10) {
                $awalan = substr($cleanNomor, 0, 4);
                $seri = substr($cleanNomor, 4, 5);
                $akhiran = substr($cleanNomor, 9, 1);
            } else {
                $awalan = $seri = $akhiran = null;
            }

            if ($awalan && $seri && $akhiran) {
                $kontainer = Kontainer::where('awalan_kontainer', $awalan)
                    ->where('nomor_seri_kontainer', $seri)
                    ->where('akhiran_kontainer', $akhiran)
                    ->first();
            }
        }

        if ($kontainer) {
            \Log::info('Found in kontainers: '.($kontainer->ukuran ?? 'NULL'));

            return [
                'size' => ! empty($sizeFromFile) ? trim($sizeFromFile) : $kontainer->ukuran,
                'warning' => null,
            ];
        }

        \Log::warning("Container size not found for: {$nomorKontainer}");

        // If container not found in either table, do not stop import — return the size from file if provided, otherwise null, and a warning
        return [
            'size' => ! empty($sizeFromFile) ? trim($sizeFromFile) : null,
            'warning' => 'not_found_in_db',
        ];
    }

    /**
     * Bulk update Volume and Tonnage for BL records based on Tanda Terima components.
     */
    public function bulkUpdateVolumeTonnage(Request $request)
    {
        $user = Auth::user();
        if (! in_array($user->role, ['admin', 'user_admin'])) {
            $hasPermission = DB::table('user_permissions')
                ->join('permissions', 'user_permissions.permission_id', '=', 'permissions.id')
                ->where('user_permissions.user_id', $user->id)
                ->where('permissions.name', 'bl-edit')
                ->exists();
            if (! $hasPermission) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
        }

        $request->validate([
            'ids' => 'required_without:all_filtered|array',
            'ids.*' => 'exists:bls,id',
            'all_filtered' => 'nullable|boolean',
            'nama_kapal' => 'required_if:all_filtered,true|string',
            'no_voyage' => 'required_if:all_filtered,true|string',
        ]);

        try {
            if ($request->all_filtered) {
                $nama_kapal = $request->nama_kapal;
                $no_voyage = $request->no_voyage;

                // Use same flexible logic as index()
                $kapalPattern = str_replace('.', '', $nama_kapal);
                $bls = Bl::where(function ($q) use ($nama_kapal, $kapalPattern) {
                    $q->where('nama_kapal', $nama_kapal)
                        ->orWhere(DB::raw('REPLACE(nama_kapal, ".", "")'), 'LIKE', "%{$kapalPattern}%");
                })
                    ->where('no_voyage', $no_voyage)
                    ->get();

                Log::info('BulkUpdateTV AllFiltered: Found '.$bls->count()." BL records for {$nama_kapal} Voy {$no_voyage}");
            } else {
                $ids = $request->ids;
                $bls = Bl::whereIn('id', $ids)->get();
            }

            $updatedCount = 0;
            $notFoundCount = 0;

            foreach ($bls as $bl) {
                $foundData = null;

                // Priority 1: Direct link via Prospek -> Tanda Terima (FCL)
                if ($bl->prospek && $bl->prospek->tanda_terima_id) {
                    $tt = \App\Models\TandaTerima::find($bl->prospek->tanda_terima_id);
                    if ($tt && ($tt->tonase > 0 || $tt->meter_kubik > 0)) {
                        $foundData = [
                            'tonnage' => $tt->tonase,
                            'volume' => $tt->meter_kubik,
                        ];
                    }
                }

                if (! $foundData) {
                    $nomorKontainer = $bl->nomor_kontainer;
                    if (! $nomorKontainer) {
                        continue;
                    }

                    $pengirim = $bl->pengirim ?: ($bl->prospek ? $bl->prospek->pt_pengirim : null);

                    // Fallback to matching by container and pengirim

                    // 2. Check Tanda Terima LCL
                    $ttLclItem = \DB::table('tanda_terimas_lcl as tt')
                        ->join('tanda_terima_lcl_kontainer_pivot as pivot', 'tt.id', '=', 'pivot.tanda_terima_lcl_id')
                        ->join('tanda_terima_lcl_items as items', 'tt.id', '=', 'items.tanda_terima_lcl_id')
                        ->select(
                            \DB::raw('COALESCE(SUM(items.tonase), 0) as total_tonnage'),
                            \DB::raw('COALESCE(SUM(items.meter_kubik), 0) as total_volume')
                        )
                        ->where('pivot.nomor_kontainer', $nomorKontainer)
                        ->when($pengirim, function ($q) use ($pengirim) {
                            return $q->where('tt.nama_pengirim', 'like', "%{$pengirim}%");
                        })
                        ->groupBy('tt.id')
                        ->orderBy('tt.created_at', 'desc')
                        ->first();

                    if ($ttLclItem && ($ttLclItem->total_tonnage > 0 || $ttLclItem->total_volume > 0)) {
                        $foundData = [
                            'tonnage' => $ttLclItem->total_tonnage,
                            'volume' => $ttLclItem->total_volume,
                        ];
                    }

                    // 3. Check Tanda Terima Tanpa Surat Jalan
                    if (! $foundData) {
                        $tttsj = \DB::table('tanda_terima_tanpa_surat_jalan')
                            ->where('no_kontainer', $nomorKontainer)
                            ->when($pengirim, function ($q) use ($pengirim) {
                                return $q->where('pengirim', 'like', "%{$pengirim}%");
                            })
                            ->orderBy('created_at', 'desc')
                            ->first();

                        if ($tttsj && ($tttsj->tonase > 0 || $tttsj->meter_kubik > 0)) {
                            $foundData = [
                                'tonnage' => $tttsj->tonase,
                                'volume' => $tttsj->meter_kubik,
                            ];
                        }
                    }

                    // 4. Regular Tanda Terima (last resort if not linked via prospek)
                    if (! $foundData) {
                        $tt = \DB::table('tanda_terimas')
                            ->where('no_kontainer', $nomorKontainer)
                            ->when($pengirim, function ($q) use ($pengirim) {
                                return $q->where('pengirim', 'like', "%{$pengirim}%");
                            })
                            ->orderBy('created_at', 'desc')
                            ->first();

                        if ($tt && ($tt->tonase > 0 || $tt->meter_kubik > 0)) {
                            $foundData = [
                                'tonnage' => $tt->tonase,
                                'volume' => $tt->meter_kubik,
                            ];
                        }
                    }
                }

                if ($foundData) {
                    $bl->update([
                        'tonnage' => $foundData['tonnage'],
                        'volume' => $foundData['volume'],
                    ]);
                    $updatedCount++;
                } else {
                    $notFoundCount++;
                }
            }

            return response()->json([
                'success' => true,
                'message' => "Proses selesai. {$updatedCount} data BL diperbarui. ".($notFoundCount > 0 ? "{$notFoundCount} data tidak ditemukan referensinya." : ''),
            ]);

        } catch (\Exception $e) {
            \Log::error('Error in bulkUpdateVolumeTonnage: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show the form for editing the specified BL.
     */
    public function edit(Bl $bl)
    {
        $user = Auth::user();

        return view('bl.edit', compact('bl'));
    }

    /**
     * Update the specified BL in storage.
     */
    public function update(Request $request, Bl $bl)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'nomor_bl' => 'nullable|string|max:255',
            'nomor_kontainer' => 'nullable|string|max:255',
            'no_seal' => 'nullable|string|max:255',
            'tipe_kontainer' => 'nullable|string|max:255',
            'size_kontainer' => 'nullable|in:20,40,45',
            'no_voyage' => 'nullable|string|max:255',
            'nama_kapal' => 'nullable|string|max:255',
            'tanggal_berangkat' => 'nullable|date',
            'pelabuhan_asal' => 'nullable|string|max:255',
            'pelabuhan_tujuan' => 'nullable|string|max:255',
            'nama_barang' => 'nullable|string',
            'pengirim' => 'nullable|string|max:255',
            'penerima' => 'nullable|string|max:255',
            'alamat_pengiriman' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'tonnage' => 'nullable|numeric',
            'volume' => 'nullable|numeric',
            'satuan' => 'nullable|string|max:50',
            'term' => 'nullable|string|max:255',
            'kuantitas' => 'nullable|string|max:255',
            'status_bongkar' => 'nullable|in:Sudah Bongkar,Belum Bongkar',
        ]);

        try {
            $validated['updated_by'] = $user->id;
            $bl->update($validated);

            return redirect()->route('bl.show', $bl)->with('success', 'Data BL berhasil diupdate.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengupdate data BL: '.$e->getMessage())->withInput();
        }
    }

    /**
     * Remove the specified BL from storage.
     */
    public function destroy(Request $request, Bl $bl)
    {
        $user = Auth::user();

        // Check permission
        if (! in_array($user->role, ['admin', 'user_admin'])) {
            $hasPermission = DB::table('user_permissions')
                ->join('permissions', 'user_permissions.permission_id', '=', 'permissions.id')
                ->where('user_permissions.user_id', $user->id)
                ->where('permissions.name', 'bl-delete')
                ->exists();

            if (! $hasPermission) {
                return redirect()->back()->with('error', 'Tidak memiliki akses untuk menghapus data BL');
            }
        }

        try {
            $nomorBl = $bl->nomor_bl ?? 'BL #'.$bl->id;
            $bl->delete();

            return redirect()->route('bl.index', $request->query())->with('success', "Data BL {$nomorBl} berhasil dihapus.");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus data BL: '.$e->getMessage());
        }
    }

    /**
     * Show the selection form for Rekap Bongkaran.
     */
    public function rekapBongkaranSelect()
    {
        $user = Auth::user();

        // Get ships from master data
        $masterKapals = MasterKapal::orderBy('nama_kapal')->get();

        return view('bl.rekap_bongkaran_select', compact('masterKapals'));
    }

    /**
     * Show the Rekap Bongkaran report.
     */
    public function rekapBongkaran(Request $request)
    {
        $user = Auth::user();

        $namaKapal = $request->get('nama_kapal');
        $noVoyage = $request->get('no_voyage');
        $estimasiTibaInput = $request->get('estimasi_tiba');
        $tanggalBerangkatInput = $request->get('tanggal_berangkat');
        $jenisTanggal = $request->get('jenis_tanggal', 'estimasi_tiba');

        if (! $namaKapal || ! $noVoyage) {
            return redirect()->route('bl.rekap-bongkaran.select')->with('error', 'Silakan pilih kapal dan voyage terlebih dahulu');
        }

        // Hapus "KM." atau "KM" dari awal nama kapal untuk pencarian yang lebih fleksibel
        $kapalClean = preg_replace('/^KM\.?\s*/i', '', $namaKapal);

        if ($request->filled('estimasi_tiba')) {
            \App\Models\Manifest::where(function ($query) use ($namaKapal, $kapalClean) {
                $query->where('nama_kapal', $namaKapal)
                    ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
            })
                ->where('no_voyage', $noVoyage)
                ->update(['estimasi_tiba' => $estimasiTibaInput]);
        }

        if ($request->filled('tanggal_berangkat')) {
            \App\Models\Manifest::where(function ($query) use ($namaKapal, $kapalClean) {
                $query->where('nama_kapal', $namaKapal)
                    ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
            })
                ->where('no_voyage', $noVoyage)
                ->update(['tanggal_berangkat' => $tanggalBerangkatInput]);
        }

        $bls = \App\Models\Manifest::where(function ($query) use ($namaKapal, $kapalClean) {
            $query->where('nama_kapal', $namaKapal)
                ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
        })
            ->where('no_voyage', $noVoyage)
            ->get();

        // Fetch details from PergerakanKapal
        $pergerakan = \App\Models\PergerakanKapal::where(function ($q) use ($namaKapal, $kapalClean) {
            $q->where('nama_kapal', $namaKapal)
                ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
        })
            ->where('voyage', $noVoyage)
            ->first();

        $estTiba = '-';
        $labelTanggal = 'ESTIMASI TIBA';

        if ($jenisTanggal === 'tanggal_berangkat') {
            $labelTanggal = 'TANGGAL BERANGKAT';
            if ($bls->count() > 0 && $bls->first()->tanggal_berangkat) {
                $estTiba = \Carbon\Carbon::parse($bls->first()->tanggal_berangkat)->translatedFormat('d F Y');
            } elseif ($pergerakan && $pergerakan->tanggal_berangkat) {
                $estTiba = \Carbon\Carbon::parse($pergerakan->tanggal_berangkat)->translatedFormat('d F Y');
            }
        } else {
            if ($bls->count() > 0 && $bls->first()->estimasi_tiba) {
                $estTiba = \Carbon\Carbon::parse($bls->first()->estimasi_tiba)->translatedFormat('d F Y');
            } elseif ($pergerakan && $pergerakan->tanggal_sandar) {
                $estTiba = $pergerakan->tanggal_sandar->translatedFormat('d F Y');
            } elseif ($bls->count() > 0) {
                $firstBl = $bls->first();
                if ($firstBl->tanggal_berangkat) {
                    $estTiba = \Carbon\Carbon::parse($firstBl->tanggal_berangkat)->translatedFormat('d F Y');
                }
            }
        }

        $dari = '-';
        if ($pergerakan && $pergerakan->tujuan_asal) {
            $dari = $pergerakan->tujuan_asal;
        } elseif ($bls->count() > 0) {
            $dari = $bls->first()->pelabuhan_asal ?: '-';
        }

        // Grouping the items
        $items = $bls->groupBy(function ($item) {
            $isCargo = ($item->tipe_kontainer === 'CARGO' || empty($item->size_kontainer));
            if ($isCargo) {
                return $this->rekapBongkaranCargoGroupKey($item);
            } else {
                $barangUpper = strtoupper($item->nama_barang ?? '');
                $isEmpty = str_contains($barangUpper, 'EMPTY') || ($item->tipe_kontainer == 'FCL' && (empty($item->nomor_kontainer) || str_starts_with($item->nomor_kontainer, 'CARGO-')));

                $size = trim(str_ireplace(['ft', 'feet', ' '], '', $item->size_kontainer ?? ''));
                if (empty($size)) {
                    $size = '20';
                }

                $status = $isEmpty ? 'empty' : 'full';

                return 'container|'.$size.'|'.$status;
            }
        })->map(function ($group, $key) {
            $parts = explode('|', $key);
            $type = $parts[0];

            if ($type === 'cargo') {
                $totalKuantitas = $group->sum('kuantitas') ?: $group->count();

                $distinctNames = $group->pluck('nama_barang')
                    ->filter()
                    ->map(fn ($n) => trim($n))
                    ->unique()
                    ->values();

                if ($distinctNames->count() > 1) {
                    $namaBarang = $distinctNames->implode(', ');
                    if (strlen($namaBarang) > 150) {
                        $namaBarang = substr($namaBarang, 0, 147).'...';
                    }
                } else {
                    $namaBarang = $distinctNames->first() ?: 'Cargo';
                }

                $satuan = preg_match('/\bmobil\b/i', $namaBarang) ? 'Unit' : 'Colly';

                $totalVolume = $group->sum('volume');
                $totalTonnage = $group->sum('tonnage');
                $volumeDecimals = $this->rekapBongkaranDecimalPlaces($group, 'volume');
                $tonnageDecimals = $this->rekapBongkaranDecimalPlaces($group, 'tonnage');

                $amount = null;
                $unit = '';
                $amountDecimals = 0;

                $safeKey = md5($key);
                $choice = request()->input("choices.$safeKey") ?: $group->first()->rekap_bongkaran_unit;

                if ($choice === 'm3' || ($choice !== 'ton' && $totalVolume > 0)) {
                    $amount = $totalVolume;
                    $unit = 'm3';
                    $amountDecimals = $volumeDecimals;
                } elseif ($choice === 'ton' || ($choice !== 'm3' && $totalTonnage > 0)) {
                    $amount = $totalTonnage;
                    $unit = 'ton';
                    $amountDecimals = $tonnageDecimals;
                }

                return [
                    'key' => $safeKey,
                    'is_cargo' => true,
                    'nomor_bl' => $group->first()->nomor_bl ?? '',
                    'kuantitas' => $totalKuantitas,
                    'satuan' => $satuan,
                    'nama_barang' => $namaBarang,
                    'amount' => $amount,
                    'unit' => $unit,
                    'tonnage' => $totalTonnage,
                    'volume' => $totalVolume,
                    'tonnage_decimals' => $tonnageDecimals,
                    'volume_decimals' => $volumeDecimals,
                    'amount_decimals' => $amountDecimals,
                ];
            } else {
                $size = $parts[1];
                $status = $parts[2];

                if ($status === 'empty') {
                    $totalKuantitas = $group->count();
                } else {
                    // For containers, count unique container numbers (LCL is counted as 1 container)
                    $uniqueContainers = $group->whereNotNull('nomor_kontainer')->where('nomor_kontainer', '!=', '')->pluck('nomor_kontainer')->unique()->count();
                    $emptyContainers = $group->filter(function ($item) {
                        return empty($item->nomor_kontainer) || $item->nomor_kontainer === '-';
                    })->count();
                    $totalKuantitas = $uniqueContainers + $emptyContainers;
                }

                $namaBarang = ($status === 'empty') ? "Container Kosong {$size} feet" : "Container Full {$size} feet";
                $satuan = 'Unit';

                $safeKey = md5($key);

                return [
                    'key' => $safeKey,
                    'is_cargo' => false,
                    'kuantitas' => $totalKuantitas,
                    'satuan' => $satuan,
                    'nama_barang' => $namaBarang,
                    'amount' => null,
                    'unit' => '',
                ];
            }
        })->values();

        // -----------------------------------------------------------------------
        // Sort: Other Cargo first, then Forklift, then Containers
        // -----------------------------------------------------------------------
        $items = $items->sortBy(function ($item) {
            $nomor = $item['nomor_bl'] ?? '';
            if ($nomor === '' || $nomor === '-') {
                return 999999;
            }

            preg_match('/\d+/', $nomor, $matches);

            return isset($matches[0]) ? (int) $matches[0] : 999998;
        })->sortBy(function ($item) {
            $namaBarang = $item['nama_barang'] ?? '';
            $isContainer = stripos($namaBarang, 'Container') !== false;
            $isForklift = stripos($namaBarang, 'forklift') !== false;

            if ($isContainer) {
                return 3;
            }
            if ($isForklift) {
                return 2;
            }

            return 1;
        })->values();

        $totalAmount = $items->sum('amount');
        $totalDecimals = $items->max('amount_decimals') ?? 0;

        return view('bl.rekap_bongkaran', compact('namaKapal', 'noVoyage', 'dari', 'estTiba', 'labelTanggal', 'items', 'totalAmount', 'totalDecimals'));
    }

    private function rekapBongkaranDecimalPlaces($group, string $field): int
    {
        return min(3, $group->pluck($field)->map(function ($value) {
            $parts = explode('.', (string) $value, 2);

            return isset($parts[1]) ? strlen($parts[1]) : 0;
        })->max() ?? 0);
    }

    private function rekapBongkaranCargoGroupKey($item): string
    {
        $pengirim = strtoupper(trim(preg_replace('/\s+/', ' ', $item->pengirim ?? '')));
        $groupKey = $pengirim !== ''
            ? 'pengirim|'.$pengirim
            : 'nama|'.strtoupper(trim(preg_replace('/\s+/', ' ', $item->nama_barang ?: 'Cargo')));

        return 'cargo|'.$groupKey.'|colly';
    }

    public function saveRekapBongkaranUnits(Request $request)
    {
        $validated = $request->validate([
            'nama_kapal' => 'required|string',
            'no_voyage' => 'required|string',
            'choices' => 'required|array',
            'choices.*' => 'nullable|in:ton,m3',
        ]);

        $kapalClean = preg_replace('/^KM\.?\s*/i', '', $validated['nama_kapal']);
        $manifests = \App\Models\Manifest::where(function ($query) use ($validated, $kapalClean) {
            $query->where('nama_kapal', $validated['nama_kapal'])
                ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
        })->where('no_voyage', $validated['no_voyage'])->get();

        $cargoGroups = $manifests
            ->filter(fn ($item) => $item->tipe_kontainer === 'CARGO' || empty($item->size_kontainer))
            ->groupBy(fn ($item) => md5($this->rekapBongkaranCargoGroupKey($item)));

        foreach ($cargoGroups as $key => $group) {
            if (in_array($validated['choices'][$key] ?? null, ['ton', 'm3'], true)) {
                \App\Models\Manifest::whereIn('id', $group->pluck('id')->all())
                    ->update(['rekap_bongkaran_unit' => $validated['choices'][$key]]);
            }
        }

        return redirect()->route('bl.rekap-bongkaran', [
            'nama_kapal' => $validated['nama_kapal'],
            'no_voyage' => $validated['no_voyage'],
        ])->with('success', 'Pilihan Ton/M3 berhasil disimpan untuk perhitungan CARGO Buruh.');
    }

    /**
     * Show the Rekap Bongkaran report for print.
     */
    public function rekapBongkaranPrint(Request $request)
    {
        $user = Auth::user();

        $namaKapal = $request->get('nama_kapal');
        $noVoyage = $request->get('no_voyage');
        $estimasiTibaInput = $request->get('estimasi_tiba');
        $tanggalBerangkatInput = $request->get('tanggal_berangkat');
        $jenisTanggal = $request->get('jenis_tanggal', 'estimasi_tiba');

        if (! $namaKapal || ! $noVoyage) {
            return redirect()->route('bl.rekap-bongkaran.select')->with('error', 'Silakan pilih kapal dan voyage terlebih dahulu');
        }

        // Hapus "KM." atau "KM" dari awal nama kapal untuk pencarian yang lebih fleksibel
        $kapalClean = preg_replace('/^KM\.?\s*/i', '', $namaKapal);

        $bls = \App\Models\Manifest::where(function ($query) use ($namaKapal, $kapalClean) {
            $query->where('nama_kapal', $namaKapal)
                ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
        })
            ->where('no_voyage', $noVoyage)
            ->get();

        // Fetch details from PergerakanKapal
        $pergerakan = \App\Models\PergerakanKapal::where(function ($q) use ($namaKapal, $kapalClean) {
            $q->where('nama_kapal', $namaKapal)
                ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
        })
            ->where('voyage', $noVoyage)
            ->first();

        $estTiba = '-';
        $labelTanggal = 'ESTIMASI TIBA';

        if ($jenisTanggal === 'tanggal_berangkat') {
            $labelTanggal = 'TANGGAL BERANGKAT';
            if ($bls->count() > 0 && $bls->first()->tanggal_berangkat) {
                $estTiba = \Carbon\Carbon::parse($bls->first()->tanggal_berangkat)->translatedFormat('d F Y');
            } elseif ($pergerakan && $pergerakan->tanggal_berangkat) {
                $estTiba = \Carbon\Carbon::parse($pergerakan->tanggal_berangkat)->translatedFormat('d F Y');
            }
        } else {
            if ($bls->count() > 0 && $bls->first()->estimasi_tiba) {
                $estTiba = \Carbon\Carbon::parse($bls->first()->estimasi_tiba)->translatedFormat('d F Y');
            } elseif ($pergerakan && $pergerakan->tanggal_sandar) {
                $estTiba = $pergerakan->tanggal_sandar->translatedFormat('d F Y');
            } elseif ($bls->count() > 0) {
                $firstBl = $bls->first();
                if ($firstBl->tanggal_berangkat) {
                    $estTiba = \Carbon\Carbon::parse($firstBl->tanggal_berangkat)->translatedFormat('d F Y');
                }
            }
        }

        $dari = '-';
        if ($pergerakan && $pergerakan->tujuan_asal) {
            $dari = $pergerakan->tujuan_asal;
        } elseif ($bls->count() > 0) {
            $dari = $bls->first()->pelabuhan_asal ?: '-';
        }

        // Grouping the items
        $items = $bls->groupBy(function ($item) {
            $isCargo = ($item->tipe_kontainer === 'CARGO' || empty($item->size_kontainer));
            if ($isCargo) {
                // Standarisasi pengirim untuk grouping (huruf besar semua, hapus spasi berlebih)
                return $this->rekapBongkaranCargoGroupKey($item);
            } else {
                $barangUpper = strtoupper($item->nama_barang ?? '');
                $isEmpty = str_contains($barangUpper, 'EMPTY') || ($item->tipe_kontainer == 'FCL' && (empty($item->nomor_kontainer) || str_starts_with($item->nomor_kontainer, 'CARGO-')));

                $size = trim(str_ireplace(['ft', 'feet', ' '], '', $item->size_kontainer ?? ''));
                if (empty($size)) {
                    $size = '20';
                }

                $status = $isEmpty ? 'empty' : 'full';

                return 'container|'.$size.'|'.$status;
            }
        })->map(function ($group, $key) {
            $parts = explode('|', $key);
            $type = $parts[0];

            if ($type === 'cargo') {
                $totalKuantitas = $group->sum('kuantitas') ?: $group->count();

                $distinctNames = $group->pluck('nama_barang')
                    ->filter()
                    ->map(fn ($n) => trim($n))
                    ->unique()
                    ->values();

                if ($distinctNames->count() > 1) {
                    $namaBarang = $distinctNames->implode(', ');
                    if (strlen($namaBarang) > 150) {
                        $namaBarang = substr($namaBarang, 0, 147).'...';
                    }
                } else {
                    $namaBarang = $distinctNames->first() ?: 'Cargo';
                }

                $satuan = preg_match('/\bmobil\b/i', $namaBarang) ? 'Unit' : 'Colly';

                $totalVolume = $group->sum('volume');
                $totalTonnage = $group->sum('tonnage');
                $volumeDecimals = $this->rekapBongkaranDecimalPlaces($group, 'volume');
                $tonnageDecimals = $this->rekapBongkaranDecimalPlaces($group, 'tonnage');

                $amount = null;
                $unit = '';
                $amountDecimals = 0;

                $safeKey = md5($key);
                $choice = request()->input("choices.$safeKey") ?: $group->first()->rekap_bongkaran_unit;

                if ($choice === 'm3' || ($choice !== 'ton' && $totalVolume > 0)) {
                    $amount = $totalVolume;
                    $unit = 'm3';
                    $amountDecimals = $volumeDecimals;
                } elseif ($choice === 'ton' || ($choice !== 'm3' && $totalTonnage > 0)) {
                    $amount = $totalTonnage;
                    $unit = 'ton';
                    $amountDecimals = $tonnageDecimals;
                }

                return [
                    'key' => $safeKey,
                    'is_cargo' => true,
                    'nomor_bl' => $group->first()->nomor_bl ?? '',
                    'kuantitas' => $totalKuantitas,
                    'satuan' => $satuan,
                    'nama_barang' => $namaBarang,
                    'amount' => $amount,
                    'unit' => $unit,
                    'tonnage' => $totalTonnage,
                    'volume' => $totalVolume,
                    'tonnage_decimals' => $tonnageDecimals,
                    'volume_decimals' => $volumeDecimals,
                    'amount_decimals' => $amountDecimals,
                ];
            } else {
                $size = $parts[1];
                $status = $parts[2];

                if ($status === 'empty') {
                    $totalKuantitas = $group->count();
                } else {
                    // For containers, count unique container numbers (LCL is counted as 1 container)
                    $uniqueContainers = $group->whereNotNull('nomor_kontainer')->where('nomor_kontainer', '!=', '')->pluck('nomor_kontainer')->unique()->count();
                    $emptyContainers = $group->filter(function ($item) {
                        return empty($item->nomor_kontainer) || $item->nomor_kontainer === '-';
                    })->count();
                    $totalKuantitas = $uniqueContainers + $emptyContainers;
                }

                $namaBarang = ($status === 'empty') ? "Container Kosong {$size} feet" : "Container Full {$size} feet";
                $satuan = 'Unit';

                $safeKey = md5($key);

                return [
                    'key' => $safeKey,
                    'is_cargo' => false,
                    'kuantitas' => $totalKuantitas,
                    'satuan' => $satuan,
                    'nama_barang' => $namaBarang,
                    'amount' => null,
                    'unit' => '',
                    'tonnage' => null,
                    'volume' => null,
                ];
            }
        })->values();

        // -----------------------------------------------------------------------
        // Sort: Other Cargo first, then Forklift, then Containers
        // -----------------------------------------------------------------------
        $items = $items->sortBy(function ($item) {
            $nomor = $item['nomor_bl'] ?? '';
            if ($nomor === '' || $nomor === '-') {
                return 999999;
            }

            preg_match('/\d+/', $nomor, $matches);

            return isset($matches[0]) ? (int) $matches[0] : 999998;
        })->sortBy(function ($item) {
            $namaBarang = $item['nama_barang'] ?? '';
            $isContainer = stripos($namaBarang, 'Container') !== false;
            $isForklift = stripos($namaBarang, 'forklift') !== false;

            if ($isContainer) {
                return 3;
            }
            if ($isForklift) {
                return 2;
            }

            return 1;
        })->values();

        $totalAmount = $items->sum('amount');

        $totalDecimals = $items->max('amount_decimals') ?? 0;

        return view('bl.rekap_bongkaran_print', compact('namaKapal', 'noVoyage', 'dari', 'estTiba', 'labelTanggal', 'items', 'totalAmount', 'totalDecimals'));
    }

    /**
     * Show the selection form for Rekap Bongkaran Perincian.
     */
    public function rekapBongkaranPerincianSelect()
    {
        $user = Auth::user();

        // Get ships from master data
        $masterKapals = MasterKapal::orderBy('nama_kapal')->get();

        return view('bl.rekap_bongkaran_perincian_select', compact('masterKapals'));
    }

    /**
     * Show the Rekap Bongkaran Perincian report.
     */
    public function rekapBongkaranPerincian(Request $request)
    {
        $user = Auth::user();

        $namaKapal = $request->get('nama_kapal');
        $noVoyage = $request->get('no_voyage');
        $estimasiTibaInput = $request->get('estimasi_tiba');
        $tanggalBerangkatInput = $request->get('tanggal_berangkat');
        $jenisTanggal = $request->get('jenis_tanggal', 'estimasi_tiba');

        if (! $namaKapal || ! $noVoyage) {
            return redirect()->route('bl.rekap-bongkaran-perincian.select')->with('error', 'Silakan pilih kapal dan voyage terlebih dahulu');
        }

        // Hapus "KM." atau "KM" dari awal nama kapal untuk pencarian yang lebih fleksibel
        $kapalClean = preg_replace('/^KM\.?\s*/i', '', $namaKapal);

        if ($request->filled('estimasi_tiba')) {
            \App\Models\Manifest::where(function ($query) use ($namaKapal, $kapalClean) {
                $query->where('nama_kapal', $namaKapal)
                    ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
            })
                ->where('no_voyage', $noVoyage)
                ->update(['estimasi_tiba' => $estimasiTibaInput]);
        }

        if ($request->filled('tanggal_berangkat')) {
            \App\Models\Manifest::where(function ($query) use ($namaKapal, $kapalClean) {
                $query->where('nama_kapal', $namaKapal)
                    ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
            })
                ->where('no_voyage', $noVoyage)
                ->update(['tanggal_berangkat' => $tanggalBerangkatInput]);
        }

        $bls = \App\Models\Manifest::where(function ($query) use ($namaKapal, $kapalClean) {
            $query->where('nama_kapal', $namaKapal)
                ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
        })
            ->where('no_voyage', $noVoyage)
            ->get();

        // Fetch details from PergerakanKapal
        $pergerakan = \App\Models\PergerakanKapal::where(function ($q) use ($namaKapal, $kapalClean) {
            $q->where('nama_kapal', $namaKapal)
                ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
        })
            ->where('voyage', $noVoyage)
            ->first();

        $estTiba = '-';
        $labelTanggal = 'ESTIMASI TIBA';

        if ($jenisTanggal === 'tanggal_berangkat') {
            $labelTanggal = 'TANGGAL BERANGKAT';
            if ($bls->count() > 0 && $bls->first()->tanggal_berangkat) {
                $estTiba = \Carbon\Carbon::parse($bls->first()->tanggal_berangkat)->translatedFormat('d F Y');
            } elseif ($pergerakan && $pergerakan->tanggal_berangkat) {
                $estTiba = \Carbon\Carbon::parse($pergerakan->tanggal_berangkat)->translatedFormat('d F Y');
            }
        } else {
            if ($bls->count() > 0 && $bls->first()->estimasi_tiba) {
                $estTiba = \Carbon\Carbon::parse($bls->first()->estimasi_tiba)->translatedFormat('d F Y');
            } elseif ($pergerakan && $pergerakan->tanggal_sandar) {
                $estTiba = $pergerakan->tanggal_sandar->translatedFormat('d F Y');
            } elseif ($bls->count() > 0) {
                $firstBl = $bls->first();
                if ($firstBl->tanggal_berangkat) {
                    $estTiba = \Carbon\Carbon::parse($firstBl->tanggal_berangkat)->translatedFormat('d F Y');
                }
            }
        }

        $dari = '-';
        if ($pergerakan && $pergerakan->tujuan_asal) {
            $dari = $pergerakan->tujuan_asal;
        } elseif ($bls->count() > 0) {
            $dari = $bls->first()->pelabuhan_asal ?: '-';
        }

        // Grouping the items (cargo grouped by BL prefix, containers grouped by size/status)
        $items = $this->buildRekapBongkaranPerincianItems($bls);

        $totalAmount = $items->sum('amount');

        return view('bl.rekap_bongkaran_perincian', compact('namaKapal', 'noVoyage', 'dari', 'estTiba', 'labelTanggal', 'items', 'totalAmount'));
    }

    /**
     * Show the Rekap Bongkaran Perincian report for print.
     */
    public function rekapBongkaranPerincianPrint(Request $request)
    {
        $user = Auth::user();

        $namaKapal = $request->get('nama_kapal');
        $noVoyage = $request->get('no_voyage');

        $estimasiTibaInput = $request->get('estimasi_tiba');
        $tanggalBerangkatInput = $request->get('tanggal_berangkat');
        $jenisTanggal = $request->get('jenis_tanggal', 'estimasi_tiba');

        if (! $namaKapal || ! $noVoyage) {
            return redirect()->route('bl.rekap-bongkaran-perincian.select')->with('error', 'Silakan pilih kapal dan voyage terlebih dahulu');
        }

        // Hapus "KM." atau "KM" dari awal nama kapal untuk pencarian yang lebih fleksibel
        $kapalClean = preg_replace('/^KM\.?\s*/i', '', $namaKapal);

        if ($request->filled('estimasi_tiba')) {
            \App\Models\Manifest::where(function ($query) use ($namaKapal, $kapalClean) {
                $query->where('nama_kapal', $namaKapal)
                    ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
            })
                ->where('no_voyage', $noVoyage)
                ->update(['estimasi_tiba' => $estimasiTibaInput]);
        }

        if ($request->filled('tanggal_berangkat')) {
            \App\Models\Manifest::where(function ($query) use ($namaKapal, $kapalClean) {
                $query->where('nama_kapal', $namaKapal)
                    ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
            })
                ->where('no_voyage', $noVoyage)
                ->update(['tanggal_berangkat' => $tanggalBerangkatInput]);
        }

        $bls = \App\Models\Manifest::where(function ($query) use ($namaKapal, $kapalClean) {
            $query->where('nama_kapal', $namaKapal)
                ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
        })
            ->where('no_voyage', $noVoyage)
            ->get();

        // Fetch details from PergerakanKapal
        $pergerakan = \App\Models\PergerakanKapal::where(function ($q) use ($namaKapal, $kapalClean) {
            $q->where('nama_kapal', $namaKapal)
                ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
        })
            ->where('voyage', $noVoyage)
            ->first();

        $estTiba = '-';
        $labelTanggal = 'ESTIMASI TIBA';

        if ($jenisTanggal === 'tanggal_berangkat') {
            $labelTanggal = 'TANGGAL BERANGKAT';
            if ($bls->count() > 0 && $bls->first()->tanggal_berangkat) {
                $estTiba = \Carbon\Carbon::parse($bls->first()->tanggal_berangkat)->translatedFormat('d F Y');
            } elseif ($pergerakan && $pergerakan->tanggal_berangkat) {
                $estTiba = \Carbon\Carbon::parse($pergerakan->tanggal_berangkat)->translatedFormat('d F Y');
            }
        } else {
            if ($bls->count() > 0 && $bls->first()->estimasi_tiba) {
                $estTiba = \Carbon\Carbon::parse($bls->first()->estimasi_tiba)->translatedFormat('d F Y');
            } elseif ($pergerakan && $pergerakan->tanggal_sandar) {
                $estTiba = $pergerakan->tanggal_sandar->translatedFormat('d F Y');
            } elseif ($bls->count() > 0) {
                $firstBl = $bls->first();
                if ($firstBl->tanggal_berangkat) {
                    $estTiba = \Carbon\Carbon::parse($firstBl->tanggal_berangkat)->translatedFormat('d F Y');
                }
            }
        }

        $dari = '-';
        if ($pergerakan && $pergerakan->tujuan_asal) {
            $dari = $pergerakan->tujuan_asal;
        } elseif ($bls->count() > 0) {
            $dari = $bls->first()->pelabuhan_asal ?: '-';
        }

        // Grouping the items (cargo grouped by BL prefix, containers grouped by size/status)
        $items = $this->buildRekapBongkaranPerincianItems($bls);

        $totalAmount = $items->sum('amount');

        return view('bl.rekap_bongkaran_perincian_print', compact('namaKapal', 'noVoyage', 'dari', 'estTiba', 'labelTanggal', 'items', 'totalAmount'));
    }

    /**
     * Build the items collection for Rekap Bongkaran Perincian.
     * Non-container cargo with the same BL prefix (e.g. 02, 02-1, 02-2) is merged
     * into a single row with a summarised nama_barang; car cargo uses Unit.
     */
    private function buildRekapBongkaranPerincianItems($bls): \Illuminate\Support\Collection
    {
        // Resolve size from the container master for both screen and print reports.
        // Work on copies so generating a report never changes shipment records.
        $bls = $bls->map(function ($item) {
            $resolved = clone $item;
            $resolved->size_kontainer = $item->master_size;

            return $resolved;
        });

        // -----------------------------------------------------------------------
        // 1. Separate containers from cargo
        // -----------------------------------------------------------------------
        $containerItems = collect();
        $cargoItems = collect();

        foreach ($bls as $item) {
            $isCargo = ($item->tipe_kontainer === 'CARGO' || empty($item->size_kontainer));
            if ($isCargo) {
                $cargoItems->push($item);
            } else {
                $containerItems->push($item);
            }
        }

        // -----------------------------------------------------------------------
        // 2. Process containers (unchanged logic)
        // -----------------------------------------------------------------------
        $containerRows = $containerItems->groupBy(function ($item) {
            $barangUpper = strtoupper($item->nama_barang ?? '');
            $isEmpty = str_contains($barangUpper, 'EMPTY')
                || ($item->tipe_kontainer == 'FCL'
                    && (empty($item->nomor_kontainer) || str_starts_with($item->nomor_kontainer, 'CARGO-')));

            $size = trim(str_ireplace(['ft', 'feet', ' '], '', $item->size_kontainer ?? ''));
            if (empty($size)) {
                $size = '20';
            }
            $status = $isEmpty ? 'empty' : 'full';

            return $size.'|'.$status;
        })->map(function ($group, $key) {
            [$size, $status] = explode('|', $key);

            if ($status === 'empty') {
                $totalKuantitas = $group->count();
            } else {
                $uniqueContainers = $group->whereNotNull('nomor_kontainer')
                    ->where('nomor_kontainer', '!=', '')
                    ->pluck('nomor_kontainer')->unique()->count();
                $emptyContainers = $group->filter(fn ($i) => empty($i->nomor_kontainer) || $i->nomor_kontainer === '-')->count();
                $totalKuantitas = $uniqueContainers + $emptyContainers;
            }

            $namaBarang = ($status === 'empty') ? "Container Kosong {$size} feet" : "Container Full {$size} feet";

            return [
                'kuantitas' => $totalKuantitas,
                'satuan' => 'Unit',
                'nama_barang' => $namaBarang,
                'nomor_bl' => '-',
                'amount' => null,
                'unit' => '',
            ];
        })->values();

        // -----------------------------------------------------------------------
        // 3. Process cargo: group by BL prefix (part before the first "-")
        //    e.g.  02, 02-1, 02-2, 02-3  → prefix "02"
        //    Items with no BL number are kept as individual rows.
        // -----------------------------------------------------------------------
        $cargoRows = $cargoItems->groupBy(function ($item) {
            // Standarisasi pengirim untuk grouping (huruf besar semua, hapus spasi berlebih)
            $pengirimRaw = $item->pengirim ?? '';
            $pengirim = strtoupper(trim(preg_replace('/\s+/', ' ', $pengirimRaw)));

            if ($pengirim === '') {
                $namaBarang = strtoupper(trim(preg_replace('/\s+/', ' ', $item->nama_barang ?: 'Cargo')));

                return 'nama|'.$namaBarang;
            }

            return 'pengirim|'.$pengirim;
        })->map(function ($group, $key) {
            // Sum kuantitas across all grouped rows
            $totalKuantitas = $group->sum('kuantitas') ?: $group->count();

            // Collect distinct nama_barang values
            $distinctNames = $group->pluck('nama_barang')
                ->filter()
                ->map(fn ($n) => trim($n))
                ->unique()
                ->values();

            if ($distinctNames->count() > 1) {
                $namaBarang = $distinctNames->implode(', ');
                if (strlen($namaBarang) > 150) {
                    $namaBarang = substr($namaBarang, 0, 147).'...';
                }
            } else {
                $namaBarang = $distinctNames->first() ?? 'Cargo';
            }

            // Determine nomor BL to display (using the first item's BL if grouped by pengirim)
            $nomorBl = trim($group->first()->nomor_bl ?? '-');

            // Untuk setiap manifest/barang, pilih nilai terbesar antara tonnage
            // dan volume terlebih dahulu, kemudian jumlahkan hasil pilihannya.
            $selectedAmounts = $group->map(function ($item) {
                $tonnage = (float) ($item->tonnage_perincian ?? 0);
                $volume = (float) ($item->volume_perincian ?? 0);

                return [
                    'amount' => max($tonnage, $volume),
                    'unit' => $tonnage >= $volume ? 'ton' : 'm3',
                ];
            });
            $tonCount = $selectedAmounts->where('unit', 'ton')->count();
            $volumeCount = $selectedAmounts->where('unit', 'm3')->count();
            $amount = null;
            $unit = '';
            if ($selectedAmounts->sum('amount') > 0) {
                $amount = $selectedAmounts->sum('amount');
                $unit = $tonCount >= $volumeCount ? 'ton' : 'm3';
            }

            return [
                'kuantitas' => $totalKuantitas,
                'satuan' => preg_match('/\bmobil\b/i', $namaBarang) ? 'Unit' : 'Colly',
                'nama_barang' => $namaBarang,
                'nomor_bl' => $nomorBl,
                'amount' => $amount,
                'unit' => $unit,
            ];
        })->values();

        // -----------------------------------------------------------------------
        // 4. Cargo first (sorted by BL ascending), then containers
        // -----------------------------------------------------------------------
        $cargoRows = $cargoRows->sortBy(function ($row) {
            // Ambil angka dari nomor BL untuk pengurutan yang benar (agar 10 lebih besar dari 2)
            $nomor = $row['nomor_bl'] ?? '';
            if ($nomor === '-') {
                return 999999;
            } // Taruh yang tidak punya BL di akhir sebelum container

            preg_match('/\d+/', $nomor, $matches);

            return isset($matches[0]) ? (int) $matches[0] : 999998;
        })->sortBy(function ($row) {
            $namaBarang = $row['nama_barang'] ?? '';
            $isForklift = stripos($namaBarang, 'forklift') !== false;

            if ($isForklift) {
                return 2;
            }

            return 1;
        })->values();

        return $cargoRows->concat($containerRows);
    }

    /**
     * Show the selection form for Rekap Bongkaran Kontainer.
     */
    public function rekapBongkaranKontainerSelect()
    {
        $masterKapals = \App\Models\MasterKapal::orderBy('nama_kapal')->get();

        return view('bl.rekap_bongkaran_kontainer_select', compact('masterKapals'));
    }

    /**
     * Show the Rekap Bongkaran Kontainer report.
     */
    public function rekapBongkaranKontainer(Request $request)
    {
        $namaKapal = $request->get('nama_kapal');
        $noVoyage = $request->get('no_voyage');
        $estimasiTibaInput = $request->get('estimasi_tiba');
        $tanggalBerangkatInput = $request->get('tanggal_berangkat');
        $jenisTanggal = $request->get('jenis_tanggal', 'estimasi_tiba');

        if (! $namaKapal || ! $noVoyage) {
            return redirect()->route('bl.rekap-bongkaran-kontainer.select')->with('error', 'Silakan pilih kapal dan voyage terlebih dahulu');
        }

        $kapalClean = preg_replace('/^KM\.?\s*/i', '', $namaKapal);

        if ($request->filled('estimasi_tiba')) {
            \App\Models\Manifest::where(function ($query) use ($namaKapal, $kapalClean) {
                $query->where('nama_kapal', $namaKapal)
                    ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
            })
                ->where('no_voyage', $noVoyage)
                ->update(['estimasi_tiba' => $estimasiTibaInput]);
        }

        if ($request->filled('tanggal_berangkat')) {
            \App\Models\Manifest::where(function ($query) use ($namaKapal, $kapalClean) {
                $query->where('nama_kapal', $namaKapal)
                    ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
            })
                ->where('no_voyage', $noVoyage)
                ->update(['tanggal_berangkat' => $tanggalBerangkatInput]);
        }

        $bls = \App\Models\Manifest::where(function ($query) use ($namaKapal, $kapalClean) {
            $query->where('nama_kapal', $namaKapal)
                ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
        })
            ->where('no_voyage', $noVoyage)
            ->get();

        $pergerakan = \App\Models\PergerakanKapal::where(function ($q) use ($namaKapal, $kapalClean) {
            $q->where('nama_kapal', $namaKapal)
                ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
        })
            ->where('voyage', $noVoyage)
            ->first();

        $estTiba = '-';
        $labelTanggal = 'ESTIMASI TIBA';

        if ($jenisTanggal === 'tanggal_berangkat') {
            $labelTanggal = 'TANGGAL BERANGKAT';
            if ($bls->count() > 0 && $bls->first()->tanggal_berangkat) {
                $estTiba = \Carbon\Carbon::parse($bls->first()->tanggal_berangkat)->translatedFormat('d F Y');
            } elseif ($pergerakan && $pergerakan->tanggal_berangkat) {
                $estTiba = \Carbon\Carbon::parse($pergerakan->tanggal_berangkat)->translatedFormat('d F Y');
            }
        } else {
            if ($bls->count() > 0 && $bls->first()->estimasi_tiba) {
                $estTiba = \Carbon\Carbon::parse($bls->first()->estimasi_tiba)->translatedFormat('d F Y');
            } elseif ($pergerakan && $pergerakan->tanggal_sandar) {
                $estTiba = $pergerakan->tanggal_sandar->translatedFormat('d F Y');
            } elseif ($bls->count() > 0) {
                $firstBl = $bls->first();
                if ($firstBl->tanggal_berangkat) {
                    $estTiba = \Carbon\Carbon::parse($firstBl->tanggal_berangkat)->translatedFormat('d F Y');
                }
            }
        }

        $dari = '-';
        if ($pergerakan && $pergerakan->tujuan_asal) {
            $dari = $pergerakan->tujuan_asal;
        } elseif ($bls->count() > 0) {
            $dari = $bls->first()->pelabuhan_asal ?: '-';
        }

        $items = $bls->groupBy(function ($item) {
            $isCargo = ($item->tipe_kontainer === 'CARGO' || empty($item->size_kontainer));
            if ($isCargo) {
                return 'cargo';
            } else {
                $barangUpper = strtoupper($item->nama_barang ?? '');
                $isEmpty = str_contains($barangUpper, 'EMPTY') || ($item->tipe_kontainer == 'FCL' && (empty($item->nomor_kontainer) || str_starts_with($item->nomor_kontainer, 'CARGO-')));
                $size = trim(str_ireplace(['ft', 'feet', ' '], '', $item->size_kontainer ?? ''));
                if (empty($size)) {
                    $size = '20';
                }
                $status = $isEmpty ? 'empty' : 'full';

                return 'container|'.$size.'|'.$status;
            }
        })->map(function ($group, $key) {
            if ($key === 'cargo') {
                return null;
            } // We will filter this out

            $parts = explode('|', $key);
            $size = $parts[1];
            $status = $parts[2];

            if ($status === 'empty') {
                $totalKuantitas = $group->count();
            } else {
                $uniqueContainers = $group->whereNotNull('nomor_kontainer')->where('nomor_kontainer', '!=', '')->pluck('nomor_kontainer')->unique()->count();
                $emptyContainers = $group->filter(function ($item) {
                    return empty($item->nomor_kontainer) || $item->nomor_kontainer === '-';
                })->count();
                $totalKuantitas = $uniqueContainers + $emptyContainers;
            }

            return [
                'kuantitas' => $totalKuantitas,
                'satuan' => 'Unit',
                'nama_barang' => ($status === 'empty') ? "Container Kosong {$size} feet" : "Container Full {$size} feet",
                'amount' => null,
                'unit' => '',
            ];
        })->filter()->values();

        $totalAmount = 0; // Container doesn't have amount

        return view('bl.rekap_bongkaran_kontainer', compact('namaKapal', 'noVoyage', 'dari', 'estTiba', 'labelTanggal', 'items', 'totalAmount'));
    }

    /**
     * Show the Rekap Bongkaran Kontainer report for print.
     */
    public function rekapBongkaranKontainerPrint(Request $request)
    {
        $namaKapal = $request->get('nama_kapal');
        $noVoyage = $request->get('no_voyage');
        $estimasiTibaInput = $request->get('estimasi_tiba');
        $tanggalBerangkatInput = $request->get('tanggal_berangkat');
        $jenisTanggal = $request->get('jenis_tanggal', 'estimasi_tiba');

        if (! $namaKapal || ! $noVoyage) {
            return redirect()->route('bl.rekap-bongkaran-kontainer.select')->with('error', 'Silakan pilih kapal dan voyage terlebih dahulu');
        }

        $kapalClean = preg_replace('/^KM\.?\s*/i', '', $namaKapal);

        $bls = \App\Models\Manifest::where(function ($query) use ($namaKapal, $kapalClean) {
            $query->where('nama_kapal', $namaKapal)
                ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
        })
            ->where('no_voyage', $noVoyage)
            ->get();

        $pergerakan = \App\Models\PergerakanKapal::where(function ($q) use ($namaKapal, $kapalClean) {
            $q->where('nama_kapal', $namaKapal)
                ->orWhere('nama_kapal', 'like', '%'.$kapalClean.'%');
        })
            ->where('voyage', $noVoyage)
            ->first();

        $estTiba = '-';
        $labelTanggal = 'ESTIMASI TIBA';

        if ($jenisTanggal === 'tanggal_berangkat') {
            $labelTanggal = 'TANGGAL BERANGKAT';
            if ($bls->count() > 0 && $bls->first()->tanggal_berangkat) {
                $estTiba = \Carbon\Carbon::parse($bls->first()->tanggal_berangkat)->translatedFormat('d F Y');
            } elseif ($pergerakan && $pergerakan->tanggal_berangkat) {
                $estTiba = \Carbon\Carbon::parse($pergerakan->tanggal_berangkat)->translatedFormat('d F Y');
            }
        } else {
            if ($bls->count() > 0 && $bls->first()->estimasi_tiba) {
                $estTiba = \Carbon\Carbon::parse($bls->first()->estimasi_tiba)->translatedFormat('d F Y');
            } elseif ($pergerakan && $pergerakan->tanggal_sandar) {
                $estTiba = $pergerakan->tanggal_sandar->translatedFormat('d F Y');
            } elseif ($bls->count() > 0) {
                $firstBl = $bls->first();
                if ($firstBl->tanggal_berangkat) {
                    $estTiba = \Carbon\Carbon::parse($firstBl->tanggal_berangkat)->translatedFormat('d F Y');
                }
            }
        }

        $dari = '-';
        if ($pergerakan && $pergerakan->tujuan_asal) {
            $dari = $pergerakan->tujuan_asal;
        } elseif ($bls->count() > 0) {
            $dari = $bls->first()->pelabuhan_asal ?: '-';
        }

        $items = $bls->groupBy(function ($item) {
            $isCargo = ($item->tipe_kontainer === 'CARGO' || empty($item->size_kontainer));
            if ($isCargo) {
                return 'cargo';
            } else {
                $barangUpper = strtoupper($item->nama_barang ?? '');
                $isEmpty = str_contains($barangUpper, 'EMPTY') || ($item->tipe_kontainer == 'FCL' && (empty($item->nomor_kontainer) || str_starts_with($item->nomor_kontainer, 'CARGO-')));
                $size = trim(str_ireplace(['ft', 'feet', ' '], '', $item->size_kontainer ?? ''));
                if (empty($size)) {
                    $size = '20';
                }
                $status = $isEmpty ? 'empty' : 'full';

                return 'container|'.$size.'|'.$status;
            }
        })->map(function ($group, $key) {
            if ($key === 'cargo') {
                return null;
            } // We will filter this out

            $parts = explode('|', $key);
            $size = $parts[1];
            $status = $parts[2];

            if ($status === 'empty') {
                $totalKuantitas = $group->count();
            } else {
                $uniqueContainers = $group->whereNotNull('nomor_kontainer')->where('nomor_kontainer', '!=', '')->pluck('nomor_kontainer')->unique()->count();
                $emptyContainers = $group->filter(function ($item) {
                    return empty($item->nomor_kontainer) || $item->nomor_kontainer === '-';
                })->count();
                $totalKuantitas = $uniqueContainers + $emptyContainers;
            }

            return [
                'kuantitas' => $totalKuantitas,
                'satuan' => 'Unit',
                'nama_barang' => ($status === 'empty') ? "Container Kosong {$size} feet" : "Container Full {$size} feet",
                'amount' => null,
                'unit' => '',
            ];
        })->filter()->values();

        $totalAmount = 0; // Container doesn't have amount

        return view('bl.rekap_bongkaran_kontainer_print', compact('namaKapal', 'noVoyage', 'dari', 'estTiba', 'labelTanggal', 'items', 'totalAmount'));
    }
}

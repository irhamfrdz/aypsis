<?php

namespace App\Http\Controllers;

use App\Exports\TandaTerimaTanpaSuratJalanExport;
use App\Models\Karyawan;
use App\Models\Kontainer;
use App\Models\MasterKapal;
use App\Models\MasterPengirimPenerima;
use App\Models\MasterTujuanKirim;
use App\Models\Penerima;
use App\Models\Pengirim;
use App\Models\Prospek;
use App\Models\RincianKontainerPelindo;
use App\Models\StockKontainer;
use App\Models\TandaTerimaTanpaSuratJalan;
use App\Models\Term;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class TandaTerimaTanpaSuratJalanController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:tanda-terima-tanpa-surat-jalan-view', ['only' => ['index', 'show']]);
        $this->middleware('permission:tanda-terima-tanpa-surat-jalan-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:tanda-terima-tanpa-surat-jalan-update', ['only' => ['edit', 'update']]);
        $this->middleware('permission:tanda-terima-tanpa-surat-jalan-delete', ['only' => ['destroy']]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $tipe = $request->get('tipe');

        // Jika tipe LCL dipilih, ambil data dari tabel tanda_terima_lcl
        if ($tipe == 'lcl') {
            $query = \App\Models\TandaTerimaLcl::query();

            // Search functionality untuk LCL
            if ($request->filled('search')) {
                $searchTerm = $request->search;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('nomor_tanda_terima', 'LIKE', '%'.$searchTerm.'%')
                        ->orWhere('supir', 'LIKE', '%'.$searchTerm.'%')
                        ->orWhere('no_plat', 'LIKE', '%'.$searchTerm.'%')
                        ->orWhere('nama_penerima', 'LIKE', '%'.$searchTerm.'%')
                        ->orWhere('nama_pengirim', 'LIKE', '%'.$searchTerm.'%')
                      // Search di pivot kontainer
                        ->orWhereHas('kontainerPivot', function ($kq) use ($searchTerm) {
                            $kq->where('nomor_kontainer', 'LIKE', '%'.$searchTerm.'%')
                                ->orWhere('nomor_seal', 'LIKE', '%'.$searchTerm.'%');
                        })
                      // Search di tabel items (nama barang)
                        ->orWhereHas('items', function ($iq) use ($searchTerm) {
                            $iq->where('nama_barang', 'LIKE', '%'.$searchTerm.'%');
                        });
                });
            }

            // Date range filter untuk LCL
            if ($request->filled('start_date') && $request->filled('end_date')) {
                $query->whereBetween('tanggal_tanda_terima', [$request->start_date, $request->end_date]);
            }

            // Seal status filter untuk LCL
            if ($request->filled('seal_status')) {
                if ($request->seal_status === 'sealed') {
                    $query->whereHas('kontainerPivot', function ($q) {
                        $q->whereNotNull('nomor_seal')->where('nomor_seal', '!=', '');
                    });
                } elseif ($request->seal_status === 'unsealed') {
                    $query->where(function ($q) {
                        $q->whereDoesntHave('kontainerPivot')
                            ->orWhereHas('kontainerPivot', function ($sq) {
                                $sq->whereNull('nomor_seal')->orWhere('nomor_seal', '');
                            });
                    });
                }
            }

            // Eager load semua relasi
            $tandaTerimas = $query->with([
                'term',
                'tujuanPengiriman',
                'tujuanKirim',
                'createdBy',
                'items',
                'kontainerPivot',
            ])
                ->orderBy('created_at', 'desc')
                ->paginate(request('per_page', 15))
                ->appends(request()->query());

            // Statistics untuk LCL
            $stats = [
                'total' => \App\Models\TandaTerimaLcl::count(),
                'draft' => 0,
                'terkirim' => 0,
                'selesai' => 0,
            ];

            // Set flag untuk view bahwa ini data LCL
            $isLclData = true;
        } else {
            // Data default dari tabel tanda_terima_tanpa_surat_jalan untuk FCL dan Cargo
            $query = TandaTerimaTanpaSuratJalan::with(['term', 'creator']);

            // Filter berdasarkan tipe jika bukan LCL
            if ($request->filled('tipe') && in_array($tipe, ['fcl', 'cargo'])) {
                $query->where('tipe_kontainer', $tipe);
            }

            // Seal status filter untuk non-LCL
            if ($request->filled('seal_status')) {
                if ($request->seal_status === 'sealed') {
                    $query->whereNotNull('no_seal')->where('no_seal', '!=', '');
                } elseif ($request->seal_status === 'unsealed') {
                    $query->where(function ($q) {
                        $q->whereNull('no_seal')->orWhere('no_seal', '');
                    });
                }
            }

            // Search functionality
            if ($request->filled('search')) {
                $query->search($request->search);
            }

            // Date range filter
            if ($request->filled('start_date') && $request->filled('end_date')) {
                $query->byDateRange($request->start_date, $request->end_date);
            }

            $tandaTerimas = $query->orderBy('created_at', 'desc')
                ->paginate(request('per_page', 15))
                ->appends(request()->query());

            // Statistics
            $stats = [
                'total' => TandaTerimaTanpaSuratJalan::count(),
                'draft' => 0,
                'terkirim' => 0,
                'selesai' => 0,
            ];

            $isLclData = false;
        }

        // Ambil data kontainer dari stock_kontainers dan kontainers dengan size
        // Ambil semua nomor kontainer unik dengan ukurannya
        $stockKontainers = StockKontainer::whereNotNull('nomor_seri_gabungan')
            ->where('nomor_seri_gabungan', '!=', '')
            ->select('nomor_seri_gabungan', 'ukuran')
            ->get()
            ->map(function ($item) {
                return (object) [
                    'nomor_seri_gabungan' => $item->nomor_seri_gabungan,
                    'ukuran' => $item->ukuran,
                ];
            });

        $kontainers = Kontainer::whereNotNull('nomor_seri_gabungan')
            ->where('nomor_seri_gabungan', '!=', '')
            ->select('nomor_seri_gabungan', 'ukuran')
            ->get()
            ->map(function ($item) {
                return (object) [
                    'nomor_seri_gabungan' => $item->nomor_seri_gabungan,
                    'ukuran' => $item->ukuran,
                ];
            });

        // Gabungkan dengan concat (tidak overwrite key) lalu unique
        $availableKontainers = $stockKontainers->concat($kontainers)
            ->unique('nomor_seri_gabungan')
            ->sortBy('nomor_seri_gabungan')
            ->values();

        return view('tanda-terima-tanpa-surat-jalan.index', compact('tandaTerimas', 'stats', 'isLclData', 'availableKontainers'));
    }

    /**
     * Show the form for selecting container type before create
     */
    public function pilihTipe()
    {
        return view('tanda-terima-tanpa-surat-jalan.pilih-tipe');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        // Validasi tipe kontainer harus ada
        $tipe = $request->get('tipe');
        if (! in_array($tipe, ['fcl', 'lcl', 'cargo'])) {
            return redirect()->route('tanda-terima-tanpa-surat-jalan.pilih-tipe')
                ->with('error', 'Silakan pilih tipe kontainer terlebih dahulu.');
        }

        $terms = Term::where('status', 'active')->get();
        $pengirims = Pengirim::where('status', 'active')->get();
        $penerimas = Penerima::where('status', 'active')->get()->map(function ($item) {
            return [
                'nama' => $item->nama_penerima,
                'alamat' => $item->alamat,
            ];
        });
        $masters = MasterPengirimPenerima::where('status', 'active')->get()->map(function ($item) {
            return [
                'nama' => $item->nama,
                'alamat' => $item->alamat,
            ];
        });
        $masterPengirimPenerima = $penerimas->concat($masters)->unique('nama')->sortBy('nama')->values()->map(function ($item) {
            return (object) $item;
        });
        $supirs = Karyawan::whereRaw('UPPER(divisi) = ?', ['SUPIR'])
            ->orderBy('nama_panggilan')
            ->get(['id', 'nama_lengkap', 'nama_panggilan']);
        $kranis = Karyawan::whereRaw('UPPER(divisi) = ?', ['KRANI'])->get();
        $tujuan_kirims = MasterTujuanKirim::where('status', 'active')->orderBy('nama_tujuan')->get();
        // Load kegiatan list from master_kegiatans (use same type as surat jalan if available)
        $kegiatanSuratJalan = \App\Models\MasterKegiatan::where(function ($q) {
            $q->where('type', 'kegiatan tanda terima')
                ->orWhere('type', 'kegiatan surat jalan');
        })->where('status', 'Aktif')
            ->orderBy('nama_kegiatan')
            ->get(['id', 'nama_kegiatan']);
        $master_kapals = MasterKapal::where('status', 'aktif')->get();

        // Debug: pastikan data tujuan ada
        Log::info('Tujuan Kirims Data:', ['count' => $tujuan_kirims->count(), 'data' => $tujuan_kirims->toArray()]);

        // Fetch container options from Kontainer and StockKontainer, prefer Kontainer when duplicated
        // Include all non-inactive containers (many records use 'available'/'rented' etc.)
        $kontainers = Kontainer::where('status', '!=', 'inactive')->get();
        $stockKontainers = StockKontainer::active()->get();

        $merged = [];
        foreach ($kontainers as $k) {
            $nomor = $k->nomor_kontainer;
            $merged[$nomor] = [
                'value' => $nomor,
                'label' => $nomor.' (Kontainer)',
                'size' => $k->ukuran ?? null,
                'source' => 'kontainer',
                'status' => $k->status ?? null,
            ];
        }

        foreach ($stockKontainers as $s) {
            $nomor = $s->nomor_kontainer;
            if (! isset($merged[$nomor])) {
                $merged[$nomor] = [
                    'value' => $nomor,
                    'label' => $nomor.' (Stock)',
                    'size' => $s->ukuran ?? null,
                    'source' => 'stock',
                    'status' => $s->status ?? null,
                ];
            }
        }

        $containerOptions = array_values($merged);

        $gudangs = \App\Models\Gudang::where('status', 'aktif')->orderBy('nama_gudang')->get();

        return view('tanda-terima-tanpa-surat-jalan.create', compact('terms', 'pengirims', 'masterPengirimPenerima', 'supirs', 'kranis', 'tujuan_kirims', 'master_kapals', 'tipe', 'containerOptions', 'kegiatanSuratJalan', 'gudangs'));
    }

    /**
     * Show the form for creating LCL specifically.
     */
    public function createLcl()
    {
        $terms = Term::where('status', 'active')->get();
        $pengirims = Pengirim::where('status', 'active')->get();
        $penerimas = Penerima::where('status', 'active')->get()->map(function ($item) {
            return [
                'nama' => $item->nama_penerima,
                'alamat' => $item->alamat,
            ];
        });
        $masters = MasterPengirimPenerima::where('status', 'active')->get()->map(function ($item) {
            return [
                'nama' => $item->nama,
                'alamat' => $item->alamat,
            ];
        });
        $masterPengirimPenerima = $penerimas->concat($masters)->unique('nama')->sortBy('nama')->values()->map(function ($item) {
            return (object) $item;
        });
        $supirs = Karyawan::whereRaw('UPPER(divisi) = ?', ['SUPIR'])
            ->orderBy('nama_panggilan')
            ->get(['id', 'nama_lengkap', 'nama_panggilan']);
        $kranis = Karyawan::whereRaw('UPPER(divisi) = ?', ['KRANI'])->get();
        $tujuanKegiatanUtamas = MasterTujuanKirim::where('status', 'active')->get();

        // Get jenis barangs using raw SQL with proper column names
        $jenisBarangs = DB::table('jenis_barangs')
            ->select('id', 'nama_barang', 'kode', 'status')
            ->where('status', 'active')
            ->get();

        // Container options for LCL
        // Include all non-inactive containers (many records use 'available'/'rented' etc.)
        $kontainers = Kontainer::where('status', '!=', 'inactive')->get();
        $stockKontainers = StockKontainer::active()->get();
        $merged = [];
        foreach ($kontainers as $k) {
            $nomor = $k->nomor_kontainer;
            $merged[$nomor] = [
                'value' => $nomor,
                'label' => $nomor.' (Kontainer)',
                'size' => $k->ukuran ?? null,
                'source' => 'kontainer',
                'status' => $k->status ?? null,
            ];
        }
        foreach ($stockKontainers as $s) {
            $nomor = $s->nomor_kontainer;
            if (! isset($merged[$nomor])) {
                $merged[$nomor] = [
                    'value' => $nomor,
                    'label' => $nomor.' (Stock)',
                    'size' => $s->ukuran ?? null,
                    'source' => 'stock',
                    'status' => $s->status ?? null,
                ];
            }
        }
        $containerOptions = array_values($merged);

        return view('tanda-terima-tanpa-surat-jalan.create-lcl', compact(
            'terms',
            'pengirims',
            'masterPengirimPenerima',
            'supirs',
            'kranis',
            'tujuanKegiatanUtamas',
            'jenisBarangs', 'containerOptions'));
    }

    /**
     * Bulk export selected tanda terima (non-LCL) to Excel
     */
    public function bulkExport(Request $request)
    {
        $ids = $request->input('ids', []);

        $fileName = 'tanda_terima_tanpa_surat_jalan_export_'.date('Ymd_His').'.xlsx';

        // If IDs provided, export selected
        if (! empty($ids)) {
            try {
                return Excel::download(new TandaTerimaTanpaSuratJalanExport($ids), $fileName);
            } catch (\Exception $e) {
                Log::error('Error exporting selected Tanda Terima Tanpa Surat Jalan: '.$e->getMessage());

                return redirect()->back()->with('error', 'Gagal export tanda terima: '.$e->getMessage());
            }
        }

        // Otherwise export filtered dataset based on current filters (GET params)
        $tipe = $request->get('tipe');
        $search = $request->get('search');
        $start_date = $request->get('start_date');
        $end_date = $request->get('end_date');

        // Only support non-LCL filtered export from this controller
        if ($tipe === 'lcl') {
            return redirect()->route('tanda-terima-lcl.export', $request->query());
        }

        $query = TandaTerimaTanpaSuratJalan::query();
        if (! empty($tipe) && in_array($tipe, ['fcl', 'cargo'])) {
            $query->where('tipe_kontainer', $tipe);
        }
        if (! empty($search)) {
            $query->search($search);
        }
        if (! empty($start_date) && ! empty($end_date)) {
            $query->byDateRange($start_date, $end_date);
        }

        $items = $query->orderBy('created_at', 'desc')->pluck('id')->toArray();

        try {
            return Excel::download(new TandaTerimaTanpaSuratJalanExport($items), $fileName);
        } catch (\Exception $e) {
            Log::error('Error exporting filtered Tanda Terima Tanpa Surat Jalan: '.$e->getMessage());

            return redirect()->back()->with('error', 'Gagal export tanda terima: '.$e->getMessage());
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // DISABLED: dimensi_items[][] is no longer sent from form
        // Form now sends panjang[], lebar[], tinggi[], meter_kubik[], tonase[] arrays directly
        // This code is kept for backward compatibility with old forms only
        /*
        if ($request->has('dimensi_items') && is_array($request->input('dimensi_items'))) {
            $nested = $request->input('dimensi_items');
            $flattened = [
                'nama_barang' => [],
                'jumlah' => [],
                'satuan' => [],
                'panjang' => [],
                'lebar' => [],
                'tinggi' => [],
                'meter_kubik' => [],
                'tonase' => []
            ];
            foreach ($nested as $idx => $n) {
                $flattened['nama_barang'][] = $n['nama_barang'] ?? null;
                $flattened['jumlah'][] = $n['jumlah'] ?? null;
                $flattened['satuan'][] = $n['satuan'] ?? null;
                $flattened['panjang'][] = $n['panjang'] ?? null;
                $flattened['lebar'][] = $n['lebar'] ?? null;
                $flattened['tinggi'][] = $n['tinggi'] ?? null;
                $flattened['meter_kubik'][] = $n['meter_kubik'] ?? null;
                $flattened['tonase'][] = $n['tonase'] ?? null;
            }
            foreach ($flattened as $k => $vals) {
                $existing = (array) $request->input($k, []);
                $merged = array_values(array_filter(array_merge($existing, (array) $vals), function ($v) {
                    return $v !== null && $v !== '';
                }));
                if (!empty($merged)) {
                    $request->merge([$k => $merged]);
                }
            }
        }
        */

        // If legacy scalar values exist (hidden single values) convert them into arrays
        // REMOVED - This logic is incorrect and causes issues
        // The form always sends arrays (panjang[], lebar[], etc.) so no conversion needed
        /*
        foreach (['panjang', 'lebar', 'tinggi', 'meter_kubik', 'tonase', 'nama_barang', 'jumlah', 'satuan'] as $k) {
            $val = $request->input($k);
            if (!is_null($val) && !is_array($val)) {
                // Only convert scalar to array when arrays not present already
                if (empty($request->input($k)) || !is_array($request->input($k))) {
                    $request->merge([$k => [$val]]);
                }
            }
        }
        */

        $validated = $request->validate([
            'tanggal_tanda_terima' => 'required|date',
            'nomor_surat_jalan_customer' => 'nullable|string|max:255',
            'surat_jalan_pabrik' => 'nullable|string|max:255',
            'tanggal_surat_jalan_pabrik' => 'nullable|date',
            'no_surat_jalan_customer' => 'nullable|string|max:255',
            'nomor_tanda_terima' => 'nullable|string|max:255',
            'term_id' => 'nullable|exists:terms,id',
            'aktifitas' => 'nullable|string|max:255',
            'tipe_kontainer' => 'nullable|string|max:50',
            'tipe_kontainer_selected' => 'nullable|string|max:50',
            'no_kontainer' => 'nullable|string|max:255',
            'size_kontainer' => 'nullable|string|max:50',
            // Penerima dan Pengirim
            'penerima' => 'required|string|max:255',
            'pengirim' => 'required|string|max:255',
            'pic' => 'nullable|string|max:255',
            'telepon' => 'nullable|string|max:50',
            'alamat_penerima' => 'nullable|string',
            'alamat_pengirim' => 'nullable|string',
            'notify_party' => 'nullable|string|max:255',
            'alamat_notify_party' => 'nullable|string',
            // Legacy fields for backward compatibility (if needed)
            'nama_penerima' => 'nullable|string|max:255',
            'nama_pengirim' => 'nullable|string|max:255',
            // Supir dan transportasi
            'supir' => 'required|string|max:255',
            'kenek' => 'nullable|string|max:255',
            'no_plat' => 'nullable|string|max:20',
            'tujuan_pengiriman' => 'required|string|max:255',
            'estimasi_naik_kapal' => 'nullable|string|max:255',
            'no_seal' => 'nullable|string|max:255',
            'tanggal_seal' => 'nullable|date',
            'gudang_id' => 'nullable|exists:gudangs,id',
            // Barang - Array format dari form
            'nama_barang' => 'nullable|array',
            'nama_barang.*' => 'nullable|string',
            'jumlah' => 'nullable|array',
            'jumlah.*' => 'nullable|integer|min:1',
            'satuan' => 'nullable|array',
            'satuan.*' => 'nullable|string|max:50',
            'panjang' => 'nullable|array',
            'panjang.*' => 'nullable|numeric|min:0',
            'lebar' => 'nullable|array',
            'lebar.*' => 'nullable|numeric|min:0',
            'tinggi' => 'nullable|array',
            'tinggi.*' => 'nullable|numeric|min:0',
            'ukuran' => 'nullable|array',
            'ukuran.*' => 'nullable|string|max:255',
            'meter_kubik' => 'nullable|array',
            'meter_kubik.*' => 'nullable|numeric|min:0',
            'tonase' => 'nullable|array',
            'tonase.*' => 'nullable|numeric|min:0',
            // Hidden fields for backward compatibility (scalar values)
            'jenis_barang' => 'nullable|string|max:5000',
            'aktifitas' => 'nullable|string|max:255',
            'jumlah_barang' => 'nullable|integer|min:1',
            'satuan_barang' => 'nullable|string|max:255',
            'keterangan_barang' => 'nullable|string',
            'berat' => 'nullable|numeric|min:0',
            'satuan_berat' => 'nullable|string|max:10',
            'catatan' => 'nullable|string',
            // Auto-save to prospek
            'simpan_ke_prospek' => 'nullable|string|max:1',
            // Validation for uploaded images
            'gambar_tanda_terima' => 'nullable|array|max:15',
            'gambar_tanda_terima.*' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:10240', // 10MB per file
        ]);

        try {
            DB::beginTransaction();

            // Debug: Log request data untuk troubleshooting
            Log::info('=== TANDA TERIMA STORE - RAW REQUEST ===');
            Log::info('panjang[]:', ['data' => $request->input('panjang'), 'count' => count($request->input('panjang', []))]);
            Log::info('lebar[]:', ['data' => $request->input('lebar'), 'count' => count($request->input('lebar', []))]);
            Log::info('tinggi[]:', ['data' => $request->input('tinggi'), 'count' => count($request->input('tinggi', []))]);
            Log::info('meter_kubik[]:', ['data' => $request->input('meter_kubik'), 'count' => count($request->input('meter_kubik', []))]);
            Log::info('tonase[]:', ['data' => $request->input('tonase'), 'count' => count($request->input('tonase', []))]);
            Log::info('nama_barang[]:', ['data' => $request->input('nama_barang'), 'count' => count($request->input('nama_barang', []))]);
            Log::info('dimensi_items (should be empty):', ['data' => $request->input('dimensi_items')]);

            // Set created_by and handle nomor_tanda_terima
            $validated['created_by'] = Auth::user()->name;

            // Use manual number or generate if empty
            $validated['no_tanda_terima'] = ! empty($validated['nomor_tanda_terima'])
                ? $validated['nomor_tanda_terima']
                : TandaTerimaTanpaSuratJalan::generateNoTandaTerima();

            // Sync nomor_tanda_terima for backward compatibility
            $validated['nomor_tanda_terima'] = $validated['no_tanda_terima'];

            // Force no_kontainer to 'CARGO' for cargo type
            $tipeForCheck = $validated['tipe_kontainer_selected'] ?? $validated['tipe_kontainer'] ?? 'fcl';
            if (strtolower($tipeForCheck) === 'cargo') {
                $validated['no_kontainer'] = 'CARGO';
            }

            // (Legacy flattened dimensi items merged before validation)

            // Extract array data for dimensi items and sanitize values
            // Keep indices aligned - don't filter out items, just convert types
            $maxCount = max(
                count($validated['nama_barang'] ?? []),
                count($validated['jumlah'] ?? []),
                count($validated['panjang'] ?? []),
                count($validated['lebar'] ?? []),
                count($validated['tinggi'] ?? []),
                count($validated['ukuran'] ?? []),
                count($validated['meter_kubik'] ?? []),
                count($validated['tonase'] ?? [])
            );

            $namaBarangArray = [];
            $jumlahArray = [];
            $satuanArray = [];
            $panjangArray = [];
            $lebarArray = [];
            $tinggiArray = [];
            $ukuranArray = [];
            $meterKubikArray = [];
            $tonaseArray = [];

            for ($idx = 0; $idx < $maxCount; $idx++) {
                $namaBarangArray[$idx] = isset($validated['nama_barang'][$idx]) ? trim((string) $validated['nama_barang'][$idx]) : null;
                $jumlahArray[$idx] = isset($validated['jumlah'][$idx]) && is_numeric($validated['jumlah'][$idx]) ? (int) $validated['jumlah'][$idx] : null;
                $satuanArray[$idx] = isset($validated['satuan'][$idx]) ? trim((string) $validated['satuan'][$idx]) : null;
                $panjangArray[$idx] = isset($validated['panjang'][$idx]) && is_numeric($validated['panjang'][$idx]) ? (float) $validated['panjang'][$idx] : null;
                $lebarArray[$idx] = isset($validated['lebar'][$idx]) && is_numeric($validated['lebar'][$idx]) ? (float) $validated['lebar'][$idx] : null;
                $tinggiArray[$idx] = isset($validated['tinggi'][$idx]) && is_numeric($validated['tinggi'][$idx]) ? (float) $validated['tinggi'][$idx] : null;
                $ukuranArray[$idx] = isset($validated['ukuran'][$idx]) ? trim((string) $validated['ukuran'][$idx]) : null;
                $meterKubikArray[$idx] = isset($validated['meter_kubik'][$idx]) && is_numeric($validated['meter_kubik'][$idx]) ? (float) $validated['meter_kubik'][$idx] : null;
                $tonaseArray[$idx] = isset($validated['tonase'][$idx]) && is_numeric($validated['tonase'][$idx]) ? (float) $validated['tonase'][$idx] : null;
            }

            // Debug: Log extracted arrays (sanitized)
            Log::info('Extracted Arrays Debug:', [
                'namaBarangArray' => $namaBarangArray,
                'panjangArray' => $panjangArray,
                'lebarArray' => $lebarArray,
                'tinggiArray' => $tinggiArray,
                'meterKubikArray' => $meterKubikArray,
                'tonaseArray' => $tonaseArray,
            ]);

            // Debug: lengths
            Log::info('Dimensi arrays count', [
                'nama_count' => count($namaBarangArray),
                'panjang_count' => count($panjangArray),
                'lebar_count' => count($lebarArray),
                'tinggi_count' => count($tinggiArray),
                'meter_kubik_count' => count($meterKubikArray),
                'tonase_count' => count($tonaseArray),
            ]);

            // Remove array fields from main validation data
            unset($validated['nama_barang'], $validated['jumlah'], $validated['satuan']);
            unset($validated['panjang'], $validated['lebar'], $validated['tinggi'], $validated['ukuran']);
            unset($validated['meter_kubik'], $validated['tonase']);

            // Set backward compatibility fields from first item or defaults
            if (! empty($namaBarangArray)) {
                $validated['nama_barang'] = $namaBarangArray[0] ?? null;
            }
            if (! empty($jumlahArray)) {
                $validated['jumlah_barang'] = array_sum(array_filter($jumlahArray, 'is_numeric')) ?: 1;
            }
            if (! empty($satuanArray)) {
                $validated['satuan_barang'] = $satuanArray[0] ?? 'unit';
            }

            // Set total volume and weight from arrays
            if (! empty($ukuranArray)) {
                $validated['ukuran'] = $ukuranArray[0] ?? null;
            }
            if (! empty($meterKubikArray)) {
                $validated['meter_kubik'] = array_sum(array_filter($meterKubikArray, 'is_numeric'));
            }
            if (! empty($tonaseArray)) {
                $validated['tonase'] = array_sum(array_filter($tonaseArray, 'is_numeric'));
            }

            // Handle gambar upload
            $uploadedImages = [];
            if ($request->hasFile('gambar_tanda_terima')) {
                $uploadedImages = $this->handleImageUpload($request->file('gambar_tanda_terima'), $validated['nomor_tanda_terima'] ?? null);
                if (! empty($uploadedImages)) {
                    $validated['gambar_tanda_terima'] = json_encode($uploadedImages);

                    Log::info('Images uploaded for tanda terima tanpa surat jalan', [
                        'images_count' => count($uploadedImages),
                        'uploaded_by' => Auth::user() ? Auth::user()->name : null,
                    ]);
                }
            }

            // Create main record
            $tandaTerima = TandaTerimaTanpaSuratJalan::create($validated);
            Log::info('Tanda Terima created', ['id' => $tandaTerima->id, 'no_tanda_terima' => $tandaTerima->no_tanda_terima]);

            // Create dimensi items from array data
            $itemCount = $maxCount;

            for ($i = 0; $i < $itemCount; $i++) {
                $namaBarang = $namaBarangArray[$i] ?? null;
                $jumlah = $jumlahArray[$i] ?? null;
                $satuan = $satuanArray[$i] ?? null;
                $panjang = $panjangArray[$i] ?? null;
                $lebar = $lebarArray[$i] ?? null;
                $tinggi = $tinggiArray[$i] ?? null;
                $ukuran = $ukuranArray[$i] ?? null;
                $meterKubik = $meterKubikArray[$i] ?? null;
                $tonase = $tonaseArray[$i] ?? null;

                // Only create if at least one field has meaningful data (not all nulls)
                if (! is_null($namaBarang) || ! is_null($panjang) || ! is_null($lebar) || ! is_null($tinggi) || ! is_null($ukuran) || ! is_null($meterKubik) || ! is_null($tonase)) {
                    Log::info('Creating dimensi item', [
                        'index' => $i,
                        'namaBarang' => $namaBarang,
                        'jumlah' => $jumlah,
                        'satuan' => $satuan,
                        'panjang' => $panjang,
                        'lebar' => $lebar,
                        'tinggi' => $tinggi,
                        'meterKubik' => $meterKubik,
                        'tonase' => $tonase,
                    ]);
                    $tandaTerima->dimensiItems()->create([
                        'nama_barang' => $namaBarang,
                        'jumlah' => $jumlah,
                        'satuan' => $satuan,
                        'panjang' => $panjang,
                        'lebar' => $lebar,
                        'tinggi' => $tinggi,
                        'ukuran' => $ukuran,
                        'meter_kubik' => $meterKubik,
                        'tonase' => $tonase,
                        'item_order' => $i,
                    ]);
                }
            }

            Log::info('Dimensi items count after creation', ['count' => $tandaTerima->dimensiItems()->count()]);

            // Update main record's nama_barang and jenis_barang with aggregated names
            if (! empty($namaBarangArray)) {
                $uniqueNames = array_filter(array_unique(array_map('trim', $namaBarangArray)));
                if (! empty($uniqueNames)) {
                    $combinedNames = \Illuminate\Support\Str::limit(implode(', ', $uniqueNames), 250, '...');
                    $tandaTerima->update([
                        'nama_barang' => $combinedNames,
                        'jenis_barang' => $combinedNames,
                    ]);
                    $validated['nama_barang'] = $combinedNames;
                    $validated['jenis_barang'] = $combinedNames;
                }
            }

            // UPDATE STOCK KONTAINER LOCATION
            if ($request->filled('gudang_id') && $request->filled('no_kontainer')) {
                $gudangId = $request->input('gudang_id');
                $noKontainer = $request->input('no_kontainer');

                // Update Kontainer
                $kontainerModel = Kontainer::where('nomor_seri_gabungan', $noKontainer)->first();
                if ($kontainerModel) {
                    $asalGudangId = $kontainerModel->gudangs_id;
                    $kontainerModel->update(['gudangs_id' => $gudangId]);

                    // Log to HistoryKontainer
                    \App\Models\HistoryKontainer::create([
                        'nomor_kontainer' => $noKontainer,
                        'tipe_kontainer' => $kontainerModel->tipe_kontainer ?? 'fcl',
                        'jenis_kegiatan' => 'Pindahan Gudang',
                        'tanggal_kegiatan' => $validated['tanggal_tanda_terima'],
                        'asal_gudang_id' => $asalGudangId,
                        'gudang_id' => $gudangId,
                        'keterangan' => 'Masuk via Tanda Terima Tanpa Surat Jalan: '.$validated['no_tanda_terima'],
                        'created_by' => \Illuminate\Support\Facades\Auth::id(),
                    ]);
                }

                // Update StockKontainer
                $stockKontainerModel = StockKontainer::where('nomor_seri_gabungan', $noKontainer)->first();
                if ($stockKontainerModel) {
                    $asalGudangId = $stockKontainerModel->gudangs_id;
                    $stockKontainerModel->update(['gudangs_id' => $gudangId]);

                    // Log to HistoryKontainer (only if not already logged by Kontainer model)
                    if (! $kontainerModel) {
                        \App\Models\HistoryKontainer::create([
                            'nomor_kontainer' => $noKontainer,
                            'tipe_kontainer' => $stockKontainerModel->tipe_kontainer ?? 'fcl',
                            'jenis_kegiatan' => 'Pindahan Gudang',
                            'tanggal_kegiatan' => $validated['tanggal_tanda_terima'],
                            'asal_gudang_id' => $asalGudangId,
                            'gudang_id' => $gudangId,
                            'keterangan' => 'Masuk via Tanda Terima Tanpa Surat Jalan (Stock): '.$validated['no_tanda_terima'],
                            'created_by' => \Illuminate\Support\Facades\Auth::id(),
                        ]);
                    }
                }
            }

            // Auto-create prospek for all tanda terima (sesuai permintaan user)
            if ($request->filled('simpan_ke_prospek') || true) { // Always create prospek
                // Extract size from size_kontainer (e.g., "20 ft" -> "20")
                $ukuran = null;
                if (! empty($validated['size_kontainer'])) {
                    $sizeStr = $validated['size_kontainer'];
                    if (strpos($sizeStr, '20') !== false) {
                        $ukuran = '20';
                    } elseif (strpos($sizeStr, '40') !== false) {
                        $ukuran = '40';
                    } elseif (strpos($sizeStr, '45') !== false) {
                        $ukuran = '45';
                    } elseif (strpos($sizeStr, '53') !== false) {
                        $ukuran = '53';
                    }
                }

                // Determine tipe based on tipe_kontainer
                $tipeKontainer = $validated['tipe_kontainer_selected'] ?? $validated['tipe_kontainer'] ?? 'fcl';
                $tipeProspek = 'FCL'; // Default
                if ($tipeKontainer === 'lcl') {
                    $tipeProspek = 'LCL';
                } elseif ($tipeKontainer === 'cargo') {
                    $tipeProspek = 'CARGO';
                }

                // Use the selected tipe for the record
                if (isset($validated['tipe_kontainer_selected'])) {
                    $validated['tipe_kontainer'] = $validated['tipe_kontainer_selected'];
                }                // Use correct field names based on validation rules
                $penerima = $validated['penerima'] ?? $validated['nama_penerima'] ?? 'Tidak diketahui';
                $pengirim = $validated['pengirim'] ?? $validated['nama_pengirim'] ?? 'Tidak diketahui';

                Prospek::create([
                    'tanggal' => $validated['tanggal_tanda_terima'],
                    'no_surat_jalan' => $tandaTerima->no_tanda_terima,
                    'nama_supir' => $validated['supir'] ?: 'Supir Customer',
                    'barang' => $validated['nama_barang'] ?? $validated['jenis_barang'] ?? 'Barang',
                    'pt_pengirim' => $pengirim,
                    'ukuran' => $ukuran,
                    'tipe' => $tipeProspek,
                    'nomor_kontainer' => $validated['no_kontainer'] ?? ($tipeProspek === 'CARGO' ? 'CARGO' : null),
                    'no_seal' => $validated['no_seal'] ?? null,
                    'tujuan_pengiriman' => $validated['tujuan_pengiriman'],
                    'nama_kapal' => $validated['estimasi_naik_kapal'] ?? null,
                    'total_ton' => $validated['tonase'] ?? null,
                    'total_volume' => $validated['meter_kubik'] ?? null,
                    'kuantitas' => $validated['jumlah_barang'] ?? 1,
                    'keterangan' => 'Auto-generated from Tanda Terima Tanpa Surat Jalan: '.$tandaTerima->no_tanda_terima.
                                  (isset($validated['catatan']) && $validated['catatan'] ? ' | Catatan: '.$validated['catatan'] : '').
                                  ($penerima !== 'Tidak diketahui' ? ' | Penerima: '.$penerima : ''),
                    'status' => 'aktif',
                    'created_by' => Auth::id(),
                ]);

                $prospekCreated = true;
            }

            // Automatically save container details to rincian_kontainer_pelindos
            try {
                $containers = [];
                if (! empty($tandaTerima->no_kontainer)) {
                    $noKontainers = array_map('trim', explode(',', $tandaTerima->no_kontainer));
                    $sizes = ! empty($tandaTerima->size_kontainer) ? array_map('trim', explode(',', $tandaTerima->size_kontainer)) : [];
                    $seals = ! empty($tandaTerima->no_seal) ? array_map('trim', explode(',', $tandaTerima->no_seal)) : [];
                    foreach ($noKontainers as $idx => $noKon) {
                        if (! empty($noKon)) {
                            $containers[] = [
                                'nomor_kontainer' => $noKon,
                                'ukuran' => $sizes[$idx] ?? $tandaTerima->size_kontainer,
                                'no_seal' => $seals[$idx] ?? $tandaTerima->no_seal,
                            ];
                        }
                    }
                }

                foreach ($containers as $container) {
                    RincianKontainerPelindo::create([
                        'tanda_terima_tanpa_surat_jalan_id' => $tandaTerima->id,
                        'nomor_kontainer' => $container['nomor_kontainer'],
                        'ukuran' => $container['ukuran'],
                        'no_seal' => $container['no_seal'],
                        'kegiatan' => $tandaTerima->aktifitas,
                        'estimasi_nama_kapal' => $tandaTerima->estimasi_naik_kapal,
                        'tanggal' => $tandaTerima->tanggal_tanda_terima ?? now(),
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Error saving to rincian_kontainer_pelindos from TTSJ: '.$e->getMessage());
            }

            DB::commit();

            $message = 'Tanda terima berhasil dibuat.';
            if (isset($prospekCreated) && $prospekCreated) {
                $message .= ' Data juga telah tersimpan sebagai prospek.';
            }

            return redirect()->route('tanda-terima-tanpa-surat-jalan.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            DB::rollback();

            return back()->withInput()
                ->with('error', 'Terjadi kesalahan: '.$e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function print(TandaTerimaTanpaSuratJalan $tandaTerimaTanpaSuratJalan)
    {
        $receipt = $tandaTerimaTanpaSuratJalan->load('dimensiItems');

        return view('tanda-terima-tanpa-surat-jalan.print', ['receipt' => $receipt, 'isLcl' => false]);
    }

    public function show(TandaTerimaTanpaSuratJalan $tandaTerimaTanpaSuratJalan)
    {
        // Load dimensi items relationship
        $tandaTerimaTanpaSuratJalan->load(['dimensiItems', 'term', 'creator', 'updater']);

        return view('tanda-terima-tanpa-surat-jalan.show', compact('tandaTerimaTanpaSuratJalan'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TandaTerimaTanpaSuratJalan $tandaTerimaTanpaSuratJalan)
    {
        $terms = Term::where('status', 'active')->get();
        $pengirims = Pengirim::where('status', 'active')->get();
        $penerimas = Penerima::where('status', 'active')->get()->map(function ($item) {
            return [
                'nama' => $item->nama_penerima,
                'alamat' => $item->alamat,
            ];
        });
        $masters = MasterPengirimPenerima::where('status', 'active')->get()->map(function ($item) {
            return [
                'nama' => $item->nama,
                'alamat' => $item->alamat,
            ];
        });
        $masterPengirimPenerima = $penerimas->concat($masters)->unique('nama')->sortBy('nama')->values()->map(function ($item) {
            return (object) $item;
        });
        $supirs = Karyawan::whereRaw('UPPER(divisi) = ?', ['SUPIR'])
            ->orderBy('nama_panggilan')
            ->get(['id', 'nama_lengkap', 'nama_panggilan']);
        $kranis = Karyawan::whereRaw('UPPER(divisi) = ?', ['KRANI'])->get();
        $tujuan_kirims = MasterTujuanKirim::where('status', 'active')->get();
        $master_kapals = MasterKapal::where('status', 'aktif')->get();

        // Include all non-inactive containers (many records use 'available'/'rented' etc.)
        $kontainers = Kontainer::where('status', '!=', 'inactive')->get();
        $stockKontainers = StockKontainer::active()->get();
        $merged = [];
        foreach ($kontainers as $k) {
            $nomor = $k->nomor_kontainer;
            $merged[$nomor] = [
                'value' => $nomor,
                'label' => $nomor.' (Kontainer)',
                'size' => $k->ukuran ?? null,
                'source' => 'kontainer',
                'status' => $k->status ?? null,
            ];
        }
        foreach ($stockKontainers as $s) {
            $nomor = $s->nomor_kontainer;
            if (! isset($merged[$nomor])) {
                $merged[$nomor] = [
                    'value' => $nomor,
                    'label' => $nomor.' (Stock)',
                    'size' => $s->ukuran ?? null,
                    'source' => 'stock',
                    'status' => $s->status ?? null,
                ];
            }
        }
        $containerOptions = array_values($merged);

        // Eager load dimensiItems for edit view
        $tandaTerimaTanpaSuratJalan->load('dimensiItems');

        return view('tanda-terima-tanpa-surat-jalan.edit', compact('tandaTerimaTanpaSuratJalan', 'terms', 'pengirims', 'masterPengirimPenerima', 'supirs', 'kranis', 'tujuan_kirims', 'master_kapals', 'containerOptions'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TandaTerimaTanpaSuratJalan $tandaTerimaTanpaSuratJalan)
    {
        $validated = $request->validate([
            'tanggal_tanda_terima' => 'required|date',
            'nomor_surat_jalan_customer' => 'nullable|string|max:255',
            'surat_jalan_pabrik' => 'nullable|string|max:255',
            'tanggal_surat_jalan_pabrik' => 'nullable|date',
            'nomor_tanda_terima' => 'required|string|max:255',
            'supir' => 'nullable|string|max:255',
            'kenek' => 'nullable|string|max:255',
            'term_id' => 'nullable|exists:terms,id',
            'aktifitas' => 'nullable|string|max:255',
            'tipe_kontainer' => 'required|string|max:50',
            'jenis_pengiriman' => 'nullable|string|max:255',
            'no_kontainer' => 'nullable|string|max:255',
            'size_kontainer' => 'nullable|string|max:50',
            'pengirim' => 'nullable|string|max:255',
            'nama_pengirim' => 'nullable|string|max:255',
            'pic_pengirim' => 'nullable|string|max:255',
            'telepon_pengirim' => 'nullable|string|max:50',
            'alamat_pengirim' => 'nullable|string',
            'penerima' => 'nullable|string|max:255',
            'nama_penerima' => 'nullable|string|max:255',
            'pic_penerima' => 'nullable|string|max:255',
            'telepon_penerima' => 'nullable|string|max:50',
            'alamat_penerima' => 'nullable|string',
            'notify_party' => 'nullable|string|max:255',
            'alamat_notify_party' => 'nullable|string',
            'telepon' => 'nullable|string|max:50',
            'tujuan_pengiriman' => 'nullable|string|max:255',
            'estimasi_naik_kapal' => 'nullable|string|max:255',
            'no_seal' => 'nullable|string|max:255',
            'tanggal_seal' => 'nullable|date',
            'PIC' => 'nullable|string|max:255',
            // Accept either scalar or array inputs for LCL rows during edit
            'nama_barang' => 'nullable',
            'nama_barang.*' => 'nullable|string',
            'jenis_barang' => 'nullable|string|max:5000',
            'jumlah_barang' => 'nullable|integer|min:1',
            'satuan_barang' => 'nullable|string|max:255',
            'keterangan_barang' => 'nullable|string',
            'berat' => 'nullable|numeric|min:0',
            'satuan_berat' => 'nullable|string|max:10',
            'panjang' => 'nullable',
            'panjang.*' => 'nullable|numeric|min:0',
            'lebar' => 'nullable',
            'lebar.*' => 'nullable|numeric|min:0',
            'tinggi' => 'nullable',
            'tinggi.*' => 'nullable|numeric|min:0',
            'meter_kubik' => 'nullable',
            'meter_kubik.*' => 'nullable|numeric|min:0',
            'tonase' => 'nullable',
            'tonase.*' => 'nullable|numeric|min:0',
            'jumlah' => 'nullable',
            'jumlah.*' => 'nullable|integer|min:0',
            'satuan' => 'nullable',
            'satuan.*' => 'nullable|string|max:50',
            'ukuran' => 'nullable',
            'ukuran.*' => 'nullable|string|max:255',
            'tujuan_pengambilan' => 'required|string|max:255',
            'no_plat' => 'nullable|string|max:20',
            'catatan' => 'nullable|string',
            // Image handling for update
            'gambar_tanda_terima' => 'nullable|array|max:15',
            'gambar_tanda_terima.*' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:10240', // 10MB per file
            'hapus_gambar' => 'nullable|array',
            'hapus_gambar.*' => 'nullable|string',
        ]);

        if (strtolower($validated['tipe_kontainer'] ?? '') === 'cargo') {
            $validated['no_kontainer'] = 'CARGO';
        }

        try {
            DB::beginTransaction();
            $validated['updated_by'] = Auth::user()->name;

            // Map edit blade inputs to correct database fields
            if (! empty($validated['nama_penerima']) && empty($validated['penerima'])) {
                $validated['penerima'] = $validated['nama_penerima'];
            }
            if (! empty($validated['nama_pengirim']) && empty($validated['pengirim'])) {
                $validated['pengirim'] = $validated['nama_pengirim'];
            }
            if (! empty($validated['pic_penerima']) && empty($validated['pic'])) {
                $validated['pic'] = $validated['pic_penerima'];
            }
            // For pic we might prefer pic_pengirim or just use pic_penerima. If edit form uses pic_penerima mostly, this is fine.
            if (! empty($validated['telepon_penerima']) && empty($validated['telepon'])) {
                $validated['telepon'] = $validated['telepon_penerima'];
            }
            if (! empty($validated['nomor_tanda_terima'])) {
                $validated['no_tanda_terima'] = $validated['nomor_tanda_terima'];
            }
            // Clean up non-fillable variables
            unset($validated['nama_penerima'], $validated['nama_pengirim'], $validated['pic_penerima'], $validated['pic_pengirim'], $validated['telepon_penerima'], $validated['telepon_pengirim']);

            // Handle image deletions (existing images removed by user)
            $existingImages = $tandaTerimaTanpaSuratJalan->gambar_tanda_terima ?: [];
            if (is_string($existingImages)) {
                $decoded = json_decode($existingImages, true);
                $existingImages = is_array($decoded) ? $decoded : [];
            }

            $hapusGambar = $request->input('hapus_gambar', []);
            if (is_array($hapusGambar) && count($hapusGambar)) {
                foreach ($hapusGambar as $pathToDelete) {
                    // Normalize storage path (strip possible asset prefix)
                    $normalizedPath = ltrim(preg_replace('#^https?://[^/]+/storage/#', '', $pathToDelete), '/');
                    // Remove from existingImages
                    $existingImages = array_values(array_filter($existingImages, function ($v) use ($normalizedPath) {
                        return $v !== $normalizedPath && ltrim($v, '/') !== ltrim($normalizedPath, '/');
                    }));
                    // Remove from storage if present
                    if (Storage::disk('public')->exists($normalizedPath)) {
                        Storage::disk('public')->delete($normalizedPath);
                    }
                }
            }

            // Handle gambar uploads
            $newUploads = [];
            if ($request->hasFile('gambar_tanda_terima')) {
                $newUploads = $this->handleImageUpload($request->file('gambar_tanda_terima'), $validated['nomor_tanda_terima'] ?? $tandaTerimaTanpaSuratJalan->nomor_tanda_terima);
                if (! empty($newUploads)) {

                    Log::info('New image uploads during update', ['count' => count($newUploads), 'uploaded_by' => Auth::user() ? Auth::user()->name : null]);
                }
            }

            // Merge existing and new uploads
            $mergedImages = array_values(array_filter(array_merge($existingImages, $newUploads)));
            // Enforce max 15 images
            if (count($mergedImages) > 15) {
                $mergedImages = array_slice($mergedImages, 0, 15);
            }
            if (! empty($mergedImages)) {
                $validated['gambar_tanda_terima'] = json_encode($mergedImages);
            } else {
                $validated['gambar_tanda_terima'] = null;
            }

            // Handle LCL-style dimensi arrays when present in the request
            // Convert scalar inputs to arrays if necessary (fallback)
            $namaArray = $request->input('nama_barang');
            $jumlahArray = $request->input('jumlah');
            $satuanArray = $request->input('satuan');
            $panjangArray = $request->input('panjang');
            $lebarArray = $request->input('lebar');
            $tinggiArray = $request->input('tinggi');
            $ukuranArray = $request->input('ukuran');
            $meterArray = $request->input('meter_kubik');
            $tonaseArray = $request->input('tonase');

            // If arrays are provided, sanitize and persist dimensi items
            if (is_array($namaArray) || is_array($panjangArray) || is_array($meterArray) || is_array($ukuranArray)) {
                $maxCount = max(
                    count(is_array($namaArray) ? $namaArray : []),
                    count(is_array($jumlahArray) ? $jumlahArray : []),
                    count(is_array($panjangArray) ? $panjangArray : []),
                    count(is_array($lebarArray) ? $lebarArray : []),
                    count(is_array($tinggiArray) ? $tinggiArray : []),
                    count(is_array($ukuranArray) ? $ukuranArray : []),
                    count(is_array($meterArray) ? $meterArray : []),
                    count(is_array($tonaseArray) ? $tonaseArray : [])
                );

                $namaBarangArray = [];
                $jumlahClean = [];
                $satuanClean = [];
                $panjangClean = [];
                $lebarClean = [];
                $tinggiClean = [];
                $ukuranClean = [];
                $meterClean = [];
                $tonaseClean = [];

                for ($i = 0; $i < $maxCount; $i++) {
                    $namaBarangArray[$i] = isset($namaArray[$i]) ? trim((string) $namaArray[$i]) : null;
                    $jumlahClean[$i] = isset($jumlahArray[$i]) && is_numeric($jumlahArray[$i]) ? (int) $jumlahArray[$i] : null;
                    $satuanClean[$i] = isset($satuanArray[$i]) ? trim((string) $satuanArray[$i]) : null;
                    $panjangClean[$i] = isset($panjangArray[$i]) && is_numeric($panjangArray[$i]) ? (float) $panjangArray[$i] : null;
                    $lebarClean[$i] = isset($lebarArray[$i]) && is_numeric($lebarArray[$i]) ? (float) $lebarArray[$i] : null;
                    $tinggiClean[$i] = isset($tinggiArray[$i]) && is_numeric($tinggiArray[$i]) ? (float) $tinggiArray[$i] : null;
                    $ukuranClean[$i] = isset($ukuranArray[$i]) ? trim((string) $ukuranArray[$i]) : null;
                    $meterClean[$i] = isset($meterArray[$i]) && is_numeric($meterArray[$i]) ? (float) $meterArray[$i] : null;
                    $tonaseClean[$i] = isset($tonaseArray[$i]) && is_numeric($tonaseArray[$i]) ? (float) $tonaseArray[$i] : null;
                }

                // Delete existing items and recreate from arrays
                try {
                    $tandaTerimaTanpaSuratJalan->dimensiItems()->delete();
                } catch (\Exception $e) {
                    // ignore delete errors
                }

                for ($i = 0; $i < $maxCount; $i++) {
                    $n = $namaBarangArray[$i] ?? null;
                    $j = $jumlahClean[$i] ?? null;
                    $s = $satuanClean[$i] ?? null;
                    $p = $panjangClean[$i] ?? null;
                    $l = $lebarClean[$i] ?? null;
                    $t = $tinggiClean[$i] ?? null;
                    $u = $ukuranClean[$i] ?? null;
                    $m = $meterClean[$i] ?? null;
                    $o = $tonaseClean[$i] ?? null;

                    if (! is_null($n) || ! is_null($p) || ! is_null($l) || ! is_null($t) || ! is_null($u) || ! is_null($m) || ! is_null($o)) {
                        $tandaTerimaTanpaSuratJalan->dimensiItems()->create([
                            'nama_barang' => $n,
                            'jumlah' => $j,
                            'satuan' => $s,
                            'panjang' => $p,
                            'lebar' => $l,
                            'tinggi' => $t,
                            'ukuran' => $u,
                            'meter_kubik' => $m,
                            'tonase' => $o,
                            'item_order' => $i,
                        ]);
                    }
                }

                // Update scalar fallback values
                if (! empty($namaBarangArray)) {
                    $uniqueNames = array_filter(array_unique(array_map('trim', $namaBarangArray)));
                    $validated['nama_barang'] = ! empty($uniqueNames) ? \Illuminate\Support\Str::limit(implode(', ', $uniqueNames), 250, '...') : ($validated['nama_barang'] ?? null);
                    $validated['jenis_barang'] = $validated['nama_barang'];
                } else {
                    unset($validated['nama_barang']); // Remove array field if not used
                }

                if (! empty($jumlahClean)) {
                    $validated['jumlah_barang'] = array_sum(array_filter($jumlahClean, 'is_numeric')) ?: ($validated['jumlah_barang'] ?? 1);
                }
                unset($validated['jumlah']); // Always remove array field

                if (! empty($satuanClean)) {
                    $validated['satuan_barang'] = $satuanClean[0] ?? ($validated['satuan_barang'] ?? 'unit');
                }
                unset($validated['satuan']); // Always remove array field

                if (! empty($ukuranClean)) {
                    $validated['ukuran'] = $ukuranClean[0] ?? null;
                } else {
                    unset($validated['ukuran']);
                }

                // Always remove dimension array fields and use aggregated values
                unset($validated['panjang']);
                unset($validated['lebar']);
                unset($validated['tinggi']);

                if (! empty($meterClean)) {
                    $validated['meter_kubik'] = array_sum(array_filter($meterClean, 'is_numeric'));
                } else {
                    unset($validated['meter_kubik']); // Remove if no array input
                }

                if (! empty($tonaseClean)) {
                    $validated['tonase'] = array_sum(array_filter($tonaseClean, 'is_numeric'));
                } else {
                    unset($validated['tonase']); // Remove if no array input
                }
            } else {
                // If no arrays provided, ensure array fields are removed
                unset($validated['nama_barang']);
                unset($validated['jumlah']);
                unset($validated['satuan']);
                unset($validated['ukuran']);
                unset($validated['panjang']);
                unset($validated['lebar']);
                unset($validated['tinggi']);
                unset($validated['meter_kubik']);
                unset($validated['tonase']);
            }

            // Capture old receipt number before update for sync
            $oldNo = $tandaTerimaTanpaSuratJalan->no_tanda_terima ?: $tandaTerimaTanpaSuratJalan->nomor_tanda_terima;

            $tandaTerimaTanpaSuratJalan->update($validated);

            $newNo = $tandaTerimaTanpaSuratJalan->no_tanda_terima ?: $tandaTerimaTanpaSuratJalan->nomor_tanda_terima;

            // SYNC RELATED DATA (Prospek, Manifest, etc.)
            if ($oldNo) {
                // 1. Prospek
                $prospeks = \App\Models\Prospek::where('no_surat_jalan', $oldNo)
                    ->orWhere('keterangan', 'like', "%Tanda Terima Tanpa Surat Jalan: {$oldNo}%")
                    ->get();

                $prospekIds = $prospeks->pluck('id')->toArray();

                foreach ($prospeks as $prospek) {
                    $prospekUpdate = [
                        'no_surat_jalan' => $newNo,
                        'keterangan' => str_replace($oldNo, $newNo, $prospek->keterangan),
                        'tanggal' => $tandaTerimaTanpaSuratJalan->tanggal_tanda_terima,
                        'nama_supir' => $tandaTerimaTanpaSuratJalan->supir ?: 'Supir Customer',
                        'barang' => $tandaTerimaTanpaSuratJalan->nama_barang ?? $tandaTerimaTanpaSuratJalan->jenis_barang ?? 'Barang',
                        'pt_pengirim' => $tandaTerimaTanpaSuratJalan->pengirim,
                        'nomor_kontainer' => $tandaTerimaTanpaSuratJalan->no_kontainer,
                        'no_seal' => $tandaTerimaTanpaSuratJalan->no_seal,
                        'tujuan_pengiriman' => $tandaTerimaTanpaSuratJalan->tujuan_pengiriman,
                        'nama_kapal' => $tandaTerimaTanpaSuratJalan->estimasi_naik_kapal,
                        'total_ton' => $tandaTerimaTanpaSuratJalan->total_tonase ?: $tandaTerimaTanpaSuratJalan->tonase,
                        'total_volume' => $tandaTerimaTanpaSuratJalan->total_volume ?: $tandaTerimaTanpaSuratJalan->meter_kubik,
                        'kuantitas' => $tandaTerimaTanpaSuratJalan->jumlah_barang ?: ($tandaTerimaTanpaSuratJalan->dimensiItems()->sum('jumlah') ?: 1),
                        'updated_by' => Auth::id(),
                    ];

                    if (! empty($tandaTerimaTanpaSuratJalan->size_kontainer)) {
                        $sizeStr = $tandaTerimaTanpaSuratJalan->size_kontainer;
                        if (strpos($sizeStr, '20') !== false) {
                            $prospekUpdate['ukuran'] = '20';
                        } elseif (strpos($sizeStr, '40') !== false) {
                            $prospekUpdate['ukuran'] = '40';
                        } elseif (strpos($sizeStr, '45') !== false) {
                            $prospekUpdate['ukuran'] = '45';
                        } elseif (strpos($sizeStr, '53') !== false) {
                            $prospekUpdate['ukuran'] = '53';
                        }
                    }

                    $prospek->update($prospekUpdate);
                }

                // 2. Manifests
                \App\Models\Manifest::where('nomor_tanda_terima', $oldNo)
                    ->update([
                        'nomor_tanda_terima' => $newNo,
                        'nomor_kontainer' => $tandaTerimaTanpaSuratJalan->no_kontainer,
                        'no_seal' => $tandaTerimaTanpaSuratJalan->no_seal,
                        'pengirim' => $tandaTerimaTanpaSuratJalan->pengirim,
                        'penerima' => $tandaTerimaTanpaSuratJalan->penerima,
                        'nama_barang' => $tandaTerimaTanpaSuratJalan->nama_barang ?? $tandaTerimaTanpaSuratJalan->jenis_barang ?? 'Barang',
                        'updated_by' => Auth::id(),
                    ]);

                // If we have prospek IDs, sync more tables
                if (! empty($prospekIds)) {
                    // BLs
                    DB::table('bls')->whereIn('prospek_id', $prospekIds)->update([
                        'pengirim' => $tandaTerimaTanpaSuratJalan->pengirim,
                        'penerima' => $tandaTerimaTanpaSuratJalan->penerima,
                        'updated_at' => now(),
                    ]);
                }
            }

            DB::commit();

            return redirect()->route('tanda-terima-tanpa-surat-jalan.index')
                ->with('success', 'Tanda terima berhasil diupdate.');
        } catch (\Exception $e) {
            DB::rollback();

            return back()->withInput()
                ->with('error', 'Terjadi kesalahan: '.$e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TandaTerimaTanpaSuratJalan $tandaTerimaTanpaSuratJalan)
    {
        try {
            $tandaTerimaTanpaSuratJalan->delete();

            return redirect()->route('tanda-terima-tanpa-surat-jalan.index')
                ->with('success', 'Tanda terima berhasil dihapus.');
        } catch (\Exception $e) {
            return back()->with('error', 'Terjadi kesalahan: '.$e->getMessage());
        }
    }

    /**
     * Handle image upload for tanda terima images
     *
     * @param  array  $uploadedFiles
     * @param  string  $nomorTandaTerima
     * @return array Array of uploaded image paths
     */
    private function handleImageUpload($uploadedFiles, $nomorTandaTerima = null)
    {
        $imagePaths = [];

        try {
            foreach ($uploadedFiles as $index => $file) {
                if ($file->isValid()) {
                    // Generate filename based on nomor tanda terima
                    $extension = $file->getClientOriginalExtension();

                    if ($nomorTandaTerima) {
                        // Clean nomor tanda terima for filename (remove special characters)
                        $cleanNomor = preg_replace('/[^A-Za-z0-9\-]/', '_', $nomorTandaTerima);
                        $filename = $cleanNomor.'_gambar_'.($index + 1).'.'.$extension;
                    } else {
                        // Fallback to timestamp if nomor tanda terima not available
                        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                        $filename = 'tanda_terima_'.time().'_'.uniqid().'_'.Str::slug($originalName).'.'.$extension;
                    }

                    // Store in public disk under tanda-terima directory
                    $path = $file->storeAs('tanda-terima', $filename, 'public');

                    if ($path) {
                        $imagePaths[] = $path;

                        Log::info('Tanda terima image uploaded successfully', [
                            'original_name' => $file->getClientOriginalName(),
                            'stored_path' => $path,
                            'filename' => $filename,
                            'nomor_tanda_terima' => $nomorTandaTerima,
                            'file_size' => $file->getSize(),
                            'uploaded_by' => Auth::user() ? Auth::user()->name : null,
                        ]);
                    }
                } else {
                    Log::warning('Invalid file uploaded for tanda terima', [
                        'file_name' => $file->getClientOriginalName(),
                        'error' => $file->getErrorMessage(),
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error('Error uploading tanda terima images: '.$e->getMessage(), [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }

        return $imagePaths;
    }

    /**
     * Download image with proper filename based on nomor tanda terima
     */
    public function downloadImage(TandaTerimaTanpaSuratJalan $tandaTerimaTanpaSuratJalan, $imageIndex)
    {
        try {
            $gambarArray = $tandaTerimaTanpaSuratJalan->gambar_tanda_terima;

            // Ensure we have an array
            if (is_string($gambarArray)) {
                $gambarArray = json_decode($gambarArray, true);
            }
            if (! is_array($gambarArray)) {
                $gambarArray = [];
            }

            // Check if index exists
            if (! isset($gambarArray[$imageIndex])) {
                abort(404, 'Gambar tidak ditemukan');
            }

            $imagePath = $gambarArray[$imageIndex];
            $fullPath = storage_path('app/public/'.ltrim($imagePath, '/'));

            // Check if file exists
            if (! file_exists($fullPath)) {
                abort(404, 'File gambar tidak ditemukan');
            }

            // Get file extension
            $extension = pathinfo($fullPath, PATHINFO_EXTENSION);

            // Create download filename with nomor tanda terima
            $downloadName = 'tanda_terima_'.
                           Str::slug($tandaTerimaTanpaSuratJalan->no_tanda_terima).
                           '_gambar_'.($imageIndex + 1).
                           '.'.$extension;

            return response()->download($fullPath, $downloadName);

        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mendownload gambar.');
        }
    }

    /**
     * Add container to prospek
     */
    public function addToProspek(TandaTerimaTanpaSuratJalan $tandaTerimaTanpaSuratJalan)
    {
        try {
            $nomorKontainers = array_filter(explode(',', $tandaTerimaTanpaSuratJalan->no_kontainer ?? ''), 'trim');
            $noSeals = array_filter(explode(',', $tandaTerimaTanpaSuratJalan->no_seal ?? ''), 'trim');
            $sizes = array_filter(explode(',', $tandaTerimaTanpaSuratJalan->size_kontainer ?? ''), 'trim');

            if (empty($nomorKontainers) && ($tandaTerimaTanpaSuratJalan->tipe_kontainer ?? 'fcl') !== 'cargo') {
                return back()->with('error', 'Tidak ada nomor kontainer yang valid.');
            }

            // Handle for empty containers (Cargo)
            if (empty($nomorKontainers)) {
                $nomorKontainers = ['CARGO'];
            }

            $successCount = 0;

            foreach ($nomorKontainers as $index => $noKontainer) {
                $noKontainer = trim($noKontainer);

                // Tentukan seal untuk kontainer ini
                $currentSeal = isset($noSeals[$index]) ? trim($noSeals[$index]) : (isset($noSeals[0]) ? trim($noSeals[0]) : null);

                // Tentukan ukuran untuk kontainer ini
                $currentSizeRaw = isset($sizes[$index]) ? trim($sizes[$index]) : (isset($sizes[0]) ? trim($sizes[0]) : null);
                $ukuran = null;
                if ($currentSizeRaw) {
                    if (strpos($currentSizeRaw, '20') !== false) {
                        $ukuran = '20';
                    } elseif (strpos($currentSizeRaw, '40') !== false) {
                        $ukuran = '40';
                    } elseif (strpos($currentSizeRaw, '45') !== false) {
                        $ukuran = '45';
                    } elseif (strpos($currentSizeRaw, '53') !== false) {
                        $ukuran = '53';
                    }
                }

                $tipeProspek = strtoupper($tandaTerimaTanpaSuratJalan->tipe_kontainer ?: 'CARGO');

                $prospekData = [
                    'tanggal' => $tandaTerimaTanpaSuratJalan->tanggal_tanda_terima,
                    'nama_supir' => $tandaTerimaTanpaSuratJalan->supir ?: 'Tidak ada supir',
                    'barang' => $tandaTerimaTanpaSuratJalan->jenis_barang ?? $tandaTerimaTanpaSuratJalan->nama_barang ?? 'Barang',
                    'pt_pengirim' => $tandaTerimaTanpaSuratJalan->pengirim ?? 'Tidak ada pengirim',
                    'ukuran' => $ukuran,
                    'tipe' => $tipeProspek,
                    'nomor_kontainer' => $noKontainer,
                    'no_seal' => $currentSeal,
                    'no_surat_jalan' => $tandaTerimaTanpaSuratJalan->no_tanda_terima ?? $tandaTerimaTanpaSuratJalan->nomor_tanda_terima,
                    'tujuan_pengiriman' => $tandaTerimaTanpaSuratJalan->tujuan_pengiriman ?: 'Tidak ada tujuan',
                    'nama_kapal' => $tandaTerimaTanpaSuratJalan->estimasi_naik_kapal ?: 'Tidak ada nama kapal',
                    'total_ton' => $tandaTerimaTanpaSuratJalan->total_tonase ?: $tandaTerimaTanpaSuratJalan->tonase,
                    'total_volume' => $tandaTerimaTanpaSuratJalan->total_volume ?: $tandaTerimaTanpaSuratJalan->meter_kubik,
                    'kuantitas' => $tandaTerimaTanpaSuratJalan->jumlah_barang ?: ($tandaTerimaTanpaSuratJalan->dimensiItems()->sum('jumlah') ?: 1),
                    'keterangan' => 'Data manual transfer TTSJ: '.($tandaTerimaTanpaSuratJalan->no_tanda_terima ?? $tandaTerimaTanpaSuratJalan->nomor_tanda_terima).' Kegiatan: '.($tandaTerimaTanpaSuratJalan->aktifitas ?? ''),
                    'status' => 'aktif',
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ];

                $prospek = Prospek::create($prospekData);
                $successCount++;
            }

            $message = "Berhasil memasukkan {$successCount} data ".($tandaTerimaTanpaSuratJalan->no_tanda_terima ?? $tandaTerimaTanpaSuratJalan->nomor_tanda_terima).' ke prospek!';

            return back()->with('success', $message);

        } catch (\Exception $e) {
            Log::error('Error adding to prospek: '.$e->getMessage());

            return back()->with('error', 'Gagal memasukkan data ke prospek: '.$e->getMessage());
        }
    }

    /**
     * Sync penerima and pengirim data to related tables.
     */
    public function syncPenerimaPengirim($id)
    {
        try {
            DB::beginTransaction();
            $tt = TandaTerimaTanpaSuratJalan::findOrFail($id);
            $penerima = $tt->penerima;
            $pengirim = $tt->pengirim;

            $updatedCounts = [];

            // 1. Prospek
            $prospeks = \App\Models\Prospek::where('keterangan', 'like', '%Tanda Terima Tanpa Surat Jalan: '.$tt->no_tanda_terima.'%')->get();
            $prospekIds = $prospeks->pluck('id')->toArray();

            $prospekCounts = 0;
            foreach ($prospeks as $prospek) {
                $updateData = [];
                if (\Illuminate\Support\Facades\Schema::hasColumn('prospek', 'pt_pengirim')) {
                    $updateData['pt_pengirim'] = $pengirim;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('prospek', 'penerima')) {
                    $updateData['penerima'] = $penerima;
                }
                if (! empty($updateData)) {
                    DB::table('prospek')->where('id', $prospek->id)->update($updateData);
                    $prospekCounts++;
                }
            }

            // 2. Naik Kapal
            $naikKapalCounts = 0;
            if (! empty($prospekIds)) {
                $updateData = [];
                if (\Illuminate\Support\Facades\Schema::hasColumn('naik_kapal', 'penerima')) {
                    $updateData['penerima'] = $penerima;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('naik_kapal', 'pengirim')) {
                    $updateData['pengirim'] = $pengirim;
                }
                if (! empty($updateData)) {
                    $naikKapalCounts = DB::table('naik_kapal')->whereIn('prospek_id', $prospekIds)->update($updateData);
                }
            }

            // 3. Manifests
            $manifestCounts = 0;
            $updateData = [];
            if (\Illuminate\Support\Facades\Schema::hasColumn('manifests', 'penerima')) {
                $updateData['penerima'] = $penerima;
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('manifests', 'pengirim')) {
                $updateData['pengirim'] = $pengirim;
            }
            if (! empty($updateData)) {
                $q = DB::table('manifests')->where('nomor_tanda_terima', $tt->no_tanda_terima);
                if (! empty($prospekIds)) {
                    $q->orWhereIn('prospek_id', $prospekIds);
                }
                $manifestCounts = $q->update($updateData);
            }

            // 4. BLs
            $blCounts = 0;
            $updateData = [];
            if (\Illuminate\Support\Facades\Schema::hasColumn('bls', 'penerima')) {
                $updateData['penerima'] = $penerima;
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('bls', 'pengirim')) {
                $updateData['pengirim'] = $pengirim;
            }
            if (! empty($updateData) && ! empty($prospekIds)) {
                $blCounts = DB::table('bls')->whereIn('prospek_id', $prospekIds)->update($updateData);
            }

            DB::commit();

            return redirect()->back()->with('success', "Data penerima dan pengirim berhasil disinkronisasi: Prospek ($prospekCounts), Naik Kapal ($naikKapalCounts), Manifest ($manifestCounts), BL ($blCounts).");
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Gagal melakukan sinkronisasi: '.$e->getMessage());
        }
    }
}

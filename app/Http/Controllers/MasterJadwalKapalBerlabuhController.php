<?php

namespace App\Http\Controllers;

use App\Exports\MasterJadwalKapalBerlabuhExport;
use App\Models\JadwalKapalBerlabuhUniversal;
use App\Models\MasterJadwalKapalBerlabuh;
use App\Models\MasterKapal;
use App\Models\MasterPelabuhan;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class MasterJadwalKapalBerlabuhController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:master-jadwal-kapal-berlabuh-view', ['only' => ['index', 'show', 'universal']]);
        $this->middleware('permission:master-jadwal-kapal-berlabuh-create', ['only' => ['create', 'store', 'storeUniversal']]);
        $this->middleware('permission:master-jadwal-kapal-berlabuh-update', ['only' => ['edit', 'update', 'updateUniversal']]);
        $this->middleware('permission:master-jadwal-kapal-berlabuh-delete', ['only' => ['destroy', 'destroyUniversal']]);
        $this->middleware('permission:master-jadwal-kapal-berlabuh-export', ['only' => ['export']]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->query('tampilan') !== 'master') {
            return $this->universal();
        }

        $query = MasterJadwalKapalBerlabuh::query()->with(['kapal', 'pelabuhanRelation']);

        // Search
        if ($request->filled('search')) {
            $query->search($request->search);
        }

        // Filter Pelabuhan
        if ($request->filled('pelabuhan')) {
            $query->byPelabuhan($request->pelabuhan);
        }

        // Filter Kapal
        if ($request->filled('nama_kapal')) {
            $query->byKapal($request->nama_kapal);
        }

        // Filter Status
        if ($request->filled('status')) {
            $query->byStatus($request->status);
        }

        // Date range filter based on ETD / ETA
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('tanggal_etd', [$request->start_date, $request->end_date]);
        }

        // Sorting
        $query->orderBy('pelabuhan', 'asc')->orderBy('tanggal_etd', 'asc');

        $perPage = $request->get('per_page', 50);
        $perPage = in_array($perPage, [10, 25, 50, 100, 200]) ? $perPage : 50;

        $jadwals = $query->paginate($perPage)->withQueryString();

        // Statistics
        $stats = [
            'total' => MasterJadwalKapalBerlabuh::count(),
            'aktif' => MasterJadwalKapalBerlabuh::where('status', 'aktif')->count(),
            'selesai' => MasterJadwalKapalBerlabuh::where('status', 'selesai')->count(),
            'batal' => MasterJadwalKapalBerlabuh::where('status', 'batal')->count(),
        ];

        // Dropdown data for filter
        $pelabuhanList = MasterJadwalKapalBerlabuh::whereNotNull('pelabuhan')
            ->distinct()
            ->orderBy('pelabuhan')
            ->pluck('pelabuhan');

        $kapalList = MasterJadwalKapalBerlabuh::whereNotNull('nama_kapal')
            ->distinct()
            ->orderBy('nama_kapal')
            ->pluck('nama_kapal');

        return view('master-jadwal-kapal-berlabuh.index', compact('jadwals', 'stats', 'pelabuhanList', 'kapalList'));
    }

    public function universal()
    {
        $normalize = fn ($column) => "UPPER(REPLACE(REPLACE(TRIM({$column}), '.', ''), ' ', ''))";
        $lastVoyage = \App\Models\Manifest::query()->select('no_voyage')
            ->whereRaw($normalize('manifests.nama_kapal').' = '.$normalize('master_kapals.nama_kapal'))
            ->whereNotNull('no_voyage')->whereRaw("TRIM(no_voyage) <> ''")
            ->orderByRaw('COALESCE(tanggal_berangkat, tanggal_muat, DATE(created_at)) DESC')
            ->orderByDesc('id')->limit(1);
        $masterKapals = MasterKapal::where('status', 'aktif')->select(['id', 'nama_kapal'])
            ->selectSub($lastVoyage, 'last_voyage')->orderBy('nama_kapal')->get();

        $savedJadwals = JadwalKapalBerlabuhUniversal::orderByDesc('id')->paginate(25);

        return view('master-jadwal-kapal-berlabuh.universal', compact('masterKapals', 'savedJadwals'));
    }

    public function storeUniversal(Request $request)
    {
        $validated = $this->validateUniversal($request);
        $kapals = MasterKapal::whereIn('id', array_column($validated['jadwals'], 'master_kapal_id'))->get()->keyBy('id');
        \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $kapals) {
            foreach ($validated['jadwals'] as $row) {
                JadwalKapalBerlabuhUniversal::create($this->universalAttributes($row, $kapals[$row['master_kapal_id']]) + ['created_by' => auth()->id()]);
            }
        });

        return redirect()->route('master-jadwal-kapal-berlabuh.universal')
            ->with('success', count($validated['jadwals']).' jadwal kapal berhasil disimpan.');
    }

    private function validateUniversal(Request $request, int $max = 100): array
    {
        return $request->validate([
            'jadwals' => 'required|array|min:1|max:'.$max,
            'jadwals.*.master_kapal_id' => ['required', 'integer', 'distinct', \Illuminate\Validation\Rule::exists('master_kapals', 'id')->where('status', 'aktif')->whereNull('deleted_at')],
            'jadwals.*.no_voyage' => 'nullable|string|max:100',
            'jadwals.*.tanggal_etd' => 'required|date_format:Y-m-d',
            'jadwals.*.estimasi_hari' => 'sometimes|required|integer|min:0|max:3650',
            'jadwals.*.tanggal_eta' => 'nullable|date_format:Y-m-d',
            'jadwals.*.posisi' => 'nullable|string|max:255',
            'jadwals.*.keterangan' => 'nullable|string|max:5000',
        ], [
            'jadwals.required' => 'Pilih minimal satu kapal untuk dibuatkan jadwal.',
            'jadwals.*.master_kapal_id.distinct' => 'Kapal yang sama hanya boleh dipilih satu kali.',
        ]);
    }

    private function universalAttributes(array $row, MasterKapal $kapal): array
    {
        return [
            'master_kapal_id' => $row['master_kapal_id'],
            'nama_kapal' => $kapal->nama_kapal,
            'no_voyage' => $row['no_voyage'] ?? null,
            'tanggal_etd' => $row['tanggal_etd'] ?? null,
            'estimasi_hari' => (int) ($row['estimasi_hari'] ?? 3),
            'tanggal_eta' => \Carbon\CarbonImmutable::parse($row['tanggal_etd'])->addDays((int) ($row['estimasi_hari'] ?? 3))->toDateString(),
            'posisi' => $row['posisi'] ?? null,
            'keterangan' => $row['keterangan'] ?? null,
            'status' => 'aktif',
        ];
    }

    public function updateUniversal(Request $request, $id)
    {
        $jadwal = JadwalKapalBerlabuhUniversal::findOrFail($id);
        $validated = $this->validateUniversal($request, 1);
        $row = array_values($validated['jadwals'])[0];
        $kapal = MasterKapal::findOrFail($row['master_kapal_id']);
        $attributes = $this->universalAttributes($row, $kapal);
        unset($attributes['status']);
        $jadwal->update($attributes + ['updated_by' => auth()->id()]);

        return redirect()->route('master-jadwal-kapal-berlabuh.universal')
            ->with('success', 'Jadwal kapal berhasil diperbarui.');
    }

    public function destroyUniversal($id)
    {
        JadwalKapalBerlabuhUniversal::findOrFail($id)->delete();

        return redirect()->route('master-jadwal-kapal-berlabuh.universal')
            ->with('success', 'Jadwal kapal berhasil dihapus.');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $masterKapals = MasterKapal::where('status', 'aktif')
            ->orderBy('nama_kapal', 'asc')
            ->get();

        $masterPelabuhans = MasterPelabuhan::where('status', 'aktif')
            ->orderBy('nama_pelabuhan', 'asc')
            ->get();

        return view('master-jadwal-kapal-berlabuh.create', compact('masterKapals', 'masterPelabuhans'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'pelabuhan' => 'required|string|max:255',
            'master_pelabuhan_id' => 'nullable|exists:master_pelabuhans,id',
            'nama_kapal' => 'required|string|max:255',
            'master_kapal_id' => 'nullable|exists:master_kapals,id',
            'no_voyage' => 'nullable|string|max:100',
            'tanggal_closing' => 'nullable|date',
            'tanggal_etd' => 'nullable|date',
            'tanggal_eta' => 'nullable|date',
            'status' => 'required|in:aktif,selesai,batal',
            'keterangan' => 'nullable|string',
            'posisi' => 'nullable|string|max:255',
        ], [
            'pelabuhan.required' => 'Pelabuhan / Rute Tujuan wajib diisi.',
            'nama_kapal.required' => 'Nama kapal wajib diisi.',
            'status.required' => 'Status wajib dipilih.',
        ]);

        // Auto-match master_kapal_id if not explicitly provided
        if (empty($validated['master_kapal_id'])) {
            $kapal = MasterKapal::where('nama_kapal', $validated['nama_kapal'])->first();
            if ($kapal) {
                $validated['master_kapal_id'] = $kapal->id;
            }
        }

        // Auto-match master_pelabuhan_id if not explicitly provided
        if (empty($validated['master_pelabuhan_id'])) {
            $pelabuhan = MasterPelabuhan::where('nama_pelabuhan', $validated['pelabuhan'])->first();
            if ($pelabuhan) {
                $validated['master_pelabuhan_id'] = $pelabuhan->id;
            }
        }

        MasterJadwalKapalBerlabuh::create($validated);

        return redirect()->route('master-jadwal-kapal-berlabuh.index')
            ->with('success', 'Jadwal kapal berlabuh berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $jadwal = MasterJadwalKapalBerlabuh::with(['kapal', 'pelabuhanRelation', 'creator', 'updater'])
            ->findOrFail($id);

        return view('master-jadwal-kapal-berlabuh.show', compact('jadwal'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $jadwal = MasterJadwalKapalBerlabuh::findOrFail($id);

        $masterKapals = MasterKapal::where('status', 'aktif')
            ->orderBy('nama_kapal', 'asc')
            ->get();

        $masterPelabuhans = MasterPelabuhan::where('status', 'aktif')
            ->orderBy('nama_pelabuhan', 'asc')
            ->get();

        return view('master-jadwal-kapal-berlabuh.edit', compact('jadwal', 'masterKapals', 'masterPelabuhans'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $jadwal = MasterJadwalKapalBerlabuh::findOrFail($id);

        $validated = $request->validate([
            'pelabuhan' => 'required|string|max:255',
            'master_pelabuhan_id' => 'nullable|exists:master_pelabuhans,id',
            'nama_kapal' => 'required|string|max:255',
            'master_kapal_id' => 'nullable|exists:master_kapals,id',
            'no_voyage' => 'nullable|string|max:100',
            'tanggal_closing' => 'nullable|date',
            'tanggal_etd' => 'nullable|date',
            'tanggal_eta' => 'nullable|date',
            'status' => 'required|in:aktif,selesai,batal',
            'keterangan' => 'nullable|string',
            'posisi' => 'nullable|string|max:255',
        ], [
            'pelabuhan.required' => 'Pelabuhan / Rute Tujuan wajib diisi.',
            'nama_kapal.required' => 'Nama kapal wajib diisi.',
            'status.required' => 'Status wajib dipilih.',
        ]);

        if (empty($validated['master_kapal_id'])) {
            $kapal = MasterKapal::where('nama_kapal', $validated['nama_kapal'])->first();
            $validated['master_kapal_id'] = $kapal ? $kapal->id : null;
        }

        if (empty($validated['master_pelabuhan_id'])) {
            $pelabuhan = MasterPelabuhan::where('nama_pelabuhan', $validated['pelabuhan'])->first();
            $validated['master_pelabuhan_id'] = $pelabuhan ? $pelabuhan->id : null;
        }

        $jadwal->update($validated);

        return redirect()->route('master-jadwal-kapal-berlabuh.index')
            ->with('success', 'Jadwal kapal berlabuh berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $jadwal = MasterJadwalKapalBerlabuh::findOrFail($id);
        $jadwal->delete();

        return redirect()->route('master-jadwal-kapal-berlabuh.index')
            ->with('success', 'Jadwal kapal berlabuh berhasil dihapus.');
    }

    /**
     * Export data to Excel.
     */
    public function export(Request $request)
    {
        $query = MasterJadwalKapalBerlabuh::query()->with(['kapal', 'pelabuhanRelation']);

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        if ($request->filled('pelabuhan')) {
            $query->byPelabuhan($request->pelabuhan);
        }

        if ($request->filled('nama_kapal')) {
            $query->byKapal($request->nama_kapal);
        }

        if ($request->filled('status')) {
            $query->byStatus($request->status);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('tanggal_etd', [$request->start_date, $request->end_date]);
        }

        $sortBy = $request->get('sort_by', 'tanggal_etd');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $jadwals = $query->get();

        $filename = 'jadwal_kapal_berlabuh_'.date('Ymd_His').'.xlsx';

        return Excel::download(new MasterJadwalKapalBerlabuhExport($jadwals, $request->pelabuhan), $filename);
    }
}

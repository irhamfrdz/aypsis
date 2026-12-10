<?php

namespace App\Http\Controllers;

use App\Models\Mobil;
use App\Services\MobilAssetSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;

class MobilController extends Controller
{
    /**
     * Menampilkan daftar semua mobil.
     */
    public function index(Request $request)
    {
        $query = Mobil::with(['karyawan', 'buntut', 'tractorHeads']);

        // Filter berdasarkan lokasi mobil untuk user cabang BTM
        $currentUser = auth()->user();
        if ($currentUser && $currentUser->karyawan && $currentUser->karyawan->cabang === 'BTM') {
            // Filter mobil berdasarkan lokasi BTM (Batam) untuk user BTM
            $query->where('lokasi', 'BTM');
        }

        // Location filter
        if ($request->filled('lokasi')) {
            $query->where('lokasi', $request->lokasi);
        }

        // Roda filter
        if ($request->filled('roda')) {
            $query->where('roda', $request->roda);
        }

        // Date range filter for jatuh tempo
        if ($request->filled('jenis_tanggal')) {
            $fieldMap = [
                'asuransi' => 'tanggal_jatuh_tempo_asuransi',
                'pajak_stnk' => 'pajak_stnk',
                'pajak_kir' => 'pajak_kir',
                'pajak_plat' => 'pajak_plat',
            ];

            $field = $fieldMap[$request->jenis_tanggal] ?? null;

            if ($field) {
                if ($request->filled('tanggal_dari') && $request->filled('tanggal_sampai')) {
                    $query->whereBetween($field, [$request->tanggal_dari, $request->tanggal_sampai]);
                } elseif ($request->filled('tanggal_dari')) {
                    $query->where($field, '>=', $request->tanggal_dari);
                } elseif ($request->filled('tanggal_sampai')) {
                    $query->where($field, '<=', $request->tanggal_sampai);
                }
            }
        }

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('kode_no', 'like', "%{$search}%")
                    ->orWhere('nomor_polisi', 'like', "%{$search}%")
                    ->orWhere('nickname', 'like', "%{$search}%")
                    ->orWhere('no_kir', 'like', "%{$search}%")
                    ->orWhere('merek', 'like', "%{$search}%")
                    ->orWhere('jenis', 'like', "%{$search}%")
                    ->orWhere('roda', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%")
                    ->orWhere('no_mesin', 'like', "%{$search}%")
                    ->orWhere('nomor_rangka', 'like', "%{$search}%")
                    ->orWhere('bpkb', 'like', "%{$search}%")
                    ->orWhere('atas_nama', 'like', "%{$search}%")
                    ->orWhere('pemakai', 'like', "%{$search}%")
                    ->orWhereHas('karyawan', function ($subQ) use ($search) {
                        $subQ->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%");
                    });
            });
        }

        // Get per_page from request, default to 15
        $perPage = $request->get('per_page', 15);
        $perPage = in_array($perPage, [15, 50, 100]) ? $perPage : 15;

        $mobils = $query->latest()->paginate($perPage);

        // Preserve all query parameters in pagination links
        $mobils->appends($request->query());

        // Get distinct locations for filter dropdown
        $locations = Mobil::whereNotNull('lokasi')
            ->where('lokasi', '!=', '')
            ->distinct()
            ->orderBy('lokasi')
            ->pluck('lokasi');

        // Get distinct roda values for filter dropdown
        $rodas = Mobil::whereNotNull('roda')
            ->distinct()
            ->orderBy('roda')
            ->pluck('roda');

        return view('master-mobil.index', compact('mobils', 'locations', 'rodas'));
    }

    /**
     * Menampilkan form untuk membuat mobil baru.
     */
    public function create()
    {
        $karyawansQuery = \App\Models\Karyawan::select('id', 'nama_lengkap', 'nama_panggilan', 'nik', 'divisi', 'cabang');

        // Filter karyawan berdasarkan cabang user yang login - HANYA untuk user cabang BTM
        $currentUser = auth()->user();
        if ($currentUser && $currentUser->karyawan && $currentUser->karyawan->cabang === 'BTM') {
            $karyawansQuery->where('cabang', 'BTM');
        }

        $karyawans = $karyawansQuery->orderBy('nama_panggilan')->get();

        // Generate kode nomor otomatis untuk ditampilkan di form
        $nextKodeNomor = $this->generateKodeNomor();

        $buntuts = Mobil::whereRaw('(UPPER(TRIM(jenis)) = ? OR UPPER(TRIM(jenis)) LIKE ?)', ['BUNTUT', 'BUNTUT %'])->orderBy('kode_no')->get();

        return view('master-mobil.create', compact('karyawans', 'nextKodeNomor', 'buntuts'));
    }

    /**
     * Menyimpan mobil baru ke dalam database.
     */
    public function store(Request $request)
    {
        // Generate kode nomor otomatis jika tidak diisi
        if (empty($request->kode_no)) {
            $request->merge(['kode_no' => $this->generateKodeNomor()]);
        }

        $isTractorHead = strtoupper(trim((string) $request->input('jenis'))) === 'TRACTOR HEAD';

        $validated = $request->validate([
            'kode_no' => 'nullable|string|max:50|unique:mobils,kode_no',
            'nomor_polisi' => 'nullable|string|max:20|unique:mobils,nomor_polisi',
            'nickname' => 'nullable|string|max:50',
            'lokasi' => 'nullable|string|max:100',
            'merek' => 'nullable|string|max:50',
            'jenis' => 'nullable|string|max:50',
            'ukuran_tractor_head' => [Rule::requiredIf($isTractorHead), 'nullable', Rule::in(['panjang', 'pendek'])],
            'buntut_id' => [Rule::excludeIf(! $isTractorHead), Rule::requiredIf($isTractorHead), 'integer',
                Rule::exists('mobils', 'id')->where(fn ($query) => $query->whereRaw('(UPPER(TRIM(jenis)) = ? OR UPPER(TRIM(jenis)) LIKE ?)', ['BUNTUT', 'BUNTUT %']))],
            'roda' => 'nullable|integer|min:1|max:50',
            'tahun_pembuatan' => 'nullable|integer|min:1900|max:'.(date('Y') + 1),
            'bpkb' => 'nullable|string|max:50',
            'no_mesin' => 'nullable|string|max:50',
            'nomor_rangka' => 'nullable|string|max:50',
            'pajak_stnk' => 'nullable|date',
            'pajak_plat' => 'nullable|date',
            'no_kir' => 'nullable|string|max:50',
            'pajak_kir' => 'nullable|date',
            'atas_nama' => 'nullable|string|max:100',
            'pemakai' => 'nullable|string|max:100',
            'asuransi' => 'nullable|string|max:100',
            'tanggal_jatuh_tempo_asuransi' => 'nullable|date',
            'warna_plat' => 'nullable|string|max:20',
            'catatan' => 'nullable|string|max:500',
            'karyawan_id' => 'required_if:is_asset_karyawan,1|nullable|exists:karyawans,id',
            'is_asset_karyawan' => 'sometimes|boolean',
            'tanggal_tanda_terima_asset' => 'nullable|date',
            'status_operasional' => 'nullable|in:Tersedia,Digunakan,Dalam Pemeliharaan,Dipinjam,Dijual',
            'kondisi_fisik' => 'nullable|in:Baik,Rusak Ringan,Rusak Berat,Afkir',
            'kategori_asset' => 'nullable|in:Elektronik,Kendaraan,Alat Berat',
            'imei_gps' => 'nullable|string|max:50|unique:mobils,imei_gps',
        ]);

        $validated['is_asset_karyawan'] = $request->boolean('is_asset_karyawan');
        $validated['ukuran_tractor_head'] = $isTractorHead ? $validated['ukuran_tractor_head'] : null;
        $validated['buntut_id'] = $isTractorHead ? $validated['buntut_id'] : null;
        DB::transaction(function () use ($validated, $request) {
            $mobil = Mobil::create($validated);
            app(MobilAssetSyncService::class)->sync($mobil, $request->user()?->id);

            // Update nomor polisi pada karyawan jika ada karyawan dan nomor polisi diisi
            if (! empty($validated['karyawan_id']) && ! empty($validated['nomor_polisi'])) {
                \App\Models\Karyawan::where('id', $validated['karyawan_id'])
                    ->update(['plat' => $validated['nomor_polisi']]);
            }
        });

        return redirect()->route('master.mobil.index')->with('success', 'Data mobil berhasil ditambahkan.');
    }

    /**
     * Generate kode nomor otomatis dengan format: AT1 + MMYY + XXXXX
     * Running number berjalan global tanpa reset per bulan/tahun
     */
    private function generateKodeNomor()
    {
        $prefix = 'AT1';
        $month = date('m'); // 2 digit bulan
        $year = date('y');  // 2 digit tahun

        // Format pattern untuk bulan dan tahun saat ini
        $pattern = $prefix.$month.$year;

        // Cari nomor terakhir yang paling besar dari SELURUH database
        // Ambil semua kode yang sesuai format AT1
        $maxRunningNumber = 0;

        $allRecords = Mobil::where('kode_no', 'like', 'AT1%')
            ->whereNotNull('kode_no')
            ->get();

        foreach ($allRecords as $record) {
            $kode = $record->kode_no;
            // Extract running number (5 digit terakhir)
            if (strlen($kode) >= 5) {
                $running = intval(substr($kode, -5));
                if ($running > $maxRunningNumber) {
                    $maxRunningNumber = $running;
                }
            }
        }

        // Running number berikutnya
        $runningNumber = $maxRunningNumber + 1;

        // Format running number menjadi 5 digit dengan leading zeros
        $formattedRunning = str_pad($runningNumber, 5, '0', STR_PAD_LEFT);

        return $pattern.$formattedRunning;
    }

    /**
     * Menampilkan detail mobil.
     */
    public function show($id)
    {
        $mobil = Mobil::with(['karyawan', 'buntut'])->findOrFail($id);

        // Verifikasi akses berdasarkan lokasi mobil - HANYA untuk user cabang BTM
        $currentUser = auth()->user();
        if ($currentUser && $currentUser->karyawan && $currentUser->karyawan->cabang === 'BTM') {
            // Cek apakah mobil ini memiliki lokasi BTM (Batam)
            if ($mobil->lokasi !== 'BTM') {
                abort(404, 'Data mobil tidak ditemukan.');
            }
        }

        $amprahanCategories = [
            'OPERASIONAL' => ['label' => 'OPERASIONAL', 'icon' => 'fa-truck'],
            'PEMBELIAN BARANG' => ['label' => 'PEMBELIAN BARANG', 'icon' => 'fa-shopping-cart'],
            'JASA PERBAIKAN' => ['label' => 'JASA PERBAIKAN', 'icon' => 'fa-tools'],
        ];
        request()->validate([
            'amprahan_category' => ['nullable', Rule::in(array_keys($amprahanCategories))],
            'amprahan_main_category' => ['nullable', 'string', 'max:255'],
            'amprahan_start_date' => 'nullable|date_format:Y-m-d',
            'amprahan_end_date' => ['nullable', 'date_format:Y-m-d', ...(request()->filled('amprahan_start_date') ? ['after_or_equal:amprahan_start_date'] : [])],
            'tire_component' => 'nullable|in:ban_all,ban,ban_dalam,ban_perut,velg_all,ring_velg,velg_8,velg_10',
            'tire_start_date' => 'nullable|date_format:Y-m-d',
            'tire_end_date' => ['nullable', 'date_format:Y-m-d', ...(request()->filled('tire_start_date') ? ['after_or_equal:tire_start_date'] : [])],
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => ['nullable', 'date_format:Y-m-d', ...(request()->filled('start_date') ? ['after_or_equal:start_date'] : [])],
        ]);
        $bbmQuery = $mobil->biayaBensin();
        if (request()->filled('start_date')) {
            $bbmQuery->whereDate('tanggal', '>=', request('start_date'));
        }
        if (request()->filled('end_date')) {
            $bbmQuery->whereDate('tanggal', '<=', request('end_date'));
        }
        $bbmSummary = (clone $bbmQuery)->selectRaw('COUNT(*) as total_transaksi, COALESCE(SUM(liter), 0) as total_liter, COALESCE(SUM(biaya), 0) as total_biaya')->first();
        $bbmItems = $bbmQuery->with('supir')->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate(20, ['*'], 'bbm_page')->appends(array_merge(request()->only(['start_date', 'end_date']), ['tab' => 'bbm']));

        $tireQuery = DB::table('pemakaian_ban')->where('mobil_id', $mobil->id)
            ->whereNull('deleted_at')
            ->whereIn('jenis_komponen', ['ban', 'ban_dalam', 'ban_perut', 'ring_velg', 'velg']);
        $component = request('tire_component');
        if ($component === 'ban_all') {
            $tireQuery->whereIn('jenis_komponen', ['ban', 'ban_dalam', 'ban_perut']);
        } elseif ($component === 'velg_all') {
            $tireQuery->whereIn('jenis_komponen', ['ring_velg', 'velg']);
        } elseif (in_array($component, ['velg_8', 'velg_10'], true)) {
            $tireQuery->where('jenis_komponen', 'velg')->whereRaw('TRIM(ukuran) = ?', [$component === 'velg_8' ? '8' : '10']);
        } elseif ($component) {
            $tireQuery->where('jenis_komponen', $component);
        }
        if (request()->filled('tire_start_date')) {
            $tireQuery->whereDate('tanggal_digunakan', '>=', request('tire_start_date'));
        }
        if (request()->filled('tire_end_date')) {
            $tireQuery->whereDate('tanggal_digunakan', '<=', request('tire_end_date'));
        }
        $tireSummary = (clone $tireQuery)->selectRaw("COUNT(*) as total_transaksi, COALESCE(SUM(CASE WHEN jenis_komponen IN ('ban', 'ban_dalam', 'ban_perut') THEN qty ELSE 0 END), 0) as total_ban, COALESCE(SUM(CASE WHEN jenis_komponen IN ('ring_velg', 'velg') THEN qty ELSE 0 END), 0) as total_velg")->first();
        $tireItems = $tireQuery->orderByDesc('tanggal_digunakan')->orderByDesc('id')
            ->paginate(20, ['*'], 'tire_page')
            ->appends(array_merge(request()->only(['tire_start_date', 'tire_end_date', 'tire_component']), ['tab' => 'ban']));

        $stockPrices = [];
        foreach ($tireItems->getCollection()->groupBy('stock_table') as $table => $usages) {
            if (in_array($table, ['stock_bans', 'stock_ban_luar_batams', 'stock_ban_dalams', 'stock_ring_velgs', 'stock_velgs'], true)) {
                if (! \Illuminate\Support\Facades\Schema::hasColumn($table, 'harga_beli')) {
                    continue;
                }
                $stockPrices[$table] = DB::table($table)->whereIn('id', $usages->pluck('stock_id')->unique())->pluck('harga_beli', 'id');
            }
        }
        foreach ($tireItems as $item) {
            $item->harga_satuan = $stockPrices[$item->stock_table][$item->stock_id] ?? null;
            $item->subtotal = $item->harga_satuan !== null ? (float) $item->harga_satuan * $item->qty : null;
        }

        $amprahanQuery = DB::table('stock_amprahan_usages as usage')
            ->leftJoin('stock_amprahans as stock', 'stock.id', '=', 'usage.stock_amprahan_id')
            ->leftJoin('master_nama_barang_amprahans as master', 'master.id', '=', 'stock.master_nama_barang_amprahan_id')
            ->whereNull('usage.deleted_at')
            ->where(function ($query) use ($mobil) {
                $query->where('usage.kendaraan_id', $mobil->id)
                    ->orWhere('usage.truck_id', $mobil->id)
                    ->orWhere('usage.buntut_id', $mobil->id);
            });
        if (request()->filled('amprahan_start_date')) {
            $amprahanQuery->whereDate('usage.tanggal_pengambilan', '>=', request('amprahan_start_date'));
        }
        if (request()->filled('amprahan_end_date')) {
            $amprahanQuery->whereDate('usage.tanggal_pengambilan', '<=', request('amprahan_end_date'));
        }
        $categoryExpression = "CASE WHEN UPPER(TRIM(stock.jenis_transaksi)) = 'PERBAIKAN/JASA' THEN 'JASA PERBAIKAN' ELSE COALESCE(NULLIF(UPPER(TRIM(stock.jenis_transaksi)), ''), 'belum-dikelompokkan') END";
        $amprahanGroups = (clone $amprahanQuery)->selectRaw("{$categoryExpression} as kategori, COUNT(*) as total_transaksi, COALESCE(SUM(usage.jumlah * stock.harga_satuan), 0) as total_biaya")
            ->groupByRaw($categoryExpression)->get()->keyBy('kategori');
        if (request()->filled('amprahan_category')) {
            $amprahanQuery->whereRaw("{$categoryExpression} = ?", [request('amprahan_category')]);
        }
        $mainCategoryExpression = "COALESCE(NULLIF(TRIM(stock.kategori_utama), ''), 'Tanpa Kategori Utama')";
        $amprahanMainCategories = collect();
        if (request('amprahan_category') === 'PEMBELIAN BARANG') {
            $amprahanMainCategories = (clone $amprahanQuery)
                ->selectRaw("{$mainCategoryExpression} as kategori_utama, COUNT(*) as total_transaksi, COALESCE(SUM(usage.jumlah * stock.harga_satuan), 0) as total_biaya")
                ->groupByRaw($mainCategoryExpression)->orderBy('kategori_utama')->get();
            if (request()->filled('amprahan_main_category')) {
                $amprahanQuery->whereRaw("{$mainCategoryExpression} = ?", [request('amprahan_main_category')]);
            }
        }
        $amprahanSummary = (clone $amprahanQuery)->selectRaw('COUNT(*) as total_transaksi, COALESCE(SUM(usage.jumlah * stock.harga_satuan), 0) as total_biaya')->first();
        $amprahanItems = $amprahanQuery->select('usage.*', 'stock.nama_barang', 'stock.type_barang', 'stock.satuan', 'stock.harga_satuan', 'stock.nomor_bukti', 'stock.kategori_utama')
            ->selectRaw("{$categoryExpression} as kategori")
            ->orderByDesc('usage.tanggal_pengambilan')->orderByDesc('usage.id')
            ->paginate(20, ['*'], 'amprahan_page')
            ->appends(array_merge(request()->only(['amprahan_start_date', 'amprahan_end_date', 'amprahan_category', 'amprahan_main_category']), ['tab' => 'amprahan']));

        return view('master-mobil.show', compact('mobil', 'bbmSummary', 'bbmItems', 'tireSummary', 'tireItems', 'amprahanSummary', 'amprahanItems', 'amprahanGroups', 'amprahanMainCategories', 'amprahanCategories'));
    }

    /**
     * Menampilkan form untuk mengedit mobil.
     */
    public function edit($id)
    {
        $mobil = Mobil::with('karyawan')->findOrFail($id);

        // Verifikasi akses berdasarkan lokasi mobil - HANYA untuk user cabang BTM
        $currentUser = auth()->user();
        if ($currentUser && $currentUser->karyawan && $currentUser->karyawan->cabang === 'BTM') {
            // Cek apakah mobil ini memiliki lokasi BTM (Batam)
            if ($mobil->lokasi !== 'BTM') {
                abort(404, 'Data mobil tidak ditemukan.');
            }
        }

        $karyawansQuery = \App\Models\Karyawan::select('id', 'nama_lengkap', 'nama_panggilan', 'nik', 'divisi', 'cabang');

        // Filter karyawan berdasarkan cabang user yang login - HANYA untuk user cabang BTM
        if ($currentUser && $currentUser->karyawan && $currentUser->karyawan->cabang === 'BTM') {
            $karyawansQuery->where('cabang', 'BTM');
        }

        $karyawans = $karyawansQuery->orderBy('nama_panggilan')->get();

        $buntuts = Mobil::whereRaw('(UPPER(TRIM(jenis)) = ? OR UPPER(TRIM(jenis)) LIKE ?)', ['BUNTUT', 'BUNTUT %'])->whereKeyNot($mobil->id)->orderBy('kode_no')->get();

        return view('master-mobil.edit', compact('mobil', 'karyawans', 'buntuts'));
    }

    /**
     * Memperbarui data mobil di database.
     */
    public function update(Request $request, $id)
    {
        $mobil = Mobil::findOrFail($id);

        // Jika kode_no kosong pada form edit, generate otomatis
        if (empty($request->kode_no)) {
            $request->merge(['kode_no' => $this->generateKodeNomor()]);
        }

        $isTractorHead = strtoupper(trim((string) $request->input('jenis'))) === 'TRACTOR HEAD';

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'kode_no' => 'required|string|max:50|unique:mobils,kode_no,'.$id,
            'nomor_polisi' => 'nullable|string|max:20|unique:mobils,nomor_polisi,'.$id,
            'nickname' => 'nullable|string|max:50',
            'lokasi' => 'nullable|string|max:100',
            'merek' => 'nullable|string|max:50',
            'jenis' => 'nullable|string|max:50',
            'ukuran_tractor_head' => [Rule::requiredIf($isTractorHead), 'nullable', Rule::in(['panjang', 'pendek'])],
            'buntut_id' => [Rule::excludeIf(! $isTractorHead), 'nullable', 'integer',
                Rule::exists('mobils', 'id')->where(fn ($query) => $query
                    ->whereRaw('(UPPER(TRIM(jenis)) = ? OR UPPER(TRIM(jenis)) LIKE ?)', ['BUNTUT', 'BUNTUT %'])->where('id', '!=', $mobil->id))],
            'roda' => 'nullable|integer|min:1|max:50',
            'tahun_pembuatan' => 'nullable|integer|min:1900|max:'.(date('Y') + 1),
            'bpkb' => 'nullable|string|max:50',
            'no_mesin' => 'nullable|string|max:50',
            'nomor_rangka' => 'nullable|string|max:50',
            'pajak_stnk' => 'nullable|date',
            'pajak_plat' => 'nullable|date',
            'no_kir' => 'nullable|string|max:50',
            'pajak_kir' => 'nullable|date',
            'atas_nama' => 'nullable|string|max:100',
            'pemakai' => 'nullable|string|max:100',
            'asuransi' => 'nullable|string|max:100',
            'tanggal_jatuh_tempo_asuransi' => 'nullable|date',
            'warna_plat' => 'nullable|string|max:20',
            'catatan' => 'nullable|string|max:500',
            'karyawan_id' => 'required_if:is_asset_karyawan,1|nullable|exists:karyawans,id',
            'is_asset_karyawan' => 'sometimes|boolean',
            'tanggal_tanda_terima_asset' => 'nullable|date',
            'status_operasional' => 'nullable|in:Tersedia,Digunakan,Dalam Pemeliharaan,Dipinjam,Dijual',
            'kondisi_fisik' => 'nullable|in:Baik,Rusak Ringan,Rusak Berat,Afkir',
            'kategori_asset' => 'nullable|in:Elektronik,Kendaraan,Alat Berat',
            'imei_gps' => 'nullable|string|max:50|unique:mobils,imei_gps,'.$id,
        ]);

        if ($validator->fails()) {
            $errorSummary = implode(' ', $validator->errors()->all());
            \Illuminate\Support\Facades\Log::warning('Master mobil update validation failed', [
                'mobil_id' => $mobil->id,
                'errors' => $validator->errors()->toArray(),
            ]);

            return back()->withErrors($validator)->withInput()->with('error', 'Validasi gagal: '.$errorSummary);
        }

        $validated = $validator->validated();

        $validated['is_asset_karyawan'] = $request->boolean('is_asset_karyawan');
        $validated['ukuran_tractor_head'] = $isTractorHead ? $validated['ukuran_tractor_head'] : null;
        $validated['buntut_id'] = $isTractorHead ? $validated['buntut_id'] : null;

        try {
            DB::transaction(function () use ($mobil, $validated, $request) {
                $mobil = Mobil::whereKey($mobil->id)->lockForUpdate()->firstOrFail();
                // Jika karyawan lama ada, hapus nomor plat dari karyawan lama
                if ($mobil->karyawan_id && $mobil->karyawan_id != ($validated['karyawan_id'] ?? null)) {
                    \App\Models\Karyawan::where('id', $mobil->karyawan_id)
                        ->update(['plat' => null]);
                }

                $mobil->update($validated);
                app(MobilAssetSyncService::class)->sync($mobil, $request->user()?->id);

                // Update nomor polisi pada karyawan baru jika ada karyawan dan nomor polisi diisi
                if (! empty($validated['karyawan_id']) && ! empty($validated['nomor_polisi'])) {
                    \App\Models\Karyawan::where('id', $validated['karyawan_id'])
                        ->update(['plat' => $validated['nomor_polisi']]);
                }
            });
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('master.mobil.index')->with('success', 'Data mobil berhasil diperbarui.');
    }

    /**
     * Menghapus mobil dari database.
     */
    public function destroy(Mobil $mobil)
    {
        // Verifikasi akses berdasarkan cabang
        $currentUser = auth()->user();
        if ($currentUser && $currentUser->karyawan && $currentUser->karyawan->cabang) {
            $userCabang = $currentUser->karyawan->cabang;

            // Load relationship jika belum ter-load
            if (! $mobil->relationLoaded('karyawan')) {
                $mobil->load('karyawan');
            }

            // Cek apakah mobil ini memiliki karyawan dengan cabang yang sama
            if (! $mobil->karyawan || $mobil->karyawan->cabang !== $userCabang) {
                abort(404, 'Data mobil tidak ditemukan.');
            }
        }

        // Hapus nomor plat dari karyawan jika ada
        if ($mobil->karyawan_id) {
            \App\Models\Karyawan::where('id', $mobil->karyawan_id)
                ->update(['plat' => null]);
        }

        $mobil->delete();

        return redirect()->route('master.mobil.index')
            ->with('success', 'Mobil berhasil dihapus.');
    }

    /**
     * Import data mobil dari Excel.
     */
    public function import(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls|max:10240', // Max 10MB
        ]);

        $file = $request->file('excel_file');

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $worksheet = $spreadsheet->getActiveSheet();
            $data = $worksheet->toArray();

            // Remove header row
            $header = array_shift($data);

            $imported = 0;
            $skipped = 0;
            $errors = [];
            $warnings = [];

            foreach ($data as $index => $row) {
                $rowNumber = $index + 2; // +2 because index starts at 0 and we removed header

                // Skip empty rows
                if (empty(array_filter($row))) {
                    continue;
                }

                try {
                    // Map CSV columns to database fields
                    $kodeAktiva = trim($row[0] ?? '');
                    $nomorPolisi = trim($row[1] ?? '');
                    $nik = trim($row[2] ?? '');
                    $namaLengkap = trim($row[3] ?? '');
                    $lokasi = trim($row[4] ?? '');
                    $merek = trim($row[5] ?? '');
                    $jenis = trim($row[6] ?? '');
                    $tahunPembuatan = trim($row[7] ?? '');
                    $bpkb = trim($row[8] ?? '');
                    $noMesin = trim($row[9] ?? '');
                    $noRangka = trim($row[10] ?? '');
                    $pajakStnk = trim($row[11] ?? '');
                    $pajakPlat = trim($row[12] ?? '');
                    $noKir = trim($row[13] ?? '');
                    $pajakKir = trim($row[14] ?? '');
                    $atasNama = trim($row[15] ?? '');
                    $pemakai = trim($row[16] ?? '');
                    $asuransi = trim($row[17] ?? '');
                    $jteAsuransi = trim($row[18] ?? '');
                    $warnaPlat = trim($row[19] ?? '');
                    $catatan = trim($row[20] ?? '');

                    // Check if nomor polisi already exists (hanya jika nomor polisi diisi)
                    if (! empty($nomorPolisi) && Mobil::where('nomor_polisi', $nomorPolisi)->exists()) {
                        $warnings[] = "Baris $rowNumber: Nomor polisi $nomorPolisi sudah ada, dilewati.";
                        $skipped++;

                        continue;
                    }

                    // Find karyawan by NIK if provided
                    $karyawanId = null;
                    if (! empty($nik)) {
                        $karyawan = \App\Models\Karyawan::where('nik', $nik)->first();
                        if ($karyawan) {
                            $karyawanId = $karyawan->id;
                        } else {
                            $warnings[] = "Baris $rowNumber: NIK $nik tidak ditemukan di database karyawan.";
                        }
                    }

                    // Parse dates
                    $pajakStnkDate = $this->parseDate($pajakStnk);
                    $pajakPlatDate = $this->parseDate($pajakPlat);
                    $pajakKirDate = $this->parseDate($pajakKir);
                    $jteAsuransiDate = $this->parseDate($jteAsuransi);

                    // Create mobil record
                    Mobil::create([
                        'kode_no' => $kodeAktiva ?: null,
                        'nomor_polisi' => $nomorPolisi,
                        'lokasi' => $lokasi ?: null,
                        'merek' => $merek ?: null,
                        'jenis' => $jenis ?: null,
                        'tahun_pembuatan' => is_numeric($tahunPembuatan) ? (int) $tahunPembuatan : null,
                        'bpkb' => $bpkb ?: null,
                        'no_mesin' => $noMesin ?: null,
                        'nomor_rangka' => $noRangka ?: null,
                        'pajak_stnk' => $pajakStnkDate,
                        'pajak_plat' => $pajakPlatDate,
                        'no_kir' => $noKir ?: null,
                        'pajak_kir' => $pajakKirDate,
                        'atas_nama' => $atasNama ?: null,
                        'pemakai' => $pemakai ?: null,
                        'asuransi' => $asuransi ?: null,
                        'jatuh_tempo_asuransi' => $jteAsuransiDate,
                        'warna_plat' => $warnaPlat ?: null,
                        'catatan' => $catatan ?: null,
                        'karyawan_id' => $karyawanId,
                    ]);

                    $imported++;

                } catch (\Exception $e) {
                    $errors[] = "Baris $rowNumber: ".$e->getMessage();
                    $skipped++;
                }
            }

            $message = "Import selesai. $imported data berhasil diimport, $skipped data dilewati.";

            return redirect()->route('master.mobil.index')
                ->with('success', $message)
                ->with('import_errors', count($errors) > 0 ? $errors : null)
                ->with('import_warnings', count($warnings) > 0 ? $warnings : null);

        } catch (\Exception $e) {
            return redirect()->route('master.mobil.index')
                ->with('error', 'Error saat membaca file Excel: '.$e->getMessage());
        }
    }

    /**
     * Parse tanggal dari berbagai format.
     */
    private function parseDate($dateString)
    {
        if (empty($dateString)) {
            return null;
        }

        // Try different date formats
        $formats = [
            'd M y',  // 24 Sep 26
            'd M Y',  // 24 Sep 2026
            'd/m/Y',  // 24/09/2026
            'Y-m-d',  // 2026-09-24
            'd-m-Y',  // 24-09-2026
        ];

        foreach ($formats as $format) {
            $date = \DateTime::createFromFormat($format, $dateString);
            if ($date !== false) {
                // Convert 2-digit year to 4-digit
                if (strlen($dateString) <= 9 && strpos($format, 'y') !== false) {
                    $year = $date->format('y');
                    if ($year < 50) {
                        $date->setDate(2000 + (int) $year, $date->format('m'), $date->format('d'));
                    } else {
                        $date->setDate(1900 + (int) $year, $date->format('m'), $date->format('d'));
                    }
                }

                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    /**
     * Download template untuk import tanggal jatuh tempo asuransi.
     */
    public function downloadTemplateAsuransi()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        // Set header
        $sheet->setCellValue('A1', 'Kode No');
        $sheet->setCellValue('B1', 'Tanggal Jatuh Tempo Asuransi');

        // Style header
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ];
        $sheet->getStyle('A1:B1')->applyFromArray($headerStyle);

        // Auto width
        foreach (range('A', 'B') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Add example data
        $sheet->setCellValue('A2', 'AT10125001');
        $sheet->setCellValue('B2', '15/12/2025');

        $sheet->setCellValue('A3', 'AT10125002');
        $sheet->setCellValue('B3', '20/01/2026');

        // Add instruction comment
        $sheet->getComment('B1')->getText()->createTextRun(
            "Format tanggal: dd/mm/yyyy (contoh: 15/12/2025)\n".
            'Atau: dd/mmm/yyyy (contoh: 15/Des/2025)'
        );

        // Download
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $filename = 'Template_Import_Asuransi_'.date('YmdHis').'.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$filename.'"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    /**
     * Import tanggal jatuh tempo asuransi dari Excel berdasarkan kode_no.
     */
    public function importAsuransi(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls|max:10240',
        ]);

        try {
            $file = $request->file('excel_file');
            $spreadsheet = IOFactory::load($file->getPathname());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            $updated = 0;
            $skipped = 0;
            $errors = [];
            $notFound = [];

            // Skip header row
            array_shift($rows);

            foreach ($rows as $rowNumber => $row) {
                $rowNumber += 2; // Adjust for header and 0-based index

                // Skip empty rows
                if (empty($row[0]) && empty($row[1])) {
                    continue;
                }

                try {
                    $kodeNo = trim($row[0]);
                    $tanggalAsuransi = trim($row[1]);

                    // Validasi kode_no
                    if (empty($kodeNo)) {
                        $errors[] = "Baris $rowNumber: Kode No tidak boleh kosong";
                        $skipped++;

                        continue;
                    }

                    // Cari mobil berdasarkan kode_no
                    $mobil = Mobil::where('kode_no', $kodeNo)->first();

                    if (! $mobil) {
                        $notFound[] = "Baris $rowNumber: Kode No '$kodeNo' tidak ditemukan di database";
                        $skipped++;

                        continue;
                    }

                    // Parse tanggal jika ada
                    $parsedDate = null;
                    if (! empty($tanggalAsuransi)) {
                        $parsedDate = $this->parseDate($tanggalAsuransi);
                        if (! $parsedDate) {
                            $errors[] = "Baris $rowNumber: Format tanggal '$tanggalAsuransi' tidak valid. Gunakan format dd/mm/yyyy atau dd/mmm/yyyy";
                            $skipped++;

                            continue;
                        }
                    }

                    // Update tanggal jatuh tempo asuransi
                    $mobil->update([
                        'tanggal_jatuh_tempo_asuransi' => $parsedDate,
                    ]);

                    $updated++;

                } catch (\Exception $e) {
                    $errors[] = "Baris $rowNumber: ".$e->getMessage();
                    $skipped++;
                }
            }

            $message = "Import selesai. $updated data berhasil diupdate, $skipped data dilewati.";

            return redirect()->route('master.mobil.index')
                ->with('success', $message)
                ->with('import_errors', count($errors) > 0 ? $errors : null)
                ->with('import_warnings', count($notFound) > 0 ? $notFound : null);

        } catch (\Exception $e) {
            return redirect()->route('master.mobil.index')
                ->with('error', 'Error saat membaca file Excel: '.$e->getMessage());
        }
    }

    /**
     * Get next kode nomor via AJAX
     */
    public function getNextKode()
    {
        try {
            $nextKode = $this->generateKodeNomor();

            return response()->json([
                'success' => true,
                'kode_no' => $nextKode,
                'message' => 'Kode nomor berhasil diperbarui',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil kode nomor: '.$e->getMessage(),
            ], 500);
        }
    }
}

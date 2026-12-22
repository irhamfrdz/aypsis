<?php

namespace App\Http\Controllers;

use App\Exports\StockAmprahanExport;
use App\Exports\StockAmprahanHistoryExport;
use App\Models\AlatBerat;
use App\Models\Bank;
use App\Models\Karyawan;
use App\Models\MasterChasisBatam;
use App\Models\MasterGudangAmprahan;
use App\Models\MasterKapal;
use App\Models\MasterNamaBarangAmprahan;
use App\Models\MasterTypeBonAmprahan;
use App\Models\Mobil;
use App\Models\StockAmprahan;
use App\Models\StockAmprahanUsage;
use App\Models\VendorAmprahan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class StockAmprahanController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');

        $query = StockAmprahan::with(['masterNamaBarangAmprahan', 'vendorAmprahan', 'createdBy', 'updatedBy', 'usages.kendaraan', 'usages.truck', 'usages.buntut', 'usages.chasisBatam', 'usages.kapal', 'usages.alatBerat'])
            ->withSum('usages', 'jumlah')
            ->latest();

        // Filter based on Karyawan Cabang (Branch)
        $user = Auth::user();
        $isBatamUser = false;
        $isJakartaUser = false;

        // Admin or users with specific roles might see everything
        $isRestricted = $user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin');

        if ($isRestricted) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM') {
                $isBatamUser = true;
                $query->where('lokasi', 'like', '%BATAM%');
            }
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_barang', 'like', '%'.$search.'%')
                    ->orWhere('nomor_bukti', 'like', '%'.$search.'%')
                    ->orWhereHas('masterNamaBarangAmprahan', function ($q) use ($search) {
                        $q->where('nama_barang', 'like', '%'.$search.'%');
                    });
            });
        }

        if ($request->filled('lokasi')) {
            $lokasi = $request->lokasi;
            if ($lokasi === 'LAINNYA') {
                $query->where(function ($q) {
                    $q->whereNotIn('lokasi', ['KANTOR AYP JAKARTA', 'KANTOR AYP BATAM'])
                        ->orWhereNull('lokasi');
                });
            } else {
                $query->where('lokasi', $lokasi);
            }
        }

        if ($request->filled('type_amprahan')) {
            $query->where('type_amprahan', $request->type_amprahan);
        }

        if ($request->filled('from_date')) {
            $query->where(function ($q) use ($request) {
                $q->whereDate('tanggal_beli', '>=', $request->from_date)
                    ->orWhere(function ($sq) use ($request) {
                        $sq->whereNull('tanggal_beli')->whereDate('created_at', '>=', $request->from_date);
                    });
            });
        }

        if ($request->filled('to_date')) {
            $query->where(function ($q) use ($request) {
                $q->whereDate('tanggal_beli', '<=', $request->to_date)
                    ->orWhere(function ($sq) use ($request) {
                        $sq->whereNull('tanggal_beli')->whereDate('created_at', '<=', $request->to_date);
                    });
            });
        }

        $selectedMobil = null;
        if ($request->filled('mobil_id')) {
            $mobilId = $request->mobil_id;
            $selectedMobil = \App\Models\Mobil::find($mobilId);

            $query->whereHas('usages', function ($q) use ($mobilId) {
                $q->where('kendaraan_id', $mobilId)
                    ->orWhere('truck_id', $mobilId)
                    ->orWhere('buntut_id', $mobilId);
            });

            // Replace withSum to only count usage for this specific plate
            $query->withSum(['usages as usages_sum_jumlah' => function ($q) use ($mobilId) {
                $q->where('kendaraan_id', $mobilId)
                    ->orWhere('truck_id', $mobilId)
                    ->orWhere('buntut_id', $mobilId);
            }], 'jumlah');
        }

        $items = $query->paginate(20)->withQueryString();

        $karyawans = Karyawan::orderBy('nama_lengkap')->get();
        $kendaraans = Mobil::orderBy('nomor_polisi')->get();
        $alatBerats = AlatBerat::orderBy('kode_alat')->get();
        $kapals = MasterKapal::aktif()->orderBy('nama_kapal')->get();

        // Stats for Cards (Respect branch filtering)
        $statsQuery = StockAmprahan::query();
        if ($isBatamUser) {
            $statsQuery->where('lokasi', 'like', '%BATAM%');
        }

        $stats = [
            'total_qty' => (clone $statsQuery)->sum('jumlah'),
            'total_jenis' => (clone $statsQuery)->count(),
            'jakarta' => (clone $statsQuery)->where('lokasi', 'KANTOR AYP JAKARTA')->sum('jumlah'),
            'batam' => (clone $statsQuery)->where('lokasi', 'KANTOR AYP BATAM')->sum('jumlah'),
            'lainnya' => (clone $statsQuery)->where(function ($q) {
                $q->whereNotIn('lokasi', ['KANTOR AYP JAKARTA', 'KANTOR AYP BATAM'])
                    ->orWhereNull('lokasi');
            })->sum('jumlah'),
            'usage_by_plate' => 0,
        ];

        if ($request->filled('mobil_id')) {
            $mobilId = $request->mobil_id;
            $stats['usage_by_plate'] = \App\Models\StockAmprahanUsage::where(function ($q) use ($mobilId) {
                $q->where('kendaraan_id', $mobilId)
                    ->orWhere('truck_id', $mobilId)
                    ->orWhere('buntut_id', $mobilId);
            })->sum('jumlah');
        }

        $masterItems = \App\Models\MasterNamaBarangAmprahan::where('status', 'active')->orderBy('nama_barang')->get();
        $uniqueNamaBarang = \App\Models\StockAmprahan::select('nama_barang')
            ->whereNotNull('nama_barang')
            ->where('nama_barang', '!=', '')
            ->distinct()
            ->orderBy('nama_barang')
            ->pluck('nama_barang');
        $vendors = \App\Models\VendorAmprahan::orderBy('nama_toko')->get();
        $chasis = MasterChasisBatam::orderBy('kode')->get();

        $banks = Bank::orderBy('name')->pluck('name')->toArray();

        $availableStocks = \App\Models\StockAmprahan::select('nama_barang', DB::raw('MIN(id) as id'), DB::raw('SUM(jumlah) as total_stock'), DB::raw('MAX(satuan) as satuan'))
            ->where('jumlah', '>', 0)
            ->whereNotNull('nama_barang')
            ->where('nama_barang', '!=', '')
            ->groupBy('nama_barang')
            ->orderBy('nama_barang')
            ->get();

        $stockDetailsQuery = \App\Models\StockAmprahan::select('nama_barang', 'jumlah', 'harga_satuan', 'tanggal_beli', 'created_at')
            ->where('jumlah', '>', 0)
            ->whereNotNull('nama_barang')
            ->where('nama_barang', '!=', '')
            ->orderBy('tanggal_beli', 'asc')
            ->orderBy('created_at', 'asc')
            ->get();

        $stockDetails = [];
        foreach ($stockDetailsQuery as $sd) {
            if (! isset($stockDetails[$sd->nama_barang])) {
                $stockDetails[$sd->nama_barang] = [];
            }
            $stockDetails[$sd->nama_barang][] = [
                'jumlah' => (float) $sd->jumlah,
                'harga_satuan' => (float) $sd->harga_satuan,
            ];
        }

        return view('stock-amprahan.index', compact('items', 'karyawans', 'kendaraans', 'alatBerats', 'kapals', 'search', 'stats', 'masterItems', 'uniqueNamaBarang', 'selectedMobil', 'banks', 'vendors', 'chasis', 'availableStocks', 'stockDetails'));
    }

    public function exportExcel(Request $request)
    {
        $filters = [
            'search' => $request->get('search'),
            'lokasi' => $request->get('lokasi'),
            'type_amprahan' => $request->get('type_amprahan'),
            'mobil_id' => $request->get('mobil_id'),
            'from_date' => $request->get('from_date'),
            'to_date' => $request->get('to_date'),
        ];

        $fileName = 'Stock_Amprahan_'.date('Ymd_His').'.xlsx';
        if ($request->filled('mobil_id')) {
            $mobil = Mobil::find($request->mobil_id);
            if ($mobil) {
                $fileName = 'Stock_Amprahan_'.str_replace(' ', '_', $mobil->nomor_polisi).'_'.date('Ymd_His').'.xlsx';
            }
        }

        return Excel::download(new StockAmprahanExport($filters), $fileName);
    }

    public function create()
    {
        $masterItems = MasterNamaBarangAmprahan::where('status', 'active')->orderBy('nama_barang')->get();
        $typeBonAmprahans = MasterTypeBonAmprahan::where('status', 'active')->orderBy('kode')->get();
        $gudangItems = MasterGudangAmprahan::where('status', 'active')->orderBy('nama_gudang')->get();

        $karyawans = Karyawan::orderBy('nama_lengkap')->get();
        $kendaraans = Mobil::orderBy('nomor_polisi')->get();
        $kapals = MasterKapal::aktif()->orderBy('nama_kapal')->get();
        $alatBerats = AlatBerat::orderBy('kode_alat')->get();
        $vendorAmprahans = VendorAmprahan::orderBy('nama_toko')->get();
        $chasis = MasterChasisBatam::orderBy('kode')->get();

        $mobils = $kendaraans;

        return view('stock-amprahan.create', compact('masterItems', 'typeBonAmprahans', 'gudangItems', 'karyawans', 'kendaraans', 'mobils', 'kapals', 'alatBerats', 'vendorAmprahans', 'chasis'));
    }

    public function storeTypeBon(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'keterangan' => 'nullable|string',
        ]);

        $typeBon = DB::transaction(function () use ($data) {
            return MasterTypeBonAmprahan::create([
                'kode' => MasterTypeBonAmprahan::generateNextKode(),
                'nama' => $data['nama'],
                'keterangan' => $data['keterangan'] ?? null,
                'status' => 'active',
            ]);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'type_bon' => $typeBon,
            ]);
        }

        return redirect()->back()->with('success', 'Type Bon Amprahan berhasil ditambahkan.');
    }

    public function storeNamaToko(Request $request)
    {
        $data = $request->validate([
            'nama_toko' => 'required|string|max:255|unique:vendor_amprahans,nama_toko',
            'alamat_toko' => 'nullable|string',
        ]);

        $vendor = DB::transaction(function () use ($data) {
            return VendorAmprahan::create([
                'nama_toko' => $data['nama_toko'],
                'alamat_toko' => $data['alamat_toko'] ?? null,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);
        });

        return response()->json([
            'success' => true,
            'vendor' => $vendor,
        ]);
    }

    public function storeTypeBarang(Request $request)
    {
        $data = $request->validate([
            'nama_barang' => 'required|string|max:255|unique:master_nama_barang_amprahans,nama_barang',
        ]);

        $typeBarang = DB::transaction(function () use ($data) {
            return MasterNamaBarangAmprahan::create([
                'nama_barang' => $data['nama_barang'],
                'status' => 'active',
            ]);
        });

        return response()->json([
            'success' => true,
            'type_barang' => $typeBarang,
        ]);
    }

    public function store(Request $request)
    {
        $gudangByCity = [
            'KANTOR AYP BATAM' => ['Gudang Kantor Srimas', 'Gudang Kontainer Bengkel Batam'],
            'KANTOR AYP JAKARTA' => ['Gudang Garasi Pluit', 'Gudang Ruko 10', 'Gudang Ruko 17', 'Gudang Ruko 18', 'Gudang Kantor AYP Jakarta', 'Gudang Pelabuhan', 'Gudang Garasi Semut', 'Dock'],
        ];
        $data = $request->validate([
            'nomor_bukti' => 'nullable|string|max:255',
            'tanggal_beli' => 'nullable|date',
            'type_amprahan' => 'required|in:Pemakaian,Perbaikan,Perlengkapan,Peralatan,Transportasi,Inventory',
            'jenis_transaksi' => 'nullable|in:OPERASIONAL,PEMBELIAN BARANG,JASA PERBAIKAN',
            'kategori_utama' => ['nullable', Rule::in(StockAmprahan::KATEGORI_UTAMA)],
            'type_bon_amprahan_id' => 'required|exists:master_type_bon_amprahans,id',
            'nama_barang' => 'required|string|max:255',
            'master_nama_barang_amprahan_id' => 'required|exists:master_nama_barang_amprahans,id',
            'harga_satuan' => 'nullable|numeric|min:0',
            'adjustment' => 'nullable|numeric',
            'jumlah' => 'required|numeric|min:0',
            'satuan' => 'nullable|string|max:50',
            'lokasi_penyimpanan' => ['required', Rule::in(array_keys($gudangByCity))],
            'gudang' => ['required', Rule::in($gudangByCity[$request->input('lokasi_penyimpanan')] ?? [])],
            'keterangan' => 'nullable|string',
            'vendor_amprahan_id' => 'required|exists:vendor_amprahans,id',

            // Langsung Pakai Fields
            'is_langsung_pakai' => 'nullable',
            'penerima_id' => 'nullable|required_if:is_langsung_pakai,1|exists:karyawans,id',
            'kendaraan_id' => 'nullable|exists:mobils,id',
            'truck_id' => 'nullable|exists:mobils,id',
            'buntut_id' => 'nullable|string|max:50',
            'kapal_id' => 'nullable|exists:master_kapals,id',
            'nomor_voyage' => 'nullable|string|max:255',
            'alat_berat_id' => 'nullable|exists:alat_berats,id',
            'kantor' => 'nullable|string|max:255',
            'tanggal_pengambilan' => 'nullable|required_if:is_langsung_pakai,1|date',
            'jumlah_pakai' => 'nullable|required_if:is_langsung_pakai,1|numeric|min:0',
            'keterangan_pakai' => 'nullable|required_if:is_langsung_pakai,1|string',
            'kilometer' => 'nullable|numeric|min:0',
            'odometer' => 'nullable|integer|min:0',
        ]);

        $data['created_by'] = Auth::id();

        // Manual validation for jumlah_pakai if is_langsung_pakai
        if ($request->is_langsung_pakai == '1') {
            if ($request->jumlah_pakai > $request->jumlah) {
                return redirect()->back()->withErrors(['jumlah_pakai' => 'Jumlah pakai tidak boleh lebih besar dari jumlah stock.'])->withInput();
            }
        }

        $stockData = [
            'nomor_bukti' => $data['nomor_bukti'],
            'tanggal_beli' => $data['tanggal_beli'],
            'type_amprahan' => $data['type_amprahan'],
            'jenis_transaksi' => $data['jenis_transaksi'] ?? null,
            'kategori_utama' => $data['kategori_utama'] ?? null,
            'type_bon_amprahan_id' => $data['type_bon_amprahan_id'],
            'nama_barang' => $data['nama_barang'],
            'master_nama_barang_amprahan_id' => $data['master_nama_barang_amprahan_id'],
            'harga_satuan' => $data['harga_satuan'],
            'adjustment' => $data['adjustment'] ?? 0,
            'jumlah' => $data['jumlah'],
            'satuan' => $data['satuan'],
            'lokasi' => $data['lokasi_penyimpanan'],
            'lokasi_penyimpanan' => $data['lokasi_penyimpanan'],
            'gudang' => $data['gudang'],
            'keterangan' => $data['keterangan'],
            'vendor_amprahan_id' => $data['vendor_amprahan_id'],
            'created_by' => $data['created_by'],
        ];

        // If langsung pakai, deduct from initial stock immediately
        if ($request->is_langsung_pakai == '1') {
            $stockData['jumlah'] -= $request->jumlah_pakai;
        }

        $stock = StockAmprahan::create($stockData);

        // Record usage if applicable
        if ($request->is_langsung_pakai == '1') {
            $buntutIdInput = $request->buntut_id;
            $buntutId = null;
            $chasisBatamId = null;

            if ($buntutIdInput) {
                if (str_starts_with($buntutIdInput, 'mobil_')) {
                    $buntutId = str_replace('mobil_', '', $buntutIdInput);
                } elseif (str_starts_with($buntutIdInput, 'chasis_')) {
                    $chasisBatamId = str_replace('chasis_', '', $buntutIdInput);
                }
            }

            StockAmprahanUsage::create([
                'stock_amprahan_id' => $stock->id,
                'penerima_id' => $request->penerima_id,
                'kendaraan_id' => $request->kendaraan_id,
                'truck_id' => $request->truck_id,
                'buntut_id' => $buntutId,
                'chasis_batam_id' => $chasisBatamId,
                'kapal_id' => $request->kapal_id,
                'nomor_voyage' => $request->nomor_voyage,
                'alat_berat_id' => $request->alat_berat_id,
                'kantor' => $request->kantor,
                'jumlah' => $request->jumlah_pakai,
                'tanggal_pengambilan' => $request->tanggal_pengambilan,
                'keterangan' => $request->keterangan_pakai,
                'kilometer' => $request->kilometer,
                'odometer' => $request->odometer,
                'created_by' => Auth::id(),
            ]);
        }

        return redirect()->route('stock-amprahan.index')->with('success', 'Stock amprahan berhasil ditambahkan'.($request->is_langsung_pakai == '1' ? ' dan langsung diproses pemakaiannya.' : '.'));
    }

    public function show($id)
    {
        $item = StockAmprahan::with(['masterNamaBarangAmprahan', 'vendorAmprahan', 'createdBy', 'updatedBy'])->findOrFail($id);

        return view('stock-amprahan.show', compact('item'));
    }

    public function edit($id)
    {
        $item = StockAmprahan::with(['usages' => fn ($q) => $q->orderBy('id', 'asc')])->findOrFail($id);

        // Let's identify the 'Direct Usage' (usually the oldest one created)
        $directUsage = $item->usages->first();

        // If there's a usage, the 'jumlah' in the form should show the Total quantity (Stock + that Usage)
        // because the update logic will subtract it again.
        if ($directUsage) {
            $item->jumlah += $directUsage->jumlah;
        }

        $masterItems = MasterNamaBarangAmprahan::where('status', 'active')->orderBy('nama_barang')->get();
        $typeBonAmprahans = MasterTypeBonAmprahan::where('status', 'active')
            ->orWhere('id', $item->type_bon_amprahan_id)
            ->orderBy('kode')->get();
        $gudangItems = MasterGudangAmprahan::where('status', 'active')->orderBy('nama_gudang')->get();
        $karyawans = Karyawan::orderBy('nama_lengkap')->get();
        $kendaraans = Mobil::orderBy('nomor_polisi')->get();
        $kapals = MasterKapal::aktif()->orderBy('nama_kapal')->get();
        $alatBerats = AlatBerat::orderBy('kode_alat')->get();
        $vendorAmprahans = VendorAmprahan::orderBy('nama_toko')->get();
        $chasis = MasterChasisBatam::orderBy('kode')->get();

        return view('stock-amprahan.edit', compact('item', 'directUsage', 'masterItems', 'typeBonAmprahans', 'gudangItems', 'karyawans', 'kendaraans', 'kapals', 'alatBerats', 'vendorAmprahans', 'chasis'));
    }

    public function update(Request $request, $id)
    {
        $item = StockAmprahan::with('usages')->findOrFail($id);

        $gudangByCity = [
            'KANTOR AYP BATAM' => ['Gudang Kantor Srimas', 'Gudang Kontainer Bengkel Batam'],
            'KANTOR AYP JAKARTA' => ['Gudang Garasi Pluit', 'Gudang Ruko 10', 'Gudang Ruko 17', 'Gudang Ruko 18', 'Gudang Kantor AYP Jakarta', 'Gudang Pelabuhan', 'Gudang Garasi Semut', 'Dock'],
        ];

        $data = $request->validate([
            'nomor_bukti' => 'nullable|string|max:255',
            'tanggal_beli' => 'nullable|date',
            'type_amprahan' => 'required|in:Pemakaian,Perbaikan,Perlengkapan,Peralatan,Transportasi,Inventory',
            'jenis_transaksi' => 'nullable|in:OPERASIONAL,PEMBELIAN BARANG,JASA PERBAIKAN',
            'kategori_utama' => ['nullable', Rule::in(StockAmprahan::KATEGORI_UTAMA)],
            'type_bon_amprahan_id' => 'required|exists:master_type_bon_amprahans,id',
            'nama_barang' => 'required|string|max:255',
            'master_nama_barang_amprahan_id' => 'required|exists:master_nama_barang_amprahans,id',
            'harga_satuan' => 'nullable|numeric|min:0',
            'adjustment' => 'nullable|numeric',
            'jumlah' => 'required|numeric|min:0', // This is the TOTAL quantity in the form
            'satuan' => 'nullable|string|max:50',
            'lokasi_penyimpanan' => ['required', Rule::in(array_keys($gudangByCity))],
            'gudang' => ['required', Rule::in($gudangByCity[$request->input('lokasi_penyimpanan')] ?? [])],
            'keterangan' => 'nullable|string',
            'vendor_amprahan_id' => 'required|exists:vendor_amprahans,id',
            'is_langsung_pakai' => 'nullable',
            'penerima_id' => 'nullable|required_if:is_langsung_pakai,1|exists:karyawans,id',
            'kendaraan_id' => 'nullable|exists:mobils,id',
            'truck_id' => 'nullable|exists:mobils,id',
            'buntut_id' => 'nullable|string|max:50',
            'kapal_id' => 'nullable|exists:master_kapals,id',
            'nomor_voyage' => 'nullable|string|max:255',
            'alat_berat_id' => 'nullable|exists:alat_berats,id',
            'kantor' => 'nullable|string|max:255',
            'tanggal_pengambilan' => 'nullable|required_if:is_langsung_pakai,1|date',
            'jumlah_pakai' => 'nullable|required_if:is_langsung_pakai,1|numeric|min:0',
            'keterangan_pakai' => 'nullable|required_if:is_langsung_pakai,1|string',
            'kilometer' => 'nullable|numeric|min:0',
            'odometer' => 'nullable|integer|min:0',
        ]);

        $data['updated_by'] = Auth::id();

        // Manual validation for jumlah_pakai against the entered TOTAL jumlah
        if ($request->is_langsung_pakai == '1') {
            if ($request->jumlah_pakai > $data['jumlah']) {
                return redirect()->back()->withErrors(['jumlah_pakai' => 'Jumlah pakai tidak boleh lebih besar dari jumlah stock.'])->withInput();
            }
        }

        // Identify existing direct usage (oldest)
        $existingDirectUsage = $item->usages()->orderBy('id', 'asc')->first();

        // Handle Stock Update
        $finalJumlah = $data['jumlah'];
        if ($request->is_langsung_pakai == '1') {
            $finalJumlah -= $request->jumlah_pakai;
        }

        $stockData = [
            'nomor_bukti' => $data['nomor_bukti'],
            'tanggal_beli' => $data['tanggal_beli'],
            'type_amprahan' => $data['type_amprahan'],
            'jenis_transaksi' => $data['jenis_transaksi'] ?? null,
            'kategori_utama' => $data['kategori_utama'] ?? null,
            'nama_barang' => $data['nama_barang'],
            'master_nama_barang_amprahan_id' => $data['master_nama_barang_amprahan_id'],
            'harga_satuan' => $data['harga_satuan'],
            'adjustment' => $data['adjustment'] ?? 0,
            'jumlah' => $finalJumlah,
            'type_bon_amprahan_id' => $data['type_bon_amprahan_id'],
            'satuan' => $data['satuan'],
            'lokasi' => $data['lokasi_penyimpanan'],
            'lokasi_penyimpanan' => $data['lokasi_penyimpanan'],
            'gudang' => $data['gudang'],
            'keterangan' => $data['keterangan'],
            'vendor_amprahan_id' => $data['vendor_amprahan_id'],
            'updated_by' => $data['updated_by'],
        ];

        $item->update($stockData);

        // Handle Usage Record
        if ($request->is_langsung_pakai == '1') {
            $buntutIdInput = $request->buntut_id;
            $buntutId = null;
            $chasisBatamId = null;

            if ($buntutIdInput) {
                if (str_starts_with($buntutIdInput, 'mobil_')) {
                    $buntutId = str_replace('mobil_', '', $buntutIdInput);
                } elseif (str_starts_with($buntutIdInput, 'chasis_')) {
                    $chasisBatamId = str_replace('chasis_', '', $buntutIdInput);
                }
            }

            $usageData = [
                'penerima_id' => $request->penerima_id,
                'kendaraan_id' => $request->kendaraan_id,
                'truck_id' => $request->truck_id,
                'buntut_id' => $buntutId,
                'chasis_batam_id' => $chasisBatamId,
                'kapal_id' => $request->kapal_id,
                'nomor_voyage' => $request->nomor_voyage,
                'alat_berat_id' => $request->alat_berat_id,
                'kantor' => $request->kantor,
                'jumlah' => $request->jumlah_pakai,
                'tanggal_pengambilan' => $request->tanggal_pengambilan,
                'keterangan' => $request->keterangan_pakai,
                'kilometer' => $request->kilometer,
                'odometer' => $request->odometer,
            ];

            if ($existingDirectUsage) {
                $existingDirectUsage->update($usageData);
            } else {
                $usageData['stock_amprahan_id'] = $item->id;
                $usageData['created_by'] = Auth::id();
                StockAmprahanUsage::create($usageData);
            }
        } else {
            // If unchecked, delete the direct usage if it exists
            if ($existingDirectUsage) {
                $existingDirectUsage->delete();
            }
        }

        return redirect()->route('stock-amprahan.index')->with('success', 'Stock amprahan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $item = StockAmprahan::findOrFail($id);
        $item->delete();

        return redirect()->route('stock-amprahan.index')->with('success', 'Data stock amprahan berhasil dihapus');
    }

    /**
     * Bulk create stock items from textarea input.
     * Format per line: No. Bukti | Tanggal | Tipe | Vendor | Lokasi | Nama Barang | Jumlah | Satuan | Harga | Keterangan
     */
    public function bulkStore(Request $request)
    {
        $request->validate([
            'bulk_data' => 'required|string',
        ]);

        $lines = array_filter(array_map('trim', explode("\n", $request->bulk_data)));

        if (empty($lines)) {
            return redirect()->back()->with('error', 'Tidak ada data yang valid untuk diproses.');
        }

        $successCount = 0;
        $errors = [];
        $masterItems = MasterNamaBarangAmprahan::where('status', 'active')->get();
        $vendors = VendorAmprahan::all(); // Load all vendors for text matching
        $gudangItems = MasterGudangAmprahan::where('status', 'active')->get();

        // Valid tipe amprahan
        $validTipe = ['Pemakaian', 'Perbaikan', 'Perlengkapan', 'Peralatan', 'Transportasi', 'Inventory'];

        DB::beginTransaction();
        try {
            foreach ($lines as $index => $line) {
                $lineNum = $index + 1;
                // Support pipe, semicolon, and tab as delimiter
                if (str_contains($line, "\t")) {
                    $parts = array_map('trim', explode("\t", $line));
                } elseif (str_contains($line, '|')) {
                    $parts = array_map('trim', explode('|', $line));
                } elseif (str_contains($line, ';')) {
                    $parts = array_map('trim', explode(';', $line));
                } else {
                    // Fallback to try space or just 1 column
                    $parts = [$line];
                }

                if (count($parts) < 8) {
                    $errors[] = "Baris {$lineNum}: Format tidak valid (minimal 8 kolom: No. Bukti, Tanggal, Tipe, Tipe Barang, Vendor, Lokasi, Nama Barang, Jumlah)";

                    continue;
                }

                $nomorBukti = $parts[0] ?? '';
                $tanggalBeli = $parts[1] ?? '';
                $tipeAmprahan = $parts[2] ?? '';
                $tipeBarang = $parts[3] ?? '';
                $vendorName = $parts[4] ?? '';
                $lokasi = $parts[5] ?? '';
                $namaBarang = $parts[6] ?? '';
                $jumlah = $parts[7] ?? 0;
                $satuan = $parts[8] ?? 'Pcs';
                $hargaSatuan = $parts[9] ?? 0;
                $hargaTotal = $parts[10] ?? 0;
                $keterangan = $parts[11] ?? '';

                // Clean harga (remove dots/commas for thousand separators)
                $hargaSatuan = str_replace(['.', ','], ['', '.'], $hargaSatuan);
                $hargaTotal = str_replace(['.', ','], ['', '.'], $hargaTotal);

                if (! is_numeric($hargaSatuan)) {
                    $hargaSatuan = 0;
                }

                if (! is_numeric($hargaTotal)) {
                    $hargaTotal = 0;
                }

                if (empty($hargaSatuan) || $hargaSatuan == 0) {
                    if (! empty($hargaTotal) && $hargaTotal > 0 && is_numeric($jumlah) && $jumlah > 0) {
                        $hargaSatuan = $hargaTotal / $jumlah;
                    }
                }
                if (empty($namaBarang)) {
                    $errors[] = "Baris {$lineNum}: Nama barang kosong";

                    continue;
                }

                if (! is_numeric($jumlah) || $jumlah <= 0) {
                    $errors[] = "Baris {$lineNum}: Jumlah harus angka positif (ditemukan: '{$jumlah}')";

                    continue;
                }

                // Validate Tanggal
                if (! empty($tanggalBeli) && ! strtotime($tanggalBeli)) {
                    $errors[] = "Baris {$lineNum}: Format tanggal tidak valid (gunakan YYYY-MM-DD)";

                    continue;
                }

                // Validate Tipe Amprahan
                $matchedTipe = null;
                foreach ($validTipe as $tipe) {
                    if (strtolower($tipe) === strtolower($tipeAmprahan)) {
                        $matchedTipe = $tipe;
                        break;
                    }
                }
                if (! $matchedTipe) {
                    $errors[] = "Baris {$lineNum}: Tipe amprahan '{$tipeAmprahan}' tidak valid";

                    continue;
                }

                // Validate & Match Vendor
                if (empty($vendorName)) {
                    $errors[] = "Baris {$lineNum}: Nama vendor kosong";

                    continue;
                }

                $vendorMatch = $vendors->first(function ($v) use ($vendorName) {
                    return strtolower(trim($v->nama_toko)) === strtolower(trim($vendorName));
                });

                if (! $vendorMatch) {
                    $errors[] = "Baris {$lineNum}: Vendor/Toko '{$vendorName}' tidak ditemukan di database master";

                    continue;
                }

                // Validate & Match Lokasi
                if (! empty($lokasi)) {
                    $lokasiMatch = $gudangItems->first(function ($g) use ($lokasi) {
                        return strtolower(trim($g->nama_gudang)) === strtolower(trim($lokasi));
                    });

                    if (! $lokasiMatch) {
                        $errors[] = "Baris {$lineNum}: Lokasi/Gudang '{$lokasi}' tidak ditemukan di master gudang";

                        continue;
                    }
                    $lokasi = $lokasiMatch->nama_gudang;
                }

                // cleaning was moved to top of loop

                // Validasi Tipe Barang (harus sesuai dengan MasterNamaBarangAmprahan)
                $masterMatch = $masterItems->first(function ($m) use ($tipeBarang) {
                    return strtolower(trim($m->nama_barang)) === strtolower(trim($tipeBarang));
                });

                if (! $masterMatch) {
                    $errors[] = "Baris {$lineNum}: Tipe barang '{$tipeBarang}' tidak ditemukan di master data";

                    continue;
                }

                StockAmprahan::create([
                    'nomor_bukti' => $nomorBukti,
                    'tanggal_beli' => $tanggalBeli ?: date('Y-m-d'),
                    'type_amprahan' => $matchedTipe,
                    'type_barang' => $tipeBarang,
                    'nama_barang' => $namaBarang,
                    'master_nama_barang_amprahan_id' => $masterMatch->id,
                    'harga_satuan' => $hargaSatuan,
                    'jumlah' => $jumlah,
                    'satuan' => $satuan ?: 'Pcs',
                    'lokasi' => $lokasi,
                    'keterangan' => $keterangan,
                    'vendor_amprahan_id' => $vendorMatch->id,
                    'created_by' => Auth::id(),
                ]);

                $successCount++;
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Gagal menyimpan data: '.$e->getMessage());
        }

        $message = "{$successCount} item stock berhasil ditambahkan.";
        if (! empty($errors)) {
            $message .= ' '.count($errors).' baris error: '.implode('; ', array_slice($errors, 0, 5));
            if (count($errors) > 5) {
                $message .= '... dan '.(count($errors) - 5).' error lainnya.';
            }
        }

        return redirect()->route('stock-amprahan.index')->with('success', $message);
    }

    public function downloadTemplate()
    {
        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\StockAmprahanTemplateExport, 'Template_Import_Stock_Amprahan.xlsx');
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|mimes:xlsx,xls,csv|max:2048',
        ]);

        try {
            $data = \Maatwebsite\Excel\Facades\Excel::toArray(new \stdClass, $request->file('file_excel'));
            $rows = $data[0] ?? [];

            if (empty($rows)) {
                return redirect()->back()->with('error', 'File Excel kosong atau tidak terbaca.');
            }

            // Remove header row if first cell looks like a header
            if (! empty($rows) && (stripos((string) $rows[0][0], 'Bukti') !== false || stripos((string) $rows[0][1], 'Tanggal') !== false || stripos((string) $rows[0][0], 'nomor') !== false)) {
                array_shift($rows);
            }

            $successCount = 0;
            $errors = [];
            $masterItems = \App\Models\MasterNamaBarangAmprahan::where('status', 'active')->get();
            $vendors = \App\Models\VendorAmprahan::all();
            $gudangItems = \App\Models\MasterGudangAmprahan::where('status', 'active')->get();

            $validTipe = ['Pemakaian', 'Perbaikan', 'Perlengkapan', 'Peralatan', 'Transportasi', 'Inventory'];

            DB::beginTransaction();

            foreach ($rows as $index => $parts) {
                $lineNum = $index + 2; // +1 for 0-index, +1 for header

                // Skip completely empty rows
                if (empty(array_filter($parts))) {
                    continue;
                }

                $nomorBukti = $parts[0] ?? '';

                // Parse excel date (can be numeric or string)
                $tanggalBeli = $parts[1] ?? '';
                if (is_numeric($tanggalBeli)) {
                    $tanggalBeli = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($tanggalBeli)->format('Y-m-d');
                } elseif (! empty($tanggalBeli)) {
                    $tanggalBeli = date('Y-m-d', strtotime($tanggalBeli));
                }

                $tipeAmprahan = $parts[2] ?? '';
                $tipeBarang = $parts[3] ?? '';
                $vendorName = $parts[4] ?? '';
                $lokasi = $parts[5] ?? '';
                $namaBarang = $parts[6] ?? '';
                $jumlah = $parts[7] ?? 0;
                $satuan = $parts[8] ?? 'Pcs';
                $hargaSatuan = $parts[9] ?? 0;
                $hargaTotal = $parts[10] ?? 0;
                $keterangan = $parts[11] ?? '';

                // Clean harga (remove dots/commas for thousand separators)
                $hargaSatuan = str_replace(['.', ','], ['', '.'], $hargaSatuan);
                $hargaTotal = str_replace(['.', ','], ['', '.'], $hargaTotal);

                if (! is_numeric($hargaSatuan)) {
                    $hargaSatuan = 0;
                }

                if (! is_numeric($hargaTotal)) {
                    $hargaTotal = 0;
                }

                if (empty($hargaSatuan) || $hargaSatuan == 0) {
                    if (! empty($hargaTotal) && $hargaTotal > 0 && is_numeric($jumlah) && $jumlah > 0) {
                        $hargaSatuan = $hargaTotal / $jumlah;
                    }
                }
                if (empty($namaBarang)) {
                    $errors[] = "Baris {$lineNum}: Nama barang kosong";

                    continue;
                }

                if (! is_numeric($jumlah) || $jumlah <= 0) {
                    $errors[] = "Baris {$lineNum}: Jumlah harus angka positif (ditemukan: '{$jumlah}')";

                    continue;
                }

                if (! empty($tanggalBeli) && ! strtotime($tanggalBeli)) {
                    $errors[] = "Baris {$lineNum}: Format tanggal tidak valid";

                    continue;
                }

                $matchedTipe = null;
                foreach ($validTipe as $tipe) {
                    if (strtolower($tipe) === strtolower($tipeAmprahan)) {
                        $matchedTipe = $tipe;
                        break;
                    }
                }
                if (! $matchedTipe) {
                    $errors[] = "Baris {$lineNum}: Tipe amprahan '{$tipeAmprahan}' tidak valid";

                    continue;
                }

                if (empty($vendorName)) {
                    $errors[] = "Baris {$lineNum}: Nama vendor kosong";

                    continue;
                }

                $vendorMatch = $vendors->first(function ($v) use ($vendorName) {
                    return strtolower(trim($v->nama_toko)) === strtolower(trim($vendorName));
                });

                if (! $vendorMatch) {
                    $errors[] = "Baris {$lineNum}: Vendor/Toko '{$vendorName}' tidak ditemukan di database master";

                    continue;
                }

                if (! empty($lokasi)) {
                    $lokasiMatch = $gudangItems->first(function ($g) use ($lokasi) {
                        return strtolower(trim($g->nama_gudang)) === strtolower(trim($lokasi));
                    });

                    if (! $lokasiMatch) {
                        $errors[] = "Baris {$lineNum}: Lokasi/Gudang '{$lokasi}' tidak ditemukan di master gudang";

                        continue;
                    }
                    $lokasi = $lokasiMatch->nama_gudang;
                }

                // cleaning was moved to top of loop

                $masterMatch = $masterItems->first(function ($m) use ($tipeBarang) {
                    return strtolower(trim($m->nama_barang)) === strtolower(trim($tipeBarang));
                });

                if (! $masterMatch) {
                    $errors[] = "Baris {$lineNum}: Tipe barang '{$tipeBarang}' tidak ditemukan di master barang";

                    continue;
                }

                StockAmprahan::create([
                    'nomor_bukti' => $nomorBukti,
                    'tanggal_beli' => $tanggalBeli,
                    'type_amprahan' => $matchedTipe,
                    'nama_barang' => $namaBarang,
                    'master_nama_barang_amprahan_id' => $masterMatch->id,
                    'harga_satuan' => $hargaSatuan,
                    'jumlah' => $jumlah,
                    'satuan' => $satuan,
                    'lokasi' => $lokasi,
                    'keterangan' => $keterangan,
                    'vendor_amprahan_id' => $vendorMatch->id,
                    'created_by' => Auth::id(),
                    'status_lunas' => 'Belum Lunas',
                ]);

                $successCount++;
            }

            if (! empty($errors)) {
                DB::rollBack();

                return redirect()->back()->with('error', "Ditemukan kesalahan pada data Excel:\n".implode("\n", $errors));
            }

            DB::commit();

            return redirect()->back()->with('success', "Berhasil import {$successCount} data stock dari Excel.");

        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Terjadi kesalahan sistem saat membaca Excel: '.$e->getMessage());
        }
    }

    /**
     * Bulk record usage from textarea input.
     * Format per line: ID Stock / Nama Barang | Jumlah
     */
    public function bulkUsage(Request $request)
    {
        $request->validate([
            'bulk_usage_data' => 'required|string',
        ]);

        $lines = array_filter(array_map('trim', explode("\n", $request->bulk_usage_data)));

        if (empty($lines)) {
            return redirect()->back()->with('error', 'Tidak ada data yang valid untuk diproses.');
        }

        $successCount = 0;
        $errors = [];

        $karyawans = \App\Models\Karyawan::all();
        $mobils = \App\Models\Mobil::all();
        $kapals = \App\Models\MasterKapal::all();
        $alatBerats = \App\Models\AlatBerat::all();
        $chasisList = \App\Models\MasterChasisBatam::all();

        DB::beginTransaction();
        try {
            foreach ($lines as $index => $line) {
                $lineNum = $index + 1;
                // Support pipe, semicolon, and tab as delimiter
                if (str_contains($line, "\t")) {
                    $parts = array_map('trim', explode("\t", $line));
                } elseif (str_contains($line, '|')) {
                    $parts = array_map('trim', explode('|', $line));
                } elseif (str_contains($line, ';')) {
                    $parts = array_map('trim', explode(';', $line));
                } else {
                    $parts = [$line];
                }

                if (count($parts) < 2) {
                    $errors[] = "Baris {$lineNum}: Format tidak valid (minimal: ID/Nama | Jumlah)";

                    continue;
                }

                $identifier = $parts[0] ?? '';
                $jumlah = $parts[1] ?? 0;
                $penerimaName = $parts[2] ?? '';
                $tanggalCol = $parts[3] ?? '';
                $keteranganCol = $parts[4] ?? '';
                $kendaraanNoPol = $parts[5] ?? '';
                $truckNoPol = $parts[6] ?? '';
                $buntutKode = $parts[7] ?? '';
                $kapalName = $parts[8] ?? '';
                $alatBeratKode = $parts[9] ?? '';

                if (empty($identifier)) {
                    $errors[] = "Baris {$lineNum}: ID/Nama barang kosong";

                    continue;
                }

                if (! is_numeric($jumlah) || $jumlah <= 0) {
                    $errors[] = "Baris {$lineNum}: Jumlah harus angka positif";

                    continue;
                }

                // Resolving Penerima
                $penerimaId = null;
                if (! empty($penerimaName)) {
                    $karyawanMatch = $karyawans->first(function ($k) use ($penerimaName) {
                        return strtolower(trim($k->nama_lengkap)) === strtolower(trim($penerimaName));
                    });
                    if ($karyawanMatch) {
                        $penerimaId = $karyawanMatch->id;
                    } else {
                        $errors[] = "Baris {$lineNum}: Karyawan '{$penerimaName}' tidak ditemukan";

                        continue;
                    }
                } else {
                    $errors[] = "Baris {$lineNum}: Kolom Penerima (kolom ke-3) wajib diisi";

                    continue;
                }

                // Resolving Tanggal
                $tanggalPengambilan = null;
                if (! empty($tanggalCol)) {
                    if (strtotime($tanggalCol)) {
                        $tanggalPengambilan = date('Y-m-d', strtotime($tanggalCol));
                    } else {
                        $errors[] = "Baris {$lineNum}: Format tanggal '{$tanggalCol}' tidak valid";

                        continue;
                    }
                } else {
                    $errors[] = "Baris {$lineNum}: Kolom Tanggal (kolom ke-4) wajib diisi";

                    continue;
                }

                // Resolving Keterangan
                $keteranganUmum = '';
                if (! empty($keteranganCol)) {
                    $keteranganUmum = trim($keteranganCol);
                } else {
                    $errors[] = "Baris {$lineNum}: Kolom Keterangan (kolom ke-5) wajib diisi";

                    continue;
                }

                // Resolving Kendaraan
                $kendaraanId = null;
                if (! empty($kendaraanNoPol)) {
                    $mobilMatch = $mobils->first(function ($m) use ($kendaraanNoPol) {
                        return strtolower(trim($m->nomor_polisi)) === strtolower(trim($kendaraanNoPol));
                    });
                    if ($mobilMatch) {
                        $kendaraanId = $mobilMatch->id;
                    } else {
                        $errors[] = "Baris {$lineNum}: Kendaraan plat '{$kendaraanNoPol}' tidak ditemukan";

                        continue;
                    }
                }

                // Resolving Truck
                $truckId = null;
                if (! empty($truckNoPol)) {
                    $mobilMatch = $mobils->first(function ($m) use ($truckNoPol) {
                        return strtolower(trim($m->nomor_polisi)) === strtolower(trim($truckNoPol));
                    });
                    if ($mobilMatch) {
                        $truckId = $mobilMatch->id;
                    } else {
                        $errors[] = "Baris {$lineNum}: Truck plat '{$truckNoPol}' tidak ditemukan";

                        continue;
                    }
                }

                // Resolving Buntut
                $buntutId = null;
                $chasisBatamId = null;
                if (! empty($buntutKode)) {
                    $mobilMatch = $mobils->first(function ($m) use ($buntutKode) {
                        return strtolower(trim($m->no_kir)) === strtolower(trim($buntutKode)) ||
                               strtolower(trim($m->nomor_polisi)) === strtolower(trim($buntutKode));
                    });
                    if ($mobilMatch) {
                        $buntutId = $mobilMatch->id;
                    } else {
                        $chasisMatch = $chasisList->first(function ($c) use ($buntutKode) {
                            return strtolower(trim($c->kode)) === strtolower(trim($buntutKode));
                        });
                        if ($chasisMatch) {
                            $chasisBatamId = $chasisMatch->id;
                        } else {
                            $errors[] = "Baris {$lineNum}: Buntut/Chasis '{$buntutKode}' tidak ditemukan";

                            continue;
                        }
                    }
                }

                // Resolving Kapal
                $kapalId = null;
                if (! empty($kapalName)) {
                    $kapalMatch = $kapals->first(function ($k) use ($kapalName) {
                        return strtolower(trim($k->nama_kapal)) === strtolower(trim($kapalName));
                    });
                    if ($kapalMatch) {
                        $kapalId = $kapalMatch->id;
                    } else {
                        $errors[] = "Baris {$lineNum}: Kapal '{$kapalName}' tidak ditemukan";

                        continue;
                    }
                }

                // Resolving Alat Berat
                $alatBeratId = null;
                if (! empty($alatBeratKode)) {
                    $alatMatch = $alatBerats->first(function ($a) use ($alatBeratKode) {
                        return strtolower(trim($a->kode_alat)) === strtolower(trim($alatBeratKode));
                    });
                    if ($alatMatch) {
                        $alatBeratId = $alatMatch->id;
                    } else {
                        $errors[] = "Baris {$lineNum}: Alat Berat '{$alatBeratKode}' tidak ditemukan";

                        continue;
                    }
                }

                // Determine exact nama_barang
                $searchNamaBarang = '';
                if (is_numeric($identifier)) {
                    $stockItem = StockAmprahan::find((int) $identifier);
                    if ($stockItem) {
                        $searchNamaBarang = $stockItem->nama_barang;
                    }
                } else {
                    $stockItem = StockAmprahan::where('nama_barang', 'like', '%'.trim($identifier).'%')
                        ->where('jumlah', '>', 0)
                        ->first();
                    if ($stockItem) {
                        $searchNamaBarang = $stockItem->nama_barang;
                    }
                }

                if (empty($searchNamaBarang)) {
                    $errors[] = "Baris {$lineNum}: Barang '{$identifier}' tidak ditemukan (atau stock kosong)";

                    continue;
                }

                $totalStock = StockAmprahan::where('nama_barang', $searchNamaBarang)
                    ->where('jumlah', '>', 0)
                    ->sum('jumlah');

                if ($jumlah > $totalStock) {
                    $errors[] = "Baris {$lineNum}: Jumlah ({$jumlah}) melebihi total stock ({$totalStock}) untuk '{$searchNamaBarang}'";

                    continue;
                }

                $remainingRequest = $jumlah;
                $fifoStocks = StockAmprahan::where('nama_barang', $searchNamaBarang)
                    ->where('jumlah', '>', 0)
                    ->orderBy('tanggal_beli', 'asc')
                    ->orderBy('created_at', 'asc')
                    ->get();

                foreach ($fifoStocks as $stock) {
                    if ($remainingRequest <= 0) {
                        break;
                    }

                    $deductAmount = min($stock->jumlah, $remainingRequest);

                    $stock->jumlah -= $deductAmount;
                    $stock->updated_by = Auth::id();
                    $stock->save();

                    StockAmprahanUsage::create([
                        'stock_amprahan_id' => $stock->id,
                        'penerima_id' => $penerimaId,
                        'jumlah' => $deductAmount,
                        'tanggal_pengambilan' => $tanggalPengambilan,
                        'keterangan' => $keteranganUmum,
                        'kendaraan_id' => $kendaraanId,
                        'truck_id' => $truckId,
                        'buntut_id' => $buntutId,
                        'chasis_batam_id' => $chasisBatamId,
                        'kapal_id' => $kapalId,
                        'alat_berat_id' => $alatBeratId,
                        'created_by' => Auth::id(),
                    ]);

                    $remainingRequest -= $deductAmount;
                }

                $successCount++;
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Gagal menyimpan data: '.$e->getMessage());
        }

        $message = "{$successCount} pengambilan barang berhasil dicatat.";
        if (! empty($errors)) {
            $message .= ' '.count($errors).' baris error: '.implode('; ', array_slice($errors, 0, 5));
        }

        return redirect()->route('stock-amprahan.index')->with('success', $message);
    }

    public function storeUsage(Request $request, $id)
    {
        $item = StockAmprahan::findOrFail($id);
        $specificUsage = $request->input('usage_mode', 'specific') !== 'fifo';

        $totalStock = $specificUsage ? $item->jumlah : StockAmprahan::where('nama_barang', $item->nama_barang)
            ->where('jumlah', '>', 0)
            ->sum('jumlah');

        $validator = Validator::make($request->all(), [
            'jumlah' => 'required|numeric|min:0.01|max:'.$totalStock,
            'tanggal' => 'required|date',
            'keterangan' => 'required|string',
            'penerima_id' => 'required|exists:karyawans,id',
            'kendaraan_id' => 'nullable|exists:mobils,id',
            'truck_id' => 'nullable|exists:mobils,id',
            'buntut_id' => 'nullable|string|max:50',
            'kapal_id' => 'nullable|exists:master_kapals,id',
            'nomor_voyage' => 'nullable|string|max:255',
            'alat_berat_id' => 'nullable|exists:alat_berats,id',
            'kantor' => 'nullable|string|max:255',
            'kilometer' => 'nullable|numeric|min:0',
            'odometer' => 'nullable|integer|min:0',
        ]);

        $validator->after(function ($validator) use ($request) {
            $kendaraanId = $request->kendaraan_id;
            $alatBeratId = $request->alat_berat_id;

            if (! empty($kendaraanId) && ! empty($alatBeratId)) {
                $validator->errors()->add('kendaraan_id', 'Pilih salah satu: kendaraan/truck atau alat berat.');
                $validator->errors()->add('alat_berat_id', 'Pilih salah satu: kendaraan/truck atau alat berat.');
            }

            if (! empty($request->truck_id) && ! empty($request->alat_berat_id)) {
                if (! $validator->errors()->has('alat_berat_id')) {
                    $validator->errors()->add('truck_id', 'Pilih salah satu: truck atau alat berat.');
                    $validator->errors()->add('alat_berat_id', 'Pilih salah satu: truck atau alat berat.');
                }
            }
        });

        if ($validator->fails()) {
            if ($request->ajax()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            return redirect()->back()->withErrors($validator)->withInput();
        }

        $penerima = Karyawan::findOrFail($request->penerima_id);

        $buntutIdInput = $request->buntut_id;
        $buntutId = null;
        $chasisBatamId = null;

        if ($buntutIdInput) {
            if (str_starts_with($buntutIdInput, 'mobil_')) {
                $buntutId = str_replace('mobil_', '', $buntutIdInput);
            } elseif (str_starts_with($buntutIdInput, 'chasis_')) {
                $chasisBatamId = str_replace('chasis_', '', $buntutIdInput);
            }
        }

        $remainingRequest = $request->jumlah;
        $fifoStocks = StockAmprahan::where('nama_barang', $item->nama_barang)
            ->where('jumlah', '>', 0)
            ->when($specificUsage, fn ($query) => $query->whereKey($item->id))
            ->orderBy('tanggal_beli', 'asc')
            ->orderBy('created_at', 'asc')
            ->get();

        DB::beginTransaction();
        try {
            foreach ($fifoStocks as $stock) {
                if ($remainingRequest <= 0) {
                    break;
                }

                $deductAmount = min($stock->jumlah, $remainingRequest);

                $stock->jumlah -= $deductAmount;
                $stock->updated_by = Auth::id();
                $stock->save();

                StockAmprahanUsage::create([
                    'stock_amprahan_id' => $stock->id,
                    'penerima_id' => $request->penerima_id,
                    'kendaraan_id' => $request->kendaraan_id,
                    'truck_id' => $request->truck_id,
                    'buntut_id' => $buntutId,
                    'chasis_batam_id' => $chasisBatamId,
                    'kapal_id' => $request->kapal_id,
                    'nomor_voyage' => $request->nomor_voyage,
                    'alat_berat_id' => $request->alat_berat_id,
                    'kantor' => $request->kantor,
                    'jumlah' => $deductAmount,
                    'tanggal_pengambilan' => $request->tanggal,
                    'keterangan' => $request->keterangan,
                    'kilometer' => $request->kilometer,
                    'odometer' => $request->odometer,
                    'created_by' => Auth::id(),
                ]);

                $remainingRequest -= $deductAmount;
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax()) {
                return response()->json(['errors' => ['jumlah' => ['Gagal memproses pemakaian: '.$e->getMessage()]]], 500);
            }

            return redirect()->back()->with('error', 'Gagal memproses pemakaian: '.$e->getMessage());
        }

        $finalRemaining = StockAmprahan::where('nama_barang', $item->nama_barang)->sum('jumlah');

        if ($request->ajax()) {
            return redirect()->route('stock-amprahan.index')
                ->with('success', 'Pengambilan barang berhasil dicatat. Sisa total stock: '.$finalRemaining.' '.$item->satuan);
        }

        return redirect()->route('stock-amprahan.index')
            ->with('success', 'Pengambilan barang berhasil dicatat. Sisa total stock: '.$finalRemaining.' '.$item->satuan);
    }

    public function destroyUsage($id)
    {
        $usage = StockAmprahanUsage::findOrFail($id);

        // Check if user is restricted to a branch (Batam) and trying to delete usage of non-Batam stock
        $user = Auth::user();
        if ($user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM' && strpos(strtoupper($usage->stockAmprahan->lokasi ?? ''), 'BATAM') === false) {
                abort(403, 'Unauthorized access to this branch data.');
            }
        }

        DB::transaction(function () use ($usage) {
            // Restore quantity to parent stock
            $stock = $usage->stockAmprahan;
            if ($stock) {
                $stock->increment('jumlah', $usage->jumlah);
            }

            $usage->delete();
        });

        return redirect()->back()->with('success', 'Catatan pemakaian berhasil dihapus dan jumlah stock dikembalikan.');
    }

    public function history(Request $request, $id)
    {
        $item = StockAmprahan::with(['masterNamaBarangAmprahan', 'createdBy', 'usages'])->findOrFail($id);

        // Authorization check
        $user = Auth::user();
        if ($user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM' && strpos(strtoupper($item->lokasi ?? ''), 'BATAM') === false) {
                abort(403, 'Unauthorized access to this branch data.');
            }
        }

        // Calculate initial stock (current amount + all usages)
        $totalUsage = $item->usages->sum('jumlah');
        $initialStock = $item->jumlah + $totalUsage;

        // Addition record (initial purchase)
        $addition = (object) [
            'type' => 'Masuk',
            'is_addition' => true,
            'id' => $item->id,
            'tanggal' => $item->tanggal_beli ? $item->tanggal_beli->format('Y-m-d') : $item->created_at->format('Y-m-d'),
            'tanggal_raw' => $item->tanggal_beli ?? $item->created_at,
            'jumlah' => $initialStock,
            'keterangan' => 'Stock Masuk: '.($item->nomor_bukti ? 'Bukti #'.$item->nomor_bukti : 'Awal'),
            'penerima' => (object) ['nama_lengkap' => '-'],
            'kendaraan' => null,
            'truck' => null,
            'buntut' => null,
            'chasisBatam' => null,
            'kapal' => null,
            'alatBerat' => null,
            'kilometer' => '-',
            'createdBy' => $item->createdBy,
            'stockAmprahan' => $item,
        ];

        // Usage records query
        $usagesQuery = $item->usages()->with(['penerima', 'kendaraan', 'truck', 'buntut', 'kapal', 'alatBerat', 'createdBy']);

        // Filter by date if provided
        if ($request->filled('from_date')) {
            $usagesQuery->whereDate('tanggal_pengambilan', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $usagesQuery->whereDate('tanggal_pengambilan', '<=', $request->to_date);
        }

        // Filter by Plat Mobil
        if ($request->filled('mobil_id')) {
            $mobilId = $request->mobil_id;
            $usagesQuery->where(function ($q) use ($mobilId) {
                $q->where('kendaraan_id', $mobilId)
                    ->orWhere('truck_id', $mobilId)
                    ->orWhere('buntut_id', $mobilId);
            });
        }

        $usages = $usagesQuery->get()->map(function ($usage) {
            $usage->type = 'Keluar';
            $usage->is_addition = false;
            $usage->tanggal = $usage->tanggal_pengambilan;
            $usage->tanggal_raw = $usage->tanggal_pengambilan;

            return $usage;
        });

        // Filter addition by date if provided
        $showAddition = true;
        if ($request->filled('from_date')) {
            $fromDate = \Carbon\Carbon::parse($request->from_date)->startOfDay();
            if ($addition->tanggal_raw < $fromDate) {
                $showAddition = false;
            }
        }
        if ($request->filled('to_date')) {
            $toDate = \Carbon\Carbon::parse($request->to_date)->endOfDay();
            if ($addition->tanggal_raw > $toDate) {
                $showAddition = false;
            }
        }

        if ($request->filled('mobil_id')) {
            $showAddition = false;
        }

        // Combine and sort
        $combined = collect();
        if ($showAddition) {
            $combined->push($addition);
        }
        $combined = $combined->concat($usages)->sortByDesc(function ($item) {
            return $item->tanggal_raw;
        })->values();

        if ($request->ajax()) {
            $formatted = $combined->map(function ($entry) {
                $kendaraanInfo = $entry->kendaraan ? ($entry->kendaraan->nomor_polisi.' - '.$entry->kendaraan->merek) : '-';
                $truckInfo = $entry->truck ? ($entry->truck->nomor_polisi.' - '.$entry->truck->merek) : '-';
                $buntutInfo = '-';
                if ($entry->chasisBatam) {
                    $buntutInfo = $entry->chasisBatam->kode.($entry->chasisBatam->tipe ? ' ('.$entry->chasisBatam->tipe.')' : '');
                } elseif ($entry->buntut) {
                    $buntutInfo = $entry->buntut->no_kir ?: ($entry->buntut->nomor_polisi ?: '-');
                }
                $kapalInfo = $entry->kapal ? $entry->kapal->nama_kapal : '-';
                $alatBeratInfo = $entry->alatBerat ? ($entry->alatBerat->kode_alat.' - '.$entry->alatBerat->nama.($entry->alatBerat->merk ? ' - '.$entry->alatBerat->merk : '')) : '-';
                $kantorInfo = $entry->kantor ?? '-';

                return [
                    'type' => $entry->type,
                    'is_addition' => $entry->is_addition,
                    'tanggal' => date('d-m-Y', strtotime($entry->tanggal_raw)),
                    'jumlah' => $entry->jumlah,
                    'penerima' => $entry->penerima->nama_lengkap ?? '-',
                    'kendaraan' => $kendaraanInfo,
                    'truck' => $truckInfo,
                    'buntut' => $buntutInfo,
                    'kapal' => $kapalInfo,
                    'alat_berat' => $alatBeratInfo,
                    'kantor' => $kantorInfo,
                    'kilometer' => $entry->kilometer ?? '-',
                    'keterangan' => $entry->keterangan,
                    'created_by' => $entry->createdBy->name ?? '-',
                ];
            });

            return response()->json($formatted);
        }

        $kendaraans = Mobil::orderBy('nomor_polisi')->get();

        return view('stock-amprahan.history', [
            'item' => $item,
            'history' => $combined,
            'usages' => $combined,
            'kendaraans' => $kendaraans,
        ]);
    }

    public function allHistory(Request $request)
    {
        // Additions query
        $additionsQuery = StockAmprahan::with(['masterNamaBarangAmprahan', 'createdBy', 'usages']);

        // Filter based on Karyawan Cabang (Branch)
        $user = Auth::user();
        $isRestricted = $user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin');

        if ($isRestricted) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM') {
                $additionsQuery->where('lokasi', 'like', '%BATAM%');
            }
        }

        if ($request->filled('from_date')) {
            $additionsQuery->where(function ($q) use ($request) {
                $q->whereDate('tanggal_beli', '>=', $request->from_date)
                    ->orWhere(function ($sq) use ($request) {
                        $sq->whereNull('tanggal_beli')->whereDate('created_at', '>=', $request->from_date);
                    });
            });
        }
        if ($request->filled('to_date')) {
            $additionsQuery->where(function ($q) use ($request) {
                $q->whereDate('tanggal_beli', '<=', $request->to_date)
                    ->orWhere(function ($sq) use ($request) {
                        $sq->whereNull('tanggal_beli')->whereDate('created_at', '<=', $request->to_date);
                    });
            });
        }
        if ($request->filled('lokasi')) {
            $additionsQuery->where('lokasi', $request->lokasi);
        }

        $additions = collect();
        if (! $request->filled('mobil_id')) {
            $additions = $additionsQuery->get()->map(function ($item) {
                $totalUsage = $item->usages->sum('jumlah');
                $initialStock = $item->jumlah + $totalUsage;

                return (object) [
                    'type' => 'Masuk',
                    'is_addition' => true,
                    'id' => $item->id,
                    'tanggal' => $item->tanggal_beli ? $item->tanggal_beli->format('Y-m-d') : $item->created_at->format('Y-m-d'),
                    'tanggal_raw' => $item->tanggal_beli ?? $item->created_at,
                    'jumlah' => $initialStock,
                    'keterangan' => 'Stock Masuk: '.($item->nomor_bukti ? 'Bukti #'.$item->nomor_bukti : 'Awal'),
                    'penerima' => (object) ['nama_lengkap' => '-'],
                    'kendaraan' => null,
                    'truck' => null,
                    'buntut' => null,
                    'chasisBatam' => null,
                    'kapal' => null,
                    'alatBerat' => null,
                    'kilometer' => '-',
                    'createdBy' => $item->createdBy,
                    'stockAmprahan' => $item,
                ];
            });
        }

        // Usages query
        $usagesQuery = StockAmprahanUsage::with(['stockAmprahan.masterNamaBarangAmprahan', 'penerima', 'kendaraan', 'truck', 'buntut', 'chasisBatam', 'kapal', 'alatBerat', 'createdBy']);

        // Filter based on Karyawan Cabang (Branch)
        if ($isRestricted) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM') {
                $usagesQuery->whereHas('stockAmprahan', function ($q) {
                    $q->where('lokasi', 'like', '%BATAM%');
                });
            }
        }

        if ($request->filled('from_date')) {
            $usagesQuery->whereDate('tanggal_pengambilan', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $usagesQuery->whereDate('tanggal_pengambilan', '<=', $request->to_date);
        }
        if ($request->filled('lokasi')) {
            $usagesQuery->whereHas('stockAmprahan', function ($q) use ($request) {
                $q->where('lokasi', $request->lokasi);
            });
        }

        // Filter by Plat Mobil
        if ($request->filled('mobil_id')) {
            $mobilId = $request->mobil_id;
            $usagesQuery->where(function ($q) use ($mobilId) {
                $q->where('kendaraan_id', $mobilId)
                    ->orWhere('truck_id', $mobilId)
                    ->orWhere('buntut_id', $mobilId);
            });
        }

        $usages = $usagesQuery->get()->map(function ($usage) {
            $usage->type = 'Keluar';
            $usage->is_addition = false;
            $usage->tanggal_raw = $usage->tanggal_pengambilan;

            return $usage;
        });

        // Combine and sort
        $combined = $additions->concat($usages)->sortByDesc(function ($item) {
            return $item->tanggal_raw;
        })->values();

        // Manual Pagination
        $perPage = 20;
        $page = $request->input('page', 1);
        $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $combined->forPage($page, $perPage),
            $combined->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $kendaraans = Mobil::orderBy('nomor_polisi')->get();

        return view('stock-amprahan.history', [
            'history' => $paginated,
            'usages' => $paginated,
            'kendaraans' => $kendaraans,
        ]);
    }

    public function historyPrint(Request $request)
    {
        $id = $request->id;
        $item = null;

        if ($id) {
            $item = StockAmprahan::with(['masterNamaBarangAmprahan', 'createdBy', 'usages'])->findOrFail($id);

            // Authorization check
            $user = Auth::user();
            if ($user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
                $cabang = strtoupper($user->karyawan->cabang);
                if ($cabang === 'BATAM' && strpos(strtoupper($item->lokasi ?? ''), 'BATAM') === false) {
                    abort(403, 'Unauthorized access to this branch data.');
                }
            }

            // Calculate initial stock
            $totalUsage = $item->usages->sum('jumlah');
            $initialStock = $item->jumlah + $totalUsage;

            $addition = (object) [
                'type' => 'Masuk',
                'is_addition' => true,
                'id' => $item->id,
                'tanggal_raw' => $item->tanggal_beli ?? $item->created_at,
                'jumlah' => $initialStock,
                'keterangan' => 'Stock Masuk: '.($item->nomor_bukti ? 'Bukti #'.$item->nomor_bukti : 'Awal'),
                'penerima' => (object) ['nama_lengkap' => '-'],
                'kendaraan' => null,
                'truck' => null,
                'buntut' => null,
                'chasisBatam' => null,
                'kapal' => null,
                'alatBerat' => null,
                'kilometer' => '-',
                'createdBy' => $item->createdBy,
                'stockAmprahan' => $item,
            ];

            $showAddition = true;
            if ($request->filled('mobil_id')) {
                $showAddition = false;
            }
            if ($request->filled('from_date') && \Carbon\Carbon::parse($request->from_date)->startOfDay() > $addition->tanggal_raw) {
                $showAddition = false;
            }
            if ($request->filled('to_date') && \Carbon\Carbon::parse($request->to_date)->endOfDay() < $addition->tanggal_raw) {
                $showAddition = false;
            }

            $usagesQuery = $item->usages()->with(['penerima', 'kendaraan', 'truck', 'buntut', 'kapal', 'alatBerat', 'createdBy']);
        } else {
            // All History Logic
            $additionsQuery = StockAmprahan::with(['masterNamaBarangAmprahan', 'createdBy', 'usages']);

            // Filter based on Karyawan Cabang (Branch)
            $user = Auth::user();
            if ($user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
                $cabang = strtoupper($user->karyawan->cabang);
                if ($cabang === 'BATAM') {
                    $additionsQuery->where('lokasi', 'like', '%BATAM%');
                }
            }

            if ($request->filled('from_date')) {
                $additionsQuery->where(function ($q) use ($request) {
                    $q->whereDate('tanggal_beli', '>=', $request->from_date)
                        ->orWhere(function ($sq) use ($request) {
                            $sq->whereNull('tanggal_beli')->whereDate('created_at', '>=', $request->from_date);
                        });
                });
            }
            if ($request->filled('to_date')) {
                $additionsQuery->where(function ($q) use ($request) {
                    $q->whereDate('tanggal_beli', '<=', $request->to_date)
                        ->orWhere(function ($sq) use ($request) {
                            $sq->whereNull('tanggal_beli')->whereDate('created_at', '<=', $request->to_date);
                        });
                });
            }
            if ($request->filled('lokasi')) {
                $additionsQuery->where('lokasi', $request->lokasi);
            }
            $additions = collect();
            if (! $request->filled('mobil_id')) {
                $additions = $additionsQuery->get()->map(function ($item) {
                    $totalUsage = $item->usages->sum('jumlah');
                    $initialStock = $item->jumlah + $totalUsage;

                    return (object) [
                        'type' => 'Masuk',
                        'is_addition' => true,
                        'id' => $item->id,
                        'tanggal_raw' => $item->tanggal_beli ?? $item->created_at,
                        'jumlah' => $initialStock,
                        'keterangan' => 'Stock Masuk: '.($item->nomor_bukti ? 'Bukti #'.$item->nomor_bukti : 'Awal'),
                        'penerima' => (object) ['nama_lengkap' => '-'],
                        'kendaraan' => null,
                        'truck' => null,
                        'buntut' => null,
                        'chasisBatam' => null,
                        'kapal' => null,
                        'alatBerat' => null,
                        'kilometer' => '-',
                        'createdBy' => $item->createdBy,
                        'stockAmprahan' => $item,
                    ];
                });
            }

            $usagesQuery = StockAmprahanUsage::with(['stockAmprahan.masterNamaBarangAmprahan', 'penerima', 'kendaraan', 'truck', 'buntut', 'chasisBatam', 'kapal', 'alatBerat', 'createdBy']);
        }

        if ($request->filled('from_date')) {
            $usagesQuery->whereDate('tanggal_pengambilan', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $usagesQuery->whereDate('tanggal_pengambilan', '<=', $request->to_date);
        }
        if ($request->filled('lokasi')) {
            $usagesQuery->whereHas('stockAmprahan', function ($q) use ($request) {
                $q->where('lokasi', $request->lokasi);
            });
        }

        // Filter by Plat Mobil
        if ($request->filled('mobil_id')) {
            $mobilId = $request->mobil_id;
            $usagesQuery->where(function ($q) use ($mobilId) {
                $q->where('kendaraan_id', $mobilId)
                    ->orWhere('truck_id', $mobilId)
                    ->orWhere('buntut_id', $mobilId);
            });
        }

        // Filter based on Karyawan Cabang (Branch)
        if ($user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM') {
                $usagesQuery->whereHas('stockAmprahan', function ($q) {
                    $q->where('lokasi', 'like', '%BATAM%');
                });
            }
        }

        $usages = $usagesQuery->get()->map(function ($usage) {
            $usage->type = 'Keluar';
            $usage->is_addition = false;
            $usage->tanggal_raw = $usage->tanggal_pengambilan;

            return $usage;
        });

        if ($id) {
            // Filter addition for single item
            $showAddition = true;
            if ($request->filled('from_date')) {
                $fromDate = \Carbon\Carbon::parse($request->from_date)->startOfDay();
                if ($addition->tanggal_raw < $fromDate) {
                    $showAddition = false;
                }
            }
            if ($request->filled('to_date')) {
                $toDate = \Carbon\Carbon::parse($request->to_date)->endOfDay();
                if ($addition->tanggal_raw > $toDate) {
                    $showAddition = false;
                }
            }
            $combined = collect();
            if ($showAddition) {
                $combined->push($addition);
            }
            $combined = $combined->concat($usages);
        } else {
            $combined = $additions->concat($usages);
        }

        $history = $combined->sortByDesc('tanggal_raw')->values();

        return view('stock-amprahan.history-print', [
            'item' => $item,
            'history' => $history,
        ]);
    }

    public function exportHistoryExcel(Request $request)
    {
        $filters = [
            'id' => $request->id,
            'from_date' => $request->from_date,
            'to_date' => $request->to_date,
            'lokasi' => $request->lokasi,
            'mobil_id' => $request->mobil_id,
        ];

        $fileName = 'Riwayat_Stock_Amprahan_'.date('Ymd_His').'.xlsx';

        return Excel::download(new StockAmprahanHistoryExport($filters), $fileName);
    }

    public function generateNomorPranota()
    {
        try {
            $kode = 'PTP'; // Pranota Transfer Pelabuhan/Pergudangan/Perlengkapan? (User requested PTP)
            $bulan = now()->format('m');
            $tahun = now()->format('y');

            $prefix = "{$kode}-{$bulan}-{$tahun}-";
            $lastPranota = \App\Models\PranotaStock::where('nomor_pranota', 'like', $prefix.'%')
                ->orderBy('nomor_pranota', 'desc')
                ->first();

            if ($lastPranota) {
                $lastNumber = (int) substr($lastPranota->nomor_pranota, -6);
                $runningNumber = str_pad($lastNumber + 1, 6, '0', STR_PAD_LEFT);
            } else {
                $runningNumber = '000001';
            }

            $nomorPranota = "{$prefix}{$runningNumber}";

            return response()->json([
                'success' => true,
                'nomor_pranota' => $nomorPranota,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal generate nomor pranota: '.$e->getMessage(),
            ], 500);
        }
    }

    public function masukPranota(Request $request)
    {
        try {
            $data = $request->validate([
                'nomor_pranota' => 'required|string|unique:pranota_stocks,nomor_pranota',
                'tanggal_pranota' => 'required|date',
                'lokasi' => 'required|string',
                'nomor_accurate' => 'nullable|string',
                'vendor' => 'nullable|string',
                'bank' => 'nullable|string',
                'rekening' => 'nullable|string',
                'penerima' => 'nullable|string',
                'adjustment' => 'nullable|numeric',
                'keterangan' => 'nullable|string',
                'items' => 'required|array',
            ]);

            $pranota = \App\Models\PranotaStock::create([
                'nomor_pranota' => $data['nomor_pranota'],
                'tanggal_pranota' => $data['tanggal_pranota'],
                'lokasi' => $data['lokasi'] ?? null,
                'nomor_accurate' => $data['nomor_accurate'],
                'vendor' => $data['vendor'],
                'bank' => $data['bank'],
                'rekening' => $data['rekening'],
                'penerima' => $data['penerima'],
                'adjustment' => $data['adjustment'] ?? 0,
                'keterangan' => $data['keterangan'],
                'items' => $data['items'],
                'status' => 'approved', // Langsung approved atau draft? User di pranota lain biasanya approved
                'created_by' => Auth::id(),
            ]);

            // Update status_pranota pada item yang bersangkutan
            if (isset($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    if (isset($item['id'])) {
                        \App\Models\StockAmprahan::where('id', $item['id'])->update(['status_pranota' => 'Sudah']);
                    }
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Berhasil memasukkan ke pranota',
                'redirect' => route('pranota-stock.index'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memasukkan ke pranota: '.$e->getMessage(),
            ], 500);
        }
    }

    public function pranotaIndex(Request $request)
    {
        $query = \App\Models\PranotaStock::with('creator')->latest();

        $user = auth()->user();
        if ($user && $user->karyawan) {
            $cabang = strtolower(trim($user->karyawan->cabang ?? ''));
            if ($cabang === 'batam') {
                $query->where('lokasi', 'Batam');
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('nomor_pranota', 'like', "%{$search}%")
                ->orWhere('nomor_accurate', 'like', "%{$search}%");
        }

        if ($request->filled('penerima')) {
            $query->where('penerima', 'like', '%'.$request->penerima.'%');
        }

        if ($request->filled('from_date')) {
            $query->whereDate('tanggal_pranota', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('tanggal_pranota', '<=', $request->to_date);
        }

        $items = $query->paginate(20)->withQueryString();

        return view('pranota-stock.index', compact('items'));
    }

    public function pranotaPrint($id)
    {
        $pranota = \App\Models\PranotaStock::with('creator')->findOrFail($id);

        // Hydrate items with fresh data from DB to ensure no empty columns
        if (is_array($pranota->items)) {
            $itemIds = collect($pranota->items)->pluck('id')->filter()->toArray();
            $stockItems = \App\Models\StockAmprahan::with(['usages.kendaraan', 'usages.truck', 'usages.buntut', 'usages.chasisBatam', 'usages.kapal', 'usages.alatBerat', 'masterNamaBarangAmprahan'])
                ->withSum('usages', 'jumlah')
                ->whereIn('id', $itemIds)
                ->get()
                ->keyBy('id');

            $hydratedItems = array_map(function ($it) use ($stockItems) {
                $id = $it['id'] ?? null;
                if ($id && isset($stockItems[$id])) {
                    $item = $stockItems[$id];

                    // Compute Reference from usages
                    $refItems = [];
                    $refType = null;
                    $firstUsage = $item->usages->first();
                    if ($firstUsage) {
                        if ($firstUsage->kapal) {
                            $refItems[] = $firstUsage->kapal->nama_kapal;
                            $refType = 'Kapal';
                        }
                        if ($firstUsage->alatBerat) {
                            $refItems[] = $firstUsage->alatBerat->nama.($firstUsage->alatBerat->warna ? ' - '.$firstUsage->alatBerat->warna : '');
                            if (! $refType) {
                                $refType = 'Alat Berat';
                            }
                        }
                        if ($firstUsage->kendaraan) {
                            $refItems[] = $firstUsage->kendaraan->nomor_polisi;
                            if (! $refType) {
                                $refType = 'Kendaraan';
                            }
                        }
                        if ($firstUsage->truck) {
                            $refItems[] = 'Truck: '.$firstUsage->truck->nomor_polisi;
                            if (! $refType) {
                                $refType = 'Truck';
                            }
                        }
                        if ($firstUsage->chasisBatam) {
                            $refItems[] = 'Buntut: '.$firstUsage->chasisBatam->kode;
                            if (! $refType) {
                                $refType = 'Buntut';
                            }
                        }
                        if ($firstUsage->buntut) {
                            $refItems[] = 'Buntut: '.($firstUsage->buntut->no_kir ?: $firstUsage->buntut->nomor_polisi);
                            if (! $refType) {
                                $refType = 'Buntut';
                            }
                        }
                        if ($firstUsage->kantor) {
                            $refItems[] = $firstUsage->kantor;
                            if (! $refType) {
                                $refType = 'Kantor';
                            }
                        }

                    }
                    $reference = count($refItems) > 0 ? implode(' / ', $refItems) : 'Stock '.($item->lokasi ?? '-');

                    return array_merge($it, [
                        'tanggal' => $item->tanggal_beli ? $item->tanggal_beli->format('Y-m-d') : ($item->created_at ? $item->created_at->format('Y-m-d') : '-'),
                        'type' => $item->type_amprahan ?? '-',
                        'reference' => $reference,
                        'reference_type' => $refType,
                        'jumlah' => (float) $item->jumlah + (float) ($item->usages_sum_jumlah ?? 0),
                        'keterangan' => $item->keterangan ?? '-',
                        'nama_barang' => $item->nama_barang ?? ($item->masterNamaBarangAmprahan->nama_barang ?? ($it['nama_barang'] ?? '-')),
                        'harga' => $item->harga_satuan ?? ($it['harga'] ?? 0),
                        'adjustment' => $item->adjustment ?? ($it['adjustment'] ?? 0),
                        'satuan' => $item->satuan ?? ($it['satuan'] ?? '-'),
                        'lokasi' => $item->lokasi ?? '-',
                    ]);
                }

                return $it;
            }, $pranota->items);

            $pranota->items = $hydratedItems;
        }

        return view('pranota-stock.print', compact('pranota'));
    }

    public function pranotaDestroy($id)
    {
        try {
            $pranota = \App\Models\PranotaStock::findOrFail($id);
            $itemIds = collect($pranota->items ?? [])->pluck('id')->filter()->all();

            DB::transaction(function () use ($pranota, $itemIds) {
                $pranota->delete();
                $this->syncPranotaStatusForStockItems($itemIds);
            });

            return redirect()->route('pranota-stock.index')->with('success', 'Pranota berhasil dihapus');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus pranota: '.$e->getMessage());
        }
    }

    public function pranotaEdit($id)
    {
        $pranota = \App\Models\PranotaStock::findOrFail($id);

        // Hydrate items with fresh data from DB to ensure they are up to date
        if (is_array($pranota->items)) {
            $itemIds = collect($pranota->items)->pluck('id')->filter()->toArray();
            $stockItems = \App\Models\StockAmprahan::with(['masterNamaBarangAmprahan'])
                ->withSum('usages', 'jumlah')
                ->whereIn('id', $itemIds)
                ->get()
                ->keyBy('id');

            $hydratedItems = array_map(function ($it) use ($stockItems) {
                $id = $it['id'] ?? null;
                if ($id && isset($stockItems[$id])) {
                    $item = $stockItems[$id];

                    return array_merge($it, [
                        'nama_barang' => $item->nama_barang ?? ($item->masterNamaBarangAmprahan->nama_barang ?? ($it['nama_barang'] ?? '-')),
                        'jumlah' => (float) $item->jumlah + (float) ($item->usages_sum_jumlah ?? 0),
                        'harga' => $item->harga_satuan ?? ($it['harga'] ?? 0),
                        'adjustment' => $item->adjustment ?? ($it['adjustment'] ?? 0),
                        'satuan' => $item->satuan ?? ($it['satuan'] ?? '-'),
                    ]);
                }

                return $it;
            }, $pranota->items);

            $pranota->items = $hydratedItems;
        }

        $karyawans = \App\Models\Karyawan::orderBy('nama_lengkap')->get();

        $banks = Bank::orderBy('name')->pluck('name')->toArray();

        return view('pranota-stock.edit', compact('pranota', 'karyawans', 'banks'));
    }

    public function pranotaAvailableItems(Request $request, $id)
    {
        $pranota = \App\Models\PranotaStock::findOrFail($id);
        $search = trim((string) $request->query('search', ''));
        $lokasiStock = match (strtolower((string) $pranota->lokasi)) {
            'jakarta' => 'KANTOR AYP JAKARTA',
            'batam' => 'KANTOR AYP BATAM',
            default => $pranota->lokasi,
        };

        $items = \App\Models\StockAmprahan::query()
            ->with('masterNamaBarangAmprahan')
            ->withSum('usages', 'jumlah')
            ->where('lokasi', $lokasiStock)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nama_barang', 'like', '%'.$search.'%')
                        ->orWhere('nomor_bukti', 'like', '%'.$search.'%')
                        ->orWhereHas('masterNamaBarangAmprahan', function ($query) use ($search) {
                            $query->where('nama_barang', 'like', '%'.$search.'%');
                        });
                    if (ctype_digit($search)) {
                        $query->orWhereKey((int) $search);
                    }
                });
            })
            ->orderByDesc('id')
            ->paginate(50);

        $results = $items->getCollection()->map(function ($item) {
            return [
                'id' => $item->id,
                'nama_barang' => $item->nama_barang ?: ($item->masterNamaBarangAmprahan?->nama_barang ?? '-'),
                'kode' => $item->nomor_bukti,
                'harga' => $item->harga_satuan,
                'adjustment' => $item->adjustment,
                'jumlah' => (float) $item->jumlah + (float) ($item->usages_sum_jumlah ?? 0),
                'satuan' => $item->satuan,
                'status_pranota' => $item->status_pranota,
            ];
        });

        return response()->json([
            'items' => $results,
            'total' => $items->total(),
            'current_page' => $items->currentPage(),
            'last_page' => $items->lastPage(),
        ]);
    }

    public function pranotaUpdate(Request $request, $id)
    {
        try {
            $pranota = \App\Models\PranotaStock::findOrFail($id);

            $data = $request->validate([
                'nomor_pranota' => 'required|string|unique:pranota_stocks,nomor_pranota,'.$id,
                'tanggal_pranota' => 'required|date',
                'nomor_accurate' => 'nullable|string',
                'vendor' => 'nullable|string',
                'bank' => 'nullable|string',
                'rekening' => 'nullable|string',
                'penerima' => 'nullable|string',
                'adjustment' => 'nullable|numeric',
                'keterangan' => 'nullable|string',
                'items' => 'required|array|min:1',
                'items.*.id' => 'required|integer|distinct|exists:stock_amprahans,id',
                'refresh_item_ids' => 'sometimes|array',
                'refresh_item_ids.*' => 'integer|distinct|exists:stock_amprahans,id',
            ]);

            // Track old items to revert status if removed
            $oldItems = collect($pranota->items ?? [])->keyBy('id');
            $oldItemIds = $oldItems->keys()->map(fn ($itemId) => (int) $itemId)->all();
            $newItemIds = collect($data['items'])->pluck('id')->map(fn ($itemId) => (int) $itemId)->all();
            $refreshItemIds = array_values(array_intersect(
                array_map('intval', $data['refresh_item_ids'] ?? []),
                $newItemIds
            ));

            $removedIds = array_diff($oldItemIds, $newItemIds);
            $addedIds = array_diff($newItemIds, $oldItemIds);
            $stockIdsToLoad = array_values(array_unique(array_merge($addedIds, $refreshItemIds)));

            DB::beginTransaction();

            $newStockItems = \App\Models\StockAmprahan::with('masterNamaBarangAmprahan')
                ->withSum('usages', 'jumlah')
                ->whereIn('id', $stockIdsToLoad)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $lokasiStock = match (strtolower((string) $pranota->lokasi)) {
                'jakarta' => 'KANTOR AYP JAKARTA',
                'batam' => 'KANTOR AYP BATAM',
                default => $pranota->lokasi,
            };
            foreach ($stockIdsToLoad as $stockId) {
                $stock = $newStockItems->get($stockId);
                if (! $stock || $stock->lokasi !== $lokasiStock) {
                    throw new \RuntimeException("Barang #{$stockId} tidak ditemukan di lokasi pranota ini.");
                }
            }

            $updatedItems = collect($newItemIds)->map(function ($itemId) use ($oldItems, $newStockItems, $refreshItemIds) {
                if ($oldItems->has($itemId) && ! in_array($itemId, $refreshItemIds, true)) {
                    return $oldItems->get($itemId);
                }

                $stock = $newStockItems->get($itemId);

                return [
                    'id' => $stock->id,
                    'nama_barang' => $stock->nama_barang ?: ($stock->masterNamaBarangAmprahan?->nama_barang ?? '-'),
                    'kode' => $stock->nomor_bukti,
                    'harga' => $stock->harga_satuan,
                    'adjustment' => $stock->adjustment,
                    'jumlah' => (float) $stock->jumlah + (float) ($stock->usages_sum_jumlah ?? 0),
                    'satuan' => $stock->satuan,
                    'tanggal' => $stock->tanggal_beli?->format('Y-m-d'),
                    'type' => $stock->type_amprahan,
                    'keterangan' => $stock->keterangan,
                ];
            })->all();

            $pranota->update([
                'nomor_pranota' => $data['nomor_pranota'],
                'tanggal_pranota' => $data['tanggal_pranota'],
                'nomor_accurate' => $data['nomor_accurate'],
                'vendor' => $data['vendor'],
                'bank' => $data['bank'],
                'rekening' => $data['rekening'],
                'penerima' => $data['penerima'],
                'adjustment' => $data['adjustment'] ?? 0,
                'keterangan' => $data['keterangan'],
                'items' => $updatedItems,
                'updated_by' => Auth::id(),
            ]);

            // Satu barang dapat tercatat di beberapa pranota; periksa referensi lain.
            $this->syncPranotaStatusForStockItems($removedIds);

            // Ensure status for current items is 'Sudah'
            if (! empty($newItemIds)) {
                \App\Models\StockAmprahan::whereIn('id', $newItemIds)->update(['status_pranota' => 'Sudah']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Berhasil memperbarui pranota',
                'redirect' => route('pranota-stock.index'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui pranota: '.$e->getMessage(),
            ], 500);
        }
    }

    private function syncPranotaStatusForStockItems(array $itemIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $itemIds)));
        if ($ids === []) {
            return;
        }

        $wanted = array_fill_keys($ids, true);
        $assigned = [];
        // ID di JSON lama ada yang berupa string dan ada yang berupa angka.
        foreach (\App\Models\PranotaStock::select('items')->cursor() as $pranota) {
            foreach ($pranota->items ?? [] as $item) {
                $itemId = (int) ($item['id'] ?? 0);
                if (isset($wanted[$itemId])) {
                    $assigned[$itemId] = true;
                }
            }
            if (count($assigned) === count($ids)) {
                break;
            }
        }

        foreach ($ids as $itemId) {
            \App\Models\StockAmprahan::whereKey($itemId)
                ->update(['status_pranota' => isset($assigned[$itemId]) ? 'Sudah' : 'Belum']);
        }
    }

    public function pranotaSync($id)
    {
        try {
            $pranota = \App\Models\PranotaStock::findOrFail($id);

            if (! is_array($pranota->items)) {
                return redirect()->back()->with('error', 'Item pranota tidak valid');
            }

            $itemIds = collect($pranota->items)->pluck('id')->filter()->toArray();
            $stockItems = \App\Models\StockAmprahan::with(['masterNamaBarangAmprahan', 'usages'])
                ->whereIn('id', $itemIds)
                ->get()
                ->keyBy('id');

            $updatedItems = array_map(function ($it) use ($stockItems) {
                $id = $it['id'] ?? null;
                if ($id && isset($stockItems[$id])) {
                    $item = $stockItems[$id];

                    // We sync basic info that might have changed
                    // Note: 'jumlah' is tricky because StockAmprahan->jumlah is 'sisa stock'
                    // but many pranotas are made for the TOTAL purchase.
                    // If this item has direct usages, we should probably add them back to get the 'pembelian' amount
                    $totalPurchase = $item->jumlah + $item->usages->sum('jumlah');

                    return array_merge($it, [
                        'nama_barang' => $item->nama_barang ?? ($item->masterNamaBarangAmprahan->nama_barang ?? ($it['nama_barang'] ?? '-')),
                        'harga' => $item->harga_satuan ?? ($it['harga'] ?? 0),
                        'adjustment' => $item->adjustment ?? ($it['adjustment'] ?? 0),
                        'satuan' => $item->satuan ?? ($it['satuan'] ?? '-'),
                        'jumlah' => $totalPurchase, // Sync total purchase quantity
                    ]);
                }

                return $it;
            }, $pranota->items);

            $pranota->update([
                'items' => $updatedItems,
                'updated_by' => Auth::id(),
            ]);

            return redirect()->route('pranota-stock.index')->with('success', 'Data pranota berhasil diperbarui sesuai data stock terbaru.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal memperbarui data: '.$e->getMessage());
        }
    }

    public function valuasiPrint(Request $request)
    {
        $request->validate([
            'gunakan_nominal' => 'required|boolean',
            'lokasi' => 'required|in:jakarta,batam',
            'type_barang_id' => 'required|array|min:1',
            'type_barang_id.*' => 'required|integer|exists:master_nama_barang_amprahans,id',
            'from_date' => 'required|date',
            'to_date' => 'required|date',
        ]);

        $typeBarangIds = $request->type_barang_id;
        $masterItem = (object) [
            'id' => '-',
            'nama_barang' => \App\Models\MasterNamaBarangAmprahan::whereIn('id', $typeBarangIds)->pluck('nama_barang')->implode(', '),
        ];
        $fromDate = \Carbon\Carbon::parse($request->from_date)->startOfDay();
        $toDate = \Carbon\Carbon::parse($request->to_date)->endOfDay();

        // Saldo Awal (sebelum from_date)
        // Masuk sebelum from_date
        $masukSebelumQuery = \App\Models\StockAmprahan::whereIn('master_nama_barang_amprahan_id', $typeBarangIds)
            ->where(function ($q) use ($fromDate) {
                $q->whereDate('tanggal_beli', '<', $fromDate)
                    ->orWhere(function ($sq) use ($fromDate) {
                        $sq->whereNull('tanggal_beli')->whereDate('created_at', '<', $fromDate);
                    });
            });

        // Filter based on Karyawan Cabang (Branch)
        $user = Auth::user();
        if ($user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM') {
                $masukSebelumQuery->where('lokasi', 'like', '%BATAM%');
            }
        }

        $masukSebelum = $masukSebelumQuery->where('lokasi', 'like', '%'.strtoupper($request->lokasi).'%')->get();
        $qtyMasukSebelum = 0;
        $nilaiMasukSebelum = 0;

        foreach ($masukSebelum as $masuk) {
            // Karena jumlah di db adalah sisa, kita perlu menghitung total awal (sisa + total_usage)
            $totalUsage = $masuk->usages()->sum('jumlah');
            $initialStock = $masuk->jumlah + $totalUsage;
            $qtyMasukSebelum += $initialStock;
            $nilaiMasukSebelum += ($initialStock * ($masuk->harga_satuan ?? 0));
        }

        // Keluar sebelum from_date
        $keluarSebelumQuery = \App\Models\StockAmprahanUsage::whereHas('stockAmprahan', function ($q) use ($typeBarangIds) {
            $q->whereIn('master_nama_barang_amprahan_id', $typeBarangIds);
        })
            ->whereDate('tanggal_pengambilan', '<', $fromDate);

        if ($user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM') {
                $keluarSebelumQuery->whereHas('stockAmprahan', function ($q) {
                    $q->where('lokasi', 'like', '%BATAM%');
                });
            }
        }

        $keluarSebelum = $keluarSebelumQuery->whereHas('stockAmprahan', fn ($q) => $q->where('lokasi', 'like', '%'.strtoupper($request->lokasi).'%'))->with('stockAmprahan')->get();
        $qtyKeluarSebelum = 0;
        $nilaiKeluarSebelum = 0;

        foreach ($keluarSebelum as $keluar) {
            $qtyKeluarSebelum += $keluar->jumlah;
            $nilaiKeluarSebelum += ($keluar->jumlah * ($keluar->stockAmprahan->harga_satuan ?? 0));
        }

        $saldoAwalQty = $qtyMasukSebelum - $qtyKeluarSebelum;
        $saldoAwalNilai = $nilaiMasukSebelum - $nilaiKeluarSebelum;

        // Transaksi dalam periode
        $additionsQuery = \App\Models\StockAmprahan::whereIn('master_nama_barang_amprahan_id', $typeBarangIds)
            ->where(function ($q) use ($fromDate, $toDate) {
                $q->where(function ($qq) use ($fromDate, $toDate) {
                    $qq->whereNotNull('tanggal_beli')->whereBetween('tanggal_beli', [$fromDate, $toDate]);
                })->orWhere(function ($sq) use ($fromDate, $toDate) {
                    $sq->whereNull('tanggal_beli')->whereBetween('created_at', [$fromDate, $toDate]);
                });
            });

        if ($user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM') {
                $additionsQuery->where('lokasi', 'like', '%BATAM%');
            }
        }

        $additions = $additionsQuery->where('lokasi', 'like', '%'.strtoupper($request->lokasi).'%')->get()->map(function ($item) {
            $totalUsage = $item->usages()->sum('jumlah');
            $initialStock = $item->jumlah + $totalUsage;

            return (object) [
                'tanggal' => $item->tanggal_beli ? $item->tanggal_beli->format('d M Y') : $item->created_at->format('d M Y'),
                'tanggal_raw' => $item->tanggal_beli ?? $item->created_at,
                'tipe' => $item->type_amprahan ?? 'Penerimaan Barang',
                'nama_barang' => $item->nama_barang ?? ($item->masterNamaBarangAmprahan->nama_barang ?? '-'),
                'gudang' => $item->gudang ?: (! in_array($item->lokasi, ['KANTOR AYP BATAM', 'KANTOR AYP JAKARTA'], true) ? ($item->lokasi ?: '-') : '-'),
                'no_faktur' => $item->nomor_bukti ?? '-',
                'referensi' => $item->vendorAmprahan->nama_toko ?? '-',
                'kts_masuk' => $initialStock,
                'nilai_masuk' => ($initialStock * ($item->harga_satuan ?? 0)) + ($item->adjustment ?? 0),
                'kts_keluar' => 0,
                'nilai_keluar' => 0,
            ];
        });

        $usagesQuery = \App\Models\StockAmprahanUsage::with('stockAmprahan')
            ->whereHas('stockAmprahan', function ($q) use ($typeBarangIds) {
                $q->whereIn('master_nama_barang_amprahan_id', $typeBarangIds);
            })
            ->whereBetween('tanggal_pengambilan', [$fromDate, $toDate]);

        if ($user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM') {
                $usagesQuery->whereHas('stockAmprahan', function ($q) {
                    $q->where('lokasi', 'like', '%BATAM%');
                });
            }
        }

        $usages = $usagesQuery->whereHas('stockAmprahan', fn ($q) => $q->where('lokasi', 'like', '%'.strtoupper($request->lokasi).'%'))->get()->map(function ($usage) {
            $noFaktur = '-';
            if ($usage->kendaraan) {
                $noFaktur = $usage->kendaraan->nomor_polisi;
            } elseif ($usage->kapal) {
                $noFaktur = $usage->kapal->nama_kapal;
            } elseif ($usage->alatBerat) {
                $noFaktur = $usage->alatBerat->nama;
            } elseif ($usage->kantor) {
                $noFaktur = $usage->kantor;
            }

            return (object) [
                'tanggal' => \Carbon\Carbon::parse($usage->tanggal_pengambilan)->format('d M Y'),
                'tanggal_raw' => $usage->tanggal_pengambilan,
                'tipe' => 'Pemakaian Bahan Baku',
                'nama_barang' => $usage->stockAmprahan->nama_barang ?? ($usage->stockAmprahan->masterNamaBarangAmprahan->nama_barang ?? '-'),
                'gudang' => $usage->stockAmprahan->gudang ?: (! in_array($usage->stockAmprahan->lokasi, ['KANTOR AYP BATAM', 'KANTOR AYP JAKARTA'], true) ? ($usage->stockAmprahan->lokasi ?: '-') : '-'),
                'no_faktur' => '-',
                'referensi' => $noFaktur,
                'kts_masuk' => 0,
                'nilai_masuk' => 0,
                'kts_keluar' => $usage->jumlah,
                'nilai_keluar' => ($usage->jumlah * ($usage->stockAmprahan->harga_satuan ?? 0)) + ($usage->adjustment_nilai_keluar ?? 0),
            ];
        });

        $transaksi = $additions->concat($usages)->sort(function ($a, $b) {
            $timeA = \Carbon\Carbon::parse($a->tanggal_raw)->timestamp;
            $timeB = \Carbon\Carbon::parse($b->tanggal_raw)->timestamp;

            if ($timeA == $timeB) {
                // Jika waktu sama, dahulukan barang masuk
                $aIsMasuk = $a->kts_masuk > 0 ? 1 : 0;
                $bIsMasuk = $b->kts_masuk > 0 ? 1 : 0;

                return $bIsMasuk <=> $aIsMasuk;
            }

            return $timeA <=> $timeB;
        })->values();

        // Calculate running balance
        $runningQty = $saldoAwalQty;
        $runningNilai = $saldoAwalNilai;

        foreach ($transaksi as $trx) {
            $runningQty += $trx->kts_masuk - $trx->kts_keluar;
            $runningNilai += $trx->nilai_masuk - $trx->nilai_keluar;

            $trx->kuantitas = $runningQty;
            $trx->nilai_akhir = $runningNilai;
        }

        return view('stock-amprahan.valuasi-print', [
            'masterItem' => $masterItem,
            'cabang' => 'KANTOR AYP '.strtoupper($request->lokasi),
            'gunakanNominal' => $request->boolean('gunakan_nominal'),
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'saldoAwalQty' => $saldoAwalQty,
            'saldoAwalNilai' => $saldoAwalNilai,
            'transaksi' => $transaksi,
        ]);
    }

    public function valuasiExcel(Request $request)
    {
        $request->validate([
            'gunakan_nominal' => 'required|boolean',
            'lokasi' => 'required|in:jakarta,batam',
            'type_barang_id' => 'required|array|min:1',
            'type_barang_id.*' => 'required|integer|exists:master_nama_barang_amprahans,id',
            'from_date' => 'required|date',
            'to_date' => 'required|date',
        ]);

        $typeBarangIds = $request->type_barang_id;
        $masterItem = (object) [
            'id' => '-',
            'nama_barang' => \App\Models\MasterNamaBarangAmprahan::whereIn('id', $typeBarangIds)->pluck('nama_barang')->implode(', '),
        ];
        $fromDate = \Carbon\Carbon::parse($request->from_date)->startOfDay();
        $toDate = \Carbon\Carbon::parse($request->to_date)->endOfDay();

        // Saldo Awal (sebelum from_date)
        // Masuk sebelum from_date
        $masukSebelumQuery = \App\Models\StockAmprahan::whereIn('master_nama_barang_amprahan_id', $typeBarangIds)
            ->where(function ($q) use ($fromDate) {
                $q->whereDate('tanggal_beli', '<', $fromDate)
                    ->orWhere(function ($sq) use ($fromDate) {
                        $sq->whereNull('tanggal_beli')->whereDate('created_at', '<', $fromDate);
                    });
            });

        // Filter based on Karyawan Cabang (Branch)
        $user = Auth::user();
        if ($user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM') {
                $masukSebelumQuery->where('lokasi', 'like', '%BATAM%');
            }
        }

        $masukSebelum = $masukSebelumQuery->where('lokasi', 'like', '%'.strtoupper($request->lokasi).'%')->get();
        $qtyMasukSebelum = 0;
        $nilaiMasukSebelum = 0;

        foreach ($masukSebelum as $masuk) {
            $totalUsage = $masuk->usages()->sum('jumlah');
            $initialStock = $masuk->jumlah + $totalUsage;
            $qtyMasukSebelum += $initialStock;
            $nilaiMasukSebelum += ($initialStock * ($masuk->harga_satuan ?? 0));
        }

        // Keluar sebelum from_date
        $keluarSebelumQuery = \App\Models\StockAmprahanUsage::whereHas('stockAmprahan', function ($q) use ($typeBarangIds) {
            $q->whereIn('master_nama_barang_amprahan_id', $typeBarangIds);
        })
            ->whereDate('tanggal_pengambilan', '<', $fromDate);

        if ($user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM') {
                $keluarSebelumQuery->whereHas('stockAmprahan', function ($q) {
                    $q->where('lokasi', 'like', '%BATAM%');
                });
            }
        }

        $keluarSebelum = $keluarSebelumQuery->whereHas('stockAmprahan', fn ($q) => $q->where('lokasi', 'like', '%'.strtoupper($request->lokasi).'%'))->with('stockAmprahan')->get();
        $qtyKeluarSebelum = 0;
        $nilaiKeluarSebelum = 0;

        foreach ($keluarSebelum as $keluar) {
            $qtyKeluarSebelum += $keluar->jumlah;
            $nilaiKeluarSebelum += ($keluar->jumlah * ($keluar->stockAmprahan->harga_satuan ?? 0));
        }

        $saldoAwalQty = $qtyMasukSebelum - $qtyKeluarSebelum;
        $saldoAwalNilai = $nilaiMasukSebelum - $nilaiKeluarSebelum;

        // Transaksi dalam periode
        $additionsQuery = \App\Models\StockAmprahan::whereIn('master_nama_barang_amprahan_id', $typeBarangIds)
            ->where(function ($q) use ($fromDate, $toDate) {
                $q->where(function ($qq) use ($fromDate, $toDate) {
                    $qq->whereNotNull('tanggal_beli')->whereBetween('tanggal_beli', [$fromDate, $toDate]);
                })->orWhere(function ($sq) use ($fromDate, $toDate) {
                    $sq->whereNull('tanggal_beli')->whereBetween('created_at', [$fromDate, $toDate]);
                });
            });

        if ($user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM') {
                $additionsQuery->where('lokasi', 'like', '%BATAM%');
            }
        }

        $additions = $additionsQuery->where('lokasi', 'like', '%'.strtoupper($request->lokasi).'%')->get()->map(function ($item) {
            $totalUsage = $item->usages()->sum('jumlah');
            $initialStock = $item->jumlah + $totalUsage;

            return (object) [
                'tanggal' => $item->tanggal_beli ? $item->tanggal_beli->format('d M Y') : $item->created_at->format('d M Y'),
                'tanggal_raw' => $item->tanggal_beli ?? $item->created_at,
                'tipe' => $item->type_amprahan ?? 'Penerimaan Barang',
                'nama_barang' => $item->nama_barang ?? ($item->masterNamaBarangAmprahan->nama_barang ?? '-'),
                'no_faktur' => $item->nomor_bukti ?? '-',
                'referensi' => $item->vendorAmprahan->nama_toko ?? '-',
                'kts_masuk' => $initialStock,
                'nilai_masuk' => ($initialStock * ($item->harga_satuan ?? 0)) + ($item->adjustment ?? 0),
                'kts_keluar' => 0,
                'nilai_keluar' => 0,
            ];
        });

        $usagesQuery = \App\Models\StockAmprahanUsage::with('stockAmprahan')
            ->whereHas('stockAmprahan', function ($q) use ($typeBarangIds) {
                $q->whereIn('master_nama_barang_amprahan_id', $typeBarangIds);
            })
            ->whereBetween('tanggal_pengambilan', [$fromDate, $toDate]);

        if ($user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM') {
                $usagesQuery->whereHas('stockAmprahan', function ($q) {
                    $q->where('lokasi', 'like', '%BATAM%');
                });
            }
        }

        $usages = $usagesQuery->whereHas('stockAmprahan', fn ($q) => $q->where('lokasi', 'like', '%'.strtoupper($request->lokasi).'%'))->get()->map(function ($usage) {
            $noFaktur = '-';
            if ($usage->kendaraan) {
                $noFaktur = $usage->kendaraan->nomor_polisi;
            } elseif ($usage->kapal) {
                $noFaktur = $usage->kapal->nama_kapal;
            } elseif ($usage->alatBerat) {
                $noFaktur = $usage->alatBerat->nama;
            } elseif ($usage->kantor) {
                $noFaktur = $usage->kantor;
            }

            return (object) [
                'tanggal' => \Carbon\Carbon::parse($usage->tanggal_pengambilan)->format('d M Y'),
                'tanggal_raw' => $usage->tanggal_pengambilan,
                'tipe' => 'Pemakaian Bahan Baku',
                'nama_barang' => $usage->stockAmprahan->nama_barang ?? ($usage->stockAmprahan->masterNamaBarangAmprahan->nama_barang ?? '-'),
                'no_faktur' => '-',
                'referensi' => $noFaktur,
                'kts_masuk' => 0,
                'nilai_masuk' => 0,
                'kts_keluar' => $usage->jumlah,
                'nilai_keluar' => ($usage->jumlah * ($usage->stockAmprahan->harga_satuan ?? 0)) + ($usage->adjustment_nilai_keluar ?? 0),
            ];
        });

        $transaksi = $additions->concat($usages)->sort(function ($a, $b) {
            $timeA = \Carbon\Carbon::parse($a->tanggal_raw)->timestamp;
            $timeB = \Carbon\Carbon::parse($b->tanggal_raw)->timestamp;

            if ($timeA == $timeB) {
                $aIsMasuk = $a->kts_masuk > 0 ? 1 : 0;
                $bIsMasuk = $b->kts_masuk > 0 ? 1 : 0;

                return $bIsMasuk <=> $aIsMasuk;
            }

            return $timeA <=> $timeB;
        })->values();

        $runningQty = $saldoAwalQty;
        $runningNilai = $saldoAwalNilai;

        foreach ($transaksi as $trx) {
            $runningQty += $trx->kts_masuk - $trx->kts_keluar;
            $runningNilai += $trx->nilai_masuk - $trx->nilai_keluar;

            $trx->kuantitas = $runningQty;
            $trx->nilai_akhir = $runningNilai;
        }

        $data = [
            'masterItem' => $masterItem,
            'gunakanNominal' => $request->boolean('gunakan_nominal'),
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'saldoAwalQty' => $saldoAwalQty,
            'saldoAwalNilai' => $saldoAwalNilai,
            'transaksi' => $transaksi,
        ];

        $fileName = 'Valuasi_Persediaan_'.str_replace(' ', '_', $masterItem->nama_barang).'_'.date('Ymd_His').'.xlsx';

        return Excel::download(new \App\Exports\ValuasiPersediaanExport($data), $fileName);
    }

    public function valuasiPemakaianPrint(Request $request)
    {
        $request->validate([
            'kategori_pemakai' => 'required|in:penerima,kendaraan,alat_berat,kapal,kantor',
            'from_date' => 'required|date',
            'to_date' => 'required|date',
            'penerima_id' => 'required_if:kategori_pemakai,penerima|nullable|exists:karyawans,id',
            'kendaraan_id' => 'required_if:kategori_pemakai,kendaraan|nullable|exists:mobils,id',
            'alat_berat_id' => 'required_if:kategori_pemakai,alat_berat|nullable|exists:alat_berats,id',
            'kapal_id' => 'required_if:kategori_pemakai,kapal|nullable|exists:master_kapals,id',
            'kantor' => 'required_if:kategori_pemakai,kantor|nullable|string',
        ]);

        $fromDate = \Carbon\Carbon::parse($request->from_date)->startOfDay();
        $toDate = \Carbon\Carbon::parse($request->to_date)->endOfDay();
        $kategori = $request->kategori_pemakai;
        $pemakaiName = '';

        $query = \App\Models\StockAmprahanUsage::with(['stockAmprahan.masterNamaBarangAmprahan', 'stockAmprahan.vendorAmprahan', 'penerima', 'kendaraan', 'truck', 'buntut', 'kapal', 'alatBerat'])
            ->whereBetween('tanggal_pengambilan', [$fromDate, $toDate]);

        // Filter by pemakai
        if ($kategori === 'penerima') {
            $penerima = \App\Models\Karyawan::findOrFail($request->penerima_id);
            $pemakaiName = $penerima->nama_lengkap;
            $query->where('penerima_id', $request->penerima_id);
        } elseif ($kategori === 'kendaraan') {
            $mobil = \App\Models\Mobil::findOrFail($request->kendaraan_id);
            $pemakaiName = $mobil->nomor_polisi.($mobil->merek ? ' - '.$mobil->merek : '');
            $query->where(function ($q) use ($request) {
                $q->where('kendaraan_id', $request->kendaraan_id)
                    ->orWhere('truck_id', $request->kendaraan_id)
                    ->orWhere('buntut_id', $request->kendaraan_id);
            });
        } elseif ($kategori === 'alat_berat') {
            $alat = \App\Models\AlatBerat::findOrFail($request->alat_berat_id);
            $pemakaiName = $alat->kode_alat.' - '.$alat->nama;
            $query->where('alat_berat_id', $request->alat_berat_id);
        } elseif ($kategori === 'kapal') {
            $kapal = \App\Models\MasterKapal::findOrFail($request->kapal_id);
            $pemakaiName = $kapal->nama_kapal;
            $query->where('kapal_id', $request->kapal_id);
        } elseif ($kategori === 'kantor') {
            $pemakaiName = $request->kantor;
            $query->where('kantor', $request->kantor);
        }

        // Filter based on Karyawan Cabang (Branch)
        $user = Auth::user();
        if ($user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM') {
                $query->whereHas('stockAmprahan', function ($q) {
                    $q->where('lokasi', 'like', '%BATAM%');
                });
            }
        }

        $usages = $query->orderBy('tanggal_pengambilan', 'asc')->get();

        return view('stock-amprahan.valuasi-pemakaian-print', [
            'kategori' => ucfirst($kategori === 'penerima' ? 'Karyawan / Penerima' : ($kategori === 'kendaraan' ? 'Kendaraan / Truck' : str_replace('_', ' ', $kategori))),
            'pemakaiName' => $pemakaiName,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'usages' => $usages,
        ]);
    }

    public function valuasiPemakaianExcel(Request $request)
    {
        $request->validate([
            'kategori_pemakai' => 'required|in:penerima,kendaraan,alat_berat,kapal,kantor',
            'from_date' => 'required|date',
            'to_date' => 'required|date',
            'penerima_id' => 'required_if:kategori_pemakai,penerima|nullable|exists:karyawans,id',
            'kendaraan_id' => 'required_if:kategori_pemakai,kendaraan|nullable|exists:mobils,id',
            'alat_berat_id' => 'required_if:kategori_pemakai,alat_berat|nullable|exists:alat_berats,id',
            'kapal_id' => 'required_if:kategori_pemakai,kapal|nullable|exists:master_kapals,id',
            'kantor' => 'required_if:kategori_pemakai,kantor|nullable|string',
        ]);

        $fromDate = \Carbon\Carbon::parse($request->from_date)->startOfDay();
        $toDate = \Carbon\Carbon::parse($request->to_date)->endOfDay();
        $kategori = $request->kategori_pemakai;
        $pemakaiName = '';

        $query = \App\Models\StockAmprahanUsage::with(['stockAmprahan.masterNamaBarangAmprahan', 'stockAmprahan.vendorAmprahan', 'penerima', 'kendaraan', 'truck', 'buntut', 'kapal', 'alatBerat'])
            ->whereBetween('tanggal_pengambilan', [$fromDate, $toDate]);

        // Filter by pemakai
        if ($kategori === 'penerima') {
            $penerima = \App\Models\Karyawan::findOrFail($request->penerima_id);
            $pemakaiName = $penerima->nama_lengkap;
            $query->where('penerima_id', $request->penerima_id);
        } elseif ($kategori === 'kendaraan') {
            $mobil = \App\Models\Mobil::findOrFail($request->kendaraan_id);
            $pemakaiName = $mobil->nomor_polisi.($mobil->merek ? ' - '.$mobil->merek : '');
            $query->where(function ($q) use ($request) {
                $q->where('kendaraan_id', $request->kendaraan_id)
                    ->orWhere('truck_id', $request->kendaraan_id)
                    ->orWhere('buntut_id', $request->kendaraan_id);
            });
        } elseif ($kategori === 'alat_berat') {
            $alat = \App\Models\AlatBerat::findOrFail($request->alat_berat_id);
            $pemakaiName = $alat->kode_alat.' - '.$alat->nama;
            $query->where('alat_berat_id', $request->alat_berat_id);
        } elseif ($kategori === 'kapal') {
            $kapal = \App\Models\MasterKapal::findOrFail($request->kapal_id);
            $pemakaiName = $kapal->nama_kapal;
            $query->where('kapal_id', $request->kapal_id);
        } elseif ($kategori === 'kantor') {
            $pemakaiName = $request->kantor;
            $query->where('kantor', $request->kantor);
        }

        // Filter based on Karyawan Cabang (Branch)
        $user = Auth::user();
        if ($user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM') {
                $query->whereHas('stockAmprahan', function ($q) {
                    $q->where('lokasi', 'like', '%BATAM%');
                });
            }
        }

        $usages = $query->orderBy('tanggal_pengambilan', 'asc')->get();

        $data = [
            'kategori' => ucfirst($kategori === 'penerima' ? 'Karyawan / Penerima' : ($kategori === 'kendaraan' ? 'Kendaraan / Truck' : str_replace('_', ' ', $kategori))),
            'pemakaiName' => $pemakaiName,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'usages' => $usages,
        ];

        $fileName = 'Valuasi_Pemakaian_'.str_replace(' ', '_', $pemakaiName).'_'.date('Ymd_His').'.xlsx';

        return Excel::download(new \App\Exports\ValuasiPemakaianExport($data), $fileName);
    }

    public function valuasiPembelianPrint(Request $request)
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date',
            'lokasi' => 'nullable|string',
            'master_nama_barang_amprahan_id' => 'nullable|integer|exists:master_nama_barang_amprahans,id',
        ]);

        $fromDate = \Carbon\Carbon::parse($request->from_date)->startOfDay();
        $toDate = \Carbon\Carbon::parse($request->to_date)->endOfDay();
        $lokasi = $request->lokasi;
        $lokasiName = 'Semua Lokasi';

        // Valuasi pembelian mengikuti tanggal pranota. Item pranota disimpan
        // sebagai JSON, sehingga ID stock perlu dikumpulkan terlebih dahulu.
        $pranotas = \App\Models\PranotaStock::select('id', 'nomor_pranota', 'tanggal_pranota', 'items')
            ->whereDate('tanggal_pranota', '>=', $fromDate->toDateString())
            ->whereDate('tanggal_pranota', '<=', $toDate->toDateString())
            ->orderBy('id')
            ->get();

        $purchaseIds = $pranotas
            ->flatMap(fn ($pranota) => collect($pranota->items ?? [])->pluck('id'))
            ->filter()
            ->unique()
            ->values();

        $query = \App\Models\StockAmprahan::with(['masterNamaBarangAmprahan', 'vendorAmprahan', 'usages'])
            ->whereIn('id', $purchaseIds);

        $masterTypeName = 'Semua Master/Type';
        if ($request->filled('master_nama_barang_amprahan_id')) {
            $query->where('master_nama_barang_amprahan_id', $request->master_nama_barang_amprahan_id);
            $masterTypeName = MasterNamaBarangAmprahan::findOrFail($request->master_nama_barang_amprahan_id)->nama_barang;
        }

        if ($lokasi) {
            $lokasiName = $lokasi;
            if ($lokasi === 'LAINNYA') {
                $query->where(function ($q) {
                    $q->whereNotIn('lokasi', ['KANTOR AYP JAKARTA', 'KANTOR AYP BATAM'])
                        ->orWhereNull('lokasi');
                });
            } else {
                $query->where('lokasi', $lokasi);
            }
        }

        // Filter based on Karyawan Cabang (Branch)
        $user = Auth::user();
        if ($user && $user->karyawan && ! empty($user->karyawan->cabang) && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
            $cabang = strtoupper($user->karyawan->cabang);
            if ($cabang === 'BATAM') {
                $query->where('lokasi', 'like', '%BATAM%');
            }
        }

        $purchases = $query->orderBy('tanggal_beli', 'asc')->orderBy('created_at', 'asc')->get();

        $pranotaNumbersByStockId = [];
        $pranotaDatesByStockId = [];
        if ($purchases->isNotEmpty()) {
            $purchaseIds = array_fill_keys($purchases->modelKeys(), true);

            // Stock references are stored in the pranota's JSON items.
            foreach ($pranotas as $pranota) {
                foreach ($pranota->items ?? [] as $item) {
                    $stockId = $item['id'] ?? null;
                    if ($stockId && isset($purchaseIds[$stockId])) {
                        $pranotaNumbersByStockId[$stockId][$pranota->id] = $pranota->nomor_pranota;
                        $pranotaDatesByStockId[$stockId][$pranota->id] = $pranota->tanggal_pranota;
                    }
                }
            }
        }

        return view('stock-amprahan.valuasi-pembelian-print', [
            'lokasiName' => $lokasiName,
            'masterTypeName' => $masterTypeName,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'purchases' => $purchases,
            'pranotaNumbersByStockId' => $pranotaNumbersByStockId,
            'pranotaDatesByStockId' => $pranotaDatesByStockId,
        ]);
    }
}

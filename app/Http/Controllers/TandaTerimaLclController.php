<?php

namespace App\Http\Controllers;

use App\Models\Gudang;
use App\Models\HistoryKontainer;
use App\Models\Karyawan;
use App\Models\Kontainer;
use App\Models\MasterPengirimPenerima;
use App\Models\MasterTujuanKirim;
use App\Models\Penerima;
use App\Models\Pengirim;
use App\Models\Prospek;
use App\Models\RincianKontainerPelindo;
use App\Models\StockKontainer;
use App\Models\TandaTerimaLcl;
use App\Models\TandaTerimaLclItem;
use App\Models\TandaTerimaLclKontainerPivot;
use App\Models\Term;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class TandaTerimaLclController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Redirect to main index with LCL filter
        return redirect()->route('tanda-terima-tanpa-surat-jalan.index', ['tipe' => 'lcl']);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $terms = Term::all();
        $masterTujuanKirims = MasterTujuanKirim::all();
        $penerimas = Penerima::where('status', 'active')->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'type' => 'penerima',
                'nama' => $item->nama_penerima,
                'alamat' => $item->alamat,
                'pic' => $item->pic,
                'telepon' => $item->telepon,
            ];
        });
        $pengirims = Pengirim::where('status', 'active')->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'type' => 'pengirim',
                'nama' => $item->nama_pengirim,
                'alamat' => $item->alamat,
                'pic' => $item->pic,
                'telepon' => $item->telepon,
            ];
        });
        $masters = MasterPengirimPenerima::where('status', 'active')->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'type' => 'master',
                'nama' => $item->nama,
                'alamat' => $item->alamat,
                'pic' => $item->pic,
                'telepon' => $item->telepon,
            ];
        });
        $masterPengirimPenerima = $penerimas->concat($pengirims)->concat($masters)->unique('nama')->sortBy('nama')->values()->map(function ($item) {
            return (object) $item;
        });
        // Ambil karyawan yang memiliki divisi 'supir'
        $supirs = Karyawan::where('divisi', 'supir')
            ->select('nama_lengkap as nama_supir', 'plat as no_plat')
            ->get();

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
            'masterTujuanKirims',
            'masterPengirimPenerima',
            'supirs',
            'containerOptions'
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nomor_tanda_terima' => 'nullable|string|max:255|unique:tanda_terimas_lcl,nomor_tanda_terima',
            'tanggal_tanda_terima' => 'required|date',
            'no_surat_jalan_customer' => 'nullable|string|max:255',
            'surat_jalan_pabrik' => 'nullable|string|max:255',
            'tanggal_surat_jalan_pabrik' => 'nullable|date',
            'term_id' => 'required|exists:terms,id',
            'nama_penerima' => 'required|string|max:255',
            'pic_penerima' => 'nullable|string|max:255',
            'telepon_penerima' => 'nullable|string|max:50',
            'alamat_penerima' => 'required|string',
            'notify_party' => 'nullable|string|max:255',
            'alamat_notify_party' => 'nullable|string',
            'nama_pengirim' => 'required|string|max:255',
            'pic_pengirim' => 'nullable|string|max:255',
            'telepon_pengirim' => 'nullable|string|max:50',
            'alamat_pengirim' => 'required|string',
            'supir' => 'required|string|max:255',
            'no_plat' => 'required|string|max:255',
            'tujuan_pengiriman' => 'required|exists:master_tujuan_kirim,id',
            'nomor_kontainer' => 'nullable|string|max:255',
            'size_kontainer' => 'nullable|in:20ft,40ft,40hc,45ft',
            'nomor_seal' => 'nullable|string|max:255',
            'tipe_kontainer' => 'nullable|in:HC,STD,RF,OT,FR,Dry Container',
            'gambar_surat_jalan.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
            'nama_barang' => 'nullable|array',
            'nama_barang.*' => 'nullable|string',
            'jumlah' => 'nullable|array',
            'jumlah.*' => 'nullable|integer|min:0',
            'satuan' => 'nullable|array',
            'satuan.*' => 'nullable|string|max:50',
            'panjang' => 'nullable|array',
            'panjang.*' => 'nullable|numeric|min:0',
            'lebar' => 'nullable|array',
            'lebar.*' => 'nullable|numeric|min:0',
            'tinggi' => 'nullable|array',
            'tinggi.*' => 'nullable|numeric|min:0',
            'meter_kubik' => 'nullable|array',
            'meter_kubik.*' => 'nullable|numeric|min:0',
            'tonase' => 'nullable|array',
            'tonase.*' => 'nullable|numeric|min:0',
            'ukuran' => 'nullable|array',
            'ukuran.*' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($request) {
            // Handle image uploads
            $gambarPaths = [];
            if ($request->hasFile('gambar_surat_jalan')) {
                foreach ($request->file('gambar_surat_jalan') as $file) {
                    if ($file && $file->isValid()) {
                        $fileName = time().'_'.uniqid().'.'.$file->getClientOriginalExtension();
                        $path = $file->storeAs('tanda-terima-lcl/gambar-surat-jalan', $fileName, 'public');
                        $gambarPaths[] = $path;
                    }
                }
            }

            $ukuranArray = $request->ukuran ?? [];

            // Create main LCL record
            $tandaTerima = TandaTerimaLcl::create([
                'nomor_tanda_terima' => $request->nomor_tanda_terima,
                'is_booking' => $request->has('is_booking') ? true : false,
                'tanggal_tanda_terima' => $request->tanggal_tanda_terima,
                'no_surat_jalan_customer' => $request->no_surat_jalan_customer,
                'surat_jalan_pabrik' => $request->surat_jalan_pabrik,
                'tanggal_surat_jalan_pabrik' => $request->tanggal_surat_jalan_pabrik,
                'term_id' => $request->term_id,
                'ukuran' => isset($ukuranArray[0]) ? $ukuranArray[0] : null,
                'nama_penerima' => $request->nama_penerima,
                'pic_penerima' => $request->pic_penerima,
                'telepon_penerima' => $request->telepon_penerima,
                'alamat_penerima' => $request->alamat_penerima,
                'notify_party' => $request->notify_party,
                'alamat_notify_party' => $request->alamat_notify_party,
                'nama_pengirim' => (function () use ($request) {
                    $pengirimName = $request->nama_pengirim;
                    if ($pengirimName) {
                        $dbPengirim = \App\Models\Pengirim::where('nama_pengirim', $pengirimName)->orWhere('nickname1', $pengirimName)->first();
                        if ($dbPengirim && ! empty($dbPengirim->nickname1)) {
                            return $dbPengirim->nickname1;
                        }
                    }

                    return $pengirimName;
                })(),
                'pic_pengirim' => $request->pic_pengirim,
                'telepon_pengirim' => $request->telepon_pengirim,
                'alamat_pengirim' => $request->alamat_pengirim,
                'gambar_surat_jalan' => ! empty($gambarPaths) ? $gambarPaths : null,
                'supir' => $request->supir,
                'no_plat' => $request->no_plat,
                'tujuan_pengiriman_id' => $request->tujuan_pengiriman,
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);

            // Create dimension items from array fields
            if ($request->has('panjang') || $request->has('ukuran')) {
                $namaBarangArray = $request->nama_barang ?? [];
                $jumlahArray = $request->jumlah ?? [];
                $satuanArray = $request->satuan ?? [];
                $panjangArray = $request->panjang ?? [];
                $lebarArray = $request->lebar ?? [];
                $tinggiArray = $request->tinggi ?? [];
                $tonaseArray = $request->tonase ?? [];

                $count = max(
                    count($panjangArray),
                    count($lebarArray),
                    count($tinggiArray),
                    count($tonaseArray),
                    count($ukuranArray)
                );

                for ($i = 0; $i < $count; $i++) {
                    $panjang = isset($panjangArray[$i]) ? floatval($panjangArray[$i]) : null;
                    $lebar = isset($lebarArray[$i]) ? floatval($lebarArray[$i]) : null;
                    $tinggi = isset($tinggiArray[$i]) ? floatval($tinggiArray[$i]) : null;
                    $tonase = isset($tonaseArray[$i]) ? floatval($tonaseArray[$i]) : null;

                    // Calculate volume if dimensions are provided
                    $volume = null;
                    if ($panjang > 0 && $lebar > 0 && $tinggi > 0) {
                        $volume = $panjang * $lebar * $tinggi;
                    }

                    $namaBarang = isset($namaBarangArray[$i]) ? $namaBarangArray[$i] : null;
                    $jumlah = isset($jumlahArray[$i]) ? intval($jumlahArray[$i]) : null;
                    $satuan = isset($satuanArray[$i]) ? $satuanArray[$i] : null;
                    $ukuran = isset($ukuranArray[$i]) ? $ukuranArray[$i] : null;

                    // Create item if at least one value is provided (including nama_barang, jumlah, satuan, or ukuran)
                    if ($namaBarang || $jumlah || $satuan || $panjang || $lebar || $tinggi || $volume || $tonase || $ukuran) {
                        TandaTerimaLclItem::create([
                            'tanda_terima_lcl_id' => $tandaTerima->id,
                            'item_number' => $i + 1,
                            'nama_barang' => $namaBarang,
                            'jumlah' => $jumlah,
                            'satuan' => $satuan,
                            'panjang' => $panjang,
                            'lebar' => $lebar,
                            'tinggi' => $tinggi,
                            'ukuran' => $ukuran,
                            'meter_kubik' => $volume,
                            'tonase' => $tonase,
                        ]);
                    }
                }
            }

            // Removed auto-create prospek logic - will be handled separately when seal is assigned
        });

        return redirect()->route('tanda-terima-tanpa-surat-jalan.index', ['tipe' => 'lcl'])
            ->with('success', 'Tanda Terima LCL berhasil dibuat. Silakan assign barang ke kontainer dan input nomor seal.');
    }

    /**
     * Display the specified resource.
     */
    public function print(string $id)
    {
        $receipt = TandaTerimaLcl::with(['items' => fn ($query) => $query->orderBy('item_number'), 'tujuanPengiriman'])->findOrFail($id);

        return view('tanda-terima-tanpa-surat-jalan.print', ['receipt' => $receipt, 'isLcl' => true]);
    }

    public function show(string $id)
    {
        $tandaTerima = TandaTerimaLcl::with([
            'term',
            'tujuanPengiriman',
            'items',
            'createdBy',
            'updatedBy',
            'kontainerPivot',
        ])->findOrFail($id);

        return view('tanda-terima-tanpa-surat-jalan.show-lcl', compact('tandaTerima'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $tandaTerima = TandaTerimaLcl::with('items')->findOrFail($id);
        $terms = Term::all();
        $masterTujuanKirims = MasterTujuanKirim::all();
        $penerimas = Penerima::where('status', 'active')->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'type' => 'penerima',
                'nama' => $item->nama_penerima,
                'alamat' => $item->alamat,
                'pic' => $item->pic,
                'telepon' => $item->telepon,
            ];
        });
        $pengirims = Pengirim::where('status', 'active')->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'type' => 'pengirim',
                'nama' => $item->nama_pengirim,
                'alamat' => $item->alamat,
                'pic' => $item->pic,
                'telepon' => $item->telepon,
            ];
        });
        $masters = MasterPengirimPenerima::where('status', 'active')->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'type' => 'master',
                'nama' => $item->nama,
                'alamat' => $item->alamat,
                'pic' => $item->pic,
                'telepon' => $item->telepon,
            ];
        });
        $masterPengirimPenerima = $penerimas->concat($pengirims)->concat($masters)->unique('nama')->sortBy('nama')->values()->map(function ($item) {
            return (object) $item;
        });
        // Ambil karyawan yang memiliki divisi 'supir'
        $supirs = Karyawan::where('divisi', 'supir')
            ->select('nama_lengkap as nama_supir', 'plat as no_plat')
            ->get();

        $kontainers = Kontainer::where('status', 'active')->get();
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

        return view('tanda-terima-tanpa-surat-jalan.edit-lcl', compact('tandaTerima', 'containerOptions', 'masterPengirimPenerima', 'terms', 'masterTujuanKirims', 'supirs'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $tandaTerima = TandaTerimaLcl::findOrFail($id);

        $request->validate([
            'nomor_tanda_terima' => 'nullable|string|max:255|unique:tanda_terima_lcl,nomor_tanda_terima,'.$id,
            'is_booking' => 'nullable|boolean',
            'tanggal_tanda_terima' => 'required|date',
            'no_surat_jalan_customer' => 'nullable|string|max:255',
            'surat_jalan_pabrik' => 'nullable|string|max:255',
            'tanggal_surat_jalan_pabrik' => 'nullable|date',
            'nama_penerima' => 'required|string|max:255',
            'pic_penerima' => 'nullable|string|max:255',
            'telepon_penerima' => 'nullable|string|max:50',
            'alamat_penerima' => 'required|string',
            'notify_party' => 'nullable|string|max:255',
            'alamat_notify_party' => 'nullable|string',
            'nama_pengirim' => 'required|string|max:255',
            'pic_pengirim' => 'nullable|string|max:255',
            'telepon_pengirim' => 'nullable|string|max:50',
            'alamat_pengirim' => 'required|string',
            'nama_barang' => 'nullable|array',
            'nama_barang.*' => 'nullable|string',
            'jumlah' => 'nullable|array',
            'jumlah.*' => 'nullable|numeric|min:0',
            'satuan' => 'nullable|array',
            'satuan.*' => 'nullable|string|max:50',
            'panjang' => 'nullable|array',
            'panjang.*' => 'nullable|numeric|min:0',
            'lebar' => 'nullable|array',
            'lebar.*' => 'nullable|numeric|min:0',
            'tinggi' => 'nullable|array',
            'tinggi.*' => 'nullable|numeric|min:0',
            'meter_kubik' => 'nullable|array',
            'meter_kubik.*' => 'nullable|numeric|min:0',
            'tonase' => 'nullable|array',
            'tonase.*' => 'nullable|numeric|min:0',
            'ukuran' => 'nullable|array',
            'ukuran.*' => 'nullable|string|max:255',
            'supir' => 'required|string|max:255',
            'no_plat' => 'required|string|max:255',
            'tipe_kontainer' => 'required|in:cargo,lcl',
            'nomor_seal' => 'nullable|string|max:255',
            'jenis_kontainer' => 'nullable|in:HC,STD,RF,OT,FR,Dry Container',
            'tujuan_pengiriman' => 'required|exists:master_tujuan_kirim,id',
            'gambar_surat_jalan' => 'nullable|array|max:5',
            'gambar_surat_jalan.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
            'hapus_gambar' => 'nullable|array',
            'hapus_gambar.*' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $tandaTerima) {
            $ukuranArray = $request->ukuran ?? [];

            // Handle image deletions (existing images removed by user)
            $existingImages = $tandaTerima->gambar_surat_jalan ?: [];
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

            // Handle new image uploads
            $newUploads = [];
            if ($request->hasFile('gambar_surat_jalan')) {
                foreach ($request->file('gambar_surat_jalan') as $file) {
                    if ($file && $file->isValid()) {
                        $fileName = time().'_'.uniqid().'.'.$file->getClientOriginalExtension();
                        $path = $file->storeAs('tanda-terima-lcl/gambar-surat-jalan', $fileName, 'public');
                        $newUploads[] = $path;
                    }
                }
            }

            // Merge existing and new uploads
            $mergedImages = array_values(array_filter(array_merge($existingImages, $newUploads)));
            // Enforce max 5 images
            if (count($mergedImages) > 5) {
                $mergedImages = array_slice($mergedImages, 0, 5);
            }

            // Update main record (without nama_barang - it's now handled in items)
            $tandaTerima->update([
                'nomor_tanda_terima' => $request->nomor_tanda_terima,
                'is_booking' => $request->has('is_booking') ? true : false,
                'tanggal_tanda_terima' => $request->tanggal_tanda_terima,
                'no_surat_jalan_customer' => $request->no_surat_jalan_customer,
                'surat_jalan_pabrik' => $request->surat_jalan_pabrik,
                'tanggal_surat_jalan_pabrik' => $request->tanggal_surat_jalan_pabrik,
                'term_id' => $request->term_id,
                'ukuran' => isset($ukuranArray[0]) ? $ukuranArray[0] : null,
                'nama_penerima' => $request->nama_penerima,
                'pic_penerima' => $request->pic_penerima,
                'telepon_penerima' => $request->telepon_penerima,
                'alamat_penerima' => $request->alamat_penerima,
                'notify_party' => $request->notify_party,
                'alamat_notify_party' => $request->alamat_notify_party,
                'nama_pengirim' => (function () use ($request) {
                    $pengirimName = $request->nama_pengirim;
                    if ($pengirimName) {
                        $dbPengirim = \App\Models\Pengirim::where('nama_pengirim', $pengirimName)->orWhere('nickname1', $pengirimName)->first();
                        if ($dbPengirim && ! empty($dbPengirim->nickname1)) {
                            return $dbPengirim->nickname1;
                        }
                    }

                    return $pengirimName;
                })(),
                'pic_pengirim' => $request->pic_pengirim,
                'telepon_pengirim' => $request->telepon_pengirim,
                'alamat_pengirim' => $request->alamat_pengirim,
                'kuantitas' => $request->kuantitas,
                'keterangan_barang' => $request->keterangan_barang,
                'tipe_kontainer' => $request->tipe_kontainer,
                'nomor_kontainer' => $request->tipe_kontainer === 'lcl' ? $request->nomor_kontainer : null,
                'size_kontainer' => $request->tipe_kontainer === 'lcl' ? $request->size_kontainer : null,
                'nomor_seal' => $request->nomor_seal,
                'jenis_kontainer' => $request->jenis_kontainer,
                'supir' => $request->supir,
                'no_plat' => $request->no_plat,
                'tujuan_pengiriman_id' => $request->tujuan_pengiriman,
                'gambar_surat_jalan' => ! empty($mergedImages) ? $mergedImages : null,
                'updated_by' => Auth::id(),
            ]);

            // Update items - handle flat array format
            if (($request->has('nama_barang') && is_array($request->nama_barang)) || ! empty($ukuranArray)) {
                $namaBarangs = $request->nama_barang ?? [];
                $jumlahs = $request->jumlah ?? [];
                $satuans = $request->satuan ?? [];
                $panjangs = $request->panjang ?? [];
                $lebars = $request->lebar ?? [];
                $tinggis = $request->tinggi ?? [];
                $tonases = $request->tonase ?? [];
                $itemIds = $request->item_ids ?? [];

                $existingIds = [];

                $maxCount = max(count($namaBarangs), count($ukuranArray));

                for ($index = 0; $index < $maxCount; $index++) {
                    $namaBarang = $namaBarangs[$index] ?? null;
                    $ukuranVal = $ukuranArray[$index] ?? null;

                    // Check if at least one field has value
                    $hasData = ! empty($namaBarang) || ! empty($jumlahs[$index]) || ! empty($satuans[$index])
                            || ! empty($panjangs[$index]) || ! empty($lebars[$index]) || ! empty($tinggis[$index])
                            || ! empty($tonases[$index]) || ! empty($ukuranVal);

                    if ($hasData) {
                        // Calculate volume if dimensions are provided
                        $volume = null;
                        if (! empty($panjangs[$index]) && ! empty($lebars[$index]) && ! empty($tinggis[$index])) {
                            $volume = $panjangs[$index] * $lebars[$index] * $tinggis[$index];
                        }

                        if (isset($itemIds[$index]) && $itemIds[$index]) {
                            // Update existing item
                            $existingItem = TandaTerimaLclItem::find($itemIds[$index]);
                            if ($existingItem) {
                                $existingItem->update([
                                    'nama_barang' => $namaBarang ?: null,
                                    'jumlah' => $jumlahs[$index] ?? null,
                                    'satuan' => $satuans[$index] ?? null,
                                    'panjang' => $panjangs[$index] ?? null,
                                    'lebar' => $lebars[$index] ?? null,
                                    'tinggi' => $tinggis[$index] ?? null,
                                    'ukuran' => $ukuranVal ?: null,
                                    'meter_kubik' => $volume,
                                    'tonase' => $tonases[$index] ?? null,
                                ]);
                                $existingIds[] = $existingItem->id;
                            }
                        } else {
                            // Create new item
                            $newItem = TandaTerimaLclItem::create([
                                'tanda_terima_lcl_id' => $tandaTerima->id,
                                'item_number' => $index + 1,
                                'nama_barang' => $namaBarang ?: null,
                                'jumlah' => $jumlahs[$index] ?? null,
                                'satuan' => $satuans[$index] ?? null,
                                'panjang' => $panjangs[$index] ?? null,
                                'lebar' => $lebars[$index] ?? null,
                                'tinggi' => $tinggis[$index] ?? null,
                                'ukuran' => $ukuranVal ?: null,
                                'meter_kubik' => $volume,
                                'tonase' => $tonases[$index] ?? null,
                            ]);
                            $existingIds[] = $newItem->id;
                        }
                    }
                }

                // Delete items that are no longer present
                if (! empty($existingIds)) {
                    $tandaTerima->items()->whereNotIn('id', $existingIds)->delete();
                } else {
                    // If no items, delete all
                    $tandaTerima->items()->delete();
                }
            }
        });

        return redirect()->route('tanda-terima-lcl.show', $tandaTerima->id)
            ->with('success', 'Tanda Terima LCL berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $tandaTerima = TandaTerimaLcl::findOrFail($id);

        DB::transaction(function () use ($tandaTerima) {
            $tandaTerima->items()->delete();
            // Hapus permanen karena penghapusan LCL tidak menggunakan soft delete.
            $tandaTerima->forceDelete();
        });

        return redirect()->route('tanda-terima-tanpa-surat-jalan.index', ['tipe' => 'lcl'])
            ->with('success', 'Tanda Terima LCL berhasil dihapus.');
    }

    /**
     * Bulk export selected LCL records
     */
    public function bulkExport(Request $request)
    {
        $ids = $request->input('ids', []);

        if (empty($ids)) {
            return redirect()->back()->with('error', 'Tidak ada item yang dipilih untuk export.');
        }

        $tandaTerimas = TandaTerimaLcl::with([
            'term',
            'tujuanPengiriman',
            'items',
        ])->whereIn('id', $ids)->get();

        // Generate CSV export
        $filename = 'tanda_terima_lcl_export_'.date('Y-m-d_H-i-s').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($tandaTerimas) {
            $file = fopen('php://output', 'w');

            // CSV Headers
            fputcsv($file, [
                'No. Tanda Terima',
                'Tanggal',
                'No. Surat Jalan Customer',
                'Term',
                'Nama Penerima',
                'Alamat Penerima',
                'Nama Pengirim',
                'Alamat Pengirim',
                'Nama Barang',
                'Kuantitas',
                'Supir',
                'No. Plat',
                'Tujuan Pengiriman',
                'No. Kontainer',
                'Size Kontainer',
                'Total Volume (m³)',
                'Total Berat (Ton)',
                'Status',
            ]);

            foreach ($tandaTerimas as $tandaTerima) {
                $totalVolume = $tandaTerima->items->sum('meter_kubik');
                $totalBerat = $tandaTerima->items->sum('tonase');

                fputcsv($file, [
                    $tandaTerima->nomor_tanda_terima,
                    $tandaTerima->tanggal_tanda_terima->format('d/M/Y'),
                    $tandaTerima->no_surat_jalan_customer,
                    $tandaTerima->term->nama_status ?? '',
                    $tandaTerima->nama_penerima,
                    $tandaTerima->alamat_penerima,
                    $tandaTerima->nama_pengirim,
                    $tandaTerima->alamat_pengirim,
                    $tandaTerima->nama_barang,
                    $tandaTerima->kuantitas,
                    $tandaTerima->supir,
                    $tandaTerima->no_plat,
                    $tandaTerima->tujuanPengiriman->nama_tujuan ?? '',
                    $tandaTerima->nomor_kontainer,
                    $tandaTerima->size_kontainer,
                    number_format($totalVolume, 6),
                    number_format($totalBerat, 2),
                    $tandaTerima->status,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Validate container numbers for selected LCL records
     */
    public function validateContainers(Request $request)
    {
        $ids = $request->input('ids', []);

        if (empty($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada item yang dipilih.',
            ]);
        }

        $tandaTerimas = TandaTerimaLcl::whereIn('id', $ids)
            ->select('id', 'nomor_kontainer', 'nomor_tanda_terima')
            ->get();

        // Check for items without container numbers
        $itemsWithoutContainer = $tandaTerimas->whereNull('nomor_kontainer')->where('nomor_kontainer', '');
        $hasNoContainer = $itemsWithoutContainer->isNotEmpty();

        // Check for different container numbers
        $uniqueContainers = $tandaTerimas->whereNotNull('nomor_kontainer')
            ->where('nomor_kontainer', '!=', '')
            ->pluck('nomor_kontainer')
            ->unique();

        $hasDifferentContainers = $uniqueContainers->count() > 1;

        $containerInfo = '';
        if ($hasDifferentContainers) {
            $containerInfo = "Nomor kontainer yang berbeda ditemukan:\n";
            foreach ($uniqueContainers as $container) {
                $items = $tandaTerimas->where('nomor_kontainer', $container);
                $containerInfo .= "- {$container}: ".$items->pluck('nomor_tanda_terima')->join(', ')."\n";
            }
        }

        if ($hasNoContainer) {
            $containerInfo .= "\nItem tanpa nomor kontainer:\n";
            $containerInfo .= $itemsWithoutContainer->pluck('nomor_tanda_terima')->join(', ');
        }

        return response()->json([
            'success' => true,
            'has_different_containers' => $hasDifferentContainers,
            'has_no_container' => $hasNoContainer,
            'container_info' => $containerInfo,
            'unique_containers' => $uniqueContainers->values(),
        ]);
    }

    /**
     * Assign container number and seal to selected LCL items
     */
    public function assignContainer(Request $request)
    {
        $request->validate([
            'nomor_kontainer' => 'required|string|max:255',
            'size_kontainer' => 'required|in:20ft,40ft,40hc,45ft',
            'nomor_seal' => 'nullable|string|max:255',
            'tipe_kontainer' => 'nullable|in:HC,STD,RF,OT,FR,Dry Container',
            'selected_ids' => 'required|string',
        ]);

        $ids = json_decode($request->input('selected_ids'), true);

        if (empty($ids)) {
            return redirect()->back()->with('error', 'Tidak ada item yang dipilih.');
        }

        $prospekCreated = false;
        $prospekMessage = '';
        $shouldCreateProspek = ! empty($request->nomor_seal);
        $nomorSeal = $request->nomor_seal;

        DB::transaction(function () use ($ids, $request, $shouldCreateProspek, $nomorSeal, &$prospekCreated, &$prospekMessage) {
            // Get current max urutan for this container
            $maxUrutan = \App\Models\TandaTerimaLclKontainerPivot::where('nomor_kontainer', $request->nomor_kontainer)
                ->max('urutan_dalam_kontainer') ?? 0;

            foreach ($ids as $index => $id) {
                $tandaTerima = TandaTerimaLcl::find($id);

                if (! $tandaTerima) {
                    continue;
                }

                // Check if already has container assignment
                $existingKontainer = $tandaTerima->kontainerPivot()->first();

                if ($existingKontainer) {
                    // Update existing container pivot
                    $existingKontainer->update([
                        'nomor_kontainer' => $request->nomor_kontainer,
                        'urutan_dalam_kontainer' => $maxUrutan + $index + 1,
                        'catatan' => $request->tipe_kontainer ? "Tipe: {$request->tipe_kontainer}, Size: {$request->size_kontainer}" : "Size: {$request->size_kontainer}",
                    ]);
                } else {
                    // Create new container pivot
                    \App\Models\TandaTerimaLclKontainerPivot::create([
                        'tanda_terima_lcl_id' => $id,
                        'nomor_kontainer' => $request->nomor_kontainer,
                        'urutan_dalam_kontainer' => $maxUrutan + $index + 1,
                        'persentase_volume' => null, // Will be calculated later if needed
                        'catatan' => $request->tipe_kontainer ? "Tipe: {$request->tipe_kontainer}, Size: {$request->size_kontainer}" : "Size: {$request->size_kontainer}",
                    ]);
                }

                // Update main tanda terima record
                $tandaTerima->update([
                    'updated_by' => Auth::id(),
                    'updated_at' => now(),
                ]);
            }

            // If seal is filled, automatically create prospek
            if ($shouldCreateProspek) {
                $this->createProspekFromLcl($ids, $prospekCreated, $prospekMessage, $nomorSeal, now()->format('Y-m-d'));
            }
        });

        $count = count($ids);
        $successMessage = "{$count} item berhasil dimasukkan ke kontainer {$request->nomor_kontainer}.";

        if ($prospekCreated) {
            $successMessage .= ' '.$prospekMessage;
        }

        return redirect()->route('tanda-terima-tanpa-surat-jalan.index', ['tipe' => 'lcl'])
            ->with('success', $successMessage);
    }

    /**
     * Bulk update seal information for selected LCL records
     */
    public function bulkSeal(Request $request)
    {
        $request->validate([
            'nomor_seal' => 'required|string|max:255',
            'tanggal_seal' => 'required|date',
            'ids' => 'required|string',
            'kirim_ke_prospek' => 'nullable|boolean',
        ]);

        $ids = json_decode($request->input('ids'), true);

        if (empty($ids)) {
            return redirect()->back()->with('error', 'Tidak ada item yang dipilih.');
        }

        // Validate again to make sure containers are still consistent
        $tandaTerimas = TandaTerimaLcl::whereIn('id', $ids)->get();

        $uniqueContainers = $tandaTerimas->whereNotNull('nomor_kontainer')
            ->where('nomor_kontainer', '!=', '')
            ->pluck('nomor_kontainer')
            ->unique();

        if ($uniqueContainers->count() > 1) {
            return redirect()->back()->with('error', 'Item yang dipilih memiliki nomor kontainer yang berbeda.');
        }

        $itemsWithoutContainer = $tandaTerimas->whereNull('nomor_kontainer')->where('nomor_kontainer', '');
        if ($itemsWithoutContainer->isNotEmpty()) {
            return redirect()->back()->with('error', 'Ada item yang belum memiliki nomor kontainer.');
        }

        $prospekCreated = false;
        $prospekMessage = '';

        DB::transaction(function () use ($ids, $request, &$prospekCreated, &$prospekMessage) {
            // Update seal information in PIVOT table (since main LCL table doesn't have seal columns)
            \App\Models\TandaTerimaLclKontainerPivot::whereIn('tanda_terima_lcl_id', $ids)->update([
                'nomor_seal' => $request->nomor_seal,
                'tanggal_seal' => $request->tanggal_seal,
                'updated_at' => now(),
            ]);

            // Update main tanda terima records audit trail
            TandaTerimaLcl::whereIn('id', $ids)->update([
                'updated_by' => Auth::id(),
                'updated_at' => now(),
            ]);

            // If kirim_ke_prospek is checked, create prospek entry
            if ($request->has('kirim_ke_prospek') && $request->kirim_ke_prospek) {
                $this->createProspekFromLcl($ids, $prospekCreated, $prospekMessage, $request->nomor_seal, $request->tanggal_seal);
            }
        });

        $count = count($ids);
        $successMessage = "Nomor seal dan tanggal seal berhasil ditambahkan ke {$count} tanda terima LCL.";

        if ($prospekCreated) {
            $successMessage .= ' '.$prospekMessage;
        }

        return redirect()->route('tanda-terima-tanpa-surat-jalan.index', ['tipe' => 'lcl'])
            ->with('success', $successMessage);
    }

    /**
     * Bulk delete selected LCL records
     */
    public function bulkDelete(Request $request)
    {
        $ids = $request->input('ids', []);

        if (empty($ids)) {
            return redirect()->back()->with('error', 'Tidak ada item yang dipilih untuk dihapus.');
        }

        DB::transaction(function () use ($ids) {
            // Delete all items first
            TandaTerimaLclItem::whereHas('tandaTerima', function ($query) use ($ids) {
                $query->whereIn('id', $ids);
            })->delete();

            // Then delete main records
            // Hapus permanen karena penghapusan LCL tidak menggunakan soft delete.
            TandaTerimaLcl::withTrashed()->whereIn('id', $ids)->forceDelete();
        });

        $count = count($ids);

        return redirect()->route('tanda-terima-tanpa-surat-jalan.index', ['tipe' => 'lcl'])
            ->with('success', "{$count} Tanda Terima LCL berhasil dihapus.");
    }

    /**
     * Bulk split selected LCL records - create new container with specified volume/weight
     */
    public function bulkSplit(Request $request)
    {
        $request->validate([
            'ids' => 'required|string',
            'tipe_kontainer' => 'required|in:lcl,cargo',
            'nomor_kontainer' => 'nullable|string|max:255',
            'size_kontainer' => 'nullable|in:20ft,40ft,40hc,45ft',
            'item_id' => 'required|integer|exists:tanda_terima_lcl_items,id',
            'nama_barang' => 'required|string|max:255',
            'jumlah' => 'required|integer|min:1',
            'satuan' => 'required|string|max:50',
            'panjang' => 'required|numeric|min:0',
            'lebar' => 'required|numeric|min:0',
            'tinggi' => 'required|numeric|min:0',
            'volume' => 'required|numeric|min:0',
            'berat' => 'required|numeric|min:0',
            'keterangan' => 'required|string|max:1000',
        ]);

        $containerNumbers = json_decode($request->input('ids'), true);

        if (empty($containerNumbers)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada kontainer yang dipilih.',
                ], 400);
            }

            return redirect()->back()->with('error', 'Tidak ada kontainer yang dipilih.');
        }

        \Log::info('Bulk Split Request', [
            'container_numbers' => $containerNumbers,
            'request_data' => $request->all(),
        ]);

        // Get the specific item to split
        $itemId = $request->input('item_id');
        $specificItem = TandaTerimaLclItem::with('tandaTerima')->find($itemId);

        if (! $specificItem || ! $specificItem->tandaTerima) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Item barang yang dipilih tidak ditemukan.',
                ], 404);
            }

            return redirect()->back()->with('error', 'Item barang yang dipilih tidak ditemukan.');
        }

        // Handle locale-specific decimal formatting (comma vs dot)
        $rawVolume = $request->input('volume');
        $rawBerat = $request->input('berat');

        // Convert comma to dot for proper numeric parsing
        $splitVolume = floatval(str_replace(',', '.', $rawVolume));
        $splitBeratTon = floatval(str_replace(',', '.', $rawBerat));
        $splitKuantitas = intval($request->jumlah ?? 1); // Use jumlah from form
        $processedCount = 0;

        \Log::info('Split values after conversion', [
            'raw_volume' => $rawVolume,
            'raw_berat' => $rawBerat,
            'parsed_volume' => $splitVolume,
            'split_kuantitas' => $splitKuantitas,
            'parsed_berat' => $splitBeratTon,
        ]);

        // Validation against specific item capacity
        if ($splitKuantitas > $specificItem->jumlah) {
            $message = "Kuantitas pemecahan ({$splitKuantitas}) tidak boleh melebihi kuantitas item asal ({$specificItem->jumlah}).";
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 400);
            }

            return redirect()->back()->with('error', $message);
        }

        $originalTandaTerima = $specificItem->tandaTerima;
        $totalItemsCount = $originalTandaTerima ? $originalTandaTerima->items()->count() : 0;

        if ($specificItem->meter_kubik < $splitVolume) {
            $message = "Volume pemecahan ({$splitVolume} m³) tidak boleh melebihi volume item asal ({$specificItem->meter_kubik} m³).";
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 400);
            }

            return redirect()->back()->with('error', $message);
        }

        if ($specificItem->tonase > 0 && $specificItem->tonase < $splitBeratTon) {
            $message = "Berat/tonase pemecahan ({$splitBeratTon} ton) tidak boleh melebihi berat/tonase item asal ({$specificItem->tonase} ton).";
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 400);
            }

            return redirect()->back()->with('error', $message);
        }

        DB::transaction(function () use ($specificItem, $request, $splitVolume, $splitBeratTon, $splitKuantitas, &$processedCount) {
            $originalTandaTerima = TandaTerimaLcl::find($specificItem->tanda_terima_lcl_id);

            if (! $originalTandaTerima) {
                return;
            }

            // Generate new tanda terima number with suffix and timestamp for uniqueness
            $timestamp = now()->format('YmdHis'); // Format: 20251226163049
            $newNomorTandaTerima = $originalTandaTerima->nomor_tanda_terima.'-SPLIT-'.$timestamp;

            // Create new LCL record for split container
            $newTandaTerima = TandaTerimaLcl::create([
                'nomor_tanda_terima' => $newNomorTandaTerima,
                'tanggal_tanda_terima' => $originalTandaTerima->tanggal_tanda_terima,
                'no_surat_jalan_customer' => $originalTandaTerima->no_surat_jalan_customer,
                'surat_jalan_pabrik' => $originalTandaTerima->surat_jalan_pabrik,
                'tanggal_surat_jalan_pabrik' => $originalTandaTerima->tanggal_surat_jalan_pabrik,
                'term_id' => $originalTandaTerima->term_id,
                'nama_penerima' => $originalTandaTerima->nama_penerima,
                'pic_penerima' => $originalTandaTerima->pic_penerima,
                'telepon_penerima' => $originalTandaTerima->telepon_penerima,
                'alamat_penerima' => $originalTandaTerima->alamat_penerima,
                'nama_pengirim' => $originalTandaTerima->nama_pengirim,
                'pic_pengirim' => $originalTandaTerima->pic_pengirim,
                'telepon_pengirim' => $originalTandaTerima->telepon_pengirim,
                'alamat_pengirim' => $originalTandaTerima->alamat_pengirim,
                'supir' => $originalTandaTerima->supir,
                'no_plat' => $originalTandaTerima->no_plat,
                'tujuan_pengiriman_id' => $originalTandaTerima->tujuan_pengiriman_id,
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);

            // Add new tanda terima to pivot table so it appears in stuffing page
            if ($request->nomor_kontainer) {
                TandaTerimaLclKontainerPivot::create([
                    'tanda_terima_lcl_id' => $newTandaTerima->id,
                    'nomor_kontainer' => $request->nomor_kontainer,
                    'size_kontainer' => $request->size_kontainer,
                    'tipe_kontainer' => $request->tipe_kontainer ?? 'lcl',
                ]);

                \Log::info('Added new tanda terima to pivot table', [
                    'tanda_terima_lcl_id' => $newTandaTerima->id,
                    'nomor_kontainer' => $request->nomor_kontainer,
                ]);
            }

            // Create single item for split container with specified dimensions
            TandaTerimaLclItem::create([
                'tanda_terima_lcl_id' => $newTandaTerima->id,
                'item_number' => 1,
                'nama_barang' => $request->nama_barang,
                'jumlah' => $splitKuantitas,
                'satuan' => $request->satuan,
                'keterangan_barang' => $request->keterangan,
                'panjang' => floatval(str_replace(',', '.', $request->panjang)),
                'lebar' => floatval(str_replace(',', '.', $request->lebar)),
                'tinggi' => floatval(str_replace(',', '.', $request->tinggi)),
                'meter_kubik' => $splitVolume,
                'tonase' => $splitBeratTon,
            ]);

            // Update original item
            $remainingKuantitas = max(0, $specificItem->jumlah - $splitKuantitas);
            $remainingVolume = max(0.0, floatval($specificItem->meter_kubik) - floatval($splitVolume));
            $remainingBeratTon = max(0.0, floatval($specificItem->tonase) - floatval($splitBeratTon));

            if ($remainingKuantitas <= 0) {
                $specificItem->delete();
                \Log::info('Original specific item deleted as it became empty');

                // If original tanda terima now has no items, soft delete it
                if ($originalTandaTerima->items()->count() === 0) {
                    $originalTandaTerima->delete();
                    \Log::info('Original Tanda Terima LCL deleted as it has no items left');
                }
            } else {
                $specificItem->update([
                    'jumlah' => $remainingKuantitas,
                    'meter_kubik' => $remainingVolume,
                    'tonase' => $remainingBeratTon,
                    'keterangan_barang' => ($specificItem->keterangan_barang ?? '').' [SEBAGIAN DIPINDAH KE: '.$newNomorTandaTerima.']',
                ]);
            }

            // Update parent audit field
            if ($originalTandaTerima->exists) {
                $originalTandaTerima->update([
                    'updated_by' => Auth::id(),
                ]);
            }

            $processedCount++;
        });

        if ($processedCount == 0) {
            $message = 'Gagal memecah kontainer. Pastikan volume dan berat yang diminta tidak melebihi kapasitas yang tersedia.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 400);
            }

            return redirect()->back()->with('error', $message);
        }

        $successMessage = "Berhasil memecah tanda terima. Kontainer baru telah dibuat dengan volume {$splitVolume} m³ dan berat {$splitBeratTon} ton.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'processed_count' => $processedCount,
            ]);
        }

        return redirect()->route('tanda-terima-tanpa-surat-jalan.index', ['tipe' => 'lcl'])
            ->with('success', $successMessage);
    }

    public function bulkStripping(Request $request)
    {
        $request->validate([
            'selected_ids' => 'required|string',
            'tanggal_stripping' => 'required|date',
            'status' => 'required|string',
            'keterangan' => 'nullable|string',
        ]);

        $ids = json_decode($request->selected_ids, true);

        if (empty($ids)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada item yang dipilih.',
                ], 400);
            }

            return redirect()->back()->with('error', 'Tidak ada item yang dipilih.');
        }

        try {
            DB::beginTransaction();

            foreach ($ids as $id) {
                $tt = TandaTerimaLcl::find($id);
                if ($tt) {
                    $tt->status = $request->status;

                    if ($request->keterangan) {
                        $tt->kegiatan = trim($tt->kegiatan."\nStripping ({$request->tanggal_stripping}): {$request->keterangan}");
                    } else {
                        $tt->kegiatan = trim($tt->kegiatan."\nStripping pada {$request->tanggal_stripping}");
                    }

                    // Lepas nomor kontainer setelah stripping
                    $tt->kontainerPivot()->delete();

                    $tt->save();
                }
            }

            DB::commit();

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Berhasil memproses stripping untuk '.count($ids).' item.',
                ]);
            }

            return redirect()->back()->with('success', 'Berhasil memproses stripping untuk '.count($ids).' item.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error in bulkStripping: '.$e->getMessage());

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan saat memproses stripping: '.$e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Terjadi kesalahan saat memproses stripping: '.$e->getMessage());
        }
    }

    /**
     * Download specific image from a tanda terima LCL record
     */
    public function downloadImage(TandaTerimaLcl $tandaTerimaTanpaSuratJalan, $imageIndex)
    {
        $gambarArray = $tandaTerimaTanpaSuratJalan->gambar_surat_jalan;

        if (! is_array($gambarArray) || ! isset($gambarArray[$imageIndex])) {
            return abort(404, 'Gambar tidak ditemukan');
        }

        $imagePath = $gambarArray[$imageIndex];

        if (! Storage::disk('public')->exists($imagePath)) {
            return abort(404, 'File gambar tidak ditemukan');
        }

        $fileName = basename($imagePath);

        return Storage::disk('public')->download($imagePath, $fileName);
    }

    /**
     * Create prospek entry from new LCL data
     */
    private function createProspekFromNewLcl($tandaTerima)
    {
        try {
            // Load related data
            $tandaTerima->load(['tujuanPengiriman']);

            // Prepare data for prospek
            $prospekData = [
                'tanggal' => $tandaTerima->tanggal_tanda_terima->format('Y-m-d'),
                'no_surat_jalan' => \Illuminate\Support\Str::limit($tandaTerima->nomor_tanda_terima, 255, ''),
                'nama_supir' => \Illuminate\Support\Str::limit($tandaTerima->supir ?? '', 255, ''),
                'barang' => $tandaTerima->nama_barang ?? '',
                'pt_pengirim' => \Illuminate\Support\Str::limit($tandaTerima->nama_pengirim ?? '', 255, ''),
                'ukuran' => $tandaTerima->size_kontainer ? str_replace('ft', '', $tandaTerima->size_kontainer) : '20',
                'tipe' => 'LCL',
                'nomor_kontainer' => \Illuminate\Support\Str::limit($tandaTerima->nomor_kontainer ?? '', 255, ''),
                'no_seal' => \Illuminate\Support\Str::limit($tandaTerima->nomor_seal ?? '', 255, ''),
                'tujuan_pengiriman' => \Illuminate\Support\Str::limit($tandaTerima->tujuanPengiriman->nama_tujuan ?? $tandaTerima->alamat_penerima ?? '', 255, ''),
                'nama_kapal' => '', // Will be filled later in prospek
                'keterangan' => 'Auto-created from Tanda Terima LCL: '.$tandaTerima->nomor_tanda_terima,
                'status' => 'aktif',
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ];

            // Create prospek entry
            $prospek = Prospek::create($prospekData);

            \Log::info('Auto-created prospek from LCL', [
                'lcl_id' => $tandaTerima->id,
                'prospek_id' => $prospek->id,
                'nomor_seal' => $tandaTerima->nomor_seal,
            ]);

        } catch (\Exception $e) {
            \Log::error('Error auto-creating prospek from new LCL: '.$e->getMessage(), [
                'lcl_id' => $tandaTerima->id,
            ]);
        }
    }

    /**
     * Add single LCL to prospek manually
     */
    public function addToProspek(TandaTerimaLcl $tandaTerimaLcl)
    {
        try {
            $tandaTerimaLcl->load(['tujuanPengiriman', 'items', 'pengirimPivot', 'penerimaPivot', 'kontainerPivot']);

            $kontainerPivots = $tandaTerimaLcl->kontainerPivot;

            if ($kontainerPivots->isEmpty()) {
                return back()->with('error', 'Tidak ada kontainer yang di-assign ke LCL ini.');
            }

            $successCount = 0;

            foreach ($kontainerPivots as $pivot) {
                if (! $pivot->nomor_kontainer) {
                    continue;
                }

                $nomorKontainer = $pivot->nomor_kontainer;
                $currentSeal = $pivot->nomor_seal ?? null;

                $sizeKontainer = '20';
                if ($pivot->catatan && preg_match('/Size:\s*(\d+)/', $pivot->catatan, $matches)) {
                    $sizeKontainer = $matches[1];
                } elseif ($pivot->size_kontainer) {
                    if (strpos($pivot->size_kontainer, '20') !== false) {
                        $sizeKontainer = '20';
                    } elseif (strpos($pivot->size_kontainer, '40') !== false) {
                        $sizeKontainer = '40';
                    } elseif (strpos($pivot->size_kontainer, '45') !== false) {
                        $sizeKontainer = '45';
                    } elseif (strpos($pivot->size_kontainer, '53') !== false) {
                        $sizeKontainer = '53';
                    }
                }

                $allBarang = collect();
                $allBarang = $allBarang->merge($tandaTerimaLcl->items->pluck('nama_barang'));

                $allPengirim = collect();
                $allPengirim = $allPengirim->merge($tandaTerimaLcl->pengirimPivot->pluck('nama_pengirim'));

                $allPenerima = collect();
                $allPenerima = $allPenerima->merge($tandaTerimaLcl->penerimaPivot->pluck('nama_penerima'));

                $prospekData = [
                    'tanggal' => $tandaTerimaLcl->tanggal_tanda_terima,
                    'nama_supir' => \Illuminate\Support\Str::limit($tandaTerimaLcl->supir ?: 'Tidak ada supir', 255, ''),
                    'barang' => $allBarang->unique()->implode(', ') ?: 'Barang LCL',
                    'pt_pengirim' => \Illuminate\Support\Str::limit($allPengirim->unique()->implode(', ') ?: 'Tidak ada pengirim', 255, ''),
                    'ukuran' => $sizeKontainer,
                    'tipe' => 'LCL',
                    'nomor_kontainer' => \Illuminate\Support\Str::limit($nomorKontainer, 255, ''),
                    'no_seal' => \Illuminate\Support\Str::limit($currentSeal, 255, ''),
                    'no_surat_jalan' => \Illuminate\Support\Str::limit($tandaTerimaLcl->nomor_tanda_terima, 255, ''),
                    'tujuan_pengiriman' => \Illuminate\Support\Str::limit($tandaTerimaLcl->tujuanPengiriman->nama_tujuan ?? $allPenerima->first() ?? 'Tidak ada tujuan', 255, ''),
                    'nama_kapal' => '',
                    'total_ton' => $tandaTerimaLcl->items->sum('tonase'),
                    'total_volume' => $tandaTerimaLcl->items->sum('meter_kubik'),
                    'keterangan' => 'Manual Transfer LCL ID: '.$tandaTerimaLcl->nomor_tanda_terima,
                    'status' => 'aktif',
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ];

                Prospek::create($prospekData);
                $successCount++;
            }

            if ($successCount > 0) {
                return back()->with('success', 'Berhasil memasukkan data '.$tandaTerimaLcl->nomor_tanda_terima.' ke prospek!');
            } else {
                return back()->with('error', 'Gagal memproses data kontainer.');
            }

        } catch (\Exception $e) {
            Log::error('Error adding LCL to prospek: '.$e->getMessage());

            return back()->with('error', 'Gagal memasukkan data LCL ke prospek: '.$e->getMessage());
        }
    }

    /**
     * Create prospek entry from LCL data
     */
    private function createProspekFromLcl($ids, &$prospekCreated, &$prospekMessage, $nomorSeal = null, $tanggalSeal = null)
    {
        try {
            // Get the LCL data with all pivot relationships
            $tandaTerimas = TandaTerimaLcl::with([
                'tujuanPengiriman',
                'items',
                'pengirimPivot',
                'penerimaPivot',
                'kontainerPivot',
            ])->whereIn('id', $ids)->get();

            if ($tandaTerimas->isEmpty()) {
                $prospekMessage = 'Tidak ada data LCL yang ditemukan.';

                return;
            }

            // Get container information from pivot table (should be same for all items)
            $firstTandaTerima = $tandaTerimas->first();
            $kontainerPivot = $firstTandaTerima->kontainerPivot()->first();

            if (! $kontainerPivot || ! $kontainerPivot->nomor_kontainer) {
                $prospekMessage = 'Nomor kontainer tidak ditemukan. Pastikan sudah assign kontainer terlebih dahulu.';

                return;
            }

            $nomorKontainer = $kontainerPivot->nomor_kontainer;

            // Extract size from catatan in kontainer pivot (format: "Size: 20ft" or "Tipe: HC, Size: 40ft")
            $sizeKontainer = '20'; // default
            if ($kontainerPivot->catatan) {
                if (preg_match('/Size:\s*(\d+)/', $kontainerPivot->catatan, $matches)) {
                    $sizeKontainer = $matches[1];
                }
            }

            // Collect all barang names from items pivot
            $allBarang = collect();
            foreach ($tandaTerimas as $tt) {
                $barangNames = $tt->items->pluck('nama_barang');
                $allBarang = $allBarang->merge($barangNames);
            }

            // Collect all pengirim names from pengirim pivot
            $allPengirim = collect();
            foreach ($tandaTerimas as $tt) {
                $pengirimNames = $tt->pengirimPivot->pluck('nama_pengirim');
                $allPengirim = $allPengirim->merge($pengirimNames);
            }

            // Collect all penerima for tujuan
            $allPenerima = collect();
            foreach ($tandaTerimas as $tt) {
                $penerimaNames = $tt->penerimaPivot->pluck('nama_penerima');
                $allPenerima = $allPenerima->merge($penerimaNames);
            }

            // Prepare data for prospek
            $prospekData = [
                'tanggal' => now()->format('Y-m-d'),
                'no_surat_jalan' => \Illuminate\Support\Str::limit($tandaTerimas->pluck('nomor_tanda_terima')->unique()->implode(', '), 255, ''),
                'nama_supir' => \Illuminate\Support\Str::limit($firstTandaTerima->supir ?? '', 255, ''),
                'barang' => $allBarang->unique()->implode(', '),
                'pt_pengirim' => \Illuminate\Support\Str::limit($allPengirim->unique()->implode(', '), 255, ''),
                'ukuran' => $sizeKontainer,
                'tipe' => 'LCL',
                'nomor_kontainer' => \Illuminate\Support\Str::limit($nomorKontainer, 255, ''),
                'no_seal' => \Illuminate\Support\Str::limit($nomorSeal ?: ($kontainerPivot->nomor_seal ?? ''), 255, ''),
                'tanggal' => $tanggalSeal ?: ($kontainerPivot->tanggal_seal ?? now()->format('Y-m-d')),
                'tujuan_pengiriman' => \Illuminate\Support\Str::limit($firstTandaTerima->tujuanPengiriman->nama_tujuan ?? $allPenerima->first() ?? '', 255, ''),
                'nama_kapal' => '', // Will be filled later in prospek
                'keterangan' => 'Transfer dari Tanda Terima LCL - Total: '.$tandaTerimas->count().' items',
                'status' => 'aktif',
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ];

            // Create prospek entry
            $prospek = Prospek::create($prospekData);

            $prospekCreated = true;
            $prospekMessage = "Data kontainer berhasil ditambahkan ke menu prospek dengan ID #{$prospek->id}.";

        } catch (\Exception $e) {
            \Log::error('Error creating prospek from LCL: '.$e->getMessage());
            $prospekMessage = 'Terjadi error saat menambahkan ke prospek: '.$e->getMessage();
        }
    }

    /**
     * Show stuffing page for LCL - Display pivot table data grouped by container
     */
    public function stuffing(Request $request)
    {
        // Paginate container/seal batches before loading their receipts and items.
        $groupedQuery = TandaTerimaLclKontainerPivot::query();

        // Apply search filter to grouped query
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $groupedQuery->where(function ($q) use ($searchTerm) {
                $q->where('nomor_kontainer', 'LIKE', '%'.$searchTerm.'%')
                    ->orWhereHas('tandaTerima', function ($sq) use ($searchTerm) {
                        $sq->where('nomor_tanda_terima', 'LIKE', '%'.$searchTerm.'%')
                            ->orWhere('nama_penerima', 'LIKE', '%'.$searchTerm.'%')
                            ->orWhere('nama_pengirim', 'LIKE', '%'.$searchTerm.'%');
                    });
            });
        }

        // Apply container filter to grouped query
        if ($request->filled('kontainer')) {
            $groupedQuery->where('nomor_kontainer', $request->kontainer);
        }

        // Apply seal status filter before grouping
        $sealStatus = $request->query('seal_status', '');

        if ($sealStatus === 'sealed') {
            $groupedQuery->whereNotNull('nomor_seal');
        } elseif ($sealStatus === 'unsealed') {
            $groupedQuery->whereNull('nomor_seal');
        }

        $batchPage = $groupedQuery->select('nomor_kontainer', 'nomor_seal')
            ->groupBy('nomor_kontainer', 'nomor_seal')
            ->orderByRaw('MAX(COALESCE(assigned_at, created_at)) DESC')
            ->orderByRaw('MAX(id) DESC')
            ->paginate(20)->withQueryString();

        $batchRows = $batchPage->count() === 0 ? collect() : TandaTerimaLclKontainerPivot::with(['tandaTerima.items', 'tandaTerima.tujuanPengiriman'])
            ->where(function ($query) use ($batchPage) {
                foreach ($batchPage as $batch) {
                    $query->orWhere(function ($match) use ($batch) {
                        $match->where('nomor_kontainer', $batch->nomor_kontainer);
                        $batch->nomor_seal === null
                            ? $match->whereNull('nomor_seal')
                            : $match->where('nomor_seal', $batch->nomor_seal);
                    });
                }
            })->orderByDesc('assigned_at')->orderByDesc('id')->get();
        $batchGroups = $batchRows->groupBy(function ($item) {
            // Group by container number and seal status
            // Sealed containers are grouped separately from unsealed ones with same number
            return $item->nomor_kontainer.'|'.($item->nomor_seal ?? 'unsealed');
        });
        $groupedPivotData = $batchPage->getCollection()->mapWithKeys(function ($batch) use ($batchGroups) {
            $key = $batch->nomor_kontainer.'|'.($batch->nomor_seal ?? 'unsealed');

            return [$key => $batchGroups->get($key, collect())];
        });

        // Pre-load Prospeks to prevent N+1 query in the loop
        $uniqueContainerNumbers = $groupedPivotData->flatMap(function ($items) {
            return $items->pluck('nomor_kontainer');
        })->unique()->filter()->toArray();

        $sealedBatchesByContainer = TandaTerimaLclKontainerPivot::query()
            ->whereIn('nomor_kontainer', $uniqueContainerNumbers)
            ->whereNotNull('nomor_seal')
            ->get(['nomor_kontainer', 'nomor_seal', 'tanggal_seal'])
            ->unique(fn ($pivot) => $pivot->nomor_kontainer.'|'.$pivot->nomor_seal)
            ->groupBy('nomor_kontainer');

        $allProspeks = \App\Models\Prospek::whereIn('nomor_kontainer', $uniqueContainerNumbers)
            ->orderBy('created_at', 'desc')
            ->get();

        $groupedByContainer = $groupedPivotData->map(function ($items) use ($allProspeks) {
            // Fetch Prospek status
            $firstItem = $items->first();
            $nomorKontainer = $firstItem->nomor_kontainer;
            $nomorSeal = $firstItem->nomor_seal;

            $prospek = $allProspeks->first(function ($p) use ($nomorKontainer, $nomorSeal) {
                if ($p->nomor_kontainer !== $nomorKontainer) {
                    return false;
                }
                if ($nomorSeal) {
                    return $p->no_seal === $nomorSeal;
                } else {
                    return $p->status !== 'sudah_muat';
                }
            });

            return [
                'nomor_kontainer' => $firstItem->nomor_kontainer,
                'size_kontainer' => $firstItem->size_kontainer,
                'tipe_kontainer' => $firstItem->tipe_kontainer,
                'total_lcl' => $items->count(),
                'total_volume' => $items->sum(function ($item) {
                    return $item->tandaTerima ? $item->tandaTerima->items->sum('meter_kubik') : 0;
                }),
                'total_berat' => $items->sum(function ($item) {
                    return $item->tandaTerima ? $item->tandaTerima->items->sum('tonase') : 0;
                }),
                'lokasi' => $items->pluck('tandaTerima.tujuanPengiriman.nama_tujuan')
                    ->filter(fn ($nama) => filled($nama))
                    ->unique()
                    ->values(),
                'items' => $items, // Add the actual pivot items
                'prospek' => $prospek, // Pass the whole prospek object
                'is_legacy_shipped' => $items->isNotEmpty() && $items->every(function ($item) {
                    $date = $item->assigned_at ?? $item->created_at;

                    return $date !== null
                        && \Carbon\Carbon::parse($date)->gte('2025-01-01 00:00:00')
                        && \Carbon\Carbon::parse($date)->lt('2026-07-01 00:00:00');
                }),
            ];
        });

        // Get available containers for new stuffing (include all containers, sealed or not)
        // Containers can be reused - if sealed, new stuffing will create new batch
        $containerColumns = ['nomor_seri_gabungan', 'awalan_kontainer', 'nomor_seri_kontainer', 'akhiran_kontainer', 'ukuran'];
        $kontainers = Kontainer::where('status', '!=', 'inactive')->get($containerColumns);
        $stockKontainers = StockKontainer::active()->get($containerColumns);

        $availableKontainers = collect();
        $existingNomor = [];

        // Merge all kontainers (don't exclude sealed ones - they can be reused)
        foreach ($kontainers as $k) {
            if ($k->nomor_kontainer) {
                $availableKontainers->push([
                    'nomor_kontainer' => $k->nomor_kontainer,
                    'ukuran' => $k->ukuran ?? $k->size ?? null,
                    'source' => 'kontainer',
                ]);
                $existingNomor[$k->nomor_kontainer] = true;
            }
        }

        foreach ($stockKontainers as $s) {
            if ($s->nomor_kontainer && ! isset($existingNomor[$s->nomor_kontainer])) {
                $availableKontainers->push([
                    'nomor_kontainer' => $s->nomor_kontainer,
                    'ukuran' => $s->ukuran ?? null,
                    'source' => 'stock',
                ]);
                $existingNomor[$s->nomor_kontainer] = true;
            }
        }

        // Get LCL yang belum di-stuffing untuk add new functionality
        // Get unique containers for filter
        $uniqueContainers = TandaTerimaLclKontainerPivot::select('nomor_kontainer')
            ->distinct()
            ->orderBy('nomor_kontainer')
            ->pluck('nomor_kontainer');

        // Get statistics
        $stats = [
            'total_containers' => $batchPage->total(),
            'total_lcl_stuffed' => TandaTerimaLclKontainerPivot::assigned()->count(),
            'total_lcl_unstuffed' => TandaTerimaLcl::unstuffed()->count(),
        ];

        // Get master tujuan kirim for dropdown
        $masterTujuanKirim = MasterTujuanKirim::active()->orderBy('nama_tujuan')->get();

        // Get all warehouses for selection
        $gudangs = Gudang::orderBy('nama_gudang')->get();

        // Get active ships list
        $kapals = \App\Models\MasterKapal::aktif()->orderBy('nama_kapal')->get();

        $exportLocations = MasterTujuanKirim::orderBy('nama_tujuan')->get(['id', 'nama_tujuan']);

        return view('tanda-terima-lcl.stuffing', compact(
            'exportLocations',
            'batchPage',
            'groupedByContainer',
            'sealedBatchesByContainer',
            'availableKontainers',
            'uniqueContainers',
            'stats',
            'masterTujuanKirim',
            'gudangs',
            'kapals'
        ));
    }

    public function exportStuffing(Request $request)
    {
        $filters = $request->validate([
            'seal_status' => ['nullable', 'in:sealed,unsealed'],
            'location_id' => ['nullable', 'integer', 'exists:master_tujuan_kirim,id'],
        ]);

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\StuffingLclExport($filters['seal_status'] ?? '', isset($filters['location_id']) ? (int) $filters['location_id'] : null),
            'stuffing-lcl-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function unstuffedForStuffing(Request $request)
    {
        $validated = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = trim((string) ($validated['search'] ?? ''));
        $rows = TandaTerimaLcl::with('items')
            ->unstuffed()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('nomor_tanda_terima', 'like', '%'.$search.'%')
                    ->orWhere('nama_penerima', 'like', '%'.$search.'%')
                    ->orWhere('nama_pengirim', 'like', '%'.$search.'%');
            }))
            ->orderByDesc('created_at')
            ->paginate(30);

        return response()->json([
            'rows' => view('tanda-terima-lcl.partials.unstuffed-rows', compact('rows'))->render(),
            'pagination' => $rows->withQueryString()->links()->render(),
        ]);
    }

    /**
     * Process stuffing - assign containers to LCL tanda terima
     */
    public function processStuffing(Request $request)
    {
        // Validasi input
        try {
            $request->validate([
                'tanda_terima_ids' => 'required|array|min:1',
                'tanda_terima_ids.*' => 'required|exists:tanda_terimas_lcl,id',
                'nomor_kontainer' => 'required|string|max:255',
                'size_kontainer' => 'nullable|string|max:50',
                'tipe_kontainer' => 'nullable|string|max:50',
            ], [
                'tanda_terima_ids.required' => 'Pilih minimal satu tanda terima LCL untuk di-stuffing',
                'tanda_terima_ids.array' => 'Data tanda terima tidak valid',
                'tanda_terima_ids.min' => 'Pilih minimal satu tanda terima LCL untuk di-stuffing',
                'tanda_terima_ids.*.required' => 'ID tanda terima tidak boleh kosong',
                'tanda_terima_ids.*.exists' => 'Terdapat tanda terima yang tidak ditemukan di database',
                'nomor_kontainer.required' => 'Nomor kontainer wajib diisi',
                'nomor_kontainer.max' => 'Nomor kontainer terlalu panjang (maksimal 255 karakter)',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()
                ->withErrors($e->errors())
                ->withInput()
                ->with('error', 'Validasi gagal: '.implode(', ', array_map(fn ($errors) => implode(', ', $errors), $e->errors())));
        }

        // Validasi nomor kontainer tidak kosong
        if (empty(trim($request->nomor_kontainer))) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Nomor kontainer tidak boleh kosong. Silakan pilih atau input nomor kontainer.');
        }

        $tandaTerimaIds = $request->tanda_terima_ids;

        DB::beginTransaction();
        try {
            $stuffedCount = 0;
            $alreadyStuffed = [];
            $notFound = [];

            foreach ($tandaTerimaIds as $id) {
                $tandaTerima = TandaTerimaLcl::lockForUpdate()->find($id);

                if (! $tandaTerima) {
                    $notFound[] = "ID-{$id}";

                    continue;
                }

                // Cek apakah LCL sudah di-stuffing sebelumnya
                $existingPivot = $tandaTerima->kontainerPivot()->assigned()->first();
                if ($existingPivot) {
                    $alreadyStuffed[] = ($tandaTerima->nomor_tanda_terima ?? "TT-LCL-{$id}")." (sudah di kontainer {$existingPivot->nomor_kontainer})";

                    continue;
                }

                // Reuse an empty assignment rather than creating a duplicate pivot.
                $pivot = $tandaTerima->kontainerPivot()->orderBy('id')->first()
                    ?? $tandaTerima->kontainerPivot()->make();
                $pivot->fill([
                    'nomor_kontainer' => $request->nomor_kontainer,
                    'size_kontainer' => $request->size_kontainer,
                    'tipe_kontainer' => $request->tipe_kontainer,
                    'assigned_at' => now(),
                    'assigned_by' => Auth::id(),
                ])->save();

                $stuffedCount++;
            }

            DB::commit();

            // Build response message
            $messages = [];

            if ($stuffedCount > 0) {
                $messages[] = "✓ Berhasil stuffing {$stuffedCount} tanda terima LCL ke kontainer {$request->nomor_kontainer}";
            }

            if (count($alreadyStuffed) > 0) {
                $messages[] = '⚠ '.count($alreadyStuffed).' tanda terima sudah di-stuffing sebelumnya: '.implode(', ', array_slice($alreadyStuffed, 0, 3)).(count($alreadyStuffed) > 3 ? '...' : '');
            }

            if (count($notFound) > 0) {
                $messages[] = '⚠ '.count($notFound).' tanda terima tidak ditemukan: '.implode(', ', $notFound);
            }

            if ($stuffedCount === 0) {
                return redirect()->route('tanda-terima-lcl.stuffing')
                    ->with('error', 'Tidak ada tanda terima yang berhasil di-stuffing. '.implode(' ', $messages));
            }

            $messageType = (count($alreadyStuffed) > 0 || count($notFound) > 0) ? 'warning' : 'success';

            return redirect()->route('tanda-terima-lcl.stuffing')
                ->with($messageType, implode(' | ', $messages));

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error processing stuffing: '.$e->getMessage(), [
                'tanda_terima_ids' => $tandaTerimaIds,
                'nomor_kontainer' => $request->nomor_kontainer,
                'user_id' => Auth::id(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Provide more specific error messages
            $errorMessage = 'Gagal melakukan proses stuffing ke kontainer '.$request->nomor_kontainer.'. ';

            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $errorMessage .= 'Terdapat data duplikat. Beberapa LCL mungkin sudah di-stuffing ke kontainer ini.';
            } elseif (strpos($e->getMessage(), 'foreign key constraint') !== false) {
                $errorMessage .= 'Terdapat masalah dengan relasi data. Pastikan semua data valid.';
            } elseif (strpos($e->getMessage(), 'Connection') !== false) {
                $errorMessage .= 'Koneksi database bermasalah. Silakan coba lagi.';
            } else {
                $errorMessage .= 'Detail error: '.$e->getMessage();
            }

            return redirect()->back()
                ->withInput()
                ->with('error', $errorMessage);
        }
    }

    /**
     * Seal kontainer - update nomor seal untuk semua pivot records dengan kontainer yang sama
     */
    public function sealKontainer(Request $request)
    {
        try {
            $request->validate([
                'nomor_kontainer' => 'required|string|max:255',
                'nomor_seal' => 'required|string|max:255',
                'tanggal_seal' => 'required|date',
                'tujuan' => 'required|string|max:255',
                'gudang_id' => 'required|exists:gudangs,id',
            ], [
                'nomor_kontainer.required' => 'Nomor kontainer wajib diisi',
                'nomor_seal.required' => 'Nomor seal wajib diisi',
                'tanggal_seal.required' => 'Tanggal seal wajib diisi',
                'tanggal_seal.date' => 'Format tanggal seal tidak valid',
                'tujuan.required' => 'Tujuan pengiriman wajib diisi',
                'gudang_id.required' => 'Gudang wajib dipilih',
                'gudang_id.exists' => 'Gudang tidak valid',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()
                ->withErrors($e->errors())
                ->withInput()
                ->with('error', 'Validasi gagal: '.implode(', ', array_map(fn ($errors) => implode(', ', $errors), $e->errors())));
        }

        DB::beginTransaction();
        try {
            // Cek apakah ada pivot records YANG BELUM DI-SEAL untuk kontainer ini
            // (Kontainer yang sudah di-seal sebelumnya tetap bisa digunakan untuk batch baru)
            $unsealedRecords = TandaTerimaLclKontainerPivot::where('nomor_kontainer', $request->nomor_kontainer)
                ->whereNull('nomor_seal')
                ->with(['tandaTerima.items', 'tandaTerima.tujuanPengiriman'])
                ->get();

            if ($unsealedRecords->isEmpty()) {
                // Cek apakah ada record sama sekali untuk kontainer ini
                $existingSeal = TandaTerimaLclKontainerPivot::where('nomor_kontainer', $request->nomor_kontainer)
                    ->whereNotNull('nomor_seal')
                    ->first();

                if ($existingSeal) {
                    DB::rollBack();

                    return redirect()->back()
                        ->with('error', "Tidak ada LCL yang belum di-seal untuk kontainer {$request->nomor_kontainer}. Semua LCL sudah di-seal dengan nomor seal: {$existingSeal->nomor_seal}. Jika ingin menambah LCL baru ke kontainer ini, silakan lakukan stuffing terlebih dahulu.");
                }

                DB::rollBack();

                return redirect()->back()
                    ->with('error', "Kontainer {$request->nomor_kontainer} tidak ditemukan atau belum ada LCL yang di-stuffing.");
            }

            // Update HANYA pivot records yang BELUM DI-SEAL untuk kontainer ini
            $updated = TandaTerimaLclKontainerPivot::where('nomor_kontainer', $request->nomor_kontainer)
                ->whereNull('nomor_seal')
                ->update([
                    'nomor_seal' => $request->nomor_seal,
                    'tanggal_seal' => $request->tanggal_seal,
                ]);

            // Gunakan unsealedRecords yang sudah diquery sebelumnya sebagai pivotRecords
            $pivotRecords = $unsealedRecords;

            // Ambil data pertama untuk informasi kontainer
            $firstPivot = $pivotRecords->first();

            // Hitung total volume dan berat
            $totalVolume = $pivotRecords->sum(function ($pivot) {
                return $pivot->tandaTerima ? $pivot->tandaTerima->items->sum('meter_kubik') : 0;
            });

            $totalTon = $pivotRecords->sum(function ($pivot) {
                return $pivot->tandaTerima ? $pivot->tandaTerima->items->sum('tonase') : 0;
            });

            // Kumpulkan informasi PT Pengirim dan barang
            $ptPengirimList = $pivotRecords->map(function ($pivot) {
                return $pivot->tandaTerima ? $pivot->tandaTerima->nama_pengirim : null;
            })->filter()->unique()->implode(', ');

            $ptPengirimList = \Illuminate\Support\Str::limit($ptPengirimList, 255, '');

            $barangList = $pivotRecords->map(function ($pivot) {
                if (! $pivot->tandaTerima || ! $pivot->tandaTerima->items) {
                    return null;
                }

                return $pivot->tandaTerima->items->pluck('nama_barang')->filter()->unique()->implode(', ');
            })->filter()->unique()->implode(', ');

            if (strlen($barangList) > 2000) {
                $barangList = substr($barangList, 0, 1997).'...';
            }

            // Insert ke tabel prospek
            $prospek = Prospek::create([
                'no_surat_jalan' => \Illuminate\Support\Str::limit($pivotRecords->pluck('tandaTerima.nomor_tanda_terima')->filter()->unique()->implode(', '), 255, '') ?: null,
                'tanggal' => $request->tanggal_seal,
                'nomor_kontainer' => \Illuminate\Support\Str::limit($request->nomor_kontainer, 255, ''),
                'no_seal' => \Illuminate\Support\Str::limit($request->nomor_seal, 255, ''),
                'ukuran' => $firstPivot->size_kontainer ? (strpos($firstPivot->size_kontainer, '20') !== false ? '20' : '40') : null,
                'tipe' => $request->has('is_booking') ? 'FCL Booking' : $firstPivot->tipe_kontainer,
                'pt_pengirim' => $ptPengirimList ?: null,
                'barang' => $barangList ?: 'LCL',
                'total_volume' => $totalVolume,
                'total_ton' => $totalTon,
                'kuantitas' => $pivotRecords->count(),
                'tujuan_pengiriman' => \Illuminate\Support\Str::limit($request->tujuan, 255, ''),
                'status' => Prospek::STATUS_AKTIF,
                'keterangan' => "Kontainer LCL dengan {$pivotRecords->count()} tanda terima",
                'created_by' => Auth::id(),
            ]);

            // Update status kontainer menjadi selesai (jika ada di tabel kontainer)
            $kontainerUpdateData = [
                'status' => 'selesai',
                'gudangs_id' => $request->gudang_id,
                'updated_at' => now(),
            ];

            Kontainer::where('nomor_seri_gabungan', $request->nomor_kontainer)
                ->update($kontainerUpdateData);

            // Also update StockKontainer if exists
            StockKontainer::where('nomor_seri_gabungan', $request->nomor_kontainer)
                ->update(['gudangs_id' => $request->gudang_id]);

            // Create History Entry
            HistoryKontainer::create([
                'nomor_kontainer' => $request->nomor_kontainer,
                'tipe_kontainer' => 'lcl',
                'jenis_kegiatan' => 'Masuk',
                'tanggal_kegiatan' => $request->tanggal_seal,
                'gudang_id' => $request->gudang_id,
                'keterangan' => 'Update lokasi saat seal kontainer LCL. Seal: '.$request->nomor_seal.'. Tujuan: '.$request->tujuan,
                'created_by' => Auth::id(),
            ]);

            // Create rincian kontainer Pelindo records for each LCL in this container
            try {
                foreach ($pivotRecords as $pivot) {
                    if ($pivot->tanda_terima_lcl_id) {
                        RincianKontainerPelindo::create([
                            'tanda_terima_lcl_id' => $pivot->tanda_terima_lcl_id,
                            'nomor_kontainer' => $request->nomor_kontainer,
                            'ukuran' => $pivot->size_kontainer,
                            'no_seal' => $request->nomor_seal,
                            'kegiatan' => 'gate in',
                            'estimasi_nama_kapal' => null,
                            'tanggal' => $request->tanggal_seal ?? now(),
                        ]);
                    }
                }
            } catch (\Exception $e) {
                \Log::error('Error saving to rincian_kontainer_pelindos from LCL seal: '.$e->getMessage());
            }

            DB::commit();

            return redirect()->route('tanda-terima-lcl.stuffing')
                ->with('success', "✓ Berhasil seal kontainer {$request->nomor_kontainer} dengan nomor seal: {$request->nomor_seal}. Total {$updated} LCL telah di-seal dan data telah dikirim ke prospek (ID: {$prospek->id}).");

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error sealing container: '.$e->getMessage(), [
                'nomor_kontainer' => $request->nomor_kontainer,
                'nomor_seal' => $request->nomor_seal,
                'user_id' => Auth::id(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal melakukan seal kontainer: '.$e->getMessage());
        }
    }

    /**
     * Unseal (lepas seal) kontainer LCL
     */
    public function unsealKontainer(Request $request)
    {
        try {
            $request->validate([
                'nomor_kontainer' => 'required|string|max:255',
                'nomor_seal' => 'required|string|max:255',
                'alasan_unseal' => 'required|string|min:5',
            ], [
                'nomor_kontainer.required' => 'Nomor kontainer wajib diisi',
                'alasan_unseal.required' => 'Alasan lepas seal wajib diisi',
                'alasan_unseal.min' => 'Alasan lepas seal minimal 5 karakter',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()
                ->withErrors($e->errors())
                ->withInput()
                ->with('error', 'Validasi gagal: '.implode(', ', array_map(fn ($errors) => implode(', ', $errors), $e->errors())));
        }

        DB::beginTransaction();
        try {
            // Cek apakah kontainer ini sudah di-seal dengan nomor seal spesifik
            $existingSeal = TandaTerimaLclKontainerPivot::where('nomor_kontainer', $request->nomor_kontainer)
                ->where('nomor_seal', $request->nomor_seal)
                ->first();

            if (! $existingSeal) {
                DB::rollBack();

                return redirect()->back()
                    ->with('error', "Kontainer {$request->nomor_kontainer} dengan seal {$request->nomor_seal} belum di-seal atau sudah dilepas sealnya.");
            }

            $oldSealNumber = $existingSeal->nomor_seal;
            $oldSealDate = $existingSeal->tanggal_seal;

            // Hapus seal dari pivot records HANYA untuk seal batch ini
            $updated = TandaTerimaLclKontainerPivot::where('nomor_kontainer', $request->nomor_kontainer)
                ->where('nomor_seal', $request->nomor_seal)
                ->update([
                    'nomor_seal' => null,
                    'tanggal_seal' => null,
                ]);

            // Update status kontainer kembali ke active (jika ada di tabel kontainer)
            Kontainer::where('nomor_seri_gabungan', $request->nomor_kontainer)
                ->update([
                    'status' => 'active',
                    'updated_at' => now(),
                ]);

            // Hapus prospek terkait
            $deletedProspek = Prospek::where('nomor_kontainer', $request->nomor_kontainer)
                ->where('no_seal', $oldSealNumber)
                ->delete();

            // Log aktivitas
            \Log::info('Container unsealed', [
                'nomor_kontainer' => $request->nomor_kontainer,
                'old_seal' => $oldSealNumber,
                'old_seal_date' => $oldSealDate,
                'alasan' => $request->alasan_unseal,
                'user_id' => Auth::id(),
                'user_name' => Auth::user()->name,
                'lcl_count' => $updated,
            ]);

            // Hapus rincian kontainer Pelindo terkait
            try {
                RincianKontainerPelindo::where('nomor_kontainer', $request->nomor_kontainer)
                    ->where('no_seal', $oldSealNumber)
                    ->delete();
            } catch (\Exception $e) {
                \Log::error('Error deleting rincian kontainer Pelindo on unseal: '.$e->getMessage());
            }

            DB::commit();

            return redirect()->route('tanda-terima-lcl.stuffing')
                ->with('success', "✓ Berhasil melepas seal kontainer {$request->nomor_kontainer}. Nomor seal {$oldSealNumber} telah dihapus. Total {$updated} LCL telah dilepas sealnya.");

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error unsealing container: '.$e->getMessage(), [
                'nomor_kontainer' => $request->nomor_kontainer,
                'alasan' => $request->alasan_unseal,
                'user_id' => Auth::id(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal melepas seal kontainer: '.$e->getMessage());
        }
    }

    /**
     * Merge unsealed LCL batch into a sealed batch of the same container
     */
    public function mergeBatch(Request $request)
    {
        try {
            $request->validate([
                'nomor_kontainer' => 'required|string|max:255',
                'target_seal' => 'required|string|max:255',
            ], [
                'nomor_kontainer.required' => 'Nomor kontainer wajib diisi',
                'target_seal.required' => 'Target nomor seal wajib diisi',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()
                ->with('error', 'Validasi gagal: '.implode(', ', array_map(fn ($errors) => implode(', ', $errors), $e->errors())));
        }

        DB::beginTransaction();
        try {
            // 1. Get the target sealed batch info
            $sealedBatch = TandaTerimaLclKontainerPivot::where('nomor_kontainer', $request->nomor_kontainer)
                ->where('nomor_seal', $request->target_seal)
                ->first();

            if (! $sealedBatch) {
                DB::rollBack();

                return redirect()->back()
                    ->with('error', "Batch seal dengan nomor {$request->target_seal} tidak ditemukan untuk kontainer {$request->nomor_kontainer}.");
            }

            // 2. Get all unsealed records for this container
            $unsealedRecords = TandaTerimaLclKontainerPivot::where('nomor_kontainer', $request->nomor_kontainer)
                ->whereNull('nomor_seal')
                ->with(['tandaTerima.items'])
                ->get();

            if ($unsealedRecords->isEmpty()) {
                DB::rollBack();

                return redirect()->back()
                    ->with('error', "Tidak ada LCL yang Belum Seal untuk digabungkan pada kontainer {$request->nomor_kontainer}.");
            }

            // 3. Update all unsealed pivot records to use the target seal
            TandaTerimaLclKontainerPivot::where('nomor_kontainer', $request->nomor_kontainer)
                ->whereNull('nomor_seal')
                ->update([
                    'nomor_seal' => $sealedBatch->nomor_seal,
                    'tanggal_seal' => $sealedBatch->tanggal_seal,
                    'updated_at' => now(),
                ]);

            // 4. Update the Prospek record
            $prospek = Prospek::where('nomor_kontainer', $request->nomor_kontainer)
                ->where('no_seal', $sealedBatch->nomor_seal)
                ->latest()
                ->first();

            if ($prospek) {
                $allBarang = collect(explode(', ', $prospek->barang ?? ''))->filter();
                $allPengirim = collect(explode(', ', $prospek->pt_pengirim ?? ''))->filter();
                $allPenerima = collect(explode(', ', $prospek->tujuan_pengiriman ?? ''))->filter();

                foreach ($unsealedRecords as $record) {
                    if ($record->tandaTerima) {
                        $barangNames = $record->tandaTerima->items->pluck('nama_barang');
                        $allBarang = $allBarang->merge($barangNames);

                        if ($record->tandaTerima->nama_pengirim) {
                            $allPengirim->push($record->tandaTerima->nama_pengirim);
                        }
                        if ($record->tandaTerima->nama_penerima) {
                            $allPenerima->push($record->tandaTerima->nama_penerima);
                        }
                    }
                }

                $existingSuratJalan = collect(explode(', ', $prospek->no_surat_jalan ?? ''))->filter();
                $newSuratJalan = $unsealedRecords->pluck('tandaTerima.nomor_tanda_terima')->filter();
                $mergedSuratJalan = $existingSuratJalan->merge($newSuratJalan)->unique()->implode(', ');

                $prospek->update([
                    'barang' => $allBarang->unique()->implode(', '),
                    'pt_pengirim' => \Illuminate\Support\Str::limit($allPengirim->unique()->implode(', '), 255, ''),
                    'tujuan_pengiriman' => \Illuminate\Support\Str::limit($allPenerima->unique()->implode(', '), 255, ''),
                    'no_surat_jalan' => \Illuminate\Support\Str::limit($mergedSuratJalan, 255, ''),
                    'updated_by' => Auth::id(),
                    'updated_at' => now(),
                ]);

                // Sync to related documents
                $syncDataNaikKapal = [];
                if (\Illuminate\Support\Facades\Schema::hasColumn('naik_kapal', 'pengirim')) {
                    $syncDataNaikKapal['pengirim'] = \Illuminate\Support\Str::limit($prospek->pt_pengirim, 255, '');
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('naik_kapal', 'penerima')) {
                    $syncDataNaikKapal['penerima'] = \Illuminate\Support\Str::limit($prospek->tujuan_pengiriman, 255, '');
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('naik_kapal', 'nama_barang')) {
                    $syncDataNaikKapal['nama_barang'] = \Illuminate\Support\Str::limit($prospek->barang, 255, '');
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('naik_kapal', 'jenis_barang')) {
                    $syncDataNaikKapal['jenis_barang'] = \Illuminate\Support\Str::limit($prospek->barang, 255, '');
                }

                if (! empty($syncDataNaikKapal) && \Illuminate\Support\Facades\Schema::hasTable('naik_kapal')) {
                    \DB::table('naik_kapal')->where('prospek_id', $prospek->id)->update($syncDataNaikKapal);
                }

                $syncDataManifest = [];
                if (\Illuminate\Support\Facades\Schema::hasColumn('manifests', 'pengirim')) {
                    $syncDataManifest['pengirim'] = \Illuminate\Support\Str::limit($prospek->pt_pengirim, 255, '');
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('manifests', 'penerima')) {
                    $syncDataManifest['penerima'] = \Illuminate\Support\Str::limit($prospek->tujuan_pengiriman, 255, '');
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('manifests', 'nama_barang')) {
                    $syncDataManifest['nama_barang'] = $prospek->barang;
                } // manifests.nama_barang is TEXT

                if (! empty($syncDataManifest) && \Illuminate\Support\Facades\Schema::hasTable('manifests')) {
                    \DB::table('manifests')->where('prospek_id', $prospek->id)->update($syncDataManifest);
                }

                $syncDataBl = [];
                if (\Illuminate\Support\Facades\Schema::hasColumn('bls', 'pengirim')) {
                    $syncDataBl['pengirim'] = \Illuminate\Support\Str::limit($prospek->pt_pengirim, 255, '');
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('bls', 'penerima')) {
                    $syncDataBl['penerima'] = \Illuminate\Support\Str::limit($prospek->tujuan_pengiriman, 255, '');
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('bls', 'nama_barang')) {
                    $syncDataBl['nama_barang'] = $prospek->barang;
                } // bls.nama_barang is TEXT

                if (! empty($syncDataBl) && \Illuminate\Support\Facades\Schema::hasTable('bls')) {
                    \DB::table('bls')->where('prospek_id', $prospek->id)->update($syncDataBl);
                }
            }

            \Log::info('LCL Batch merged to sealed batch', [
                'nomor_kontainer' => $request->nomor_kontainer,
                'target_seal' => $sealedBatch->nomor_seal,
                'merged_count' => $unsealedRecords->count(),
                'user_id' => Auth::id(),
            ]);

            // Create rincian kontainer Pelindo records for each merged LCL in this container
            try {
                foreach ($unsealedRecords as $record) {
                    if ($record->tanda_terima_lcl_id) {
                        RincianKontainerPelindo::create([
                            'tanda_terima_lcl_id' => $record->tanda_terima_lcl_id,
                            'nomor_kontainer' => $request->nomor_kontainer,
                            'ukuran' => $record->size_kontainer,
                            'no_seal' => $sealedBatch->nomor_seal,
                            'kegiatan' => 'gate in',
                            'estimasi_nama_kapal' => null,
                            'tanggal' => $sealedBatch->tanggal_seal ?? now(),
                        ]);
                    }
                }
            } catch (\Exception $e) {
                \Log::error('Error saving to rincian_kontainer_pelindos from LCL merge batch: '.$e->getMessage());
            }

            DB::commit();

            return redirect()->route('tanda-terima-lcl.stuffing')
                ->with('success', "✓ Berhasil menggabungkan {$unsealedRecords->count()} LCL ke dalam batch seal {$sealedBatch->nomor_seal}.");

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error merging batch: '.$e->getMessage(), [
                'nomor_kontainer' => $request->nomor_kontainer,
                'target_seal' => $request->target_seal,
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->back()
                ->with('error', 'Gagal menggabungkan batch: '.$e->getMessage());
        }
    }

    /**
     * Get barang data from selected containers for split modal
     */
    public function getBarangFromContainers(Request $request)
    {
        try {
            $ids = $request->ids;

            if (empty($ids)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada kontainer yang dipilih',
                ]);
            }

            // Get all TandaTerimaLcl records with their items
            $tandaTerimas = TandaTerimaLcl::whereIn('id', $ids)
                ->with('items')
                ->get();

            // Collect all barang from items (including duplicates with different dimensions/records)
            $barangData = [];
            $seenItems = []; // Track unique items to avoid duplicates

            foreach ($tandaTerimas as $tandaTerima) {
                if ($tandaTerima->items && $tandaTerima->items->count() > 0) {
                    foreach ($tandaTerima->items as $item) {
                        $itemKey = $item->id;

                        if (! isset($seenItems[$itemKey])) {
                            $seenItems[$itemKey] = true;

                            $namaBarang = $item->nama_barang ?? $tandaTerima->nama_barang ?? 'N/A';
                            $satuan = $item->satuan ?? $item->keterangan_barang ?? $tandaTerima->keterangan_barang ?? '';
                            $jumlah = $item->jumlah ?? $tandaTerima->kuantitas ?? 1;

                            $barangData[] = [
                                'id' => $item->id,
                                'nama_barang' => $namaBarang,
                                'satuan' => $satuan,
                                'panjang' => $item->panjang,
                                'lebar' => $item->lebar,
                                'tinggi' => $item->tinggi,
                                'jumlah' => $jumlah,
                                'meter_kubik' => $item->meter_kubik,
                                'tonase' => $item->tonase,
                                'total_items_in_tt' => $tandaTerima->items->count(),
                                'display_label' => $namaBarang.
                                                 ($jumlah > 1 ? ' ('.$jumlah.' pcs)' : '').
                                                 ($item->panjang && $item->lebar && $item->tinggi ?
                                                     ' - '.$item->panjang.'x'.$item->lebar.'x'.$item->tinggi.'m' : '').
                                                 ($item->meter_kubik ? ' - '.number_format($item->meter_kubik, 3).'m³' : ''),
                            ];
                        }
                    }
                }
            }

            return response()->json([
                'success' => true,
                'barang' => $barangData,
                'message' => 'Data barang berhasil dimuat ('.count($barangData).' items)',
            ]);

        } catch (\Exception $e) {
            \Log::error('Error getting barang from containers: '.$e->getMessage(), [
                'ids' => $request->ids ?? null,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi error: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show detail of a specific container with all its LCL items
     */
    public function showContainer(Request $request, $nomor_kontainer)
    {
        try {
            // Get filtered pivot records for this container
            $query = TandaTerimaLclKontainerPivot::with(['tandaTerima.items', 'assignedByUser'])
                ->where('nomor_kontainer', $nomor_kontainer)
                ->orderBy('assigned_at', 'desc');

            // Apply seal filter if present to distinguish between different stuffing batches
            if ($request->has('seal')) {
                if ($request->seal === 'unsealed') {
                    $query->whereNull('nomor_seal');
                } else {
                    $query->where('nomor_seal', $request->seal);
                }
            }

            $pivots = $query->get();

            if ($pivots->isEmpty()) {
                return redirect()->route('tanda-terima-lcl.stuffing')
                    ->with('error', 'Kontainer tidak ditemukan atau belum ada data stuffing.');
            }

            // Get first pivot for container info
            $firstPivot = $pivots->first();

            // Calculate totals
            $totalVolume = 0;
            $totalBerat = 0;

            foreach ($pivots as $pivot) {
                if ($pivot->tandaTerima && $pivot->tandaTerima->items) {
                    $totalVolume += $pivot->tandaTerima->items->sum('meter_kubik');
                    $totalBerat += $pivot->tandaTerima->items->sum('tonase');
                }
            }

            $containerData = [
                'nomor_kontainer' => $nomor_kontainer,
                'size_kontainer' => $firstPivot->size_kontainer,
                'tipe_kontainer' => $firstPivot->tipe_kontainer,
                'total_lcl' => $pivots->count(),
                'total_volume' => $totalVolume,
                'total_berat' => $totalBerat,
                'items' => $pivots,
            ];

            return view('tanda-terima-lcl.show-container', compact('containerData'));

        } catch (\Exception $e) {
            \Log::error('Error showing container detail: '.$e->getMessage(), [
                'nomor_kontainer' => $nomor_kontainer,
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route('tanda-terima-lcl.stuffing')
                ->with('error', 'Terjadi error saat memuat detail kontainer: '.$e->getMessage());
        }
    }

    /**
     * Delete (unstuff) all LCL Tanda Terima from a container
     */
    public function deleteContainer(Request $request)
    {
        $request->validate([
            'nomor_kontainer' => 'required|string|max:255',
        ]);

        $nomorKontainer = $request->nomor_kontainer;

        try {
            // Check if container has a seal — prevent deletion if sealed
            $hasSeal = TandaTerimaLclKontainerPivot::where('nomor_kontainer', $nomorKontainer)
                ->whereNotNull('nomor_seal')
                ->exists();

            if ($hasSeal) {
                return redirect()->back()->with('error', 'Kontainer '.$nomorKontainer.' sudah di-seal dan tidak dapat dihapus dari stuffing. Lepas seal terlebih dahulu.');
            }

            $deletedCount = TandaTerimaLclKontainerPivot::where('nomor_kontainer', $nomorKontainer)->delete();

            \Log::info('Container deleted from stuffing', [
                'nomor_kontainer' => $nomorKontainer,
                'deleted_pivot_count' => $deletedCount,
                'user_id' => auth()->id(),
            ]);

            return redirect()->back()->with('success', 'Kontainer '.$nomorKontainer.' berhasil dihapus dari stuffing ('.$deletedCount.' LCL dilepas).');

        } catch (\Exception $e) {
            \Log::error('Error deleting container from stuffing: '.$e->getMessage(), [
                'nomor_kontainer' => $nomorKontainer,
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->back()->with('error', 'Gagal menghapus kontainer: '.$e->getMessage());
        }
    }

    /**
     * Remove LCL from container (unstuffing)
     */
    public function removeFromContainer(Request $request, $id)
    {
        try {
            $tandaTerima = TandaTerimaLcl::findOrFail($id);
            $nomorKontainer = $request->nomor_kontainer;

            // Find and delete the pivot record
            $deleted = TandaTerimaLclKontainerPivot::where('tanda_terima_lcl_id', $id)
                ->where('nomor_kontainer', $nomorKontainer)
                ->delete();

            if ($deleted) {
                \Log::info('LCL removed from container', [
                    'lcl_id' => $id,
                    'nomor_kontainer' => $nomorKontainer,
                    'user_id' => auth()->id(),
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Tanda terima berhasil dikeluarkan dari kontainer '.$nomorKontainer,
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak ditemukan atau sudah dihapus',
                ], 404);
            }

        } catch (\Exception $e) {
            \Log::error('Error removing LCL from container: '.$e->getMessage(), [
                'lcl_id' => $id,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi error: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get barang data from selected containers by nomor kontainer
     */
    public function getBarangFromContainersByNomor(Request $request)
    {
        try {
            $containers = $request->containers;

            if (empty($containers)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada kontainer yang dipilih',
                ]);
            }

            \Log::info('Getting barang for containers:', ['containers' => $containers]);

            // Get pivot records for these containers
            $pivotRecords = TandaTerimaLclKontainerPivot::with(['tandaTerima.items'])
                ->whereIn('nomor_kontainer', $containers)
                ->get();

            if ($pivotRecords->isEmpty()) {
                \Log::warning('No pivot records found for containers:', ['containers' => $containers]);

                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada data kontainer ditemukan',
                ]);
            }

            \Log::info('Found pivot records:', ['count' => $pivotRecords->count()]);

            // Collect all barang from items (including duplicates with different dimensions)
            $barangData = [];
            $seenItems = []; // Track unique items to avoid duplicates

            foreach ($pivotRecords as $pivot) {
                if (! $pivot->tandaTerima) {
                    \Log::warning('Pivot without tanda_terima:', ['pivot_id' => $pivot->id]);

                    continue;
                }

                $tandaTerima = $pivot->tandaTerima;

                if ($tandaTerima->items && $tandaTerima->items->count() > 0) {
                    foreach ($tandaTerima->items as $item) {
                        // Create unique key based on item attributes
                        $itemKey = $item->id;

                        if (! isset($seenItems[$itemKey])) {
                            $seenItems[$itemKey] = true;

                            // Use nama_barang from item, fallback to tanda_terima if needed
                            $namaBarang = $item->nama_barang ?? $tandaTerima->nama_barang ?? 'N/A';
                            $satuan = $item->satuan ?? $item->keterangan_barang ?? $tandaTerima->keterangan_barang ?? '';

                            // Get jumlah from item first, fallback to tanda_terima->kuantitas
                            $jumlah = $item->jumlah ?? $tandaTerima->kuantitas ?? 1;

                            $barangData[] = [
                                'id' => $item->id,
                                'nama_barang' => $namaBarang,
                                'satuan' => $satuan,
                                'panjang' => $item->panjang,
                                'lebar' => $item->lebar,
                                'tinggi' => $item->tinggi,
                                'jumlah' => $jumlah,
                                'meter_kubik' => $item->meter_kubik,
                                'tonase' => $item->tonase,
                                'total_items_in_tt' => $tandaTerima->items->count(),
                                'display_label' => $namaBarang.
                                                 ($jumlah > 1 ? ' ('.$jumlah.' pcs)' : '').
                                                 ($item->panjang && $item->lebar && $item->tinggi ?
                                                     ' - '.$item->panjang.'x'.$item->lebar.'x'.$item->tinggi.'m' : '').
                                                 ($item->meter_kubik ? ' - '.number_format($item->meter_kubik, 3).'m³' : ''),
                            ];
                        }
                    }
                }
            }

            \Log::info('Collected barang data:', ['count' => count($barangData)]);

            return response()->json([
                'success' => true,
                'barang' => $barangData,
                'message' => 'Data barang berhasil dimuat ('.count($barangData).' items)',
            ]);

        } catch (\Exception $e) {
            \Log::error('Error getting barang from containers by nomor: '.$e->getMessage(), [
                'containers' => $request->containers ?? null,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi error: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Sync penerima and pengirim data to related tables.
     */
    public function syncPenerimaPengirim($id)
    {
        try {
            \DB::beginTransaction();
            $tt = TandaTerimaLcl::findOrFail($id);
            $penerima = \Illuminate\Support\Str::limit($tt->nama_penerima, 255, '');
            $pengirim = \Illuminate\Support\Str::limit($tt->nama_pengirim, 255, '');

            $updatedCounts = [];

            // 1. Prospek
            $prospeks = \App\Models\Prospek::where('keterangan', 'like', '%Tanda Terima Tanpa Surat Jalan: '.$tt->nomor_tanda_terima.'%')->get();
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
                    \DB::table('prospek')->where('id', $prospek->id)->update($updateData);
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
                    $naikKapalCounts = \DB::table('naik_kapal')->whereIn('prospek_id', $prospekIds)->update($updateData);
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
                $q = \DB::table('manifests')->where('nomor_tanda_terima', $tt->nomor_tanda_terima);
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
                $blCounts = \DB::table('bls')->whereIn('prospek_id', $prospekIds)->update($updateData);
            }

            \DB::commit();

            return redirect()->back()->with('success', "Data penerima dan pengirim berhasil disinkronisasi: Prospek ($prospekCounts), Naik Kapal ($naikKapalCounts), Manifest ($manifestCounts), BL ($blCounts).");
        } catch (\Exception $e) {
            \DB::rollBack();

            return redirect()->back()->with('error', 'Gagal melakukan sinkronisasi: '.$e->getMessage());
        }
    }

    /**
     * Sync sealed container to Prospek
     */
    public function syncProspek(Request $request)
    {
        try {
            $request->validate([
                'nomor_kontainer' => 'required|string|max:255',
                'nomor_seal' => 'required|string|max:255',
                'tanggal_seal' => 'nullable|date',
            ]);

            // Cek apakah sudah ada prospek
            $existingProspek = Prospek::where('nomor_kontainer', $request->nomor_kontainer)
                ->where('no_seal', $request->nomor_seal)
                ->first();

            if ($existingProspek) {
                return redirect()->back()
                    ->with('success', "Prospek untuk kontainer {$request->nomor_kontainer} sudah ada (ID: {$existingProspek->id}).");
            }

            // Ambil data dari pivot
            $pivotRecords = TandaTerimaLclKontainerPivot::where('nomor_kontainer', $request->nomor_kontainer)
                ->where('nomor_seal', $request->nomor_seal)
                ->with(['tandaTerima.items'])
                ->get();

            if ($pivotRecords->isEmpty()) {
                return redirect()->back()
                    ->with('error', "Data stuffing untuk kontainer {$request->nomor_kontainer} dengan seal {$request->nomor_seal} tidak ditemukan.");
            }

            // Ambil data pertama
            $firstPivot = $pivotRecords->first();
            $tanggal = $request->tanggal_seal ?? $firstPivot->tanggal_seal ?? now();

            // Hitung total
            $totalVolume = $pivotRecords->sum(function ($pivot) {
                return $pivot->tandaTerima ? $pivot->tandaTerima->items->sum('meter_kubik') : 0;
            });

            $totalTon = $pivotRecords->sum(function ($pivot) {
                return $pivot->tandaTerima ? $pivot->tandaTerima->items->sum('tonase') : 0;
            });

            // Kumpulkan info
            $ptPengirimList = $pivotRecords->map(function ($pivot) {
                return $pivot->tandaTerima ? $pivot->tandaTerima->nama_pengirim : null;
            })->filter()->unique()->implode(', ');

            $ptPengirimList = \Illuminate\Support\Str::limit($ptPengirimList, 255, '');

            $barangList = $pivotRecords->map(function ($pivot) {
                if (! $pivot->tandaTerima || ! $pivot->tandaTerima->items) {
                    return null;
                }

                return $pivot->tandaTerima->items->pluck('nama_barang')->filter()->unique()->implode(', ');
            })->filter()->unique()->implode(', ');

            if (strlen($barangList) > 2000) {
                $barangList = substr($barangList, 0, 1997).'...';
            }

            // Cari tujuan terbanyak atau pertama
            $tujuan = $pivotRecords->map(function ($pivot) {
                return $pivot->tandaTerima && $pivot->tandaTerima->tujuanPengiriman ? $pivot->tandaTerima->tujuanPengiriman->nama_tujuan : null;
            })->filter()->mode()[0] ?? ($pivotRecords->first()->tandaTerima->tujuanPengiriman->nama_tujuan ?? '-');

            // Create prospek
            $prospek = Prospek::create([
                'no_surat_jalan' => \Illuminate\Support\Str::limit($pivotRecords->pluck('tandaTerima.nomor_tanda_terima')->filter()->unique()->implode(', '), 255, '') ?: null,
                'tanggal' => $tanggal,
                'nomor_kontainer' => \Illuminate\Support\Str::limit($request->nomor_kontainer, 255, ''),
                'no_seal' => \Illuminate\Support\Str::limit($request->nomor_seal, 255, ''),
                'ukuran' => $firstPivot->size_kontainer ? (strpos($firstPivot->size_kontainer, '20') !== false ? '20' : '40') : null,
                'tipe' => $firstPivot->tipe_kontainer,
                'pt_pengirim' => $ptPengirimList ?: null,
                'barang' => $barangList ?: 'LCL',
                'total_volume' => $totalVolume,
                'total_ton' => $totalTon,
                'kuantitas' => $pivotRecords->count(),
                'tujuan_pengiriman' => \Illuminate\Support\Str::limit($tujuan, 255, ''),
                'status' => Prospek::STATUS_AKTIF,
                'keterangan' => 'Synced from LCL Stuffing',
                'created_by' => Auth::id(),
            ]);

            return redirect()->back()
                ->with('success', "✓ Berhasil sinkronisasi Prospek untuk kontainer {$request->nomor_kontainer} (ID: {$prospek->id}).");

        } catch (\Exception $e) {
            \Log::error('Error syncing prospek: '.$e->getMessage());

            return redirect()->back()
                ->with('error', 'Gagal sinkronisasi: '.$e->getMessage());
        }
    }

    /**
     * Sync sealed container LCL stuffing to Manifest
     */
    public function syncManifest(Request $request)
    {
        try {
            $request->validate([
                'nomor_kontainer' => 'required|string|max:255',
                'nomor_seal' => 'required|string|max:255',
                'nama_kapal' => 'required|string|max:255',
                'no_voyage' => 'required|string|max:255',
            ]);

            $nomorKontainer = $request->nomor_kontainer;
            $nomorSeal = $request->nomor_seal;
            $namaKapal = $request->nama_kapal;
            $noVoyage = $request->no_voyage;

            // Find related Prospek
            $prospek = Prospek::where('nomor_kontainer', $nomorKontainer)
                ->where('no_seal', $nomorSeal)
                ->first();

            if ($prospek) {
                $prospek->update([
                    'nama_kapal' => $namaKapal,
                    'no_voyage' => $noVoyage,
                ]);
            }

            // Get LCL pivot records
            $pivotRecords = TandaTerimaLclKontainerPivot::where('nomor_kontainer', $nomorKontainer)
                ->where('nomor_seal', $nomorSeal)
                ->with(['tandaTerima.items', 'tandaTerima.term'])
                ->get();

            if ($pivotRecords->isEmpty()) {
                return redirect()->back()
                    ->with('error', "Data stuffing untuk kontainer {$nomorKontainer} dengan seal {$nomorSeal} tidak ditemukan.");
            }

            $successCount = 0;

            if ($prospek && in_array($prospek->tipe, ['FCL', 'FCL Booking'])) {
                $tandaTerimaPertama = $pivotRecords->first()->tandaTerima;

                $manifest = new \App\Models\Manifest;
                $manifest->nomor_kontainer = $nomorKontainer;
                $manifest->no_seal = $nomorSeal;
                $manifest->tipe_kontainer = $prospek->tipe;
                $manifest->size_kontainer = $pivotRecords->first()->size_kontainer;
                $manifest->nama_kapal = $namaKapal;
                $manifest->no_voyage = $noVoyage;

                $manifest->nomor_tanda_terima = $pivotRecords->map(function ($p) {
                    return $p->tandaTerima ? $p->tandaTerima->nomor_tanda_terima : null;
                })->filter()->implode(', ');

                $manifest->pengirim = $tandaTerimaPertama ? $tandaTerimaPertama->nama_pengirim : null;
                $manifest->penerima = $tandaTerimaPertama ? $tandaTerimaPertama->nama_penerima : null;
                $manifest->alamat_pengirim = $tandaTerimaPertama ? $tandaTerimaPertama->alamat_pengirim : null;
                $manifest->alamat_penerima = $tandaTerimaPertama ? $tandaTerimaPertama->alamat_penerima : null;
                $manifest->alamat_pengiriman = $tandaTerimaPertama ? $tandaTerimaPertama->alamat_penerima : null;
                $manifest->contact_person = $tandaTerimaPertama ? $tandaTerimaPertama->contact_person : null;

                $totalVolume = 0;
                $totalTonnage = 0;
                $totalKoli = 0;
                $namaBarangItems = collect();
                $satuans = collect();

                foreach ($pivotRecords as $pivot) {
                    if ($tt = $pivot->tandaTerima) {
                        $totalVolume += $tt->items->sum('meter_kubik');
                        $totalTonnage += $tt->items->sum('tonase');
                        $totalKoli += $tt->total_koli;
                        $namaBarangItems->push($tt->items->pluck('nama_barang')->filter()->implode(', '));
                        $satuans = $satuans->merge($tt->items->pluck('satuan')->filter());
                    }
                }

                $manifest->nama_barang = $namaBarangItems->filter()->implode(', ') ?: ($prospek->barang ?? 'LCL');
                $manifest->volume = $totalVolume;
                $manifest->tonnage = $totalTonnage;
                $manifest->kuantitas = $totalKoli;

                $uniqueSatuan = $satuans->unique();
                if ($uniqueSatuan->count() === 1) {
                    $manifest->satuan = $uniqueSatuan->first();
                } elseif ($uniqueSatuan->count() > 1) {
                    $manifest->satuan = 'PKGS';
                }

                $manifest->pelabuhan_muat = $prospek->pelabuhan_asal ?? null;
                $manifest->pelabuhan_bongkar = $prospek->tujuan_pengiriman ?? null;
                $manifest->tanggal_berangkat = $prospek->tanggal_muat ?? now();
                $manifest->penerimaan = $tandaTerimaPertama ? $tandaTerimaPertama->tanggal_tanda_terima : null;
                $manifest->term = ($tandaTerimaPertama && $tandaTerimaPertama->term) ? ($tandaTerimaPertama->term instanceof \App\Models\Term ? $tandaTerimaPertama->term->kode : $tandaTerimaPertama->term) : null;
                $manifest->prospek_id = $prospek->id;

                $lastManifest = \App\Models\Manifest::whereNotNull('nomor_bl')->orderBy('id', 'desc')->first();
                if ($lastManifest && $lastManifest->nomor_bl) {
                    preg_match('/\d+/', $lastManifest->nomor_bl, $matches);
                    $lastNumber = isset($matches[0]) ? intval($matches[0]) : 0;
                    $manifest->nomor_bl = 'MNF-'.str_pad($lastNumber + 1, 6, '0', STR_PAD_LEFT);
                } else {
                    $manifest->nomor_bl = 'MNF-000001';
                }

                $manifest->created_by = Auth::id();
                $manifest->updated_by = Auth::id();
                $manifest->save();
                $successCount++;
            } else {
                foreach ($pivotRecords as $pivot) {
                    $tandaTerima = $pivot->tandaTerima;
                    if (! $tandaTerima) {
                        continue;
                    }

                    // Create new Manifest
                    $manifest = new \App\Models\Manifest;
                    $manifest->nomor_kontainer = $nomorKontainer;
                    $manifest->no_seal = $nomorSeal;
                    $manifest->tipe_kontainer = 'LCL';
                    $manifest->size_kontainer = $pivot->size_kontainer;
                    $manifest->nama_kapal = $namaKapal;
                    $manifest->no_voyage = $noVoyage;
                    $manifest->nomor_tanda_terima = $tandaTerima->nomor_tanda_terima;
                    $manifest->pengirim = $tandaTerima->nama_pengirim;
                    $manifest->penerima = $tandaTerima->nama_penerima;
                    $manifest->alamat_pengirim = $tandaTerima->alamat_pengirim;
                    $manifest->alamat_penerima = $tandaTerima->alamat_penerima;
                    $manifest->alamat_pengiriman = $tandaTerima->alamat_penerima;
                    $manifest->contact_person = $tandaTerima->contact_person;

                    $namaBarangItems = $tandaTerima->items->pluck('nama_barang')->filter()->implode(', ');
                    $manifest->nama_barang = $namaBarangItems ?: ($prospek->barang ?? 'LCL');
                    $manifest->volume = $tandaTerima->items->sum('meter_kubik');
                    $manifest->tonnage = $tandaTerima->items->sum('tonase');
                    $manifest->kuantitas = $tandaTerima->total_koli;

                    $units = $tandaTerima->items->pluck('satuan')->unique()->filter();
                    if ($units->count() === 1) {
                        $manifest->satuan = $units->first();
                    } elseif ($units->count() > 1) {
                        $manifest->satuan = 'PKGS';
                    }

                    $manifest->pelabuhan_muat = $prospek->pelabuhan_asal ?? null;
                    $manifest->pelabuhan_bongkar = $prospek->tujuan_pengiriman ?? null;
                    $manifest->tanggal_berangkat = $prospek->tanggal_muat ?? now();
                    $manifest->penerimaan = $tandaTerima->tanggal_tanda_terima;
                    $manifest->term = $tandaTerima->term ? ($tandaTerima->term instanceof \App\Models\Term ? $tandaTerima->term->kode : $tandaTerima->term) : null;

                    if ($prospek) {
                        $manifest->prospek_id = $prospek->id;
                    }

                    // Generate nomor BL (following standard pattern in app)
                    $lastManifest = \App\Models\Manifest::whereNotNull('nomor_bl')->orderBy('id', 'desc')->first();
                    if ($lastManifest && $lastManifest->nomor_bl) {
                        preg_match('/\d+/', $lastManifest->nomor_bl, $matches);
                        $lastNumber = isset($matches[0]) ? intval($matches[0]) : 0;
                        $manifest->nomor_bl = 'MNF-'.str_pad($lastNumber + 1, 6, '0', STR_PAD_LEFT);
                    } else {
                        $manifest->nomor_bl = 'MNF-000001';
                    }

                    $manifest->created_by = Auth::id();
                    $manifest->updated_by = Auth::id();
                    $manifest->save();
                    $successCount++;
                }
            }

            // Run auto-update nomor urut for this voyage if ship/voyage info exists
            if ($prospek && $prospek->nama_kapal && $prospek->no_voyage) {
                try {
                    $normalizedKapal = strtoupper(trim(str_replace('.', '', $prospek->nama_kapal)));
                    $normalizedKapal = str_replace('  ', ' ', $normalizedKapal);
                    $noVoyage = trim($prospek->no_voyage);

                    $manifests = \App\Models\Manifest::whereRaw("UPPER(REPLACE(REPLACE(nama_kapal, '.', ''), '  ', ' ')) = ?", [$normalizedKapal])
                        ->where('no_voyage', $noVoyage)
                        ->orderBy('id', 'asc')
                        ->get();

                    $fclCounter = 1;
                    $lclCounter = 1;

                    foreach ($manifests as $m) {
                        $isCargo = (
                            (! empty($m->tipe_kontainer) && stripos($m->tipe_kontainer, 'Cargo') !== false) ||
                            (! empty($m->size_kontainer) && stripos($m->size_kontainer, 'Cargo') !== false)
                        );
                        $isLcl = (
                            (! empty($m->tipe_kontainer) && stripos($m->tipe_kontainer, 'LCL') !== false) ||
                            (! empty($m->size_kontainer) && stripos($m->size_kontainer, 'LCL') !== false)
                        );

                        if ($isCargo) {
                            $m->nomor_urut = null;
                        } elseif ($isLcl) {
                            $m->nomor_urut = $lclCounter++;
                        } else {
                            $m->nomor_urut = $fclCounter++;
                        }
                        $m->save();
                    }
                } catch (\Exception $ex) {
                    \Log::error('Error auto-updating nomor urut during syncManifest: '.$ex->getMessage());
                }
            }

            $msg = "✓ Berhasil mengirim {$successCount} LCL ke Manifest.";

            return redirect()->back()->with('success', $msg);

        } catch (\Exception $e) {
            \Log::error('Error syncing to manifest: '.$e->getMessage());

            return redirect()->back()->with('error', 'Gagal mengirim ke Manifest: '.$e->getMessage());
        }
    }
}

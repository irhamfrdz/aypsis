<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\LangsirBatam;
use App\Models\MasterChasisBatam;
use App\Models\MasterPricelistLangsirBatam;
use App\Models\MasterPricelistLoloBatam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LangsirBatamController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:langsir-batam-view')->only(['index', 'show']);
        $this->middleware('permission:langsir-batam-create')->only(['create', 'store', 'storeBulk']);
        $this->middleware('permission:langsir-batam-update')->only(['edit', 'update']);
        $this->middleware('permission:langsir-batam-delete')->only(['destroy', 'bulkDelete']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->get('search', '');
        $tanggal_dari = $request->get('tanggal_dari', '');
        $tanggal_sampai = $request->get('tanggal_sampai', '');

        $query = LangsirBatam::with('user');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('no_transaksi', 'like', "%{$search}%")
                    ->orWhere('no_surat_jalan', 'like', "%{$search}%")
                    ->orWhere('no_kontainer', 'like', "%{$search}%")
                    ->orWhere('supir', 'like', "%{$search}%");
            });
        }

        if ($tanggal_dari) {
            $query->whereDate('tanggal', '>=', $tanggal_dari);
        }
        if ($tanggal_sampai) {
            $query->whereDate('tanggal', '<=', $tanggal_sampai);
        }

        $langsirs = $query->orderBy('tanggal', 'desc')->paginate(15);

        // Fetch container sizes for auto-fill in bulk insert
        $stockContainers = \App\Models\StockKontainer::whereNotNull('nomor_seri_gabungan')->pluck('ukuran', 'nomor_seri_gabungan')->toArray();
        $containers = \App\Models\Kontainer::whereNotNull('nomor_seri_gabungan')->pluck('ukuran', 'nomor_seri_gabungan')->toArray();
        $containerSizesRaw = array_merge($containers, $stockContainers);

        $containerSizes = [];
        foreach ($containerSizesRaw as $no => $size) {
            // Normalize size format, e.g. "20" to "20FT"
            $normalizedSize = trim($size);
            if (is_numeric($normalizedSize)) {
                $normalizedSize .= 'FT';
            }
            $containerSizes[strtoupper(trim($no))] = strtoupper($normalizedSize);
        }

        $tarifLoloBatam = MasterPricelistLoloBatam::aktif()->orderByDesc('id')->get(['size', 'tarif'])
            ->unique('size')->mapWithKeys(fn ($tarif) => [(string) $tarif->size => (int) $tarif->tarif]);

        $tarifLangsirBatam = MasterPricelistLangsirBatam::activeTariffs();

        return view('langsir-batam.index', compact('langsirs', 'search', 'tanggal_dari', 'tanggal_sampai', 'containerSizes', 'tarifLoloBatam', 'tarifLangsirBatam'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $no_transaksi = LangsirBatam::generateNoTransaksi();
        $supirs = Karyawan::where('status', 'active')
            ->whereIn('cabang', ['BTM', 'BATAM'])
            ->where(function ($q) {
                $q->where('pekerjaan', 'LIKE', '%supir%')
                    ->orWhere('divisi', 'LIKE', '%supir%')
                    ->orWhere('divisi', 'SUPIR');
            })
            ->orderBy('nama_panggilan', 'asc')
            ->get();

        $kontainers = \App\Models\Kontainer::select('nomor_seri_gabungan as no_kontainer', 'ukuran as size')->get();
        $stock_kontainers = \App\Models\StockKontainer::select('nomor_seri_gabungan as no_kontainer', 'ukuran as size')->get();
        $all_kontainers = $kontainers->concat($stock_kontainers)->unique('no_kontainer')->sortBy('no_kontainer');

        $locations = ['SRIMAS', 'PELABUHAN', 'TPK/RTG'];
        $gudangs = \App\Models\Gudang::where('status', 'aktif')->orderBy('nama_gudang')->get();
        $chasisBatams = MasterChasisBatam::orderBy('kode')->get(['id', 'kode']);

        $operatorLolos = Karyawan::whereNull('tanggal_berhenti')
            ->where(function ($query) {
                $query->where('pekerjaan', 'like', '%FORKLIFT%')
                    ->orWhere('pekerjaan', 'like', '%CRANE%')
                    ->orWhere('pekerjaan', 'like', '%ALAT BERAT%');
            })
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'pekerjaan']);

        $tarifLoloBatam = MasterPricelistLoloBatam::aktif()->orderByDesc('id')->get(['size', 'tarif'])
            ->unique('size')->mapWithKeys(fn ($tarif) => [(string) $tarif->size => (int) $tarif->tarif]);

        $tarifLangsirBatam = MasterPricelistLangsirBatam::activeTariffs();
        $locations = collect($locations)->merge($tarifLangsirBatam->flatMap(fn ($tariff) => [$tariff->dari, $tariff->ke]))
            ->reject(fn ($location) => $location === '*')->unique()->values();

        return view('langsir-batam.create', compact('no_transaksi', 'supirs', 'all_kontainers', 'locations', 'gudangs', 'chasisBatams', 'operatorLolos', 'tarifLoloBatam', 'tarifLangsirBatam'));
    }

    public function getContainerManifestHistory(Request $request)
    {
        $no_kontainer = $request->input('no_kontainer');
        if (! $no_kontainer) {
            return response()->json(['success' => false, 'message' => 'No kontainer provided']);
        }

        $manifests = \App\Models\Manifest::where('nomor_kontainer', $no_kontainer)
            ->orderBy('tanggal_berangkat', 'asc')
            ->get();

        if ($manifests->isNotEmpty()) {
            $data = $manifests->map(function ($manifest) {
                return [
                    'nama_kapal' => $manifest->nama_kapal,
                    'no_voyage' => $manifest->no_voyage,
                    'tanggal_berangkat' => $manifest->tanggal_berangkat ? $manifest->tanggal_berangkat->format('d-m-Y') : null,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Manifest not found']);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->merge(['biaya_lolo' => str_replace('.', '', (string) $request->input('biaya_lolo', '0'))]);
        $validated = $request->validate([
            'no_surat_jalan' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('langsir_batams', 'no_surat_jalan')->whereNull('deleted_at'),
            ],
            'tanggal' => 'required|date',
            'no_kontainer' => 'required|string',
            'size' => 'required|string',
            'no_seal' => 'nullable|string',
            'dari' => 'nullable|string',
            'ke' => 'nullable|string',
            'no_plat' => 'nullable|string',
            ...$this->chasisRules(true),
            'supir' => 'nullable|string',
            'biaya' => 'nullable|numeric|min:0',
            'biaya_lolo' => 'nullable|numeric|min:0',
            'keterangan' => 'nullable|string',
            'status' => 'required|string',
            'ob_dalam_pelabuhan' => 'nullable|boolean',
            'gudang_tujuan_id' => 'required|exists:gudangs,id',
            'menggunakan_lolo' => 'required|in:ya,tidak,1,0,true,false',
            ...$this->loloOperatorRules($request),
        ], [
            'no_surat_jalan.unique' => 'Nomor Surat Jalan sudah terdaftar.',
            'menggunakan_lolo.required' => 'Pilihan Menggunakan LOLO wajib dipilih (Ya atau Tidak).',
            'menggunakan_lolo.in' => 'Pilihan Menggunakan LOLO harus bernilai Ya atau Tidak.',
        ]);

        $validated['input_by'] = Auth::id();
        $this->resolveChasis($validated);
        $validated['ob_dalam_pelabuhan'] = $request->has('ob_dalam_pelabuhan');
        $validated['menggunakan_lolo'] = in_array(strtolower((string) $request->input('menggunakan_lolo')), ['ya', '1', 'true'], true);
        $this->normalizeLoloOperator($validated);
        if (! $validated['menggunakan_lolo']) {
            $validated['biaya_lolo'] = 0;
            $validated['operator_lolo_1_id'] = null;
            $validated['operator_lolo_2_id'] = null;
        }

        if ($validated['ob_dalam_pelabuhan']) {
            $validated['dari'] = 'PELABUHAN';
            $validated['ke'] = 'PELABUHAN';
        } else {
            if (empty($validated['dari']) || empty($validated['ke'])) {
                return redirect()->back()->withErrors(['dari' => 'Lokasi asal dan tujuan wajib diisi jika bukan OB Dalam Pelabuhan.'])->withInput();
            }
        }

        $this->fillMissingLangsirBiaya($validated);
        $langsir = LangsirBatam::createWithAutomaticNumber($validated);
        $validated['no_transaksi'] = $langsir->no_transaksi;

        if ($request->filled('no_kontainer') && $request->filled('gudang_tujuan_id')) {
            $stockKontainer = \App\Models\StockKontainer::where('nomor_seri_gabungan', $request->no_kontainer)
                ->where('status', '!=', 'inactive')
                ->first();

            if ($stockKontainer) {
                $stockKontainer->update(['gudangs_id' => $request->gudang_tujuan_id]);
            }
        }

        // Log to HistoryKontainer
        $tipeKontainer = 'kontainer';
        if (\App\Models\StockKontainer::where('nomor_seri_gabungan', $validated['no_kontainer'])->exists()) {
            $tipeKontainer = 'stock';
        }

        $asalGudang = \App\Models\Gudang::where('nama_gudang', 'like', trim($validated['dari']))->first();
        $tujuanGudang = \App\Models\Gudang::find($validated['gudang_tujuan_id']);
        $namaTujuan = $tujuanGudang ? $tujuanGudang->nama_gudang : $validated['ke'];

        $obSuffix = $validated['ob_dalam_pelabuhan'] ? ' [OB Dalam Pelabuhan]' : '';

        \App\Models\HistoryKontainer::create([
            'nomor_kontainer' => $validated['no_kontainer'],
            'tipe_kontainer' => $tipeKontainer,
            'jenis_kegiatan' => 'Langsir',
            'tanggal_kegiatan' => $validated['tanggal'],
            'asal_gudang_id' => $asalGudang?->id,
            'gudang_id' => $validated['gudang_tujuan_id'],
            'keterangan' => "Langsir ({$validated['status']}) dari {$validated['dari']} ke {$namaTujuan}{$obSuffix} [No Transaksi: {$validated['no_transaksi']}].".($validated['keterangan'] ? " Ket: {$validated['keterangan']}" : ''),
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('langsir-batam.index')->with('success', 'Data Langsir Batam berhasil disimpan.');
    }

    public function storeBulk(Request $request)
    {
        $rows = $request->input('rows', []);

        if (empty($rows)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada data yang dikirim.',
            ], 422);
        }

        $successCount = 0;
        $errors = [];
        $tarifLangsirBatam = null;

        $knownContainerNumbers = collect([
            ...\App\Models\StockKontainer::whereNotNull('nomor_seri_gabungan')->pluck('nomor_seri_gabungan')->all(),
            ...\App\Models\Kontainer::whereNotNull('nomor_seri_gabungan')->pluck('nomor_seri_gabungan')->all(),
        ])->map(fn ($number) => strtoupper(trim($number)))->flip();

        // Map valid karyawans (separated by division) and kendaraans to validate and auto-correct bulk data
        $supirMap = [];
        $karyawanSupirs = \App\Models\Karyawan::where('divisi', 'supir')->get(['id', 'nama_panggilan', 'nama_lengkap', 'plat']);
        foreach ($karyawanSupirs as $k) {
            if ($k->nama_panggilan) {
                $supirMap[strtolower(trim($k->nama_panggilan))] = $k;
            }
            if ($k->nama_lengkap) {
                $supirMap[strtolower(trim($k->nama_lengkap))] = $k;
            }
        }

        $allKendaraansMap = [];
        foreach (\App\Models\Mobil::all(['nomor_polisi']) as $m) {
            if ($m->nomor_polisi) {
                $allKendaraansMap[strtolower(trim(str_replace(' ', '', $m->nomor_polisi)))] = $m->nomor_polisi;
            }
        }

        $chasisBatamByKode = MasterChasisBatam::all()->keyBy(fn ($chasis) => strtolower(trim($chasis->kode)));

        $gudangMap = [];
        foreach (\App\Models\Gudang::where('status', 'aktif')->get() as $g) {
            $gudangMap[strtolower(trim($g->nama_gudang))] = $g->id;
        }

        // Map existing no_surat_jalan in DB for uniqueness check
        $existingSjList = LangsirBatam::whereNotNull('no_surat_jalan')
            ->pluck('no_surat_jalan')
            ->map(fn ($sj) => strtoupper(trim($sj)))
            ->toArray();
        $existingSjMap = array_flip($existingSjList);
        $seenBatchSj = [];

        try {
            DB::beginTransaction();

            foreach ($rows as $index => $row) {
                $rowNumber = $index + 1;

                if (empty($row['tanggal']) || empty($row['no_kontainer']) || empty($row['size'])) {
                    $errors[] = "Baris {$rowNumber}: Tanggal, No Kontainer, dan Size wajib diisi.";

                    continue;
                }

                $containerNumber = trim($row['no_kontainer']);
                if (! $knownContainerNumbers->has(strtoupper($containerNumber))) {
                    $errors[] = "Baris {$rowNumber}: Nomor kontainer '{$containerNumber}' tidak ditemukan di Master Stock Kontainer maupun Master Kontainer.";

                    continue;
                }
                $row['no_kontainer'] = $containerNumber;

                // Validasi Unik Nomor Surat Jalan jika diisi
                if (! empty($row['no_surat_jalan'])) {
                    $noSuratJalanTrim = trim($row['no_surat_jalan']);
                    $sjKey = strtoupper($noSuratJalanTrim);

                    if (isset($seenBatchSj[$sjKey])) {
                        $prevRow = $seenBatchSj[$sjKey];
                        $errors[] = "Baris {$rowNumber}: Nomor Surat Jalan '{$noSuratJalanTrim}' duplikat dengan baris {$prevRow} pada input massal.";

                        continue;
                    }

                    if (isset($existingSjMap[$sjKey])) {
                        $errors[] = "Baris {$rowNumber}: Nomor Surat Jalan '{$noSuratJalanTrim}' sudah terdaftar di database.";

                        continue;
                    }

                    $seenBatchSj[$sjKey] = $rowNumber;
                }

                $obDalamPelabuhan = (strtolower(trim($row['ob_dalam_pelabuhan'] ?? '')) === 'ya');

                if (! $obDalamPelabuhan && (empty($row['dari']) || empty($row['ke']))) {
                    $errors[] = "Baris {$rowNumber}: Dari dan Ke wajib diisi jika bukan OB Dalam Pelabuhan.";

                    continue;
                }

                // Cek Gudang Tujuan
                if (empty($row['gudang_tujuan'])) {
                    $errors[] = "Baris {$rowNumber}: Gudang Tujuan wajib diisi.";

                    continue;
                }

                $gudangKey = strtolower(trim($row['gudang_tujuan']));
                if (isset($gudangMap[$gudangKey])) {
                    $row['gudang_tujuan_id'] = $gudangMap[$gudangKey];
                } else {
                    $errors[] = "Baris {$rowNumber}: Gudang '{$row['gudang_tujuan']}' tidak ditemukan atau tidak aktif.";

                    continue;
                }

                // Check Supir in Master Karyawan (divisi supir)
                if (! empty($row['supir'])) {
                    $supirKey = strtolower(trim($row['supir']));
                    if (isset($supirMap[$supirKey])) {
                        $row['supir'] = $supirMap[$supirKey]->nama_panggilan ?: $supirMap[$supirKey]->nama_lengkap;
                        // Auto fill plat if not provided
                        if (empty($row['no_plat']) && $supirMap[$supirKey]->plat) {
                            $row['no_plat'] = $supirMap[$supirKey]->plat;
                        }
                    } else {
                        $errors[] = "Baris {$rowNumber}: Supir '{$row['supir']}' tidak terdaftar di Master Karyawan dengan divisi Supir.";

                        continue;
                    }
                }

                // Check No Plat in Master Kendaraan and auto-correct formatting
                if (! empty($row['no_plat'])) {
                    $platClean = strtolower(trim(str_replace(' ', '', $row['no_plat'])));
                    if (isset($allKendaraansMap[$platClean])) {
                        $row['no_plat'] = $allKendaraansMap[$platClean];
                    } else {
                        $errors[] = "Baris {$rowNumber}: No Plat '{$row['no_plat']}' tidak terdaftar di Master Mobil.";

                        continue;
                    }
                }

                $sumberChasis = strtoupper(trim((string) ($row['sumber_chasis'] ?? '')));
                $inputChasis = trim((string) ($row['no_chasis'] ?? ''));
                if (! in_array($sumberChasis, ['AYP', 'PB'], true) || $inputChasis === '' || mb_strlen($inputChasis) > 255) {
                    $errors[] = "Baris {$rowNumber}: Sumber chasis harus AYP/PB dan No. KIR/No. Chasis wajib diisi (maksimal 255 karakter).";

                    continue;
                }

                $chasisMobilId = null;
                $noChasis = $inputChasis;
                if ($sumberChasis === 'AYP') {
                    $masterChasis = $chasisBatamByKode->get(strtolower($inputChasis));
                    if (! $masterChasis) {
                        $errors[] = "Baris {$rowNumber}: No. Chasis AYP '{$inputChasis}' tidak terdaftar di Master Chasis Batam.";

                        continue;
                    }

                    $noChasis = $masterChasis->kode;
                }

                $rawLolo = strtolower(trim((string) ($row['menggunakan_lolo'] ?? '')));
                if ($rawLolo === '') {
                    $errors[] = "Baris {$rowNumber}: Kolom Menggunakan LOLO wajib diisi ('Ya' atau 'Tidak').";

                    continue;
                } elseif (! in_array($rawLolo, ['ya', 'tidak', '1', '0', 'true', 'false'], true)) {
                    $errors[] = "Baris {$rowNumber}: Kolom Menggunakan LOLO bernilai '{$row['menggunakan_lolo']}'. Harus 'Ya' atau 'Tidak'.";

                    continue;
                }

                $usesLolo = in_array($rawLolo, ['ya', '1', 'true'], true);
                $operatorIds = [];
                $biayaLolo = 0;
                if ($usesLolo) {
                    foreach ([1, 2] as $operatorNumber) {
                        $name = trim((string) ($row['operator_lolo_'.$operatorNumber] ?? ''));
                        if ($name === '') {
                            continue;
                        }
                        $matches = Karyawan::whereNull('tanggal_berhenti')
                            ->where(fn ($query) => $query->where('pekerjaan', 'like', '%FORKLIFT%')
                                ->orWhere('pekerjaan', 'like', '%CRANE%')->orWhere('pekerjaan', 'like', '%ALAT BERAT%'))
                            ->where(fn ($query) => $query->whereRaw('LOWER(TRIM(nama_lengkap)) = ?', [mb_strtolower($name)])
                                ->orWhereRaw('LOWER(TRIM(nama_panggilan)) = ?', [mb_strtolower($name)]))->pluck('id');
                        if ($matches->count() !== 1) {
                            $errors[] = "Baris {$rowNumber}: Operator LOLO {$operatorNumber} harus menggunakan nama operator aktif yang cocok tepat satu karyawan (Forklift/Crane/Alat Berat).";
                            continue 2;
                        }
                        $operatorIds[$operatorNumber] = $matches->first();
                    }
                    if (isset($operatorIds[1], $operatorIds[2]) && $operatorIds[1] === $operatorIds[2]) {
                        $errors[] = "Baris {$rowNumber}: Operator LOLO 1 dan 2 harus berbeda.";
                        continue;
                    }
                    $rawBiaya = trim((string) ($row['biaya_lolo'] ?? ''));
                    if ($rawBiaya === '') {
                        $size = preg_replace('/[^0-9]/', '', $row['size']);
                        $tarif = MasterPricelistLoloBatam::aktif()->where('size', $size)->orderByDesc('id')->value('tarif');
                        if ($tarif === null) {
                            $errors[] = "Baris {$rowNumber}: Tarif LOLO ukuran {$size} belum tersedia. Isi Biaya LOLO secara manual.";
                            continue;
                        }
                        $biayaLolo = (float) $tarif * count($operatorIds);
                    } else {
                        $amount = str_ireplace(['Rp', '.', ' '], '', $rawBiaya);
                        if (! ctype_digit($amount)) {
                            $errors[] = "Baris {$rowNumber}: Biaya LOLO harus berupa angka rupiah nol atau lebih.";
                            continue;
                        }
                        $biayaLolo = (float) $amount;
                    }
                }

                $biayaLangsir = floatval(str_replace(['Rp', '.', ',', ' '], '', $row['biaya'] ?? 0));
                if ($biayaLangsir == 0) {
                    $tarifLangsirBatam ??= MasterPricelistLangsirBatam::activeTariffs();
                    $biayaLangsir = MasterPricelistLangsirBatam::resolveTariff(
                        $tarifLangsirBatam, $row['dari'] ?? null, $row['ke'] ?? null,
                        $row['size'], $row['status'] ?? 'FULL', $obDalamPelabuhan, $row['gudang_tujuan'] ?? null
                    ) ?? 0;
                }

                $dataInsert = [
                    'no_surat_jalan' => ! empty($row['no_surat_jalan']) ? trim($row['no_surat_jalan']) : null,
                    'tanggal' => $row['tanggal'],
                    'no_kontainer' => $row['no_kontainer'],
                    'size' => $row['size'],
                    'no_seal' => $row['no_seal'] ?? null,
                    'dari' => $obDalamPelabuhan ? 'PELABUHAN' : $row['dari'],
                    'ke' => $obDalamPelabuhan ? 'PELABUHAN' : $row['ke'],
                    'gudang_tujuan_id' => $row['gudang_tujuan_id'],
                    'supir' => $row['supir'] ?? null,
                    'no_plat' => $row['no_plat'] ?? null,
                    'sumber_chasis' => $sumberChasis,
                    'chasis_mobil_id' => $chasisMobilId,
                    'no_chasis' => $noChasis,
                    'biaya' => $biayaLangsir,
                    'keterangan' => $row['keterangan'] ?? null,
                    'status' => strtoupper(trim($row['status'] ?? 'FULL')),
                    'ob_dalam_pelabuhan' => $obDalamPelabuhan,
                    'menggunakan_lolo' => $usesLolo,
                    'operator_lolo_1_id' => $operatorIds[1] ?? null,
                    'operator_lolo_2_id' => $operatorIds[2] ?? null,
                    'tipe_operator_lolo' => $usesLolo ? 'AYP' : null,
                    'biaya_lolo' => $biayaLolo,
                    'input_by' => Auth::id(),
                ];

                $langsir = LangsirBatam::createWithAutomaticNumber($dataInsert);
                $dataInsert['no_transaksi'] = $langsir->no_transaksi;

                // Update Stock Kontainer if exists
                $stockKontainer = \App\Models\StockKontainer::where('nomor_seri_gabungan', $dataInsert['no_kontainer'])
                    ->where('status', '!=', 'inactive')
                    ->first();

                if ($stockKontainer) {
                    $stockKontainer->update(['gudangs_id' => $dataInsert['gudang_tujuan_id']]);
                }

                // Log to HistoryKontainer
                $tipeKontainer = $stockKontainer ? 'stock' : 'kontainer';
                $asalGudang = \App\Models\Gudang::where('nama_gudang', 'like', trim($dataInsert['dari']))->first();
                $tujuanGudang = \App\Models\Gudang::find($dataInsert['gudang_tujuan_id']);
                $namaTujuan = $tujuanGudang ? $tujuanGudang->nama_gudang : $dataInsert['ke'];
                $obSuffix = $dataInsert['ob_dalam_pelabuhan'] ? ' [OB Dalam Pelabuhan]' : '';

                \App\Models\HistoryKontainer::create([
                    'nomor_kontainer' => $dataInsert['no_kontainer'],
                    'tipe_kontainer' => $tipeKontainer,
                    'jenis_kegiatan' => 'Langsir',
                    'tanggal_kegiatan' => $dataInsert['tanggal'],
                    'asal_gudang_id' => $asalGudang?->id,
                    'gudang_id' => $dataInsert['gudang_tujuan_id'],
                    'keterangan' => "Langsir ({$dataInsert['status']}) dari {$dataInsert['dari']} ke {$namaTujuan}{$obSuffix} [No Transaksi: {$dataInsert['no_transaksi']}].".($dataInsert['keterangan'] ? " Ket: {$dataInsert['keterangan']}" : ''),
                    'created_by' => Auth::id(),
                ]);

                $successCount++;
            }

            if (! empty($errors)) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Terdapat kesalahan pada sebagian data. Seluruh proses dibatalkan.',
                    'errors' => $errors,
                ], 422);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Berhasil menyimpan {$successCount} data Langsir Batam massal.",
                'redirect' => route('langsir-batam.index'),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $langsir = LangsirBatam::with('user')->findOrFail($id);

        return view('langsir-batam.show', compact('langsir'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $langsir = LangsirBatam::findOrFail($id);
        $supirs = Karyawan::where('status', 'active')
            ->whereIn('cabang', ['BTM', 'BATAM'])
            ->where(function ($q) {
                $q->where('pekerjaan', 'LIKE', '%supir%')
                    ->orWhere('divisi', 'LIKE', '%supir%')
                    ->orWhere('divisi', 'SUPIR');
            })
            ->orderBy('nama_panggilan', 'asc')
            ->get();

        $kontainers = \App\Models\Kontainer::select('nomor_seri_gabungan as no_kontainer', 'ukuran as size')->get();
        $stock_kontainers = \App\Models\StockKontainer::select('nomor_seri_gabungan as no_kontainer', 'ukuran as size')->get();
        $all_kontainers = $kontainers->concat($stock_kontainers)->unique('no_kontainer')->sortBy('no_kontainer');

        $locations = ['SRIMAS', 'PELABUHAN', 'TPK/RTG'];
        $chasisBatams = MasterChasisBatam::orderBy('kode')->get(['id', 'kode']);

        $operatorLolos = Karyawan::whereNull('tanggal_berhenti')
            ->where(function ($query) {
                $query->where('pekerjaan', 'like', '%FORKLIFT%')
                    ->orWhere('pekerjaan', 'like', '%CRANE%')
                    ->orWhere('pekerjaan', 'like', '%ALAT BERAT%');
            })
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'pekerjaan']);

        $tarifLoloBatam = MasterPricelistLoloBatam::aktif()->orderByDesc('id')->get(['size', 'tarif'])
            ->unique('size')->mapWithKeys(fn ($tarif) => [(string) $tarif->size => (int) $tarif->tarif]);

        $tarifLangsirBatam = MasterPricelistLangsirBatam::activeTariffs();
        $locations = collect($locations)->merge($tarifLangsirBatam->flatMap(fn ($tariff) => [$tariff->dari, $tariff->ke]))
            ->reject(fn ($location) => $location === '*')->unique()->values();

        return view('langsir-batam.edit', compact('langsir', 'supirs', 'all_kontainers', 'locations', 'chasisBatams', 'operatorLolos', 'tarifLoloBatam', 'tarifLangsirBatam'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $langsir = LangsirBatam::findOrFail($id);

        $request->merge(['biaya_lolo' => str_replace('.', '', (string) $request->input('biaya_lolo', '0'))]);

        $validated = $request->validate([
            'no_surat_jalan' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('langsir_batams', 'no_surat_jalan')->ignore($langsir->id)->whereNull('deleted_at'),
            ],
            'tanggal' => 'required|date',
            'no_kontainer' => 'required|string',
            'size' => 'required|string',
            'no_seal' => 'nullable|string',
            'dari' => 'nullable|string',
            'ke' => 'nullable|string',
            'no_plat' => 'nullable|string',
            ...$this->chasisRules(false),
            'supir' => 'nullable|string',
            'biaya' => 'nullable|numeric|min:0',
            'biaya_lolo' => 'nullable|numeric|min:0',
            'keterangan' => 'nullable|string',
            'status' => 'required|string',
            'ob_dalam_pelabuhan' => 'nullable|boolean',
            'menggunakan_lolo' => 'required|in:ya,tidak,1,0,true,false',
            ...$this->loloOperatorRules($request),
        ], [
            'no_surat_jalan.unique' => 'Nomor Surat Jalan sudah terdaftar.',
            'menggunakan_lolo.required' => 'Pilihan Menggunakan LOLO wajib dipilih (Ya atau Tidak).',
            'menggunakan_lolo.in' => 'Pilihan Menggunakan LOLO harus bernilai Ya atau Tidak.',
        ]);

        $this->resolveChasis($validated);
        $validated['ob_dalam_pelabuhan'] = $request->has('ob_dalam_pelabuhan');
        $validated['menggunakan_lolo'] = in_array(strtolower((string) $request->input('menggunakan_lolo')), ['ya', '1', 'true'], true);
        $this->normalizeLoloOperator($validated);
        if (! $validated['menggunakan_lolo']) {
            $validated['biaya_lolo'] = 0;
            $validated['operator_lolo_1_id'] = null;
            $validated['operator_lolo_2_id'] = null;
        }

        if ($validated['ob_dalam_pelabuhan']) {
            $validated['dari'] = 'PELABUHAN';
            $validated['ke'] = 'PELABUHAN';
        } else {
            if (empty($validated['dari']) || empty($validated['ke'])) {
                return redirect()->back()->withErrors(['dari' => 'Lokasi asal dan tujuan wajib diisi jika bukan OB Dalam Pelabuhan.'])->withInput();
            }
        }

        $this->fillMissingLangsirBiaya($validated);
        $langsir->update($validated);

        // Update HistoryKontainer
        $tipeKontainer = 'kontainer';
        if (\App\Models\StockKontainer::where('nomor_seri_gabungan', $validated['no_kontainer'])->exists()) {
            $tipeKontainer = 'stock';
        }

        $asalGudang = \App\Models\Gudang::where('nama_gudang', 'like', trim($validated['dari']))->first();

        $obSuffix = $validated['ob_dalam_pelabuhan'] ? ' [OB Dalam Pelabuhan]' : '';

        $history = \App\Models\HistoryKontainer::where('keterangan', 'like', "%[No Transaksi: {$langsir->no_transaksi}]%")->first();
        if ($history) {
            $tujuanGudang = \App\Models\Gudang::find($history->gudang_id);
            $namaTujuan = $tujuanGudang ? $tujuanGudang->nama_gudang : $validated['ke'];
            $history->update([
                'nomor_kontainer' => $validated['no_kontainer'],
                'tipe_kontainer' => $tipeKontainer,
                'tanggal_kegiatan' => $validated['tanggal'],
                'asal_gudang_id' => $asalGudang?->id,
                'keterangan' => "Langsir ({$validated['status']}) dari {$validated['dari']} ke {$namaTujuan}{$obSuffix} [No Transaksi: {$langsir->no_transaksi}].".($validated['keterangan'] ? " Ket: {$validated['keterangan']}" : ''),
            ]);
        } else {
            \App\Models\HistoryKontainer::create([
                'nomor_kontainer' => $validated['no_kontainer'],
                'tipe_kontainer' => $tipeKontainer,
                'jenis_kegiatan' => 'Langsir',
                'tanggal_kegiatan' => $validated['tanggal'],
                'asal_gudang_id' => $asalGudang?->id,
                'keterangan' => "Langsir ({$validated['status']}) dari {$validated['dari']} ke {$validated['ke']}{$obSuffix} [No Transaksi: {$langsir->no_transaksi}].".($validated['keterangan'] ? " Ket: {$validated['keterangan']}" : ''),
                'created_by' => Auth::id(),
            ]);
        }

        return redirect()->route('langsir-batam.index')->with('success', 'Data Langsir Batam berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $langsir = LangsirBatam::findOrFail($id);

        $langsir->deletePermanently();

        return redirect()->route('langsir-batam.index')->with('success', 'Data Langsir Batam berhasil dihapus.');
    }

    /**
     * Remove multiple resources from storage.
     */
    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:langsir_batams,id',
        ]);

        $langsirs = LangsirBatam::whereIn('id', $request->ids)->get();

        foreach ($langsirs as $langsir) {
            $langsir->deletePermanently();
        }

        return redirect()->route('langsir-batam.index')->with('success', count($request->ids).' Data Langsir Batam berhasil dihapus.');
    }

    private function fillMissingLangsirBiaya(array &$validated): void
    {
        if (isset($validated['biaya'])) {
            return;
        }

        $validated['biaya'] = MasterPricelistLangsirBatam::resolveTariff(
            MasterPricelistLangsirBatam::activeTariffs(), $validated['dari'] ?? null, $validated['ke'] ?? null,
            $validated['size'], $validated['status'], $validated['ob_dalam_pelabuhan']
        );
        if ($validated['biaya'] === null) {
            throw \Illuminate\Validation\ValidationException::withMessages(['biaya' => 'Tarif Langsir tidak tersedia. Isi biaya secara manual.']);
        }
    }

    private function loloOperatorRules(Request $request): array
    {
        $usesLolo = in_array(strtolower((string) $request->input('menggunakan_lolo')), ['ya', '1', 'true'], true);
        $ayp = $usesLolo && $request->input('tipe_operator_lolo') === 'AYP';
        $vendor = $usesLolo && $request->input('tipe_operator_lolo') === 'VENDOR';

        return [
            'tipe_operator_lolo' => [Rule::requiredIf($usesLolo), 'nullable', 'in:AYP,VENDOR'],
            'operator_lolo_vendor' => [Rule::requiredIf($vendor), 'nullable', 'string', 'max:255'],
            'operator_lolo_1_id' => ['nullable', 'different:operator_lolo_2_id', 'exists:karyawans,id'],
            'operator_lolo_2_id' => ['nullable', 'different:operator_lolo_1_id', 'exists:karyawans,id'],
        ];
    }

    private function normalizeLoloOperator(array &$validated): void
    {
        if (! $validated['menggunakan_lolo']) {
            $validated['tipe_operator_lolo'] = null;
            $validated['operator_lolo_vendor'] = null;
        } elseif ($validated['tipe_operator_lolo'] === 'VENDOR') {
            $validated['operator_lolo_vendor'] = trim($validated['operator_lolo_vendor']);
            $validated['operator_lolo_1_id'] = null;
            $validated['operator_lolo_2_id'] = null;
        } else {
            $validated['operator_lolo_vendor'] = null;
        }
    }

    private function chasisRules(bool $required): array
    {
        return [
            'sumber_chasis' => [$required ? 'required' : 'nullable', Rule::in(['AYP', 'PB'])],
            'no_chasis_ayp' => ['nullable', 'string', 'max:50', 'required_if:sumber_chasis,AYP', Rule::exists('master_chasis_batams', 'kode')],
            'no_chasis_pb' => ['nullable', 'string', 'max:255', 'required_if:sumber_chasis,PB'],
        ];
    }

    private function resolveChasis(array &$validated): void
    {
        if (($validated['sumber_chasis'] ?? null) === 'AYP') {
            $validated['no_chasis'] = trim($validated['no_chasis_ayp']);
            $validated['chasis_mobil_id'] = null;
        } elseif (($validated['sumber_chasis'] ?? null) === 'PB') {
            $validated['chasis_mobil_id'] = null;
            $validated['no_chasis'] = trim($validated['no_chasis_pb']);
        } else {
            $validated['chasis_mobil_id'] = null;
            $validated['no_chasis'] = null;
        }

        unset($validated['no_chasis_ayp'], $validated['no_chasis_pb']);
    }
}

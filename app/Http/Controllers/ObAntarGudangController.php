<?php

namespace App\Http\Controllers;

use App\Models\Gudang;
use App\Models\HistoryKontainer;
use App\Models\Karyawan;
use App\Models\Mobil;
use App\Models\Kontainer;
use App\Models\MasterPricelistObAntarGudang;
use App\Models\StockKontainer;
use App\Models\SuratJalan;
use App\Models\TagihanOb;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ObAntarGudangController extends Controller
{
    private const COMBO_BIAYA_20FT_SERVICE = 37500;
    private const COMBO_BIAYA_20FT_TUJUAN_ZONA = 150000;

    private const CKLS_MOBIL_PANJANG_BIAYA_20FT = 250000;

    private const ZONA_MOBIL_PANJANG_BIAYA = 150000;

    private const SEKALIAN_ANTAR_BIAYA = 50000;

    private const DPE_SEKALIAN_ANTAR_BIAYA = 75000;

    private const FORTUNE_LANGSUNG_ANTAR_BIAYA = 150000;

    public function suratJalans(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
        ]);

        $suratJalans = SuratJalan::query()
            ->when(! empty($validated['search']), function ($query) use ($validated) {
                $query->where('no_surat_jalan', 'like', '%'.$validated['search'].'%');
            })
            ->orderByDesc('tanggal_surat_jalan')
            ->orderByDesc('id')
            ->limit(50)
            ->get(['id', 'no_surat_jalan', 'no_kontainer']);

        return response()->json($suratJalans->map(fn ($suratJalan) => [
            'id' => $suratJalan->id,
            'label' => $suratJalan->no_surat_jalan.($suratJalan->no_kontainer ? ' - '.$suratJalan->no_kontainer : ''),
            'url' => route('surat-jalan.show', $suratJalan->id),
        ]));
    }

    /**
     * Return the warehouse where a container was located on a given date.
     */
    public function gudangAsal(Request $request)
    {
        $validated = $request->validate([
            'nomor_kontainer' => 'required|string',
            'tanggal_ob' => 'required|date',
        ]);

        $history = HistoryKontainer::where('nomor_kontainer', $validated['nomor_kontainer'])
            ->whereDate('tanggal_kegiatan', '<=', $validated['tanggal_ob'])
            ->whereNotNull('gudang_id')
            ->orderByDesc('tanggal_kegiatan')
            ->orderByDesc('id')
            ->first();

        return response()->json([
            'gudang_id' => $history?->gudang_id,
            'history_date' => $history?->tanggal_kegiatan?->format('Y-m-d'),
        ]);
    }

    /**
     * Display the index page with kontainer data.
     */
    public function index(Request $request)
    {
        $gudangId = $request->input('gudang_id');

        $gudang = $gudangId ? Gudang::find($gudangId) : null;
        $gudangs = Gudang::orderBy('nama_gudang')->get();

        $comboKontainers = collect();
        foreach (['stock' => StockKontainer::class, 'kontainer' => Kontainer::class] as $source => $model) {
            foreach ($model::query()->whereIn('ukuran', ['20', '20ft', '20 ft'])->get() as $container) {
                $number = $container->nomor_seri_gabungan ?: $container->awalan_kontainer.$container->nomor_seri_kontainer;
                $comboKontainers->push(['key' => $source.':'.$container->id, 'number' => $number]);
            }
        }
        view()->share('comboKontainers', $comboKontainers->sortBy('number'));

        // Build queries with filters
        $search = $request->input('search');
        $filterStatus = $request->input('status');
        $filterUkuran = $request->input('ukuran');
        $filterTipe = $request->input('tipe_kontainer');

        // Query stock_kontainers
        $stockKontainersQuery = StockKontainer::query();
        if ($gudangId) {
            $stockKontainersQuery->where('gudangs_id', $gudangId);
        }

        if ($search) {
            $stockKontainersQuery->where(function ($q) use ($search) {
                $q->where('nomor_seri_gabungan', 'like', "%{$search}%")
                    ->orWhere('awalan_kontainer', 'like', "%{$search}%")
                    ->orWhere('nomor_seri_kontainer', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($filterStatus) {
            $stockKontainersQuery->where('status', $filterStatus);
        }

        if ($filterUkuran) {
            $stockKontainersQuery->where('ukuran', $filterUkuran);
        }

        if ($filterTipe) {
            $stockKontainersQuery->where('tipe_kontainer', $filterTipe);
        }

        $stockKontainers = $stockKontainersQuery->with('gudang')
            ->orderBy('created_at', 'desc')
            ->paginate(50, ['*'], 'stock_page')
            ->appends($request->query());

        // Query kontainers
        $kontainersQuery = Kontainer::query();
        if ($gudangId) {
            $kontainersQuery->where('gudangs_id', $gudangId);
        }

        if ($search) {
            $kontainersQuery->where(function ($q) use ($search) {
                $q->where('nomor_seri_gabungan', 'like', "%{$search}%")
                    ->orWhere('awalan_kontainer', 'like', "%{$search}%")
                    ->orWhere('nomor_seri_kontainer', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($filterStatus) {
            $kontainersQuery->where('status', $filterStatus);
        }

        if ($filterUkuran) {
            $kontainersQuery->where('ukuran', $filterUkuran);
        }

        if ($filterTipe) {
            $kontainersQuery->where('tipe_kontainer', $filterTipe);
        }

        $kontainers = $kontainersQuery->with('gudang')
            ->orderBy('created_at', 'desc')
            ->paginate(50, ['*'], 'kontainer_page')
            ->appends($request->query());

        // Stats
        $stockStatsQuery = StockKontainer::query();
        $kontainerStatsQuery = Kontainer::query();
        if ($gudangId) {
            $stockStatsQuery->where('gudangs_id', $gudangId);
            $kontainerStatsQuery->where('gudangs_id', $gudangId);
        }

        $totalStockKontainers = (clone $stockStatsQuery)->count();
        $totalKontainers = (clone $kontainerStatsQuery)->count();
        $totalAll = $totalStockKontainers + $totalKontainers;

        // Size breakdown
        $stockSizes = (clone $stockStatsQuery)
            ->selectRaw('ukuran, COUNT(*) as total')
            ->groupBy('ukuran')
            ->pluck('total', 'ukuran')
            ->toArray();

        $kontainerSizes = (clone $kontainerStatsQuery)
            ->selectRaw('ukuran, COUNT(*) as total')
            ->groupBy('ukuran')
            ->pluck('total', 'ukuran')
            ->toArray();

        view()->share('obVehiclesByDriver', Mobil::query()->whereNotNull('karyawan_id')->get(['id', 'karyawan_id', 'nomor_polisi'])->groupBy('karyawan_id'));

        // Fetch supirs for the modal
        $supirs = Karyawan::whereRaw('UPPER(divisi) = ?', ['SUPIR'])
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'nama_panggilan', 'plat']);

        // Fetch pricelists for Harga OB logic, including destination-specific rates.
        $pricelists = MasterPricelistObAntarGudang::with('gudangTujuan')
            ->orderBy('size_kontainer')
            ->orderBy('gudang_tujuan_id')
            ->orderBy('status_kontainer')
            ->orderBy('status_service')
            ->get();

        return view('ob-antar-gudang.index', compact(
            'gudang',
            'gudangs',
            'stockKontainers',
            'kontainers',
            'totalStockKontainers',
            'totalKontainers',
            'totalAll',
            'stockSizes',
            'kontainerSizes',
            'search',
            'filterStatus',
            'filterUkuran',
            'filterTipe',
            'supirs',
            'pricelists'
        ));
    }

    /**
     * Store a newly created tagihan ob antar gudang.
     */
    public function storeTagihan(Request $request)
    {
        $validated = $request->validate([
            'tanggal_ob' => 'required|date',
            'nomor_kontainer' => 'required|string',
            'ukuran' => 'required|string',
            'nama_supir' => 'required|string',
            'mobil_id' => 'nullable|integer|exists:mobils,id',
            'pricelist_id' => [
                'nullable',
                Rule::requiredIf(fn () => ! $request->boolean('is_zona_mobil_panjang') && ! $request->boolean('is_ckls_mobil_panjang') && ! $request->boolean('is_sekalian_antar')),
                'exists:master_pricelist_ob_antar_gudang,id',
            ],
            'status_service' => 'required|in:service,non_service',
            'status_kontainer' => [
                'nullable',
                'in:full,empty',
                Rule::requiredIf(fn () => $request->input('status_service') !== 'service'),
            ],
            'is_combo' => 'sometimes|boolean',
            'combo_kontainer' => [Rule::requiredIf(fn () => $request->boolean('is_combo') || $request->boolean('is_zona_mobil_panjang')), 'nullable', 'string'],
            'is_ckls_mobil_panjang' => 'sometimes|boolean',
            'is_zona_mobil_panjang' => 'sometimes|boolean',
            'is_sekalian_antar' => 'sometimes|boolean',
            'is_langsung_antar' => 'sometimes|boolean',
            'nominal' => 'required|numeric|min:0',
            'gudang_id' => 'required|exists:gudangs,id',
            'gudang_tujuan_id' => 'required|exists:gudangs,id',
            'surat_jalan_id' => 'nullable|integer|exists:surat_jalans,id',
            'source' => 'required|in:stock,kontainer',
            'keterangan' => 'nullable|string',
        ]);

        $selectedDriver = Karyawan::where('nama_lengkap', $validated['nama_supir'])->first();
        $selectedMobil = $selectedDriver ? Mobil::where('karyawan_id', $selectedDriver->id)
            ->whereNotNull('nomor_polisi')->where('nomor_polisi', '<>', '')
            ->orderByDesc('id')->first() : null;

        $ukuran = preg_replace('/\s+/', '', str_ireplace('ft', '', $validated['ukuran']));
        $validated['is_combo'] = $request->boolean('is_combo');
        $validated['is_ckls_mobil_panjang'] = $request->boolean('is_ckls_mobil_panjang');
        $validated['is_zona_mobil_panjang'] = $request->boolean('is_zona_mobil_panjang');
        $validated['is_sekalian_antar'] = $request->boolean('is_sekalian_antar');
        $validated['is_langsung_antar'] = $request->boolean('is_langsung_antar');
        $gudangAsalInput = Gudang::find($validated['gudang_id']);
        $isInputZona = $gudangAsalInput && str_contains(mb_strtolower($gudangAsalInput->nama_gudang), 'zona');
        $isInputKgs = $gudangAsalInput && str_contains(mb_strtolower($gudangAsalInput->nama_gudang), 'kgs');
        $isInputSpm = $gudangAsalInput && str_contains(mb_strtolower($gudangAsalInput->nama_gudang), 'spm');
        $isInputDpe = $gudangAsalInput && str_contains(mb_strtolower($gudangAsalInput->nama_gudang), 'dpe');
        $isInputFortune = $gudangAsalInput && str_contains(mb_strtolower($gudangAsalInput->nama_gudang), 'fortune');

        $historyGudangId = HistoryKontainer::where('nomor_kontainer', $validated['nomor_kontainer'])
            ->whereDate('tanggal_kegiatan', '<=', $validated['tanggal_ob'])
            ->whereNotNull('gudang_id')
            ->orderByDesc('tanggal_kegiatan')
            ->orderByDesc('id')
            ->value('gudang_id');

        $historyGudang = $historyGudangId ? Gudang::find($historyGudangId) : null;
        $isHistoryZona = $historyGudang && str_contains(mb_strtolower($historyGudang->nama_gudang), 'zona');
        $isHistoryKgs = $historyGudang && str_contains(mb_strtolower($historyGudang->nama_gudang), 'kgs');
        $isHistoryDpe = $historyGudang && str_contains(mb_strtolower($historyGudang->nama_gudang), 'dpe');
        $isHistoryFortune = $historyGudang && str_contains(mb_strtolower($historyGudang->nama_gudang), 'fortune');
        $isHistorySpm = $historyGudang && str_contains(mb_strtolower($historyGudang->nama_gudang), 'spm');

        $isDepoZona = $isInputZona || $isHistoryZona;
        $isDepoKgs = $isInputKgs || $isHistoryKgs;
        $isDepoDpe = $isInputDpe || $isHistoryDpe;
        $isDepoFortune = $isInputFortune || $isHistoryFortune;
        $isDepoSpm = $isInputSpm || $isHistorySpm;
        $isDepoMobilPanjang = $isDepoZona || $isDepoDpe || $isDepoKgs;

        if ($isInputZona || $isInputKgs || $isInputSpm || $isInputDpe || $isInputFortune) {
            $effectiveGudangId = $validated['gudang_id'];
        } elseif (($isHistoryZona || $isHistoryKgs || $isHistoryDpe || $isHistoryFortune) && ($validated['is_zona_mobil_panjang'] || $validated['is_sekalian_antar'] || $validated['is_langsung_antar'])) {
            $effectiveGudangId = $historyGudangId;
            $gudangAsalInput = $historyGudang;
        } else {
            $effectiveGudangId = $validated['gudang_id'] ?: $historyGudangId;
        }
        $gudangTujuan = Gudang::findOrFail($validated['gudang_tujuan_id']);
        $namaGudangTujuan = mb_strtolower($gudangTujuan->nama_gudang);
        $suratJalanId = str_contains($namaGudangTujuan, 'temas')
            ? ($validated['surat_jalan_id'] ?? null)
            : null;
        $isTemasJkt = str_contains($namaGudangTujuan, 'temas jkt');
        $abaikanStatusKontainer = str_contains($namaGudangTujuan, 'temas')
            && ! $isTemasJkt;

        $isTujuanZona = str_contains($namaGudangTujuan, 'zona');
        $isTujuanKgs = str_contains($namaGudangTujuan, 'kgs');
        $comboBiaya = ($isTujuanZona || $isTujuanKgs) ? self::COMBO_BIAYA_20FT_TUJUAN_ZONA : self::COMBO_BIAYA_20FT_SERVICE;
        if ($validated['is_combo'] && ($ukuran !== '20' || ($validated['status_service'] !== 'service' && ! $isTujuanZona && ! $isTujuanKgs))) {
            return back()->withInput()->with('error', 'Combo hanya tersedia untuk kontainer 20 ft dengan status Service atau tujuan Depo ZONA/KGS.');
        }
        if ($validated['is_ckls_mobil_panjang'] && ($ukuran !== '20' || ! $isTemasJkt)) {
            return back()->withInput()->with('error', 'CKLS menggunakan mobil panjang hanya tersedia untuk kontainer 20 ft dengan tujuan Temas JKT.');
        }
        if ($validated['is_zona_mobil_panjang'] && ! $isDepoMobilPanjang) {
            return back()->withInput()->with('error', 'Tarif mobil panjang hanya tersedia jika gudang asal adalah Depo ZONA, Depo KGS, atau Depo DPE.');
        }
        if ($validated['is_sekalian_antar'] && ! $isDepoMobilPanjang) {
            return back()->withInput()->with('error', 'Tarif sekalian antar hanya tersedia jika gudang asal adalah Depo ZONA, Depo KGS, atau Depo DPE.');
        }
        if ($validated['is_langsung_antar'] && ! ($isDepoFortune || $isDepoSpm)) {
            return back()->withInput()->with('error', 'Tarif langsung antar hanya tersedia jika gudang asal adalah Depo Fortune atau Depo SPM.');
        }
        $activeTariffOptions = collect([
            $validated['is_combo'],
            $validated['is_ckls_mobil_panjang'],
            $validated['is_zona_mobil_panjang'],
            $validated['is_sekalian_antar'],
            $validated['is_langsung_antar'],
        ])->filter()->count();

        if ($activeTariffOptions > 1) {
            return back()->withInput()->with('error', 'Pilih salah satu jenis tarif tambahan.');
        }

        $pricelistDimensions = MasterPricelistObAntarGudang::where('size_kontainer', $ukuran.'ft')
            ->where('status_service', $validated['status_service']);

        if ($validated['status_service'] === 'service') {
            $pricelistDimensions->whereNull('status_kontainer');
            $validated['status_kontainer'] = null;
        } elseif (! $abaikanStatusKontainer) {
            $pricelistDimensions->where('status_kontainer', $validated['status_kontainer']);
        }

        $pricelist = null;
        if (! empty($validated['pricelist_id'])) {
            if ($isInputKgs || ($isDepoKgs && ! $isInputZona && ! $isInputSpm && ! $isInputDpe && ! $isInputFortune)) {
                $destinationPricelists = (clone $pricelistDimensions)
                    ->where(function ($q) use ($gudangAsalInput) {
                        $q->where('gudang_tujuan_id', $gudangAsalInput->id)
                            ->orWhereHas('gudangTujuan', function ($gq) {
                                $gq->where('nama_gudang', 'like', '%kgs%');
                            });
                    })
                    ->pluck('id');

                if ($destinationPricelists->isEmpty()) {
                    $destinationPricelists = (clone $pricelistDimensions)
                        ->where('gudang_tujuan_id', $validated['gudang_tujuan_id'])
                        ->pluck('id');
                }
            } elseif ($isDepoZona && ! $isInputSpm) {
                $destinationPricelists = (clone $pricelistDimensions)
                    ->where(function ($q) use ($gudangAsalInput) {
                        $q->where('gudang_tujuan_id', $gudangAsalInput->id)
                            ->orWhereHas('gudangTujuan', function ($gq) {
                                $gq->where('nama_gudang', 'like', '%zona%');
                            });
                    })
                    ->pluck('id');

                if ($destinationPricelists->isEmpty()) {
                    $destinationPricelists = (clone $pricelistDimensions)
                        ->where('gudang_tujuan_id', $validated['gudang_tujuan_id'])
                        ->pluck('id');
                }
            } elseif ($isInputSpm) {
                $destinationPricelists = (clone $pricelistDimensions)
                    ->where(function ($q) use ($gudangAsalInput) {
                        $q->where('gudang_tujuan_id', $gudangAsalInput->id)
                            ->orWhereHas('gudangTujuan', function ($gq) {
                                $gq->where('nama_gudang', 'like', '%spm%');
                            });
                    })
                    ->pluck('id');

                if ($destinationPricelists->isEmpty()) {
                    $destinationPricelists = (clone $pricelistDimensions)
                        ->where('gudang_tujuan_id', $validated['gudang_tujuan_id'])
                        ->pluck('id');
                }
            } elseif ($isDepoDpe) {
                $destinationPricelists = (clone $pricelistDimensions)
                    ->where(function ($q) use ($gudangAsalInput) {
                        $q->where('gudang_tujuan_id', $gudangAsalInput->id)
                            ->orWhereHas('gudangTujuan', function ($gq) {
                                $gq->where('nama_gudang', 'like', '%dpe%');
                            });
                    })
                    ->pluck('id');

                if ($destinationPricelists->isEmpty()) {
                    $destinationPricelists = (clone $pricelistDimensions)
                        ->where('gudang_tujuan_id', $validated['gudang_tujuan_id'])
                        ->pluck('id');
                }
            } elseif ($isDepoFortune) {
                $destinationPricelists = (clone $pricelistDimensions)
                    ->where(function ($q) use ($gudangAsalInput) {
                        $q->where('gudang_tujuan_id', $gudangAsalInput->id)
                            ->orWhereHas('gudangTujuan', function ($gq) {
                                $gq->where('nama_gudang', 'like', '%fortune%');
                            });
                    })
                    ->pluck('id');

                if ($destinationPricelists->isEmpty()) {
                    $destinationPricelists = (clone $pricelistDimensions)
                        ->where('gudang_tujuan_id', $validated['gudang_tujuan_id'])
                        ->pluck('id');
                }
            } else {
                $destinationPricelists = (clone $pricelistDimensions)
                    ->where('gudang_tujuan_id', $validated['gudang_tujuan_id'])
                    ->pluck('id');
            }

            $pricelistQuery = MasterPricelistObAntarGudang::whereKey($validated['pricelist_id'])
                ->where('size_kontainer', $ukuran.'ft')
                ->where('status_service', $validated['status_service']);
            if ($validated['status_service'] === 'service') {
                $pricelistQuery->whereNull('status_kontainer');
            } elseif (! $abaikanStatusKontainer) {
                $pricelistQuery->where('status_kontainer', $validated['status_kontainer']);
            }
            if ($destinationPricelists->isNotEmpty()) {
                $pricelistQuery->whereIn('id', $destinationPricelists);
            } else {
                $pricelistQuery->whereNull('gudang_tujuan_id');
            }
            $pricelist = $pricelistQuery->first();

            if (! $pricelist || ($destinationPricelists->isNotEmpty() && ! $destinationPricelists->contains($pricelist->id))) {
                return back()->withInput()->with('error', 'Pricelist tidak sesuai dengan ukuran, status, dan gudang tujuan. Tarif khusus tujuan akan digunakan jika tersedia.');
            }
        }

        $comboContainer = null;
        $comboSource = null;
        if ($validated['is_combo'] || $validated['is_zona_mobil_panjang']) {
            [$comboSource, $comboId] = array_pad(explode(':', $validated['combo_kontainer'], 2), 2, null);
            $comboModel = match ($comboSource) { 'stock' => StockKontainer::class, 'kontainer' => Kontainer::class, default => null };
            $comboContainer = $comboModel && ctype_digit((string) $comboId) ? $comboModel::find($comboId) : null;
            $comboNumber = $comboContainer ? ($comboContainer->nomor_seri_gabungan ?: $comboContainer->awalan_kontainer.$comboContainer->nomor_seri_kontainer) : null;
            if (! $comboContainer || preg_replace('/\s+/', '', str_ireplace('ft', '', (string) $comboContainer->ukuran)) !== '20'
                || strcasecmp(trim($comboNumber), trim($validated['nomor_kontainer'])) === 0) {
                throw \Illuminate\Validation\ValidationException::withMessages(['combo_kontainer' => 'Pilih kontainer 20 ft kedua yang berbeda dan terdaftar.']);
            }
        }

        $kgsLongVehiclePrice = null;
        if ($validated['is_zona_mobil_panjang'] && ($isInputKgs || ($isDepoKgs && ! $isInputZona && ! $isInputSpm && ! $isInputDpe && ! $isInputFortune))) {
            $rates = MasterPricelistObAntarGudang::where('size_kontainer', '40ft')
                ->where('status_service', $validated['status_service'])
                ->where('status_kontainer', $validated['status_service'] === 'service' ? null : $validated['status_kontainer'])
                ->whereHas('gudangTujuan', fn ($query) => $query->where('nama_gudang', 'like', '%kgs%'))
                ->get();
            if ($rates->count() !== 1) {
                return back()->withInput()->with('error', 'Pricelist 40 ft Depo KGS untuk status ini belum tersedia atau duplikat. Lengkapi pricelist terlebih dahulu.');
            }
            $kgsLongVehiclePrice = $rates->first()->biaya;
        }

        try {
            DB::beginTransaction();

            $validated['gudang_id'] = $effectiveGudangId;
            $gudangAsal = $gudangAsalInput;

            $comboItems = [$validated];
            if ($comboContainer) {
                $second = $validated;
                $second['nomor_kontainer'] = $comboNumber;
                $second['source'] = $comboSource;
                $second['surat_jalan_id'] = null;
                $second['gudang_id'] = $comboContainer->gudangs_id;
                $comboItems[] = $second;
            }
            foreach ($comboItems as $itemIndex => $item) {
                $validated = $item;
                $gudangAsal = Gudang::find($validated['gudang_id']);
            $tagihan = new TagihanOb;
            $tagihan->tanggal_ob = $validated['tanggal_ob'];
            $tagihan->kapal = 'ANTAR GUDANG';
            $tagihan->voyage = 'ANTAR GUDANG';
            $tagihan->kegiatan = 'ANTAR GUDANG';
            $tagihan->nomor_kontainer = $validated['nomor_kontainer'];
            $tagihan->size_kontainer = $validated['ukuran'];
            $tagihan->nama_supir = $validated['nama_supir'];
            $tagihan->mobil_id = $selectedMobil?->id;
            $tagihan->nomor_polisi = $selectedMobil?->nomor_polisi ?: $selectedDriver?->plat;
            $tagihan->surat_jalan_id = $comboContainer && $validated['nomor_kontainer'] === $comboNumber ? null : $suratJalanId;
            $tagihan->status_kontainer = $validated['status_kontainer'];
            $tagihan->is_combo = $validated['is_combo'];
            $tagihan->is_ckls_mobil_panjang = $validated['is_ckls_mobil_panjang'];
            $tagihan->is_zona_mobil_panjang = $validated['is_zona_mobil_panjang'];
            $tagihan->is_sekalian_antar = $validated['is_sekalian_antar'];
            $tagihan->is_langsung_antar = $validated['is_langsung_antar'];
            $tagihan->barang = 'KOSONGAN / ISI (ANTAR GUDANG)';
            $tagihan->keterangan = $validated['keterangan']
                ?? ('Antar Gudang: '.($gudangAsal->nama_gudang ?? '-').' → '.($gudangTujuan->nama_gudang ?? '-'));
            $tagihan->created_by = Auth::id();

            // Use the selected pricelist as the authoritative OB price.
            $sekalianAntarBiaya = ($isInputDpe || $isHistoryDpe)
                ? self::DPE_SEKALIAN_ANTAR_BIAYA
                : self::SEKALIAN_ANTAR_BIAYA;

            $tagihan->biaya = match (true) {
                $validated['is_langsung_antar'] => self::FORTUNE_LANGSUNG_ANTAR_BIAYA,
                $validated['is_zona_mobil_panjang'] => $kgsLongVehiclePrice ?? self::ZONA_MOBIL_PANJANG_BIAYA,
                $validated['is_sekalian_antar'] => $sekalianAntarBiaya,
                $validated['is_ckls_mobil_panjang'] => self::CKLS_MOBIL_PANJANG_BIAYA_20FT,
                $validated['is_combo'] => $comboBiaya,
                default => $pricelist?->biaya ?? $validated['nominal'],
            };

            if ($comboContainer) {
                $tagihan->nomor_kontainer_kedua = $comboNumber;
                $tagihan->biaya = $validated['is_zona_mobil_panjang'] && $kgsLongVehiclePrice !== null
                    ? $kgsLongVehiclePrice
                    : ($validated['is_combo'] ? $comboBiaya : self::ZONA_MOBIL_PANJANG_BIAYA) * 2;
            }
            if (! $comboContainer || $itemIndex === 0) {
                $tagihan->save();
            }

            // Update gudang_id pada kontainer terkait (pindahkan ke gudang tujuan)
            if ($validated['source'] === 'stock') {
                $stockModel = StockKontainer::where(function ($q) use ($validated) {
                    $q->where('nomor_seri_gabungan', $validated['nomor_kontainer'])
                        ->orWhere(DB::raw('CONCAT(awalan_kontainer, nomor_seri_kontainer)'), $validated['nomor_kontainer']);
                })->first();

                if ($stockModel) {
                    $asalGudangId = $validated['gudang_id'];
                    $stockModel->update(['gudangs_id' => $validated['gudang_tujuan_id']]);

                    // Record history
                    \App\Models\HistoryKontainer::create([
                        'nomor_kontainer' => $validated['nomor_kontainer'],
                        'tipe_kontainer' => 'stock',
                        'jenis_kegiatan' => 'Pindahan Gudang',
                        'tanggal_kegiatan' => $validated['tanggal_ob'],
                        'asal_gudang_id' => $asalGudangId,
                        'gudang_id' => $validated['gudang_tujuan_id'],
                        'keterangan' => 'OB Antar Gudang: '.($gudangAsal->nama_gudang ?? '-').' -> '.($gudangTujuan->nama_gudang ?? '-'),
                        'created_by' => Auth::id(),
                    ]);
                }
            } else {
                $kontainerModel = Kontainer::where(function ($q) use ($validated) {
                    $q->where('nomor_seri_gabungan', $validated['nomor_kontainer'])
                        ->orWhere(DB::raw('CONCAT(awalan_kontainer, nomor_seri_kontainer)'), $validated['nomor_kontainer']);
                })->first();

                if ($kontainerModel) {
                    $asalGudangId = $validated['gudang_id'];
                    $kontainerModel->update(['gudangs_id' => $validated['gudang_tujuan_id']]);

                    // Record history
                    \App\Models\HistoryKontainer::create([
                        'nomor_kontainer' => $validated['nomor_kontainer'],
                        'tipe_kontainer' => 'kontainer',
                        'jenis_kegiatan' => 'Pindahan Gudang',
                        'tanggal_kegiatan' => $validated['tanggal_ob'],
                        'asal_gudang_id' => $asalGudangId,
                        'gudang_id' => $validated['gudang_tujuan_id'],
                        'keterangan' => 'OB Antar Gudang: '.($gudangAsal->nama_gudang ?? '-').' -> '.($gudangTujuan->nama_gudang ?? '-'),
                        'created_by' => Auth::id(),
                    ]);
                }
            }

            }

            DB::commit();

            return redirect()->back()->with('success', $comboContainer
                ? 'Satu tagihan untuk dua kontainer berhasil dibuat. Grand Total Rp '.number_format($tagihan->biaya, 0, ',', '.').'.'
                : 'Tagihan OB Antar Gudang berhasil dibuat. Kontainer '.$validated['nomor_kontainer'].' dipindahkan ke '.($gudangTujuan->nama_gudang ?? 'gudang tujuan').'.');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Gagal membuat tagihan: '.$e->getMessage());
        }
    }
}

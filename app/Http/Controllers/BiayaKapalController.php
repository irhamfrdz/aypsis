<?php

namespace App\Http\Controllers;

use App\Models\BiayaKapal;
use App\Models\BiayaKapalAir;
use App\Models\BiayaKapalBarang;
use App\Models\BiayaKapalLabuhTambat;
use App\Models\BiayaKapalMeratus;
use App\Models\BiayaKapalMeratusStage;
use App\Models\BiayaKapalOperasional;
use App\Models\BiayaKapalPelindo;
use App\Models\BiayaKapalPerijinan;
use App\Models\BiayaKapalPerijinanKarantina;
use App\Models\BiayaKapalPerlengkapan;
use App\Models\BiayaKapalStuffing;
use App\Models\BiayaKapalTanggalBayar;
use App\Models\BiayaKapalTanto;
use App\Models\BiayaKapalTemas;
use App\Models\BiayaKapalTemasStage;
use App\Models\BiayaKapalTkbm;
use App\Models\BiayaKapalTrucking;
use App\Models\Karyawan;
use App\Models\KlasifikasiBiaya;
use App\Models\Manifest;
use App\Models\MasterKapal;
use App\Models\MasterPricelistBiayaStorage;
use App\Models\MasterPricelistFreight;
use App\Models\MasterPricelistLolo;
use App\Models\PricelistBuruh;
use App\Models\PricelistPelindo;
use App\Models\PricelistThc;
use App\Models\PricelistTkbm;
use App\Models\SuratJalan;
use App\Models\TandaTerima;
use App\Models\TandaTerimaLcl;
use App\Models\TandaTerimaTanpaSuratJalan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BiayaKapalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $showBuruhBatamContainers = $request->input('jenis_biaya') === 'KB024'
            && $request->input('lokasi') === 'batam';

        $query = BiayaKapal::with(['klasifikasiBiaya', 'barangDetails.pricelistBuruh', 'operasionalDetails', 'meratusDetails', 'temasDetails', 'tantoDetails']);

        if ($showBuruhBatamContainers) {
            $query->with('buruhBatamDetails');
        }

        // Search functionality
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_kapal', 'like', "%{$search}%")
                    ->orWhere('nomor_invoice', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%")
                    ->orWhere('nominal', 'like', "%{$search}%")
                    ->orWhere('jenis_biaya', 'like', "%{$search}%")
                    ->orWhereHas('klasifikasiBiaya', function ($subQ) use ($search) {
                        $subQ->where('nama', 'like', "%{$search}%")
                            ->orWhere('kode', 'like', "%{$search}%");
                    })
                    ->orWhereHas('buruhBatamDetails', function ($subQ) use ($search) {
                        $subQ->where('kontainer_ids', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by jenis biaya
        if ($request->has('jenis_biaya') && $request->jenis_biaya != '') {
            $query->where('jenis_biaya', $request->jenis_biaya);
        }

        // Filter by lokasi
        if ($request->has('lokasi') && $request->lokasi != '') {
            $query->where('lokasi', $request->lokasi);
        }

        // Filter by tanggal range
        if ($request->filled('start_date')) {
            $query->where('tanggal', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('tanggal', '<=', $request->end_date);
        }

        // Sort by tanggal descending by default
        $query->orderBy('tanggal', 'desc');

        $biayaKapals = $query->paginate(10)->withQueryString();

        // Get all active klasifikasi biaya for filter dropdown
        $klasifikasiBiayas = KlasifikasiBiaya::where('is_active', true)->orderBy('nama')->get();

        return view('biaya-kapal.index', compact('biayaKapals', 'klasifikasiBiayas', 'showBuruhBatamContainers'));
    }

    /**
     * Generate next invoice number
     */
    public function getNextInvoiceNumber()
    {
        try {
            $currentMonth = date('m');
            $currentYear = date('y');
            $prefix = 'BKP';

            // Get last invoice for current month and year (include soft-deleted)
            $lastInvoice = BiayaKapal::withTrashed()
                ->where('nomor_invoice', 'like', "{$prefix}-{$currentMonth}-{$currentYear}-%")
                ->orderByRaw('CAST(SUBSTRING_INDEX(nomor_invoice, "-", -1) AS UNSIGNED) DESC')
                ->first();

            if ($lastInvoice) {
                // Extract running number from last invoice
                $parts = explode('-', $lastInvoice->nomor_invoice);
                $lastNumber = intval(end($parts));
                $newNumber = $lastNumber + 1;
            } else {
                // First invoice of the month
                $newNumber = 1;
            }

            // Format: BKP-MM-YY-NNNNNN
            $invoiceNumber = sprintf('%s-%s-%s-%06d', $prefix, $currentMonth, $currentYear, $newNumber);

            return response()->json([
                'success' => true,
                'invoice_number' => $invoiceNumber,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal generate nomor invoice: '.$e->getMessage(),
            ], 500);
        }
    }

    public function preparePelindoSections(Request $request, array $validated, bool $forcePelindo = false): array
    {
        $isTagihanPelindo = $forcePelindo || KlasifikasiBiaya::where('kode', $validated['jenis_biaya'])
            ->whereRaw('LOWER(nama) LIKE ?', ['%tagihan pelindo%'])
            ->exists();

        $pelindoDetailsToSave = [];
        if ($isTagihanPelindo) {
            $rcOnlyRows = [];
            foreach ($validated['pelindo_sections'] ?? [] as $sectionIndex => $section) {
                if (empty($section['rc'])) {
                    continue;
                }
                foreach ($section['tagihans'] ?? [] as $tagihanIndex => $tagihan) {
                    // The form keeps an empty ordinary bill to carry the RC location.
                    $hasBarangInput = collect($tagihan['barangs'] ?? [])->contains(
                        fn ($barang) => filled($barang['barang'] ?? null) || filled($barang['jumlah'] ?? null)
                    );
                    if (blank($tagihan['jenis_tagihan'] ?? null) && ! $hasBarangInput) {
                        $rcOnlyRows["$sectionIndex.$tagihanIndex"] = true;
                    }
                }
            }
            $rules = [
                'pelindo_sections' => 'required|array|min:1',
                'pelindo_sections.*.kapal' => 'required|string|max:255',
                'pelindo_sections.*.voyage' => 'required|string|max:255',
                'pelindo_sections.*.penumpukan' => 'nullable|boolean',
                'pelindo_sections.*.rc' => 'nullable|array',
                'pelindo_sections.*.rc.*' => 'required|string|size:11',
                'pelindo_sections.*.rc_kegiatan' => 'nullable|array',
                'pelindo_sections.*.rc_kegiatan.*' => 'array',
                'pelindo_sections.*.rc_kegiatan.*.*' => 'required|integer',
                'pelindo_sections.*.rc_hari' => 'nullable|array',
                'pelindo_sections.*.rc_hari.*' => 'array',
                'pelindo_sections.*.rc_hari.*.*' => 'required|integer|min:1|max:4294967295',
                'pelindo_sections.*.tagihans' => 'required|array|min:1',
                'pelindo_sections.*.tagihans.*.jenis_tagihan' => 'required|string|max:255',
                'pelindo_sections.*.tagihans.*.lokasi' => 'required|string|max:255',
                'pelindo_sections.*.tagihans.*.barangs' => 'required|array|min:1',
                'pelindo_sections.*.tagihans.*.barangs.*.barang' => 'required|integer',
                'pelindo_sections.*.tagihans.*.barangs.*.jumlah' => 'required|numeric|min:0.001|max:4294967295|decimal:0,3',
                'pelindo_jumlah_palka' => 'nullable|integer|min:0|max:4294967295',
            ];
            foreach ($rcOnlyRows as $row => $unused) {
                [$sectionIndex, $tagihanIndex] = explode('.', $row);
                $prefix = "pelindo_sections.$sectionIndex.tagihans.$tagihanIndex";
                $rules["$prefix.jenis_tagihan"] = 'nullable|string|max:255';
                $rules["$prefix.barangs"] = 'nullable|array';
                foreach ($validated['pelindo_sections'][$sectionIndex]['tagihans'][$tagihanIndex]['barangs'] ?? [] as $barangIndex => $barang) {
                    $rules["$prefix.barangs.$barangIndex.barang"] = 'nullable|integer';
                    $rules["$prefix.barangs.$barangIndex.jumlah"] = 'nullable|numeric';
                }
            }
            $request->validate($rules);

            $pelindoKapalVoyages = [];
            $selectedPelindoPairs = [];
            $pelindoTotalCents = 0;
            $materaiCents = 0;
            foreach ($validated['pelindo_sections'] as $index => $section) {
                if (! $this->pelindoManifestQuery($section['kapal'], $section['voyage'])->exists()) {
                    throw ValidationException::withMessages([
                        "pelindo_sections.$index.voyage" => 'Kapal dan voyage harus sesuai dengan data manifest.',
                    ]);
                }

                $kapalVoyage = ['kapal' => $section['kapal'], 'voyage' => $section['voyage']];
                $pairKey = $this->normalizePelindoKapal($section['kapal']).'|'.$section['voyage'];
                if (in_array($pairKey, $selectedPelindoPairs, true)) {
                    throw ValidationException::withMessages([
                        "pelindo_sections.$index.voyage" => 'Kapal dan voyage ini sudah dipilih.',
                    ]);
                }
                $selectedPelindoPairs[] = $pairKey;
                $pelindoKapalVoyages[] = $kapalVoyage;

                $selectedJenisTagihan = [];
                foreach ($section['tagihans'] as $tagihanIndex => $tagihan) {
                    if (isset($rcOnlyRows["$index.$tagihanIndex"])) {
                        continue;
                    }
                    if (in_array(strtolower(trim($tagihan['jenis_tagihan'])), ['masa 1', 'masa 1b', 'masa 2', 'masa 3', 'penumpukan', 'rc'], true)) {
                        throw ValidationException::withMessages([
                            "pelindo_sections.$index.tagihans.$tagihanIndex.jenis_tagihan" => 'Gunakan tombol Tagihan Penumpukan atau Tagihan RC untuk menghitung biaya per kontainer.',
                        ]);
                    }
                    if (in_array($tagihan['jenis_tagihan'], $selectedJenisTagihan, true)) {
                        throw ValidationException::withMessages([
                            "pelindo_sections.$index.tagihans.$tagihanIndex.jenis_tagihan" => 'Jenis tagihan ini sudah dipilih untuk kapal tersebut.',
                        ]);
                    }
                    $selectedJenisTagihan[] = $tagihan['jenis_tagihan'];

                    foreach ($tagihan['barangs'] as $barangIndex => $barang) {
                        $pricelist = PricelistPelindo::aktif()
                            ->whereKey($barang['barang'])
                            ->where('kegiatan', $tagihan['jenis_tagihan'])
                            ->where('lokasi', $tagihan['lokasi'])
                            ->first();

                        if (! $pricelist) {
                            throw ValidationException::withMessages([
                                "pelindo_sections.$index.tagihans.$tagihanIndex.barangs.$barangIndex.barang" => 'Barang harus sesuai dengan jenis tagihan dan lokasi pada Pricelist Pelindo yang aktif.',
                            ]);
                        }

                        $quantityMilli = (int) round((float) $barang['jumlah'] * 1000);
                        if ($pricelist->status_kontainer !== 'cargo' && $quantityMilli % 1000 !== 0) {
                            throw ValidationException::withMessages([
                                "pelindo_sections.$index.tagihans.$tagihanIndex.barangs.$barangIndex.jumlah" => 'Jumlah barang selain Cargo harus berupa bilangan bulat.',
                            ]);
                        }

                        $tarifCents = (int) str_replace('.', '', $pricelist->tarif);
                        if ($tarifCents > intdiv(PHP_INT_MAX - 500, $quantityMilli)) {
                            throw ValidationException::withMessages([
                                "pelindo_sections.$index.tagihans.$tagihanIndex.barangs.$barangIndex.biaya" => 'Total biaya melebihi batas nominal yang diperbolehkan.',
                            ]);
                        }
                        $lineCents = intdiv($tarifCents * $quantityMilli + 500, 1000);
                        if ($lineCents > 999999999999900 - $pelindoTotalCents) {
                            throw ValidationException::withMessages([
                                "pelindo_sections.$index.tagihans.$tagihanIndex.barangs.$barangIndex.biaya" => 'Total biaya melebihi batas nominal yang diperbolehkan.',
                            ]);
                        }
                        $pelindoTotalCents += $lineCents;
                        $pelindoDetailsToSave[] = [
                            'nama_kapal' => $section['kapal'],
                            'no_voyage' => $section['voyage'],
                            'jenis_tagihan' => $tagihan['jenis_tagihan'],
                            'lokasi' => $tagihan['lokasi'],
                            'status_kontainer' => $pricelist->status_kontainer,
                            'ukuran' => $pricelist->ukuran,
                            'jumlah' => $barang['jumlah'],
                            'biaya' => $pricelist->tarif,
                        ];
                    }
                }
                if ($request->boolean("pelindo_sections.$index.penumpukan")) {
                    $locations = collect($section['tagihans'])->pluck('lokasi')->unique()->values();
                    if ($locations->count() !== 1 || ! in_array($locations->first(), ['Jakarta', 'Tanjung Pinang'], true)) {
                        throw ValidationException::withMessages(["pelindo_sections.$index.penumpukan" => 'Pilih satu lokasi penumpukan: Jakarta atau Tanjung Pinang.']);
                    }
                    try {
                        $quote = app(\App\Services\PelindoPenumpukanService::class)->quote($section['kapal'], $section['voyage'], $locations->first());
                    } catch (ValidationException $e) {
                        throw ValidationException::withMessages(["pelindo_sections.$index.penumpukan" => $e->validator->errors()->first()]);
                    }
                    if ($quote['containers'] === []) {
                        throw ValidationException::withMessages(["pelindo_sections.$index.penumpukan" => $quote['message'] ?? 'Tidak ditemukan pergerakan CY SUNKEL ke ON BOARD untuk kapal dan voyage ini.']);
                    }
                    if ($quote['total_cents'] > 999999999999900 - $pelindoTotalCents) {
                        throw ValidationException::withMessages(["pelindo_sections.$index.penumpukan" => 'Total penumpukan melebihi batas nominal.']);
                    }
                    $pelindoTotalCents += $quote['total_cents'];
                    array_push($pelindoDetailsToSave, ...$quote['lines']);
                }
                if (! empty($section['rc'])) {
                    $rcLocations = collect($section['tagihans'])->pluck('lokasi')->unique()->values();
                    if ($rcLocations->count() !== 1 || ! in_array($rcLocations->first(), ['Jakarta', 'Tanjung Pinang'], true)) {
                        throw ValidationException::withMessages(["pelindo_sections.$index.rc" => 'Pilih satu lokasi RC: Jakarta atau Tanjung Pinang.']);
                    }
                    try {
                        $rc = app(\App\Services\PelindoRcService::class)->quote($section['kapal'], $section['voyage'], $section['rc'], $rcLocations->first(), $section['rc_kegiatan'] ?? [], $section['rc_hari'] ?? []);
                    } catch (ValidationException $e) {
                        throw ValidationException::withMessages(["pelindo_sections.$index.rc" => $e->validator->errors()->first()]);
                    }
                    if ($rc['total_cents'] > 999999999999900 - $pelindoTotalCents) {
                        throw ValidationException::withMessages(["pelindo_sections.$index.rc" => 'Total biaya RC melebihi batas nominal.']);
                    }
                    $pelindoTotalCents += $rc['total_cents'];
                    if ($rc['total_cents'] > 500000000) {
                        $materaiCents += 1000000;
                    }
                    array_push($pelindoDetailsToSave, ...$rc['lines']);
                }
            }
            $pelindoLocations = collect($validated['pelindo_sections'])
                ->flatMap(fn ($section) => array_column($section['tagihans'], 'lokasi'))
                ->unique()
                ->values();
            if ($pelindoLocations->count() !== 1) {
                throw ValidationException::withMessages([
                    'pelindo_biaya_kebersihan' => 'Pilih satu lokasi yang sama untuk semua jenis tagihan agar tarif Kebersihan dapat ditentukan.',
                ]);
            }

            $isRcOnlyInvoice = $forcePelindo && count($pelindoDetailsToSave) > 0
                && collect($pelindoDetailsToSave)->every(fn ($detail) => $detail['jenis_tagihan'] === 'RC');
            $kebersihanTarif = '0.00';
            if (! $isRcOnlyInvoice) {
                $kebersihanPricelists = PricelistPelindo::aktif()
                    ->whereRaw('LOWER(kegiatan) LIKE ?', ['%kebersihan%'])
                    ->where('lokasi', $pelindoLocations->first())
                    ->get(['tarif']);
                if ($kebersihanPricelists->count() !== 1) {
                    throw ValidationException::withMessages([
                        'pelindo_biaya_kebersihan' => 'Tarif Kebersihan aktif untuk lokasi ini harus tersedia tepat satu pada Pricelist Pelindo.',
                    ]);
                }
                $kebersihanTarif = $kebersihanPricelists->first()->tarif;
            }
            $palkaJumlah = (int) ($request->input('pelindo_jumlah_palka') ?? 0);
            $palkaTarifCents = 0;
            $palkaBiayaCents = 0;
            if ($palkaJumlah > 0) {
                $palkaPricelists = PricelistPelindo::aktif()
                    ->where('status_kontainer', 'palka')
                    ->where('lokasi', $pelindoLocations->first())
                    ->get(['tarif']);

                if ($palkaPricelists->count() !== 1) {
                    throw ValidationException::withMessages([
                        'pelindo_jumlah_palka' => 'Tarif Palka aktif untuk lokasi ini harus tersedia tepat satu pada Pricelist Pelindo.',
                    ]);
                }

                $palkaTarifCents = (int) round((float) $palkaPricelists->first()->tarif * 100);
                if ($palkaTarifCents > 0 && $palkaJumlah > intdiv(PHP_INT_MAX, $palkaTarifCents)) {
                    throw ValidationException::withMessages([
                        'pelindo_jumlah_palka' => 'Total biaya Palka melebihi batas nominal yang diperbolehkan.',
                    ]);
                }
                $palkaBiayaCents = $palkaTarifCents * $palkaJumlah;
            }

            $adminNota = (int) ($validated['pelindo_biaya_admin_nota'] ?? 10000);
            $extraFeesCents = $adminNota * 100 + (int) str_replace('.', '', $kebersihanTarif) + $palkaBiayaCents;
            if ($extraFeesCents > 999999999999900 - $pelindoTotalCents) {
                throw ValidationException::withMessages([
                    'pelindo_biaya_kebersihan' => 'Total biaya melebihi batas nominal yang diperbolehkan.',
                ]);
            }
            $pelindoTotalCents += $extraFeesCents;
            $validated['pelindo_biaya_admin_nota'] = $adminNota;
            $validated['pelindo_biaya_kebersihan'] = $kebersihanTarif;
            $validated['pelindo_jumlah_palka'] = $palkaJumlah;
            $validated['pelindo_biaya_palka'] = sprintf('%d.%02d', intdiv($palkaBiayaCents, 100), $palkaBiayaCents % 100);
            $adjustment = (int) ($validated['pelindo_adjustment'] ?? 0);
            $ppnCents = $request->boolean('pelindo_ppn_active') ? intdiv($pelindoTotalCents * 11 + 50, 100) : 0;
            $validated['ppn'] = sprintf('%d.%02d', intdiv($ppnCents, 100), $ppnCents % 100);
            $validated['pelindo_biaya_materai'] = intdiv($materaiCents, 100);
            $grandTotalCents = $pelindoTotalCents + $ppnCents + $materaiCents + $adjustment * 100;
            if ($grandTotalCents < 0 || $grandTotalCents > 999999999999900) {
                throw ValidationException::withMessages([
                    'pelindo_adjustment' => 'Grand Total harus bernilai nol atau lebih dan tidak melebihi batas nominal.',
                ]);
            }
            $validated['adjustment'] = $adjustment;
            $validated['nama_kapal'] = array_column($pelindoKapalVoyages, 'kapal');
            $validated['no_voyage'] = array_column($pelindoKapalVoyages, 'voyage');
            $validated['nominal'] = sprintf('%d.%02d', intdiv($grandTotalCents, 100), $grandTotalCents % 100);
        } else {
            unset(
                $validated['pelindo_biaya_admin_nota'],
                $validated['pelindo_biaya_kebersihan'],
                $validated['pelindo_jumlah_palka'],
                $validated['pelindo_biaya_palka']
            );
        }

        unset($validated['pelindo_sections'], $validated['pelindo_adjustment'], $validated['pelindo_ppn_active']);
        return [$validated, $pelindoDetailsToSave, $isTagihanPelindo];
    }

    private function normalizePelindoKapal(string $kapal): string
    {
        $normalizedKapal = strtoupper(trim(str_replace('.', '', $kapal)));

        return str_replace('  ', ' ', $normalizedKapal);
    }

    private function pelindoManifestQuery(string $kapal, string $voyage): Builder
    {
        return Manifest::query()
            ->whereRaw("UPPER(REPLACE(REPLACE(TRIM(nama_kapal), '.', ''), '  ', ' ')) = ?", [$this->normalizePelindoKapal($kapal)])
            ->where('no_voyage', $voyage);
    }

    /**
     * Count manifest goods for the selected Pelindo ship and voyage.
     */
    public function getPelindoJumlah(Request $request)
    {
        $data = $request->validate([
            'kapal' => 'required|string|max:255',
            'voyage' => 'required|string|max:255',
        ]);

        $manifests = $this->pelindoManifestQuery($data['kapal'], $data['voyage'])
            ->get(['id', 'nomor_kontainer', 'size_kontainer', 'tipe_kontainer', 'nama_barang', 'tonnage']);

        $groups = [];
        $cargoTonnageMilli = 0;
        foreach ($manifests as $manifest) {
            $size = (string) $manifest->size_kontainer;
            $type = strtoupper(trim((string) $manifest->tipe_kontainer));
            $name = strtoupper(trim((string) $manifest->nama_barang));
            $numbers = preg_split('/[,;\r\n]+/', (string) $manifest->nomor_kontainer);
            $units = collect($numbers)
                ->map(fn ($number) => strtoupper(preg_replace('/\s+/', '', trim($number))))
                ->filter(fn ($number) => $number !== '' && ! in_array($number, ['-', 'N/A', 'NULL'], true))
                ->unique()
                ->values()
                ->all();
            if ($units === []) {
                $units = ['manifest-'.$manifest->id];
            }

            $sizeMatch = preg_match('/(?:^|\D)(20|40)(?:\D|$)/', $size, $matches);
            if ($sizeMatch && $type !== 'CARGO') {
                $isEmpty = str_contains($name, 'EMPTY')
                    || ($type === 'FCL' && (empty($manifest->nomor_kontainer)
                        || str_starts_with(strtoupper((string) $manifest->nomor_kontainer), 'CARGO-')));
                $key = $matches[1].'|'.($isEmpty ? 'empty' : 'full');
                foreach ($units as $unit) {
                    $groups[$key][$unit] = true;
                }
            } else {
                if (is_numeric($manifest->tonnage) && (float) $manifest->tonnage > 0) {
                    $cargoTonnageMilli += (int) round((float) $manifest->tonnage * 1000);
                }
            }

            foreach ([
                'barang_berbahaya' => ['BARANG BERBAHAYA', 'B3'],
                'lpg' => ['LPG'],
                'besi_beton' => ['BESI BETON'],
                'mobil' => ['MOBIL'],
                'alat_berat' => ['ALAT BERAT'],
            ] as $status => $keywords) {
                if (collect($keywords)->contains(fn ($keyword) => str_contains($name, $keyword))) {
                    foreach ($units as $unit) {
                        $groups['|'.$status][$unit] = true;
                    }
                }
            }
        }

        return response()->json([
            'counts' => collect($groups)->map(fn ($units) => count($units))
                ->put('|cargo', $cargoTonnageMilli / 1000),
        ]);
    }

    public function getPelindoPenumpukan(Request $request)
    {
        $data = $request->validate([
            'kapal' => 'required|string|max:255',
            'voyage' => 'required|string|max:255',
            'lokasi' => 'nullable|in:Jakarta,Tanjung Pinang',
        ]);

        return response()->json(app(\App\Services\PelindoPenumpukanService::class)
            ->quote($data['kapal'], $data['voyage'], $data['lokasi'] ?? 'Jakarta'));
    }

    public function getPelindoRc(Request $request)
    {
        $data = $request->validate(['kapal' => 'required|string|max:255', 'voyage' => 'required|string|max:255', 'lokasi' => 'nullable|in:Jakarta,Tanjung Pinang']);

        $service = app(\App\Services\PelindoRcService::class);
        $lokasi = $data['lokasi'] ?? 'Jakarta';
        return response()->json([
            'containers' => $service->containers($data['kapal'], $data['voyage'], $lokasi),
            'activity_mode' => $service->usesActivities($data['voyage'], $lokasi),
            'activities' => $service->activities($data['voyage'], $lokasi),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function pelindoFormData(): array
    {
        $pelindoBarangOptions = PricelistPelindo::aktif()
            ->whereRaw('LOWER(TRIM(kegiatan)) NOT IN (?, ?, ?, ?)', ['masa 1', 'masa 1b', 'masa 2', 'masa 3'])
            ->whereNotNull('status_kontainer')
            ->where('status_kontainer', '!=', '')
            ->whereNotNull('kegiatan')
            ->where('kegiatan', '!=', '')
            ->whereNotNull('lokasi')
            ->where('lokasi', '!=', '')
            ->get(['id', 'kegiatan', 'lokasi', 'status_kontainer', 'ukuran', 'tarif'])
            ->filter(fn ($item) => ! in_array($item->status_kontainer, ['empty', 'full'], true)
                || in_array((string) $item->ukuran, ['20', '40'], true))
            ->map(function ($item) {
                $status = $item->status_kontainer;
                $ukuran = in_array($status, ['empty', 'full'], true) ? (string) $item->ukuran : '';
                $labels = [
                    'barang_berbahaya' => 'Barang Berbahaya',
                    'lpg' => 'LPG',
                    'besi_beton' => 'Besi Beton',
                    'alat_berat' => 'Alat Berat',
                ];

                return [
                    'kegiatan' => $item->kegiatan,
                    'value' => (string) $item->id,
                    'count_key' => $ukuran.'|'.$status,
                    'lokasi' => $item->lokasi,
                    'tarif' => $item->tarif,
                    'label' => ($ukuran ? $ukuran.'ft ' : '').($labels[$status] ?? ucfirst($status)).' — '.$item->formatted_tarif,
                ];
            })
            ->sortBy(fn ($option) => $option['kegiatan'].'|'.$option['label'])
            ->values();

        $pelindoJenisTagihanOptions = $pelindoBarangOptions->pluck('kegiatan')->unique()->values();
        $pelindoLokasiOptions = $pelindoBarangOptions->pluck('lokasi')->filter()->unique()->sort()->values();
        $pelindoKebersihanOptions = PricelistPelindo::aktif()
            ->whereRaw('LOWER(kegiatan) LIKE ?', ['%kebersihan%'])
            ->whereNotNull('lokasi')
            ->get(['id', 'lokasi', 'tarif'])
            ->map(fn ($item) => ['lokasi' => $item->lokasi, 'tarif' => $item->tarif])
            ->values();
        $pelindoPalkaOptions = PricelistPelindo::aktif()
            ->where('status_kontainer', 'palka')
            ->whereNotNull('lokasi')
            ->get(['lokasi', 'tarif'])
            ->map(fn ($item) => ['lokasi' => $item->lokasi, 'tarif' => $item->tarif])
            ->values();

        $pelindoManifestVoyages = $this->pelindoManifestVoyages();

        return compact('pelindoBarangOptions', 'pelindoJenisTagihanOptions', 'pelindoLokasiOptions', 'pelindoKebersihanOptions', 'pelindoPalkaOptions', 'pelindoManifestVoyages');
    }

    public function create()
    {
        extract($this->pelindoFormData());

        // Get list of ships for dropdown
        $kapals = MasterKapal::where('status', 'aktif')
            ->orderBy('nama_kapal')
            ->get();

        // Get active klasifikasi biaya for jenis biaya dropdown
        $klasifikasiBiayas = KlasifikasiBiaya::where('is_active', true)->orderBy('nama')->get();

        // Get active pricelist buruh for barang selection
        $pricelistBuruh = PricelistBuruh::where('is_active', true)->orderBy('barang')->get();

        // Get karyawans for penerima dropdown
        $karyawans = Karyawan::orderBy('nama_lengkap')->get();

        // Get active pricelist biaya dokumen for vendor selection
        $pricelistBiayaDokumen = DB::table('pricelist_biaya_dokumen')
            ->where('status', 'aktif')
            ->orderBy('nama_vendor')
            ->get();

        // Get active pricelist air tawar for biaya air
        $pricelistAirTawar = \App\Models\MasterPricelistAirTawar::orderBy('nama_agen')->get();

        // Get active pricelist TKBM for biaya TKBM barang selection
        $pricelistTkbm = \App\Models\PricelistTkbm::where('status', 'active')->orderBy('nama_barang')->get();

        // Get active pricelist biaya trucking
        $pricelistBiayaTrucking = \App\Models\MasterPricelistBiayaTrucking::where('status', 'aktif')->orderBy('nama_vendor')->get();

        // Get active pricelist labuh tambat
        $pricelistLabuhTambat = \App\Models\MasterPricelistLabuhTambat::where('is_active', true)->orderBy('nama_agen')->get();

        // Get active pricelist OPP/OPT
        $pricelistOppOpt = \App\Models\PricelistOppOpt::where('status', 'Aktif')->orderBy('nama_barang')->get();

        // Get pricelist Buruh Bongkar
        $pricelistBuruhBongkars = \App\Models\PricelistBuruhBongkar::where('status', true)->get();

        $pricelistThcs = \App\Models\PricelistThc::where('status', 'Aktif')
            ->orderBy('vendor')
            ->get();

        // Get pricelist THC vendors (distinct vendor names that are active)
        $pricelistThcVendors = \App\Models\PricelistThc::where('status', 'Aktif')
            ->whereNotNull('vendor')
            ->where('vendor', '!=', '')
            ->select('vendor')
            ->distinct()
            ->orderBy('vendor')
            ->pluck('vendor');

        // Get pricelist Lolo data
        $pricelistLolosData = MasterPricelistLolo::aktif()
            ->get();

        $pricelistLoloVendors = MasterPricelistLolo::aktif()
            ->whereNotNull('vendor')
            ->where('vendor', '!=', '')
            ->select('vendor')
            ->distinct()
            ->orderBy('vendor')
            ->pluck('vendor');

        // Get pricelist Storage data
        $pricelistStoragesData = MasterPricelistBiayaStorage::all();

        // Get pricelist Freight data
        $pricelistFreights = MasterPricelistFreight::where('status', 'Aktif')
            ->orderBy('vendor')
            ->get();

        $pricelistFreightVendors = MasterPricelistFreight::where('status', 'Aktif')
            ->whereNotNull('vendor')
            ->where('vendor', '!=', '')
            ->select('vendor')
            ->distinct()
            ->orderBy('vendor')
            ->pluck('vendor');

        // Get Dokumen Perijinan Kapal for master document names
        $dokumenPerijinans = \App\Models\DokumenPerijinanKapal::where('status_aktif', 1)->orderBy('nama_dokumen')->get();

        // Get pricelist perijinans
        $pricelistPerijinans = \App\Models\PricelistPerijinan::where('status', 'Aktif')->orderBy('lokasi')->get();

        // Get pricelist meratus
        $pricelistMeratus = \App\Models\PricelistMeratus::where('status', 'Aktif')->orderBy('jenis_biaya')->get();

        // Get pricelist temas
        $pricelistTemas = \App\Models\PricelistTemas::where('status', 'Aktif')->orderBy('jenis_biaya')->get();

        // Get pricelist tanto
        $pricelistTanto = \App\Models\PricelistTanto::where('status', 'Aktif')->orderBy('jenis_biaya')->get();

        // Get all active buruh workers
        $allBuruhs = \App\Models\Buruh::where('status', 'aktif')->orderBy('nama')->get();
        $banks = \App\Models\Bank::orderBy('name')->get();
        $allInvoices = BiayaKapal::whereNotNull('nomor_invoice')
            ->where('nomor_invoice', '!=', '')
            ->orderBy('nomor_invoice')
            ->pluck('nomor_invoice')
            ->unique()
            ->values();

        $masterCustomerBuruhs = \App\Models\MasterCustomerBuruh::where('is_active', true)->orderBy('nama_customer')->get();

        $penerimaBuktiPotongPphs = \App\Models\PenerimaBuktiPotongPph::where('is_active', true)
            ->orderBy('nama')->get(['id', 'nama', 'nik_npwp']);

        return view('biaya-kapal.create', compact(
            'pelindoBarangOptions',
            'pelindoJenisTagihanOptions',
            'pelindoLokasiOptions',
            'pelindoKebersihanOptions',
            'pelindoPalkaOptions',
            'pelindoManifestVoyages',
            'masterCustomerBuruhs',
            'penerimaBuktiPotongPphs',
            'kapals',
            'klasifikasiBiayas',
            'pricelistBuruh',
            'karyawans',
            'pricelistBiayaDokumen',
            'pricelistAirTawar',
            'pricelistTkbm',
            'pricelistBiayaTrucking',
            'pricelistLabuhTambat',
            'pricelistOppOpt',
            'pricelistThcs',
            'pricelistThcVendors',
            'pricelistLolosData',
            'pricelistLoloVendors',
            'pricelistStoragesData',
            'pricelistFreights',
            'pricelistFreightVendors',
            'dokumenPerijinans',
            'pricelistPerijinans',
            'pricelistMeratus',
            'pricelistTemas',
            'pricelistTanto',
            'pricelistBuruhBongkars',
            'allBuruhs',
            'banks',
            'allInvoices'
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Clean up all currency and numeric fields before validation
        $data = $request->all();

        // Root fields
        $fieldsToClean = ['nominal', 'ppn', 'pph', 'total_biaya', 'dp', 'sisa_pembayaran', 'pph_dokumen', 'grand_total_dokumen', 'biaya_materai', 'jasa_air', 'pph_air', 'grand_total_air', 'pelindo_adjustment', 'pelindo_biaya_admin_nota'];
        foreach ($fieldsToClean as $field) {
            if (isset($data[$field]) && $data[$field] !== null) {
                $data[$field] = str_replace(',', '.', str_replace('.', '', $data[$field]));
            }
        }

        // Batam Shared fields
        if (isset($data['batam_shared']) && is_array($data['batam_shared'])) {
            if (isset($data['batam_shared']['nominal']) && $data['batam_shared']['nominal'] !== null) {
                $data['batam_shared']['nominal'] = str_replace(',', '.', str_replace('.', '', $data['batam_shared']['nominal']));
            }
            if (isset($data['batam_shared']['adjustment']) && $data['batam_shared']['adjustment'] !== null) {
                $data['batam_shared']['adjustment'] = str_replace(',', '.', str_replace('.', '', $data['batam_shared']['adjustment']));
            }
        }

        // Kapal Sections (Buruh)
        if (isset($data['kapal_sections']) && is_array($data['kapal_sections'])) {
            foreach ($data['kapal_sections'] as &$section) {
                if (isset($section['total_nominal'])) {
                    $section['total_nominal'] = str_replace(',', '.', str_replace('.', '', $section['total_nominal']));
                }
                if (isset($section['dp'])) {
                    $section['dp'] = str_replace(',', '.', str_replace('.', '', $section['dp']));
                }
                if (isset($section['sisa_pembayaran'])) {
                    $section['sisa_pembayaran'] = str_replace(',', '.', str_replace('.', '', $section['sisa_pembayaran']));
                }
                if (isset($section['adjustment'])) {
                    $section['adjustment'] = str_replace(',', '.', str_replace('.', '', $section['adjustment']));
                }
                if (isset($section['nominal_dibayar'])) {
                    $section['nominal_dibayar'] = str_replace(',', '.', str_replace('.', '', $section['nominal_dibayar']));
                }
                if (isset($section['sisa_pembayaran'])) {
                    $section['sisa_pembayaran'] = str_replace(',', '.', str_replace('.', '', $section['sisa_pembayaran']));
                }

                if (isset($section['bank_id']) && ! empty($section['bank_id'])) {
                    if (! is_numeric($section['bank_id'])) {
                        $bankName = trim($section['bank_id']);
                        $bank = \App\Models\Bank::firstOrCreate(
                            ['name' => $bankName],
                            ['code' => 'M'.strtoupper(substr(sha1($bankName), 0, 9))]
                        );
                        $section['bank_id'] = $bank->id;
                    }
                }

                if (isset($section['barang']) && is_array($section['barang'])) {
                    foreach ($section['barang'] as &$barang) {
                        if (isset($barang['jumlah'])) {
                            $barang['jumlah'] = $this->cleanDecimal($barang['jumlah']);
                        }
                    }
                    unset($barang); // CRITICAL: Unset reference to prevent variable reference bug
                }

                if (isset($section['tenaga_kerja']) && is_array($section['tenaga_kerja'])) {
                    foreach ($section['tenaga_kerja'] as &$tk) {
                        if (isset($tk['nominal'])) {
                            $tk['nominal'] = str_replace(',', '.', str_replace('.', '', $tk['nominal']));
                        }
                    }
                    unset($tk);
                }
            }
            unset($section); // CRITICAL: Unset reference to prevent variable reference bug
        }

        // Air Sections
        if (isset($data['air']) && is_array($data['air'])) {
            foreach ($data['air'] as &$section) {
                $numericAir = ['kuantitas', 'harga', 'jasa_air', 'biaya_agen', 'sub_total', 'pph', 'grand_total', 'sub_total_value', 'pph_value', 'grand_total_value'];
                foreach ($numericAir as $f) {
                    if (isset($section[$f]) && is_string($section[$f])) {
                        if (str_contains($section[$f], ',') && ! str_contains($section[$f], '.')) {
                            $section[$f] = str_replace(',', '.', $section[$f]);
                        } elseif (str_contains($section[$f], '.') && str_contains($section[$f], ',')) {
                            $section[$f] = str_replace(',', '.', str_replace('.', '', $section[$f]));
                        } elseif (str_contains($section[$f], '.') && ! str_contains($section[$f], ',')) {
                            if (preg_match('/\.\d{3}($|\.)/', $section[$f]) || substr_count($section[$f], '.') > 1) {
                                $section[$f] = str_replace('.', '', $section[$f]);
                            }
                        }
                    }
                }
            }
            unset($section); // CRITICAL: Unset reference to prevent variable reference bug
        }

        // TKBM Sections
        if (isset($data['tkbm_sections']) && is_array($data['tkbm_sections'])) {
            foreach ($data['tkbm_sections'] as &$section) {
                if (isset($section['total_nominal'])) {
                    $section['total_nominal'] = str_replace(',', '.', str_replace('.', '', $section['total_nominal']));
                }
                if (isset($section['total_sebelum_adjustment'])) {
                    $section['total_sebelum_adjustment'] = str_replace(',', '.', str_replace('.', '', $section['total_sebelum_adjustment']));
                }
                if (isset($section['pph'])) {
                    $section['pph'] = str_replace(',', '.', str_replace('.', '', $section['pph']));
                }
                if (isset($section['pph_percent'])) {
                    $section['pph_percent'] = str_replace(',', '.', str_replace('.', '', $section['pph_percent']));
                }
                if (isset($section['adjustment'])) {
                    $section['adjustment'] = $this->cleanDecimal($section['adjustment']);
                }
                if (isset($section['grand_total'])) {
                    $section['grand_total'] = str_replace(',', '.', str_replace('.', '', $section['grand_total']));
                }

                if (isset($section['barang']) && is_array($section['barang'])) {
                    foreach ($section['barang'] as &$barang) {
                        if (isset($barang['jumlah'])) {
                            $barang['jumlah'] = $this->cleanDecimal($barang['jumlah']);
                        }
                    }
                    unset($barang);
                }
            }
            unset($section);
        }

        // Operasional Sections
        if (isset($data['operasional_sections']) && is_array($data['operasional_sections'])) {
            foreach ($data['operasional_sections'] as &$section) {
                if (isset($section['nominal'])) {
                    $section['nominal'] = str_replace(',', '.', str_replace('.', '', $section['nominal']));
                }
                if (isset($section['total_nominal'])) {
                    $section['total_nominal'] = str_replace(',', '.', str_replace('.', '', $section['total_nominal']));
                }
                if (isset($section['dp'])) {
                    $section['dp'] = str_replace(',', '.', str_replace('.', '', $section['dp']));
                }
                if (isset($section['sisa_pembayaran'])) {
                    $section['sisa_pembayaran'] = str_replace(',', '.', str_replace('.', '', $section['sisa_pembayaran']));
                }
            }
            unset($section);
        }

        // Trucking Sections
        if (isset($data['trucking_sections']) && is_array($data['trucking_sections'])) {
            foreach ($data['trucking_sections'] as &$section) {
                if (isset($section['subtotal'])) {
                    $section['subtotal'] = str_replace(',', '.', str_replace('.', '', $section['subtotal']));
                }
                if (isset($section['pph'])) {
                    $section['pph'] = str_replace(',', '.', str_replace('.', '', $section['pph']));
                }
                if (isset($section['pph_percent'])) {
                    $section['pph_percent'] = str_replace(',', '.', trim((string) $section['pph_percent']));
                    $section['pph_percent'] = (float) $section['pph_percent'] === 0.5 ? 0.5 : 2;
                }
                if (isset($section['adjustment'])) {
                    $section['adjustment'] = str_replace(',', '.', str_replace('.', '', $section['adjustment']));
                    if (! is_numeric($section['adjustment'])) {
                        $section['adjustment'] = 0;
                    }
                }
                if (isset($section['container_adjustments']) && is_array($section['container_adjustments'])) {
                    foreach ($section['container_adjustments'] as &$containerAdjustment) {
                        $containerAdjustment = str_replace(',', '.', str_replace('.', '', (string) $containerAdjustment));
                        $containerAdjustment = is_numeric($containerAdjustment) ? (float) $containerAdjustment : 0;
                    }
                    unset($containerAdjustment);
                }
                if (isset($section['total_biaya'])) {
                    $section['total_biaya'] = str_replace(',', '.', str_replace('.', '', $section['total_biaya']));
                }
                foreach (['total_biaya_20ft', 'total_biaya_40ft'] as $field) {
                    if (isset($section[$field])) {
                        $section[$field] = str_replace(',', '.', str_replace('.', '', $section[$field]));
                    }
                }
            }
            unset($section);
        }

        // Stuffing Sections
        if (isset($data['stuffing_sections']) && is_array($data['stuffing_sections'])) {
            foreach ($data['stuffing_sections'] as &$section) {
                if (isset($section['subtotal'])) {
                    $section['subtotal'] = str_replace(',', '.', str_replace('.', '', $section['subtotal']));
                }
                if (isset($section['pph'])) {
                    $section['pph'] = str_replace(',', '.', str_replace('.', '', $section['pph']));
                }
                if (isset($section['total_biaya'])) {
                    $section['total_biaya'] = str_replace(',', '.', str_replace('.', '', $section['total_biaya']));
                }
            }
            unset($section);
        }

        // THC Sections
        if (isset($data['thc_sections']) && is_array($data['thc_sections'])) {
            foreach ($data['thc_sections'] as &$section) {
                if (isset($section['subtotal'])) {
                    $section['subtotal'] = str_replace(',', '.', str_replace('.', '', $section['subtotal']));
                }
                if (isset($section['pph'])) {
                    $section['pph'] = str_replace(',', '.', str_replace('.', '', $section['pph']));
                }
                if (isset($section['total_biaya'])) {
                    $section['total_biaya'] = str_replace(',', '.', str_replace('.', '', $section['total_biaya']));
                }
            }
            unset($section);
        }

        // DOKUMEN Sections
        if (isset($data['dokumen_sections']) && is_array($data['dokumen_sections'])) {
            foreach ($data['dokumen_sections'] as &$section) {
                if (isset($section['nominal'])) {
                    $section['nominal'] = str_replace(',', '.', str_replace('.', '', $section['nominal']));
                }
                if (isset($section['pph'])) {
                    $section['pph'] = str_replace(',', '.', str_replace('.', '', $section['pph']));
                }
                if (isset($section['total_biaya'])) {
                    $section['total_biaya'] = str_replace(',', '.', str_replace('.', '', $section['total_biaya']));
                }
            }
            unset($section);
        }

        // FREIGHT Sections
        if (isset($data['freight_sections']) && is_array($data['freight_sections'])) {
            foreach ($data['freight_sections'] as &$section) {
                if (isset($section['subtotal'])) {
                    $section['subtotal'] = str_replace(',', '.', str_replace('.', '', $section['subtotal']));
                }
                if (isset($section['biaya_dokumen'])) {
                    $section['biaya_dokumen'] = str_replace(',', '.', str_replace('.', '', $section['biaya_dokumen']));
                }
                if (isset($section['biaya_materai'])) {
                    $section['biaya_materai'] = str_replace(',', '.', str_replace('.', '', $section['biaya_materai']));
                }
                if (isset($section['pph'])) {
                    $section['pph'] = str_replace(',', '.', str_replace('.', '', $section['pph']));
                }
                if (isset($section['total_biaya'])) {
                    $section['total_biaya'] = str_replace(',', '.', str_replace('.', '', $section['total_biaya']));
                }
            }
            unset($section);
        }

        // LOLO Sections
        if (isset($data['lolo_sections']) && is_array($data['lolo_sections'])) {
            foreach ($data['lolo_sections'] as &$section) {
                if (isset($section['subtotal'])) {
                    $section['subtotal'] = str_replace(',', '.', str_replace('.', '', $section['subtotal']));
                }
                if (isset($section['pph'])) {
                    $section['pph'] = str_replace(',', '.', str_replace('.', '', $section['pph']));
                }
                if (isset($section['total_biaya'])) {
                    $section['total_biaya'] = str_replace(',', '.', str_replace('.', '', $section['total_biaya']));
                }
            }
            unset($section);
        }

        // STORAGE Sections
        if (isset($data['storage_sections']) && is_array($data['storage_sections'])) {
            foreach ($data['storage_sections'] as &$section) {
                if (isset($section['subtotal'])) {
                    $section['subtotal'] = str_replace(',', '.', str_replace('.', '', $section['subtotal']));
                }
                if (isset($section['pph'])) {
                    $section['pph'] = str_replace(',', '.', str_replace('.', '', $section['pph']));
                }
                if (isset($section['adjustment'])) {
                    $section['adjustment'] = str_replace(',', '.', str_replace('.', '', $section['adjustment']));
                }
                if (isset($section['total_biaya'])) {
                    $section['total_biaya'] = str_replace(',', '.', str_replace('.', '', $section['total_biaya']));
                }
                if (isset($section['nominal_dibayar'])) {
                    $section['nominal_dibayar'] = str_replace(',', '.', str_replace('.', '', $section['nominal_dibayar']));
                }
                if (isset($section['sisa_pembayaran'])) {
                    $section['sisa_pembayaran'] = str_replace(',', '.', str_replace('.', '', $section['sisa_pembayaran']));
                }
            }
            unset($section);
        }

        // DEMURRAGE Sections
        if (isset($data['demurrage_sections']) && is_array($data['demurrage_sections'])) {
            foreach ($data['demurrage_sections'] as &$section) {
                if (isset($section['subtotal'])) {
                    $section['subtotal'] = str_replace(',', '.', str_replace('.', '', $section['subtotal']));
                }
                if (isset($section['pph'])) {
                    $section['pph'] = str_replace(',', '.', str_replace('.', '', $section['pph']));
                }
                if (isset($section['adjustment'])) {
                    $section['adjustment'] = str_replace(',', '.', str_replace('.', '', $section['adjustment']));
                }
                if (isset($section['total_biaya'])) {
                    $section['total_biaya'] = str_replace(',', '.', str_replace('.', '', $section['total_biaya']));
                }
            }
            unset($section);
        }

        // Biaya Umum Sections Cleaning
        if (isset($data['umum_sections']) && is_array($data['umum_sections'])) {
            foreach ($data['umum_sections'] as &$section) {
                if (isset($section['nominal']) && is_string($section['nominal'])) {
                    $section['nominal'] = str_replace(',', '.', str_replace('.', '', $section['nominal']));
                }
                if (isset($section['pph']) && is_string($section['pph'])) {
                    $section['pph'] = str_replace(',', '.', str_replace('.', '', $section['pph']));
                }
            }
            unset($section);
        }

        // Perijinan Sections Cleaning
        if (isset($data['perijinan_sections']) && is_array($data['perijinan_sections'])) {
            foreach ($data['perijinan_sections'] as &$section) {
                $numericPerijinan = ['jumlah_biaya', 'sub_total', 'grand_total', 'karantina_nominal'];
                foreach ($numericPerijinan as $f) {
                    if (isset($section[$f]) && is_string($section[$f])) {
                        $section[$f] = str_replace(',', '.', str_replace('.', '', $section[$f]));
                    }
                }
                if (isset($section['items']) && is_array($section['items'])) {
                    foreach ($section['items'] as &$item) {
                        if (isset($item['tarif'])) {
                            $item['tarif'] = str_replace(',', '.', str_replace('.', '', $item['tarif']));
                        }
                    }
                    unset($item);
                }
                if (isset($section['karantina_items']) && is_array($section['karantina_items'])) {
                    foreach ($section['karantina_items'] as &$item) {
                        if (isset($item['nominal'])) {
                            $item['nominal'] = str_replace(',', '.', str_replace('.', '', $item['nominal']));
                        }
                    }
                    unset($item);
                }
            }
            unset($section);
        }

        // Labuh Tambat Sections
        if (isset($data['labuh_tambat']) && is_array($data['labuh_tambat'])) {
            foreach ($data['labuh_tambat'] as &$section) {
                $numericLabuh = ['kuantitas', 'harga', 'sub_total', 'ppn', 'biaya_materai', 'grand_total', 'sub_total_value', 'ppn_value', 'biaya_materai_value', 'grand_total_value'];
                foreach ($numericLabuh as $f) {
                    if (isset($section[$f]) && is_string($section[$f])) {
                        if (str_contains($section[$f], ',') && ! str_contains($section[$f], '.')) {
                            $section[$f] = str_replace(',', '.', $section[$f]);
                        } elseif (str_contains($section[$f], '.') && str_contains($section[$f], ',')) {
                            $section[$f] = str_replace(',', '.', str_replace('.', '', $section[$f]));
                        } elseif (str_contains($section[$f], '.') && ! str_contains($section[$f], ',')) {
                            if (preg_match('/\.\d{3}($|\.)/', $section[$f]) || substr_count($section[$f], '.') > 1) {
                                $section[$f] = str_replace('.', '', $section[$f]);
                            }
                        }
                    }
                }
            }
            unset($section);
        }

        // Meratus Sections Cleaning
        if (isset($data['meratus']) && is_array($data['meratus'])) {
            foreach ($data['meratus'] as &$section) {
                $numericMeratus = ['sub_total', 'pph', 'ppn', 'biaya_materai', 'adjustment', 'biaya_admin', 'grand_total'];
                foreach ($numericMeratus as $f) {
                    if (isset($section[$f]) && is_string($section[$f])) {
                        $section[$f] = str_replace(',', '.', str_replace('.', '', $section[$f]));
                    }
                }
                // custom_prices and quantities come from type="number" inputs - no formatting needed
            }
            unset($section);
        }

        // Temas Sections Cleaning
        if (isset($data['temas']) && is_array($data['temas'])) {
            foreach ($data['temas'] as &$section) {
                $numericTemas = ['sub_total', 'pph', 'ppn', 'biaya_materai', 'adjustment', 'biaya_admin', 'grand_total'];
                foreach ($numericTemas as $f) {
                    if (isset($section[$f]) && is_string($section[$f])) {
                        $section[$f] = str_replace(',', '.', str_replace('.', '', $section[$f]));
                    }
                }
                // custom_prices and quantities come from type="number" inputs - no formatting needed
            }
            unset($section);
        }

        // Tanto Sections Cleaning
        if (isset($data['tanto']) && is_array($data['tanto'])) {
            foreach ($data['tanto'] as &$section) {
                $numericTanto = ['sub_total', 'pph', 'ppn', 'biaya_materai', 'adjustment', 'biaya_admin', 'grand_total'];
                foreach ($numericTanto as $f) {
                    if (isset($section[$f]) && is_string($section[$f])) {
                        $section[$f] = str_replace(',', '.', str_replace('.', '', $section[$f]));
                    }
                }
                // custom_prices and quantities come from type="number" inputs - no formatting needed
            }
            unset($section);
        }
        // Nota Retur Sections Cleaning
        if (isset($data['nota_retur_sections']) && is_array($data['nota_retur_sections'])) {
            foreach ($data['nota_retur_sections'] as &$section) {
                $numericFields = ['subtotal', 'biaya_materai', 'ppn', 'pph', 'adjustment', 'total_biaya'];
                foreach ($numericFields as $f) {
                    if (isset($section[$f])) {
                        $section[$f] = $this->cleanDecimal($section[$f]);
                    }
                }
                if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                    foreach ($section['kontainer'] as &$k) {
                        if (isset($k['hari'])) {
                            $k['hari'] = $this->cleanDecimal($k['hari']);
                        }
                    }
                    unset($k);
                }
            }
            unset($section);
        }

        // Klaim Sections Cleaning
        if (isset($data['klaim_sections']) && is_array($data['klaim_sections'])) {
            foreach ($data['klaim_sections'] as &$section) {
                $numericFields = ['subtotal', 'total_biaya'];
                foreach ($numericFields as $f) {
                    if (isset($section[$f])) {
                        $section[$f] = $this->cleanDecimal($section[$f]);
                    }
                }
                if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                    foreach ($section['kontainer'] as &$k) {
                        if (isset($k['biaya_klaim'])) {
                            $k['biaya_klaim'] = $this->cleanDecimal($k['biaya_klaim']);
                        }
                    }
                    unset($k);
                }
            }
            unset($section);
        }

        // Perlengkapan inputs are formatted with Indonesian thousands separators in the form.
        if (isset($data['perlengkapan_sections']) && is_array($data['perlengkapan_sections'])) {
            foreach ($data['perlengkapan_sections'] as &$section) {
                if (isset($section['jumlah_biaya'])) {
                    $section['jumlah_biaya'] = (float) str_replace(['.', ','], '', (string) $section['jumlah_biaya']);
                }
            }
            unset($section);

            if (isset($data['nominal'])) {
                $data['nominal'] = (float) str_replace(['.', ','], '', (string) $data['nominal']);
            }
        }

        $request->replace($data);

        $validated = $request->validate([
            'tanggal' => 'required|date',
            'opp_opt_sections' => 'nullable|array',
            'opp_opt_sections.*.barang' => 'nullable|array',
            'opp_opt_sections.*.barang.*.tanggal_mulai_penumpukan' => 'nullable|date',
            'opp_opt_sections.*.barang.*.tanggal_selesai_penumpukan' => 'nullable|date|after_or_equal:opp_opt_sections.*.barang.*.tanggal_mulai_penumpukan',
            'opp_opt_sections.*.barang.*.massa' => 'nullable|integer|min:1',
            'opp_opt_sections.*.barang.*.status_kontainer' => 'nullable|in:full,empty',
            'nomor_referensi' => 'nullable|string|max:100',
            'nama_kapal' => 'nullable|array',
            'nama_kapal.*' => 'string|max:255',
            'no_voyage' => 'nullable|array',
            'no_voyage.*' => 'string|max:255',
            'pelindo_sections' => 'nullable|array',
            'pelindo_sections.*.kapal' => 'nullable|string|max:255',
            'pelindo_sections.*.voyage' => 'nullable|string|max:255',
            'pelindo_sections.*.penumpukan' => 'nullable|boolean',
            'pelindo_sections.*.rc' => 'nullable|array',
            'pelindo_sections.*.rc.*' => 'required|string|size:11',
            'pelindo_sections.*.rc_kegiatan' => 'nullable|array',
            'pelindo_sections.*.rc_kegiatan.*' => 'array',
            'pelindo_sections.*.rc_kegiatan.*.*' => 'required|integer',
            'pelindo_sections.*.rc_hari' => 'nullable|array',
            'pelindo_sections.*.rc_hari.*' => 'array',
            'pelindo_sections.*.rc_hari.*.*' => 'required|integer|min:1|max:4294967295',
            'pelindo_sections.*.tagihans' => 'nullable|array',
            'pelindo_sections.*.tagihans.*.jenis_tagihan' => 'nullable|string|max:255',
            'pelindo_sections.*.tagihans.*.lokasi' => 'nullable|string|max:255',
            'pelindo_sections.*.tagihans.*.barangs' => 'nullable|array',
            'pelindo_sections.*.tagihans.*.barangs.*.barang' => 'nullable|integer',
            'pelindo_sections.*.tagihans.*.barangs.*.jumlah' => 'nullable|numeric|min:0.001|max:4294967295|decimal:0,3',
            'no_bl' => 'nullable|array',
            'no_bl.*' => 'string|max:255',
            'jenis_biaya' => 'required|string|max:255',
            'lokasi' => 'nullable|in:jakarta,batam',
            'vendor_id' => 'nullable|exists:pricelist_biaya_dokumen,id',
            'nominal' => 'nullable|numeric|min:0',
            'pelindo_biaya_admin_nota' => 'nullable|integer|between:0,9999999999999',
            'pelindo_ppn_active' => 'nullable|boolean',
            'pelindo_adjustment' => 'nullable|integer|between:-9999999999999,9999999999999',
            'penerima' => 'nullable|string|max:255',
            'nama_vendor' => 'nullable|string|max:255',
            'nomor_rekening' => 'nullable|string|max:100',
            'bank_id' => 'nullable|exists:banks,id',
            'keterangan' => 'nullable|string',
            'bukti' => 'nullable|array',
            'bukti.*' => 'file|mimes:pdf,png,jpg,jpeg|max:2048',
            'ppn' => 'nullable|numeric|min:0',
            'pph' => 'nullable|numeric|min:0',
            'total_biaya' => 'nullable|numeric|min:0',
            'dp' => 'nullable|numeric|min:0',
            'sisa_pembayaran' => 'nullable|numeric|min:0',
            // Biaya Dokumen fields
            'pph_dokumen' => 'nullable|numeric|min:0',
            'grand_total_dokumen' => 'nullable|numeric|min:0',
            // Old structure (for backward compatibility)
            'barang' => 'nullable|array',
            'barang.*.barang_id' => 'required_with:barang|exists:pricelist_buruh,id',
            'barang.*.jumlah' => 'required_with:barang|numeric|min:0',
            // New kapal sections structure
            'kapal_sections' => 'nullable|array',
            'kapal_sections.*.kapal' => 'required_with:kapal_sections|string|max:255',
            'kapal_sections.*.voyage' => 'required_with:kapal_sections|string|max:255',
            // Untuk Jakarta
            'kapal_sections.*.barang' => 'nullable|array',
            'kapal_sections.*.barang.*.barang_id' => 'nullable|exists:pricelist_buruh,id',
            'kapal_sections.*.barang.*.jumlah' => 'nullable|numeric|min:0',
            // Untuk Batam
            'kapal_sections.*.kontainer' => 'nullable|array',
            'kapal_sections.*.kontainer.*.bl_id' => 'nullable|numeric',
            'kapal_sections.*.kontainer.*.nominal' => 'nullable|numeric|min:0',
            'kapal_sections.*.nominal_manual' => 'nullable|numeric|min:0',

            'kapal_sections.*.total_nominal' => 'nullable|numeric|min:0',
            'kapal_sections.*.dp' => 'nullable|numeric|min:0',
            'kapal_sections.*.sisa_pembayaran' => 'nullable|numeric|min:0',
            'kapal_sections.*.adjustment' => 'nullable|numeric',
            'kapal_sections.*.notes_adjustment' => 'nullable|string',
            'kapal_sections.*.tanggal_bayar' => 'nullable|date',
            'kapal_sections.*.tenaga_kerja' => 'nullable|array',
            'kapal_sections.*.tenaga_kerja.*.buruh_id' => 'nullable|exists:buruhs,id',
            'kapal_sections.*.tenaga_kerja.*.nominal' => 'nullable|numeric|min:0',
            'kapal_sections.*.nama_vendor' => 'nullable|string|max:255',
            'kapal_sections.*.penerima' => 'nullable|string|max:255',
            'kapal_sections.*.bank_id' => 'nullable|exists:banks,id',
            'kapal_sections.*.nomor_rekening' => 'nullable|string|max:100',
            'kapal_sections.*.nomor_bukti' => 'nullable|string|max:255',
            'kapal_sections.*.pph_percent' => 'nullable|numeric',
            'kapal_sections.*.pph_amount' => 'nullable|numeric',
            'kapal_sections.*.penerima_bukti_potong_pph_id' => 'nullable|exists:master_penerima_bukti_potong_pph,id',
            'kapal_sections.*.npwp' => 'nullable|string|max:64',
            // Batam shared fields (UI baru: 1 tabel bersama & 1 nominal total)
            'batam_shared' => 'nullable|array',
            'batam_shared.nominal' => 'nullable|numeric|min:0',
            'batam_shared.adjustment' => 'nullable|numeric',
            'batam_shared.notes_adjustment' => 'nullable|string|max:255',
            'batam_shared.nomor_bukti' => 'nullable|string|max:255',
            'batam_shared.penerima' => 'nullable|string|max:255',
            'batam_shared.nama_vendor' => 'nullable|string|max:255',
            'batam_shared.bank_id' => 'nullable|exists:banks,id',
            'batam_shared.nomor_rekening' => 'nullable|string|max:100',
            'batam_shared.pph_percent' => 'nullable|numeric',
            // Biaya Air sections structure
            'air' => 'nullable|array',
            'air.*.kapal' => 'nullable|string|max:255',
            'air.*.voyage' => 'nullable|string|max:255',
            'air.*.vendor' => 'nullable|string|max:255',
            'air.*.types' => 'nullable|array',
            'air.*.types.*' => function ($attribute, $value, $fail) {
                if ($value !== 'MANUAL' && ! \Illuminate\Support\Facades\DB::table('master_pricelist_air_tawar')->where('id', $value)->exists()) {
                    $fail('Tipe air tawar yang dipilih tidak valid.');
                }
            },
            'air.*.type_is_lumpsum' => 'nullable|array',
            'air.*.type_tonase' => 'nullable|array',
            'air.*.kuantitas' => 'nullable|numeric|min:0',
            'air.*.harga' => 'nullable|numeric|min:0',
            'air.*.jasa_air' => 'nullable|numeric|min:0',
            'air.*.biaya_agen' => 'nullable|numeric|min:0',
            'air.*.lokasi' => 'nullable|string|max:255',
            'air.*.sub_total' => 'nullable|numeric|min:0',
            'air.*.pph' => 'nullable|numeric|min:0',
            'air.*.pph_active' => 'nullable',
            'air.*.grand_total' => 'nullable|numeric|min:0',
            'air.*.penerima' => 'nullable|string|max:255',
            'air.*.nomor_rekening' => 'nullable|string|max:100',
            'air.*.tanggal_invoice_vendor' => 'nullable|date',
            // TKBM sections structure
            'tkbm_sections' => 'nullable|array',
            'tkbm_sections.*.kapal' => 'nullable|string|max:255',
            'tkbm_sections.*.voyage' => 'nullable|string|max:255',
            'tkbm_sections.*.no_referensi' => 'nullable|string|max:100',
            'tkbm_sections.*.barang' => 'nullable|array',
            'tkbm_sections.*.barang.*.barang_id' => 'nullable|exists:pricelist_tkbms,id',
            'tkbm_sections.*.barang.*.jumlah' => 'nullable|numeric|min:0',
            'tkbm_sections.*.total_nominal' => 'nullable|numeric|min:0',
            'tkbm_sections.*.total_sebelum_adjustment' => 'nullable|numeric|min:0',
            'tkbm_sections.*.pph' => 'nullable|numeric|min:0',
            'tkbm_sections.*.adjustment' => 'nullable|numeric',
            'tkbm_sections.*.grand_total' => 'nullable|numeric|min:0',
            'tkbm_sections.*.tanggal_invoice_vendor' => 'nullable|date',

            // Operasional sections structure
            'operasional_sections' => 'nullable|array',
            'operasional_sections.*.kapal' => 'nullable|string|max:255',
            'operasional_sections.*.voyage' => 'nullable|string|max:255',
            'operasional_sections.*.nominal' => 'nullable|numeric|min:0',
            'operasional_sections.*.total_nominal' => 'nullable|numeric|min:0',
            'operasional_sections.*.dp' => 'nullable|numeric|min:0',
            'operasional_sections.*.sisa_pembayaran' => 'nullable|numeric|min:0',
            'operasional_sections.*.bank' => 'nullable|string|max:255',
            'operasional_sections.*.nomor_rekening' => 'nullable|string|max:255',
            'operasional_sections.*.catatan' => 'nullable|string',

            // TRUCKING SECTIONS: New structure
            'trucking_sections' => 'nullable|array',
            'trucking_sections.*.kapal' => 'nullable|string|max:255',
            'trucking_sections.*.voyage' => 'nullable|string|max:255',
            'trucking_sections.*.nama_vendor' => 'nullable|string|max:255',
            'trucking_sections.*.group_index' => 'nullable|integer',
            'trucking_sections.*.no_bl' => 'nullable|array',
            'trucking_sections.*.no_bl.*' => 'required|integer|exists:manifests,id',
            'trucking_sections.*.container_adjustments' => 'nullable|array',
            'trucking_sections.*.container_adjustments.*' => 'nullable|numeric',
            'trucking_sections.*.container_dooring_dates' => 'nullable|array',
            'trucking_sections.*.container_dooring_dates.*' => 'nullable|date',
            'trucking_sections.*.total_biaya_20ft' => 'nullable|numeric|min:0',
            'trucking_sections.*.total_biaya_40ft' => 'nullable|numeric|min:0',
            'trucking_sections.*.adjustment' => 'nullable|numeric',
            'trucking_sections.*.notes_adjustment' => 'nullable|string',
            'trucking_sections.*.pph_percent' => 'nullable|numeric|in:0.5,2',
            'trucking_sections.*.subtotal' => 'nullable|numeric|min:0',
            'trucking_sections.*.pph' => 'nullable|numeric|min:0',
            'trucking_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // Stuffing sections validation
            'stuffing_sections' => 'nullable|array',
            'stuffing_sections.*.kapal' => 'nullable|string|max:255',
            'stuffing_sections.*.voyage' => 'nullable|string|max:255',
            'stuffing_sections.*.tanda_terima' => 'nullable|array',
            'stuffing_sections.*.tanda_terima.*.id' => 'nullable|numeric',
            'stuffing_sections.*.subtotal' => 'nullable|numeric|min:0',
            'stuffing_sections.*.pph' => 'nullable|numeric|min:0',
            'stuffing_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // THC sections validation
            'thc_sections' => 'nullable|array',
            'thc_sections.*.kapal' => 'nullable|string|max:255',
            'thc_sections.*.voyage' => 'nullable|string|max:255',
            'thc_sections.*.vendor' => 'nullable|string|max:255',
            'thc_sections.*.tanda_terima' => 'nullable|array',
            'thc_sections.*.tanda_terima.*.id' => 'nullable|numeric',
            'thc_sections.*.kontainer' => 'nullable|array',
            'thc_sections.*.kontainer.*.bl_id' => 'nullable|numeric',
            'thc_sections.*.subtotal' => 'nullable|numeric|min:0',
            'thc_sections.*.pph' => 'nullable|numeric|min:0',
            'thc_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // DOKUMEN sections validation
            'dokumen_sections' => 'nullable|array',
            'dokumen_sections.*.kapal' => 'nullable|string|max:255',
            'dokumen_sections.*.lokasi' => 'required_with:dokumen_sections.*.kapal,dokumen_sections.*.voyage|nullable|in:jakarta,batam',
            'dokumen_sections.*.voyage' => 'nullable|string|max:255',
            'dokumen_sections.*.vendor_id' => 'nullable|exists:pricelist_biaya_dokumen,id',
            'dokumen_sections.*.nomor_bl' => 'nullable',
            'dokumen_sections.*.nominal' => 'nullable|numeric|min:0',
            'dokumen_sections.*.pph' => 'nullable|numeric|min:0',
            'dokumen_sections.*.pph_percent' => 'nullable|numeric|between:0,100|decimal:0,2',
            'dokumen_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // FREIGHT sections validation
            'freight_sections' => 'nullable|array',
            'freight_sections.*.kapal' => 'nullable|string|max:255',
            'freight_sections.*.voyage' => 'nullable|string|max:255',
            'freight_sections.*.vendor' => 'nullable|string|max:255',
            'freight_sections.*.kontainer' => 'nullable|array',
            'freight_sections.*.kontainer.*.bl_id' => 'nullable|numeric',
            'freight_sections.*.subtotal' => 'nullable|numeric|min:0',
            'freight_sections.*.biaya_dokumen' => 'nullable|numeric|min:0',
            'freight_sections.*.biaya_materai' => 'nullable|numeric|min:0',
            'freight_sections.*.pph' => 'nullable|numeric|min:0',
            'freight_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // LOLO sections validation
            'lolo_sections' => 'nullable|array',
            'lolo_sections.*.kapal' => 'nullable|string|max:255',
            'lolo_sections.*.voyage' => 'nullable|string|max:255',
            'lolo_sections.*.lokasi' => 'nullable|string|max:255',
            'lolo_sections.*.vendor' => 'nullable|string|max:255',
            'lolo_sections.*.kontainer' => 'nullable|array',
            'lolo_sections.*.kontainer.*.bl_id' => 'nullable|numeric',
            'lolo_sections.*.subtotal' => 'nullable|numeric|min:0',
            'lolo_sections.*.pph' => 'nullable|numeric|min:0',
            'lolo_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // STORAGE sections validation
            'storage_sections' => 'nullable|array',
            'storage_sections.*.kapal' => 'nullable|string|max:255',
            'storage_sections.*.voyage' => 'nullable|string|max:255',
            'storage_sections.*.lokasi' => 'nullable|string|max:255',
            'storage_sections.*.vendor' => 'nullable|string|max:255',
            'storage_sections.*.kontainer' => 'nullable|array',
            'storage_sections.*.kontainer.*.bl_id' => 'nullable|numeric',
            'storage_sections.*.kontainer.*.hari_massa_1' => 'nullable|numeric|min:0',
            'storage_sections.*.kontainer.*.hari_massa_2' => 'nullable|numeric|min:0',
            'storage_sections.*.kontainer.*.nominal_dp' => 'nullable|numeric|min:0',
            'storage_sections.*.kontainer.*.dpp' => 'nullable|numeric|min:0',
            'storage_sections.*.kontainer.*.sisa_pembayaran' => 'nullable|numeric|min:0',
            'storage_sections.*.subtotal' => 'nullable|numeric|min:0',
            'storage_sections.*.pph' => 'nullable|numeric|min:0',
            'storage_sections.*.adjustment' => 'nullable|numeric',
            'storage_sections.*.notes_adjustment' => 'nullable|string',
            'storage_sections.*.payment_mode' => 'nullable|in:lunas,dp,pelunasan_dp',
            'storage_sections.*.dp_storage_id' => 'nullable|exists:biaya_kapal_storages,id',
            'storage_sections.*.nominal_dibayar' => 'nullable|numeric|min:0',
            'storage_sections.*.sisa_pembayaran' => 'nullable|numeric|min:0',
            'storage_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // DEMURRAGE sections validation
            'demurrage_sections' => 'nullable|array',
            'demurrage_sections.*.kapal' => 'nullable|string|max:255',
            'demurrage_sections.*.voyage' => 'nullable|string|max:255',
            'demurrage_sections.*.lokasi' => 'nullable|string|max:255',
            'demurrage_sections.*.vendor' => 'nullable|string|max:255',
            'demurrage_sections.*.kontainer' => 'nullable|array',
            'demurrage_sections.*.kontainer.*.bl_id' => 'nullable|numeric',
            'demurrage_sections.*.kontainer.*.hari' => 'nullable|numeric|min:1',
            'demurrage_sections.*.subtotal' => 'nullable|numeric|min:0',
            'demurrage_sections.*.pph' => 'nullable|numeric|min:0',
            'demurrage_sections.*.adjustment' => 'nullable|numeric',
            'demurrage_sections.*.notes_adjustment' => 'nullable|string',
            'demurrage_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // NOTA RETUR sections validation
            'nota_retur_sections' => 'nullable|array',
            'nota_retur_sections.*.no_invoice' => 'nullable|string|max:255',
            'nota_retur_sections.*.kapal' => 'nullable|string|max:255',
            'nota_retur_sections.*.voyage' => 'nullable|string|max:255',
            'nota_retur_sections.*.lokasi' => 'nullable|string|max:255',
            'nota_retur_sections.*.lokasi_manual' => 'nullable|string|max:255',
            'nota_retur_sections.*.vendor' => 'nullable|string|max:255',
            'nota_retur_sections.*.penerima' => 'nullable|string|max:255',
            'nota_retur_sections.*.rekening' => 'nullable|string|max:255',
            'nota_retur_sections.*.kontainer' => 'nullable|array',
            'nota_retur_sections.*.kontainer.*.bl_id' => 'nullable|numeric',
            'nota_retur_sections.*.kontainer.*.hari' => 'nullable|numeric|min:0.01',
            'nota_retur_sections.*.subtotal' => 'nullable|numeric|min:0',
            'nota_retur_sections.*.biaya_materai' => 'nullable|numeric|min:0',
            'nota_retur_sections.*.ppn' => 'nullable|numeric|min:0',
            'nota_retur_sections.*.pph' => 'nullable|numeric|min:0',
            'nota_retur_sections.*.adjustment' => 'nullable|numeric',
            'nota_retur_sections.*.notes_adjustment' => 'nullable|string',
            'nota_retur_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // KLAIM sections validation
            'klaim_sections' => 'nullable|array',
            'klaim_sections.*.kapal' => 'nullable|string|max:255',
            'klaim_sections.*.lokasi' => 'required_with:klaim_sections.*.kapal,klaim_sections.*.voyage|nullable|in:jakarta,batam',
            'klaim_sections.*.voyage' => 'nullable|string|max:255',
            'klaim_sections.*.vendor' => 'nullable|string|max:255',
            'klaim_sections.*.penerima' => 'nullable|string|max:255',
            'klaim_sections.*.keterangan' => 'nullable|string',
            'klaim_sections.*.kontainer' => 'nullable|array',
            'klaim_sections.*.kontainer.*.bl_id' => 'nullable|numeric',
            'klaim_sections.*.kontainer.*.nomor_kontainer' => 'nullable|string|max:255',
            'klaim_sections.*.kontainer.*.size' => 'nullable|string|max:50',
            'klaim_sections.*.kontainer.*.biaya_klaim' => 'nullable|numeric|min:0',
            'klaim_sections.*.kontainer.*.keterangan' => 'nullable|string',
            'klaim_sections.*.subtotal' => 'nullable|numeric|min:0',
            'klaim_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // Perlengkapan sections
            'perlengkapan_sections' => 'nullable|array',
            'perlengkapan_sections.*.nama_kapal' => 'nullable|string|max:255',
            'perlengkapan_sections.*.no_voyage' => 'nullable|string|max:255',
            'perlengkapan_sections.*.tanggal' => 'nullable|date',
            'perlengkapan_sections.*.bank' => 'nullable|string|max:255',
            'perlengkapan_sections.*.nomor_rekening' => 'nullable|string|max:255',
            'perlengkapan_sections.*.keterangan' => 'nullable|string',
            'perlengkapan_sections.*.jumlah_biaya' => 'nullable|numeric|min:0',

            // Biaya Umum sections
            'umum_sections' => 'nullable|array',
            'umum_sections.*.kapal' => 'nullable|string|max:255',
            'umum_sections.*.voyage' => 'nullable|string|max:255',
            'umum_sections.*.nama_vendor' => 'nullable|string|max:255',
            'umum_sections.*.penerima' => 'nullable|string|max:255',
            'umum_sections.*.nomor_rekening' => 'nullable|string|max:255',
            'umum_sections.*.bank_id' => 'nullable|exists:banks,id',
            'umum_sections.*.keterangan' => 'nullable|string',
            'umum_sections.*.nominal' => 'nullable|numeric|min:0',
            'umum_sections.*.pph' => 'nullable|numeric|min:0',

            // Perijinan sections
            'perijinan_sections' => 'nullable|array',
            'perijinan_sections.*.mode' => 'nullable|in:perijinan,karantina',
            'perijinan_sections.*.karantina_source_type' => 'nullable|in:surat_jalan,tanda_terima_tanpa_surat_jalan,tanda_terima_lcl',
            'perijinan_sections.*.karantina_source_id' => 'nullable|integer|min:1',
            'perijinan_sections.*.karantina_nominal' => 'nullable|numeric|min:0',
            'perijinan_sections.*.karantina_items' => 'nullable|array',
            'perijinan_sections.*.karantina_items.*.source_type' => 'nullable|in:surat_jalan,tanda_terima_tanpa_surat_jalan,tanda_terima_lcl',
            'perijinan_sections.*.karantina_items.*.source_id' => 'nullable|integer|min:1',
            'perijinan_sections.*.karantina_items.*.nominal' => 'nullable|numeric|min:0',
            'perijinan_sections.*.nama_kapal' => 'nullable|string|max:255',
            'perijinan_sections.*.no_voyage' => 'nullable|string|max:255',
            'perijinan_sections.*.dari_tanggal' => 'nullable|date',
            'perijinan_sections.*.sampai_tanggal' => 'nullable|date',
            'perijinan_sections.*.lokasi' => 'nullable|string|max:255',
            'perijinan_sections.*.sub_total' => 'nullable|numeric|min:0',
            'perijinan_sections.*.grand_total' => 'nullable|numeric|min:0',
            'perijinan_sections.*.penerima' => 'nullable|string|max:255',
            'perijinan_sections.*.nomor_rekening' => 'nullable|string|max:255',
            'perijinan_sections.*.bank_id' => 'nullable|exists:banks,id',
            'perijinan_sections.*.tanggal_invoice_vendor' => 'nullable|date',
            'perijinan_sections.*.keterangan' => 'nullable|string',
            'perijinan_sections.*.jumlah_biaya' => 'nullable|numeric|min:0',
            'perijinan_sections.*.items' => 'nullable|array',
            'perijinan_sections.*.items.*.pricelist_perijinan_id' => 'nullable|string',
            'perijinan_sections.*.items.*.nama_perijinan' => 'nullable|string',
            'perijinan_sections.*.items.*.tarif' => 'nullable|numeric|min:0',

            // Biaya Labuh Tambat sections structure
            'labuh_tambat' => 'nullable|array',
            'labuh_tambat.*.kapal' => 'nullable|string|max:255',
            'labuh_tambat.*.voyage' => 'nullable|string|max:255',
            'labuh_tambat.*.vendor' => 'nullable|string|max:255',
            'labuh_tambat.*.types' => 'nullable|array',
            'labuh_tambat.*.types.*' => function ($attribute, $value, $fail) {
                if ($value !== 'MANUAL' && ! \Illuminate\Support\Facades\DB::table('master_pricelist_labuh_tambat')->where('id', $value)->exists()) {
                    $fail('Tipe labuh tambat yang dipilih tidak valid.');
                }
            },
            'labuh_tambat.*.type_is_lumpsum' => 'nullable|array',
            'labuh_tambat.*.type_tonase' => 'nullable|array',
            'labuh_tambat.*.adjustment' => 'nullable|numeric',
            'labuh_tambat.*.adjustment_reason' => 'nullable|string|max:1000',
            'labuh_tambat.*.sub_total' => 'nullable|numeric|min:0',
            'labuh_tambat.*.ppn' => 'nullable|numeric|min:0',
            'labuh_tambat.*.biaya_materai' => 'nullable|numeric|min:0',
            'labuh_tambat.*.grand_total' => 'nullable|numeric|min:0',
            'labuh_tambat.*.lokasi' => 'nullable|string|max:255',
            'labuh_tambat.*.penerima' => 'nullable|string|max:255',
            'labuh_tambat.*.nomor_rekening' => 'nullable|string|max:100',
            'labuh_tambat.*.bank_id' => 'nullable|exists:banks,id',
            'labuh_tambat.*.nomor_referensi' => 'nullable|string|max:100',
            'labuh_tambat.*.tanggal_invoice_vendor' => 'nullable|date',

            // Biaya Meratus sections validation
            'meratus' => 'nullable|array',
            'meratus.*.kapal' => 'nullable|string|max:255',
            'meratus.*.voyage' => 'nullable|string|max:255',
            'meratus.*.types' => 'nullable|array',
            'meratus.*.manual_names' => 'nullable|array',
            'meratus.*.custom_prices' => 'nullable|array',
            'meratus.*.quantities' => 'nullable|array',
            'meratus.*.nomor_kontainers' => 'nullable|array',
            'meratus.*.nomor_bls' => 'nullable|array',
            'meratus.*.per_containers' => 'nullable|array',
            'meratus.*.nomor_bls' => 'nullable|array',
            'meratus.*.per_containers' => 'nullable|array',
            'meratus.*.bl_ids' => 'nullable|array',
            'meratus.*.lokasi_items' => 'nullable|array',
            'meratus.*.size_items' => 'nullable|array',
            'meratus.*.is_muat' => 'nullable|array',
            'meratus.*.is_bongkar' => 'nullable|array',
            'meratus.*.sub_total' => 'nullable|numeric|min:0',
            'meratus.*.pph' => 'nullable|numeric|min:0',
            'meratus.*.ppn' => 'nullable|numeric|min:0',
            'meratus.*.pph_active' => 'nullable',
            'meratus.*.pph_reimburse' => 'nullable|boolean',
            'meratus.*.ppn_active' => 'nullable',
            'meratus.*.biaya_materai' => 'nullable|numeric',
            'meratus.*.adjustment' => 'nullable|numeric',
            'meratus.*.biaya_admin' => 'nullable|numeric',
            'meratus.*.grand_total' => 'nullable|numeric',
            'meratus.*.nomor_referensi' => 'nullable|string|max:100',
            'meratus.*.penerima' => 'nullable|string|max:255',
            'meratus.*.nomor_rekening' => 'nullable|string|max:100',
            'meratus.*.tanggal_invoice_vendor' => 'nullable|date',
            'meratus.*.keterangan' => 'nullable|string',

            'meratus.*.tanggal_dp' => 'nullable|required_if:meratus.*.payment_mode,dp|date',
            'meratus.*.nama_bank' => 'nullable|required_if:meratus.*.payment_mode,dp|string|max:255',
            'meratus.*.keterangan_dp' => 'nullable|string|max:5000',

            // Biaya Temas sections validation
            'meratus.*.tanggal_dp' => 'nullable|required_if:meratus.*.payment_mode,dp|date',
            'meratus.*.nama_bank' => 'nullable|required_if:meratus.*.payment_mode,dp|string|max:255',
            'meratus.*.keterangan_dp' => 'nullable|string|max:5000',

            'temas' => 'nullable|array',
            'temas.*.kapal' => 'nullable|string|max:255',
            'temas.*.voyage' => 'nullable|string|max:255',
            'temas.*.types' => 'nullable|array',
            'temas.*.manual_names' => 'nullable|array',
            'temas.*.custom_prices' => 'nullable|array',
            'temas.*.quantities' => 'nullable|array',
            'temas.*.nomor_kontainers' => 'nullable|array',
            'temas.*.nomor_bls' => 'nullable|array',
            'temas.*.bl_ids' => 'nullable|array',
            'temas.*.lokasi_items' => 'nullable|array',
            'temas.*.size_items' => 'nullable|array',
            'temas.*.is_muat' => 'nullable|array',
            'temas.*.is_bongkar' => 'nullable|array',
            'temas.*.per_containers' => 'nullable|array',
            'temas.*.sub_total' => 'nullable|numeric|min:0',
            'temas.*.pph' => 'nullable|numeric|min:0',
            'temas.*.ppn' => 'nullable|numeric|min:0',
            'temas.*.pph_active' => 'nullable',
            'temas.*.pph_reimburse' => 'nullable|boolean',
            'temas.*.ppn_active' => 'nullable',
            'temas.*.biaya_materai' => 'nullable|numeric',
            'temas.*.adjustment' => 'nullable|numeric',
            'temas.*.biaya_admin' => 'nullable|numeric',
            'temas.*.grand_total' => 'nullable|numeric',
            'temas.*.nomor_referensi' => 'nullable|string|max:100',
            'temas.*.penerima' => 'nullable|string|max:255',
            'temas.*.nomor_rekening' => 'nullable|string|max:100',
            'temas.*.tanggal_invoice_vendor' => 'nullable|date',
            'temas.*.keterangan' => 'nullable|string',
            'temas.*.tanggal_dp' => 'nullable|required_if:temas.*.payment_mode,dp|date',
            'temas.*.nama_bank' => 'nullable|required_if:temas.*.payment_mode,dp|string|max:255',
            'temas.*.keterangan_dp' => 'nullable|string|max:5000',

            // Biaya Tanto sections validation
            'tanto' => 'nullable|array',
            'tanto.*.kapal' => 'nullable|string|max:255',
            'tanto.*.voyage' => 'nullable|string|max:255',
            'tanto.*.types' => 'nullable|array',
            'tanto.*.manual_names' => 'nullable|array',
            'tanto.*.custom_prices' => 'nullable|array',
            'tanto.*.quantities' => 'nullable|array',
            'tanto.*.nomor_kontainers' => 'nullable|array',
            'tanto.*.bl_ids' => 'nullable|array',
            'tanto.*.lokasi_items' => 'nullable|array',
            'tanto.*.size_items' => 'nullable|array',
            'tanto.*.is_muat' => 'nullable|array',
            'tanto.*.is_bongkar' => 'nullable|array',
            'tanto.*.sub_total' => 'nullable|numeric|min:0',
            'tanto.*.pph' => 'nullable|numeric|min:0',
            'tanto.*.ppn' => 'nullable|numeric|min:0',
            'tanto.*.pph_active' => 'nullable',
            'tanto.*.ppn_active' => 'nullable',
            'tanto.*.biaya_materai' => 'nullable|numeric',
            'tanto.*.adjustment' => 'nullable|numeric',
            'tanto.*.biaya_admin' => 'nullable|numeric',
            'tanto.*.grand_total' => 'nullable|numeric',
            'tanto.*.nomor_referensi' => 'nullable|string|max:100',
            'tanto.*.penerima' => 'nullable|string|max:255',
            'tanto.*.nomor_rekening' => 'nullable|string|max:100',
            'tanto.*.tanggal_invoice_vendor' => 'nullable|date',
            'tanto.*.keterangan' => 'nullable|string',
        ]);

        [$validated, $pelindoDetailsToSave, $isTagihanPelindo] = $this->preparePelindoSections($request, $validated);


        $this->validateOppOptPenumpukanDateRanges($request);

        $validated['perijinan_sections'] = $this->resolvePerijinanKarantinaSections(
            $validated['perijinan_sections'] ?? []
        );

        try {
            DB::beginTransaction();

            // Generate unique invoice number inside transaction
            $currentMonth = date('m');
            $currentYear = date('y');
            $prefix = 'BKP';

            // Get last invoice for current month and year with lock
            // Use withTrashed() to include soft-deleted records (unique constraint includes them)
            $lastInvoice = BiayaKapal::withTrashed()
                ->where('nomor_invoice', 'like', "{$prefix}-{$currentMonth}-{$currentYear}-%")
                ->orderByRaw('CAST(SUBSTRING_INDEX(nomor_invoice, "-", -1) AS UNSIGNED) DESC')
                ->lockForUpdate()
                ->first();

            if ($lastInvoice) {
                $parts = explode('-', $lastInvoice->nomor_invoice);
                $lastNumber = intval(end($parts));
                $newNumber = $lastNumber + 1;
            } else {
                $newNumber = 1;
            }

            $nomorInvoice = sprintf('%s-%s-%s-%06d', $prefix, $currentMonth, $currentYear, $newNumber);
            $validated['nomor_invoice'] = $nomorInvoice;

            // Handle file upload
            if ($request->hasFile('bukti')) {
                $paths = [];
                foreach ($request->file('bukti') as $file) {
                    $fileName = time().'_'.uniqid().'_'.$file->getClientOriginalName();
                    $paths[] = $file->storeAs('biaya-kapal', $fileName, 'public');
                }
                $validated['bukti'] = json_encode($paths);
            }

            // HITUNG TOTAL PERLENGKAPAN DULU (agar nominal tidak null)
            if (! empty($validated['perlengkapan_sections'])) {
                $grandTotalPerlengkapan = 0;
                foreach ($validated['perlengkapan_sections'] as $s) {
                    if (empty($s['nama_kapal']) && empty($s['jumlah_biaya'])) {
                        continue;
                    }
                    $v = str_replace(',', '.', str_replace('.', '', $s['jumlah_biaya'] ?? '0'));
                    $grandTotalPerlengkapan += floatval($v);
                }
                $validated['nominal'] = $grandTotalPerlengkapan;
            }

            // Ensure nominal is not null for section-based jenis biaya (stuffing, trucking)
            // These types derive nominal from their sections, so default to 0 to avoid null constraint
            if (! isset($validated['nominal']) || $validated['nominal'] === null || $validated['nominal'] === '') {
                $validated['nominal'] = 0;
            }

            // Extract global fields from the first section if they are empty in the root request
            // This is needed because some dynamic sections (like Biaya Buruh Batam) hide the global inputs
            // and instead put 'penerima', 'nama_vendor', etc. inside the section array.
            $globalFields = ['penerima', 'nama_vendor', 'nomor_rekening', 'bank_id'];
            $sectionTypes = [
                'kapal_sections', 'trucking_sections', 'stuffing_sections',
                'thc_sections', 'dokumen_sections', 'freight_sections',
                'lolo_sections', 'storage_sections', 'demurrage_sections',
                'nota_retur_sections', 'umum_sections',
                'labuh_tambat', 'meratus', 'temas', 'tanto', 'klaim_sections',
            ];

            foreach ($globalFields as $field) {
                if (empty($validated[$field])) {
                    // Cek batam_shared terlebih dahulu (UI baru)
                    $batamSharedFallback = $request->input('batam_shared', []);
                    if (! empty($batamSharedFallback[$field])) {
                        $validated[$field] = $batamSharedFallback[$field];

                        continue;
                    }
                    foreach ($sectionTypes as $secType) {
                        if ($request->has($secType) && is_array($request->$secType)) {
                            $firstSection = collect($request->$secType)->first();
                            if ($firstSection && ! empty($firstSection[$field])) {
                                $validated[$field] = $firstSection[$field];
                                break;
                            }
                            // Special case: some sections use 'vendor' instead of 'nama_vendor'
                            if ($field === 'nama_vendor' && $firstSection && ! empty($firstSection['vendor'])) {
                                $validated[$field] = $firstSection['vendor'];
                                break;
                            }
                        }
                    }
                }
            }

            // Create BiayaKapal record
            $biayaKapal = BiayaKapal::create($validated);

            if ($isTagihanPelindo) {
                foreach ($pelindoDetailsToSave as $detail) {
                    BiayaKapalPelindo::create(['biaya_kapal_id' => $biayaKapal->id] + $detail);
                }
            }

            // BIAYA TRUCKING SECTIONS: Store trucking details
            if ($request->has('trucking_sections') && ! empty($request->trucking_sections)) {
                $truckingPphAllocations = $this->calculateTruckingPphAllocations($request->trucking_sections);
                foreach ($request->trucking_sections as $sectionIndex => $section) {
                    // Skip empty sections
                    if (empty($section['kapal']) && empty($section['nama_vendor'])) {
                        continue;
                    }

                    $containerTotals = $this->calculateTruckingContainerTotals($section);
                    $subtotal = (float) ($section['subtotal'] ?? 0);
                    $adjustment = (float) ($section['adjustment'] ?? 0);
                    $adjustedSubtotal = $subtotal + $adjustment;
                    $pphPercent = $truckingPphAllocations[$sectionIndex]['percent'] ?? (float) ($section['pph_percent'] ?? 2);
                    $pph = $truckingPphAllocations[$sectionIndex]['pph'] ?? round($adjustedSubtotal * $pphPercent / 100);

                    BiayaKapalTrucking::create([
                        'biaya_kapal_id' => $biayaKapal->id,
                        'kapal' => $section['kapal'] ?? null,
                        'voyage' => $section['voyage'] ?? null,
                        'nama_vendor' => $section['nama_vendor'] ?? null,
                        'no_bl' => $section['no_bl'] ?? [],
                        'container_adjustments' => $containerTotals['adjustments'],
                        'container_dooring_dates' => $section['container_dooring_dates'] ?? [],
                        'total_biaya_20ft' => $containerTotals['20ft'],
                        'total_biaya_40ft' => $containerTotals['40ft'],
                        'subtotal' => $subtotal,
                        'pph' => $pph,
                        'pph_percent' => $pphPercent,
                        'adjustment' => $adjustment,
                        'notes_adjustment' => $section['notes_adjustment'] ?? null,
                        'total_biaya' => $adjustedSubtotal - $pph,
                    ]);
                    $this->recordTruckingDooringMovements($biayaKapal, $section);
                }

                // Auto-calculate nominal for trucking from section totals
                $totalTrucking = BiayaKapalTrucking::where('biaya_kapal_id', $biayaKapal->id)->sum('total_biaya');
                $biayaKapal->update(['nominal' => $totalTrucking]);
            }

            // BIAYA BURUH BONGKAR: Store buruh bongkar details
            if ($request->jenis_biaya === 'KB054' && $request->has('buruh_bongkar_pengirim')) {
                $buruhBongkar = \App\Models\BiayaKapalBuruhBongkar::create([
                    'biaya_kapal_id' => $biayaKapal->id,
                    'nama_pengirim' => $request->buruh_bongkar_pengirim,
                    'start_date' => $request->buruh_bongkar_start_date,
                    'end_date' => $request->buruh_bongkar_end_date,
                ]);

                if ($request->has('buruh_bongkar_manifest_ids') && is_array($request->buruh_bongkar_manifest_ids)) {
                    foreach ($request->buruh_bongkar_manifest_ids as $manifestId) {
                        \App\Models\BiayaKapalBuruhBongkarDetail::create([
                            'biaya_kapal_buruh_bongkar_id' => $buruhBongkar->id,
                            'manifest_id' => $manifestId,
                            // surat_jalan_tipe could be retrieved dynamically or just left null for now
                        ]);
                    }
                }
            }

            // BIAYA STUFFING SECTIONS: Store stuffing details
            if ($request->has('stuffing_sections') && ! empty($request->stuffing_sections)) {
                foreach ($request->stuffing_sections as $sectionIndex => $section) {
                    // Skip empty sections
                    if (empty($section['kapal']) && empty($section['voyage'])) {
                        continue;
                    }

                    $ttIds = [];
                    if (isset($section['tanda_terima']) && is_array($section['tanda_terima'])) {
                        foreach ($section['tanda_terima'] as $tt) {
                            if (! empty($tt['id'])) {
                                $ttIds[] = [
                                    'id' => (int) $tt['id'],
                                    'type' => $tt['type'] ?? 'tanda_terima',
                                ];
                            }
                        }
                    }

                    BiayaKapalStuffing::create([
                        'biaya_kapal_id' => $biayaKapal->id,
                        'kapal' => $section['kapal'] ?? null,
                        'voyage' => $section['voyage'] ?? null,
                        'tanda_terima_ids' => $ttIds,
                        'subtotal' => $section['subtotal'] ?? 0,
                        'pph' => $section['pph'] ?? 0,
                        'total_biaya' => $section['total_biaya'] ?? 0,
                    ]);
                }

                // Auto-calculate nominal for stuffing from section totals
                $totalStuffing = BiayaKapalStuffing::where('biaya_kapal_id', $biayaKapal->id)->sum('total_biaya');
                $biayaKapal->update(['nominal' => $totalStuffing]);
            }

            // BIAYA THC SECTIONS: Store THC details
            if ($request->has('thc_sections') && ! empty($request->thc_sections)) {
                foreach ($request->thc_sections as $sectionIndex => $section) {
                    // Skip empty sections
                    if (empty($section['kapal']) && empty($section['voyage'])) {
                        continue;
                    }

                    // Kumpulkan kontainer yang dipilih
                    $kontainerIds = [];
                    if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                        foreach ($section['kontainer'] as $k) {
                            if (! empty($k['bl_id'])) {
                                $kontainerIds[] = [
                                    'bl_id' => $k['bl_id'],
                                    'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                    'size' => $k['size'] ?? null,
                                ];
                            }
                        }
                    }

                    // Clean numeric fields
                    $cleanNum = function ($val) {
                        return (float) str_replace(['.', ','], ['', '.'], $val ?? '0');
                    };

                    \App\Models\BiayaKapalThc::create([
                        'biaya_kapal_id' => $biayaKapal->id,
                        'kapal' => $section['kapal'] ?? null,
                        'voyage' => $section['voyage'] ?? null,
                        'vendor' => $section['vendor'] ?? null,
                        'kontainer_ids' => $kontainerIds,
                        'subtotal' => $cleanNum($section['subtotal'] ?? 0),
                        'biaya_dokumen_muat' => $cleanNum($section['biaya_dokumen_muat'] ?? 0),
                        'biaya_dokumen_bongkar' => $cleanNum($section['biaya_dokumen_bongkar'] ?? 0),
                        'biaya_materai' => $cleanNum($section['biaya_materai'] ?? 0),
                        'pph' => $cleanNum($section['pph'] ?? 0),
                        'total_biaya' => $cleanNum($section['total_biaya'] ?? 0),
                    ]);
                }

                // Auto-calculate nominal for THC from section totals
                $totalThc = \App\Models\BiayaKapalThc::where('biaya_kapal_id', $biayaKapal->id)->sum('total_biaya');
                $biayaKapal->update(['nominal' => $totalThc]);
            }

            // BIAYA DOKUMEN SECTIONS: Store Dokumen details
            if (! empty($validated['dokumen_sections'])) {
                $this->saveDokumenSections($biayaKapal, $validated['dokumen_sections']);
            }

            // BIAYA FREIGHT SECTIONS: Store Freight details
            if ($request->has('freight_sections') && ! empty($request->freight_sections)) {
                foreach ($request->freight_sections as $sectionIndex => $section) {
                    // Skip empty sections
                    if (empty($section['kapal']) && empty($section['voyage'])) {
                        continue;
                    }

                    // Kumpulkan kontainer yang dipilih
                    $kontainerIds = [];
                    if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                        foreach ($section['kontainer'] as $k) {
                            if (! empty($k['bl_id'])) {
                                $kontainerIds[] = [
                                    'bl_id' => $k['bl_id'],
                                    'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                    'size' => $k['size'] ?? null,
                                ];
                            }
                        }
                    }

                    // Clean numeric fields
                    $cleanNum = function ($val) {
                        return (float) str_replace(['.', ','], ['', '.'], $val ?? '0');
                    };

                    \App\Models\BiayaKapalFreight::create([
                        'biaya_kapal_id' => $biayaKapal->id,
                        'kapal' => $section['kapal'] ?? null,
                        'voyage' => $section['voyage'] ?? null,
                        'vendor' => $section['vendor'] ?? null,
                        'kontainer_ids' => $kontainerIds,
                        'subtotal' => $cleanNum($section['subtotal'] ?? 0),
                        'biaya_dokumen' => $cleanNum($section['biaya_dokumen'] ?? 0),
                        'biaya_materai' => $cleanNum($section['biaya_materai'] ?? 0),
                        'pph' => $cleanNum($section['pph'] ?? 0),
                        'total_biaya' => $cleanNum($section['total_biaya'] ?? 0),
                    ]);
                }

                // Auto-calculate nominal for Freight from section totals
                $totalFreight = \App\Models\BiayaKapalFreight::where('biaya_kapal_id', $biayaKapal->id)->sum('total_biaya');
                $biayaKapal->update(['nominal' => $totalFreight]);
            }

            // BIAYA LOLO SECTIONS: Store Lolo details
            if ($request->has('lolo_sections') && ! empty($request->lolo_sections)) {
                foreach ($request->lolo_sections as $sectionIndex => $section) {
                    // Skip empty sections
                    if (empty($section['kapal']) && empty($section['voyage'])) {
                        continue;
                    }

                    // Kumpulkan kontainer yang dipilih
                    $kontainerIds = [];
                    if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                        foreach ($section['kontainer'] as $k) {
                            if (! empty($k['bl_id'])) {
                                $kontainerIds[] = [
                                    'bl_id' => $k['bl_id'],
                                    'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                    'size' => $k['size'] ?? null,
                                ];
                            }
                        }
                    }

                    // Clean numeric fields
                    $cleanNum = function ($val) {
                        return (float) str_replace(['.', ','], ['', '.'], $val ?? '0');
                    };

                    \App\Models\BiayaKapalLolo::create([
                        'biaya_kapal_id' => $biayaKapal->id,
                        'kapal' => $section['kapal'] ?? null,
                        'voyage' => $section['voyage'] ?? null,
                        'lokasi' => $section['lokasi'] ?? null,
                        'vendor' => $section['vendor'] ?? null,
                        'kontainer_ids' => $kontainerIds,
                        'subtotal' => $cleanNum($section['subtotal'] ?? 0),
                        'biaya_materai' => $cleanNum($section['biaya_materai'] ?? 0),
                        'ppn' => $cleanNum($section['ppn'] ?? 0),
                        'pph' => $cleanNum($section['pph'] ?? 0),
                        'adjustment' => $cleanNum($section['adjustment'] ?? 0),
                        'notes_adjustment' => $section['notes_adjustment'] ?? null,
                        'total_biaya' => $cleanNum($section['total_biaya'] ?? 0),
                    ]);
                }

                // Auto-calculate nominal for LOLO from section totals
                $totalLolo = \App\Models\BiayaKapalLolo::where('biaya_kapal_id', $biayaKapal->id)->sum('total_biaya');
                $biayaKapal->update(['nominal' => $totalLolo]);
            }

            // BIAYA STORAGE SECTIONS: Store Storage details
            if ($request->has('storage_sections') && ! empty($request->storage_sections)) {
                foreach ($request->storage_sections as $sectionIndex => $section) {
                    // Skip empty sections
                    if (empty($section['kapal']) && empty($section['voyage'])) {
                        continue;
                    }

                    // Kumpulkan kontainer yang dipilih
                    $kontainerIds = [];
                    $kontainerSisaTotal = 0;
                    if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                        foreach ($section['kontainer'] as $k) {
                            if (! empty($k['bl_id'])) {
                                $kontainerDetail = [
                                    'bl_id' => $k['bl_id'],
                                    'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                    'size' => $k['size'] ?? null,
                                    'nominal_dp' => (float) str_replace(['.', ','], ['', '.'], $k['nominal_dp'] ?? '0'),
                                    'dpp' => (float) str_replace(['.', ','], ['', '.'], $k['dpp'] ?? '0'),
                                    'sisa_pembayaran' => (float) str_replace(['.', ','], ['', '.'], $k['sisa_pembayaran'] ?? '0'),
                                    'hari_massa_1' => $k['hari_massa_1'] ?? 0,
                                    'hari_massa_2' => $k['hari_massa_2'] ?? 0,
                                ];
                                $kontainerIds[] = $kontainerDetail;
                                $kontainerSisaTotal += $kontainerDetail['sisa_pembayaran'];
                            }
                        }
                    }

                    // Clean numeric fields
                    $cleanNum = function ($val) {
                        return (float) str_replace(['.', ','], ['', '.'], $val ?? '0');
                    };

                    $nilaiTagihan = $cleanNum($section['total_biaya'] ?? 0);
                    $paymentMode = $section['payment_mode'] ?? 'lunas';
                    $dpStorageId = null;
                    $nominalDibayar = $nilaiTagihan;
                    $sisaPembayaran = 0;

                    if ($paymentMode === 'dp') {
                        $nominalDibayar = $cleanNum($section['nominal_dibayar'] ?? 0);
                        if ($nominalDibayar <= 0) {
                            throw new \InvalidArgumentException('Nominal DP storage harus lebih dari 0.');
                        }
                        // Total tagihan belum diketahui pada saat DP dibuat.
                        // Simpan hanya nominal yang sudah dibayar; nilai tagihan
                        // dan sisa dihitung saat transaksi pelunasan dibuat.
                        $nilaiTagihan = 0;
                        $sisaPembayaran = 0;
                    } elseif ($paymentMode === 'pelunasan_dp') {
                        $dpStorageId = $section['dp_storage_id'] ?? null;
                        $dpStorage = $dpStorageId ? \App\Models\BiayaKapalStorage::lockForUpdate()->find($dpStorageId) : null;
                        if (! $dpStorage || $dpStorage->payment_mode !== 'dp' || $dpStorage->nominal_dibayar <= 0 || $dpStorage->pelunasanDetails()->exists()) {
                            throw new \InvalidArgumentException('Referensi DP storage tidak valid atau sudah lunas.');
                        }
                        // Referensi DP adalah sumber utama identitas transaksi pelunasan.
                        // Nilai kapal/voyage/vendor dari form dapat berbeda format atau
                        // masih kosong setelah pemilihan otomatis, sehingga gunakan nilai
                        // yang tersimpan pada DP agar pelunasan tetap terhubung dengan benar.
                        $section['kapal'] = $dpStorage->kapal;
                        $section['voyage'] = $dpStorage->voyage;
                        $section['vendor'] = $dpStorage->vendor;
                        $nominalDibayar = $cleanNum($section['total_biaya'] ?? 0);
                        if ($kontainerSisaTotal > 0) {
                            $nominalDibayar = $kontainerSisaTotal;
                        }
                        if ($nominalDibayar < 0) {
                            throw new \InvalidArgumentException('Total pelunasan tidak boleh kurang dari 0.');
                        }
                        $nilaiTagihan = (float) $dpStorage->nominal_dibayar + $nominalDibayar;
                        $sisaPembayaran = 0;
                        $dpStorage->update(['sisa_pembayaran' => 0]);
                    }

                    \App\Models\BiayaKapalStorage::create([
                        'biaya_kapal_id' => $biayaKapal->id,
                        'kapal' => $section['kapal'] ?? null,
                        'voyage' => $section['voyage'] ?? null,
                        'lokasi' => $section['lokasi'] ?? null,
                        'vendor' => $section['vendor'] ?? null,
                        'kontainer_ids' => $kontainerIds,
                        'subtotal' => $cleanNum($section['subtotal'] ?? 0),
                        'biaya_materai' => $cleanNum($section['biaya_materai'] ?? 0),
                        'ppn' => $cleanNum($section['ppn'] ?? 0),
                        'pph' => $cleanNum($section['pph'] ?? 0),
                        'adjustment' => $cleanNum($section['adjustment'] ?? 0),
                        'notes_adjustment' => $section['notes_adjustment'] ?? null,
                        'payment_mode' => $paymentMode,
                        'dp_storage_id' => $dpStorageId,
                        'nilai_tagihan' => $nilaiTagihan,
                        'nominal_dibayar' => $nominalDibayar,
                        'sisa_pembayaran' => $sisaPembayaran,
                        // Nilai yang direkap sebagai biaya adalah uang yang benar-benar dibayarkan.
                        'total_biaya' => $nominalDibayar,
                    ]);
                }

                // Auto-calculate nominal for STORAGE from section totals
                $totalStorage = \App\Models\BiayaKapalStorage::where('biaya_kapal_id', $biayaKapal->id)->sum('total_biaya');
                $biayaKapal->update(['nominal' => $totalStorage]);
            }

            // BIAYA DEMURRAGE SECTIONS: Store Demurrage details
            if ($request->has('demurrage_sections') && ! empty($request->demurrage_sections)) {
                foreach ($request->demurrage_sections as $sectionIndex => $section) {
                    // Skip empty sections
                    if (empty($section['kapal']) && empty($section['voyage'])) {
                        continue;
                    }

                    // Kumpulkan kontainer yang dipilih
                    $kontainerIds = [];
                    if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                        foreach ($section['kontainer'] as $k) {
                            if (! empty($k['bl_id'])) {
                                $kontainerIds[] = [
                                    'bl_id' => $k['bl_id'],
                                    'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                    'size' => $k['size'] ?? null,
                                    'hari' => $k['hari'] ?? 1,
                                ];
                            }
                        }
                    }

                    // Clean numeric fields
                    $cleanNum = function ($val) {
                        return (float) str_replace(['.', ','], ['', '.'], $val ?? 0);
                    };

                    \App\Models\BiayaKapalDemurrage::create([
                        'biaya_kapal_id' => $biayaKapal->id,
                        'kapal' => $section['kapal'] ?? null,
                        'voyage' => $section['voyage'] ?? null,
                        'lokasi' => $section['lokasi'] ?? null,
                        'vendor' => $section['vendor'] ?? null,
                        'penerima' => $section['penerima'] ?? null,
                        'rekening' => $section['rekening'] ?? null,
                        'kontainer_ids' => $kontainerIds,
                        'subtotal' => $cleanNum($section['subtotal'] ?? 0),
                        'biaya_materai' => $cleanNum($section['biaya_materai'] ?? 0),
                        'ppn' => $cleanNum($section['ppn'] ?? 0),
                        'pph' => $cleanNum($section['pph'] ?? 0),
                        'adjustment' => $cleanNum($section['adjustment'] ?? 0),
                        'notes_adjustment' => $section['notes_adjustment'] ?? null,
                        'total_biaya' => $cleanNum($section['total_biaya'] ?? 0),
                    ]);
                }

                // Auto-calculate nominal for DEMURRAGE from section totals
                $totalDemurrage = \App\Models\BiayaKapalDemurrage::where('biaya_kapal_id', $biayaKapal->id)->sum('total_biaya');
                $biayaKapal->update(['nominal' => $totalDemurrage]);
            }

            // BIAYA NOTA RETUR SECTIONS: Store Nota Retur details
            if ($request->has('nota_retur_sections') && ! empty($request->nota_retur_sections)) {
                foreach ($request->nota_retur_sections as $sectionIndex => $section) {
                    // Skip empty sections
                    if (empty($section['no_invoice'])) {
                        continue;
                    }

                    // Kumpulkan kontainer yang dipilih (if any)
                    $kontainerIds = [];
                    if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                        foreach ($section['kontainer'] as $k) {
                            if (! empty($k['bl_id'])) {
                                $kontainerIds[] = [
                                    'bl_id' => $k['bl_id'],
                                    'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                    'size' => $k['size'] ?? null,
                                    'hari' => isset($k['hari']) ? (float) $k['hari'] : 1.0,
                                ];
                            }
                        }
                    }

                    // Clean numeric fields
                    $cleanNum = function ($val) {
                        return (float) str_replace(['.', ','], ['', '.'], $val ?? 0);
                    };

                    \App\Models\BiayaKapalNotaRetur::create([
                        'biaya_kapal_id' => $biayaKapal->id,
                        'no_invoice' => $section['no_invoice'] ?? null,
                        'kapal' => $section['kapal'] ?? null,
                        'voyage' => $section['voyage'] ?? null,
                        'lokasi' => ! empty($section['lokasi_manual']) ? $section['lokasi_manual'] : ($section['lokasi'] ?? null),
                        'vendor' => $section['vendor'] ?? null,
                        'penerima' => $section['penerima'] ?? null,
                        'rekening' => $section['rekening'] ?? null,
                        'kontainer_ids' => $kontainerIds,
                        'subtotal' => $cleanNum($section['subtotal'] ?? 0),
                        'biaya_materai' => $cleanNum($section['biaya_materai'] ?? 0),
                        'ppn' => $cleanNum($section['ppn'] ?? 0),
                        'pph' => $cleanNum($section['pph'] ?? 0),
                        'adjustment' => $cleanNum($section['adjustment'] ?? 0),
                        'notes_adjustment' => $section['notes_adjustment'] ?? null,
                        'total_biaya' => $cleanNum($section['total_biaya'] ?? 0),
                    ]);
                }

                // Auto-calculate nominal for NOTA RETUR from section totals
                $totalNotaRetur = \App\Models\BiayaKapalNotaRetur::where('biaya_kapal_id', $biayaKapal->id)->sum('total_biaya');
                $biayaKapal->update(['nominal' => $totalNotaRetur]);
            }

            // BIAYA KLAIM SECTIONS: Store Klaim details
            if ($request->has('klaim_sections') && ! empty($request->klaim_sections)) {
                foreach ($request->klaim_sections as $sectionIndex => $section) {
                    // Skip empty sections
                    if (empty($section['kapal']) && empty($section['voyage']) && empty($section['kontainer'])) {
                        continue;
                    }

                    // Kumpulkan kontainer yang dipilih
                    $kontainerIds = [];
                    if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                        foreach ($section['kontainer'] as $k) {
                            if (! empty($k['bl_id'])) {
                                $kontainerIds[] = [
                                    'bl_id' => $k['bl_id'],
                                    'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                    'size' => $k['size'] ?? null,
                                    'biaya_klaim' => (float) str_replace(['.', ','], ['', '.'], $k['biaya_klaim'] ?? 0),
                                    'keterangan' => $k['keterangan'] ?? null,
                                ];
                            }
                        }
                    }

                    $cleanNum = function ($val) {
                        return (float) str_replace(['.', ','], ['', '.'], $val ?? 0);
                    };

                    $klaimPenerima = $request->input('klaim_penerima')
                        ?: ($section['penerima'] ?? ($validated['penerima'] ?? null));

                    \App\Models\BiayaKapalKlaim::create([
                        'biaya_kapal_id' => $biayaKapal->id,
                        'kapal' => $section['kapal'] ?? null,
                        'lokasi' => $section['lokasi'] ?? null,
                        'voyage' => $section['voyage'] ?? null,
                        'vendor' => $section['vendor'] ?? null,
                        'penerima' => $klaimPenerima,
                        'kontainer_ids' => $kontainerIds,
                        'subtotal' => $cleanNum($section['subtotal'] ?? 0),
                        'total_biaya' => $cleanNum($section['total_biaya'] ?? 0),
                        'keterangan' => $section['keterangan'] ?? null,
                    ]);
                }

                // Auto-calculate nominal for KLAIM from section totals & sync root penerima/rekening/bank
                $totalKlaim = \App\Models\BiayaKapalKlaim::where('biaya_kapal_id', $biayaKapal->id)->sum('total_biaya');
                $updatePayload = ['nominal' => $totalKlaim];
                $finalPenerima = $request->input('klaim_penerima')
                    ?: ($biayaKapal->penerima ?: collect($request->klaim_sections)->pluck('penerima')->filter()->first());
                if ($finalPenerima) {
                    $updatePayload['penerima'] = $finalPenerima;
                }
                if ($request->filled('klaim_nomor_rekening')) {
                    $updatePayload['nomor_rekening'] = $request->input('klaim_nomor_rekening');
                }
                if ($request->filled('klaim_bank_id')) {
                    $updatePayload['bank_id'] = $request->input('klaim_bank_id');
                }
                $biayaKapal->update($updatePayload);
            }

            // BIAYA LABUH TAMBAT SECTIONS: Store labuh tambat details
            if ($request->has('labuh_tambat') && ! empty($request->labuh_tambat)) {
                foreach ($request->labuh_tambat as $sectionIndex => $section) {
                    if (empty($section['kapal']) && empty($section['vendor'])) {
                        continue;
                    }

                    if (isset($section['types']) && is_array($section['types'])) {
                        foreach ($section['types'] as $typeIndex => $typeId) {
                            $typeKeterangan = '';
                            $isLumpsum = isset($section['type_is_lumpsum'][$typeIndex]) && $section['type_is_lumpsum'][$typeIndex] == '1';
                            $kuantitasRaw = $section['type_tonase'][$typeIndex] ?? '0';
                            $kuantitas = floatval(str_replace(',', '.', (string) $kuantitasRaw));

                            $hargaRaw = $section['custom_prices'][$typeIndex] ?? '0';
                            $harga = floatval(str_replace(',', '.', (string) $hargaRaw));

                            if ($typeId === 'MANUAL') {
                                $typeKeterangan = $section['manual_names'][$typeIndex] ?? 'MANUAL';
                            } else {
                                $masterType = \App\Models\MasterPricelistLabuhTambat::find($typeId);
                                $typeKeterangan = $masterType ? $masterType->keterangan : 'N/A';
                            }

                            $subTotal = $isLumpsum ? $harga : ($harga * $kuantitas);

                            // Identification of Fuel Surcharge for PPN
                            $ppn = 0;
                            if (str_contains(strtolower($typeKeterangan), 'fuel surcharge')) {
                                $ppn = round($subTotal * 0.11);
                            }

                            $biayaMaterai = $typeIndex === 0 ? ($section['biaya_materai'] ?? 0) : 0; // Add materai only to the first item in section
                            $voyageAdjustment = $typeIndex === array_key_first($section['types']) ? (float) ($section['adjustment'] ?? 0) : 0;
                            $grandTotal = $subTotal + $ppn + $biayaMaterai + $voyageAdjustment;

                            BiayaKapalLabuhTambat::create([
                                'biaya_kapal_id' => $biayaKapal->id,
                                'kapal' => $section['kapal'] ?? null,
                                'voyage' => $section['voyage'] ?? null,
                                'vendor' => $section['vendor'] ?? null,
                                'lokasi' => $section['lokasi'] ?? null,
                                'type_id' => $typeId === 'MANUAL' ? null : $typeId,
                                'type_keterangan' => $typeKeterangan,
                                'is_lumpsum' => $isLumpsum,
                                'kuantitas' => $kuantitas,
                                'harga' => $harga,
                                'sub_total' => $subTotal,
                                'ppn' => $ppn,
                                'biaya_materai' => $biayaMaterai,
                                'adjustment' => $voyageAdjustment,
                                'adjustment_reason' => $typeIndex === array_key_first($section['types']) ? ($section['adjustment_reason'] ?? null) : null,
                                'grand_total' => $grandTotal,
                                'penerima' => $section['penerima'] ?? null,
                                'nomor_rekening' => $section['nomor_rekening'] ?? null,
                                'bank_id' => $section['bank_id'] ?? null,
                                'nomor_referensi' => $section['nomor_referensi'] ?? null,
                                'tanggal_invoice_vendor' => ! empty($section['tanggal_invoice_vendor']) ? $section['tanggal_invoice_vendor'] : null,
                            ]);
                        }
                    }
                }
            }

            // AUTO-CALCULATE NOMINAL FOR LABUH TAMBAT
            if ($request->has('labuh_tambat') && ! empty($request->labuh_tambat)) {
                $totalLabuh = BiayaKapalLabuhTambat::where('biaya_kapal_id', $biayaKapal->id)->sum('grand_total');

                // Handle adjustment
                $adjustment = 0;
                if ($request->has('labuh_tambat_adjustment')) {
                    $adjustmentRaw = $request->input('labuh_tambat_adjustment', 0);
                    $adjustment = floatval(str_replace(['.', ','], ['', '.'], (string) $adjustmentRaw));
                }

                $biayaKapal->update([
                    'nominal' => $totalLabuh + $adjustment,
                    'adjustment' => $adjustment,
                ]);
            }

            if ($request->has('meratus') && ! empty($request->meratus)) {
                app(\App\Services\MeratusBillingService::class)->replace($biayaKapal, $request->meratus);
            }

            if ($request->has('temas') && ! empty($request->temas)) {
                app(\App\Services\TemasBillingService::class)->replace($biayaKapal, $request->temas);
            }

            // BIAYA TANTO SECTIONS: Store Tanto details
            if ($request->has('tanto') && ! empty($request->tanto)) {
                foreach ($request->tanto as $sectionIndex => $section) {
                    if (empty($section['kapal']) && empty($section['voyage'])) {
                        continue;
                    }

                    if (isset($section['types']) && is_array($section['types'])) {
                        foreach ($section['types'] as $typeIndex => $typeId) {
                            $jenisBiaya = '';
                            $price = floatval($section['custom_prices'][$typeIndex] ?? 0);
                            $qty = floatval($section['quantities'][$typeIndex] ?? 0);
                            $nomorKontainer = $section['nomor_kontainers'][$typeIndex] ?? null;
                            $blId = isset($section['bl_ids'][$typeIndex]) && $section['bl_ids'][$typeIndex] !== '' ? intval($section['bl_ids'][$typeIndex]) : null;
                            $lokasiItem = $section['lokasi_items'][$typeIndex] ?? null;
                            $sizeItem = $section['size_items'][$typeIndex] ?? null;
                            $isMuat = isset($section['is_muat'][$typeIndex]) && $section['is_muat'][$typeIndex] == '1';
                            $isBongkar = isset($section['is_bongkar'][$typeIndex]) && $section['is_bongkar'][$typeIndex] == '1';

                            $pricelistId = null;
                            if ($typeId === 'MANUAL') {
                                $jenisBiaya = $section['manual_names'][$typeIndex] ?? 'MANUAL';
                            } else {
                                $masterType = \App\Models\PricelistTanto::find($typeId);
                                $jenisBiaya = $masterType ? $masterType->jenis_biaya : 'N/A';
                                $pricelistId = $typeId;
                            }

                            $subTotal = $price * $qty;

                            // Extract section-level values (only for the first item to avoid double counting)
                            $pph = 0;
                            $ppn = 0;
                            $pphActive = false;
                            $ppnActive = false;
                            $biayaMaterai = 0;
                            $adjustment = 0;

                            if ($typeIndex == 0) {
                                $pphRaw = $section['pph'] ?? 0;
                                $pph = floatval($pphRaw);

                                $ppnRaw = $section['ppn'] ?? 0;
                                $ppn = floatval($ppnRaw);

                                // Checkboxes in Laravel are only present if checked
                                $pphActive = isset($section['pph_active']);
                                $ppnActive = isset($section['ppn_active']);

                                $biayaMateraiRaw = $section['biaya_materai'] ?? 0;
                                $biayaMaterai = floatval($biayaMateraiRaw);

                                $adjustmentRaw = $section['adjustment'] ?? 0;
                                $adjustment = floatval($adjustmentRaw);

                                $biayaAdminRaw = $section['biaya_admin'] ?? 0;
                                $biayaAdmin = floatval($biayaAdminRaw);
                            }

                            $pphForCalc = $pphActive ? $pph : 0;
                            $ppnForCalc = $ppnActive ? $ppn : 0;

                            $grandTotal = $subTotal + $ppnForCalc - $pphForCalc + ($typeIndex == 0 ? $biayaMaterai + $adjustment + $biayaAdmin : 0);

                            BiayaKapalTanto::create([
                                'biaya_kapal_id' => $biayaKapal->id,
                                'kapal' => $section['kapal'] ?? null,
                                'voyage' => $section['voyage'] ?? null,
                                'nomor_kontainer' => $nomorKontainer,
                                'bl_id' => $blId,
                                'pricelist_tanto_id' => $pricelistId,
                                'jenis_biaya' => $jenisBiaya,
                                'lokasi' => $lokasiItem,
                                'size' => $sizeItem,
                                'is_muat' => $isMuat,
                                'is_bongkar' => $isBongkar,
                                'harga' => $price,
                                'kuantitas' => $qty,
                                'sub_total' => $subTotal,
                                'pph' => $pph,
                                'ppn' => $ppn,
                                'pph_active' => $pphActive,
                                'ppn_active' => $ppnActive,
                                'biaya_materai' => $typeIndex == 0 ? $biayaMaterai : 0,
                                'adjustment' => $typeIndex == 0 ? $adjustment : 0,
                                'biaya_admin' => $typeIndex == 0 ? $biayaAdmin : 0,
                                'grand_total' => $grandTotal,
                                'penerima' => $section['penerima'] ?? null,
                                'nomor_rekening' => $section['nomor_rekening'] ?? null,
                                'nomor_referensi' => $section['nomor_referensi'] ?? null,
                                'tanggal_invoice_vendor' => ! empty($section['tanggal_invoice_vendor']) ? $section['tanggal_invoice_vendor'] : null,
                                'keterangan' => $section['keterangan'] ?? null,
                            ]);
                        }
                    }
                }

                // Auto-calculate nominal for Tanto from section totals
                $totalTanto = BiayaKapalTanto::where('biaya_kapal_id', $biayaKapal->id)->sum('grand_total');
                $biayaKapal->update(['nominal' => $totalTanto]);
            }

            // BIAYA UMUM SECTIONS: Store Biaya Umum details
            if ($request->has('umum_sections') && ! empty($request->umum_sections)) {
                $totalUmum = 0;
                foreach ($request->umum_sections as $sectionIndex => $section) {
                    if (empty($section['nominal']) && empty($section['keterangan']) && empty($section['nama_vendor'])) {
                        continue;
                    }

                    $nominalRaw = $section['nominal'] ?? 0;
                    $nominal = floatval(str_replace(',', '.', str_replace('.', '', (string) $nominalRaw)));

                    $pphRaw = $section['pph'] ?? 0;
                    $pph = floatval(str_replace(',', '.', str_replace('.', '', (string) $pphRaw)));

                    \App\Models\BiayaKapalUmum::create([
                        'biaya_kapal_id' => $biayaKapal->id,
                        'kapal' => $section['kapal'] ?? null,
                        'voyage' => $section['voyage'] ?? null,
                        'nama_vendor' => $section['nama_vendor'] ?? null,
                        'penerima' => $section['penerima'] ?? null,
                        'nomor_rekening' => $section['nomor_rekening'] ?? null,
                        'bank_id' => $section['bank_id'] ?? null,
                        'keterangan' => $section['keterangan'] ?? null,
                        'nominal' => $nominal,
                        'pph' => $pph,
                    ]);

                    $totalUmum += ($nominal - $pph);
                }

                if ($totalUmum > 0) {
                    $biayaKapal->update(['nominal' => $totalUmum]);
                }
            }

            // Store barang details - Handle both old and new structure
            $barangDetails = [];

            // NEW STRUCTURE: kapal sections (for multi-kapal biaya buruh)
            if ($request->has('kapal_sections') && ! empty($request->kapal_sections)) {
                $lokasi = $request->input('lokasi', 'jakarta');

                // Debug log: Log all kapal sections received
                Log::info('Kapal sections received in store method', [
                    'biaya_kapal_id' => $biayaKapal->id,
                    'lokasi' => $lokasi,
                    'sections_count' => count($request->kapal_sections),
                ]);

                if ($request->jenis_biaya === 'KB054') {
                    // MODE BURUH BONGKAR: Simpan ke tabel biaya_kapal_buruh_bongkars
                    foreach ($request->kapal_sections as $sectionIndex => $section) {
                        $kapalName = $section['kapal'] ?? null;
                        $voyageName = $section['voyage'] ?? null;

                        // Kumpulkan kontainer ids
                        $kontainerIds = [];
                        if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                            foreach ($section['kontainer'] as $k) {
                                if (! empty($k['bl_id'])) {
                                    $cleanNominalK = function ($val) {
                                        return (float) str_replace(['.', ','], ['', '.'], $val ?? '0');
                                    };
                                    $kontainerIds[] = [
                                        'bl_id' => $k['bl_id'],
                                        'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                        'size' => $k['size'] ?? null,
                                        'nominal' => $cleanNominalK($k['nominal'] ?? 0),
                                    ];
                                }
                            }
                        }

                        $cleanNum = function ($val) {
                            return (float) str_replace(['.', ','], ['', '.'], $val ?? '0');
                        };

                        $nominal = $cleanNum($section['nominal_manual'] ?? 0);
                        $adjustment = $cleanNum($section['adjustment'] ?? 0);
                        $notesAdjustment = $section['notes_adjustment'] ?? null;

                        $pphPercent = (float) str_replace(',', '.', (string) ($section['pph_percent'] ?? 0));
                        $pphAmount = $cleanNum($section['pph_amount'] ?? 0);

                        $totalNominal = ($nominal + $adjustment) - $pphAmount;

                        \App\Models\BiayaKapalBuruhBongkar::create([
                            'biaya_kapal_id' => $biayaKapal->id,
                            'kapal' => $kapalName,
                            'voyage' => $voyageName,
                            'kontainer_ids' => $kontainerIds,
                            'nominal' => $nominal,
                            'adjustment' => $adjustment,
                            'notes_adjustment' => $notesAdjustment,
                            'pph_percent' => $pphPercent,
                            'pph_amount' => $pphAmount,
                            'penerima_bukti_potong_pph_id' => $section['penerima_bukti_potong_pph_id'] ?? null,
                            'npwp' => $section['npwp'] ?? null,
                            'total_nominal' => $totalNominal,
                            'nomor_bukti' => $section['nomor_bukti'] ?? null,
                            'penerima' => $section['penerima'] ?? null,
                            'master_customer_buruh_id' => $section['master_customer_buruh_id'] ?? null,
                            'nama_vendor' => $section['nama_vendor'] ?? null,
                            'bank_id' => $section['bank_id'] ?? null,
                            'nomor_rekening' => $section['nomor_rekening'] ?? null,
                        ]);
                    }

                    // Auto calculate total for Buruh Bongkar
                    $totalBongkar = \App\Models\BiayaKapalBuruhBongkar::where('biaya_kapal_id', $biayaKapal->id)->sum('total_nominal');
                    $biayaKapal->update(['nominal' => $totalBongkar]);

                } elseif ($lokasi === 'batam') {
                    // MODE BATAM: Simpan ke tabel biaya_kapal_buruh_batams (tanpa barang/tenaga kerja)
                    // Ambil shared fields dari batam_shared (UI baru menggunakan 1 tabel bersama & 1 total nominal)
                    $batamShared = $request->input('batam_shared', []);
                    $cleanNumShared = function ($val) {
                        return (float) str_replace(['.', ','], ['', '.'], $val ?? '0');
                    };
                    // Persentase memakai desimal, bukan pemisah ribuan seperti nominal rupiah.
                    $sharedPphPercent = (float) str_replace(',', '.', (string) ($batamShared['pph_percent'] ?? 0));
                    $sharedNomorBukti = $batamShared['nomor_bukti'] ?? null;
                    $sharedPenerima = $batamShared['penerima'] ?? null;
                    $sharedNamaVendor = $batamShared['nama_vendor'] ?? null;
                    $sharedBankId = $batamShared['bank_id'] ?? null;
                    $sharedNomorRekening = $batamShared['nomor_rekening'] ?? null;

                    $sections = array_values($request->kapal_sections ?? []);
                    $sectionsCount = count($sections);

                    if (isset($batamShared['nominal'])) {
                        // UNIFIED 1 NOMINAL TOTAL MODE (Seluruh transaksi Batam dijadikan 1 nominal)
                        $sharedNominal = $cleanNumShared($batamShared['nominal'] ?? 0);
                        $sharedAdjustment = $cleanNumShared($batamShared['adjustment'] ?? 0);
                        $sharedNotesAdjustment = $batamShared['notes_adjustment'] ?? null;

                        $grandSubtotal = $sharedNominal + $sharedAdjustment;
                        $sharedPphAmountTotal = round($grandSubtotal * $sharedPphPercent / 100);
                        $grandTotalAll = $grandSubtotal - $sharedPphAmountTotal;

                        $allocatedNominalSum = 0;
                        $allocatedAdjSum = 0;
                        $allocatedPphSum = 0;

                        foreach ($sections as $index => $section) {
                            $isLast = ($index === $sectionsCount - 1);
                            $kapalName = $section['kapal'] ?? null;
                            $voyageName = $section['voyage'] ?? null;

                            // Kumpulkan kontainer ids
                            $kontainerIds = [];
                            if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                                foreach ($section['kontainer'] as $k) {
                                    if (! empty($k['bl_id'])) {
                                        $cleanNominalK = function ($val) {
                                            return (float) str_replace(['.', ','], ['', '.'], $val ?? '0');
                                        };
                                        $kontainerIds[] = [
                                            'bl_id' => $k['bl_id'],
                                            'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                            'size' => $k['size'] ?? null,
                                            'nominal' => $cleanNominalK($k['nominal'] ?? 0),
                                        ];
                                    }
                                }
                            }

                            $sectionKontainerSum = 0;
                            foreach ($kontainerIds as $itemK) {
                                $sectionKontainerSum += (float) ($itemK['nominal'] ?? 0);
                            }

                            if ($sectionsCount <= 1) {
                                $nominal = $sectionKontainerSum > 0 ? $sectionKontainerSum : $sharedNominal;
                                $adjustment = $sharedAdjustment;
                                $pphAmount = $sharedPphAmountTotal;
                            } elseif ($sectionKontainerSum > 0) {
                                $nominal = $sectionKontainerSum;
                                $sectionRatio = $grandSubtotal > 0 ? ($nominal / $grandSubtotal) : (1 / $sectionsCount);
                                $adjustment = round($sharedAdjustment * $sectionRatio);
                                $pphAmount = round($sharedPphAmountTotal * $sectionRatio);
                                $allocatedNominalSum += $nominal;
                                $allocatedAdjSum += $adjustment;
                                $allocatedPphSum += $pphAmount;
                            } elseif ($isLast) {
                                $nominal = max(0, $sharedNominal - $allocatedNominalSum);
                                $adjustment = $sharedAdjustment - $allocatedAdjSum;
                                $pphAmount = $sharedPphAmountTotal - $allocatedPphSum;
                            } else {
                                $nominal = round($sharedNominal / $sectionsCount);
                                $adjustment = round($sharedAdjustment / $sectionsCount);
                                $pphAmount = round($sharedPphAmountTotal / $sectionsCount);

                                $allocatedNominalSum += $nominal;
                                $allocatedAdjSum += $adjustment;
                                $allocatedPphSum += $pphAmount;
                            }

                            $totalNominal = ($nominal + $adjustment) - $pphAmount;

                            \App\Models\BiayaKapalBuruhBatam::create([
                                'biaya_kapal_id' => $biayaKapal->id,
                                'kapal' => $kapalName,
                                'voyage' => $voyageName,
                                'kontainer_ids' => $kontainerIds,
                                'nominal' => $nominal,
                                'adjustment' => $adjustment,
                                'notes_adjustment' => $sharedNotesAdjustment,
                                'pph_percent' => $sharedPphPercent,
                                'pph_amount' => $pphAmount,
                                'total_nominal' => $totalNominal,
                                'nomor_bukti' => $sharedNomorBukti,
                                'penerima' => $sharedPenerima,
                                'nama_vendor' => $sharedNamaVendor,
                                'bank_id' => $sharedBankId,
                                'nomor_rekening' => $sharedNomorRekening,
                            ]);
                        }

                        $biayaKapal->update(['nominal' => $grandTotalAll]);
                    } else {
                        // Fallback behavior lama jika bukan sharedNominal
                        $allSectionNominals = [];
                        foreach ($sections as $sectionIndex => $section) {
                            $cleanNum = function ($val) {
                                return (float) str_replace(['.', ','], ['', '.'], $val ?? '0');
                            };
                            $nominal = $cleanNum($section['nominal_manual'] ?? 0);
                            $adjustment = $cleanNum($section['adjustment'] ?? 0);
                            $allSectionNominals[$sectionIndex] = $nominal + $adjustment;
                        }
                        $grandSubtotal = array_sum($allSectionNominals);
                        $useBatamShared = ! empty($batamShared);
                        $sharedPphAmountTotal = $useBatamShared ? round($grandSubtotal * $sharedPphPercent / 100) : 0;

                        foreach ($sections as $sectionIndex => $section) {
                            $kapalName = $section['kapal'] ?? null;
                            $voyageName = $section['voyage'] ?? null;

                            $kontainerIds = [];
                            if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                                foreach ($section['kontainer'] as $k) {
                                    if (! empty($k['bl_id'])) {
                                        $cleanNominalK = function ($val) {
                                            return (float) str_replace(['.', ','], ['', '.'], $val ?? '0');
                                        };
                                        $kontainerIds[] = [
                                            'bl_id' => $k['bl_id'],
                                            'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                            'size' => $k['size'] ?? null,
                                            'nominal' => $cleanNominalK($k['nominal'] ?? 0),
                                        ];
                                    }
                                }
                            }

                            $cleanNum = function ($val) {
                                return (float) str_replace(['.', ','], ['', '.'], $val ?? '0');
                            };

                            $nominal = $cleanNum($section['nominal_manual'] ?? 0);
                            $adjustment = $cleanNum($section['adjustment'] ?? 0);
                            $notesAdjustment = $section['notes_adjustment'] ?? null;

                            if ($useBatamShared) {
                                $sectionSubtotal = $nominal + $adjustment;
                                $pphPercent = $sharedPphPercent;
                                $pphAmount = $grandSubtotal > 0 ? round($sharedPphAmountTotal * ($sectionSubtotal / $grandSubtotal)) : 0;
                            } else {
                                $pphPercent = (float) str_replace(',', '.', (string) ($section['pph_percent'] ?? 0));
                                $pphAmount = $cleanNum($section['pph_amount'] ?? 0);
                            }

                            $totalNominal = ($nominal + $adjustment) - $pphAmount;

                            $nomorBukti = $useBatamShared ? $sharedNomorBukti : ($section['nomor_bukti'] ?? null);
                            $penerima = $useBatamShared ? $sharedPenerima : ($section['penerima'] ?? null);
                            $namaVendor = $useBatamShared ? $sharedNamaVendor : ($section['nama_vendor'] ?? null);
                            $bankId = $useBatamShared ? $sharedBankId : ($section['bank_id'] ?? null);
                            $nomorRekening = $useBatamShared ? $sharedNomorRekening : ($section['nomor_rekening'] ?? null);

                            \App\Models\BiayaKapalBuruhBatam::create([
                                'biaya_kapal_id' => $biayaKapal->id,
                                'kapal' => $kapalName,
                                'voyage' => $voyageName,
                                'kontainer_ids' => $kontainerIds,
                                'nominal' => $nominal,
                                'adjustment' => $adjustment,
                                'notes_adjustment' => $notesAdjustment,
                                'pph_percent' => $pphPercent,
                                'pph_amount' => $pphAmount,
                                'total_nominal' => $totalNominal,
                                'nomor_bukti' => $nomorBukti,
                                'penerima' => $penerima,
                                'master_customer_buruh_id' => $section['master_customer_buruh_id'] ?? null,
                                'nama_vendor' => $namaVendor,
                                'bank_id' => $bankId,
                                'nomor_rekening' => $nomorRekening,
                            ]);
                        }

                        $totalBatam = \App\Models\BiayaKapalBuruhBatam::where('biaya_kapal_id', $biayaKapal->id)->sum('total_nominal');
                        $biayaKapal->update(['nominal' => $totalBatam]);
                    }

                } else {
                    // MODE JAKARTA: Behavior lama
                    foreach ($request->kapal_sections as $sectionIndex => $section) {
                        // Debug: Log raw section data
                        Log::info("Raw section data for index $sectionIndex", ['section' => $section]);

                        $kapalName = $section['kapal'] ?? null;
                        $voyageName = $section['voyage'] ?? null;
                        $sectionTotalNominal = $section['total_nominal'] ?? 0;
                        $sectionDp = $section['dp'] ?? 0;
                        $sectionSisa = $section['sisa_pembayaran'] ?? 0;
                        $sectionAdjustment = $section['adjustment'] ?? 0;
                        $sectionNotesAdjustment = $section['notes_adjustment'] ?? null;

                        BiayaKapalTanggalBayar::updateOrCreate(
                            [
                                'biaya_kapal_id' => $biayaKapal->id,
                                'kapal' => $kapalName,
                                'voyage' => $voyageName,
                            ],
                            ['tanggal_bayar' => $section['tanggal_bayar'] ?? null]
                        );

                        Log::info("Processing kapal section $sectionIndex", [
                            'kapal' => $kapalName,
                            'voyage' => $voyageName,
                            'total_nominal' => $sectionTotalNominal,
                            'barang_count' => isset($section['barang']) ? count($section['barang']) : 0,
                        ]);

                        $sectionHasData = false; // Track if section has any saved items

                        if (isset($section['barang']) && is_array($section['barang'])) {
                            foreach ($section['barang'] as $item) {
                                // Normalize inputs (trim strings, convert decimals)
                                $barangIdRaw = $item['barang_id'] ?? null;
                                $barangId = is_string($barangIdRaw) ? trim($barangIdRaw) : $barangIdRaw;

                                $jumlah = floatval($item['jumlah'] ?? 0);

                                // Basic validation: skip if missing barang id or non-positive jumlah
                                if (empty($barangId) || $jumlah <= 0) {

                                    // Log skipped items for easier debugging

                                    Log::warning('Skipping kapal section barang during save: missing barang_id or jumlah <= 0', [
                                        'biaya_kapal_id' => $biayaKapal->id ?? null,
                                        'section_index' => $sectionIndex,
                                        'kapal' => $kapalName,
                                        'voyage' => $voyageName,
                                        'item' => $item,
                                    ]);

                                    continue;
                                }

                                $barang = PricelistBuruh::find($barangId);
                                if (! $barang) {
                                    Log::warning('PricelistBuruh not found for barang_id while saving kapal section', ['barang_id' => $barangId, 'item' => $item]);

                                    continue;
                                }

                                $subtotal = $barang->tarif * $jumlah;

                                // Save to biaya_kapal_barang table with kapal, voyage, and DP info
                                BiayaKapalBarang::create([
                                    'biaya_kapal_id' => $biayaKapal->id,
                                    'pricelist_buruh_id' => $barang->id,
                                    'kapal' => $kapalName,
                                    'voyage' => $voyageName,
                                    'jumlah' => $jumlah,
                                    'tarif' => $barang->tarif,
                                    'subtotal' => $subtotal,
                                    'total_nominal' => $sectionTotalNominal,
                                    'dp' => $sectionDp,
                                    'sisa_pembayaran' => $sectionSisa,
                                    'adjustment' => $sectionAdjustment,
                                    'notes_adjustment' => $sectionNotesAdjustment,
                                ]);

                                $sectionHasData = true; // Mark that section has saved data

                                // Build keterangan string with kapal, voyage, and DP info
                                $barangDetails[] = "[$kapalName - Voyage $voyageName] ".$barang->barang.' x '.$jumlah.' = Rp '.number_format($subtotal, 0, ',', '.');
                            }

                            // Add section summary to barang details
                            if ($sectionDp > 0 || $sectionSisa > 0) {
                                $barangDetails[] = '  → Total: Rp '.number_format($sectionTotalNominal, 0, ',', '.').
                                                ' | DP: Rp '.number_format($sectionDp, 0, ',', '.').
                                                ' | Sisa: Rp '.number_format($sectionSisa, 0, ',', '.');
                            }
                        }

                        // SAVE TENAGA KERJA / BURUH workers
                        if (isset($section['tenaga_kerja']) && is_array($section['tenaga_kerja'])) {
                            foreach ($section['tenaga_kerja'] as $tk) {
                                if (! empty($tk['buruh_id']) && ! empty($tk['nominal'])) {
                                    \App\Models\BiayaKapalTenagaKerja::create([
                                        'biaya_kapal_id' => $biayaKapal->id,
                                        'buruh_id' => $tk['buruh_id'],
                                        'nominal' => $tk['nominal'],
                                        'kapal' => $kapalName,
                                        'voyage' => $voyageName,
                                    ]);
                                    $sectionHasData = true;
                                }
                            }
                        }

                        // IMPORTANT: If section has kapal/voyage but no valid barang data saved,
                        // create a placeholder record so the kapal appears in print
                        if (! $sectionHasData && ! empty($kapalName) && ! empty($voyageName)) {
                            Log::warning("Section $sectionIndex has no barang data, creating placeholder", [
                                'kapal' => $kapalName,
                                'voyage' => $voyageName,
                            ]);

                            // Create placeholder with null pricelist_buruh_id and 0 values
                            BiayaKapalBarang::create([
                                'biaya_kapal_id' => $biayaKapal->id,
                                'pricelist_buruh_id' => null,
                                'kapal' => $kapalName,
                                'voyage' => $voyageName,
                                'jumlah' => 0,
                                'tarif' => 0,
                                'subtotal' => 0,
                                'total_nominal' => $sectionTotalNominal,
                                'dp' => $sectionDp,
                                'sisa_pembayaran' => $sectionSisa,
                                'adjustment' => $sectionAdjustment,
                                'notes_adjustment' => $sectionNotesAdjustment,
                            ]);
                        }
                    }

                    // Save payment details from first section to main biaya_kapal record (for print view)
                    $firstSection = collect($request->kapal_sections)->first();
                    if ($firstSection) {
                        $updateData = [];
                        if (! empty($firstSection['nama_vendor'])) {
                            $updateData['nama_vendor'] = $firstSection['nama_vendor'];
                        }
                        if (! empty($firstSection['penerima'])) {
                            $updateData['penerima'] = $firstSection['penerima'];
                        }
                        if (! empty($firstSection['bank_id'])) {
                            $updateData['bank_id'] = $firstSection['bank_id'];
                        }
                        if (! empty($firstSection['nomor_rekening'])) {
                            $updateData['nomor_rekening'] = $firstSection['nomor_rekening'];
                        }
                        if (! empty($updateData)) {
                            $biayaKapal->update($updateData);
                        }
                    }
                }
            }

            // OPP/OPT SECTIONS: multi-kapal biaya OPP/OPT (similar to buruh)
            if ($request->has('opp_opt_sections') && ! empty($request->opp_opt_sections)) {
                Log::info('OPP/OPT sections received in store method', [
                    'biaya_kapal_id' => $biayaKapal->id,
                    'sections_count' => count($request->opp_opt_sections),
                ]);

                foreach ($request->opp_opt_sections as $sectionIndex => $section) {
                    $kapalName = $section['kapal'] ?? null;
                    $voyageName = $section['voyage'] ?? null;
                    $sectionTotalNominal = $section['total_nominal'] ?? 0;
                    $sectionDp = $section['dp'] ?? 0;
                    $sectionSisa = $section['sisa_pembayaran'] ?? 0;

                    $sectionHasData = false;

                    if (isset($section['barang']) && is_array($section['barang'])) {
                        foreach ($section['barang'] as $item) {
                            $manifestIds = $item['manifest_id'] ?? [];
                            if (! is_array($manifestIds)) {
                                $manifestIds = [$manifestIds];
                            }
                            $manifestIds = array_filter($manifestIds);

                            $jenisUkuran = $item['jenis_ukuran'] ?? null;
                            $tarif = floatval($item['tarif'] ?? 0);

                            $isOpslag = ($section['klasifikasi'] ?? '') === 'opslag';

                            if ($isOpslag) {
                                $jumlah = floatval($item['jumlah'] ?? 0);
                            } else {
                                $jumlah = count($manifestIds);
                            }

                            $vendor = $item['vendor'] ?? null;
                            $catatan = $item['catatan'] ?? null;

                            if ((! $isOpslag && empty($manifestIds)) || $tarif <= 0 || $jumlah <= 0) {
                                continue;
                            }

                            $subtotal = $tarif * $jumlah;

                            $oppOpt = \App\Models\BiayaKapalOppOpt::create([
                                'biaya_kapal_id' => $biayaKapal->id,
                                'klasifikasi_biaya_id' => $item['klasifikasi_biaya_id'] ?? null,
                                'klasifikasi' => $section['klasifikasi'] ?? null,
                                'pricelist_opp_opt_id' => null, // Not used anymore
                                'kapal' => $kapalName,
                                'voyage' => $voyageName,
                                'vendor' => $vendor,
                                'jenis_ukuran' => $jenisUkuran,
                                'catatan' => $catatan,
                                'tanggal_mulai_penumpukan' => $item['tanggal_mulai_penumpukan'] ?? null,
                                'tanggal_selesai_penumpukan' => $item['tanggal_selesai_penumpukan'] ?? null,
                                'massa' => $this->oppOptPenumpukanMassa($item),
                                'status_kontainer' => $item['status_kontainer'] ?? null,
                                'jumlah' => $jumlah,
                                'tarif' => $tarif,
                                'subtotal' => $subtotal,
                                'total_nominal' => $sectionTotalNominal,
                                'dp' => $sectionDp,
                                'sisa_pembayaran' => $sectionSisa,
                            ]);

                            $oppOpt->manifests()->sync($manifestIds);

                            $sectionHasData = true;
                        }
                    }

                    // Create placeholder if section has vessel info but no items
                    if (! $sectionHasData && ! empty($kapalName) && ! empty($voyageName)) {
                        \App\Models\BiayaKapalOppOpt::create([
                            'biaya_kapal_id' => $biayaKapal->id,
                            'pricelist_opp_opt_id' => null,
                            'kapal' => $kapalName,
                            'voyage' => $voyageName,
                            'jumlah' => 0,
                            'tarif' => 0,
                            'subtotal' => 0,
                            'total_nominal' => $sectionTotalNominal,
                            'dp' => $sectionDp,
                            'sisa_pembayaran' => $sectionSisa,
                        ]);
                    }
                }
            }
            // OLD STRUCTURE: flat barang array (for backward compatibility)
            elseif ($request->has('barang') && ! empty($request->barang)) {
                foreach ($request->barang as $item) {
                    $barang = PricelistBuruh::find($item['barang_id']);
                    if ($barang) {
                        $subtotal = $barang->tarif * $item['jumlah'];

                        // Save to biaya_kapal_barang table
                        BiayaKapalBarang::create([
                            'biaya_kapal_id' => $biayaKapal->id,
                            'pricelist_buruh_id' => $barang->id,
                            'jumlah' => $item['jumlah'],
                            'tarif' => $barang->tarif,
                            'subtotal' => $subtotal,
                        ]);

                        // Build keterangan string
                        $barangDetails[] = $barang->barang.' x '.$item['jumlah'].' = Rp '.number_format($subtotal, 0, ',', '.');
                    }
                }
            }

            // Update keterangan with barang details (REMOVED as per user request to keep keterangan clean)
            /*
            if (!empty($barangDetails)) {
                $keteranganBarang = "Detail Barang Buruh:\n" . implode("\n", $barangDetails);
                $biayaKapal->keterangan = $biayaKapal->keterangan
                    ? $biayaKapal->keterangan . "\n\n" . $keteranganBarang
                    : $keteranganBarang;
                $biayaKapal->save();
            }
            */

            // BIAYA AIR SECTIONS: Store air details
            $airDetails = [];
            if ($request->has('air') && ! empty($request->air)) {
                foreach ($request->air as $sectionIndex => $section) {
                    // Skip empty sections
                    if (empty($section['kapal']) && empty($section['vendor'])) {
                        continue;
                    }

                    // Values are already cleaned before validation
                    $kuantitas = floatval($section['kuantitas'] ?? 0);
                    $harga = floatval($section['harga'] ?? 0);
                    $jasaAir = floatval($section['jasa_air'] ?? 0);

                    // Use already cleaned values
                    $subTotal = floatval($section['sub_total'] ?? $section['sub_total_value'] ?? 0);
                    $pph = floatval($section['pph'] ?? $section['pph_value'] ?? 0);
                    $grandTotal = floatval($section['grand_total'] ?? $section['grand_total_value'] ?? 0);
                    if (! empty($section['types']) && is_array($section['types'])) {
                        foreach ($section['types'] as $typeIndex => $typeId) {
                            $typeKeterangan = null;
                            $typeHarga = 0;
                            $actualTypeId = null;

                            if ($typeId === 'MANUAL') {
                                // Manual Input
                                $typeKeterangan = isset($section['manual_names'][$typeIndex]) ? $section['manual_names'][$typeIndex] : 'Manual Type';

                                // Clean price input
                                $manualPriceRaw = isset($section['custom_prices'][$typeIndex]) ? (string) $section['custom_prices'][$typeIndex] : '0';
                                $typeHarga = floatval(str_replace(',', '.', $manualPriceRaw));

                                $actualTypeId = null; // No ID for manual
                            } else {
                                // Master Data
                                $typeData = DB::table('master_pricelist_air_tawar')
                                    ->where('id', $typeId)
                                    ->first();

                                $typeKeterangan = $typeData ? $typeData->keterangan : null;
                                // Use custom_prices if available to preserve history price, fallback to master
                                $manualPriceRaw = isset($section['custom_prices'][$typeIndex]) ? (string) $section['custom_prices'][$typeIndex] : (string) ($typeData ? $typeData->harga : 0);
                                $typeHarga = floatval(str_replace(',', '.', $manualPriceRaw));
                                $actualTypeId = $typeId;
                            }

                            // Determine if this specific type is lumpsum
                            $isLumpsum = isset($section['type_is_lumpsum'][$typeIndex]) && $section['type_is_lumpsum'][$typeIndex] == '1';

                            $currentKuantitas = 0;
                            if (isset($section['type_tonase'][$typeIndex]) && $section['type_tonase'][$typeIndex] !== '') {
                                $currentKuantitas = floatval(str_replace(',', '.', (string) $section['type_tonase'][$typeIndex]));
                            }

                            // Apply Jasa Air ONLY on the first record to avoid double counting
                            $currentJasaAir = ($typeIndex === 0) ? $jasaAir : 0;

                            // Calculate values for this specific type record
                            if ($isLumpsum) {
                                $waterCost = $typeHarga; // Fixed price, ignore quantity multiplier
                            } else {
                                $waterCost = $typeHarga * $currentKuantitas;
                            }

                            $currentSubTotal = $waterCost + $currentJasaAir;

                            // PPH Logic for Abqori: only Agency and Jasa Air are taxable
                            $isAbqori = str_contains(strtoupper($section['vendor'] ?? ''), 'ABQORI');
                            $isTypeTaxable = true;
                            if ($isAbqori) {
                                $taxableTerms = ['AGENCY', 'JASA AIR'];
                                $isTypeTaxable = false;
                                foreach ($taxableTerms as $term) {
                                    if (str_contains(strtoupper($typeKeterangan ?? ''), $term)) {
                                        $isTypeTaxable = true;
                                        break;
                                    }
                                }
                            }

                            $pphActive = isset($section['pph_active']);
                            // If type is taxable, tax the whole subtotal.
                            // Otherwise, if it's the first record, tax only the jasaAir part (Jasa Air Jakarta)
                            $pphBase = $isTypeTaxable ? $currentSubTotal : $currentJasaAir;
                            $currentPph = $pphActive ? round($pphBase * 0.02) : 0;

                            $currentGrandTotal = $currentSubTotal - $currentPph;

                            // Create BiayaKapalAir record
                            BiayaKapalAir::create([
                                'biaya_kapal_id' => $biayaKapal->id,
                                'kapal' => $section['kapal'] ?? null,
                                'voyage' => $section['voyage'] ?? null,
                                'vendor' => $section['vendor'] ?? null,
                                'lokasi' => $section['lokasi'] ?? null,
                                'type_id' => $actualTypeId,
                                'type_keterangan' => $typeKeterangan,
                                'is_lumpsum' => $isLumpsum,
                                'kuantitas' => $currentKuantitas,
                                'harga' => $typeHarga,
                                'jasa_air' => $currentJasaAir,
                                'sub_total' => $currentSubTotal,
                                'pph' => $currentPph,
                                'pph_active' => $pphActive,
                                'grand_total' => $currentGrandTotal,
                                'penerima' => $section['penerima'] ?? $request->penerima,
                                'nomor_rekening' => $section['nomor_rekening'] ?? $request->nomor_rekening,
                                'bank_id' => $section['bank_id'] ?? $request->bank_id,
                                'nomor_referensi' => $section['nomor_referensi'] ?? null,
                                'tanggal_invoice_vendor' => ! empty($section['tanggal_invoice_vendor']) ? $section['tanggal_invoice_vendor'] : null,
                            ]);

                            // Build keterangan string
                            $airDetails[] = '['.($section['kapal'] ?? 'N/A').' - Voyage '.($section['voyage'] ?? 'N/A').'] '.
                                'Vendor: '.($section['vendor'] ?? 'N/A').' | '.
                                'Type: '.($typeKeterangan ?? 'N/A').' | '.
                                'Kuantitas: '.number_format($currentKuantitas, 2, ',', '.').' ton | '.
                                'Grand Total: Rp '.number_format($currentGrandTotal, 0, ',', '.');
                        }
                    } elseif (! empty($section['type'])) {
                        // Compatibility with old/single selector if 'types' array not present but 'type' is
                        // Get type keterangan from pricelist
                        $typeKeterangan = null;
                        if (! empty($section['type'])) {
                            // source of type records is master_pricelist_air_tawar
                            $typeData = DB::table('master_pricelist_air_tawar')
                                ->where('id', $section['type'])
                                ->first();
                            $typeKeterangan = $typeData ? $typeData->keterangan : null;
                        }

                        // Recalculate if lumpsum
                        if ($isLumpsum) {
                            $subTotal = $harga + $jasaAir;

                            // PPH calculation for Abqori
                            $isAbqori = str_contains(strtoupper($section['vendor'] ?? ''), 'ABQORI');
                            $isTypeTaxable = true;
                            if ($isAbqori) {
                                $taxableTerms = ['AGENCY', 'JASA AIR'];
                                $isTypeTaxable = false;
                                foreach ($taxableTerms as $term) {
                                    if (str_contains(strtoupper($typeKeterangan ?? ''), $term)) {
                                        $isTypeTaxable = true;
                                        break;
                                    }
                                }
                            }

                            $pphBase = $isTypeTaxable ? $subTotal : $jasaAir;
                            $pph = round($pphBase * 0.02);

                            $grandTotal = $subTotal - $pph;
                        }

                        // Create BiayaKapalAir record
                        BiayaKapalAir::create([
                            'biaya_kapal_id' => $biayaKapal->id,
                            'kapal' => $section['kapal'] ?? null,
                            'voyage' => $section['voyage'] ?? null,
                            'vendor' => $section['vendor'] ?? null,
                            'lokasi' => $section['lokasi'] ?? null,
                            'type_id' => $section['type'] ?? null,
                            'type_keterangan' => $typeKeterangan,
                            'is_lumpsum' => $isLumpsum,
                            'kuantitas' => $kuantitas,
                            'harga' => $harga,
                            'jasa_air' => $jasaAir,
                            'sub_total' => $subTotal,
                            'pph' => $pph,
                            'grand_total' => $grandTotal,
                            'penerima' => $section['penerima'] ?? $request->penerima,
                            'nomor_rekening' => $section['nomor_rekening'] ?? $request->nomor_rekening,
                            'bank_id' => $section['bank_id'] ?? $request->bank_id,
                            'nomor_referensi' => $section['nomor_referensi'] ?? null,
                            'tanggal_invoice_vendor' => ! empty($section['tanggal_invoice_vendor']) ? $section['tanggal_invoice_vendor'] : null,
                        ]);

                        // Build keterangan string
                        $airDetails[] = '['.($section['kapal'] ?? 'N/A').' - Voyage '.($section['voyage'] ?? 'N/A').'] '.
                            'Vendor: '.($section['vendor'] ?? 'N/A').' | '.
                            'Kuantitas: '.number_format($kuantitas, 2, ',', '.').' ton | '.
                            'Grand Total: Rp '.number_format($grandTotal, 0, ',', '.');
                    }
                }

                // Update keterangan with air details (REMOVED as per user request to keep keterangan clean)
                /*
                if (!empty($airDetails)) {
                    $keteranganAir = "Detail Biaya Air:\n" . implode("\n", $airDetails);
                    $biayaKapal->keterangan = $biayaKapal->keterangan
                        ? $biayaKapal->keterangan . "\n\n" . $keteranganAir
                        : $keteranganAir;
                    $biayaKapal->save();
                }
                */
                // AUTO-CALCULATE NOMINAL FOR AIR
                $totalGrandTotal = BiayaKapalAir::where('biaya_kapal_id', $biayaKapal->id)->sum('grand_total');
                $biayaKapal->update(['nominal' => $totalGrandTotal]);
            }

            // BIAYA TKBM SECTIONS: Store TKBM details
            $tkbmDetails = [];
            if ($request->has('tkbm_sections') && ! empty($request->tkbm_sections)) {
                foreach ($request->tkbm_sections as $sectionIndex => $section) {
                    // Skip empty sections
                    if (empty($section['kapal']) && empty($section['barang'])) {
                        continue;
                    }

                    $kapalName = $section['kapal'] ?? null;
                    $voyageName = $section['voyage'] ?? null;

                    if (isset($section['barang']) && is_array($section['barang'])) {
                        foreach ($section['barang'] as $item) {
                            // Normalize inputs
                            $barangIdRaw = $item['barang_id'] ?? null;
                            $barangId = is_string($barangIdRaw) ? trim($barangIdRaw) : $barangIdRaw;

                            $jumlah = floatval($item['jumlah'] ?? 0);

                            // Skip if missing barang id or non-positive jumlah
                            if (empty($barangId) || $jumlah <= 0) {
                                Log::warning('Skipping TKBM section barang during save: missing barang_id or jumlah <= 0', [
                                    'biaya_kapal_id' => $biayaKapal->id ?? null,
                                    'section_index' => $sectionIndex,
                                    'kapal' => $kapalName,
                                    'voyage' => $voyageName,
                                    'item' => $item,
                                ]);

                                continue;
                            }

                            $barang = PricelistTkbm::find($barangId);
                            if (! $barang) {
                                Log::warning('PricelistTkbm not found for barang_id while saving TKBM section', ['barang_id' => $barangId, 'item' => $item]);

                                continue;
                            }

                            $subtotal = $barang->tarif * $jumlah;
                            $sectionTotalNominal = $section['total_nominal'] ?? 0;
                            $sectionTotalSebelumAdjustment = $section['total_sebelum_adjustment'] ?? 0;
                            $sectionPph = $section['pph'] ?? 0;
                            $sectionAdjustment = $section['adjustment'] ?? 0;
                            $sectionGrandTotal = $section['grand_total'] ?? 0;

                            // Save to biaya_kapal_tkbm table
                            BiayaKapalTkbm::create([
                                'biaya_kapal_id' => $biayaKapal->id,
                                'pricelist_tkbm_id' => $barang->id,
                                'kapal' => $kapalName,
                                'voyage' => $voyageName,
                                'no_referensi' => $section['no_referensi'] ?? null,
                                'jumlah' => $jumlah,
                                'tarif' => $barang->tarif,
                                'subtotal' => $subtotal,
                                'total_nominal' => $sectionTotalNominal,
                                'total_sebelum_adjustment' => $sectionTotalSebelumAdjustment,
                                'pph' => $sectionPph,
                                'adjustment' => $sectionAdjustment,
                                'grand_total' => $sectionGrandTotal,
                                'tanggal_invoice_vendor' => ! empty($section['tanggal_invoice_vendor']) ? $section['tanggal_invoice_vendor'] : null,
                            ]);

                            // Build keterangan string
                            $tkbmDetails[] = "[$kapalName - Voyage $voyageName] ".$barang->nama_barang.' x '.$jumlah.' = Rp '.number_format($subtotal, 0, ',', '.');
                        }
                    }
                }
            }

            // BIAYA OPERASIONAL SECTIONS: Store Operasional details
            $operasionalDetails = [];
            if ($request->has('operasional_sections') && ! empty($request->operasional_sections)) {
                foreach ($request->operasional_sections as $sectionIndex => $section) {
                    $kapalName = $section['kapal'] ?? null;
                    $voyageName = $section['voyage'] ?? null;

                    $nominal = floatval($section['nominal'] ?? 0);

                    // Skip if completely empty
                    if (empty($kapalName) && $nominal <= 0) {
                        continue;
                    }

                    BiayaKapalOperasional::create([
                        'biaya_kapal_id' => $biayaKapal->id,
                        'kapal' => $kapalName,
                        'voyage' => $voyageName,
                        'nominal' => $nominal,
                        'total_nominal' => 0,
                        'dp' => 0,
                        'sisa_pembayaran' => 0,
                        'bank' => $section['bank'] ?? null,
                        'nomor_rekening' => $section['nomor_rekening'] ?? null,
                        'catatan' => $section['catatan'] ?? null,
                    ]);

                    $operasionalDetails[] = "[$kapalName - Voyage $voyageName] = Rp ".number_format($nominal, 0, ',', '.');
                }
            }

            // AUTO-CALCULATE NOMINAL FOR OPERASIONAL
            if (! empty($operasionalDetails)) {
                $totalOperasional = BiayaKapalOperasional::where('biaya_kapal_id', $biayaKapal->id)->sum('nominal');
                $biayaKapal->update(['nominal' => $totalOperasional]);
            }

            // BIAYA PERLENGKAPAN: simpan setiap section ke tabel biaya_kapal_perlengkapan
            if (! empty($validated['perlengkapan_sections'])) {
                $perlTotal = 0;

                foreach ($validated['perlengkapan_sections'] as $section) {
                    // Skip baris kosong
                    if (empty($section['nama_kapal']) && empty($section['jumlah_biaya'])) {
                        continue;
                    }

                    // Bersihkan & konversi jumlah_biaya
                    $jumlah = floatval(
                        str_replace(',', '.', str_replace('.', '', $section['jumlah_biaya'] ?? '0'))
                    );

                    BiayaKapalPerlengkapan::create([
                        'biaya_kapal_id' => $biayaKapal->id,
                        'nama_kapal' => $section['nama_kapal'] ?? null,
                        'no_voyage' => $section['no_voyage'] ?? null,
                        'tanggal' => $section['tanggal'] ?? null,
                        'bank' => $section['bank'] ?? null,
                        'nomor_rekening' => $section['nomor_rekening'] ?? null,
                        'keterangan' => $section['keterangan'] ?? null,
                        'jumlah_biaya' => $jumlah,
                    ]);

                    $perlTotal += $jumlah;
                }

                // Update nominal di biaya_kapals dengan total semua section
                $biayaKapal->update(['nominal' => $perlTotal]);
            }

            // BIAYA PERIJINAN: simpan setiap section ke tabel biaya_kapal_perijinan
            if (! empty($validated['perijinan_sections'])) {
                $perijinanTotal = 0;

                foreach ($validated['perijinan_sections'] as $section) {
                    if (empty($section['nama_kapal']) && empty($section['grand_total']) && empty($section['jumlah_biaya']) && empty($section['karantina_source_id'])) {
                        continue;
                    }

                    $jumlah = floatval($section['jumlah_biaya'] ?? 0);
                    $subTotal = floatval($section['sub_total'] ?? $jumlah);
                    $grandTotal = floatval($section['grand_total'] ?? $subTotal);

                    // If grandTotal is 0 but jumlah is not, use jumlah (for compatibility)
                    if ($grandTotal == 0 && $jumlah > 0) {
                        $grandTotal = $jumlah;
                    }

                    $perijinan = BiayaKapalPerijinan::create([
                        'biaya_kapal_id' => $biayaKapal->id,
                        'mode' => $section['mode'] ?? 'perijinan',
                        'karantina_source_type' => $section['karantina_source_type'] ?? null,
                        'karantina_source_id' => $section['karantina_source_id'] ?? null,
                        'karantina_nomor_dokumen' => $section['karantina_nomor_dokumen'] ?? null,
                        'nama_kapal' => $section['nama_kapal'] ?? null,
                        'no_voyage' => $section['no_voyage'] ?? null,
                        'dari_tanggal' => ! empty($section['dari_tanggal']) ? $section['dari_tanggal'] : null,
                        'sampai_tanggal' => ! empty($section['sampai_tanggal']) ? $section['sampai_tanggal'] : null,
                        'lokasi' => $section['lokasi'] ?? null,
                        'jumlah_biaya' => $jumlah, // Explicitly keep jumlah_biaya if it exists or use it
                        'sub_total' => $subTotal,
                        'grand_total' => $grandTotal,
                        'penerima' => $section['penerima'] ?? $validated['penerima'] ?? null,
                        'nomor_rekening' => $section['nomor_rekening'] ?? $validated['nomor_rekening'] ?? null,
                        'bank_id' => $section['bank_id'] ?? $validated['bank_id'] ?? null,
                        'tanggal_invoice_vendor' => ! empty($section['tanggal_invoice_vendor']) ? $section['tanggal_invoice_vendor'] : null,
                        'keterangan' => $section['keterangan'] ?? null,
                    ]);

                    if (isset($section['items']) && is_array($section['items'])) {
                        foreach ($section['items'] as $item) {
                            if (empty($item['pricelist_perijinan_id']) && empty($item['nama_perijinan'])) {
                                continue;
                            }

                            \App\Models\BiayaKapalPerijinanDetail::create([
                                'biaya_kapal_perijinan_id' => $perijinan->id,
                                'pricelist_perijinan_id' => ($item['pricelist_perijinan_id'] && $item['pricelist_perijinan_id'] !== 'MANUAL') ? $item['pricelist_perijinan_id'] : null,
                                'nama_perijinan' => $item['nama_perijinan'] ?? null,
                                'tarif' => floatval($item['tarif'] ?? 0),
                            ]);
                        }
                    }

                    foreach ($section['karantina_items'] ?? [] as $karantinaItem) {
                        BiayaKapalPerijinanKarantina::create([
                            'biaya_kapal_perijinan_id' => $perijinan->id,
                            'source_type' => $karantinaItem['source_type'],
                            'source_id' => $karantinaItem['source_id'],
                            'nomor_dokumen' => $karantinaItem['nomor_dokumen'],
                            'nominal' => $karantinaItem['nominal'],
                        ]);
                    }

                    $perijinanTotal += $grandTotal;
                }

                $biayaKapal->update(['nominal' => $perijinanTotal]);
            }
            $this->syncKapalVoyage($biayaKapal, $request);

            DB::commit();

            return redirect()
                ->route('biaya-kapal.index')
                ->with('success', 'Data biaya kapal berhasil ditambahkan.');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan data biaya kapal: '.$e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(\Illuminate\Http\Request $request, BiayaKapal $biayaKapal)
    {
        $biayaKapal->load([
            'klasifikasiBiaya',
            'pelindoDetails',
            'barangDetails.pricelistBuruh',
            'airDetails',
            'tkbmDetails.pricelistTkbm',
            'operasionalDetails',
            'truckingDetails',
            'stuffingDetails',
            'perlengkapanDetails',
            'labuhTambatDetails',
            'oppOptDetails.pricelistOppOpt',
            'thcDetails',
            'loloDetails',
            'storageDetails',
            'freightDetails',
            'perijinanDetails.karantinaItems',
            'meratusDetails',
            'demurrageDetails',
            'notaReturDetails',
            'klaimDetails',
            'tenagaKerjaDetails.buruh',
        ]);

        $filterKapal = $request->query('kapal');
        $filterVoyage = $request->query('voyage');

        if ($filterKapal && $filterVoyage) {
            $kapalLower = strtolower(trim($filterKapal));
            $voyageLower = strtolower(trim($filterVoyage));

            $relationsToFilter = [
                'barangDetails', 'airDetails', 'tkbmDetails', 'operasionalDetails',
                'truckingDetails', 'stuffingDetails', 'perlengkapanDetails',
                'labuhTambatDetails', 'oppOptDetails', 'thcDetails', 'loloDetails',
                'storageDetails', 'freightDetails', 'perijinanDetails', 'meratusDetails',
                'demurrageDetails', 'notaReturDetails', 'tenagaKerjaDetails',
            ];

            foreach ($relationsToFilter as $rel) {
                if ($biayaKapal->relationLoaded($rel)) {
                    $filtered = $biayaKapal->{$rel}->filter(function ($detail) use ($kapalLower, $voyageLower) {
                        $dKapal = isset($detail->kapal) ? strtolower(trim($detail->kapal)) : '';
                        $dVoyage = isset($detail->voyage) ? strtolower(trim($detail->voyage)) : '';

                        // Special handling for labuhTambat which stores data a bit differently? Actually it uses kapal/voyage in DB.
                        return $dKapal === $kapalLower && $dVoyage === $voyageLower;
                    })->values();

                    $biayaKapal->setRelation($rel, $filtered);
                }
            }
        }

        // Resolve container details for trucking if needed
        $blDetails = collect();
        if ($biayaKapal->truckingDetails->count() > 0) {
            $blIds = [];
            $masterKontainerNos = [];
            foreach ($biayaKapal->truckingDetails as $detail) {
                if (! empty($detail->no_bl) && is_array($detail->no_bl)) {
                    foreach ($detail->no_bl as $id) {
                        if (is_string($id) && str_starts_with($id, 'master-')) {
                            $masterKontainerNos[] = substr($id, 7);
                        } else {
                            $blIds[] = $id;
                        }
                    }
                }
            }

            // Current trucking records store manifest IDs; load manifests first.
            if (! empty($blIds)) {
                $fromManifests = DB::table('manifests')->whereIn('id', $blIds)->get();
                foreach ($fromManifests as $manifest) {
                    $blDetails->put($manifest->id, (object) [
                        'kontainer' => $manifest->nomor_kontainer,
                        'seal' => $manifest->no_seal,
                        'size' => $manifest->size_kontainer,
                    ]);
                }

                // Fallback for older trucking records that reference bls IDs.
                $fromBls = DB::table('bls')->whereIn('id', $blIds)->get();
                foreach ($fromBls as $bl) {
                    if (! $blDetails->has($bl->id)) {
                        $blDetails->put($bl->id, (object) [
                            'kontainer' => $bl->nomor_kontainer,
                            'seal' => $bl->no_seal,
                            'size' => $bl->size_kontainer,
                        ]);
                    }
                }
            }

            // Get from master tables if any
            if (! empty($masterKontainerNos)) {
                $fromKontainers = DB::table('kontainers')->whereIn('nomor_seri_gabungan', $masterKontainerNos)->get();
                foreach ($fromKontainers as $k) {
                    $id = 'master-'.$k->nomor_seri_gabungan;
                    if (! $blDetails->has($id)) {
                        $blDetails->put($id, (object) [
                            'kontainer' => $k->nomor_seri_gabungan,
                            'seal' => 'N/A',
                            'size' => $k->ukuran,
                        ]);
                    }
                }
                $fromStocks = DB::table('stock_kontainers')->whereIn('nomor_seri_gabungan', $masterKontainerNos)->get();
                foreach ($fromStocks as $s) {
                    $id = 'master-'.$s->nomor_seri_gabungan;
                    if (! $blDetails->has($id)) {
                        $blDetails->put($id, (object) [
                            'kontainer' => $s->nomor_seri_gabungan,
                            'seal' => 'N/A',
                            'size' => $s->ukuran,
                        ]);
                    }
                }
            }
        }

        return view('biaya-kapal.show', compact('biayaKapal', 'blDetails'));
    }

    /**
     * Print biaya kapal detail.
     */
    public function print(BiayaKapal $biayaKapal)
    {
        $biayaKapal->load(['klasifikasiBiaya', 'barangDetails.pricelistBuruh', 'airDetails.bank', 'tkbmDetails.pricelistTkbm', 'operasionalDetails', 'oppOptDetails.pricelistOppOpt', 'perijinanDetails.details', 'perijinanDetails.karantinaItems', 'tenagaKerjaDetails.buruh', 'bank', 'buruhBatamDetails', 'tanggalBayarDetails']);

        // Check if it's Biaya Buruh Batam
        if ($biayaKapal->jenis_biaya === 'KB024' && $biayaKapal->buruhBatamDetails && $biayaKapal->buruhBatamDetails->count() > 0) {
            return $this->printBuruhBatam($biayaKapal);
        }

        // Check if it's Biaya Buruh Bongkar
        if ($biayaKapal->jenis_biaya === 'KB054' && $biayaKapal->buruhBongkarDetails && $biayaKapal->buruhBongkarDetails->count() > 0) {
            return $this->printBuruhBongkar($biayaKapal);
        }

        // Check if it's Biaya Meratus
        if ($biayaKapal->klasifikasiBiaya &&
            stripos($biayaKapal->klasifikasiBiaya->nama, 'meratus') !== false) {
            return $this->printMeratus($biayaKapal);
        }

        // Check if it's Biaya Temas
        if ($biayaKapal->klasifikasiBiaya &&
            stripos($biayaKapal->klasifikasiBiaya->nama, 'temas') !== false) {
            return $this->printTemas($biayaKapal);
        }

        // Check if it's Biaya Tanto
        if ($biayaKapal->klasifikasiBiaya &&
            stripos($biayaKapal->klasifikasiBiaya->nama, 'tanto') !== false) {
            return $this->printTanto($biayaKapal);
        }

        // Check if it's Biaya Demurrage
        if ($biayaKapal->klasifikasiBiaya &&
            (stripos($biayaKapal->klasifikasiBiaya->nama, 'demurrage') !== false ||
             $biayaKapal->jenis_biaya === 'KB048')) {
            $biayaKapal->load(['demurrageDetails']);

            return view('biaya-kapal.print-demurrage', compact('biayaKapal'));
        }

        // Check if it's Biaya Dokumen and use specific print template
        if ($biayaKapal->klasifikasiBiaya &&
            (stripos($biayaKapal->klasifikasiBiaya->nama, 'dokumen') !== false ||
             $biayaKapal->jenis_biaya === 'KB001')) {
            return $this->printDokumen($biayaKapal);
        }

        // Check if it's Biaya Trucking and use specific print template
        if ($biayaKapal->klasifikasiBiaya &&
            stripos($biayaKapal->klasifikasiBiaya->nama, 'trucking') !== false) {
            // Use the dedicated print method so the view receives the
            // calculated quantity and pricelist breakdown per container size.
            return $this->printTrucking($biayaKapal);

            $biayaKapal->load(['truckingDetails']);

            // Collect all BL IDs and Master IDs
            $blIds = [];
            $masterKontainerNos = [];

            foreach ($biayaKapal->truckingDetails as $detail) {
                if (! empty($detail->no_bl) && is_array($detail->no_bl)) {
                    foreach ($detail->no_bl as $id) {
                        if (is_string($id) && str_starts_with($id, 'master-')) {
                            $masterKontainerNos[] = substr($id, 7);
                        } else {
                            $blIds[] = $id;
                        }
                    }
                }
            }

            $blDetails = collect();

            // Get from bls table
            if (! empty($blIds)) {
                $fromBls = DB::table('bls')
                    ->whereIn('id', $blIds)
                    ->get();
                foreach ($fromBls as $bl) {
                    $blDetails->put($bl->id, (object) [
                        'kontainer' => $bl->nomor_kontainer,
                        'seal' => $bl->no_seal,
                        'size' => $bl->size_kontainer,
                    ]);
                }
            }

            // Get from master tables if any
            if (! empty($masterKontainerNos)) {
                // Check kontainers table
                $fromKontainers = DB::table('kontainers')
                    ->whereIn('nomor_seri_gabungan', $masterKontainerNos)
                    ->get();
                foreach ($fromKontainers as $k) {
                    $id = 'master-'.$k->nomor_seri_gabungan;
                    if (! $blDetails->has($id)) {
                        $blDetails->put($id, (object) [
                            'kontainer' => $k->nomor_seri_gabungan,
                            'seal' => 'N/A',
                            'size' => $k->ukuran,
                        ]);
                    }
                }

                // Check stock_kontainers table
                $fromStocks = DB::table('stock_kontainers')
                    ->whereIn('nomor_seri_gabungan', $masterKontainerNos)
                    ->get();
                foreach ($fromStocks as $s) {
                    $id = 'master-'.$s->nomor_seri_gabungan;
                    if (! $blDetails->has($id)) {
                        $blDetails->put($id, (object) [
                            'kontainer' => $s->nomor_seri_gabungan,
                            'seal' => 'N/A',
                            'size' => $s->ukuran,
                        ]);
                    }
                }
            }

            return view('biaya-kapal.print-trucking', compact('biayaKapal', 'blDetails'));
        }

        // Check if it's Biaya Air and use specific print template
        if ($biayaKapal->klasifikasiBiaya &&
            stripos($biayaKapal->klasifikasiBiaya->nama, 'agen') !== false) {
            return view('biaya-kapal.print-air', compact('biayaKapal'));
        }

        // Check if it's Biaya TKBM and use specific print template
        if ($biayaKapal->klasifikasiBiaya &&
            stripos($biayaKapal->klasifikasiBiaya->nama, 'tkbm') !== false) {
            return view('biaya-kapal.print-tkbm', compact('biayaKapal'));
        }

        // Check if it's Biaya Operasional and use specific print template
        if ($biayaKapal->klasifikasiBiaya &&
            stripos($biayaKapal->klasifikasiBiaya->nama, 'operasional') !== false) {
            return view('biaya-kapal.print-operasional', compact('biayaKapal'));
        }

        // Check if it's Biaya Perlengkapan and use specific print template
        if ($biayaKapal->klasifikasiBiaya &&
            stripos($biayaKapal->klasifikasiBiaya->nama, 'perlengkapan') !== false) {
            return view('biaya-kapal.print-perlengkapan', compact('biayaKapal'));
        }

        // Check if it's Biaya Stuffing and use specific print template
        if ($biayaKapal->klasifikasiBiaya &&
            stripos($biayaKapal->klasifikasiBiaya->nama, 'stuffing') !== false) {
            $biayaKapal->load(['stuffingDetails']);

            return view('biaya-kapal.print-stuffing', compact('biayaKapal'));
        }

        // Check if it's Biaya THC and use specific print template
        if ($biayaKapal->klasifikasiBiaya &&
            stripos($biayaKapal->klasifikasiBiaya->nama, 'thc') !== false) {
            $biayaKapal->load(['thcDetails']);

            return view('biaya-kapal.print-thc', compact('biayaKapal'));
        }

        // Check if it's Biaya Freight and use specific print template
        if ($biayaKapal->klasifikasiBiaya &&
            stripos($biayaKapal->klasifikasiBiaya->nama, 'freight') !== false) {
            $biayaKapal->load(['freightDetails']);

            return view('biaya-kapal.print-freight', compact('biayaKapal'));
        }

        // Check if it's Biaya LOLO and use specific print template
        if ($biayaKapal->klasifikasiBiaya &&
            stripos($biayaKapal->klasifikasiBiaya->nama, 'lolo') !== false) {
            $biayaKapal->load(['loloDetails']);

            return view('biaya-kapal.print-lolo', compact('biayaKapal'));
        }

        // Check if it's Biaya Labuh Tambat and use specific print template
        if ($biayaKapal->klasifikasiBiaya &&
            stripos($biayaKapal->klasifikasiBiaya->nama, 'labuh tambat') !== false) {
            $biayaKapal->load(['labuhTambatDetails']);

            return view('biaya-kapal.print-labuh-tambat', compact('biayaKapal'));
        }

        // Check if it's Biaya Storage and use specific print template
        if ($biayaKapal->klasifikasiBiaya &&
            (stripos($biayaKapal->klasifikasiBiaya->nama, 'storage') !== false ||
             $biayaKapal->jenis_biaya === 'KB044')) {
            $biayaKapal->load(['storageDetails']);

            return view('biaya-kapal.print-storage', compact('biayaKapal'));
        }

        // Check if it's Biaya Perijinan and use specific print template
        if ($biayaKapal->klasifikasiBiaya &&
            stripos($biayaKapal->klasifikasiBiaya->nama, 'perijinan') !== false) {
            $biayaKapal->load(['perijinanDetails.details', 'perijinanDetails.karantinaItems', 'perijinanDetails.bank']);

            return view('biaya-kapal.print-perijinan', compact('biayaKapal'));
        }

        // Check if it's Biaya Umum and use specific print template
        if ($biayaKapal->klasifikasiBiaya &&
            stripos($biayaKapal->klasifikasiBiaya->nama, 'umum') !== false) {
            $biayaKapal->load(['umumDetails']);

            return view('biaya-kapal.print-umum', compact('biayaKapal'));
        }

        // Check if it's Biaya Agen (formerly Biaya Air) and use specific print template
        if ($biayaKapal->klasifikasiBiaya &&
            (stripos($biayaKapal->klasifikasiBiaya->nama, 'agen') !== false ||
             stripos($biayaKapal->klasifikasiBiaya->nama, 'air') !== false)) {
            return $this->printAir($biayaKapal);
        }

        $selectedBlDetails = collect();
        if ($biayaKapal->klasifikasiBiaya && stripos($biayaKapal->klasifikasiBiaya->nama, 'klaim') !== false) {
            $selectedBlIds = collect($biayaKapal->no_bl ?? [])
                ->filter(fn ($id) => is_numeric($id))
                ->unique()
                ->values();

            if ($selectedBlIds->isNotEmpty()) {
                $selectedBlDetails = Manifest::whereIn('id', $selectedBlIds)
                    ->get(['nomor_kontainer', 'nomor_bl', 'size_kontainer']);
            }
        }

        return view('biaya-kapal.print', compact('biayaKapal', 'selectedBlDetails'));
    }

    /**
     * Print biaya dokumen specifically.
     */
    public function printDokumen(BiayaKapal $biayaKapal)
    {
        $biayaKapal->loadMissing(['klasifikasiBiaya', 'dokumens', 'bank']);

        return view('biaya-kapal.print-dokumen', compact('biayaKapal'));
    }

    /**
     * Print biaya perlengkapan specifically.
     */
    public function printPerlengkapan(BiayaKapal $biayaKapal)
    {
        $biayaKapal->load(['klasifikasiBiaya', 'perlengkapanDetails', 'bank']);

        return view('biaya-kapal.print-perlengkapan', compact('biayaKapal'));
    }

    /**
     * Print biaya trucking specifically.
     */
    public function printTrucking(BiayaKapal $biayaKapal)
    {
        $biayaKapal->load(['klasifikasiBiaya', 'truckingDetails']);

        // Collect all BL IDs and Master IDs
        $blIds = [];
        $masterKontainerNos = [];

        foreach ($biayaKapal->truckingDetails as $detail) {
            if (! empty($detail->no_bl) && is_array($detail->no_bl)) {
                foreach ($detail->no_bl as $id) {
                    if (str_starts_with($id, 'master-')) {
                        $masterKontainerNos[] = substr($id, 7);
                    } else {
                        $blIds[] = $id;
                    }
                }
            }
        }

        $blDetails = collect();

        // Get from bls table
        if (! empty($blIds)) {
            // Trucking entries created from the current form store manifest IDs.
            // Load manifests first so their size is available for the print breakdown.
            $fromManifests = DB::table('manifests')
                ->whereIn('id', $blIds)
                ->get();
            foreach ($fromManifests as $manifest) {
                $blDetails->put($manifest->id, (object) [
                    'kontainer' => $manifest->nomor_kontainer,
                    'seal' => $manifest->no_seal,
                    'size' => $manifest->size_kontainer,
                    'type' => $manifest->tipe_kontainer,
                ]);
            }

            // Keep compatibility with older records that reference the bls table.
            $fromBls = DB::table('bls')
                ->whereIn('id', $blIds)
                ->get();
            foreach ($fromBls as $bl) {
                if (! $blDetails->has($bl->id)) {
                    $blDetails->put($bl->id, (object) [
                        'kontainer' => $bl->nomor_kontainer,
                        'seal' => $bl->no_seal,
                        'size' => $bl->size_kontainer,
                    ]);
                }
            }
        }

        // Get from master tables if any
        if (! empty($masterKontainerNos)) {
            // Check kontainers table
            $fromKontainers = DB::table('kontainers')
                ->whereIn('nomor_seri_gabungan', $masterKontainerNos)
                ->get();
            foreach ($fromKontainers as $k) {
                $id = 'master-'.$k->nomor_seri_gabungan;
                if (! $blDetails->has($id)) {
                    $blDetails->put($id, (object) [
                        'kontainer' => $k->nomor_seri_gabungan,
                        'seal' => 'N/A',
                        'size' => $k->ukuran,
                    ]);
                }
            }

            // Check stock_kontainers table
            $fromStocks = DB::table('stock_kontainers')
                ->whereIn('nomor_seri_gabungan', $masterKontainerNos)
                ->get();
            foreach ($fromStocks as $s) {
                $id = 'master-'.$s->nomor_seri_gabungan;
                if (! $blDetails->has($id)) {
                    $blDetails->put($id, (object) [
                        'kontainer' => $s->nomor_seri_gabungan,
                        'seal' => 'N/A',
                        'size' => $s->ukuran,
                    ]);
                }
            }
        }

        // Match the rates used when saving, including LCL and per-container adjustments.
        $truckingBreakdowns = [];
        foreach ($biayaKapal->truckingDetails as $detail) {
            $selectedIds = collect($detail->no_bl ?? [])->map(fn ($id) => (string) $id);
            $prices = \App\Models\MasterPricelistBiayaTrucking::query()
                ->where('status', 'aktif')
                ->where('nama_vendor', $detail->nama_vendor)
                ->get()
                ->keyBy(fn ($price) => $this->truckingTariffKey($price->size));

            $rateLines = collect();
            foreach ($selectedIds as $id) {
                $container = $blDetails->get(is_numeric($id) ? (int) $id : $id);
                if (! $container) {
                    continue;
                }

                $size = preg_replace('/\D/', '', (string) ($container->size ?? ''));
                $tariffKey = $this->truckingTariffKey($container->size ?? null, $container->type ?? null);
                $baseRate = isset($prices[$tariffKey])
                    ? (float) $prices[$tariffKey]->biaya
                    : ($tariffKey === 'lcl' ? 500000 : 0);
                $adjustment = (float) ($detail->container_adjustments[$id] ?? 0);
                $rate = max(0, $baseRate + $adjustment);
                $label = $tariffKey === 'cargo'
                    ? 'Cargo'
                    : (($tariffKey === 'lcl' ? 'LCL ' : '').($size ? $size.'ft' : 'Kontainer'));
                $groupKey = $label.'|'.$rate;

                if (! $rateLines->has($groupKey)) {
                    $rateLines->put($groupKey, ['label' => $label, 'count' => 0, 'price' => $rate]);
                }
                $line = $rateLines->get($groupKey);
                $line['count']++;
                $rateLines->put($groupKey, $line);
            }

            $truckingBreakdowns[$detail->id] = [
                'rateLines' => $rateLines->values()->all(),
            ];
        }

        return view('biaya-kapal.print-trucking', compact('biayaKapal', 'blDetails', 'truckingBreakdowns'));
    }

    /**
     * Print biaya stuffing specifically.
     */
    public function printMeratus(BiayaKapal $biayaKapal)
    {
        $meratusDetails = BiayaKapalMeratus::where('biaya_kapal_id', $biayaKapal->id)->get();
        $containerNumbers = $meratusDetails->pluck('nomor_kontainer')
            ->flatMap(fn ($numbers) => array_map('trim', explode(',', (string) $numbers)))
            ->filter()
            ->unique()
            ->values();
        $voyages = $meratusDetails->pluck('voyage')->filter()->unique()->values();
        $normalizeNomorBl = static function ($nomorBl) {
            $nomorBl = trim((string) $nomorBl);

            return preg_replace('/-\d+$/', '', $nomorBl) ?: $nomorBl;
        };

        $meratusManifestGroups = collect();
        if ($containerNumbers->isNotEmpty()) {
            $manifestQuery = Manifest::query()
                ->whereIn('nomor_kontainer', $containerNumbers)
                ->whereNotNull('nomor_bl')
                ->select('id', 'no_voyage', 'nomor_bl', 'nomor_kontainer', 'size_kontainer');
            if ($voyages->isNotEmpty()) {
                $manifestQuery->whereIn('no_voyage', $voyages);
            }

            $meratusManifestGroups = $manifestQuery->get()
                ->groupBy(fn ($manifest) => ($manifest->no_voyage ?? '').'|'.$normalizeNomorBl($manifest->nomor_bl))
                ->map(fn ($items) => [
                    'nomor_bl' => $normalizeNomorBl($items->first()->nomor_bl),
                    'variants' => $items->pluck('nomor_bl')->filter()->unique()->sort()->values(),
                    'containers' => $items->pluck('nomor_kontainer')->filter()->unique()->sort()->values(),
                ]);
        }

        return view('biaya-kapal.print-meratus', compact('biayaKapal', 'meratusDetails', 'meratusManifestGroups'));
    }

    public function printTemas(BiayaKapal $biayaKapal)
    {
        $temasDetails = BiayaKapalTemas::where('biaya_kapal_id', $biayaKapal->id)->get();
        $containerNumbers = $temasDetails->pluck('nomor_kontainer')
            ->flatMap(fn ($numbers) => array_map('trim', explode(',', (string) $numbers)))
            ->filter()
            ->unique()
            ->values();
        $voyages = $temasDetails->pluck('voyage')->filter()->unique()->values();
        $normalizeNomorBl = static function ($nomorBl) {
            $nomorBl = trim((string) $nomorBl);

            return preg_replace('/-\d+$/', '', $nomorBl) ?: $nomorBl;
        };

        $temasManifestGroups = collect();
        if ($containerNumbers->isNotEmpty()) {
            $manifestQuery = Manifest::query()
                ->whereIn('nomor_kontainer', $containerNumbers)
                ->whereNotNull('nomor_bl')
                ->select('id', 'no_voyage', 'nomor_bl', 'nomor_kontainer', 'size_kontainer');
            if ($voyages->isNotEmpty()) {
                $manifestQuery->whereIn('no_voyage', $voyages);
            }

            $temasManifestGroups = $manifestQuery->get()
                ->groupBy(fn ($manifest) => ($manifest->no_voyage ?? '').'|'.$normalizeNomorBl($manifest->nomor_bl))
                ->map(fn ($items) => [
                    'nomor_bl' => $normalizeNomorBl($items->first()->nomor_bl),
                    'variants' => $items->pluck('nomor_bl')->filter()->unique()->sort()->values(),
                    'containers' => $items->pluck('nomor_kontainer')->filter()->unique()->sort()->values(),
                ]);
        }

        return view('biaya-kapal.print-temas', compact('biayaKapal', 'temasDetails', 'temasManifestGroups'));
    }

    /**
     * Print a receipt for one TEMAS down-payment stage.
     */
    public function printTemasDp(BiayaKapalTemasStage $stage)
    {
        abort_unless($stage->payment_mode === 'dp', 404);

        $stage->load(['biayaKapal.bank', 'details']);

        return view('biaya-kapal.print-temas-dp', compact('stage'));
    }

    public function printMeratusDp(BiayaKapalMeratusStage $stage)
    {
        abort_unless($stage->payment_mode === 'dp', 404);

        $stage->load(['biayaKapal.bank', 'details']);

        return view('biaya-kapal.print-meratus-dp', compact('stage'));
    }

    public function printTanto(BiayaKapal $biayaKapal)
    {
        $tantoDetails = BiayaKapalTanto::where('biaya_kapal_id', $biayaKapal->id)->get();

        return view('biaya-kapal.print-tanto', compact('biayaKapal', 'tantoDetails'));
    }

    public function printStuffing(BiayaKapal $biayaKapal)
    {
        $biayaKapal->load(['klasifikasiBiaya', 'stuffingDetails']);

        return view('biaya-kapal.print-stuffing', compact('biayaKapal'));
    }

    /**
     * Print biaya THC specifically.
     */
    public function printThc(BiayaKapal $biayaKapal)
    {
        $biayaKapal->load(['klasifikasiBiaya', 'thcDetails']);

        return view('biaya-kapal.print-thc', compact('biayaKapal'));
    }

    /**
     * Print biaya lolo specifically.
     */
    public function printLolo(BiayaKapal $biayaKapal)
    {
        $biayaKapal->load(['klasifikasiBiaya', 'loloDetails']);

        return view('biaya-kapal.print-lolo', compact('biayaKapal'));
    }

    /**
     * Print biaya storage specifically.
     */
    public function printStorage(BiayaKapal $biayaKapal)
    {
        $biayaKapal->load(['klasifikasiBiaya', 'storageDetails']);

        return view('biaya-kapal.print-storage', compact('biayaKapal'));
    }

    /**
     * Print biaya air specifically.
     */
    public function printAir(BiayaKapal $biayaKapal)
    {
        $biayaKapal->load(['klasifikasiBiaya', 'airDetails.bank']);

        return view('biaya-kapal.print-air', compact('biayaKapal'));
    }

    /**
     * Print biaya TKBM specifically.
     */
    public function printTkbm(BiayaKapal $biayaKapal)
    {
        $biayaKapal->load(['klasifikasiBiaya', 'tkbmDetails.pricelistTkbm', 'bank']);

        return view('biaya-kapal.print-tkbm', compact('biayaKapal'));
    }

    /**
     * Print biaya Buruh Batam specifically.
     */
    public function printBuruhBatam(BiayaKapal $biayaKapal)
    {
        $biayaKapal->load(['klasifikasiBiaya', 'buruhBatamDetails', 'bank', 'auditLogs.user']);

        $manifestIds = $biayaKapal->buruhBatamDetails
            ->flatMap(fn ($detail) => $detail->kontainer_ids ?? [])
            ->pluck('bl_id')
            ->filter()
            ->unique()
            ->values();

        $nomorBlByManifestId = Manifest::whereIn('id', $manifestIds)->pluck('nomor_bl', 'id');

        // BiayaKapal does not store created_by directly. The Auditable trait
        // records the user who created it in the first "created" audit log.
        $creatorLog = $biayaKapal->auditLogs->firstWhere('action', 'created');
        $creatorName = $creatorLog?->user?->name ?? $creatorLog?->user_name;

        return view('biaya-kapal.print-buruh-batam', compact('biayaKapal', 'creatorName', 'nomorBlByManifestId'));
    }

    /**
     * Print biaya Buruh Bongkar specifically.
     */
    public function printBuruhBongkar(BiayaKapal $biayaKapal)
    {
        $biayaKapal->load(['klasifikasiBiaya', 'buruhBongkarDetails.penerimaBuktiPotongPph']);

        return view('biaya-kapal.print-buruh-bongkar', compact('biayaKapal'));
    }

    /**
     * Print biaya operasional specifically.
     */
    public function printOperasional(BiayaKapal $biayaKapal)
    {
        $biayaKapal->load(['klasifikasiBiaya', 'operasionalDetails']);

        return view('biaya-kapal.print-operasional', compact('biayaKapal'));
    }

    /**
     * Print biaya labuh tambat specifically.
     */
    public function printLabuhTambat(BiayaKapal $biayaKapal)
    {
        $biayaKapal->load(['klasifikasiBiaya', 'labuhTambatDetails']);

        return view('biaya-kapal.print-labuh-tambat', compact('biayaKapal'));
    }

    /**
     * Print biaya Freight specifically.
     */
    public function printFreight(BiayaKapal $biayaKapal)
    {
        $biayaKapal->load(['klasifikasiBiaya', 'freightDetails']);

        return view('biaya-kapal.print-freight', compact('biayaKapal'));
    }

    /**
     * Print biaya Perijinan specifically.
     */
    public function printPerijinan(BiayaKapal $biayaKapal)
    {
        $biayaKapal->load(['klasifikasiBiaya', 'bank', 'perijinanDetails.details', 'perijinanDetails.karantinaItems', 'perijinanDetails.bank']);

        return view('biaya-kapal.print-perijinan', compact('biayaKapal'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(BiayaKapal $biayaKapal)
    {
        // Load relationships
        $biayaKapal->load([
            'barangDetails.pricelistBuruh',
            'buruhBatamDetails',
            'tanggalBayarDetails',
            'airDetails',
            'tkbmDetails.pricelistTkbm',
            'operasionalDetails',
            'truckingDetails',
            'stuffingDetails',
            'perlengkapanDetails',
            'labuhTambatDetails',
            'oppOptDetails',
            'thcDetails',
            'loloDetails',
            'storageDetails',
            'perijinanDetails.details',
            'perijinanDetails.karantinaItems',
            'meratusDetails',
            'buruhBongkar.details',
            'temasDetails',
            'tantoDetails',
            'umumDetails',
            'notaReturDetails',
            'pelindoDetails',
        ]);

        $pelindoBarangOptions = PricelistPelindo::aktif()
            ->whereRaw('LOWER(TRIM(kegiatan)) NOT IN (?, ?, ?, ?)', ['masa 1', 'masa 1b', 'masa 2', 'masa 3'])
            ->whereNotNull('status_kontainer')->where('status_kontainer', '!=', '')
            ->whereNotNull('kegiatan')->where('kegiatan', '!=', '')
            ->whereNotNull('lokasi')->where('lokasi', '!=', '')
            ->get(['id', 'kegiatan', 'lokasi', 'status_kontainer', 'ukuran', 'tarif'])
            ->filter(fn ($item) => ! in_array($item->status_kontainer, ['empty', 'full'], true)
                || in_array((string) $item->ukuran, ['20', '40'], true))
            ->map(function ($item) {
                $status = $item->status_kontainer;
                $ukuran = in_array($status, ['empty', 'full'], true) ? (string) $item->ukuran : '';
                $labels = [
                    'barang_berbahaya' => 'Barang Berbahaya', 'lpg' => 'LPG',
                    'besi_beton' => 'Besi Beton', 'alat_berat' => 'Alat Berat',
                ];

                return [
                    'kegiatan' => $item->kegiatan,
                    'value' => (string) $item->id,
                    'count_key' => $ukuran.'|'.$status,
                    'lokasi' => $item->lokasi,
                    'tarif' => $item->tarif,
                    'label' => ($ukuran ? $ukuran.'ft ' : '').($labels[$status] ?? ucfirst($status)).' — '.$item->formatted_tarif,
                ];
            })->sortBy(fn ($option) => $option['kegiatan'].'|'.$option['label'])->values();
        $pelindoJenisTagihanOptions = $pelindoBarangOptions->pluck('kegiatan')->unique()->values();
        $pelindoLokasiOptions = $pelindoBarangOptions->pluck('lokasi')->filter()->unique()->sort()->values();
        $pelindoKebersihanOptions = PricelistPelindo::aktif()
            ->whereRaw('LOWER(kegiatan) LIKE ?', ['%kebersihan%'])
            ->whereNotNull('lokasi')->get(['id', 'lokasi', 'tarif'])
            ->map(fn ($item) => ['lokasi' => $item->lokasi, 'tarif' => $item->tarif])->values();
        $pelindoPalkaOptions = PricelistPelindo::aktif()
            ->where('status_kontainer', 'palka')
            ->whereNotNull('lokasi')->get(['lokasi', 'tarif'])
            ->map(fn ($item) => ['lokasi' => $item->lokasi, 'tarif' => $item->tarif])->values();
        $pelindoManifestVoyages = $this->pelindoManifestVoyages();
        $pelindoSections = [];
        foreach ($biayaKapal->pelindoDetails as $detail) {
            $sectionKey = $detail->nama_kapal.'|'.$detail->no_voyage;
            $tagihanKey = $detail->jenis_tagihan.'|'.$detail->lokasi;
            $pelindoSections[$sectionKey]['kapal'] = $detail->nama_kapal;
            $pelindoSections[$sectionKey]['voyage'] = $detail->no_voyage;
            if ($detail->penumpukan) {
                $pelindoSections[$sectionKey]['penumpukan'] = 1;
                continue;
            }
            if ($detail->rc) {
                $number = $detail->rc['nomor_kontainer'];
                $pelindoSections[$sectionKey]['rc'][$number] = $number;
                $pelindoSections[$sectionKey]['rc_kegiatan'][$number][] = $detail->rc['pricelist_id'];
                $pelindoSections[$sectionKey]['rc_hari'][$number][$detail->rc['pricelist_id']] = $detail->rc['hari'] ?? $detail->jumlah ?? 1;
                continue;
            }
            $pelindoSections[$sectionKey]['tagihans'][$tagihanKey]['jenis_tagihan'] = $detail->jenis_tagihan;
            $pelindoSections[$sectionKey]['tagihans'][$tagihanKey]['lokasi'] = $detail->lokasi;
            $priceQuery = PricelistPelindo::aktif()
                ->where('kegiatan', $detail->jenis_tagihan)
                ->where('lokasi', $detail->lokasi)
                ->where('status_kontainer', $detail->status_kontainer);
            if (filled($detail->ukuran)) {
                $priceQuery->where('ukuran', $detail->ukuran);
            } else {
                $priceQuery->where(fn ($query) => $query->whereNull('ukuran')->orWhere('ukuran', ''));
            }
            $price = $priceQuery->first();
            $pelindoSections[$sectionKey]['tagihans'][$tagihanKey]['barangs'][] = [
                'barang' => $price?->id,
                'jumlah' => $detail->jumlah,
                'biaya' => $detail->biaya,
            ];
        }
        $pelindoSections = array_values(array_map(function ($section) {
            $section['tagihans'] = array_values($section['tagihans'] ?? []);

            return $section;
        }, $pelindoSections));

        // Get list of ships for dropdown
        $kapals = MasterKapal::where('status', 'aktif')
            ->orderBy('nama_kapal')
            ->get();

        // Get active klasifikasi biaya for jenis biaya dropdown
        $klasifikasiBiayas = KlasifikasiBiaya::where('is_active', true)->orderBy('nama')->get();

        // Get active pricelist buruh for barang selection
        $pricelistBuruh = PricelistBuruh::where('is_active', true)->orderBy('barang')->get();

        // Get karyawans for penerima dropdown
        $karyawans = Karyawan::orderBy('nama_lengkap')->get();

        // Get active pricelist biaya dokumen for vendor selection
        $pricelistBiayaDokumen = DB::table('pricelist_biaya_dokumen')
            ->where('status', 'aktif')
            ->orderBy('nama_vendor')
            ->get();

        // Get active pricelist air tawar for biaya air
        $pricelistAirTawar = \App\Models\MasterPricelistAirTawar::orderBy('nama_agen')->get();

        // Get active pricelist TKBM for biaya TKBM barang selection
        $pricelistTkbm = \App\Models\PricelistTkbm::where('status', 'active')->orderBy('nama_barang')->get();

        // Get active pricelist biaya trucking
        $pricelistBiayaTrucking = \App\Models\MasterPricelistBiayaTrucking::where('status', 'aktif')->orderBy('nama_vendor')->get();

        // Get active pricelist labuh tambat
        $pricelistLabuhTambat = \App\Models\MasterPricelistLabuhTambat::where('is_active', true)->orderBy('nama_agen')->get();

        // Get active pricelist OPP/OPT
        $pricelistOppOpt = \App\Models\PricelistOppOpt::where('status', 'Aktif')->orderBy('nama_barang')->get();

        // THC data (added)
        $pricelistThcs = PricelistThc::where('status', 'Aktif')
            ->orderBy('vendor')
            ->get();
        $pricelistThcVendors = PricelistThc::where('status', 'Aktif')
            ->whereNotNull('vendor')
            ->where('vendor', '!=', '')
            ->select('vendor')
            ->distinct()
            ->orderBy('vendor')
            ->pluck('vendor');

        // Get pricelist Lolo data
        $pricelistLolosData = MasterPricelistLolo::aktif()
            ->get();

        $pricelistLoloVendors = MasterPricelistLolo::aktif()
            ->whereNotNull('vendor')
            ->where('vendor', '!=', '')
            ->select('vendor')
            ->distinct()
            ->orderBy('vendor')
            ->pluck('vendor');

        // Get pricelist Storage data
        $pricelistStoragesData = MasterPricelistBiayaStorage::all();

        // Get pricelist Freight data
        $pricelistFreights = MasterPricelistFreight::where('status', 'Aktif')
            ->orderBy('vendor')
            ->get();

        $pricelistFreightVendors = MasterPricelistFreight::where('status', 'Aktif')
            ->whereNotNull('vendor')
            ->where('vendor', '!=', '')
            ->select('vendor')
            ->distinct()
            ->orderBy('vendor')
            ->orderBy('vendor')
            ->pluck('vendor');

        // Get Dokumen Perijinan Kapal for master document names
        $dokumenPerijinans = \App\Models\DokumenPerijinanKapal::where('status_aktif', 1)->orderBy('nama_dokumen')->get();

        // Get pricelist perijinans
        $pricelistPerijinans = \App\Models\PricelistPerijinan::where('status', 'Aktif')->orderBy('lokasi')->get();

        // Get pricelist meratus
        $pricelistMeratus = \App\Models\PricelistMeratus::where('status', 'Aktif')->orderBy('jenis_biaya')->get();

        // Get pricelist temas
        $pricelistTemas = \App\Models\PricelistTemas::where('status', 'Aktif')->orderBy('jenis_biaya')->get();

        // Get pricelist tanto
        $pricelistTanto = \App\Models\PricelistTanto::where('status', 'Aktif')->orderBy('jenis_biaya')->get();

        $allBuruhs = \App\Models\Buruh::where('status', 'aktif')->orderBy('nama')->get();
        $banks = \App\Models\Bank::orderBy('name')->get();

        // Get pricelist Buruh Bongkar
        $pricelistBuruhBongkars = \App\Models\PricelistBuruhBongkar::where('status', true)->get();

        $allInvoices = BiayaKapal::whereNotNull('nomor_invoice')
            ->where('nomor_invoice', '!=', '')
            ->orderBy('nomor_invoice')
            ->pluck('nomor_invoice')
            ->unique()
            ->values();

        $masterCustomerBuruhs = \App\Models\MasterCustomerBuruh::where('is_active', true)->orderBy('nama_customer')->get();

        $penerimaBuktiPotongPphs = \App\Models\PenerimaBuktiPotongPph::where('is_active', true)
            ->orderBy('nama')->get(['id', 'nama', 'nik_npwp']);

        return view('biaya-kapal.edit', compact(
            'masterCustomerBuruhs',
            'penerimaBuktiPotongPphs',
            'biayaKapal',
            'kapals',
            'klasifikasiBiayas',
            'pricelistBuruh',
            'karyawans',
            'pricelistBiayaDokumen',
            'pricelistAirTawar',
            'pricelistTkbm',
            'pricelistBiayaTrucking',
            'pricelistLabuhTambat',
            'pricelistOppOpt',
            'pricelistThcs',
            'pricelistThcVendors',
            'pricelistLolosData',
            'pricelistLoloVendors',
            'pricelistStoragesData',
            'pricelistFreights',
            'pricelistFreightVendors',
            'dokumenPerijinans',
            'pricelistPerijinans',
            'pricelistMeratus',
            'pricelistTemas',
            'pricelistTanto',
            'pricelistBuruhBongkars',
            'allBuruhs',
            'banks',
            'allInvoices',
            'pelindoBarangOptions',
            'pelindoJenisTagihanOptions',
            'pelindoLokasiOptions',
            'pelindoKebersihanOptions',
            'pelindoPalkaOptions',
            'pelindoManifestVoyages',
            'pelindoSections'
        ));
    }

    private function saveDokumenSections(BiayaKapal $biayaKapal, array $sections): void
    {
        $totalPph = 0;
        $totalBiaya = 0;

        foreach ($sections as $section) {
            if (empty($section['kapal']) && empty($section['voyage'])) {
                continue;
            }

            $nominal = (float) ($section['nominal'] ?? 0);
            $pphPercent = ($section['lokasi'] ?? null) === 'batam' ? ($section['pph_percent'] ?? null) : null;
            $pph = (float) ($section['pph'] ?? 0);
            $total = (float) ($section['total_biaya'] ?? 0);
            if ($pphPercent !== null) {
                $pph = min($nominal, round($nominal * (float) $pphPercent / 100));
                $total = $nominal - $pph;
            }

            $biayaKapal->dokumens()->create([
                'kapal' => $section['kapal'] ?? null,
                'lokasi' => $section['lokasi'] ?? null,
                'voyage' => $section['voyage'] ?? null,
                'vendor_id' => $section['vendor_id'] ?? null,
                'nomor_bl' => $section['nomor_bl'] ?? null,
                'nominal' => $nominal,
                'pph' => $pph,
                'pph_percent' => $pphPercent,
                'total_biaya' => $total,
            ]);

            $totalPph += $pph;
            $totalBiaya += $total;
        }

        $biayaKapal->update([
            'nominal' => $totalBiaya,
            'pph_dokumen' => $totalPph,
            'grand_total_dokumen' => $totalBiaya,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, BiayaKapal $biayaKapal)
    {
        $biayaKapal->assertNotPaidByBatam();
        \Illuminate\Support\Facades\Log::info('Update Temas Request:', $request->input('temas', []));
        $data = $request->all();

        // Root fields
        $fieldsToClean = ['nominal', 'ppn', 'pph', 'total_biaya', 'dp', 'sisa_pembayaran', 'pph_dokumen', 'grand_total_dokumen', 'biaya_materai', 'jasa_air', 'pph_air', 'grand_total_air', 'labuh_tambat_adjustment', 'pelindo_adjustment', 'pelindo_biaya_admin_nota'];
        foreach ($fieldsToClean as $field) {
            if (isset($data[$field]) && $data[$field] !== null) {
                $data[$field] = str_replace(',', '.', str_replace('.', '', $data[$field]));
            }
        }

        // Operasional Sections
        if (isset($data['operasional_sections']) && is_array($data['operasional_sections'])) {
            foreach ($data['operasional_sections'] as &$section) {
                if (isset($section['nominal'])) {
                    $section['nominal'] = str_replace(',', '.', str_replace('.', '', $section['nominal']));
                }
            }
            unset($section);
        }

        // Biaya Umum Sections
        if (isset($data['umum_sections']) && is_array($data['umum_sections'])) {
            foreach ($data['umum_sections'] as &$section) {
                if (isset($section['nominal'])) {
                    $section['nominal'] = str_replace(',', '.', str_replace('.', '', $section['nominal']));
                }
                if (isset($section['pph'])) {
                    $section['pph'] = str_replace(',', '.', str_replace('.', '', $section['pph']));
                }
                if (isset($section['pph_percent'])) {
                    $section['pph_percent'] = str_replace(',', '.', str_replace('.', '', $section['pph_percent']));
                }
            }
            unset($section);
        }

        // Kapal Sections (Buruh)
        if (isset($data['kapal_sections']) && is_array($data['kapal_sections'])) {
            foreach ($data['kapal_sections'] as &$section) {
                if (isset($section['total_nominal'])) {
                    $section['total_nominal'] = str_replace(',', '.', str_replace('.', '', $section['total_nominal']));
                }
                if (isset($section['dp'])) {
                    $section['dp'] = str_replace(',', '.', str_replace('.', '', $section['dp']));
                }
                if (isset($section['sisa_pembayaran'])) {
                    $section['sisa_pembayaran'] = str_replace(',', '.', str_replace('.', '', $section['sisa_pembayaran']));
                }
                if (isset($section['adjustment'])) {
                    $section['adjustment'] = str_replace(',', '.', str_replace('.', '', $section['adjustment']));
                }

                if (isset($section['bank_id']) && ! empty($section['bank_id'])) {
                    if (! is_numeric($section['bank_id'])) {
                        $bankName = trim($section['bank_id']);
                        $bank = \App\Models\Bank::firstOrCreate(
                            ['name' => $bankName],
                            ['code' => 'M'.strtoupper(substr(sha1($bankName), 0, 9))]
                        );
                        $section['bank_id'] = $bank->id;
                    }
                }

                if (isset($section['barang']) && is_array($section['barang'])) {
                    foreach ($section['barang'] as &$barang) {
                        if (isset($barang['jumlah'])) {
                            $barang['jumlah'] = $this->cleanDecimal($barang['jumlah']);
                        }
                    }
                    unset($barang);
                }

                // Tenaga Kerja Cleaning
                if (isset($section['tenaga_kerja']) && is_array($section['tenaga_kerja'])) {
                    foreach ($section['tenaga_kerja'] as &$tk) {
                        if (isset($tk['nominal'])) {
                            $tk['nominal'] = str_replace(',', '.', str_replace('.', '', $tk['nominal']));
                        }
                    }
                    unset($tk);
                }
            }
            unset($section);
        }

        // Air Sections Cleaning (smart detection: only strip dots that are thousand separators)
        if (isset($data['air']) && is_array($data['air'])) {
            foreach ($data['air'] as &$section) {
                $numericAir = ['kuantitas', 'harga', 'jasa_air', 'sub_total', 'pph', 'grand_total', 'sub_total_value', 'pph_value', 'grand_total_value'];
                foreach ($numericAir as $f) {
                    if (isset($section[$f]) && is_string($section[$f])) {
                        if (str_contains($section[$f], ',') && ! str_contains($section[$f], '.')) {
                            // Only comma, no dot: comma is decimal separator (e.g. "25,5")
                            $section[$f] = str_replace(',', '.', $section[$f]);
                        } elseif (str_contains($section[$f], '.') && str_contains($section[$f], ',')) {
                            // Both dot and comma: dot is thousands, comma is decimal (e.g. "1.275.000,50")
                            $section[$f] = str_replace(',', '.', str_replace('.', '', $section[$f]));
                        } elseif (str_contains($section[$f], '.') && ! str_contains($section[$f], ',')) {
                            // Only dot: check if it's a thousands separator or decimal point
                            if (preg_match('/\.\d{3}($|\.)/', $section[$f]) || substr_count($section[$f], '.') > 1) {
                                // Dot followed by exactly 3 digits or multiple dots = thousands separator
                                $section[$f] = str_replace('.', '', $section[$f]);
                            }
                            // Otherwise keep as-is (e.g. "100000.00" = decimal)
                        }
                    }
                }
            }
            unset($section); // CRITICAL: Unset reference to prevent variable reference bug
        }

        // TKBM Sections Cleaning
        if (isset($data['tkbm_sections']) && is_array($data['tkbm_sections'])) {
            foreach ($data['tkbm_sections'] as &$section) {
                $fieldsToClean = ['total_nominal', 'pph', 'grand_total'];
                foreach ($fieldsToClean as $f) {
                    if (isset($section[$f])) {
                        $val = (string) $section[$f];
                        $val = str_replace(['Rp', ' ', '.'], ['', '', ''], $val);
                        $val = str_replace(',', '.', $val);
                        $section[$f] = $val !== '' ? $val : 0;
                    }
                }
                if (isset($section['adjustment'])) {
                    $section['adjustment'] = $this->cleanDecimal($section['adjustment']);
                }

                // Also clean item-level quantities
                if (isset($section['barang']) && is_array($section['barang'])) {
                    foreach ($section['barang'] as &$item) {
                        if (isset($item['jumlah'])) {
                            $item['jumlah'] = $this->cleanDecimal($item['jumlah']);
                        }
                    }
                    unset($item);
                }
            }
            unset($section);
        }

        // Stuffing Sections Cleaning
        if (isset($data['stuffing_sections']) && is_array($data['stuffing_sections'])) {
            foreach ($data['stuffing_sections'] as &$section) {
                if (isset($section['subtotal'])) {
                    $section['subtotal'] = str_replace(',', '.', str_replace('.', '', $section['subtotal']));
                }
                if (isset($section['pph'])) {
                    $section['pph'] = str_replace(',', '.', str_replace('.', '', $section['pph']));
                }
                if (isset($section['total_biaya'])) {
                    $section['total_biaya'] = str_replace(',', '.', str_replace('.', '', $section['total_biaya']));
                }
                if (isset($section['adjustment'])) {
                    $section['adjustment'] = str_replace(',', '.', str_replace('.', '', $section['adjustment']));
                }
            }
            unset($section);
        }

        // Trucking Sections Cleaning
        if (isset($data['trucking_sections']) && is_array($data['trucking_sections'])) {
            foreach ($data['trucking_sections'] as &$section) {
                if (isset($section['subtotal'])) {
                    $section['subtotal'] = str_replace(',', '.', str_replace('.', '', $section['subtotal']));
                }
                if (isset($section['pph'])) {
                    $section['pph'] = str_replace(',', '.', str_replace('.', '', $section['pph']));
                }
                if (isset($section['pph_percent'])) {
                    $section['pph_percent'] = str_replace(',', '.', trim((string) $section['pph_percent']));
                    $section['pph_percent'] = (float) $section['pph_percent'] === 0.5 ? 0.5 : 2;
                }
                if (isset($section['adjustment'])) {
                    $section['adjustment'] = str_replace(',', '.', str_replace('.', '', $section['adjustment']));
                    if (! is_numeric($section['adjustment'])) {
                        $section['adjustment'] = 0;
                    }
                }
                if (isset($section['container_adjustments']) && is_array($section['container_adjustments'])) {
                    foreach ($section['container_adjustments'] as &$containerAdjustment) {
                        $containerAdjustment = str_replace(',', '.', str_replace('.', '', (string) $containerAdjustment));
                        $containerAdjustment = is_numeric($containerAdjustment) ? (float) $containerAdjustment : 0;
                    }
                    unset($containerAdjustment);
                }
                if (isset($section['total_biaya'])) {
                    $section['total_biaya'] = str_replace(',', '.', str_replace('.', '', $section['total_biaya']));
                }
                foreach (['total_biaya_20ft', 'total_biaya_40ft'] as $field) {
                    if (isset($section[$field])) {
                        $section[$field] = str_replace(',', '.', str_replace('.', '', $section[$field]));
                    }
                }
            }
            unset($section);
        }

        // LOLO Sections Cleaning
        if (isset($data['lolo_sections']) && is_array($data['lolo_sections'])) {
            foreach ($data['lolo_sections'] as &$section) {
                if (isset($section['subtotal'])) {
                    $section['subtotal'] = str_replace(',', '.', str_replace('.', '', $section['subtotal']));
                }
                if (isset($section['pph'])) {
                    $section['pph'] = str_replace(',', '.', str_replace('.', '', $section['pph']));
                }
                if (isset($section['adjustment'])) {
                    $section['adjustment'] = str_replace(',', '.', str_replace('.', '', $section['adjustment']));
                }
                if (isset($section['total_biaya'])) {
                    $section['total_biaya'] = str_replace(',', '.', str_replace('.', '', $section['total_biaya']));
                }
            }
            unset($section);
        }

        // FREIGHT Sections Cleaning
        if (isset($data['freight_sections']) && is_array($data['freight_sections'])) {
            foreach ($data['freight_sections'] as &$section) {
                if (isset($section['subtotal'])) {
                    $section['subtotal'] = str_replace(',', '.', str_replace('.', '', $section['subtotal']));
                }
                if (isset($section['pph'])) {
                    $section['pph'] = str_replace(',', '.', str_replace('.', '', $section['pph']));
                }
                if (isset($section['total_biaya'])) {
                    $section['total_biaya'] = str_replace(',', '.', str_replace('.', '', $section['total_biaya']));
                }
            }
            unset($section);
        }

        // STORAGE Sections Cleaning
        if (isset($data['storage_sections']) && is_array($data['storage_sections'])) {
            foreach ($data['storage_sections'] as &$section) {
                if (isset($section['subtotal'])) {
                    $section['subtotal'] = str_replace(',', '.', str_replace('.', '', $section['subtotal']));
                }
                if (isset($section['pph'])) {
                    $section['pph'] = str_replace(',', '.', str_replace('.', '', $section['pph']));
                }
                if (isset($section['adjustment'])) {
                    $section['adjustment'] = str_replace(',', '.', str_replace('.', '', $section['adjustment']));
                }
                if (isset($section['total_biaya'])) {
                    $section['total_biaya'] = str_replace(',', '.', str_replace('.', '', $section['total_biaya']));
                }
            }
            unset($section);
        }

        // Perijinan Sections Cleaning
        if (isset($data['perijinan_sections']) && is_array($data['perijinan_sections'])) {
            foreach ($data['perijinan_sections'] as &$section) {
                foreach (['jumlah_biaya', 'sub_total', 'grand_total', 'karantina_nominal'] as $field) {
                    if (isset($section[$field])) {
                        $section[$field] = str_replace(',', '.', str_replace('.', '', $section[$field]));
                    }
                }
                if (isset($section['items']) && is_array($section['items'])) {
                    foreach ($section['items'] as &$item) {
                        if (isset($item['tarif'])) {
                            $item['tarif'] = str_replace(',', '.', str_replace('.', '', $item['tarif']));
                        }
                    }
                    unset($item);
                }
                if (isset($section['karantina_items']) && is_array($section['karantina_items'])) {
                    foreach ($section['karantina_items'] as &$item) {
                        if (isset($item['nominal'])) {
                            $item['nominal'] = str_replace(',', '.', str_replace('.', '', $item['nominal']));
                        }
                    }
                    unset($item);
                }
            }
            unset($section);
        }

        // Labuh Tambat Sections Cleaning
        if (isset($data['labuh_tambat']) && is_array($data['labuh_tambat'])) {
            foreach ($data['labuh_tambat'] as &$section) {
                $numericLabuh = ['kuantitas', 'harga', 'sub_total', 'ppn', 'biaya_materai', 'grand_total', 'sub_total_value', 'ppn_value', 'biaya_materai_value', 'grand_total_value'];
                foreach ($numericLabuh as $f) {
                    if (isset($section[$f]) && is_string($section[$f])) {
                        if (str_contains($section[$f], ',') && ! str_contains($section[$f], '.')) {
                            $section[$f] = str_replace(',', '.', $section[$f]);
                        } elseif (str_contains($section[$f], '.') && str_contains($section[$f], ',')) {
                            $section[$f] = str_replace(',', '.', str_replace('.', '', $section[$f]));
                        } elseif (str_contains($section[$f], '.') && ! str_contains($section[$f], ',')) {
                            if (preg_match('/\.\d{3}($|\.)/', $section[$f]) || substr_count($section[$f], '.') > 1) {
                                $section[$f] = str_replace('.', '', $section[$f]);
                            }
                        }
                    }
                }
            }
            unset($section);
        }

        // Meratus Sections Cleaning
        if (isset($data['meratus']) && is_array($data['meratus'])) {
            foreach ($data['meratus'] as &$section) {
                $numericMeratus = ['sub_total', 'pph', 'ppn', 'biaya_materai', 'adjustment', 'biaya_admin', 'grand_total'];
                foreach ($numericMeratus as $f) {
                    if (isset($section[$f])) {
                        $section[$f] = $this->cleanDecimal($section[$f]);
                    }
                }
                // custom_prices and quantities come from type="number" inputs - no formatting needed
            }
            unset($section);
        }

        // Temas Sections Cleaning
        if (isset($data['temas']) && is_array($data['temas'])) {
            foreach ($data['temas'] as &$section) {
                $numericTemas = ['sub_total', 'pph', 'ppn', 'biaya_materai', 'adjustment', 'biaya_admin', 'grand_total'];
                foreach ($numericTemas as $f) {
                    if (isset($section[$f])) {
                        $section[$f] = $this->cleanDecimal($section[$f]);
                    }
                }
                // quantities come from type="number" inputs - no formatting needed
            }
            unset($section);
        }

        // Tanto Sections Cleaning
        if (isset($data['tanto']) && is_array($data['tanto'])) {
            foreach ($data['tanto'] as &$section) {
                $numericTanto = ['sub_total', 'pph', 'ppn', 'biaya_materai', 'adjustment', 'biaya_admin', 'grand_total'];
                foreach ($numericTanto as $f) {
                    if (isset($section[$f])) {
                        $section[$f] = $this->cleanDecimal($section[$f]);
                    }
                }
                // quantities come from type="number" inputs - no formatting needed
            }
            unset($section);
        }
        // Nota Retur Sections Cleaning
        if (isset($data['nota_retur_sections']) && is_array($data['nota_retur_sections'])) {
            foreach ($data['nota_retur_sections'] as &$section) {
                $numericFields = ['subtotal', 'biaya_materai', 'ppn', 'pph', 'adjustment', 'total_biaya'];
                foreach ($numericFields as $f) {
                    if (isset($section[$f])) {
                        $section[$f] = $this->cleanDecimal($section[$f]);
                    }
                }
                if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                    foreach ($section['kontainer'] as &$k) {
                        if (isset($k['hari'])) {
                            $k['hari'] = $this->cleanDecimal($k['hari']);
                        }
                    }
                    unset($k);
                }
            }
            unset($section);
        }

        // Klaim Sections Cleaning
        if (isset($data['klaim_sections']) && is_array($data['klaim_sections'])) {
            foreach ($data['klaim_sections'] as &$section) {
                $numericFields = ['subtotal', 'total_biaya'];
                foreach ($numericFields as $f) {
                    if (isset($section[$f])) {
                        $section[$f] = $this->cleanDecimal($section[$f]);
                    }
                }
                if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                    foreach ($section['kontainer'] as &$k) {
                        if (isset($k['biaya_klaim'])) {
                            $k['biaya_klaim'] = $this->cleanDecimal($k['biaya_klaim']);
                        }
                    }
                    unset($k);
                }
            }
            unset($section);
        }

        // Perlengkapan inputs are formatted with Indonesian thousands separators in the form.
        if (isset($data['perlengkapan_sections']) && is_array($data['perlengkapan_sections'])) {
            foreach ($data['perlengkapan_sections'] as &$section) {
                if (isset($section['jumlah_biaya'])) {
                    $section['jumlah_biaya'] = (float) str_replace(['.', ','], '', (string) $section['jumlah_biaya']);
                }
            }
            unset($section);

            if (isset($data['nominal'])) {
                $data['nominal'] = (float) str_replace(['.', ','], '', (string) $data['nominal']);
            }
        }

        $request->replace($data);

        $validated = $request->validate([
            'tanggal' => 'required|date',
            'opp_opt_sections' => 'nullable|array',
            'opp_opt_sections.*.barang' => 'nullable|array',
            'opp_opt_sections.*.barang.*.tanggal_mulai_penumpukan' => 'nullable|date',
            'opp_opt_sections.*.barang.*.tanggal_selesai_penumpukan' => 'nullable|date|after_or_equal:opp_opt_sections.*.barang.*.tanggal_mulai_penumpukan',
            'opp_opt_sections.*.barang.*.massa' => 'nullable|integer|min:1',
            'opp_opt_sections.*.barang.*.status_kontainer' => 'nullable|in:full,empty',
            'nomor_invoice' => 'required|string|max:50|unique:biaya_kapals,nomor_invoice,'.$biayaKapal->id,
            'nomor_referensi' => 'nullable|string|max:100',
            'nama_kapal' => 'nullable|array',
            'nama_kapal.*' => 'string|max:255',
            'no_voyage' => 'nullable|array',
            'no_voyage.*' => 'string|max:255',
            'no_bl' => 'nullable|array',
            'no_bl.*' => 'string|max:255',
            'jenis_biaya' => 'required|exists:klasifikasi_biayas,kode',
            'vendor_id' => 'nullable|exists:pricelist_biaya_dokumen,id',
            'nominal' => 'nullable|numeric|min:0',
            'pelindo_sections' => 'nullable|array',
            'pelindo_sections.*.kapal' => 'nullable|string|max:255',
            'pelindo_sections.*.voyage' => 'nullable|string|max:255',
            'pelindo_sections.*.penumpukan' => 'nullable|boolean',
            'pelindo_sections.*.rc' => 'nullable|array',
            'pelindo_sections.*.rc.*' => 'required|string|size:11',
            'pelindo_sections.*.rc_kegiatan' => 'nullable|array',
            'pelindo_sections.*.rc_kegiatan.*' => 'array',
            'pelindo_sections.*.rc_kegiatan.*.*' => 'required|integer',
            'pelindo_sections.*.rc_hari' => 'nullable|array',
            'pelindo_sections.*.rc_hari.*' => 'array',
            'pelindo_sections.*.rc_hari.*.*' => 'required|integer|min:1|max:4294967295',
            'pelindo_sections.*.tagihans' => 'nullable|array',
            'pelindo_sections.*.tagihans.*.jenis_tagihan' => 'nullable|string|max:255',
            'pelindo_sections.*.tagihans.*.lokasi' => 'nullable|string|max:255',
            'pelindo_sections.*.tagihans.*.barangs' => 'nullable|array',
            'pelindo_sections.*.tagihans.*.barangs.*.barang' => 'nullable|integer',
            'pelindo_sections.*.tagihans.*.barangs.*.jumlah' => 'nullable|numeric|min:0.001|max:4294967295|decimal:0,3',
            'pelindo_biaya_admin_nota' => 'nullable|integer|between:0,9999999999999',
            'pelindo_ppn_active' => 'nullable|boolean',
            'pelindo_adjustment' => 'nullable|integer|between:-9999999999999,9999999999999',
            'penerima' => 'nullable|string|max:255',
            'nama_vendor' => 'nullable|string|max:255',
            'nomor_rekening' => 'nullable|string|max:100',
            'bank_id' => 'nullable|exists:banks,id',
            'keterangan' => 'nullable|string',
            'bukti' => 'nullable|array',
            'bukti.*' => 'file|mimes:pdf,png,jpg,jpeg|max:2048',
            'ppn' => 'nullable|numeric|min:0',
            'pph' => 'nullable|numeric|min:0',
            'total_biaya' => 'nullable|numeric|min:0',
            'dp' => 'nullable|numeric|min:0',
            'sisa_pembayaran' => 'nullable|numeric|min:0',
            'pph_dokumen' => 'nullable|numeric|min:0',
            'grand_total_dokumen' => 'nullable|numeric|min:0',
            'biaya_materai' => 'nullable|numeric|min:0',

            'operasional_sections.*.nominal' => 'nullable|numeric|min:0',
            'operasional_sections.*.kapal' => 'nullable|string|max:255',
            'operasional_sections.*.voyage' => 'nullable|string|max:255',
            'operasional_sections.*.bank' => 'nullable|string|max:255',
            'operasional_sections.*.nomor_rekening' => 'nullable|string|max:255',
            'operasional_sections.*.catatan' => 'nullable|string',

            // Buruh sections validation
            'kapal_sections' => 'nullable|array',
            'kapal_sections.*.kapal' => 'required_with:kapal_sections|string|max:255',
            'kapal_sections.*.voyage' => 'required_with:kapal_sections|string|max:255',
            'kapal_sections.*.kontainer' => 'nullable|array',
            'kapal_sections.*.kontainer.*.bl_id' => 'nullable|numeric',
            'kapal_sections.*.kontainer.*.nominal' => 'nullable|numeric|min:0',
            'kapal_sections.*.nominal_manual' => 'nullable|numeric|min:0',
            'kapal_sections.*.total_nominal' => 'nullable|numeric|min:0',
            'kapal_sections.*.dp' => 'nullable|numeric|min:0',
            'kapal_sections.*.sisa_pembayaran' => 'nullable|numeric|min:0',
            'kapal_sections.*.adjustment' => 'nullable|numeric',
            'kapal_sections.*.notes_adjustment' => 'nullable|string',
            'kapal_sections.*.tanggal_bayar' => 'nullable|date',
            'kapal_sections.*.tenaga_kerja' => 'nullable|array',
            'kapal_sections.*.tenaga_kerja.*.buruh_id' => 'nullable|exists:buruhs,id',
            'kapal_sections.*.tenaga_kerja.*.nominal' => 'nullable|numeric|min:0',
            'kapal_sections.*.nama_vendor' => 'nullable|string|max:255',
            'kapal_sections.*.master_customer_buruh_id' => 'nullable|exists:master_customer_buruhs,id',
            'kapal_sections.*.penerima' => 'nullable|string|max:255',
            'kapal_sections.*.bank_id' => 'nullable|exists:banks,id',
            'kapal_sections.*.nomor_rekening' => 'nullable|string|max:100',
            'kapal_sections.*.nomor_bukti' => 'nullable|string|max:255',
            'kapal_sections.*.pph_percent' => 'nullable|numeric',
            'kapal_sections.*.pph_amount' => 'nullable|numeric',
            'kapal_sections.*.penerima_bukti_potong_pph_id' => 'nullable|exists:master_penerima_bukti_potong_pph,id',
            'kapal_sections.*.npwp' => 'nullable|string|max:64',

            // Biaya Umum sections
            'umum_sections' => 'nullable|array',
            'umum_sections.*.kapal' => 'nullable|string|max:255',
            'umum_sections.*.voyage' => 'nullable|string|max:255',
            'umum_sections.*.nama_vendor' => 'nullable|string|max:255',
            'umum_sections.*.penerima' => 'nullable|string|max:255',
            'umum_sections.*.nomor_rekening' => 'nullable|string|max:255',
            'umum_sections.*.bank_id' => 'nullable|exists:banks,id',
            'umum_sections.*.keterangan' => 'nullable|string',
            'umum_sections.*.nominal' => 'nullable|numeric|min:0',
            'umum_sections.*.pph' => 'nullable|numeric|min:0',

            // Perlengkapan sections
            'perlengkapan_sections' => 'nullable|array',
            'perlengkapan_sections.*.nama_kapal' => 'nullable|string|max:255',
            'perlengkapan_sections.*.no_voyage' => 'nullable|string|max:255',
            'perlengkapan_sections.*.tanggal' => 'nullable|date',
            'perlengkapan_sections.*.bank' => 'nullable|string|max:255',
            'perlengkapan_sections.*.nomor_rekening' => 'nullable|string|max:255',
            'perlengkapan_sections.*.keterangan' => 'nullable|string',
            'perlengkapan_sections.*.jumlah_biaya' => 'nullable|numeric|min:0',

            // DOKUMEN sections validation
            'dokumen_sections' => 'nullable|array',
            'dokumen_sections.*.kapal' => 'nullable|string|max:255',
            'dokumen_sections.*.lokasi' => 'required_with:dokumen_sections.*.kapal,dokumen_sections.*.voyage|nullable|in:jakarta,batam',
            'dokumen_sections.*.voyage' => 'nullable|string|max:255',
            'dokumen_sections.*.nominal' => 'nullable|numeric|min:0',
            'dokumen_sections.*.pph' => 'nullable|numeric|min:0',
            'dokumen_sections.*.pph_percent' => 'nullable|numeric|between:0,100|decimal:0,2',
            'dokumen_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // Air sections validation
            'air' => 'nullable|array',
            'air.*.kapal' => 'nullable|string|max:255',
            'air.*.voyage' => 'nullable|string|max:255',
            'air.*.vendor' => 'nullable|string|max:255',
            'air.*.types' => 'nullable|array',
            'air.*.types.*' => function ($attribute, $value, $fail) {
                if ($value !== 'MANUAL' && ! \Illuminate\Support\Facades\DB::table('master_pricelist_air_tawar')->where('id', $value)->exists()) {
                    $fail('Tipe air tawar yang dipilih tidak valid.');
                }
            },
            'air.*.type_is_lumpsum' => 'nullable|array',
            'air.*.type_tonase' => 'nullable|array',
            'air.*.kuantitas' => 'nullable|numeric|min:0',
            'air.*.harga' => 'nullable|numeric|min:0',
            'air.*.jasa_air' => 'nullable|numeric|min:0',
            'air.*.lokasi' => 'nullable|string|max:255',
            'air.*.sub_total' => 'nullable|numeric|min:0',
            'air.*.pph' => 'nullable|numeric|min:0',
            'air.*.pph_active' => 'nullable',
            'air.*.grand_total' => 'nullable|numeric|min:0',
            'air.*.penerima' => 'nullable|string|max:255',
            'air.*.nomor_rekening' => 'nullable|string|max:100',
            'air.*.nomor_referensi' => 'nullable|string|max:100',
            'air.*.tanggal_invoice_vendor' => 'nullable|date',

            // TKBM sections validation
            'tkbm_sections' => 'nullable|array',
            'tkbm_sections.*.kapal' => 'nullable|string|max:255',
            'tkbm_sections.*.voyage' => 'nullable|string|max:255',
            'tkbm_sections.*.no_referensi' => 'nullable|string|max:100',
            'tkbm_sections.*.tanggal_invoice_vendor' => 'nullable|date',
            'tkbm_sections.*.barang' => 'nullable|array',
            'tkbm_sections.*.barang.*.barang_id' => 'nullable|exists:pricelist_tkbms,id',
            'tkbm_sections.*.barang.*.jumlah' => 'nullable|numeric|min:0',
            'tkbm_sections.*.total_nominal' => 'nullable|numeric|min:0',
            'tkbm_sections.*.pph' => 'nullable|numeric|min:0',
            'tkbm_sections.*.adjustment' => 'nullable|numeric',
            'tkbm_sections.*.grand_total' => 'nullable|numeric|min:0',

            // Stuffing sections validation
            'stuffing_sections' => 'nullable|array',
            'stuffing_sections.*.kapal' => 'nullable|string|max:255',
            'stuffing_sections.*.voyage' => 'nullable|string|max:255',
            'stuffing_sections.*.tanda_terima' => 'nullable|array',
            'stuffing_sections.*.tanda_terima.*.id' => 'nullable|numeric',
            'stuffing_sections.*.subtotal' => 'nullable|numeric|min:0',
            'stuffing_sections.*.pph' => 'nullable|numeric|min:0',
            'stuffing_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // Trucking sections validation
            'trucking_sections' => 'nullable|array',
            'trucking_sections.*.kapal' => 'nullable|string|max:255',
            'trucking_sections.*.voyage' => 'nullable|string|max:255',
            'trucking_sections.*.nama_vendor' => 'nullable|string|max:255',
            'trucking_sections.*.group_index' => 'nullable|integer',
            'trucking_sections.*.no_bl' => 'nullable|array',
            'trucking_sections.*.no_bl.*' => 'required|integer|exists:manifests,id',
            'trucking_sections.*.container_adjustments' => 'nullable|array',
            'trucking_sections.*.container_adjustments.*' => 'nullable|numeric',
            'trucking_sections.*.container_dooring_dates' => 'nullable|array',
            'trucking_sections.*.container_dooring_dates.*' => 'nullable|date',
            'trucking_sections.*.total_biaya_20ft' => 'nullable|numeric|min:0',
            'trucking_sections.*.total_biaya_40ft' => 'nullable|numeric|min:0',
            'trucking_sections.*.adjustment' => 'nullable|numeric',
            'trucking_sections.*.notes_adjustment' => 'nullable|string',
            'trucking_sections.*.pph_percent' => 'nullable|numeric|in:0.5,2',
            'trucking_sections.*.subtotal' => 'nullable|numeric|min:0',
            'trucking_sections.*.pph' => 'nullable|numeric|min:0',
            'trucking_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // FREIGHT sections validation
            'freight_sections' => 'nullable|array',
            'freight_sections.*.kapal' => 'nullable|string|max:255',
            'freight_sections.*.voyage' => 'nullable|string|max:255',
            'freight_sections.*.vendor' => 'nullable|string|max:255',
            'freight_sections.*.kontainer' => 'nullable|array',
            'freight_sections.*.kontainer.*.bl_id' => 'nullable|numeric',
            'freight_sections.*.subtotal' => 'nullable|numeric|min:0',
            'freight_sections.*.biaya_materai' => 'nullable|numeric|min:0',
            'freight_sections.*.pph' => 'nullable|numeric|min:0',
            'freight_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // LOLO sections validation
            'lolo_sections' => 'nullable|array',
            'lolo_sections.*.kapal' => 'nullable|string|max:255',
            'lolo_sections.*.voyage' => 'nullable|string|max:255',
            'lolo_sections.*.lokasi' => 'nullable|string|max:255',
            'lolo_sections.*.vendor' => 'nullable|string|max:255',
            'lolo_sections.*.kontainer' => 'nullable|array',
            'lolo_sections.*.kontainer.*.bl_id' => 'nullable|numeric',
            'lolo_sections.*.subtotal' => 'nullable|numeric|min:0',
            'lolo_sections.*.pph' => 'nullable|numeric|min:0',
            'lolo_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // STORAGE sections validation
            'storage_sections' => 'nullable|array',
            'storage_sections.*.kapal' => 'nullable|string|max:255',
            'storage_sections.*.voyage' => 'nullable|string|max:255',
            'storage_sections.*.lokasi' => 'nullable|string|max:255',
            'storage_sections.*.vendor' => 'nullable|string|max:255',
            'storage_sections.*.kontainer' => 'nullable|array',
            'storage_sections.*.kontainer.*.bl_id' => 'nullable|numeric',
            'storage_sections.*.subtotal' => 'nullable|numeric|min:0',
            'storage_sections.*.pph' => 'nullable|numeric|min:0',
            'storage_sections.*.adjustment' => 'nullable|numeric',
            'storage_sections.*.notes_adjustment' => 'nullable|string',
            'storage_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // NOTA RETUR sections validation
            'nota_retur_sections' => 'nullable|array',
            'nota_retur_sections.*.no_invoice' => 'nullable|string|max:255',
            'nota_retur_sections.*.kapal' => 'nullable|string|max:255',
            'nota_retur_sections.*.voyage' => 'nullable|string|max:255',
            'nota_retur_sections.*.lokasi' => 'nullable|string|max:255',
            'nota_retur_sections.*.lokasi_manual' => 'nullable|string|max:255',
            'nota_retur_sections.*.vendor' => 'nullable|string|max:255',
            'nota_retur_sections.*.penerima' => 'nullable|string|max:255',
            'nota_retur_sections.*.rekening' => 'nullable|string|max:255',
            'nota_retur_sections.*.kontainer' => 'nullable|array',
            'nota_retur_sections.*.kontainer.*.bl_id' => 'nullable|numeric',
            'nota_retur_sections.*.kontainer.*.hari' => 'nullable|numeric|min:0.01',
            'nota_retur_sections.*.subtotal' => 'nullable|numeric|min:0',
            'nota_retur_sections.*.biaya_materai' => 'nullable|numeric|min:0',
            'nota_retur_sections.*.ppn' => 'nullable|numeric|min:0',
            'nota_retur_sections.*.pph' => 'nullable|numeric|min:0',
            'nota_retur_sections.*.adjustment' => 'nullable|numeric',
            'nota_retur_sections.*.notes_adjustment' => 'nullable|string',
            'nota_retur_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // KLAIM sections validation
            'klaim_sections' => 'nullable|array',
            'klaim_sections.*.kapal' => 'nullable|string|max:255',
            'klaim_sections.*.lokasi' => 'required_with:klaim_sections.*.kapal,klaim_sections.*.voyage|nullable|in:jakarta,batam',
            'klaim_sections.*.voyage' => 'nullable|string|max:255',
            'klaim_sections.*.vendor' => 'nullable|string|max:255',
            'klaim_sections.*.penerima' => 'nullable|string|max:255',
            'klaim_sections.*.keterangan' => 'nullable|string',
            'klaim_sections.*.kontainer' => 'nullable|array',
            'klaim_sections.*.kontainer.*.bl_id' => 'nullable|numeric',
            'klaim_sections.*.kontainer.*.nomor_kontainer' => 'nullable|string|max:255',
            'klaim_sections.*.kontainer.*.size' => 'nullable|string|max:50',
            'klaim_sections.*.kontainer.*.biaya_klaim' => 'nullable|numeric|min:0',
            'klaim_sections.*.kontainer.*.keterangan' => 'nullable|string',
            'klaim_sections.*.subtotal' => 'nullable|numeric|min:0',
            'klaim_sections.*.total_biaya' => 'nullable|numeric|min:0',

            // Labuh tambat sections validation
            'labuh_tambat' => 'nullable|array',
            'labuh_tambat.*.kapal' => 'nullable|string|max:255',
            'labuh_tambat.*.voyage' => 'nullable|string|max:255',
            'labuh_tambat.*.vendor' => 'nullable|string|max:255',
            'labuh_tambat.*.types' => 'nullable|array',
            'labuh_tambat.*.types.*' => function ($attribute, $value, $fail) {
                if ($value !== 'MANUAL' && ! \Illuminate\Support\Facades\DB::table('master_pricelist_labuh_tambat')->where('id', $value)->exists()) {
                    $fail('Tipe labuh tambat yang dipilih tidak valid.');
                }
            },
            'labuh_tambat.*.type_is_lumpsum' => 'nullable|array',
            'labuh_tambat.*.type_tonase' => 'nullable|array',
            'labuh_tambat.*.adjustment' => 'nullable|numeric',
            'labuh_tambat.*.adjustment_reason' => 'nullable|string|max:1000',
            'labuh_tambat.*.sub_total' => 'nullable|numeric|min:0',
            'labuh_tambat.*.pph' => 'nullable|numeric|min:0',
            'labuh_tambat.*.grand_total' => 'nullable|numeric|min:0',
            'labuh_tambat.*.lokasi' => 'nullable|string|max:255',
            'labuh_tambat.*.penerima' => 'nullable|string|max:255',
            'labuh_tambat.*.nomor_rekening' => 'nullable|string|max:100',
            'labuh_tambat.*.bank_id' => 'nullable|exists:banks,id',
            'labuh_tambat.*.nomor_referensi' => 'nullable|string|max:100',
            'labuh_tambat.*.tanggal_invoice_vendor' => 'nullable|date',

            // Biaya Meratus sections validation
            'meratus' => 'nullable|array',
            'meratus.*.kapal' => 'nullable|string|max:255',
            'meratus.*.voyage' => 'nullable|string|max:255',
            'meratus.*.types' => 'nullable|array',
            'meratus.*.manual_names' => 'nullable|array',
            'meratus.*.custom_prices' => 'nullable|array',
            'meratus.*.quantities' => 'nullable|array',
            'meratus.*.nomor_kontainers' => 'nullable|array',
            'meratus.*.bl_ids' => 'nullable|array',
            'meratus.*.lokasi_items' => 'nullable|array',
            'meratus.*.size_items' => 'nullable|array',
            'meratus.*.is_muat' => 'nullable|array',
            'meratus.*.is_bongkar' => 'nullable|array',
            'meratus.*.sub_total' => 'nullable|numeric|min:0',
            'meratus.*.pph' => 'nullable|numeric|min:0',
            'meratus.*.biaya_materai' => 'nullable|numeric',
            'meratus.*.adjustment' => 'nullable|numeric',
            'meratus.*.biaya_admin' => 'nullable|numeric',
            'meratus.*.grand_total' => 'nullable|numeric',
            'meratus.*.nomor_referensi' => 'nullable|string|max:100',
            'meratus.*.penerima' => 'nullable|string|max:255',
            'meratus.*.nomor_rekening' => 'nullable|string|max:100',
            'meratus.*.tanggal_invoice_vendor' => 'nullable|date',
            'meratus.*.keterangan' => 'nullable|string',

            // Biaya Temas sections validation
            'temas' => 'nullable|array',
            'temas.*.kapal' => 'nullable|string|max:255',
            'temas.*.voyage' => 'nullable|string|max:255',
            'temas.*.types' => 'nullable|array',
            'temas.*.manual_names' => 'nullable|array',
            'temas.*.custom_prices' => 'nullable|array',
            'temas.*.quantities' => 'nullable|array',
            'temas.*.nomor_kontainers' => 'nullable|array',
            'temas.*.nomor_bls' => 'nullable|array',
            'temas.*.lokasi_items' => 'nullable|array',
            'temas.*.size_items' => 'nullable|array',
            'temas.*.is_muat' => 'nullable|array',
            'temas.*.is_bongkar' => 'nullable|array',
            'temas.*.per_containers' => 'nullable|array',
            'temas.*.sub_total' => 'nullable|numeric|min:0',
            'temas.*.pph' => 'nullable|numeric|min:0',
            'temas.*.ppn' => 'nullable|numeric|min:0',
            'temas.*.pph_active' => 'nullable',
            'temas.*.pph_reimburse' => 'nullable|boolean',
            'temas.*.ppn_active' => 'nullable',
            'temas.*.biaya_materai' => 'nullable|numeric',
            'temas.*.adjustment' => 'nullable|numeric',
            'temas.*.biaya_admin' => 'nullable|numeric',
            'temas.*.grand_total' => 'nullable|numeric',
            'temas.*.nomor_referensi' => 'nullable|string|max:100',
            'temas.*.penerima' => 'nullable|string|max:255',
            'temas.*.nomor_rekening' => 'nullable|string|max:100',
            'temas.*.tanggal_invoice_vendor' => 'nullable|date',
            'temas.*.keterangan' => 'nullable|string',
            'temas.*.tanggal_dp' => 'nullable|required_if:temas.*.payment_mode,dp|date',
            'temas.*.nama_bank' => 'nullable|required_if:temas.*.payment_mode,dp|string|max:255',
            'temas.*.keterangan_dp' => 'nullable|string|max:5000',

            // Biaya Tanto sections validation
            'tanto' => 'nullable|array',
            'tanto.*.kapal' => 'nullable|string|max:255',
            'tanto.*.voyage' => 'nullable|string|max:255',
            'tanto.*.types' => 'nullable|array',
            'tanto.*.manual_names' => 'nullable|array',
            'tanto.*.custom_prices' => 'nullable|array',
            'tanto.*.quantities' => 'nullable|array',
            'tanto.*.lokasi_items' => 'nullable|array',
            'tanto.*.size_items' => 'nullable|array',
            'tanto.*.is_muat' => 'nullable|array',
            'tanto.*.is_bongkar' => 'nullable|array',
            'tanto.*.sub_total' => 'nullable|numeric|min:0',
            'tanto.*.pph' => 'nullable|numeric|min:0',
            'tanto.*.ppn' => 'nullable|numeric|min:0',
            'tanto.*.pph_active' => 'nullable',
            'tanto.*.ppn_active' => 'nullable',
            'tanto.*.biaya_materai' => 'nullable|numeric',
            'tanto.*.adjustment' => 'nullable|numeric',
            'tanto.*.biaya_admin' => 'nullable|numeric',
            'tanto.*.grand_total' => 'nullable|numeric',
            'tanto.*.nomor_referensi' => 'nullable|string|max:100',
            'tanto.*.penerima' => 'nullable|string|max:255',
            'tanto.*.nomor_rekening' => 'nullable|string|max:100',
            'tanto.*.tanggal_invoice_vendor' => 'nullable|date',
            'tanto.*.keterangan' => 'nullable|string',

            // Perijinan sections
            'perijinan_sections' => 'nullable|array',
            'perijinan_sections.*.mode' => 'nullable|in:perijinan,karantina',
            'perijinan_sections.*.karantina_source_type' => 'nullable|in:surat_jalan,tanda_terima_tanpa_surat_jalan,tanda_terima_lcl',
            'perijinan_sections.*.karantina_source_id' => 'nullable|integer|min:1',
            'perijinan_sections.*.karantina_nominal' => 'nullable|numeric|min:0',
            'perijinan_sections.*.karantina_items' => 'nullable|array',
            'perijinan_sections.*.karantina_items.*.source_type' => 'nullable|in:surat_jalan,tanda_terima_tanpa_surat_jalan,tanda_terima_lcl',
            'perijinan_sections.*.karantina_items.*.source_id' => 'nullable|integer|min:1',
            'perijinan_sections.*.karantina_items.*.nominal' => 'nullable|numeric|min:0',
            'perijinan_sections.*.nama_kapal' => 'nullable|string|max:255',
            'perijinan_sections.*.no_voyage' => 'nullable|string|max:255',
            'perijinan_sections.*.lokasi' => 'nullable|string|max:255',
            'perijinan_sections.*.sub_total' => 'nullable|numeric|min:0',
            'perijinan_sections.*.grand_total' => 'nullable|numeric|min:0',
            'perijinan_sections.*.penerima' => 'nullable|string|max:255',
            'perijinan_sections.*.nomor_rekening' => 'nullable|string|max:255',
            'perijinan_sections.*.bank_id' => 'nullable|exists:banks,id',
            'perijinan_sections.*.tanggal_invoice_vendor' => 'nullable|date',
            'perijinan_sections.*.keterangan' => 'nullable|string',
            'perijinan_sections.*.jumlah_biaya' => 'nullable|numeric|min:0',
            'perijinan_sections.*.items' => 'nullable|array',
            'perijinan_sections.*.items.*.pricelist_perijinan_id' => 'nullable|string',
            'perijinan_sections.*.items.*.nama_perijinan' => 'nullable|string',
            'perijinan_sections.*.items.*.tarif' => 'nullable|numeric|min:0',
            'lokasi' => 'nullable|in:jakarta,batam',
            'barang' => 'nullable|array',
            'barang.*.barang_id' => 'required_with:barang|exists:pricelist_buruh,id',
            'barang.*.jumlah' => 'required_with:barang|numeric|min:0',
            'kapal_sections.*.barang' => 'nullable|array',
            'kapal_sections.*.barang.*.barang_id' => 'nullable|exists:pricelist_buruh,id',
            'kapal_sections.*.barang.*.jumlah' => 'nullable|numeric|min:0',
            'air.*.biaya_agen' => 'nullable|numeric|min:0',
            'tkbm_sections.*.total_sebelum_adjustment' => 'nullable|numeric|min:0',
            'operasional_sections' => 'nullable|array',
            'operasional_sections.*.total_nominal' => 'nullable|numeric|min:0',
            'operasional_sections.*.dp' => 'nullable|numeric|min:0',
            'operasional_sections.*.sisa_pembayaran' => 'nullable|numeric|min:0',
            'thc_sections' => 'nullable|array',
            'thc_sections.*.kapal' => 'nullable|string|max:255',
            'thc_sections.*.voyage' => 'nullable|string|max:255',
            'thc_sections.*.vendor' => 'nullable|string|max:255',
            'thc_sections.*.tanda_terima' => 'nullable|array',
            'thc_sections.*.tanda_terima.*.id' => 'nullable|numeric',
            'thc_sections.*.kontainer' => 'nullable|array',
            'thc_sections.*.kontainer.*.bl_id' => 'nullable|numeric',
            'thc_sections.*.subtotal' => 'nullable|numeric|min:0',
            'thc_sections.*.pph' => 'nullable|numeric|min:0',
            'thc_sections.*.total_biaya' => 'nullable|numeric|min:0',
            'dokumen_sections.*.vendor_id' => 'nullable|exists:pricelist_biaya_dokumen,id',
            'dokumen_sections.*.nomor_bl' => 'nullable',
            'freight_sections.*.biaya_dokumen' => 'nullable|numeric|min:0',
            'storage_sections.*.kontainer.*.hari_massa_1' => 'nullable|numeric|min:0',
            'storage_sections.*.kontainer.*.hari_massa_2' => 'nullable|numeric|min:0',
            'storage_sections.*.kontainer.*.nominal_dp' => 'nullable|numeric|min:0',
            'storage_sections.*.kontainer.*.dpp' => 'nullable|numeric|min:0',
            'storage_sections.*.kontainer.*.sisa_pembayaran' => 'nullable|numeric|min:0',
            'storage_sections.*.payment_mode' => 'nullable|in:lunas,dp,pelunasan_dp',
            'storage_sections.*.dp_storage_id' => 'nullable|exists:biaya_kapal_storages,id',
            'storage_sections.*.nominal_dibayar' => 'nullable|numeric|min:0',
            'storage_sections.*.sisa_pembayaran' => 'nullable|numeric|min:0',
            'perijinan_sections.*.dari_tanggal' => 'nullable|date',
            'perijinan_sections.*.sampai_tanggal' => 'nullable|date',
            'labuh_tambat.*.ppn' => 'nullable|numeric|min:0',
            'labuh_tambat.*.biaya_materai' => 'nullable|numeric|min:0',
            'meratus.*.nomor_bls' => 'nullable|array',
            'meratus.*.per_containers' => 'nullable|array',
            'meratus.*.ppn' => 'nullable|numeric|min:0',
            'meratus.*.pph_active' => 'nullable',
            'meratus.*.pph_reimburse' => 'nullable|boolean',
            'meratus.*.ppn_active' => 'nullable',
            'meratus.*.tanggal_dp' => 'nullable|required_if:meratus.*.payment_mode,dp|date',
            'meratus.*.nama_bank' => 'nullable|required_if:meratus.*.payment_mode,dp|string|max:255',
            'meratus.*.keterangan_dp' => 'nullable|string|max:5000',
            'temas.*.bl_ids' => 'nullable|array',
            'tanto.*.nomor_kontainers' => 'nullable|array',
            'tanto.*.bl_ids' => 'nullable|array',
        ]);

        [$validated, $pelindoDetailsToSave, $isTagihanPelindo] = $this->preparePelindoSections($request, $validated);

        $this->validateOppOptPenumpukanDateRanges($request);

        $validated['perijinan_sections'] = $this->resolvePerijinanKarantinaSections(
            $validated['perijinan_sections'] ?? []
        );

        try {
            DB::beginTransaction();

            $biayaKapal = BiayaKapal::whereKey($biayaKapal->id)->lockForUpdate()->firstOrFail();
            app(\App\Services\TemasPaymentService::class)->assertInvoiceEditable($biayaKapal);
            app(\App\Services\MeratusBillingService::class)->assertInvoiceEditable($biayaKapal);

            app(\App\Services\TemasBillingService::class)->assertCanReplace($biayaKapal);
            app(\App\Services\MeratusBillingService::class)->assertCanReplace($biayaKapal);

            if ($request->hasFile('bukti')) {
                if ($biayaKapal->bukti) {
                    foreach ($biayaKapal->bukti_array as $oldPath) {
                        Storage::disk('public')->delete($oldPath);
                    }
                }

                $paths = [];
                foreach ($request->file('bukti') as $file) {
                    $fileName = time().'_'.uniqid().'_'.$file->getClientOriginalName();
                    $paths[] = $file->storeAs('biaya-kapal', $fileName, 'public');
                }
                $validated['bukti'] = json_encode($paths);
            }

            // Ensure nominal is not null for section-based jenis biaya
            if (! isset($validated['nominal']) || $validated['nominal'] === null || $validated['nominal'] === '') {
                $validated['nominal'] = 0;
            }

            $biayaKapal->update($validated);

            BiayaKapalPelindo::where('biaya_kapal_id', $biayaKapal->id)->delete();
            if ($isTagihanPelindo) {
                foreach ($pelindoDetailsToSave as $detail) {
                    BiayaKapalPelindo::create(['biaya_kapal_id' => $biayaKapal->id] + $detail);
                }
            }

            // AIR UPDATE
            if ($request->has('air')) {
                BiayaKapalAir::where('biaya_kapal_id', $biayaKapal->id)->delete();
                if (! empty($request->air)) {
                    foreach ($request->air as $section) {
                        if (empty($section['kapal']) && empty($section['vendor'])) {
                            continue;
                        }

                        $subTotalRaw = $section['sub_total'] ?? $section['sub_total_value'] ?? 0;
                        $pphRaw = $section['pph'] ?? $section['pph_value'] ?? 0;
                        $grandTotalRaw = $section['grand_total'] ?? $section['grand_total_value'] ?? 0;

                        $subTotal = floatval($subTotalRaw);
                        $pph = floatval($pphRaw);
                        $grandTotal = floatval($grandTotalRaw);

                        $kuantitasRaw = $section['kuantitas'] ?? 0;
                        $hargaRaw = $section['harga'] ?? 0;
                        $jasaAirRaw = $section['jasa_air'] ?? 0;

                        $kuantitas = floatval($kuantitasRaw);
                        $harga = floatval($hargaRaw);
                        $jasaAir = floatval($jasaAirRaw);

                        if (! empty($section['types']) && is_array($section['types'])) {
                            foreach ($section['types'] as $typeIndex => $typeId) {
                                $typeKeterangan = null;
                                $typeHarga = 0;
                                $actualTypeId = null;

                                if ($typeId === 'MANUAL') {
                                    // Manual Input
                                    $typeKeterangan = isset($section['manual_names'][$typeIndex]) ? $section['manual_names'][$typeIndex] : 'Manual Type';

                                    // Clean price input
                                    $manualPriceRaw = isset($section['custom_prices'][$typeIndex]) ? (string) $section['custom_prices'][$typeIndex] : '0';
                                    $typeHarga = floatval($manualPriceRaw);

                                    $actualTypeId = null; // No ID for manual
                                } else {
                                    // Master Data
                                    $typeData = DB::table('master_pricelist_air_tawar')
                                        ->where('id', $typeId)
                                        ->first();

                                    $typeKeterangan = $typeData ? $typeData->keterangan : null;

                                    // Use custom_prices if available to preserve history price, fallback to master
                                    $manualPriceRaw = isset($section['custom_prices'][$typeIndex]) ? (string) $section['custom_prices'][$typeIndex] : (string) ($typeData ? $typeData->harga : 0);
                                    $typeHarga = floatval(str_replace(',', '.', $manualPriceRaw));

                                    $actualTypeId = $typeId;
                                }

                                // Determine if this specific type is lumpsum
                                $isLumpsum = isset($section['type_is_lumpsum'][$typeIndex]) && $section['type_is_lumpsum'][$typeIndex] == '1';

                                $currentKuantitas = 0;
                                if (isset($section['type_tonase'][$typeIndex]) && $section['type_tonase'][$typeIndex] !== '') {
                                    $tonaseRaw = (string) $section['type_tonase'][$typeIndex];
                                    $currentKuantitas = floatval($tonaseRaw);
                                }

                                // Apply Jasa Air ONLY on the first record to avoid double counting
                                $currentJasaAir = ($typeIndex === 0) ? $jasaAir : 0;

                                // Calculate values for this specific type record
                                if ($isLumpsum) {
                                    $waterCost = $typeHarga; // Fixed price, ignore quantity multiplier
                                } else {
                                    $waterCost = $typeHarga * $currentKuantitas;
                                }

                                $currentSubTotal = $waterCost + $currentJasaAir;

                                // PPH Logic for Abqori: only Agency and Jasa Air are taxable
                                $isAbqori = str_contains(strtoupper($section['vendor'] ?? ''), 'ABQORI');
                                $isTypeTaxable = true;
                                if ($isAbqori) {
                                    $taxableTerms = ['AGENCY', 'JASA AIR'];
                                    $isTypeTaxable = false;
                                    foreach ($taxableTerms as $term) {
                                        if (str_contains(strtoupper($typeKeterangan ?? ''), $term)) {
                                            $isTypeTaxable = true;
                                            break;
                                        }
                                    }
                                }

                                $pphActive = isset($section['pph_active']);
                                // If type is taxable, tax the whole subtotal.
                                // Otherwise, if it's the first record, tax only the jasaAir part (Jasa Air Jakarta)
                                $pphBase = $isTypeTaxable ? $currentSubTotal : $currentJasaAir;
                                $currentPph = $pphActive ? round($pphBase * 0.02) : 0;

                                $currentAdjustment = 0;
                                if ($typeIndex === 0 && isset($section['adjustment'])) {
                                    $currentAdjustment = floatval(preg_replace('/[^0-9-]/', '', $section['adjustment']));
                                }

                                $currentGrandTotal = $currentSubTotal - $currentPph + $currentAdjustment;

                                // Create BiayaKapalAir record
                                BiayaKapalAir::create([
                                    'biaya_kapal_id' => $biayaKapal->id,
                                    'kapal' => $section['kapal'] ?? null,
                                    'voyage' => $section['voyage'] ?? null,
                                    'vendor' => $section['vendor'] ?? null,
                                    'lokasi' => $section['lokasi'] ?? null,
                                    'type_id' => $actualTypeId,
                                    'type_keterangan' => $typeKeterangan,
                                    'is_lumpsum' => $isLumpsum,
                                    'kuantitas' => $currentKuantitas,
                                    'harga' => $typeHarga,
                                    'jasa_air' => $currentJasaAir,
                                    'adjustment' => $currentAdjustment,
                                    'sub_total' => $currentSubTotal,
                                    'pph' => $currentPph,
                                    'pph_active' => $pphActive,
                                    'grand_total' => $currentGrandTotal,
                                    'penerima' => $section['penerima'] ?? $request->penerima,
                                    'nomor_rekening' => $section['nomor_rekening'] ?? $request->nomor_rekening,
                                    'bank_id' => $section['bank_id'] ?? $request->bank_id,
                                    'nomor_referensi' => $section['nomor_referensi'] ?? null,
                                    'tanggal_invoice_vendor' => ! empty($section['tanggal_invoice_vendor']) ? $section['tanggal_invoice_vendor'] : null,
                                ]);
                            }
                        }
                    }
                }

                // AUTO-CALCULATE NOMINAL FOR AIR
                $totalGrandTotal = BiayaKapalAir::where('biaya_kapal_id', $biayaKapal->id)->sum('grand_total');
                $biayaKapal->update(['nominal' => $totalGrandTotal]);
            }

            // OPP/OPT UPDATE
            if ($request->has('opp_opt_sections')) {
                \App\Models\BiayaKapalOppOpt::where('biaya_kapal_id', $biayaKapal->id)->delete();
                if (! empty($request->opp_opt_sections)) {
                    foreach ($request->opp_opt_sections as $section) {
                        $kapalName = $section['kapal'] ?? null;
                        $voyageName = $section['voyage'] ?? null;
                        $sectionTotalNominal = is_string($section['total_nominal'] ?? 0) ? (floatval(str_replace(',', '.', str_replace('.', '', (string) $section['total_nominal'])))) : floatval($section['total_nominal'] ?? 0);
                        $sectionDp = is_string($section['dp'] ?? 0) ? (floatval(str_replace(',', '.', str_replace('.', '', (string) $section['dp'])))) : floatval($section['dp'] ?? 0);
                        $sectionSisa = is_string($section['sisa_pembayaran'] ?? 0) ? (floatval(str_replace(',', '.', str_replace('.', '', (string) $section['sisa_pembayaran'])))) : floatval($section['sisa_pembayaran'] ?? 0);

                        $sectionHasData = false;

                        if (isset($section['barang']) && is_array($section['barang'])) {
                            foreach ($section['barang'] as $item) {
                                $manifestIds = $item['manifest_id'] ?? [];
                                if (! is_array($manifestIds)) {
                                    $manifestIds = [$manifestIds];
                                }
                                $manifestIds = array_filter($manifestIds);

                                $jenisUkuran = $item['jenis_ukuran'] ?? null;
                                $tarif = floatval($item['tarif'] ?? 0);

                                $isOpslag = ($section['klasifikasi'] ?? '') === 'opslag';

                                if ($isOpslag) {
                                    $jumlah = floatval($item['jumlah'] ?? 0);
                                } else {
                                    $jumlah = count($manifestIds);
                                }

                                $vendor = $item['vendor'] ?? null;
                                $catatan = $item['catatan'] ?? null;

                                if ((! $isOpslag && empty($manifestIds)) || $tarif <= 0 || $jumlah <= 0) {
                                    continue;
                                }

                                $subtotal = $tarif * $jumlah;

                                $oppOpt = \App\Models\BiayaKapalOppOpt::create([
                                    'biaya_kapal_id' => $biayaKapal->id,
                                    'klasifikasi_biaya_id' => $item['klasifikasi_biaya_id'] ?? null,
                                    'klasifikasi' => $section['klasifikasi'] ?? null,
                                    'pricelist_opp_opt_id' => null, // Not used anymore
                                    'kapal' => $kapalName,
                                    'voyage' => $voyageName,
                                    'vendor' => $vendor,
                                    'jenis_ukuran' => $jenisUkuran,
                                    'catatan' => $catatan,
                                    'tanggal_mulai_penumpukan' => $item['tanggal_mulai_penumpukan'] ?? null,
                                    'tanggal_selesai_penumpukan' => $item['tanggal_selesai_penumpukan'] ?? null,
                                    'massa' => $this->oppOptPenumpukanMassa($item),
                                    'status_kontainer' => $item['status_kontainer'] ?? null,
                                    'jumlah' => $jumlah,
                                    'tarif' => $tarif,
                                    'subtotal' => $subtotal,
                                    'total_nominal' => $sectionTotalNominal,
                                    'dp' => $sectionDp,
                                    'sisa_pembayaran' => $sectionSisa,
                                ]);

                                $oppOpt->manifests()->sync($manifestIds);

                                $sectionHasData = true;
                            }
                        }

                        // Create placeholder if section has vessel info but no items
                        if (! $sectionHasData && ! empty($kapalName) && ! empty($voyageName)) {
                            \App\Models\BiayaKapalOppOpt::create([
                                'biaya_kapal_id' => $biayaKapal->id,
                                'pricelist_opp_opt_id' => null,
                                'kapal' => $kapalName,
                                'voyage' => $voyageName,
                                'jumlah' => 0,
                                'tarif' => 0,
                                'subtotal' => 0,
                                'total_nominal' => $sectionTotalNominal,
                                'dp' => $sectionDp,
                                'sisa_pembayaran' => $sectionSisa,
                            ]);
                        }
                    }
                }

                // AUTO-CALCULATE NOMINAL FOR OPP/OPT
                $totalGrandTotal = \App\Models\BiayaKapalOppOpt::where('biaya_kapal_id', $biayaKapal->id)
                    ->get()
                    ->groupBy(function ($item) {
                        return ($item->kapal ?? '-').'|'.($item->voyage ?? '-');
                    })
                    ->map(function ($group) {
                        return $group->first()->total_nominal ?? 0;
                    })
                    ->sum();
                if ($totalGrandTotal > 0) {
                    $biayaKapal->update(['nominal' => $totalGrandTotal]);
                }
            }

            // TKBM UPDATE
            if ($request->has('tkbm_sections')) {
                BiayaKapalTkbm::where('biaya_kapal_id', $biayaKapal->id)->delete();
                if (! empty($request->tkbm_sections)) {
                    foreach ($request->tkbm_sections as $section) {
                        if (empty($section['kapal']) && empty($section['barang'])) {
                            continue;
                        }

                        if (isset($section['barang']) && is_array($section['barang'])) {
                            foreach ($section['barang'] as $item) {
                                $barangId = is_string($item['barang_id'] ?? null) ? trim($item['barang_id']) : ($item['barang_id'] ?? null);
                                $jumlah = floatval($item['jumlah'] ?? 0);
                                if (empty($barangId) || $jumlah <= 0) {
                                    continue;
                                }

                                $barang = PricelistTkbm::find($barangId);
                                if (! $barang) {
                                    continue;
                                }

                                BiayaKapalTkbm::create([
                                    'biaya_kapal_id' => $biayaKapal->id,
                                    'pricelist_tkbm_id' => $barang->id,
                                    'kapal' => $section['kapal'] ?? null,
                                    'voyage' => $section['voyage'] ?? null,
                                    'no_referensi' => $section['no_referensi'] ?? null,
                                    'tanggal_invoice_vendor' => ! empty($section['tanggal_invoice_vendor']) ? $section['tanggal_invoice_vendor'] : null,
                                    'jumlah' => $jumlah,
                                    'tarif' => $barang->tarif,
                                    'subtotal' => $barang->tarif * $jumlah,
                                    'total_nominal' => is_string($section['total_nominal'] ?? 0) ? (floatval(str_replace(',', '.', str_replace('.', '', (string) $section['total_nominal'])))) : floatval($section['total_nominal'] ?? 0),
                                    'pph' => is_string($section['pph'] ?? 0) ? (floatval(str_replace(',', '.', str_replace('.', '', (string) $section['pph'])))) : floatval($section['pph'] ?? 0),
                                    'adjustment' => (float) ($section['adjustment'] ?? 0),
                                    'grand_total' => is_string($section['grand_total'] ?? 0) ? (floatval(str_replace(',', '.', str_replace('.', '', (string) $section['grand_total'])))) : floatval($section['grand_total'] ?? 0),
                                ]);
                            }
                        }
                    }
                }

                // AUTO-CALCULATE NOMINAL FOR TKBM
                $totalGrandTotal = BiayaKapalTkbm::where('biaya_kapal_id', $biayaKapal->id)
                    ->get()
                    ->groupBy(function ($item) {
                        return ($item->kapal ?? '-').'|'.($item->voyage ?? '-').'|'.($item->no_referensi ?? '-').'|'.($item->tanggal_invoice_vendor ?? '-');
                    })
                    ->map(function ($group) {
                        return $group->first()->grand_total ?? 0;
                    })
                    ->sum();
                $biayaKapal->update(['nominal' => $totalGrandTotal]);
            }

            // OPERASIONAL UPDATE
            if ($request->has('operasional_sections')) {
                BiayaKapalOperasional::where('biaya_kapal_id', $biayaKapal->id)->delete();
                if (! empty($request->operasional_sections)) {
                    foreach ($request->operasional_sections as $section) {
                        BiayaKapalOperasional::create([
                            'biaya_kapal_id' => $biayaKapal->id,
                            'kapal' => $section['kapal'] ?? null,
                            'voyage' => $section['voyage'] ?? null,
                            'nominal' => floatval($section['nominal'] ?? 0),
                            'total_nominal' => 0,
                            'dp' => 0,
                            'sisa_pembayaran' => 0,
                            'bank' => $section['bank'] ?? null,
                            'nomor_rekening' => $section['nomor_rekening'] ?? null,
                            'catatan' => $section['catatan'] ?? null,
                        ]);
                    }
                }
                $biayaKapal->update(['nominal' => BiayaKapalOperasional::where('biaya_kapal_id', $biayaKapal->id)->sum('nominal')]);
            }

            // STUFFING UPDATE
            if ($request->has('stuffing_sections')) {
                BiayaKapalStuffing::where('biaya_kapal_id', $biayaKapal->id)->delete();
                if (! empty($request->stuffing_sections)) {
                    foreach ($request->stuffing_sections as $section) {
                        if (empty($section['kapal']) && empty($section['voyage'])) {
                            continue;
                        }

                        $ttIds = [];
                        if (isset($section['tanda_terima']) && is_array($section['tanda_terima'])) {
                            foreach ($section['tanda_terima'] as $tt) {
                                if (! empty($tt['id'])) {
                                    $ttIds[] = [
                                        'id' => (int) $tt['id'],
                                        'type' => $tt['type'] ?? 'tanda_terima',
                                    ];
                                }
                            }
                        }

                        BiayaKapalStuffing::create([
                            'biaya_kapal_id' => $biayaKapal->id,
                            'kapal' => $section['kapal'] ?? null,
                            'voyage' => $section['voyage'] ?? null,
                            'tanda_terima_ids' => $ttIds,
                            'subtotal' => $section['subtotal'] ?? 0,
                            'pph' => $section['pph'] ?? 0,
                            'total_biaya' => $section['total_biaya'] ?? 0,
                        ]);
                    }
                }
                // Auto-calculate nominal for stuffing from section totals
                $totalStuffing = BiayaKapalStuffing::where('biaya_kapal_id', $biayaKapal->id)->sum('total_biaya');
                $biayaKapal->update(['nominal' => $totalStuffing]);
            }

            // TRUCKING UPDATE
            if ($request->has('trucking_sections')) {
                $doorMovementMarker = '[BiayaKapalTruckingDooring:'.$biayaKapal->id.']';
                \App\Models\HistoryKontainer::where('keterangan', 'like', '%'.$doorMovementMarker.'%')
                    ->get()
                    ->each(fn ($history) => $history->delete());
                BiayaKapalTrucking::where('biaya_kapal_id', $biayaKapal->id)->delete();
                if (! empty($request->trucking_sections)) {
                    $truckingPphAllocations = $this->calculateTruckingPphAllocations($request->trucking_sections);
                    foreach ($request->trucking_sections as $sectionIndex => $section) {
                        if (empty($section['kapal']) && empty($section['nama_vendor'])) {
                            continue;
                        }
                        $containerTotals = $this->calculateTruckingContainerTotals($section);
                        $subtotal = (float) ($section['subtotal'] ?? 0);
                        $adjustment = (float) ($section['adjustment'] ?? 0);
                        $adjustedSubtotal = $subtotal + $adjustment;
                        $pphPercent = $truckingPphAllocations[$sectionIndex]['percent'] ?? (float) ($section['pph_percent'] ?? 2);
                        $pph = $truckingPphAllocations[$sectionIndex]['pph'] ?? round($adjustedSubtotal * $pphPercent / 100);

                        BiayaKapalTrucking::create([
                            'biaya_kapal_id' => $biayaKapal->id,
                            'kapal' => $section['kapal'] ?? null,
                            'voyage' => $section['voyage'] ?? null,
                            'nama_vendor' => $section['nama_vendor'] ?? null,
                            'no_bl' => $section['no_bl'] ?? [],
                            'container_adjustments' => $containerTotals['adjustments'],
                            'container_dooring_dates' => $section['container_dooring_dates'] ?? [],
                            'total_biaya_20ft' => $containerTotals['20ft'],
                            'total_biaya_40ft' => $containerTotals['40ft'],
                            'subtotal' => $subtotal,
                            'pph' => $pph,
                            'pph_percent' => $pphPercent,
                            'adjustment' => $adjustment,
                            'notes_adjustment' => $section['notes_adjustment'] ?? null,
                            'total_biaya' => $adjustedSubtotal - $pph,
                        ]);
                        $this->recordTruckingDooringMovements($biayaKapal, $section);
                    }
                }
                // Auto-calculate nominal for trucking from section totals
                $totalTrucking = BiayaKapalTrucking::where('biaya_kapal_id', $biayaKapal->id)->sum('total_biaya');
                $biayaKapal->update(['nominal' => $totalTrucking]);
            }

            // BIAYA BURUH BONGKAR: Update buruh bongkar details
            if ($request->jenis_biaya === 'KB054' && $request->has('buruh_bongkar_pengirim')) {
                // Delete existing
                $existing = \App\Models\BiayaKapalBuruhBongkar::where('biaya_kapal_id', $biayaKapal->id)->first();
                if ($existing) {
                    $existing->delete();
                }

                $buruhBongkar = \App\Models\BiayaKapalBuruhBongkar::create([
                    'biaya_kapal_id' => $biayaKapal->id,
                    'nama_pengirim' => $request->buruh_bongkar_pengirim,
                    'start_date' => $request->buruh_bongkar_start_date,
                    'end_date' => $request->buruh_bongkar_end_date,
                ]);

                if ($request->has('buruh_bongkar_manifest_ids') && is_array($request->buruh_bongkar_manifest_ids)) {
                    foreach ($request->buruh_bongkar_manifest_ids as $manifestId) {
                        \App\Models\BiayaKapalBuruhBongkarDetail::create([
                            'biaya_kapal_buruh_bongkar_id' => $buruhBongkar->id,
                            'manifest_id' => $manifestId,
                        ]);
                    }
                }
            }

            // THC UPDATE (NEW)
            if ($request->has('thc_sections')) {
                \App\Models\BiayaKapalThc::where('biaya_kapal_id', $biayaKapal->id)->delete();
                $totalThc = 0;
                if (! empty($request->thc_sections)) {
                    foreach ($request->thc_sections as $section) {
                        if (empty($section['kapal']) && empty($section['voyage'])) {
                            continue;
                        }

                        $kontainerIds = [];
                        if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                            foreach ($section['kontainer'] as $k) {
                                if (! empty($k['bl_id'])) {
                                    $kontainerIds[] = [
                                        'bl_id' => $k['bl_id'],
                                        'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                        'size' => $k['size'] ?? null,
                                    ];
                                }
                            }
                        }

                        $cleanSubtotal = str_replace(',', '.', str_replace('.', '', $section['subtotal'] ?? '0'));
                        $cleanDokMuat = str_replace(',', '.', str_replace('.', '', $section['biaya_dokumen_muat'] ?? '0'));
                        $cleanDokBongkar = str_replace(',', '.', str_replace('.', '', $section['biaya_dokumen_bongkar'] ?? '0'));
                        $cleanMaterai = str_replace(',', '.', str_replace('.', '', $section['biaya_materai'] ?? '0'));
                        $cleanPph = str_replace(',', '.', str_replace('.', '', $section['pph'] ?? '0'));
                        // Total selalu dihitung ulang dari nominal - PPH agar nilai
                        // tersimpan tidak bergantung pada angka dari browser.
                        $cleanTotal = (float) $cleanNominal - (float) $cleanPph;

                        \App\Models\BiayaKapalThc::create([
                            'biaya_kapal_id' => $biayaKapal->id,
                            'kapal' => $section['kapal'] ?? null,
                            'voyage' => $section['voyage'] ?? null,
                            'vendor' => $section['vendor'] ?? null,
                            'kontainer_ids' => $kontainerIds,
                            'subtotal' => $cleanSubtotal,
                            'biaya_dokumen_muat' => $cleanDokMuat,
                            'biaya_dokumen_bongkar' => $cleanDokBongkar,
                            'biaya_materai' => $cleanMaterai,
                            'pph' => $cleanPph,
                            'total_biaya' => $cleanTotal,
                        ]);
                        $totalThc += floatval($cleanTotal);
                    }
                }

                if ($totalThc > 0) {
                    $biayaKapal->update(['nominal' => $totalThc]);
                }
            }

            // DOKUMEN UPDATE
            if ($request->has('dokumen_sections')) {
                $biayaKapal->dokumens()->delete();
                if (! empty($validated['dokumen_sections'])) {
                    $this->saveDokumenSections($biayaKapal, $validated['dokumen_sections']);
                }
            }

            // FREIGHT UPDATE
            if ($request->has('freight_sections')) {
                \App\Models\BiayaKapalFreight::where('biaya_kapal_id', $biayaKapal->id)->delete();
                $totalFreight = 0;
                if (! empty($request->freight_sections)) {
                    foreach ($request->freight_sections as $section) {
                        if (empty($section['kapal']) && empty($section['voyage'])) {
                            continue;
                        }

                        $kontainerIds = [];
                        if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                            foreach ($section['kontainer'] as $k) {
                                if (! empty($k['bl_id'])) {
                                    $kontainerIds[] = [
                                        'bl_id' => $k['bl_id'],
                                        'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                        'size' => $k['size'] ?? null,
                                    ];
                                }
                            }
                        }

                        $cleanSubtotal = str_replace(',', '.', str_replace('.', '', $section['subtotal'] ?? '0'));
                        $cleanMaterai = str_replace(',', '.', str_replace('.', '', $section['biaya_materai'] ?? '0'));
                        $cleanPph = str_replace(',', '.', str_replace('.', '', $section['pph'] ?? '0'));
                        $cleanTotal = str_replace(',', '.', str_replace('.', '', $section['total_biaya'] ?? '0'));

                        \App\Models\BiayaKapalFreight::create([
                            'biaya_kapal_id' => $biayaKapal->id,
                            'kapal' => $section['kapal'] ?? null,
                            'voyage' => $section['voyage'] ?? null,
                            'vendor' => $section['vendor'] ?? null,
                            'kontainer_ids' => $kontainerIds,
                            'subtotal' => $cleanSubtotal,
                            'biaya_meterai' => $cleanMaterai,
                            'pph' => $cleanPph,
                            'total_biaya' => $cleanTotal,
                        ]);
                        $totalFreight += floatval($cleanTotal);
                    }
                }

                if ($totalFreight > 0) {
                    $biayaKapal->update(['nominal' => $totalFreight]);
                }
            }

            // LOLO UPDATE
            if ($request->has('lolo_sections')) {
                \App\Models\BiayaKapalLolo::where('biaya_kapal_id', $biayaKapal->id)->delete();
                $totalLolo = 0;
                if (! empty($request->lolo_sections)) {
                    foreach ($request->lolo_sections as $section) {
                        if (empty($section['kapal']) && empty($section['voyage'])) {
                            continue;
                        }

                        $kontainerIds = [];
                        if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                            foreach ($section['kontainer'] as $k) {
                                if (! empty($k['bl_id'])) {
                                    $kontainerIds[] = [
                                        'bl_id' => $k['bl_id'],
                                        'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                        'size' => $k['size'] ?? null,
                                    ];
                                }
                            }
                        }

                        $cleanSubtotal = str_replace(',', '.', str_replace('.', '', $section['subtotal'] ?? '0'));
                        $cleanMaterai = str_replace(',', '.', str_replace('.', '', $section['biaya_materai'] ?? '0'));
                        $cleanPpn = str_replace(',', '.', str_replace('.', '', $section['ppn'] ?? '0'));
                        $cleanPph = str_replace(',', '.', str_replace('.', '', $section['pph'] ?? '0'));
                        $cleanAdj = str_replace(',', '.', str_replace('.', '', $section['adjustment'] ?? '0'));
                        $cleanTotal = str_replace(',', '.', str_replace('.', '', $section['total_biaya'] ?? '0'));

                        \App\Models\BiayaKapalLolo::create([
                            'biaya_kapal_id' => $biayaKapal->id,
                            'kapal' => $section['kapal'] ?? null,
                            'voyage' => $section['voyage'] ?? null,
                            'lokasi' => $section['lokasi'] ?? null,
                            'vendor' => $section['vendor'] ?? null,
                            'kontainer_ids' => $kontainerIds,
                            'subtotal' => $cleanSubtotal,
                            'biaya_materai' => $cleanMaterai,
                            'ppn' => $cleanPpn,
                            'pph' => $cleanPph,
                            'adjustment' => $cleanAdj,
                            'notes_adjustment' => $section['notes_adjustment'] ?? null,
                            'total_biaya' => $cleanTotal,
                        ]);
                        $totalLolo += floatval($cleanTotal);
                    }
                }

                if ($totalLolo > 0) {
                    $biayaKapal->update(['nominal' => $totalLolo]);
                }
            }

            // STORAGE UPDATE
            if ($request->has('storage_sections')) {
                \App\Models\BiayaKapalStorage::where('biaya_kapal_id', $biayaKapal->id)->delete();
                $totalStorage = 0;
                if (! empty($request->storage_sections)) {
                    foreach ($request->storage_sections as $section) {
                        if (empty($section['kapal']) && empty($section['voyage'])) {
                            continue;
                        }

                        $kontainerIds = [];
                        if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                            foreach ($section['kontainer'] as $k) {
                                if (! empty($k['bl_id'])) {
                                    $kontainerIds[] = [
                                        'bl_id' => $k['bl_id'],
                                        'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                        'size' => $k['size'] ?? null,
                                        'hari_massa_1' => $k['hari_massa_1'] ?? 0,
                                        'hari_massa_2' => $k['hari_massa_2'] ?? 0,
                                    ];
                                }
                            }
                        }

                        $cleanSubtotal = str_replace(',', '.', str_replace('.', '', $section['subtotal'] ?? '0'));
                        $cleanMaterai = str_replace(',', '.', str_replace('.', '', $section['biaya_materai'] ?? '0'));
                        $cleanPpn = str_replace(',', '.', str_replace('.', '', $section['ppn'] ?? '0'));
                        $cleanPph = str_replace(',', '.', str_replace('.', '', $section['pph'] ?? '0'));
                        $cleanAdj = str_replace(',', '.', str_replace('.', '', $section['adjustment'] ?? '0'));
                        $cleanTotal = str_replace(',', '.', str_replace('.', '', $section['total_biaya'] ?? '0'));

                        \App\Models\BiayaKapalStorage::create([
                            'biaya_kapal_id' => $biayaKapal->id,
                            'kapal' => $section['kapal'] ?? null,
                            'voyage' => $section['voyage'] ?? null,
                            'lokasi' => $section['lokasi'] ?? null,
                            'vendor' => $section['vendor'] ?? null,
                            'kontainer_ids' => $kontainerIds,
                            'subtotal' => $cleanSubtotal,
                            'biaya_materai' => $cleanMaterai,
                            'ppn' => $cleanPpn,
                            'pph' => $cleanPph,
                            'adjustment' => $cleanAdj,
                            'notes_adjustment' => $section['notes_adjustment'] ?? null,
                            'total_biaya' => $cleanTotal,
                        ]);
                        $totalStorage += floatval($cleanTotal);
                    }
                }

                if ($totalStorage > 0) {
                    $biayaKapal->update(['nominal' => $totalStorage]);
                }
            }            // NOTA RETUR UPDATE
            if ($request->has('nota_retur_sections')) {
                \App\Models\BiayaKapalNotaRetur::where('biaya_kapal_id', $biayaKapal->id)->delete();
                $totalNotaRetur = 0;
                if (! empty($request->nota_retur_sections)) {
                    foreach ($request->nota_retur_sections as $section) {
                        if (empty($section['no_invoice'])) {
                            continue;
                        }

                        $kontainerIds = [];
                        if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                            foreach ($section['kontainer'] as $k) {
                                if (! empty($k['bl_id'])) {
                                    $kontainerIds[] = [
                                        'bl_id' => $k['bl_id'],
                                        'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                        'size' => $k['size'] ?? null,
                                        'hari' => isset($k['hari']) ? $this->cleanDecimal($k['hari']) : 1.0,
                                    ];
                                }
                            }
                        }

                        $cleanSubtotal = $this->cleanDecimal($section['subtotal'] ?? '0');
                        $cleanMaterai = $this->cleanDecimal($section['biaya_materai'] ?? '0');
                        $cleanPpn = $this->cleanDecimal($section['ppn'] ?? '0');
                        $cleanPph = $this->cleanDecimal($section['pph'] ?? '0');
                        $cleanAdj = $this->cleanDecimal($section['adjustment'] ?? '0');
                        $cleanTotal = $this->cleanDecimal($section['total_biaya'] ?? '0');

                        \App\Models\BiayaKapalNotaRetur::create([
                            'biaya_kapal_id' => $biayaKapal->id,
                            'no_invoice' => $section['no_invoice'] ?? null,
                            'kapal' => $section['kapal'] ?? null,
                            'voyage' => $section['voyage'] ?? null,
                            'lokasi' => ! empty($section['lokasi_manual']) ? $section['lokasi_manual'] : ($section['lokasi'] ?? null),
                            'vendor' => $section['vendor'] ?? null,
                            'penerima' => $section['penerima'] ?? null,
                            'rekening' => $section['rekening'] ?? null,
                            'kontainer_ids' => $kontainerIds,
                            'subtotal' => $cleanSubtotal,
                            'biaya_materai' => $cleanMaterai,
                            'ppn' => $cleanPpn,
                            'pph' => $cleanPph,
                            'adjustment' => $cleanAdj,
                            'notes_adjustment' => $section['notes_adjustment'] ?? null,
                            'total_biaya' => $cleanTotal,
                        ]);
                        $totalNotaRetur += floatval($cleanTotal);
                    }
                }

                if ($totalNotaRetur > 0) {
                    $biayaKapal->update(['nominal' => $totalNotaRetur]);
                }
            }

            // KLAIM UPDATE
            if ($request->has('klaim_sections')) {
                \App\Models\BiayaKapalKlaim::where('biaya_kapal_id', $biayaKapal->id)->delete();
                $totalKlaim = 0;
                if (! empty($request->klaim_sections)) {
                    foreach ($request->klaim_sections as $section) {
                        if (empty($section['kapal']) && empty($section['voyage']) && empty($section['kontainer'])) {
                            continue;
                        }

                        $kontainerIds = [];
                        if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                            foreach ($section['kontainer'] as $k) {
                                if (! empty($k['bl_id'])) {
                                    $kontainerIds[] = [
                                        'bl_id' => $k['bl_id'],
                                        'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                        'size' => $k['size'] ?? null,
                                        'biaya_klaim' => (float) str_replace(['.', ','], ['', '.'], $k['biaya_klaim'] ?? '0'),
                                        'keterangan' => $k['keterangan'] ?? null,
                                    ];
                                }
                            }
                        }

                        $cleanSubtotal = (float) str_replace(['.', ','], ['', '.'], $section['subtotal'] ?? '0');
                        $cleanTotal = (float) str_replace(['.', ','], ['', '.'], $section['total_biaya'] ?? '0');

                        $klaimPenerima = $request->input('klaim_penerima')
                            ?: ($section['penerima'] ?? ($validated['penerima'] ?? null));

                        \App\Models\BiayaKapalKlaim::create([
                            'biaya_kapal_id' => $biayaKapal->id,
                            'kapal' => $section['kapal'] ?? null,
                            'lokasi' => $section['lokasi'] ?? null,
                            'voyage' => $section['voyage'] ?? null,
                            'vendor' => $section['vendor'] ?? null,
                            'penerima' => $klaimPenerima,
                            'kontainer_ids' => $kontainerIds,
                            'subtotal' => $cleanSubtotal,
                            'total_biaya' => $cleanTotal,
                            'keterangan' => $section['keterangan'] ?? null,
                        ]);
                        $totalKlaim += floatval($cleanTotal);
                    }
                }

                $updatePayload = [];
                if ($totalKlaim > 0) {
                    $updatePayload['nominal'] = $totalKlaim;
                }
                $finalPenerima = $request->input('klaim_penerima')
                    ?: ($biayaKapal->penerima ?: collect($request->klaim_sections)->pluck('penerima')->filter()->first());
                if ($finalPenerima) {
                    $updatePayload['penerima'] = $finalPenerima;
                }
                if ($request->filled('klaim_nomor_rekening')) {
                    $updatePayload['nomor_rekening'] = $request->input('klaim_nomor_rekening');
                }
                if ($request->filled('klaim_bank_id')) {
                    $updatePayload['bank_id'] = $request->input('klaim_bank_id');
                }
                if (! empty($updatePayload)) {
                    $biayaKapal->update($updatePayload);
                }
            }

            // LABUH TAMBAT UPDATE
            if ($request->has('labuh_tambat')) {
                BiayaKapalLabuhTambat::where('biaya_kapal_id', $biayaKapal->id)->delete();
                if (! empty($request->labuh_tambat)) {
                    foreach ($request->labuh_tambat as $section) {
                        if (empty($section['kapal']) && empty($section['vendor'])) {
                            continue;
                        }

                        if (isset($section['types']) && is_array($section['types'])) {
                            foreach ($section['types'] as $typeIndex => $typeId) {
                                $typeKeterangan = '';
                                $isLumpsum = isset($section['type_is_lumpsum'][$typeIndex]) && $section['type_is_lumpsum'][$typeIndex] == '1';

                                $kuantitasRaw = $section['type_tonase'][$typeIndex] ?? '0';
                                $kuantitas = floatval(str_replace(',', '.', (string) $kuantitasRaw));

                                $hargaRaw = $section['custom_prices'][$typeIndex] ?? '0';
                                $harga = floatval(str_replace(',', '.', (string) $hargaRaw));

                                if ($typeId === 'MANUAL') {
                                    $typeKeterangan = $section['manual_names'][$typeIndex] ?? 'MANUAL';
                                } else {
                                    $masterType = \App\Models\MasterPricelistLabuhTambat::find($typeId);
                                    $typeKeterangan = $masterType ? $masterType->keterangan : 'N/A';
                                }

                                $subTotal = $isLumpsum ? $harga : ($harga * $kuantitas);

                                // Identification of Fuel Surcharge for PPN
                                $ppn = 0;
                                if (str_contains(strtolower($typeKeterangan), 'fuel surcharge')) {
                                    $ppn = round($subTotal * 0.11);
                                }

                                $biayaMaterai = $typeIndex === 0 ? ($section['biaya_materai'] ?? 0) : 0;
                                $voyageAdjustment = $typeIndex === array_key_first($section['types']) ? (float) ($section['adjustment'] ?? 0) : 0;
                                $grandTotal = $subTotal + $ppn + $biayaMaterai + $voyageAdjustment;

                                BiayaKapalLabuhTambat::create([
                                    'biaya_kapal_id' => $biayaKapal->id,
                                    'kapal' => $section['kapal'] ?? null,
                                    'voyage' => $section['voyage'] ?? null,
                                    'vendor' => $section['vendor'] ?? null,
                                    'lokasi' => $section['lokasi'] ?? null,
                                    'type_id' => $typeId === 'MANUAL' ? null : $typeId,
                                    'type_keterangan' => $typeKeterangan,
                                    'is_lumpsum' => $isLumpsum,
                                    'kuantitas' => $kuantitas,
                                    'harga' => $harga,
                                    'sub_total' => $subTotal,
                                    'ppn' => $ppn,
                                    'biaya_materai' => $biayaMaterai,
                                    'adjustment' => $voyageAdjustment,
                                    'adjustment_reason' => $typeIndex === array_key_first($section['types']) ? ($section['adjustment_reason'] ?? null) : null,
                                    'grand_total' => $grandTotal,
                                    'penerima' => $section['penerima'] ?? null,
                                    'nomor_rekening' => $section['nomor_rekening'] ?? null,
                                    'bank_id' => $section['bank_id'] ?? null,
                                    'nomor_referensi' => $section['nomor_referensi'] ?? null,
                                    'tanggal_invoice_vendor' => ! empty($section['tanggal_invoice_vendor']) ? $section['tanggal_invoice_vendor'] : null,
                                ]);
                            }
                        }
                    }
                }

                // Update nominal from total labuh tambat
                $totalLabuh = BiayaKapalLabuhTambat::where('biaya_kapal_id', $biayaKapal->id)->sum('grand_total');

                // Handle adjustment
                $adjustment = 0;
                if ($request->has('labuh_tambat_adjustment')) {
                    $adjustmentRaw = $request->input('labuh_tambat_adjustment', 0);
                    $adjustment = floatval(str_replace(['.', ','], ['', '.'], (string) $adjustmentRaw));
                }

                $biayaKapal->update([
                    'nominal' => $totalLabuh + $adjustment,
                    'adjustment' => $adjustment,
                ]);
            }

            if ($request->has('meratus')) {
                app(\App\Services\MeratusBillingService::class)->replace($biayaKapal, $request->meratus ?? []);
            }

            if ($request->has('temas')) {
                app(\App\Services\TemasBillingService::class)->replace($biayaKapal, $request->temas);
            }

            // TANTO UPDATE
            if ($request->has('tanto')) {
                BiayaKapalTanto::where('biaya_kapal_id', $biayaKapal->id)->delete();
                if (! empty($request->tanto)) {
                    foreach ($request->tanto as $sectionIndex => $section) {
                        if (empty($section['kapal']) && empty($section['voyage'])) {
                            continue;
                        }

                        if (isset($section['types']) && is_array($section['types'])) {
                            foreach ($section['types'] as $typeIndex => $typeId) {
                                $jenisBiaya = '';
                                $price = floatval($section['custom_prices'][$typeIndex] ?? 0);
                                $qty = floatval($section['quantities'][$typeIndex] ?? 0);
                                $nomorKontainer = $section['nomor_kontainers'][$typeIndex] ?? null;
                                $blId = isset($section['bl_ids'][$typeIndex]) && $section['bl_ids'][$typeIndex] !== '' ? intval($section['bl_ids'][$typeIndex]) : null;
                                $lokasiItem = $section['lokasi_items'][$typeIndex] ?? null;
                                $sizeItem = $section['size_items'][$typeIndex] ?? null;
                                $isMuat = isset($section['is_muat'][$typeIndex]) && $section['is_muat'][$typeIndex] == '1';
                                $isBongkar = isset($section['is_bongkar'][$typeIndex]) && $section['is_bongkar'][$typeIndex] == '1';

                                $pricelistId = null;
                                if ($typeId === 'MANUAL') {
                                    $jenisBiaya = $section['manual_names'][$typeIndex] ?? 'MANUAL';
                                } else {
                                    $masterType = \App\Models\PricelistTanto::find($typeId);
                                    $jenisBiaya = $masterType ? $masterType->jenis_biaya : 'N/A';
                                    $pricelistId = $typeId;
                                }

                                $subTotal = $price * $qty;

                                // Extract section-level values (only for the first item)
                                $pph = 0;
                                $ppn = 0;
                                $pphActive = false;
                                $ppnActive = false;
                                $biayaMaterai = 0;
                                $adjustment = 0;

                                if ($typeIndex == 0) {
                                    $pphRaw = $section['pph'] ?? 0;
                                    $pph = floatval($pphRaw);

                                    $ppnRaw = $section['ppn'] ?? 0;
                                    $ppn = floatval($ppnRaw);

                                    $pphActive = isset($section['pph_active']);
                                    $ppnActive = isset($section['ppn_active']);

                                    $biayaMateraiRaw = $section['biaya_materai'] ?? 0;
                                    $biayaMaterai = floatval($biayaMateraiRaw);

                                    $adjustmentRaw = $section['adjustment'] ?? 0;
                                    $adjustment = floatval($adjustmentRaw);

                                    $biayaAdminRaw = $section['biaya_admin'] ?? 0;
                                    $biayaAdmin = floatval($biayaAdminRaw);
                                }

                                $pphForCalc = $pphActive ? $pph : 0;
                                $ppnForCalc = $ppnActive ? $ppn : 0;

                                $grandTotal = $subTotal + $ppnForCalc - $pphForCalc + ($typeIndex == 0 ? $biayaMaterai + $adjustment + $biayaAdmin : 0);

                                BiayaKapalTanto::create([
                                    'biaya_kapal_id' => $biayaKapal->id,
                                    'kapal' => $section['kapal'] ?? null,
                                    'voyage' => $section['voyage'] ?? null,
                                    'nomor_kontainer' => $nomorKontainer,
                                    'bl_id' => $blId,
                                    'pricelist_tanto_id' => $pricelistId,
                                    'jenis_biaya' => $jenisBiaya,
                                    'lokasi' => $lokasiItem,
                                    'size' => $sizeItem,
                                    'is_muat' => $isMuat,
                                    'is_bongkar' => $isBongkar,
                                    'harga' => $price,
                                    'kuantitas' => $qty,
                                    'sub_total' => $subTotal,
                                    'pph' => $pph,
                                    'ppn' => $ppn,
                                    'pph_active' => $pphActive,
                                    'ppn_active' => $ppnActive,
                                    'biaya_materai' => $typeIndex == 0 ? $biayaMaterai : 0,
                                    'adjustment' => $typeIndex == 0 ? $adjustment : 0,
                                    'biaya_admin' => $typeIndex == 0 ? $biayaAdmin : 0,
                                    'grand_total' => $grandTotal,
                                    'penerima' => $section['penerima'] ?? null,
                                    'nomor_rekening' => $section['nomor_rekening'] ?? null,
                                    'nomor_referensi' => $section['nomor_referensi'] ?? null,
                                    'tanggal_invoice_vendor' => ! empty($section['tanggal_invoice_vendor']) ? $section['tanggal_invoice_vendor'] : null,
                                    'keterangan' => $section['keterangan'] ?? null,
                                ]);
                            }
                        }
                    }
                }

                // Auto-calculate nominal for Tanto from section totals
                $totalTanto = BiayaKapalTanto::where('biaya_kapal_id', $biayaKapal->id)->sum('grand_total');
                $biayaKapal->update(['nominal' => $totalTanto]);
            }

            // UMUM UPDATE
            if ($request->has('umum_sections')) {
                \App\Models\BiayaKapalUmum::where('biaya_kapal_id', $biayaKapal->id)->delete();
                $totalUmum = 0;
                if (! empty($request->umum_sections)) {
                    foreach ($request->umum_sections as $section) {
                        if (empty($section['nominal']) && empty($section['keterangan']) && empty($section['nama_vendor'])) {
                            continue;
                        }

                        $nominalRaw = $section['nominal'] ?? 0;
                        $nominal = floatval(str_replace(',', '.', str_replace('.', '', (string) $nominalRaw)));

                        $pphRaw = $section['pph'] ?? 0;
                        $pph = floatval(str_replace(',', '.', str_replace('.', '', (string) $pphRaw)));

                        \App\Models\BiayaKapalUmum::create([
                            'biaya_kapal_id' => $biayaKapal->id,
                            'kapal' => $section['kapal'] ?? null,
                            'voyage' => $section['voyage'] ?? null,
                            'nama_vendor' => $section['nama_vendor'] ?? null,
                            'penerima' => $section['penerima'] ?? null,
                            'nomor_rekening' => $section['nomor_rekening'] ?? null,
                            'bank_id' => $section['bank_id'] ?? null,
                            'keterangan' => $section['keterangan'] ?? null,
                            'nominal' => $nominal,
                            'pph' => $pph,
                        ]);
                        $totalUmum += ($nominal - $pph);
                    }
                }
                if ($totalUmum > 0 || (isset($jenisBiayaName) && stripos($jenisBiayaName, 'umum') !== false)) {
                    $biayaKapal->update(['nominal' => $totalUmum]);
                }
            }

            // PERLENGKAPAN UPDATE
            if ($request->has('perlengkapan_sections')) {
                BiayaKapalPerlengkapan::where('biaya_kapal_id', $biayaKapal->id)->delete();
                $totalPerlengkapan = 0;

                if (! empty($request->perlengkapan_sections)) {
                    foreach ($request->perlengkapan_sections as $section) {
                        if (empty($section['nama_kapal']) && empty($section['jumlah_biaya'])) {
                            continue;
                        }

                        $jumlah = floatval(
                            str_replace(',', '.', str_replace('.', '', (string) ($section['jumlah_biaya'] ?? '0')))
                        );

                        BiayaKapalPerlengkapan::create([
                            'biaya_kapal_id' => $biayaKapal->id,
                            'nama_kapal' => $section['nama_kapal'] ?? null,
                            'no_voyage' => $section['no_voyage'] ?? null,
                            'tanggal' => $section['tanggal'] ?? null,
                            'bank' => $section['bank'] ?? null,
                            'nomor_rekening' => $section['nomor_rekening'] ?? null,
                            'keterangan' => $section['keterangan'] ?? null,
                            'jumlah_biaya' => $jumlah,
                        ]);

                        $totalPerlengkapan += $jumlah;
                    }
                }

                if ($totalPerlengkapan > 0 || (isset($jenisBiayaName) && stripos($jenisBiayaName, 'perlengkapan') !== false)) {
                    $biayaKapal->update(['nominal' => $totalPerlengkapan]);
                }
            }

            // PERIJINAN UPDATE
            if (! empty($validated['perijinan_sections'])) {
                BiayaKapalPerijinan::where('biaya_kapal_id', $biayaKapal->id)->delete();
                $totalPerijinan = 0;
                foreach ($validated['perijinan_sections'] as $section) {
                    if (empty($section['nama_kapal']) && empty($section['jumlah_biaya']) && empty($section['karantina_source_id'])) {
                        continue;
                    }

                    $jumlah = floatval($section['jumlah_biaya'] ?? 0);
                    $subTotal = floatval($section['sub_total'] ?? $jumlah);
                    $grandTotal = floatval($section['grand_total'] ?? $subTotal);

                    $perijinan = BiayaKapalPerijinan::create([
                        'biaya_kapal_id' => $biayaKapal->id,
                        'mode' => $section['mode'] ?? 'perijinan',
                        'karantina_source_type' => $section['karantina_source_type'] ?? null,
                        'karantina_source_id' => $section['karantina_source_id'] ?? null,
                        'karantina_nomor_dokumen' => $section['karantina_nomor_dokumen'] ?? null,
                        'nama_kapal' => $section['nama_kapal'] ?? null,
                        'no_voyage' => $section['no_voyage'] ?? null,
                        'dari_tanggal' => ! empty($section['dari_tanggal']) ? $section['dari_tanggal'] : null,
                        'sampai_tanggal' => ! empty($section['sampai_tanggal']) ? $section['sampai_tanggal'] : null,
                        'lokasi' => $section['lokasi'] ?? null,
                        'jumlah_biaya' => $jumlah,
                        'sub_total' => $subTotal,
                        'grand_total' => $grandTotal,
                        'penerima' => $section['penerima'] ?? $validated['penerima'] ?? null,
                        'nomor_rekening' => $section['nomor_rekening'] ?? $validated['nomor_rekening'] ?? null,
                        'bank_id' => $section['bank_id'] ?? $validated['bank_id'] ?? null,
                        'tanggal_invoice_vendor' => ! empty($section['tanggal_invoice_vendor']) ? $section['tanggal_invoice_vendor'] : null,
                        'keterangan' => $section['keterangan'] ?? null,
                    ]);

                    if (isset($section['items']) && is_array($section['items'])) {
                        foreach ($section['items'] as $item) {
                            if (empty($item['pricelist_perijinan_id']) && empty($item['nama_perijinan'])) {
                                continue;
                            }

                            \App\Models\BiayaKapalPerijinanDetail::create([
                                'biaya_kapal_perijinan_id' => $perijinan->id,
                                'pricelist_perijinan_id' => ($item['pricelist_perijinan_id'] && $item['pricelist_perijinan_id'] !== 'MANUAL') ? $item['pricelist_perijinan_id'] : null,
                                'nama_perijinan' => $item['nama_perijinan'] ?? null,
                                'tarif' => floatval($item['tarif'] ?? 0),
                            ]);
                        }
                    }
                    foreach ($section['karantina_items'] ?? [] as $karantinaItem) {
                        BiayaKapalPerijinanKarantina::create([
                            'biaya_kapal_perijinan_id' => $perijinan->id,
                            'source_type' => $karantinaItem['source_type'],
                            'source_id' => $karantinaItem['source_id'],
                            'nomor_dokumen' => $karantinaItem['nomor_dokumen'],
                            'nominal' => $karantinaItem['nominal'],
                        ]);
                    }
                    $totalPerijinan += $grandTotal;
                }
                if ($totalPerijinan > 0) {
                    $biayaKapal->update(['nominal' => $totalPerijinan]);
                }
            }

            // BURUH UPDATE
            if ($request->has('kapal_sections')) {
                $lokasi = $request->input('lokasi', 'jakarta');

                BiayaKapalBarang::where('biaya_kapal_id', $biayaKapal->id)->delete();
                \App\Models\BiayaKapalTenagaKerja::where('biaya_kapal_id', $biayaKapal->id)->delete();
                BiayaKapalTanggalBayar::where('biaya_kapal_id', $biayaKapal->id)->delete();
                \App\Models\BiayaKapalBuruhBatam::where('biaya_kapal_id', $biayaKapal->id)->delete();
                \App\Models\BiayaKapalBuruhBongkar::where('biaya_kapal_id', $biayaKapal->id)->delete();

                if (! empty($request->kapal_sections)) {
                    if ($request->jenis_biaya === 'KB054') {
                        // MODE BURUH BONGKAR
                        foreach ($request->kapal_sections as $sectionIndex => $section) {
                            $kapalName = $section['kapal'] ?? null;
                            $voyageName = $section['voyage'] ?? null;

                            $kontainerIds = [];
                            if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                                foreach ($section['kontainer'] as $k) {
                                    if (! empty($k['bl_id'])) {
                                        $cleanNominalK = function ($val) {
                                            return (float) str_replace(['.', ','], ['', '.'], $val ?? '0');
                                        };
                                        $kontainerIds[] = [
                                            'bl_id' => $k['bl_id'],
                                            'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                            'size' => $k['size'] ?? null,
                                            'nominal' => $cleanNominalK($k['nominal'] ?? 0),
                                        ];
                                    }
                                }
                            }

                            $cleanNum = function ($val) {
                                return (float) str_replace(['.', ','], ['', '.'], $val ?? '0');
                            };

                            $nominal = $cleanNum($section['nominal_manual'] ?? 0);
                            $adjustment = $cleanNum($section['adjustment'] ?? 0);
                            $notesAdjustment = $section['notes_adjustment'] ?? null;
                            $pphPercent = (float) str_replace(',', '.', (string) ($section['pph_percent'] ?? 0));
                            $pphAmount = $cleanNum($section['pph_amount'] ?? 0);
                            $totalNominal = ($nominal + $adjustment) - $pphAmount;

                            \App\Models\BiayaKapalBuruhBongkar::create([
                                'biaya_kapal_id' => $biayaKapal->id,
                                'kapal' => $kapalName,
                                'voyage' => $voyageName,
                                'kontainer_ids' => $kontainerIds,
                                'nominal' => $nominal,
                                'adjustment' => $adjustment,
                                'notes_adjustment' => $notesAdjustment,
                                'pph_percent' => $pphPercent,
                                'pph_amount' => $pphAmount,
                                'total_nominal' => $totalNominal,
                                'penerima_bukti_potong_pph_id' => $section['penerima_bukti_potong_pph_id'] ?? null,
                                'npwp' => $section['npwp'] ?? null,
                                'nomor_bukti' => $section['nomor_bukti'] ?? null,
                                'penerima' => $section['penerima'] ?? null,
                                'master_customer_buruh_id' => $section['master_customer_buruh_id'] ?? null,
                                'nama_vendor' => $section['nama_vendor'] ?? null,
                                'bank_id' => $section['bank_id'] ?? null,
                                'nomor_rekening' => $section['nomor_rekening'] ?? null,
                            ]);
                        }

                        $totalBongkar = \App\Models\BiayaKapalBuruhBongkar::where('biaya_kapal_id', $biayaKapal->id)->sum('total_nominal');
                        $biayaKapal->update(['nominal' => $totalBongkar]);

                    } elseif ($lokasi === 'batam') {
                        // MODE BATAM
                        foreach ($request->kapal_sections as $sectionIndex => $section) {
                            $kapalName = $section['kapal'] ?? null;
                            $voyageName = $section['voyage'] ?? null;

                            $kontainerIds = [];
                            if (isset($section['kontainer']) && is_array($section['kontainer'])) {
                                foreach ($section['kontainer'] as $k) {
                                    if (! empty($k['bl_id'])) {
                                        $cleanNominalK = function ($val) {
                                            return (float) str_replace(['.', ','], ['', '.'], $val ?? '0');
                                        };
                                        $kontainerIds[] = [
                                            'bl_id' => $k['bl_id'],
                                            'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                                            'size' => $k['size'] ?? null,
                                            'nominal' => $cleanNominalK($k['nominal'] ?? 0),
                                        ];
                                    }
                                }
                            }

                            $cleanNum = function ($val) {
                                return (float) str_replace(['.', ','], ['', '.'], $val ?? '0');
                            };

                            $nominal = $cleanNum($section['nominal_manual'] ?? 0);
                            $adjustment = $cleanNum($section['adjustment'] ?? 0);
                            $notesAdjustment = $section['notes_adjustment'] ?? null;

                            $pphPercent = (float) str_replace(',', '.', (string) ($section['pph_percent'] ?? 0));
                            $pphAmount = $cleanNum($section['pph_amount'] ?? 0);

                            $totalNominal = ($nominal + $adjustment) - $pphAmount;

                            \App\Models\BiayaKapalBuruhBatam::create([
                                'biaya_kapal_id' => $biayaKapal->id,
                                'kapal' => $kapalName,
                                'voyage' => $voyageName,
                                'kontainer_ids' => $kontainerIds,
                                'nominal' => $nominal,
                                'adjustment' => $adjustment,
                                'notes_adjustment' => $notesAdjustment,
                                'pph_percent' => $pphPercent,
                                'pph_amount' => $pphAmount,
                                'total_nominal' => $totalNominal,
                                'nomor_bukti' => $section['nomor_bukti'] ?? null,
                                'penerima' => $section['penerima'] ?? null,
                                'master_customer_buruh_id' => $section['master_customer_buruh_id'] ?? null,
                                'nama_vendor' => $section['nama_vendor'] ?? null,
                                'bank_id' => $section['bank_id'] ?? null,
                                'nomor_rekening' => $section['nomor_rekening'] ?? null,
                            ]);
                        }

                        $totalBatam = \App\Models\BiayaKapalBuruhBatam::where('biaya_kapal_id', $biayaKapal->id)->sum('total_nominal');
                        $biayaKapal->update(['nominal' => $totalBatam]);

                    } else {
                        // MODE JAKARTA
                        foreach ($request->kapal_sections as $sectionIndex => $section) {
                            $kapalName = $section['kapal'] ?? null;
                            $voyageName = $section['voyage'] ?? null;

                            $sectionTotalNominal = $section['total_nominal'] ?? 0;
                            $sectionDp = $section['dp'] ?? 0;
                            $sectionSisa = $section['sisa_pembayaran'] ?? 0;
                            $sectionAdjustment = $section['adjustment'] ?? 0;
                            $sectionNotesAdjustment = $section['notes_adjustment'] ?? null;

                            BiayaKapalTanggalBayar::create([
                                'biaya_kapal_id' => $biayaKapal->id,
                                'kapal' => $kapalName,
                                'voyage' => $voyageName,
                                'tanggal_bayar' => $section['tanggal_bayar'] ?? null,
                            ]);

                            $sectionHasData = false;
                            if (isset($section['barang']) && is_array($section['barang'])) {
                                foreach ($section['barang'] as $item) {
                                    $barangId = $item['barang_id'] ?? null;
                                    $jumlahRaw = ($item['jumlah'] ?? '0');
                                    $jumlah = is_string($jumlahRaw) ? $this->cleanDecimal($jumlahRaw) : floatval($jumlahRaw);

                                    if ($barangId && $jumlah > 0) {
                                        $barang = PricelistBuruh::find($barangId);
                                        if ($barang) {
                                            $subtotal = $barang->tarif * $jumlah;
                                            BiayaKapalBarang::create([
                                                'biaya_kapal_id' => $biayaKapal->id,
                                                'pricelist_buruh_id' => $barang->id,
                                                'kapal' => $kapalName,
                                                'voyage' => $voyageName,
                                                'jumlah' => $jumlah,
                                                'tarif' => $barang->tarif,
                                                'subtotal' => $subtotal,
                                                'total_nominal' => $sectionTotalNominal,
                                                'dp' => $sectionDp,
                                                'sisa_pembayaran' => $sectionSisa,
                                                'adjustment' => $sectionAdjustment,
                                                'notes_adjustment' => $sectionNotesAdjustment,
                                            ]);
                                            $sectionHasData = true;
                                        }
                                    }
                                }
                            }

                            // UPDATE TENAGA KERJA / BURUH workers
                            if (isset($section['tenaga_kerja']) && is_array($section['tenaga_kerja'])) {
                                foreach ($section['tenaga_kerja'] as $tk) {
                                    if (! empty($tk['buruh_id']) && ! empty($tk['nominal'])) {
                                        \App\Models\BiayaKapalTenagaKerja::create([
                                            'biaya_kapal_id' => $biayaKapal->id,
                                            'buruh_id' => $tk['buruh_id'],
                                            'nominal' => $tk['nominal'],
                                            'kapal' => $kapalName,
                                            'voyage' => $voyageName,
                                        ]);
                                        $sectionHasData = true;
                                    }
                                }
                            }

                            if (! $sectionHasData && ! empty($kapalName) && ! empty($voyageName)) {
                                BiayaKapalBarang::create([
                                    'biaya_kapal_id' => $biayaKapal->id,
                                    'pricelist_buruh_id' => null,
                                    'kapal' => $kapalName,
                                    'voyage' => $voyageName,
                                    'jumlah' => 0,
                                    'tarif' => 0,
                                    'subtotal' => 0,
                                    'total_nominal' => $sectionTotalNominal,
                                    'dp' => $sectionDp,
                                    'sisa_pembayaran' => $sectionSisa,
                                    'adjustment' => $sectionAdjustment,
                                    'notes_adjustment' => $sectionNotesAdjustment,
                                ]);
                            }
                        }

                        // Save payment details from first section to main biaya_kapal record (for print view)
                        $firstSection = collect($request->kapal_sections)->first();
                        if ($firstSection) {
                            $updateData = [];
                            if (array_key_exists('nama_vendor', $firstSection)) {
                                $updateData['nama_vendor'] = $firstSection['nama_vendor'] ?: null;
                            }
                            if (array_key_exists('penerima', $firstSection)) {
                                $updateData['penerima'] = $firstSection['penerima'] ?: null;
                            }
                            if (array_key_exists('bank_id', $firstSection)) {
                                $updateData['bank_id'] = $firstSection['bank_id'] ?: null;
                            }
                            if (array_key_exists('nomor_rekening', $firstSection)) {
                                $updateData['nomor_rekening'] = $firstSection['nomor_rekening'] ?: null;
                            }
                            if (! empty($updateData)) {
                                $biayaKapal->update($updateData);
                            }
                        }
                    }
                }
            }
            $this->syncKapalVoyage($biayaKapal, $request);

            DB::commit();

            return redirect()->route('biaya-kapal.index')->with('success', 'Data biaya kapal berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui data biaya kapal: '.$e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    private function validateOppOptPenumpukanDateRanges(Request $request): void
    {
        $errors = [];

        foreach ($request->input('opp_opt_sections', []) as $sectionIndex => $section) {
            foreach ($section['barang'] ?? [] as $itemIndex => $item) {
                $klasifikasi = \App\Models\KlasifikasiBiaya::find($item['klasifikasi_biaya_id'] ?? null);
                if (! $klasifikasi || stripos($klasifikasi->nama, 'biaya penumpukan') === false) {
                    continue;
                }

                $tanggalMulai = $item['tanggal_mulai_penumpukan'] ?? null;
                $tanggalSelesai = $item['tanggal_selesai_penumpukan'] ?? null;
                $prefix = "opp_opt_sections.{$sectionIndex}.barang.{$itemIndex}";

                if (empty($tanggalMulai)) {
                    $errors["{$prefix}.tanggal_mulai_penumpukan"] = 'Tanggal mulai penumpukan wajib diisi.';
                }

                if (empty($tanggalSelesai)) {
                    $errors["{$prefix}.tanggal_selesai_penumpukan"] = 'Tanggal selesai penumpukan wajib diisi.';
                } elseif (! empty($tanggalMulai) && $tanggalSelesai < $tanggalMulai) {
                    $errors["{$prefix}.tanggal_selesai_penumpukan"] = 'Tanggal selesai harus sama atau setelah tanggal mulai.';
                }

                if (! in_array($item['status_kontainer'] ?? null, ['full', 'empty'], true)) {
                    $errors["{$prefix}.status_kontainer"] = 'Status kontainer Full atau Empty wajib dipilih.';
                }

            }
        }

        if ($errors !== []) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }
    }

    private function oppOptPenumpukanMassa(array $item): ?int
    {
        if (empty($item['tanggal_mulai_penumpukan']) || empty($item['tanggal_selesai_penumpukan'])) {
            return null;
        }

        $hari = (int) \Carbon\Carbon::parse($item['tanggal_mulai_penumpukan'])
            ->diffInDays(\Carbon\Carbon::parse($item['tanggal_selesai_penumpukan'])) + 1;

        return (int) ceil($hari / 3);
    }

    public function destroy(BiayaKapal $biayaKapal)
    {
        $biayaKapal->assertNotPaidByBatam();
        DB::beginTransaction();
        try {
            $biayaKapal = BiayaKapal::whereKey($biayaKapal->id)->lockForUpdate()->firstOrFail();
            app(\App\Services\TemasPaymentService::class)->assertInvoiceEditable($biayaKapal);
            app(\App\Services\MeratusBillingService::class)->assertInvoiceEditable($biayaKapal);
            app(\App\Services\TemasBillingService::class)->assertCanReplace($biayaKapal);
            app(\App\Services\MeratusBillingService::class)->assertCanReplace($biayaKapal);
            // Delete file if exists
            if ($biayaKapal->bukti) {
                Storage::disk('public')->delete($biayaKapal->bukti);
            }

            $biayaKapal->delete();
            DB::commit();

            return redirect()
                ->route('biaya-kapal.index')
                ->with('success', 'Data biaya kapal berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()
                ->back()
                ->with('error', 'Gagal menghapus data biaya kapal: '.$e->getMessage());
        }
    }

    /**
     * Get voyages by ship name for AJAX request
     */
    public function getOutstandingStorageDps(Request $request)
    {
        $query = \App\Models\BiayaKapalStorage::query()
            ->with('biayaKapal:id,nomor_invoice,tanggal')
            ->where('payment_mode', 'dp')
            ->where('nominal_dibayar', '>', 0)
            ->whereDoesntHave('pelunasanDetails');

        foreach (['kapal', 'voyage', 'vendor'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->string($field)->trim()->toString());
            }
        }

        $data = $query->latest('id')->get()->map(function ($storage) {
            $invoice = $storage->biayaKapal?->nomor_invoice ?: 'Tanpa invoice';
            $tanggal = $storage->biayaKapal?->tanggal?->format('d-m-Y') ?: '-';

            return [
                'id' => $storage->id,
                'sisa_pembayaran' => (float) $storage->sisa_pembayaran,
                'nominal_dibayar' => (float) $storage->nominal_dibayar,
                'kapal' => $storage->kapal,
                'voyage' => $storage->voyage,
                'vendor' => $storage->vendor,
                'label' => sprintf('%s | %s / %s | DP dibayar Rp %s', $invoice, $storage->kapal, $storage->voyage, number_format($storage->nominal_dibayar, 0, ',', '.')),
                'tanggal' => $tanggal,
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function getOutstandingTemasDps(Request $request, \App\Services\TemasBillingService $service)
    {
        $request->validate(['biaya_kapal_id' => 'nullable|integer|exists:biaya_kapals,id']);
        $invoiceId = $request->filled('biaya_kapal_id') ? (int) $request->biaya_kapal_id : null;
        $pool = app(\App\Services\SharedShippingDpService::class);
        $data = $pool->available($invoiceId)->map(fn ($dp) => [
            'id' => $pool->key($dp), 'source' => $pool->source($dp), 'kapal' => $dp->kapal, 'voyage' => $dp->voyage,
            'nominal_dibayar' => $dp->nominal_dibayar,
            'saldo_dp' => ((int) round((float) $dp->nominal_dibayar * 100) - (int) round((float) $dp->dp_digunakan * 100)) / 100,
            'tanggal_dp' => $dp->tanggal_dp?->format('Y-m-d') ?? $dp->biayaKapal->tanggal?->format('Y-m-d'),
            'label' => strtoupper($pool->source($dp)).' | '.($dp->biayaKapal->nomor_invoice ?? '-').' | '.$dp->kapal.' / '.$dp->voyage.' | Saldo Rp '.number_format((float) $dp->nominal_dibayar - (float) $dp->dp_digunakan, 0, ',', '.'),
        ]);

        return response()->json(['data' => $data]);
    }

    public function getOutstandingMeratusDps(Request $request, \App\Services\MeratusBillingService $service)
    {
        $request->validate(['biaya_kapal_id' => 'nullable|integer|exists:biaya_kapals,id']);
        $invoiceId = $request->filled('biaya_kapal_id') ? (int) $request->biaya_kapal_id : null;
        $pool = app(\App\Services\SharedShippingDpService::class);
        $data = $pool->available($invoiceId)->map(fn ($dp) => [
            'id' => $pool->key($dp), 'source' => $pool->source($dp), 'kapal' => $dp->kapal, 'voyage' => $dp->voyage,
            'nominal_dibayar' => $dp->nominal_dibayar,
            'saldo_dp' => ((int) round((float) $dp->nominal_dibayar * 100) - (int) round((float) $dp->dp_digunakan * 100)) / 100,
            'tanggal_dp' => $dp->tanggal_dp?->format('Y-m-d') ?? $dp->biayaKapal->tanggal?->format('Y-m-d'),
            'label' => strtoupper($pool->source($dp)).' | '.($dp->biayaKapal->nomor_invoice ?? '-').' | '.$dp->kapal.' / '.$dp->voyage.' | Saldo Rp '.number_format((float) $dp->nominal_dibayar - (float) $dp->dp_digunakan, 0, ',', '.'),
        ]);

        return response()->json(['data' => $data]);
    }

    public function getVoyagesByShip($namaKapal)
    {
        try {
            // Log incoming parameter for debugging
            Log::info('getVoyagesByShip called', ['nama_kapal' => $namaKapal]);

            // Normalize ship name for flexible matching (remove dots, extra spaces, lowercase)
            $normalizedKapal = strtolower(trim(preg_replace('/[.\s]+/', ' ', $namaKapal)));
            $allKeywords = explode(' ', $normalizedKapal);

            // List of common prefixes to ignore during search
            $ignorePrefixes = ['km', 'mv', 'mt', 'tb', 'spob', 'klm', 'lp', 'mp'];

            // Filter keywords
            $keywords = array_filter($allKeywords, function ($word) use ($ignorePrefixes) {
                // Keep the word if it's NOT in the ignore list
                // Also keep numerical parts regardless (e.g., '178')
                return ! in_array($word, $ignorePrefixes);
            });

            // If filtering resulted in empty array (unlikely but possible), revert to all keywords
            if (empty($keywords)) {
                $keywords = $allKeywords;
            }

            // Re-index array
            $keywords = array_values($keywords);

            Log::info('getVoyagesByShip keywords', ['original' => $allKeywords, 'filtered' => $keywords]);

            // Use robust keyword matching for Naik Kapal query
            $voyagesFromNaikKapalQuery = DB::table('naik_kapal')
                ->select('no_voyage')
                ->whereNotNull('no_voyage')
                ->where('no_voyage', '!=', '');

            // Add where clause for each keyword
            $voyagesFromNaikKapalQuery->where(function ($q) use ($keywords) {
                foreach ($keywords as $keyword) {
                    $q->where('nama_kapal', 'like', "%{$keyword}%");
                }
            });

            $voyagesFromNaikKapalQuery->select(
                'no_voyage',
                DB::raw('MIN(COALESCE(tanggal_muat, created_at)) as min_tanggal'),
                DB::raw('MAX(COALESCE(tanggal_muat, created_at)) as max_tanggal')
            );
            $voyagesFromNaikKapal = $voyagesFromNaikKapalQuery->groupBy('no_voyage')->get();

            // Use robust keyword matching for BLs query
            $voyagesFromBlsQuery = DB::table('bls')
                ->whereNotNull('no_voyage')
                ->where('no_voyage', '!=', '');

            // Add where clause for each keyword
            $voyagesFromBlsQuery->where(function ($q) use ($keywords) {
                foreach ($keywords as $keyword) {
                    $q->where('nama_kapal', 'like', "%{$keyword}%");
                }
            });

            $voyagesFromBlsQuery->select(
                'no_voyage',
                DB::raw('MIN(COALESCE(tanggal_berangkat, created_at)) as min_tanggal'),
                DB::raw('MAX(COALESCE(tanggal_berangkat, created_at)) as max_tanggal')
            );
            $voyagesFromBls = $voyagesFromBlsQuery->groupBy('no_voyage')->get();

            // Query voyages from manifests table
            $voyagesFromManifestsQuery = DB::table('manifests')
                ->whereNotNull('no_voyage')
                ->where('no_voyage', '!=', '');

            $voyagesFromManifestsQuery->where(function ($q) use ($keywords) {
                foreach ($keywords as $keyword) {
                    $q->where('nama_kapal', 'like', "%{$keyword}%");
                }
            });

            $voyagesFromManifestsQuery->select(
                'no_voyage',
                DB::raw('MIN(COALESCE(tanggal_berangkat, tanggal_muat, created_at)) as min_tanggal'),
                DB::raw('MAX(COALESCE(tanggal_berangkat, tanggal_muat, created_at)) as max_tanggal')
            );
            $voyagesFromManifests = $voyagesFromManifestsQuery->groupBy('no_voyage')->get();

            // Include voyages entered directly in the Pergerakan Kapal module.
            $voyagesFromPergerakanKapalQuery = DB::table('pergerakan_kapal')
                ->whereNotNull('voyage')
                ->where('voyage', '!=', '');

            $voyagesFromPergerakanKapalQuery->where(function ($q) use ($keywords) {
                foreach ($keywords as $keyword) {
                    $q->where('nama_kapal', 'like', "%{$keyword}%");
                }
            });

            $voyagesFromPergerakanKapalQuery->select(
                'voyage as no_voyage',
                DB::raw('MIN(COALESCE(tanggal_sandar, tanggal_labuh, tanggal_berangkat, created_at)) as min_tanggal'),
                DB::raw('MAX(COALESCE(tanggal_sandar, tanggal_labuh, tanggal_berangkat, created_at)) as max_tanggal')
            );
            $voyagesFromPergerakanKapal = $voyagesFromPergerakanKapalQuery->groupBy('voyage')->get();

            // Merge and get unique voyages with dates
            $voyageDates = [];
            foreach ($voyagesFromNaikKapal as $row) {
                $voyageDates[$row->no_voyage] = [
                    'min' => $row->min_tanggal,
                    'max' => $row->max_tanggal,
                ];
            }
            foreach ($voyagesFromBls as $row) {
                if (! isset($voyageDates[$row->no_voyage])) {
                    $voyageDates[$row->no_voyage] = [
                        'min' => $row->min_tanggal,
                        'max' => $row->max_tanggal,
                    ];
                } else {
                    if ($row->min_tanggal && (! $voyageDates[$row->no_voyage]['min'] || $row->min_tanggal < $voyageDates[$row->no_voyage]['min'])) {
                        $voyageDates[$row->no_voyage]['min'] = $row->min_tanggal;
                    }
                    if ($row->max_tanggal && (! $voyageDates[$row->no_voyage]['max'] || $row->max_tanggal > $voyageDates[$row->no_voyage]['max'])) {
                        $voyageDates[$row->no_voyage]['max'] = $row->max_tanggal;
                    }
                }
            }
            foreach ($voyagesFromManifests as $row) {
                if (! isset($voyageDates[$row->no_voyage])) {
                    $voyageDates[$row->no_voyage] = [
                        'min' => $row->min_tanggal,
                        'max' => $row->max_tanggal,
                    ];
                } else {
                    if ($row->min_tanggal && (! $voyageDates[$row->no_voyage]['min'] || $row->min_tanggal < $voyageDates[$row->no_voyage]['min'])) {
                        $voyageDates[$row->no_voyage]['min'] = $row->min_tanggal;
                    }
                    if ($row->max_tanggal && (! $voyageDates[$row->no_voyage]['max'] || $row->max_tanggal > $voyageDates[$row->no_voyage]['max'])) {
                        $voyageDates[$row->no_voyage]['max'] = $row->max_tanggal;
                    }
                }
            }
            foreach ($voyagesFromPergerakanKapal as $row) {
                if (! isset($voyageDates[$row->no_voyage])) {
                    $voyageDates[$row->no_voyage] = [
                        'min' => $row->min_tanggal,
                        'max' => $row->max_tanggal,
                    ];
                } else {
                    if ($row->min_tanggal && (! $voyageDates[$row->no_voyage]['min'] || $row->min_tanggal < $voyageDates[$row->no_voyage]['min'])) {
                        $voyageDates[$row->no_voyage]['min'] = $row->min_tanggal;
                    }
                    if ($row->max_tanggal && (! $voyageDates[$row->no_voyage]['max'] || $row->max_tanggal > $voyageDates[$row->no_voyage]['max'])) {
                        $voyageDates[$row->no_voyage]['max'] = $row->max_tanggal;
                    }
                }
            }
            ksort($voyageDates);

            $voyages = array_keys($voyageDates);
            $voyagesDetailed = [];
            foreach ($voyageDates as $no_voyage => $dates) {
                $formattedDate = $dates['min'] ? \Carbon\Carbon::parse($dates['min'])->format('d/M/Y') : '-';
                $minTanggal = $dates['min'] ? \Carbon\Carbon::parse($dates['min'])->format('Y-m-d') : '';
                $maxTanggal = $dates['max'] ? \Carbon\Carbon::parse($dates['max'])->format('Y-m-d') : '';

                $voyagesDetailed[] = [
                    'no_voyage' => $no_voyage,
                    'tanggal' => $formattedDate,
                    'min_tanggal' => $minTanggal,
                    'max_tanggal' => $maxTanggal,
                ];
            }

            Log::info('getVoyagesByShip results', ['nama_kapal' => $namaKapal, 'voyages_count' => count($voyages), 'voyages_sample' => array_slice($voyages, 0, 5)]);

            return response()->json([
                'success' => true,
                'voyages' => $voyages,
                'voyages_detailed' => $voyagesDetailed,
            ]);
        } catch (\Exception $e) {
            Log::error('getVoyagesByShip error', ['error' => $e->getMessage(), 'nama_kapal' => $namaKapal]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data voyage: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get voyages by date range for AJAX request
     */
    public function getVoyagesByDateRange(Request $request)
    {
        try {
            $dariTanggal = $request->input('dari_tanggal');
            $sampaiTanggal = $request->input('sampai_tanggal');

            if (! $dariTanggal || ! $sampaiTanggal) {
                return response()->json(['success' => false, 'message' => 'Tanggal harus diisi']);
            }

            // Get from naik_kapal
            $naikKapalQuery = DB::table('naik_kapal')
                ->whereNotNull('no_voyage')
                ->where('no_voyage', '!=', '')
                ->whereNotNull('nama_kapal')
                ->where('nama_kapal', '!=', '')
                ->whereRaw('DATE(COALESCE(tanggal_muat, created_at)) >= ?', [$dariTanggal])
                ->whereRaw('DATE(COALESCE(tanggal_muat, created_at)) <= ?', [$sampaiTanggal])
                ->select(
                    'nama_kapal',
                    'no_voyage',
                    DB::raw('MIN(COALESCE(tanggal_muat, created_at)) as min_tanggal'),
                    DB::raw('MAX(COALESCE(tanggal_muat, created_at)) as max_tanggal')
                )
                ->groupBy('nama_kapal', 'no_voyage')
                ->get();

            // Get from bls
            $blsQuery = DB::table('bls')
                ->whereNotNull('no_voyage')
                ->where('no_voyage', '!=', '')
                ->whereNotNull('nama_kapal')
                ->where('nama_kapal', '!=', '')
                ->whereRaw('DATE(COALESCE(tanggal_berangkat, created_at)) >= ?', [$dariTanggal])
                ->whereRaw('DATE(COALESCE(tanggal_berangkat, created_at)) <= ?', [$sampaiTanggal])
                ->select(
                    'nama_kapal',
                    'no_voyage',
                    DB::raw('MIN(COALESCE(tanggal_berangkat, created_at)) as min_tanggal'),
                    DB::raw('MAX(COALESCE(tanggal_berangkat, created_at)) as max_tanggal')
                )
                ->groupBy('nama_kapal', 'no_voyage')
                ->get();

            $voyagesMap = [];
            foreach ($naikKapalQuery as $row) {
                $key = trim($row->nama_kapal).'|'.trim($row->no_voyage);
                $voyagesMap[$key] = [
                    'nama_kapal' => $row->nama_kapal,
                    'no_voyage' => $row->no_voyage,
                    'min_tanggal' => $row->min_tanggal,
                    'max_tanggal' => $row->max_tanggal,
                ];
            }

            foreach ($blsQuery as $row) {
                $key = trim($row->nama_kapal).'|'.trim($row->no_voyage);
                if (! isset($voyagesMap[$key])) {
                    $voyagesMap[$key] = [
                        'nama_kapal' => $row->nama_kapal,
                        'no_voyage' => $row->no_voyage,
                        'min_tanggal' => $row->min_tanggal,
                        'max_tanggal' => $row->max_tanggal,
                    ];
                } else {
                    if ($row->min_tanggal < $voyagesMap[$key]['min_tanggal']) {
                        $voyagesMap[$key]['min_tanggal'] = $row->min_tanggal;
                    }
                    if ($row->max_tanggal > $voyagesMap[$key]['max_tanggal']) {
                        $voyagesMap[$key]['max_tanggal'] = $row->max_tanggal;
                    }
                }
            }

            // Only generate permit sections for ships owned by Alexindo.
            $alexindoShips = MasterKapal::query()
                ->whereRaw('UPPER(TRIM(pelayaran)) = ?', ['PT. ALEXINDO YAKIN PRIMA'])
                ->pluck('nama_kapal')
                ->map(fn ($name) => preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($name))))
                ->flip();

            // Format dates and prepare response
            $results = [];
            foreach ($voyagesMap as $key => $data) {
                $normalizedShip = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($data['nama_kapal'])));
                if (! $alexindoShips->has($normalizedShip)) {
                    continue;
                }

                $results[] = [
                    'nama_kapal' => $data['nama_kapal'],
                    'no_voyage' => $data['no_voyage'],
                    'min_tanggal' => $data['min_tanggal'] ? \Carbon\Carbon::parse($data['min_tanggal'])->format('Y-m-d') : null,
                    'max_tanggal' => $data['max_tanggal'] ? \Carbon\Carbon::parse($data['max_tanggal'])->format('Y-m-d') : null,
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $results,
            ]);

        } catch (\Exception $e) {
            Log::error('getVoyagesByDateRange error', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data voyage: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get BL numbers by voyages for AJAX request
     */
    public function getBlsByVoyages(Request $request)
    {
        try {
            $voyages = $request->input('voyages', []);
            $source = $request->input('source');

            if (empty($voyages)) {
                return response()->json([
                    'success' => true,
                    'bls' => [],
                ]);
            }

            // Get BL data with kontainer and seal from manifests table for the selected voyages
            $blsQuery = DB::table('manifests')
                ->select('id', 'nomor_kontainer', 'no_seal', 'size_kontainer', 'nama_barang', 'pengirim', 'tipe_kontainer', 'nomor_bl', 'penerima')
                ->whereIn('no_voyage', $voyages);

            if ($source === 'trucking') {
                $blsQuery->where(function ($query) {
                    $query->where(function ($containerQuery) {
                        $containerQuery->whereNotNull('nomor_kontainer')
                            ->where('nomor_kontainer', '!=', '');
                    })->orWhereRaw("UPPER(COALESCE(tipe_kontainer, '')) = 'CARGO'")
                        ->orWhereNull('size_kontainer')
                        ->orWhere('size_kontainer', '');
                });
            } else {
                $blsQuery->whereNotNull('nomor_kontainer')
                    ->where('nomor_kontainer', '!=', '');
            }

            $bls = $blsQuery->get()
                ->mapWithKeys(function ($bl) {
                    return [$bl->id => [
                        'kontainer' => $bl->nomor_kontainer ?: ('CARGO-'.$bl->id),
                        'seal' => $bl->no_seal ?? 'N/A',
                        'size' => $bl->size_kontainer ?? '',
                        'nama_barang' => $bl->nama_barang ?? '',
                        'pengirim' => $bl->pengirim ?? '',
                        'tipe' => $bl->tipe_kontainer ?: (empty($bl->size_kontainer) ? 'CARGO' : ''),
                        'nomor_bl' => $bl->nomor_bl ?? '',
                        'penerima' => $bl->penerima ?? '',
                    ]];
                });

            return response()->json([
                'success' => true,
                'bls' => $bls,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data BL: '.$e->getMessage(),
            ], 500);
        }
    }

    public function getManifestsByKapalVoyage(Request $request)
    {
        try {
            $kapal = $request->kapal;
            $voyage = $request->voyage;

            if (empty($kapal) || empty($voyage)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kapal dan voyage wajib diisi',
                ]);
            }

            // Nama kapal di manifest bisa berbeda pada prefix, titik, atau spasi.
            $normalizedKapal = strtolower(trim(preg_replace('/[.\s]+/', ' ', $kapal)));
            $ignorePrefixes = ['km', 'mv', 'mt', 'tb', 'spob', 'klm', 'lp', 'mp'];
            $keywords = array_values(array_filter(explode(' ', $normalizedKapal), function ($word) use ($ignorePrefixes) {
                return $word !== '' && ! in_array($word, $ignorePrefixes, true);
            }));
            if (empty($keywords)) {
                $keywords = array_values(array_filter(explode(' ', $normalizedKapal)));
            }

            $manifestsQuery = \App\Models\Manifest::where('no_voyage', trim($voyage));
            if (! empty($keywords)) {
                $manifestsQuery->where(function ($query) use ($keywords) {
                    foreach ($keywords as $keyword) {
                        $query->where('nama_kapal', 'like', "%{$keyword}%");
                    }
                });
            } else {
                $manifestsQuery->where('nama_kapal', $kapal);
            }

            $manifests = $manifestsQuery
                ->select('id', 'nomor_kontainer', 'nomor_bl', 'size_kontainer', 'tipe_kontainer', 'nama_barang')
                ->orderBy('nomor_kontainer')
                ->get()
                ->map(function ($item) {
                    $label = '';
                    if (! empty($item->nomor_kontainer)) {
                        $label .= 'Kontainer: '.$item->nomor_kontainer;
                    }
                    if (! empty($item->nomor_bl)) {
                        $label .= ($label ? ' / ' : '').'BL: '.$item->nomor_bl;
                    }
                    if (empty($label)) {
                        $label = 'Manifest ID: '.$item->id;
                    }

                    $namaBarang = strtolower(trim((string) $item->nama_barang));
                    $isEmpty = $namaBarang === '' || $namaBarang === 'mt' || $namaBarang === 'mty'
                        || str_contains($namaBarang, 'empty') || str_contains($namaBarang, 'kosong')
                        || (strtoupper((string) $item->tipe_kontainer) === 'FCL'
                            && (empty($item->nomor_kontainer) || str_starts_with($item->nomor_kontainer, 'CARGO-')));

                    return [
                        'id' => $item->id,
                        'nomor_kontainer' => $item->nomor_kontainer,
                        'label' => $label.' ('.($item->size_kontainer ?: '-').' '.($item->tipe_kontainer ?: '-').')',
                        'size_kontainer' => $item->size_kontainer,
                        'tipe_kontainer' => $item->tipe_kontainer,
                        'status_kontainer' => $isEmpty ? 'empty' : 'full',
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $manifests,
            ]);
        } catch (\Exception $e) {
            \Log::error('Error fetching manifests: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memuat data kontainer/BL',
            ], 500);
        }
    }

    /**
     * Get container counts (FULL/EMPTY) grouped by size from BLs
     * Empty containers are determined by nama_barang containing "empty" or "kosong"
     */
    public function getContainerCounts(Request $request)
    {
        try {
            $kapalNama = $request->input('kapal');
            $voyage = $request->input('voyage');

            if (empty($kapalNama) || empty($voyage)) {
                return response()->json([
                    'success' => true,
                    'counts' => [],
                ]);
            }

            // Normalize ship name for flexible matching like in getVoyagesByShip
            $normalizedKapal = strtolower(trim(preg_replace('/[.\s]+/', ' ', $kapalNama)));
            $allKeywords = explode(' ', $normalizedKapal);
            $ignorePrefixes = ['km', 'mv', 'mt', 'tb', 'spob', 'klm', 'lp', 'mp'];
            $keywords = array_filter($allKeywords, function ($word) use ($ignorePrefixes) {
                return ! in_array($word, $ignorePrefixes);
            });
            if (empty($keywords)) {
                $keywords = $allKeywords;
            }
            $keywords = array_values($keywords);

            // Fetch from manifests table instead of bls table
            $blsQuery = DB::table('manifests')
                ->select('id', 'nomor_bl', 'nama_barang', 'size_kontainer', 'nomor_kontainer', 'tipe_kontainer', 'tonnage', 'volume', 'tonnage_perincian', 'volume_perincian', 'rekap_bongkaran_unit', 'satuan', 'pelabuhan_asal', 'pelabuhan_tujuan', 'pelabuhan_muat', 'pelabuhan_bongkar', 'kuantitas')
                ->where('no_voyage', $voyage);

            // Add where clause for each keyword for robust matching
            $blsQuery->where(function ($q) use ($keywords) {
                foreach ($keywords as $keyword) {
                    $q->where('nama_kapal', 'like', "%{$keyword}%");
                }
            });

            $bls = $blsQuery->get();

            // Count FCL Booking containers only from the matching manifest rows.
            $fclBookingCounts = $bls
                ->filter(fn ($item) => strtolower(trim((string) $item->tipe_kontainer)) === 'fcl booking')
                ->whereNotNull('nomor_kontainer')
                ->where('nomor_kontainer', '!=', '')
                ->where('nomor_kontainer', '!=', '-')
                ->groupBy(fn ($item) => str_contains(strtolower((string) $item->size_kontainer), '40') ? '40' : '20')
                ->map(fn ($bookings) => $bookings->pluck('nomor_kontainer')->unique()->count())
                ->all();

            // Count containers by size and type
            $counts = [
                '20' => ['full' => 0, 'empty' => 0, 'fcl' => 0, 'lcl' => 0],
                '40' => ['full' => 0, 'empty' => 0, 'fcl' => 0, 'lcl' => 0],
                'cargo_max_tv_sum' => 0,
                'cargo_buruh_sum' => 0,
                'extra' => [
                    'Mobil' => 0,
                    'Trailer' => 0,
                    'Truck' => 0,
                ],
            ];

            // 1. Calculate Cargo
            $cargoItems = $bls->filter(function ($item) {
                return strtoupper($item->tipe_kontainer ?? '') === 'CARGO' || empty($item->size_kontainer);
            });

            $cargoMaxTvSum = 0;
            $cargoBuruhSum = 0;
            $usePerincian = str_contains(strtoupper($voyage), 'JB') || str_contains(strtoupper($voyage), 'JP');
            foreach ($cargoItems as $item) {
                // Compare volume and tonnage per manifest before summing cargo.
                $volumePerincian = (float) $item->volume_perincian;
                $tonnagePerincian = (float) $item->tonnage_perincian;
                if ($usePerincian) {
                    $maximum = max(0, $volumePerincian, $tonnagePerincian);
                    $cargoMaxTvSum += $maximum;
                    $cargoBuruhSum += $maximum;

                    continue;
                }

                $volume = $volumePerincian > 0 ? $volumePerincian : (float) $item->volume;
                // Match Manifest's tonnage accessor for legacy decimal-comma values.
                $manifestTonnage = (float) str_replace(',', '.', (string) $item->tonnage);
                $tonnage = $tonnagePerincian > 0 ? $tonnagePerincian : $manifestTonnage;

                $maximum = max(0, $volume, $tonnage);
                $cargoMaxTvSum += $maximum;
                $cargoBuruhSum += match ($item->rekap_bongkaran_unit) {
                    'ton' => max(0, $manifestTonnage),
                    'm3' => max(0, (float) $item->volume),
                    default => $maximum,
                };
            }
            $counts['cargo_max_tv_sum'] = round($cargoMaxTvSum);
            $counts['cargo_buruh_sum'] = round($cargoBuruhSum);
            // TKBM follows the saved rekap unit, rounded after summing all cargo.
            $counts['cargo_tkbm_sum'] = round($cargoBuruhSum);

            // Extra cargo tags counting
            foreach ($cargoItems as $item) {
                $namaBarang = strtolower($item->nama_barang ?? '');
                if (str_contains($namaBarang, 'mobil')) {
                    $counts['extra']['Mobil']++;
                } elseif (str_contains($namaBarang, 'trailer')) {
                    $counts['extra']['Trailer']++;
                } elseif (str_contains($namaBarang, 'truck')) {
                    $counts['extra']['Truck']++;
                }
            }

            // 2. Calculate Containers
            $containerItems = $bls->reject(function ($item) {
                return strtoupper($item->tipe_kontainer ?? '') === 'CARGO' || empty($item->size_kontainer);
            });

            // Group by size and status (full / empty)
            $groupedContainers = $containerItems->groupBy(function ($item) {
                $barangUpper = strtoupper($item->nama_barang ?? '');
                $isEmpty = str_contains($barangUpper, 'EMPTY') ||
                           (strtoupper($item->tipe_kontainer ?? '') === 'FCL' && (empty($item->nomor_kontainer) || str_starts_with($item->nomor_kontainer, 'CARGO-')));

                $size = '20';
                if (! empty($item->size_kontainer)) {
                    if (str_contains($item->size_kontainer, '40')) {
                        $size = '40';
                    }
                }
                $status = $isEmpty ? 'empty' : 'full';

                return $size.'|'.$status;
            });

            foreach ($groupedContainers as $key => $group) {
                [$size, $status] = explode('|', $key);

                if ($status === 'empty') {
                    $totalCount = $group->count();
                } else {
                    // Calculate unique container count as in rekap_bongkaran
                    $uniqueContainers = $group->whereNotNull('nomor_kontainer')
                        ->where('nomor_kontainer', '!=', '')
                        ->where('nomor_kontainer', '!=', '-')
                        ->pluck('nomor_kontainer')
                        ->unique()
                        ->count();

                    $emptyOrDashContainers = $group->filter(function ($item) {
                        return empty($item->nomor_kontainer) || $item->nomor_kontainer === '-';
                    })->count();

                    $totalCount = $uniqueContainers + $emptyOrDashContainers;
                }
                $counts[$size][$status] = $totalCount;

                // For FCL / LCL counts (only for full containers)
                if ($status === 'full') {
                    // FCL unique containers count
                    $fclUnique = $group->filter(function ($item) {
                        return str_contains(strtolower($item->tipe_kontainer ?? ''), 'fcl');
                    })->whereNotNull('nomor_kontainer')
                        ->where('nomor_kontainer', '!=', '')
                        ->where('nomor_kontainer', '!=', '-')
                        ->pluck('nomor_kontainer')
                        ->unique()
                        ->count();

                    $fclEmptyOrDash = $group->filter(function ($item) {
                        return str_contains(strtolower($item->tipe_kontainer ?? ''), 'fcl') &&
                               (empty($item->nomor_kontainer) || $item->nomor_kontainer === '-');
                    })->count();

                    $counts[$size]['fcl'] = $fclUnique + $fclEmptyOrDash;

                    // LCL unique containers count
                    $lclUnique = $group->filter(function ($item) {
                        return str_contains(strtolower($item->tipe_kontainer ?? ''), 'lcl');
                    })->whereNotNull('nomor_kontainer')
                        ->where('nomor_kontainer', '!=', '')
                        ->where('nomor_kontainer', '!=', '-')
                        ->pluck('nomor_kontainer')
                        ->unique()
                        ->count();

                    $lclEmptyOrDash = $group->filter(function ($item) {
                        return str_contains(strtolower($item->tipe_kontainer ?? ''), 'lcl') &&
                               (empty($item->nomor_kontainer) || $item->nomor_kontainer === '-');
                    })->count();

                    $counts[$size]['lcl'] = $lclUnique + $lclEmptyOrDash;
                }
            }

            $firstBl = $bls->first();
            $nomorKontainers = $bls->whereNotNull('nomor_kontainer')
                ->where('nomor_kontainer', '!=', '')
                ->where('nomor_kontainer', '!=', '-')
                ->pluck('nomor_kontainer')
                ->unique()
                ->values()
                ->toArray();

            $normalizeNomorBl = static function ($nomorBl) {
                $nomorBl = trim((string) $nomorBl);

                return preg_replace('/-\d+$/', '', $nomorBl) ?: $nomorBl;
            };

            $containersData = $bls->whereNotNull('nomor_kontainer')
                ->where('nomor_kontainer', '!=', '')
                ->where('nomor_kontainer', '!=', '-')
                ->groupBy(fn ($item) => $normalizeNomorBl($item->nomor_bl).'|'.$item->nomor_kontainer)
                ->map(function ($group) use ($normalizeNomorBl) {
                    $first = $group->first();

                    return [
                        'id' => $first->id,
                        'nomor_bl' => $normalizeNomorBl($first->nomor_bl),
                        'nomor_bl_asli' => $first->nomor_bl,
                        'nomor_kontainer' => $first->nomor_kontainer,
                        'size' => $first->size_kontainer,
                    ];
                })
                ->values()
                ->toArray();

            return response()->json([
                'success' => true,
                'counts' => $counts,
                'fcl_booking' => [
                    '20' => $fclBookingCounts['20'] ?? 0,
                    '40' => $fclBookingCounts['40'] ?? 0,
                ],
                'pelabuhan_asal' => $firstBl ? $firstBl->pelabuhan_asal : null,
                'pelabuhan_tujuan' => $firstBl ? $firstBl->pelabuhan_tujuan : null,
                'pelabuhan_muat' => $firstBl ? $firstBl->pelabuhan_muat : null,
                'pelabuhan_bongkar' => $firstBl ? $firstBl->pelabuhan_bongkar : null,
                'nomor_kontainers' => $nomorKontainers,
                'containers_data' => $containersData,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghitung kontainer: '.$e->getMessage(),
            ], 500);
        }
    }

    private function resolvePerijinanKarantinaSections(array $sections): array
    {
        foreach ($sections as $index => &$section) {
            $section['mode'] = $section['mode'] ?? 'perijinan';

            if ($section['mode'] !== 'karantina') {
                $section['karantina_source_type'] = null;
                $section['karantina_source_id'] = null;
                $section['karantina_nomor_dokumen'] = null;
                $section['karantina_items'] = [];

                continue;
            }

            $karantinaItems = $section['karantina_items'] ?? [];
            if (empty($karantinaItems) && ! empty($section['karantina_source_id'])) {
                $karantinaItems[] = [
                    'source_type' => $section['karantina_source_type'] ?? null,
                    'source_id' => $section['karantina_source_id'],
                    'nominal' => $section['karantina_nominal'] ?? 0,
                ];
            }

            if (empty($karantinaItems)) {
                throw ValidationException::withMessages([
                    "perijinan_sections.{$index}.karantina_items" => 'Tambahkan minimal satu surat jalan atau tanda terima untuk mode Karantina.',
                ]);
            }

            $resolvedItems = [];
            $seenReferences = [];
            $totalKarantina = 0;

            foreach ($karantinaItems as $itemIndex => $item) {
                $sourceType = $item['source_type'] ?? null;
                $sourceId = (int) ($item['source_id'] ?? 0);
                $referenceKey = $sourceType.':'.$sourceId;

                if (! $sourceType || ! $sourceId) {
                    throw ValidationException::withMessages([
                        "perijinan_sections.{$index}.karantina_items.{$itemIndex}.source_id" => 'Pilih surat jalan atau tanda terima pada setiap baris Karantina.',
                    ]);
                }
                if (isset($seenReferences[$referenceKey])) {
                    throw ValidationException::withMessages([
                        "perijinan_sections.{$index}.karantina_items.{$itemIndex}.source_id" => 'Dokumen Karantina yang sama tidak boleh dipilih dua kali.',
                    ]);
                }

                $nomorDokumen = $this->resolveKarantinaNomorDokumen($sourceType, $sourceId);
                if (! $nomorDokumen) {
                    throw ValidationException::withMessages([
                        "perijinan_sections.{$index}.karantina_items.{$itemIndex}.source_id" => 'Dokumen Karantina yang dipilih tidak ditemukan atau sudah tidak tersedia.',
                    ]);
                }

                $nominal = (float) ($item['nominal'] ?? 0);
                if ($nominal <= 0) {
                    throw ValidationException::withMessages([
                        "perijinan_sections.{$index}.karantina_items.{$itemIndex}.nominal" => 'Nominal setiap Biaya Karantina wajib lebih dari 0.',
                    ]);
                }

                $seenReferences[$referenceKey] = true;
                $totalKarantina += $nominal;
                $resolvedItems[] = [
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'nomor_dokumen' => $nomorDokumen,
                    'nominal' => $nominal,
                ];
            }

            $firstItem = $resolvedItems[0];
            $section['karantina_items'] = $resolvedItems;
            $section['karantina_source_type'] = $firstItem['source_type'];
            $section['karantina_source_id'] = $firstItem['source_id'];
            $section['karantina_nomor_dokumen'] = $firstItem['nomor_dokumen'];
            $section['nama_kapal'] = null;
            $section['no_voyage'] = null;
            $section['jumlah_biaya'] = $totalKarantina;
            $section['sub_total'] = $totalKarantina;
            $section['grand_total'] = $totalKarantina;
            $section['items'] = [];
        }
        unset($section);

        return $sections;
    }

    private function resolveKarantinaNomorDokumen(string $sourceType, int $sourceId): ?string
    {
        return match ($sourceType) {
            'surat_jalan' => SuratJalan::find($sourceId)?->no_surat_jalan,
            'tanda_terima_tanpa_surat_jalan' => (function () use ($sourceId) {
                $tandaTerima = TandaTerimaTanpaSuratJalan::find($sourceId);

                return $tandaTerima?->no_tanda_terima ?: $tandaTerima?->nomor_tanda_terima;
            })(),
            'tanda_terima_lcl' => TandaTerimaLcl::find($sourceId)?->nomor_tanda_terima,
            default => null,
        };
    }

    /**
     * Search tanda terima for Biaya Stuffing and Perijinan mode Karantina dropdowns.
     */
    public function searchTandaTerima(Request $request)
    {
        $search = $request->get('search');
        $results = collect();

        // Search TandaTerima (with surat jalan)
        $query1 = TandaTerima::query();
        if ($request->get('context') === 'karantina') {
            $query1->whereNotNull('surat_jalan_id');
        }
        if ($search) {
            $query1->where(function ($q) use ($search) {
                $q->where('no_surat_jalan', 'like', "%{$search}%")
                    ->orWhere('no_kontainer', 'like', "%{$search}%")
                    ->orWhere('pengirim', 'like', "%{$search}%")
                    ->orWhere('penerima', 'like', "%{$search}%")
                    ->orWhere('no_plat', 'like', "%{$search}%");
            });
        }
        $tts = $query1->select('id', 'surat_jalan_id', 'no_surat_jalan', 'no_kontainer', 'pengirim', 'penerima', 'tanggal_surat_jalan')
            ->orderBy('tanggal_surat_jalan', 'desc')
            ->limit(15)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'type' => 'tanda_terima',
                    'karantina_source_type' => 'surat_jalan',
                    'karantina_source_id' => $item->surat_jalan_id,
                    'no_surat_jalan' => $item->no_surat_jalan,
                    'no_kontainer' => $item->no_kontainer,
                    'pengirim' => $item->pengirim,
                    'penerima' => $item->penerima,
                    'tanggal' => $item->tanggal_surat_jalan,
                    'display_text' => $item->no_surat_jalan.' - '.$item->no_kontainer.' - '.$item->pengirim,
                ];
            });
        $results = $results->merge($tts);

        // Search TandaTerimaTanpaSuratJalan
        $query2 = TandaTerimaTanpaSuratJalan::query();
        if ($search) {
            $query2->where(function ($q) use ($search) {
                $q->where('no_tanda_terima', 'like', "%{$search}%")
                    ->orWhere('nomor_tanda_terima', 'like', "%{$search}%")
                    ->orWhere('no_kontainer', 'like', "%{$search}%")
                    ->orWhere('pengirim', 'like', "%{$search}%")
                    ->orWhere('penerima', 'like', "%{$search}%")
                    ->orWhere('no_plat', 'like', "%{$search}%");
            });
        }
        $ttTanpaSJ = $query2->select('id', 'no_tanda_terima', 'nomor_tanda_terima', 'no_kontainer', 'pengirim', 'penerima', 'tanggal_tanda_terima')
            ->orderBy('tanggal_tanda_terima', 'desc')
            ->limit(15)
            ->get()
            ->map(function ($item) {
                $noTT = $item->no_tanda_terima ?: $item->nomor_tanda_terima;

                return [
                    'id' => $item->id,
                    'type' => 'tanda_terima_tanpa_surat_jalan',
                    'no_surat_jalan' => $noTT.' (Tanpa SJ)',
                    'no_kontainer' => $item->no_kontainer,
                    'pengirim' => $item->pengirim,
                    'penerima' => $item->penerima,
                    'tanggal' => $item->tanggal_tanda_terima,
                    'display_text' => $noTT.' - '.$item->no_kontainer.' - '.$item->pengirim.' (Tanpa SJ)',
                ];
            });
        $results = $results->merge($ttTanpaSJ);

        // Search TandaTerimaLcl
        $query3 = TandaTerimaLcl::query();
        if ($search) {
            $query3->where(function ($q) use ($search) {
                $q->where('nomor_tanda_terima', 'like', "%{$search}%")
                    ->orWhere('nama_pengirim', 'like', "%{$search}%")
                    ->orWhere('nama_penerima', 'like', "%{$search}%")
                    ->orWhere('supir', 'like', "%{$search}%")
                    ->orWhere('no_plat', 'like', "%{$search}%");
            });
        }
        $ttLcl = $query3->select('id', 'nomor_tanda_terima', 'nama_pengirim', 'nama_penerima', 'tanggal_tanda_terima')
            ->orderBy('tanggal_tanda_terima', 'desc')
            ->limit(15)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'type' => 'tanda_terima_lcl',
                    'no_surat_jalan' => $item->nomor_tanda_terima.' (LCL)',
                    'no_kontainer' => $item->nomor_kontainer ?: '-',
                    'pengirim' => $item->nama_pengirim,
                    'penerima' => $item->nama_penerima,
                    'tanggal' => $item->tanggal_tanda_terima,
                    'display_text' => $item->nomor_tanda_terima.' - '.$item->nama_pengirim.' (LCL)',
                ];
            });
        $results = $results->merge($ttLcl);

        // Sort by date descending and limit to 30 total results
        $results = $results->sortByDesc('tanggal')->take(30)->values();

        return response()->json($results);
    }

    /**
     * Get details for selected tanda terima
     */
    public function getTandaTerimaDetails(Request $request, $id)
    {
        $type = $request->get('type', 'tanda_terima'); // default to regular tanda_terima

        switch ($type) {
            case 'tanda_terima_tanpa_surat_jalan':
                $tt = TandaTerimaTanpaSuratJalan::find($id);
                if (! $tt) {
                    return response()->json(['success' => false, 'message' => 'Tanda Terima tidak ditemukan'], 404);
                }

                return response()->json([
                    'success' => true,
                    'type' => 'tanda_terima_tanpa_surat_jalan',
                    'data' => [
                        'id' => $tt->id,
                        'no_surat_jalan' => $tt->no_tanda_terima ?: $tt->nomor_tanda_terima,
                        'no_kontainer' => $tt->no_kontainer,
                        'pengirim' => $tt->pengirim,
                        'penerima' => $tt->penerima,
                        'tanggal_surat_jalan' => $tt->tanggal_tanda_terima,
                        'no_plat' => $tt->no_plat,
                        'supir' => $tt->supir,
                    ],
                ]);

            case 'tanda_terima_lcl':
                $tt = TandaTerimaLcl::find($id);
                if (! $tt) {
                    return response()->json(['success' => false, 'message' => 'Tanda Terima LCL tidak ditemukan'], 404);
                }

                return response()->json([
                    'success' => true,
                    'type' => 'tanda_terima_lcl',
                    'data' => [
                        'id' => $tt->id,
                        'no_surat_jalan' => $tt->nomor_tanda_terima,
                        'no_kontainer' => '-',
                        'pengirim' => $tt->nama_pengirim,
                        'penerima' => $tt->nama_penerima,
                        'tanggal_surat_jalan' => $tt->tanggal_tanda_terima,
                        'no_plat' => $tt->no_plat,
                        'supir' => $tt->supir,
                    ],
                ]);

            case 'tanda_terima':
            default:
                $tt = TandaTerima::find($id);
                if (! $tt) {
                    return response()->json(['success' => false, 'message' => 'Tanda Terima tidak ditemukan'], 404);
                }

                return response()->json([
                    'success' => true,
                    'type' => 'tanda_terima',
                    'data' => $tt,
                ]);
        }
    }

    /**
     * Get containers from manifests table by voyage number (for Batam Buruh section)
     */
    public function getManifestContainersByVoyage(Request $request)
    {
        try {
            $voyage = $request->input('voyage');

            if (empty($voyage)) {
                return response()->json([
                    'success' => true,
                    'containers' => [],
                ]);
            }

            $query = DB::table('manifests')
                ->select(
                    'id',
                    'nomor_bl',
                    'nomor_kontainer',
                    'no_seal',
                    'tipe_kontainer',
                    'size_kontainer',
                    'nama_barang',
                    'pengirim',
                    'penerima',
                    'nama_kapal',
                    'no_voyage'
                )
                ->where('no_voyage', $voyage)
                ->whereNotNull('nomor_kontainer')
                ->where('nomor_kontainer', '!=', '');

            $kapal = $request->input('kapal');
            if (! empty($kapal)) {
                $query->where('nama_kapal', 'like', "%{$kapal}%");
            }

            $manifests = $query->orderBy('nomor_kontainer')->get();

            // Buruh Batam selects CARGO per BL; other sections retain their grouping.
            $splitCargoByBl = $request->boolean('split_cargo_by_bl');
            $splitLclByBl = $request->boolean('split_lcl_by_bl');
            $grouped = $manifests->groupBy(function ($item) use ($splitCargoByBl) {
                $number = trim(strtoupper($item->nomor_kontainer));

                return $splitCargoByBl && $number === 'CARGO' ? $number.'|'.$item->id : $number;
            });

            $lclContainerNumbers = [];
            if ($splitLclByBl) {
                $grouped = $grouped->map(function ($items, $number) use (&$lclContainerNumbers) {
                    $byBl = $items->groupBy(fn ($item) => strtoupper(trim((string) $item->nomor_bl)));
                    $isLcl = $byBl->except('')->count() > 1
                        || $items->contains(fn ($item) => stripos($item->tipe_kontainer ?? '', 'lcl') !== false);

                    if (strtoupper(trim($items->first()->nomor_kontainer)) !== 'CARGO' && $isLcl) {
                        $lclContainerNumbers[$number] = true;

                        return $byBl->values();
                    }

                    return collect([$items]);
                })->flatten(1);
            }

            $containers = $grouped->map(function ($items) use ($lclContainerNumbers) {
                $first = $items->first();
                $containerNo = trim(strtoupper($first->nomor_kontainer));

                // Collect unique BL numbers
                $bls = $items->pluck('nomor_bl')->filter()->unique()->values()->all();
                $blText = ! empty($bls) ? implode(', ', $bls) : ($first->nomor_bl ?? '-');

                // Determine container size
                $size = '-';
                foreach ($items as $item) {
                    if (! empty($item->size_kontainer)) {
                        $size = $item->size_kontainer;
                        break;
                    } elseif (stripos($item->tipe_kontainer, '20') !== false) {
                        $size = '20';
                        break;
                    } elseif (stripos($item->tipe_kontainer, '40') !== false) {
                        $size = '40';
                        break;
                    }
                }

                // Collect unique seals
                $seals = $items->pluck('no_seal')->filter()->unique()->values()->all();
                $sealText = ! empty($seals) ? implode(', ', $seals) : ($first->no_seal ?? '-');

                // Collect goods descriptions
                $barangs = $items->pluck('nama_barang')->filter()->unique()->values()->all();
                $barangText = ! empty($barangs) ? implode(', ', $barangs) : ($first->nama_barang ?? '-');

                // Collect shippers and receivers
                $pengirims = $items->pluck('pengirim')->filter()->unique()->values()->all();
                $pengirimText = ! empty($pengirims) ? implode(', ', $pengirims) : ($first->pengirim ?? '-');

                $penerimas = $items->pluck('penerima')->filter()->unique()->values()->all();
                $penerimaText = ! empty($penerimas) ? implode(', ', $penerimas) : ($first->penerima ?? '-');

                $isLcl = isset($lclContainerNumbers[$containerNo]) || count($items) > 1 || stripos($first->tipe_kontainer ?? '', 'lcl') !== false;

                return [
                    'id' => $first->id,
                    'bl_id' => $first->id,
                    'manifest_ids' => $items->pluck('id')->all(),
                    'no_bl' => $blText,
                    'nomor_kontainer' => $containerNo,
                    'no_seal' => $sealText,
                    'tipe_kontainer' => $isLcl ? 'LCL' : ($first->tipe_kontainer ?? '-'),
                    'size' => $size,
                    'size_kontainer' => $size,
                    'nama_barang' => $barangText,
                    'pengirim' => $pengirimText,
                    'penerima' => $penerimaText,
                    'is_lcl' => $isLcl,
                    'total_bl' => count($bls),
                    'display_text' => $containerNo.($size !== '-' ? ' ('.$size.')' : '').($isLcl ? ' [LCL - '.count($bls).' BL]' : ''),
                ];
            })->values();

            if ($request->boolean('exclude_invoiced_buruh_batam')) {
                $usedManifestIds = [];
                $usedContainerNumbers = [];
                $details = \App\Models\BiayaKapalBuruhBatam::query()
                    ->where('voyage', $voyage)
                    ->whereHas('biayaKapal')
                    ->when($request->integer('editing_biaya_kapal_id'), fn ($query, $id) => $query->where('biaya_kapal_id', '!=', $id))
                    ->get(['kontainer_ids']);

                foreach ($details as $detail) {
                    foreach ($detail->kontainer_ids ?? [] as $item) {
                        if (! empty($item['bl_id'])) {
                            $usedManifestIds[(string) $item['bl_id']] = true;
                        }
                        $number = strtoupper(trim($item['nomor_kontainer'] ?? ''));
                        // CARGO represents separate BLs, not a shared physical container.
                        if ($number !== '' && $number !== 'CARGO' && (! isset($lclContainerNumbers[$number]) || empty($item['bl_id']))) {
                            $usedContainerNumbers[$number] = true;
                        }
                    }
                }

                $containers = $containers->reject(function ($container) use ($usedManifestIds, $usedContainerNumbers) {
                    if (isset($usedContainerNumbers[$container['nomor_kontainer']])) {
                        return true;
                    }
                    foreach ($container['manifest_ids'] as $manifestId) {
                        if (isset($usedManifestIds[(string) $manifestId])) {
                            return true;
                        }
                    }

                    return false;
                })->values();
            }

            return response()->json([
                'success' => true,
                'containers' => $containers,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data kontainer dari manifest: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get containers from bls table by voyage number (for THC section)
     */
    public function getContainersByVoyage(Request $request)
    {
        try {
            $voyage = $request->input('voyage');

            if (empty($voyage)) {
                return response()->json([
                    'success' => true,
                    'containers' => [],
                ]);
            }

            $containers = DB::table('bls')
                ->select(
                    'id',
                    'nomor_bl',
                    'nomor_kontainer',
                    'no_seal',
                    'tipe_kontainer',
                    'size_kontainer',
                    'nama_barang',
                    'pengirim',
                    'penerima'
                )
                ->where('no_voyage', $voyage)
                ->whereNotNull('nomor_kontainer')
                ->where('nomor_kontainer', '!=', '')
                ->orderBy('nomor_kontainer')
                ->get()
                ->map(function ($bl) {
                    return [
                        'id' => $bl->id,
                        'bl_id' => $bl->id,
                        'no_bl' => $bl->nomor_bl ?? '-',
                        'nomor_kontainer' => $bl->nomor_kontainer,
                        'no_seal' => $bl->no_seal ?? '-',
                        'tipe_kontainer' => $bl->tipe_kontainer ?? '-',
                        'size' => $bl->size_kontainer ?? '-',
                        'size_kontainer' => $bl->size_kontainer ?? '-',
                        'nama_barang' => $bl->nama_barang ?? '-',
                        'pengirim' => $bl->pengirim ?? '-',
                        'penerima' => $bl->penerima ?? '-',
                        'display_text' => $bl->nomor_kontainer.($bl->size_kontainer ? ' ('.$bl->size_kontainer.')' : ''),
                    ];
                });

            return response()->json([
                'success' => true,
                'containers' => $containers,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data kontainer: '.$e->getMessage(),
            ], 500);
        }
    }

    private function cleanDecimal($value)
    {
        if ($value === null || $value === '') {
            return 0;
        }
        if (is_numeric($value)) {
            return (float) $value;
        }
        $value = (string) $value;
        // If it contains both dot and comma
        if (str_contains($value, '.') && str_contains($value, ',')) {
            if (strrpos($value, ',') > strrpos($value, '.')) {
                return (float) str_replace(',', '.', str_replace('.', '', $value));
            } else {
                return (float) str_replace(',', '', $value);
            }
        }
        // If it contains only comma
        if (str_contains($value, ',') && ! str_contains($value, '.')) {
            return (float) str_replace(',', '.', $value);
        }
        // If it contains only dot
        if (str_contains($value, '.') && ! str_contains($value, ',')) {
            if (substr_count($value, '.') > 1) {
                return (float) str_replace('.', '', $value);
            }

            // For a single dot, treat as decimal point
            return (float) $value;
        }

        return (float) $value;
    }

    /**
     * Export Biaya Buruh (KB024) to Excel.
     */
    public function exportBuruhRange(Request $request)
    {
        $request->validate([
            'lokasi' => 'nullable|in:jakarta,batam',
            'tanggal_mulai' => 'required|date',
            'tanggal_akhir' => 'required|date|after_or_equal:tanggal_mulai',
        ]);

        $biayaKapals = BiayaKapal::with([
            'klasifikasiBiaya',
            'barangDetails.pricelistBuruh',
            'tenagaKerjaDetails.buruh',
            'bank',
        ])
            ->where('jenis_biaya', 'KB024')
            ->when($request->filled('lokasi'), function ($query) use ($request) {
                $query->where('lokasi', $request->lokasi);
            })
            ->whereBetween('tanggal', [$request->tanggal_mulai, $request->tanggal_akhir])
            ->orderBy('tanggal', 'asc')
            ->get();

        if ($biayaKapals->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data Biaya Buruh pada lokasi dan rentang tanggal yang dipilih.');
        }

        $filename = 'biaya-buruh-range-'.$request->tanggal_mulai.'-sd-'.$request->tanggal_akhir.'.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\BiayaBuruhRangeExport($biayaKapals, $request->tanggal_mulai, $request->tanggal_akhir), $filename);
    }

    public function exportBuruh($id)
    {
        $biayaKapal = BiayaKapal::with([
            'klasifikasiBiaya',
            'barangDetails.pricelistBuruh',
            'tenagaKerjaDetails.buruh',
            'bank',
        ])->findOrFail($id);

        if ($biayaKapal->jenis_biaya !== 'KB024') {
            return redirect()->back()->with('error', 'Ekspor Excel hanya didukung untuk jenis Biaya Buruh.');
        }

        $filename = 'biaya-buruh-'.\Illuminate\Support\Str::slug($biayaKapal->nomor_invoice).'.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\BiayaBuruhExport($biayaKapal), $filename);
    }

    private function syncKapalVoyage($biayaKapal, $request)
    {
        $kapalList = is_array($biayaKapal->nama_kapal) ? $biayaKapal->nama_kapal : [];
        $voyageList = is_array($biayaKapal->no_voyage) ? $biayaKapal->no_voyage : [];

        $sectionKeys = [
            'kapal_sections', 'air', 'tkbm_sections', 'operasional_sections',
            'trucking_sections', 'stuffing_sections', 'thc_sections', 'freight_sections',
            'lolo_sections', 'storage_sections', 'demurrage_sections', 'labuh_tambat',
            'meratus', 'temas', 'tanto', 'nota_retur_sections', 'klaim_sections',
        ];

        foreach ($sectionKeys as $key) {
            if ($request->has($key) && is_array($request->$key)) {
                foreach ($request->$key as $item) {
                    if (! empty($item['kapal'])) {
                        $kapalList[] = $item['kapal'];
                    }
                    if (! empty($item['voyage'])) {
                        $voyageList[] = $item['voyage'];
                    }
                }
            }
        }

        $specialKeys = ['perlengkapan_sections', 'perijinan_sections'];
        foreach ($specialKeys as $key) {
            if ($request->has($key) && is_array($request->$key)) {
                foreach ($request->$key as $item) {
                    if (! empty($item['nama_kapal'])) {
                        $kapalList[] = $item['nama_kapal'];
                    }
                    if (! empty($item['no_voyage'])) {
                        $voyageList[] = $item['no_voyage'];
                    }
                }
            }
        }

        $kapalList = array_values(array_unique(array_filter($kapalList)));
        $voyageList = array_values(array_unique(array_filter($voyageList)));

        if (! empty($kapalList) || ! empty($voyageList)) {
            $biayaKapal->update([
                'nama_kapal' => ! empty($kapalList) ? $kapalList : null,
                'no_voyage' => ! empty($voyageList) ? $voyageList : null,
            ]);
        }
    }

    /**
     * Get distinct pengirim list from manifests
     */
    public function searchPengirim(Request $request)
    {
        $search = $request->get('q', '');

        $query = \App\Models\Manifest::select('pengirim')
            ->distinct()
            ->whereNotNull('pengirim')
            ->where('pengirim', '!=', '');

        if ($search) {
            $query->where('pengirim', 'like', "%{$search}%");
        }

        $pengirim = $query->orderBy('pengirim')
            ->take(20)
            ->get()
            ->map(function ($item) {
                return ['id' => $item->pengirim, 'text' => $item->pengirim];
            });

        return response()->json($pengirim);
    }

    /**
     * Get manifest data for Buruh Bongkar
     */
    public function getManifestBuruhBongkar(Request $request)
    {
        $pengirim = $request->get('pengirim');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        if (! $pengirim || ! $startDate || ! $endDate) {
            return response()->json(['data' => []]);
        }

        $kapal = $request->get('kapal');
        $voyage = $request->get('voyage');
        $kontainer = $request->get('kontainer');

        $query = \App\Models\Manifest::with(['suratJalanBongkaran', 'suratJalanBongkaranBatam'])
            ->where('pengirim', $pengirim)
            ->whereBetween('tanggal_berangkat', [$startDate, $endDate]);

        if ($kapal) {
            $query->where('nama_kapal', 'like', "%{$kapal}%");
        }

        if ($voyage) {
            $query->where('no_voyage', 'like', "%{$voyage}%");
        }

        if ($kontainer) {
            $query->where('nomor_kontainer', 'like', "%{$kontainer}%");
        }

        $manifests = $query->orderBy('tanggal_berangkat', 'desc')->get();

        $data = $manifests->map(function ($manifest) {
            $suratJalan = '-';
            $tipe = null;

            if ($manifest->suratJalanBongkaran) {
                $suratJalan = $manifest->suratJalanBongkaran->nomor_surat_jalan;
                $tipe = 'regular';
            } elseif ($manifest->suratJalanBongkaranBatam) {
                $suratJalan = $manifest->suratJalanBongkaranBatam->nomor_surat_jalan;
                $tipe = 'batam';
            }

            return [
                'id' => $manifest->id,
                'nomor_kontainer' => $manifest->nomor_kontainer,
                'no_voyage' => $manifest->no_voyage,
                'surat_jalan' => $suratJalan,
                'surat_jalan_tipe' => $tipe,
                'tanggal_berangkat' => $manifest->tanggal_berangkat ? $manifest->tanggal_berangkat->format('d-m-Y') : '-',
            ];
        });

        return response()->json(['data' => $data]);
    }

    /**
     * Export Valuasi Biaya Kapal (Excel / Print)
     */
    public function exportValuasi(Request $request)
    {
        $request->validate([
            'tanggal_mulai' => 'required|date',
            'tanggal_akhir' => 'required|date|after_or_equal:tanggal_mulai',
            'action' => 'required|in:print,excel',
        ]);

        $relationsToFilter = [
            'barangDetails', 'airDetails', 'tkbmDetails', 'operasionalDetails',
            'truckingDetails', 'stuffingDetails', 'perlengkapanDetails',
            'labuhTambatDetails', 'oppOptDetails', 'thcDetails', 'loloDetails',
            'storageDetails', 'freightDetails', 'perijinanDetails', 'meratusDetails',
            'demurrageDetails', 'notaReturDetails', 'tenagaKerjaDetails', 'dokumens',
        ];

        $query = BiayaKapal::with(array_merge(['klasifikasiBiaya', 'vendor'], $relationsToFilter))
            ->whereBetween('tanggal', [$request->tanggal_mulai, $request->tanggal_akhir]);

        if ($request->filled('kapal')) {
            $kapal = $request->kapal;
            $query->where(function ($q) use ($kapal) {
                $q->whereJsonContains('nama_kapal', $kapal)
                    ->orWhere('nama_kapal', 'like', "%\"{$kapal}\"%")
                    ->orWhere('nama_kapal', 'like', "%{$kapal}%");
            });
        }

        $isAirTawarOnly = false;
        if ($request->filled('jenis_biaya')) {
            if ($request->jenis_biaya === 'KB035_air_tawar') {
                $query->where('jenis_biaya', 'KB035');
                $isAirTawarOnly = true;
            } else {
                $query->where('jenis_biaya', $request->jenis_biaya);
            }
        }

        $biayaKapals = $query->orderBy('tanggal', 'asc')->get();

        if ($biayaKapals->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data valuasi biaya pada filter tersebut.');
        }

        if ($request->filled('kapal') || $isAirTawarOnly) {
            $kapalLower = $request->filled('kapal') ? strtolower(trim($request->kapal)) : null;
            $normalizedRequestKapal = $kapalLower ? preg_replace('/[^a-z0-9]/', '', $kapalLower) : null;

            foreach ($biayaKapals as $biaya) {
                $isJoint = is_array($biaya->nama_kapal) && count($biaya->nama_kapal) > 1;

                if (($normalizedRequestKapal && $isJoint) || $isAirTawarOnly) {
                    $shipNominal = 0;
                    $shipVendor = null;
                    foreach ($relationsToFilter as $rel) {
                        if ($biaya->relationLoaded($rel) && $biaya->{$rel}) {
                            $filtered = $biaya->{$rel}->filter(function ($detail) use ($normalizedRequestKapal, $isAirTawarOnly) {
                                $kapalMatch = true;
                                if ($normalizedRequestKapal) {
                                    $dKapal = isset($detail->kapal) ? preg_replace('/[^a-z0-9]/', '', strtolower(trim($detail->kapal))) : '';
                                    $kapalMatch = ($dKapal === $normalizedRequestKapal || ($dKapal !== '' && $normalizedRequestKapal !== '' && (str_contains($dKapal, $normalizedRequestKapal) || str_contains($normalizedRequestKapal, $dKapal))));
                                }

                                $airTawarMatch = true;
                                if ($isAirTawarOnly) {
                                    $tipe = isset($detail->type_keterangan) ? strtolower(trim($detail->type_keterangan)) : '';
                                    if (! str_contains($tipe, 'air') && ! str_contains($tipe, 'galon')) {
                                        $airTawarMatch = false;
                                    }
                                }

                                return $kapalMatch && $airTawarMatch;
                            });

                            foreach ($filtered as $item) {
                                if (isset($item->grand_total)) {
                                    $shipNominal += $item->grand_total;
                                } elseif (isset($item->total_nominal)) {
                                    $shipNominal += $item->total_nominal;
                                } elseif (isset($item->total_biaya)) {
                                    $shipNominal += $item->total_biaya;
                                } elseif (isset($item->sub_total)) {
                                    $shipNominal += $item->sub_total;
                                } elseif (isset($item->nominal)) {
                                    $shipNominal += $item->nominal;
                                }

                                if (empty($shipVendor)) {
                                    if (isset($item->vendor)) {
                                        $shipVendor = $item->vendor;
                                        if (is_object($shipVendor) && isset($shipVendor->nama)) {
                                            $shipVendor = $shipVendor->nama;
                                        }
                                    } elseif (isset($item->nama_vendor)) {
                                        $shipVendor = $item->nama_vendor;
                                    }
                                }
                            }
                        }
                    }

                    if ($isAirTawarOnly && $shipNominal == 0) {
                        $biaya->is_empty_air = true;
                    } else {
                        if ($shipNominal > 0 || $isAirTawarOnly) {
                            $biaya->nominal = $shipNominal;
                        }
                        if (! empty($shipVendor)) {
                            $biaya->dynamic_vendor = is_string($shipVendor) ? $shipVendor : '-';
                        }
                        if ($isAirTawarOnly) {
                            $biaya->jenis_biaya_override = 'Biaya Agen (Khusus Air Tawar)';
                        }
                    }
                } elseif ($normalizedRequestKapal && ! $isJoint) {
                    // For single ship invoice, also try to find vendor from details if header doesn't have it
                    if (! $biaya->vendor && ! $biaya->nama_vendor) {
                        $shipVendor = null;
                        foreach ($relationsToFilter as $rel) {
                            if ($biaya->relationLoaded($rel) && $biaya->{$rel}) {
                                foreach ($biaya->{$rel} as $item) {
                                    if (empty($shipVendor)) {
                                        if (isset($item->vendor)) {
                                            $shipVendor = $item->vendor;
                                            if (is_object($shipVendor) && isset($shipVendor->nama)) {
                                                $shipVendor = $shipVendor->nama;
                                            }
                                        } elseif (isset($item->nama_vendor)) {
                                            $shipVendor = $item->nama_vendor;
                                        }
                                    }
                                }
                            }
                        }
                        if (! empty($shipVendor)) {
                            $biaya->dynamic_vendor = is_string($shipVendor) ? $shipVendor : '-';
                        }
                    }
                }
            }
        }

        $biayaKapals = $biayaKapals->reject(function ($biaya) {
            return isset($biaya->is_empty_air) && $biaya->is_empty_air;
        });

        if ($request->action === 'excel') {
            return \Excel::download(new \App\Exports\ValuasiBiayaKapalExport($request->kapal, $request->jenis_biaya, $request->tanggal_mulai, $request->tanggal_akhir, $biayaKapals), 'valuasi-biaya-kapal-'.date('Ymd').'.xlsx');
        }

        return view('biaya-kapal.valuasi-print', compact('biayaKapals', 'request'));
    }

    /**
     * Round PPh once for each ship group, then allocate it to its vendor rows.
     */
    private function calculateTruckingPphAllocations(array $sections): array
    {
        $groups = [];
        foreach ($sections as $index => $section) {
            if (empty($section['kapal']) && empty($section['nama_vendor'])) {
                continue;
            }

            $groups[$section['group_index'] ?? $index][$index] = $section;
        }

        $allocations = [];
        foreach ($groups as $group) {
            $first = reset($group);
            $percent = (float) ($first['pph_percent'] ?? 2);
            $groupBase = array_sum(array_map(
                fn ($section) => (float) ($section['subtotal'] ?? 0) + (float) ($section['adjustment'] ?? 0),
                $group
            ));
            $remainingPph = round($groupBase * $percent / 100);
            $lastIndex = array_key_last($group);

            foreach ($group as $index => $section) {
                $sectionBase = (float) ($section['subtotal'] ?? 0) + (float) ($section['adjustment'] ?? 0);
                $pph = $index === $lastIndex ? $remainingPph : round($sectionBase * $percent / 100);
                $allocations[$index] = ['pph' => $pph, 'percent' => $percent];
                $remainingPph -= $pph;
            }
        }

        return $allocations;
    }

    /**
     * Record dooring as a container movement into the Tanjung Pinang customer warehouse.
     * The history model synchronizes the current warehouse on Kontainer and StockKontainer.
     */
    private function recordTruckingDooringMovements(BiayaKapal $biayaKapal, array $section): void
    {
        $doorDates = $section['container_dooring_dates'] ?? [];
        if (! is_array($doorDates) || $doorDates === []) {
            return;
        }

        $selectedManifestIds = array_map('strval', $section['no_bl'] ?? []);
        $marker = '[BiayaKapalTruckingDooring:'.$biayaKapal->id.']';
        $warehouse = null;

        foreach ($doorDates as $manifestId => $doorDate) {
            if (blank($doorDate)) {
                continue;
            }

            if (! in_array((string) $manifestId, $selectedManifestIds, true)) {
                throw ValidationException::withMessages([
                    'trucking_sections' => 'Tanggal dooring hanya dapat diisi untuk kontainer yang dipilih pada vendor trucking tersebut.',
                ]);
            }

            $manifest = Manifest::query()
                ->whereKey($manifestId)
                ->where('no_voyage', $section['voyage'] ?? null)
                ->first();

            if (! $manifest) {
                throw ValidationException::withMessages([
                    'trucking_sections' => 'Manifest untuk tanggal dooring tidak ditemukan pada voyage yang dipilih.',
                ]);
            }

            $containerNumber = trim((string) $manifest->nomor_kontainer);
            if ($containerNumber === '') {
                continue;
            }

            $existingMovement = \App\Models\HistoryKontainer::query()
                ->where('nomor_kontainer', $containerNumber)
                ->where('keterangan', 'like', '%'.$marker.'%')
                ->first();

            if ($existingMovement) {
                if ($existingMovement->tanggal_kegiatan->toDateString() === (string) $doorDate) {
                    continue;
                }

                throw ValidationException::withMessages([
                    'trucking_sections' => "Kontainer {$containerNumber} memiliki lebih dari satu tanggal dooring dalam biaya kapal ini.",
                ]);
            }

            $warehouse ??= \App\Models\Gudang::query()
                ->whereRaw('LOWER(TRIM(nama_gudang)) = ?', ['gudang customer tanjung pinang'])
                ->first();

            if (! $warehouse) {
                throw ValidationException::withMessages([
                    'trucking_sections' => 'Gudang "Gudang Customer Tanjung Pinang" belum terdaftar di master gudang.',
                ]);
            }

            $rentalContainer = \App\Models\Kontainer::query()
                ->where('nomor_seri_gabungan', $containerNumber)
                ->orderByDesc('id')
                ->first();
            $stockContainer = \App\Models\StockKontainer::query()
                ->where('nomor_seri_gabungan', $containerNumber)
                ->orderByDesc('id')
                ->first();

            if (! $rentalContainer && ! $stockContainer) {
                throw ValidationException::withMessages([
                    'trucking_sections' => "Kontainer {$containerNumber} belum terdaftar pada master kontainer atau stock kontainer.",
                ]);
            }

            $previousHistory = \App\Models\HistoryKontainer::query()
                ->where('nomor_kontainer', $containerNumber)
                ->whereDate('tanggal_kegiatan', '<=', $doorDate)
                ->orderByDesc('tanggal_kegiatan')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->first();

            \App\Models\HistoryKontainer::create([
                'nomor_kontainer' => $containerNumber,
                'tipe_kontainer' => $stockContainer?->tipe_kontainer ?? $rentalContainer?->tipe_kontainer,
                'jenis_kegiatan' => 'Masuk',
                'tanggal_kegiatan' => $doorDate,
                'asal_gudang_id' => $previousHistory?->gudang_id ?? $stockContainer?->gudangs_id ?? $rentalContainer?->gudangs_id,
                'gudang_id' => $warehouse->id,
                'keterangan' => 'Dooring masuk ke Gudang Customer Tanjung Pinang (Biaya Kapal '.$biayaKapal->nomor_invoice.') '.$marker,
                'created_by' => auth()->id(),
            ]);
        }
    }

    /**
     * Calculate trucking costs by container size from the selected manifests.
     * The values from the browser are intentionally not used as the source of truth.
     */
    private function truckingTariffKey(?string $size, ?string $type = null): string
    {
        $normalizedType = strtolower(trim((string) $type));
        $normalizedSize = strtolower(trim((string) $size));

        if (str_contains($normalizedType, 'lcl') || str_contains($normalizedSize, 'lcl')) {
            return 'lcl';
        }

        if (str_contains($normalizedType, 'cargo') || str_contains($normalizedSize, 'cargo')) {
            return 'cargo';
        }

        return preg_replace('/\D/', '', $normalizedSize) ?? '';
    }

    private function calculateTruckingContainerTotals(array $section): array
    {
        if (strtoupper(trim((string) ($section['nama_vendor'] ?? ''))) === 'CARGO') {
            return ['20ft' => 0, '40ft' => 0, 'subtotal' => 0, 'adjustments' => []];
        }

        $containerIds = collect($section['no_bl'] ?? [])
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($containerIds->isEmpty() || empty($section['nama_vendor'])) {
            return ['20ft' => 0, '40ft' => 0, 'subtotal' => 0, 'adjustments' => []];
        }

        $prices = \App\Models\MasterPricelistBiayaTrucking::query()
            ->where('status', 'aktif')
            ->where('nama_vendor', $section['nama_vendor'])
            ->get()
            ->keyBy(fn ($price) => $this->truckingTariffKey($price->size));

        $adjustments = collect($section['container_adjustments'] ?? [])
            ->mapWithKeys(fn ($value, $id) => [(string) $id => is_numeric($value) ? (float) $value : 0]);
        $totals = ['20ft' => 0, '40ft' => 0, 'subtotal' => 0, 'adjustments' => []];
        DB::table('manifests')
            ->whereIn('id', $containerIds)
            ->get(['id', 'size_kontainer', 'tipe_kontainer'])
            ->each(function ($manifest) use (&$totals, $prices, $adjustments) {
                $size = preg_replace('/\\D/', '', (string) $manifest->size_kontainer);
                $tariffKey = $this->truckingTariffKey($manifest->size_kontainer, $manifest->tipe_kontainer);
                $baseCost = isset($prices[$tariffKey])
                    ? (float) $prices[$tariffKey]->biaya
                    : ($tariffKey === 'lcl' ? 500000 : 0);
                $adjustment = (float) ($adjustments[(string) $manifest->id] ?? 0);
                $cost = max(0, $baseCost + $adjustment);

                if ($adjustment !== 0.0) {
                    $totals['adjustments'][(string) $manifest->id] = $adjustment;
                }

                $totals['subtotal'] += $cost;

                if ($size === '20') {
                    $totals['20ft'] += $cost;
                } elseif ($size === '40') {
                    $totals['40ft'] += $cost;
                }
            });

        return $totals;
    }

    private function pelindoManifestVoyages()
    {
        return Manifest::query()->select('nama_kapal', 'no_voyage')
            ->whereNotNull('nama_kapal')->where('nama_kapal', '!=', '')
            ->whereNotNull('no_voyage')->where('no_voyage', '!=', '')
            ->distinct()->orderBy('nama_kapal')->get()
            ->groupBy(fn ($row) => strtoupper(trim(preg_replace('/\s+/', ' ', str_replace('.', '', $row->nama_kapal)))))
            ->flatMap(function ($rows) {
                $ship = $rows->first()->nama_kapal;
                return collect(\App\Helpers\VoyageHelper::newestFirst($rows->pluck('no_voyage')->all()))
                    ->map(fn ($voyage) => (object) ['nama_kapal' => $ship, 'no_voyage' => $voyage]);
            })->values();
    }

}

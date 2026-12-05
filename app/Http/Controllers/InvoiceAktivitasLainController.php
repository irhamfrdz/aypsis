<?php

namespace App\Http\Controllers;

use App\Models\InvoiceAktivitasLain;
use App\Models\Karyawan;
use App\Models\Mobil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceAktivitasLainController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = InvoiceAktivitasLain::query()->with(['klasifikasiBiaya', 'klasifikasiBiayaUmum', 'listrikData']);

        // Filter by nomor_invoice
        if ($request->filled('nomor_invoice')) {
            $query->where('nomor_invoice', 'like', '%'.$request->nomor_invoice.'%');
        }

        // Filter by jenis_aktivitas
        if ($request->filled('jenis_aktivitas')) {
            $query->where('jenis_aktivitas', 'like', '%'.$request->jenis_aktivitas.'%');
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Order by latest
        $query->orderBy('created_at', 'desc');

        // Paginate results
        $invoices = $query->paginate(20)->withQueryString();

        return view('invoice-aktivitas-lain.index', compact('invoices'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $karyawans = Karyawan::orderBy('nama_lengkap', 'asc')->get();
        $mobils = Mobil::orderBy('nomor_polisi', 'asc')->get();

        // Get voyages from both bls and pergerakan_kapal tables
        $voyagesBl = DB::table('bls')
            ->select('no_voyage as voyage', 'nama_kapal')
            ->whereNotNull('no_voyage')
            ->where('no_voyage', '!=', '')
            ->distinct()
            ->orderBy('no_voyage')
            ->get();

        $voyagesPergerakan = DB::table('pergerakan_kapal')
            ->select('voyage', 'nama_kapal')
            ->whereNotNull('voyage')
            ->where('voyage', '!=', '')
            ->distinct()
            ->orderBy('voyage')
            ->get();

        // Combine and deduplicate voyages
        $allVoyages = collect();

        foreach ($voyagesBl as $voyage) {
            $allVoyages->push((object) [
                'voyage' => $voyage->voyage,
                'nama_kapal' => $voyage->nama_kapal,
                'source' => 'BL',
            ]);
        }

        foreach ($voyagesPergerakan as $voyage) {
            // Only add if not already exists
            $exists = $allVoyages->where('voyage', $voyage->voyage)
                ->where('nama_kapal', $voyage->nama_kapal)
                ->first();
            if (! $exists) {
                $allVoyages->push((object) [
                    'voyage' => $voyage->voyage,
                    'nama_kapal' => $voyage->nama_kapal,
                    'source' => 'Pergerakan Kapal',
                ]);
            }
        }

        $voyages = $allVoyages->sortBy('voyage')->values();
        $pbmKapals = \App\Models\MasterKapal::pluck('nama_kapal')
            ->merge($voyages->pluck('nama_kapal'))->filter()->unique()->sort()->values();

        // Get surat jalans for adjustment payments from surat_jalans table
        $suratJalansRegular = DB::table('surat_jalans')
            ->select(
                'id',
                'no_surat_jalan',
                'tujuan_pengiriman',
                'uang_jalan',
                DB::raw("'regular' as source")
            )
            ->whereNotNull('no_surat_jalan')
            ->where('no_surat_jalan', '!=', '')
            ->get();

        // Get surat jalans for adjustment payments from surat_jalan_bongkarans table
        $suratJalansBongkar = DB::table('surat_jalan_bongkarans')
            ->select(
                'id',
                DB::raw('nomor_surat_jalan as no_surat_jalan'),
                'tujuan_pengiriman',
                'uang_jalan',
                DB::raw("'bongkar' as source")
            )
            ->whereNotNull('nomor_surat_jalan')
            ->where('nomor_surat_jalan', '!=', '')
            ->get();

        // Combine both surat jalans
        $suratJalans = $suratJalansRegular->merge($suratJalansBongkar)
            ->sortBy('no_surat_jalan')
            ->values();

        // Get BLs for pembayaran kapal
        $bls = DB::table('bls')
            ->select('id', 'nomor_bl', 'nomor_kontainer', 'no_seal', 'no_voyage', 'pengirim')
            ->whereNotNull('nomor_bl')
            ->where('nomor_bl', '!=', '')
            ->orderBy('nomor_bl')
            ->get();

        // Get klasifikasi biaya for pembayaran kapal
        $klasifikasiBiayas = DB::table('klasifikasi_biayas')
            ->select('id', 'nama')
            ->where('is_active', true)
            ->orderBy('nama')
            ->get();

        // Get pricelist buruh for pembayaran kapal with klasifikasi biaya "buruh"
        $pricelistBuruh = DB::table('pricelist_buruh')
            ->select('id', 'barang', 'size', 'tipe', 'tarif')
            ->where('is_active', true)
            ->orderBy('barang')
            ->get();

        // Get pricelist biaya dokumen for klasifikasi biaya "biaya dokumen"
        $pricelistBiayaDokumen = DB::table('pricelist_biaya_dokumen')
            ->select('id', 'nama_vendor', 'biaya')
            ->where('status', 'aktif')
            ->orderBy('nama_vendor')
            ->get();

        // Get list of penerima from karyawan for detail pembayaran dropdown
        $penerimaList = Karyawan::orderBy('nama_lengkap', 'asc')
            ->pluck('nama_lengkap')
            ->unique()
            ->values()
            ->toArray();

        // Get akun COA for biaya listrik
        $akunCoas = DB::table('akun_coa')
            ->select('id', 'nomor_akun', 'nama_akun')
            ->orderBy('nomor_akun')
            ->get();

        // Get latest LWBP Lama value
        $latestLwbpLama = \App\Models\MasterLwbpLama::where('status', 'active')->orderBy('created_at', 'desc')->first();
        $latestLwbpValue = $latestLwbpLama ? $latestLwbpLama->biaya : 0;

        // Get alat berat for utilities
        $alatBerats = \App\Models\AlatBerat::where('status', 'active')->orderBy('nama')->get();

        $banks = \App\Models\Bank::all();

        return view('invoice-aktivitas-lain.create', compact('karyawans', 'mobils', 'voyages', 'suratJalans', 'bls', 'klasifikasiBiayas', 'pricelistBuruh', 'pricelistBiayaDokumen', 'penerimaList', 'akunCoas', 'latestLwbpValue', 'alatBerats', 'banks', 'pbmKapals'));
    }

    /**
     * Get next invoice number (AJAX endpoint)
     */
    public function getNextInvoiceNumber()
    {
        try {
            $now = now();
            $month = $now->format('m');
            $year = $now->format('y');
            $prefix = "IAL-{$month}-{$year}-";

            // Get last invoice number for current month and year
            $lastInvoice = InvoiceAktivitasLain::where('nomor_invoice', 'like', $prefix.'%')
                ->orderBy('nomor_invoice', 'desc')
                ->first();

            if ($lastInvoice) {
                // Extract running number from last invoice
                $lastNumber = substr($lastInvoice->nomor_invoice, -6);
                $nextNumber = str_pad((int) $lastNumber + 1, 6, '0', STR_PAD_LEFT);
            } else {
                // First invoice of the month
                $nextNumber = '000001';
            }

            $invoiceNumber = $prefix.$nextNumber;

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

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Clean up numeric fields - remove currency formatting
        $inputs = $request->all();
        $fieldsToClean = [
            'sub_total_labuh',
            'pph_labuh',
            'total',
            'pph',
            'ppn',
            'grand_total',
            'subtotal',
            'lwbp_baru',
            'lwbp_lama',
            'lwbp',
            'wbp',
            'lwbp_tarif',
            'wbp_tarif',
            'tarif_1',
            'tarif_2',
            'biaya_beban',
            'ppju',
            'dpp',
            'nominal',
            'pph',
            'biaya_materai',
            'biaya_adjustment',
            'pbm_biaya_adjustment',
            'nominal_bayar',
            'biaya_admin',
        ];

        foreach ($fieldsToClean as $field) {
            if (isset($inputs[$field]) && is_string($inputs[$field])) {
                $inputs[$field] = str_replace(['.', ','], '', $inputs[$field]);
            }
        }

        // Handle nested arrays cleaning
        if (isset($inputs['biaya_listrik']) && is_array($inputs['biaya_listrik'])) {
            foreach ($inputs['biaya_listrik'] as &$item) {
                foreach ($item as $key => $value) {
                    if (is_string($value) && in_array($key, ['nominal_debit', 'nominal_kredit', 'lwbp_baru', 'lwbp_lama', 'lwbp', 'wbp', 'lwbp_tarif', 'wbp_tarif', 'tarif_1', 'tarif_2', 'biaya_beban', 'ppju', 'dpp', 'pph', 'grand_total'])) {
                        $item[$key] = str_replace(['.', ','], '', $value);
                    }
                }
            }
        }

        if (isset($inputs['biaya_utilities_detail']) && is_array($inputs['biaya_utilities_detail'])) {
            foreach ($inputs['biaya_utilities_detail'] as &$item) {
                foreach ($item as $key => $value) {
                    if (is_string($value) && in_array($key, ['jumlah_periode', 'tarif_satuan', 'dpp', 'pph', 'ppn', 'grand_total'])) {
                        $item[$key] = str_replace(['.', ','], '', $value);
                    }
                }
            }
        }

        $request->merge($inputs);
        // Check if this is utilities or listrik or PBM invoice
        $isUtilities = false;
        $isBiayaListrik = false;
        $isPBM = false;
        if ($request->has('klasifikasi_biaya_umum_id')) {
            $klasifikasiBiaya = \App\Models\KlasifikasiBiaya::find($request->klasifikasi_biaya_umum_id);
            if ($klasifikasiBiaya) {
                if (stripos($klasifikasiBiaya->nama, 'utilities') !== false) {
                    $isUtilities = true;
                }
                if (stripos($klasifikasiBiaya->nama, 'listrik') !== false) {
                    $isBiayaListrik = true;
                }
                if (stripos($klasifikasiBiaya->nama, 'pbm') !== false) {
                    $isPBM = true;
                }
            }
        }

        // Conditional validation rules
        $totalValidation = 'required|numeric|min:0';
        if ($isBiayaListrik || $isUtilities) {
            $totalValidation = 'nullable|numeric|min:0';
        } elseif ($isPBM) {
            $totalValidation = 'nullable|numeric'; // Allow negative values for PBM
        }

        $isLabuhTambat = false;
        if ($request->has('klasifikasi_biaya_id')) {
            $klasifikasiBiaya = \App\Models\KlasifikasiBiaya::find($request->klasifikasi_biaya_id);
            if ($klasifikasiBiaya && (stripos($klasifikasiBiaya->nama, 'labuh tambat') !== false || stripos($klasifikasiBiaya->nama, 'labuh tambah') !== false)) {
                $isLabuhTambat = true;
            }
        }
        if (! $isLabuhTambat && $request->has('klasifikasi_biaya_umum_id')) {
            $klasifikasiBiaya = \App\Models\KlasifikasiBiaya::find($request->klasifikasi_biaya_umum_id);
            if ($klasifikasiBiaya && (stripos($klasifikasiBiaya->nama, 'labuh tambat') !== false || stripos($klasifikasiBiaya->nama, 'labuh tambah') !== false)) {
                $isLabuhTambat = true;
            }
        }
        $vendorLabuhTambatValidation = $isLabuhTambat ? 'required|string|max:255' : 'nullable|string|max:255';

        $validated = $request->validate([
            'nomor_invoice' => 'required|string|max:255|unique:invoice_aktivitas_lain,nomor_invoice',
            'tanggal_invoice' => 'required|date',
            'jenis_aktivitas' => 'required|string',
            'klasifikasi_biaya_umum_id' => 'nullable|integer|exists:klasifikasi_biayas,id',
            'referensi' => 'nullable|string|max:255',
            'sub_jenis_kendaraan' => 'nullable|string',
            'nomor_polisi' => 'nullable|string',
            'nomor_voyage' => 'nullable|string',
            'bl_details' => 'nullable|array',
            'bl_details.*.bl_id' => 'nullable|integer|exists:bls,id',
            'klasifikasi_biaya_id' => 'nullable|integer|exists:klasifikasi_biayas,id',
            'barang_detail' => 'nullable|array',
            'barang_detail.*.pricelist_buruh_id' => 'required_with:barang_detail|integer|exists:pricelist_buruh,id',
            'barang_detail.*.jumlah' => 'required_with:barang_detail|numeric|min:0',
            'surat_jalan_id' => 'nullable|integer',
            'surat_jalan_source' => 'nullable|in:regular,bongkar',
            'jenis_penyesuaian' => 'nullable|string',
            'tipe_penyesuaian_detail' => 'nullable|array',
            'tipe_penyesuaian_detail.*.tipe' => 'required_with:tipe_penyesuaian_detail|string',
            'tipe_penyesuaian_detail.*.nominal' => 'required_with:tipe_penyesuaian_detail|numeric|min:0',
            'detail_pembayaran' => 'nullable|array',
            'detail_pembayaran.*.jenis_biaya' => 'nullable|string',
            'detail_pembayaran.*.biaya' => 'nullable|string',
            'detail_pembayaran.*.keterangan' => 'nullable|string',
            'detail_pembayaran.*.tanggal_kas' => 'nullable|date',
            'detail_pembayaran.*.no_bukti' => 'nullable|string',
            'detail_pembayaran.*.penerima' => 'nullable|string',
            'penerima' => 'nullable|string', // Made nullable since biaya listrik entries have their own penerima
            'vendor_listrik' => 'nullable|string|max:255',
            'vendor_labuh_tambat' => $vendorLabuhTambatValidation,
            'tanggal_invoice_vendor' => 'nullable|date',
            'nomor_rekening_labuh' => 'nullable|string|max:255',
            'sub_total_labuh' => 'nullable|numeric|min:0',
            'pph_labuh' => 'nullable|numeric|min:0',
            'total' => $totalValidation, // Conditional: nullable for biaya listrik, required for others
            'pph' => 'nullable|numeric|min:0',
            'grand_total' => 'nullable|numeric|min:0',
            'biaya_materai' => 'nullable|numeric|min:0',
            'biaya_adjustment' => 'nullable|numeric',
            'pbm_biaya_adjustment' => 'nullable|numeric',
            'deskripsi' => 'nullable|string',
            'catatan' => 'nullable|string',
            // Biaya Listrik fields - now accepts array for multiple entries
            'biaya_listrik' => 'nullable|array',
            'biaya_listrik.*.referensi' => 'nullable|string|max:255',
            'biaya_listrik.*.penerima' => 'nullable|string|max:255',
            'biaya_listrik.*.bank_id' => 'nullable|exists:banks,id',
            'biaya_listrik.*.virtual_account' => 'nullable|string|max:255',
            'biaya_listrik.*.tanggal' => 'nullable|date',
            'biaya_listrik.*.akun_coa_id' => 'nullable|exists:akun_coa,id',
            'biaya_listrik.*.tipe_transaksi' => 'nullable|in:debit,kredit',
            'biaya_listrik.*.nominal_debit' => 'nullable|numeric|min:0',
            'biaya_listrik.*.nominal_kredit' => 'nullable|numeric|min:0',
            'biaya_listrik.*.lwbp_baru' => 'nullable|numeric|min:0',
            'biaya_listrik.*.lwbp_lama' => 'nullable|numeric|min:0',
            'biaya_listrik.*.lwbp' => 'nullable|numeric',
            'biaya_listrik.*.wbp' => 'nullable|numeric',
            'biaya_listrik.*.lwbp_tarif' => 'nullable|numeric|min:0',
            'biaya_listrik.*.wbp_tarif' => 'nullable|numeric|min:0',
            'biaya_listrik.*.tarif_1' => 'nullable|numeric',
            'biaya_listrik.*.tarif_2' => 'nullable|numeric',
            'biaya_listrik.*.biaya_beban' => 'nullable|numeric|min:0',
            'biaya_listrik.*.ppju' => 'nullable|numeric',
            'biaya_listrik.*.dpp' => 'nullable|numeric',
            'biaya_listrik.*.pph' => 'nullable|numeric',
            'biaya_listrik.*.adjustment' => 'nullable|numeric',
            'biaya_listrik.*.grand_total' => 'nullable|numeric',
            // Biaya Utilities fields
            'biaya_utilities_detail' => 'nullable|array',
            'biaya_utilities_detail.*.alat_berat_id' => 'required_with:biaya_utilities_detail|exists:alat_berats,id',
            'biaya_utilities_detail.*.vendor' => 'nullable|string',
            'biaya_utilities_detail.*.kode_bayar' => 'nullable|string',
            'biaya_utilities_detail.*.referensi' => 'nullable|string',
            'biaya_utilities_detail.*.penerima' => 'nullable|string',
            'biaya_utilities_detail.*.tanggal' => 'nullable|date',
            'biaya_utilities_detail.*.jenis_tarif' => 'nullable|in:harian,bulanan',
            'biaya_utilities_detail.*.jumlah_periode' => 'nullable|numeric|min:0',
            'biaya_utilities_detail.*.tarif_satuan' => 'nullable|numeric|min:0',
            'biaya_utilities_detail.*.dpp' => 'required_with:biaya_utilities_detail|numeric|min:0',
            'biaya_utilities_detail.*.pph' => 'nullable|numeric|min:0',
            'biaya_utilities_detail.*.ppn' => 'nullable|numeric|min:0',
            'biaya_utilities_detail.*.grand_total' => 'required_with:biaya_utilities_detail|numeric|min:0',
            'biaya_utilities_detail.*.keterangan' => 'nullable|string',
            // Biaya PBM fields
            'nomor_bank' => 'nullable|string|max:255',
            'nominal_bayar' => 'nullable|numeric|min:0',
            'biaya_admin' => 'nullable|numeric|min:0',
            'pbm_detail' => 'nullable|array',
            'pbm_detail.*.referensi' => 'nullable|string|max:255',
            'pbm_detail.*.nama_kapal' => 'nullable|string|max:255',
            'pbm_detail.*.nomor_voyage' => 'nullable|string|max:255',
            'pbm_detail.*.penerima' => 'nullable|string|max:255',
            'pbm_detail.*.nomor_bank' => 'nullable|string|max:255',
            'pbm_detail.*.nama_bank' => 'nullable|string|max:255',
            'pbm_detail.*.nominal_bayar' => 'nullable|string',
            'pbm_detail.*.biaya_admin' => 'nullable|string',
            'pbm_detail.*.adjustment' => 'nullable|string',
            'pbm_detail.*.grand_total' => 'nullable|string',
            'pbm_detail.*.catatan' => 'nullable|string',
        ]);

        // Convert bl_details array to JSON for storage
        if (isset($validated['bl_details'])) {
            $validated['bl_details'] = json_encode($validated['bl_details']);
        }

        // Convert barang_detail array to JSON for storage
        if (isset($validated['barang_detail'])) {
            $validated['barang_detail'] = json_encode($validated['barang_detail']);
        }

        // Convert tipe_penyesuaian_detail array to JSON for storage
        if (isset($validated['tipe_penyesuaian_detail'])) {
            $validated['tipe_penyesuaian'] = json_encode($validated['tipe_penyesuaian_detail']);
            unset($validated['tipe_penyesuaian_detail']);
        }

        // Convert detail_pembayaran array to JSON for storage
        if (isset($validated['detail_pembayaran'])) {
            // Clean up biaya values - remove currency formatting
            foreach ($validated['detail_pembayaran'] as &$detail) {
                if (isset($detail['biaya'])) {
                    $detail['biaya'] = str_replace(['.', ','], '', $detail['biaya']);
                }
            }
            $validated['detail_pembayaran'] = json_encode($validated['detail_pembayaran']);
        }

        // Convert pbm_detail array to JSON for storage
        if (isset($validated['pbm_detail'])) {
            // Clean up numeric values - remove currency formatting
            foreach ($validated['pbm_detail'] as &$pbm) {
                $pbm['nama_kapal'] = filled($pbm['nama_kapal'] ?? null) ? trim($pbm['nama_kapal']) : null;
                $pbm['nomor_voyage'] = filled($pbm['nomor_voyage'] ?? null) ? trim($pbm['nomor_voyage']) : null;
                if (isset($pbm['nominal_bayar'])) {
                    $pbm['nominal_bayar'] = str_replace(['.', ','], '', $pbm['nominal_bayar']);
                }
                if (isset($pbm['biaya_admin'])) {
                    $pbm['biaya_admin'] = str_replace(['.', ','], '', $pbm['biaya_admin']);
                }
                if (isset($pbm['adjustment'])) {
                    $pbm['adjustment'] = str_replace(['.', ','], '', $pbm['adjustment']);
                }
                if (isset($pbm['grand_total'])) {
                    $pbm['grand_total'] = str_replace(['.', ','], '', $pbm['grand_total']);
                }
            }
            $validated['pbm_detail'] = json_encode($validated['pbm_detail']);

            // Sync first PBM row to main columns if not already set
            $pbmData = json_decode($validated['pbm_detail'], true);
            if (! empty($pbmData) && isset($pbmData[0])) {
                if (empty($validated['penerima'])) {
                    $validated['penerima'] = $pbmData[0]['penerima'] ?? null;
                }
                if (empty($validated['nomor_bank'])) {
                    $validated['nomor_bank'] = $pbmData[0]['nomor_bank'] ?? null;
                }
                if (empty($validated['nama_bank'])) {
                    $validated['nama_bank'] = $pbmData[0]['nama_bank'] ?? null;
                }
            }
        }

        // Map Labuh Tambat fields to database columns
        if ($isLabuhTambat) {
            $validated['subtotal'] = $request->sub_total_labuh;
            $validated['pph'] = $request->pph_labuh;
            $validated['grand_total'] = $request->total;

            // Remove request-only fields
            unset($validated['sub_total_labuh']);
            unset($validated['pph_labuh']);
        }

        // Set default status
        $validated['status'] = 'draft';

        // Extract biaya listrik data array before creating invoice
        $biayaListrikEntries = [];
        if (isset($validated['biaya_listrik']) && is_array($validated['biaya_listrik'])) {
            $biayaListrikEntries = $validated['biaya_listrik'];
            unset($validated['biaya_listrik']);

            // Set main penerima from the first entry for display in index/header
            if (empty($validated['penerima']) && ! empty($biayaListrikEntries)) {
                $firstEntry = reset($biayaListrikEntries);
                $validated['penerima'] = $firstEntry['penerima'] ?? null;
            }
        }

        // Extract utilities data
        $biayaUtilitiesEntries = [];
        if (isset($validated['biaya_utilities_detail'])) {
            $biayaUtilitiesEntries = $validated['biaya_utilities_detail'];
            unset($validated['biaya_utilities_detail']);

            // Set main penerima and referensi if not set
            if (! empty($biayaUtilitiesEntries)) {
                $firstEntry = reset($biayaUtilitiesEntries);
                if (empty($validated['penerima'])) {
                    $validated['penerima'] = $firstEntry['penerima'] ?? null;
                }
                if (empty($validated['referensi'])) {
                    $validated['referensi'] = $firstEntry['referensi'] ?? null;
                }
            }
        }
        if (empty($validated['biaya_adjustment']) || $validated['biaya_adjustment'] == 0) {
            $validated['biaya_adjustment'] = $validated['pbm_biaya_adjustment'] ?? 0;
        }

        $invoice = InvoiceAktivitasLain::create($validated);

        // Create multiple biaya listrik records if data exists
        if (! empty($biayaListrikEntries)) {
            foreach ($biayaListrikEntries as $biayaListrikData) {
                // Add invoice_aktivitas_lain_id to each entry
                $biayaListrikData['invoice_aktivitas_lain_id'] = $invoice->id;
                \App\Models\InvoiceAktivitasLainListrik::create($biayaListrikData);
            }

            // NEW: Create MasterLwbpLama record based on the first entry's lwbp_baru
            if ($isBiayaListrik) {
                // Use the first entry as reference for the new master record
                $firstEntry = reset($biayaListrikEntries);

                if (isset($firstEntry['lwbp_baru']) && is_numeric($firstEntry['lwbp_baru'])) {
                    \App\Models\MasterLwbpLama::create([
                        'tahun' => \Carbon\Carbon::parse($request->tanggal_invoice)->format('Y'),
                        'bulan' => \Carbon\Carbon::parse($request->tanggal_invoice)->format('m'),
                        'biaya' => $firstEntry['lwbp_baru'],
                        'status' => 'active',
                    ]);
                }
            }
        }

        // Create multiple utilities records if data exists
        if (! empty($biayaUtilitiesEntries)) {
            foreach ($biayaUtilitiesEntries as $utilityData) {
                $utilityData['invoice_aktivitas_lain_id'] = $invoice->id;
                \App\Models\InvoiceAktivitasLainUtility::create($utilityData);
            }
        }

        // Addition logic for "Pembayaran Adjustment Uang Jalan"
        if ($invoice->jenis_aktivitas === 'Pembayaran Adjustment Uang Jalan' && $request->jenis_penyesuaian === 'penambahan' && $request->surat_jalan_id) {
            $source = $request->input('surat_jalan_source', 'regular');
            $sjModel = ($source === 'bongkar') ? \App\Models\SuratJalanBongkaran::class : \App\Models\SuratJalan::class;
            $suratJalan = $sjModel::find($request->surat_jalan_id);

            if ($suratJalan) {
                $tipeDetails = $request->input('tipe_penyesuaian_detail', []);
                if (is_array($tipeDetails)) {
                    // 1. Calculate non-krani amount for Master Surat Jalan increment
                    $nonKraniAmount = 0;
                    foreach ($tipeDetails as $detail) {
                        $tipe = strtolower($detail['tipe'] ?? '');
                        if ($tipe !== 'krani') {
                            $nominalStr = isset($detail['nominal']) ? (string) $detail['nominal'] : '0';
                            $nominal = (float) str_replace(['.', ','], '', $nominalStr);
                            $nonKraniAmount += $nominal;
                        }
                    }

                    // 1a. Update Master Surat Jalan (only non-krani)
                    if ($nonKraniAmount > 0) {
                        $suratJalan->increment('uang_jalan', $nonKraniAmount);
                    }

                    // 2. Update UangJalan table (unified) - only if non-krani exists
                    if ($nonKraniAmount > 0) {
                        $ujQuery = \App\Models\UangJalan::query();
                        if ($source === 'bongkar') {
                            $ujQuery->where('surat_jalan_bongkaran_id', $suratJalan->id);
                        } else {
                            $ujQuery->where('surat_jalan_id', $suratJalan->id);
                        }
                        $uangJalan = $ujQuery->latest()->first();

                        if ($uangJalan) {
                            foreach ($tipeDetails as $detail) {
                                $tipe = strtolower($detail['tipe'] ?? '');
                                if ($tipe === 'krani') {
                                    continue;
                                } // Skip krani

                                $nominalStr = isset($detail['nominal']) ? (string) $detail['nominal'] : '0';
                                $nominal = (float) str_replace(['.', ','], '', $nominalStr);

                                if ($tipe === 'mel') {
                                    $uangJalan->increment('jumlah_mel', $nominal);
                                } elseif ($tipe === 'parkir') {
                                    $uangJalan->increment('jumlah_parkir', $nominal);
                                } elseif ($tipe === 'pelancar') {
                                    $uangJalan->increment('jumlah_pelancar', $nominal);
                                } elseif ($tipe === 'kawalan') {
                                    $uangJalan->increment('jumlah_kawalan', $nominal);
                                } else {
                                    $uangJalan->increment('jumlah_penyesuaian', $nominal);
                                }
                                $uangJalan->increment('jumlah_total', $nominal);
                            }
                        }
                    }
                }
            }
        }

        // Remove Prospek's Surat Jalan if pengembalian penuh
        if ($request->jenis_penyesuaian == 'pengembalian penuh' && $request->surat_jalan_id) {
            $source = $request->input('surat_jalan_source', 'regular');
            $suratJalan = null;

            if ($source == 'bongkar') {
                $suratJalan = \App\Models\SuratJalanBongkaran::find($request->surat_jalan_id);
            } else {
                // Default to regular
                $suratJalan = \App\Models\SuratJalan::find($request->surat_jalan_id);
            }

            if ($suratJalan) {
                // Determine Surat Jalan Number
                $noSuratJalan = null;
                if ($source == 'bongkar') {
                    $noSuratJalan = $suratJalan->nomor_surat_jalan;
                } else {
                    $noSuratJalan = $suratJalan->no_surat_jalan;
                }

                // Get Nomor Accurate if available
                $noAccurate = null;
                // Use snake_case for accessor
                if (isset($suratJalan->pembayaran_pranota_uang_jalan)) {
                    $noAccurate = $suratJalan->pembayaran_pranota_uang_jalan->nomor_accurate;
                } elseif (method_exists($suratJalan, 'getPembayaranPranotaUangJalanAttribute')) {
                    // Fallback
                    $payment = $suratJalan->getPembayaranPranotaUangJalanAttribute();
                    if ($payment) {
                        $noAccurate = $payment->nomor_accurate;
                    }
                }

                // Snapshot data to invoice description/keterangan before deleting
                $invoice->update([
                    'keterangan' => json_encode([
                        'snapshot_no_surat_jalan' => $noSuratJalan,
                        'snapshot_no_accurate' => $noAccurate,
                    ]),
                ]);

                // Update related Prospeks
                $query = \App\Models\Prospek::where('surat_jalan_id', $request->surat_jalan_id);
                if ($noSuratJalan) {
                    $query->orWhere('no_surat_jalan', $noSuratJalan);
                }

                $prospeks = $query->get();
                foreach ($prospeks as $prospek) {
                    $prospek->update([
                        'surat_jalan_id' => null,
                        'no_surat_jalan' => null,
                    ]);
                }

                // Delete the Surat Jalan record
                $suratJalan->delete();
            }
        }

        return redirect()->route('invoice-aktivitas-lain.index')
            ->with('success', 'Invoice berhasil dibuat.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $invoice = InvoiceAktivitasLain::with(['klasifikasiBiaya', 'klasifikasiBiayaUmum', 'pembayarans', 'creator', 'biayaListrik', 'biayaUtility'])
            ->findOrFail($id);

        return view('invoice-aktivitas-lain.show', compact('invoice'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $invoice = InvoiceAktivitasLain::with(['klasifikasiBiaya', 'suratJalan', 'biayaListrik', 'biayaUtility'])->findOrFail($id);

        $karyawans = Karyawan::orderBy('nama_lengkap', 'asc')->get();
        $mobils = Mobil::orderBy('nomor_polisi', 'asc')->get();

        // Get voyages from both bls and pergerakan_kapal tables
        $voyagesBl = DB::table('bls')
            ->select('no_voyage as voyage', 'nama_kapal')
            ->whereNotNull('no_voyage')
            ->where('no_voyage', '!=', '')
            ->distinct()
            ->orderBy('no_voyage')
            ->get();

        $voyagesPergerakan = DB::table('pergerakan_kapal')
            ->select('voyage', 'nama_kapal')
            ->whereNotNull('voyage')
            ->where('voyage', '!=', '')
            ->distinct()
            ->orderBy('voyage')
            ->get();

        // Combine and deduplicate voyages
        $allVoyages = collect();

        foreach ($voyagesBl as $voyage) {
            $allVoyages->push((object) [
                'voyage' => $voyage->voyage,
                'nama_kapal' => $voyage->nama_kapal,
                'source' => 'BL',
            ]);
        }

        foreach ($voyagesPergerakan as $voyage) {
            // Only add if not already exists
            $exists = $allVoyages->where('voyage', $voyage->voyage)
                ->where('nama_kapal', $voyage->nama_kapal)
                ->first();
            if (! $exists) {
                $allVoyages->push((object) [
                    'voyage' => $voyage->voyage,
                    'nama_kapal' => $voyage->nama_kapal,
                    'source' => 'Pergerakan Kapal',
                ]);
            }
        }

        $voyages = $allVoyages->sortBy('voyage')->values();
        $pbmKapals = \App\Models\MasterKapal::pluck('nama_kapal')
            ->merge($voyages->pluck('nama_kapal'))->filter()->unique()->sort()->values();

        // Get surat jalans for adjustment payments from surat_jalans table
        $suratJalansRegular = DB::table('surat_jalans')
            ->select(
                'id',
                'no_surat_jalan',
                'tujuan_pengiriman',
                'uang_jalan',
                DB::raw("'regular' as source")
            )
            ->whereNotNull('no_surat_jalan')
            ->where('no_surat_jalan', '!=', '')
            ->get();

        // Get surat jalans for adjustment payments from surat_jalan_bongkarans table
        $suratJalansBongkar = DB::table('surat_jalan_bongkarans')
            ->select(
                'id',
                DB::raw('nomor_surat_jalan as no_surat_jalan'),
                'tujuan_pengiriman',
                'uang_jalan',
                DB::raw("'bongkar' as source")
            )
            ->whereNotNull('nomor_surat_jalan')
            ->where('nomor_surat_jalan', '!=', '')
            ->get();

        // Combine both surat jalans
        $suratJalans = $suratJalansRegular->merge($suratJalansBongkar)
            ->sortBy('no_surat_jalan')
            ->values();

        // Get BLs for pembayaran kapal
        $bls = DB::table('bls')
            ->select('id', 'nomor_bl', 'nomor_kontainer', 'no_seal', 'no_voyage', 'pengirim')
            ->whereNotNull('nomor_bl')
            ->where('nomor_bl', '!=', '')
            ->orderBy('nomor_bl')
            ->get();

        // Get klasifikasi biaya for pembayaran kapal
        $klasifikasiBiayas = DB::table('klasifikasi_biayas')
            ->select('id', 'nama')
            ->where('is_active', true)
            ->orderBy('nama')
            ->get();

        // Get pricelist buruh for pembayaran kapal with klasifikasi biaya "buruh"
        $pricelistBuruh = DB::table('pricelist_buruh')
            ->select('id', 'barang', 'size', 'tipe', 'tarif')
            ->where('is_active', true)
            ->orderBy('barang')
            ->get();

        // Get pricelist biaya dokumen for klasifikasi biaya "biaya dokumen"
        $pricelistBiayaDokumen = DB::table('pricelist_biaya_dokumen')
            ->select('id', 'nama_vendor', 'biaya')
            ->where('status', 'aktif')
            ->orderBy('nama_vendor')
            ->get();

        // Get list of penerima from karyawan for detail pembayaran dropdown
        $penerimaList = Karyawan::orderBy('nama_lengkap', 'asc')
            ->pluck('nama_lengkap')
            ->unique()
            ->values()
            ->toArray();

        // Get akun COA for biaya listrik
        $akunCoas = DB::table('akun_coa')
            ->select('id', 'nomor_akun', 'nama_akun')
            ->orderBy('nomor_akun')
            ->get();

        // Get latest LWBP Lama value
        $latestLwbpLama = \App\Models\MasterLwbpLama::where('status', 'active')->orderBy('created_at', 'desc')->first();
        $latestLwbpValue = $latestLwbpLama ? $latestLwbpLama->biaya : 0;

        // Get alat berat for utilities
        $alatBerats = \App\Models\AlatBerat::where('status', 'active')->orderBy('nama')->get();

        $banks = \App\Models\Bank::all();

        return view('invoice-aktivitas-lain.edit', compact('invoice', 'karyawans', 'mobils', 'voyages', 'suratJalans', 'bls', 'klasifikasiBiayas', 'pricelistBuruh', 'pricelistBiayaDokumen', 'penerimaList', 'akunCoas', 'latestLwbpValue', 'alatBerats', 'banks', 'pbmKapals'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $invoice = InvoiceAktivitasLain::findOrFail($id);

        // Clean up numeric fields - remove currency formatting
        $inputs = $request->all();
        $fieldsToClean = [
            'sub_total_labuh',
            'pph_labuh',
            'total',
            'pph',
            'ppn',
            'grand_total',
            'subtotal',
            'lwbp_baru',
            'lwbp_lama',
            'lwbp',
            'wbp',
            'lwbp_tarif',
            'wbp_tarif',
            'tarif_1',
            'tarif_2',
            'biaya_beban',
            'ppju',
            'dpp',
            'nominal',
            'biaya_materai',
            'biaya_adjustment',
            'pbm_biaya_adjustment',
            'nominal_bayar',
            'biaya_admin',
        ];

        foreach ($fieldsToClean as $field) {
            if (isset($inputs[$field]) && is_string($inputs[$field])) {
                $inputs[$field] = str_replace(['.', ','], '', $inputs[$field]);
            }
        }

        // Handle nested arrays cleaning
        if (isset($inputs['biaya_listrik']) && is_array($inputs['biaya_listrik'])) {
            foreach ($inputs['biaya_listrik'] as &$item) {
                foreach ($item as $key => $value) {
                    if (is_string($value) && in_array($key, ['nominal_debit', 'nominal_kredit', 'lwbp_baru', 'lwbp_lama', 'lwbp', 'wbp', 'lwbp_tarif', 'wbp_tarif', 'tarif_1', 'tarif_2', 'biaya_beban', 'ppju', 'dpp', 'pph', 'adjustment', 'grand_total'])) {
                        $item[$key] = str_replace(['.', ','], '', $value);
                    }
                }
            }
        }

        if (isset($inputs['biaya_utilities_detail']) && is_array($inputs['biaya_utilities_detail'])) {
            foreach ($inputs['biaya_utilities_detail'] as &$item) {
                foreach ($item as $key => $value) {
                    if (is_string($value) && in_array($key, ['jumlah_periode', 'tarif_satuan', 'dpp', 'pph', 'ppn', 'grand_total'])) {
                        $item[$key] = str_replace(['.', ','], '', $value);
                    }
                }
            }
        }

        $request->merge($inputs);

        // Check if this is utilities or listrik or PBM invoice
        $isUtilities = false;
        $isBiayaListrik = false;
        $isPBM = false;
        if ($request->has('klasifikasi_biaya_umum_id')) {
            $klasifikasiBiaya = \App\Models\KlasifikasiBiaya::find($request->klasifikasi_biaya_umum_id);
            if ($klasifikasiBiaya) {
                if (stripos($klasifikasiBiaya->nama, 'utilities') !== false) {
                    $isUtilities = true;
                }
                if (stripos($klasifikasiBiaya->nama, 'listrik') !== false) {
                    $isBiayaListrik = true;
                }
                if (stripos($klasifikasiBiaya->nama, 'pbm') !== false) {
                    $isPBM = true;
                }
            }
        }

        // Conditional validation rules
        $totalValidation = 'required|numeric|min:0';
        if ($isBiayaListrik || $isUtilities) {
            $totalValidation = 'nullable|numeric|min:0';
        } elseif ($isPBM) {
            $totalValidation = 'nullable|numeric'; // Allow negative values for PBM
        }

        $isLabuhTambat = false;
        if ($request->has('klasifikasi_biaya_id')) {
            $klasifikasiBiaya = \App\Models\KlasifikasiBiaya::find($request->klasifikasi_biaya_id);
            if ($klasifikasiBiaya && (stripos($klasifikasiBiaya->nama, 'labuh tambat') !== false || stripos($klasifikasiBiaya->nama, 'labuh tambah') !== false)) {
                $isLabuhTambat = true;
            }
        }
        if (! $isLabuhTambat && $request->has('klasifikasi_biaya_umum_id')) {
            $klasifikasiBiaya = \App\Models\KlasifikasiBiaya::find($request->klasifikasi_biaya_umum_id);
            if ($klasifikasiBiaya && (stripos($klasifikasiBiaya->nama, 'labuh tambat') !== false || stripos($klasifikasiBiaya->nama, 'labuh tambah') !== false)) {
                $isLabuhTambat = true;
            }
        }
        $vendorLabuhTambatValidation = $isLabuhTambat ? 'required|string|max:255' : 'nullable|string|max:255';

        $validated = $request->validate([
            'nomor_invoice' => 'required|string|max:255|unique:invoice_aktivitas_lain,nomor_invoice,'.$id,
            'tanggal_invoice' => 'required|date',
            'jenis_aktivitas' => 'required|string',
            'klasifikasi_biaya_umum_id' => 'nullable|integer|exists:klasifikasi_biayas,id',
            'referensi' => 'nullable|string|max:255',
            'sub_jenis_kendaraan' => 'nullable|string',
            'nomor_polisi' => 'nullable|string',
            'nomor_voyage' => 'nullable|string',
            'bl_details' => 'nullable|array',
            'bl_details.*.bl_id' => 'nullable|integer|exists:bls,id',
            'klasifikasi_biaya_id' => 'nullable|integer|exists:klasifikasi_biayas,id',
            'barang_detail' => 'nullable|array',
            'barang_detail.*.pricelist_buruh_id' => 'required_with:barang_detail|integer|exists:pricelist_buruh,id',
            'barang_detail.*.jumlah' => 'required_with:barang_detail|numeric|min:0',
            'surat_jalan_id' => 'nullable|integer',
            'surat_jalan_source' => 'nullable|in:regular,bongkar',
            'jenis_penyesuaian' => 'nullable|string',
            'tipe_penyesuaian_detail' => 'nullable|array',
            'tipe_penyesuaian_detail.*.tipe' => 'required_with:tipe_penyesuaian_detail|string',
            'tipe_penyesuaian_detail.*.nominal' => 'required_with:tipe_penyesuaian_detail|numeric|min:0',
            'detail_pembayaran' => 'nullable|array',
            'detail_pembayaran.*.jenis_biaya' => 'nullable|string',
            'detail_pembayaran.*.biaya' => 'nullable|string',
            'detail_pembayaran.*.keterangan' => 'nullable|string',
            'detail_pembayaran.*.tanggal_kas' => 'nullable|date',
            'detail_pembayaran.*.no_bukti' => 'nullable|string',
            'detail_pembayaran.*.penerima' => 'nullable|string',
            'penerima' => 'nullable|string',
            'vendor_listrik' => 'nullable|string|max:255',
            'vendor_labuh_tambat' => $vendorLabuhTambatValidation,
            'tanggal_invoice_vendor' => 'nullable|date',
            'nomor_rekening_labuh' => 'nullable|string|max:255',
            'sub_total_labuh' => 'nullable|numeric|min:0',
            'pph_labuh' => 'nullable|numeric|min:0',
            'total' => $totalValidation,
            'pph' => 'nullable|numeric|min:0',
            'grand_total' => 'nullable|numeric|min:0',
            'biaya_materai' => 'nullable|numeric|min:0',
            'biaya_adjustment' => 'nullable|numeric',
            'pbm_biaya_adjustment' => 'nullable|numeric',
            'deskripsi' => 'nullable|string',
            'catatan' => 'nullable|string',
            // Biaya Listrik fields
            'biaya_listrik' => 'nullable|array',
            'biaya_listrik.*.referensi' => 'nullable|string|max:255',
            'biaya_listrik.*.penerima' => 'nullable|string|max:255',
            'biaya_listrik.*.bank_id' => 'nullable|exists:banks,id',
            'biaya_listrik.*.virtual_account' => 'nullable|string|max:255',
            'biaya_listrik.*.tanggal' => 'nullable|date',
            'biaya_listrik.*.akun_coa_id' => 'nullable|exists:akun_coa,id',
            'biaya_listrik.*.tipe_transaksi' => 'nullable|in:debit,kredit',
            'biaya_listrik.*.nominal_debit' => 'nullable|numeric|min:0',
            'biaya_listrik.*.nominal_kredit' => 'nullable|numeric|min:0',
            'biaya_listrik.*.lwbp_baru' => 'nullable|numeric|min:0',
            'biaya_listrik.*.lwbp_lama' => 'nullable|numeric|min:0',
            'biaya_listrik.*.lwbp' => 'nullable|numeric',
            'biaya_listrik.*.wbp' => 'nullable|numeric',
            'biaya_listrik.*.lwbp_tarif' => 'nullable|numeric|min:0',
            'biaya_listrik.*.wbp_tarif' => 'nullable|numeric|min:0',
            'biaya_listrik.*.tarif_1' => 'nullable|numeric',
            'biaya_listrik.*.tarif_2' => 'nullable|numeric',
            'biaya_listrik.*.biaya_beban' => 'nullable|numeric|min:0',
            'biaya_listrik.*.ppju' => 'nullable|numeric',
            'biaya_listrik.*.dpp' => 'nullable|numeric',
            'biaya_listrik.*.pph' => 'nullable|numeric',
            'biaya_listrik.*.adjustment' => 'nullable|numeric',
            'biaya_listrik.*.grand_total' => 'nullable|numeric',
            // Utilities fields
            'biaya_utilities_detail' => 'nullable|array',
            'biaya_utilities_detail.*.alat_berat_id' => 'required_with:biaya_utilities_detail|exists:alat_berats,id',
            'biaya_utilities_detail.*.tanggal' => 'required_with:biaya_utilities_detail|date',
            'biaya_utilities_detail.*.jenis_tarif' => 'required_with:biaya_utilities_detail|in:harian,bulanan',
            'biaya_utilities_detail.*.jumlah_periode' => 'required_with:biaya_utilities_detail|numeric|min:0',
            'biaya_utilities_detail.*.tarif_satuan' => 'required_with:biaya_utilities_detail|numeric|min:0',
            'biaya_utilities_detail.*.penerima' => 'required_with:biaya_utilities_detail|string|max:255',
            'biaya_utilities_detail.*.referensi' => 'nullable|string|max:255',
            'biaya_utilities_detail.*.dpp' => 'required_with:biaya_utilities_detail|numeric|min:0',
            'biaya_utilities_detail.*.pph' => 'nullable|numeric|min:0',
            'biaya_utilities_detail.*.ppn' => 'nullable|numeric|min:0',
            'biaya_utilities_detail.*.grand_total' => 'required_with:biaya_utilities_detail|numeric|min:0',
            'biaya_utilities_detail.*.keterangan' => 'nullable|string',
            // Biaya PBM fields
            'nomor_bank' => 'nullable|string|max:255',
            'nominal_bayar' => 'nullable|numeric|min:0',
            'biaya_admin' => 'nullable|numeric|min:0',
            'pbm_detail' => 'nullable|array',
            'pbm_detail.*.referensi' => 'nullable|string|max:255',
            'pbm_detail.*.nama_kapal' => 'nullable|string|max:255',
            'pbm_detail.*.nomor_voyage' => 'nullable|string|max:255',
            'pbm_detail.*.penerima' => 'nullable|string|max:255',
            'pbm_detail.*.nomor_bank' => 'nullable|string|max:255',
            'pbm_detail.*.nama_bank' => 'nullable|string|max:255',
            'pbm_detail.*.nominal_bayar' => 'nullable|string',
            'pbm_detail.*.biaya_admin' => 'nullable|string',
            'pbm_detail.*.adjustment' => 'nullable|string',
            'pbm_detail.*.grand_total' => 'nullable|string',
            'pbm_detail.*.catatan' => 'nullable|string',
        ]);

        // Convert arrays to JSON
        if (isset($validated['bl_details'])) {
            $validated['bl_details'] = json_encode($validated['bl_details']);
        }

        if (isset($validated['barang_detail'])) {
            $validated['barang_detail'] = json_encode($validated['barang_detail']);
        }

        if (isset($validated['tipe_penyesuaian_detail'])) {
            $validated['tipe_penyesuaian'] = json_encode($validated['tipe_penyesuaian_detail']);
            unset($validated['tipe_penyesuaian_detail']);
        }

        if (isset($validated['detail_pembayaran'])) {
            // Clean up biaya values - remove currency formatting
            foreach ($validated['detail_pembayaran'] as &$detail) {
                if (isset($detail['biaya'])) {
                    $detail['biaya'] = str_replace(['.', ','], '', $detail['biaya']);
                }
            }
            $validated['detail_pembayaran'] = json_encode($validated['detail_pembayaran']);
        }

        // Convert pbm_detail array to JSON for storage
        if (isset($validated['pbm_detail'])) {
            foreach ($validated['pbm_detail'] as &$pbm) {
                $pbm['nama_kapal'] = filled($pbm['nama_kapal'] ?? null) ? trim($pbm['nama_kapal']) : null;
                $pbm['nomor_voyage'] = filled($pbm['nomor_voyage'] ?? null) ? trim($pbm['nomor_voyage']) : null;
                if (isset($pbm['nominal_bayar'])) {
                    $pbm['nominal_bayar'] = str_replace(['.', ','], '', $pbm['nominal_bayar']);
                }
                if (isset($pbm['biaya_admin'])) {
                    $pbm['biaya_admin'] = str_replace(['.', ','], '', $pbm['biaya_admin']);
                }
                if (isset($pbm['adjustment'])) {
                    $pbm['adjustment'] = str_replace(['.', ','], '', $pbm['adjustment']);
                }
                if (isset($pbm['grand_total'])) {
                    $pbm['grand_total'] = str_replace(['.', ','], '', $pbm['grand_total']);
                }
            }
            $validated['pbm_detail'] = json_encode($validated['pbm_detail']);

            // Sync first PBM row to main columns if not already set
            $pbmData = json_decode($validated['pbm_detail'], true);
            if (! empty($pbmData) && isset($pbmData[0])) {
                if (empty($validated['penerima'])) {
                    $validated['penerima'] = $pbmData[0]['penerima'] ?? null;
                }
                if (empty($validated['nomor_bank'])) {
                    $validated['nomor_bank'] = $pbmData[0]['nomor_bank'] ?? null;
                }
                if (empty($validated['nama_bank'])) {
                    $validated['nama_bank'] = $pbmData[0]['nama_bank'] ?? null;
                }
            }
        }

        // Map Labuh Tambat fields
        if ($isLabuhTambat) {
            $validated['subtotal'] = $request->sub_total_labuh;
            $validated['pph'] = $request->pph_labuh;
            $validated['grand_total'] = $request->total;

            unset($validated['sub_total_labuh']);
            unset($validated['pph_labuh']);
        }

        // Extract biaya listrik data array
        $biayaListrikEntries = [];
        if (isset($validated['biaya_listrik']) && is_array($validated['biaya_listrik'])) {
            $biayaListrikEntries = $validated['biaya_listrik'];
            unset($validated['biaya_listrik']);

            // Set main penerima from the first entry for display in index/header
            if (empty($validated['penerima']) && ! empty($biayaListrikEntries)) {
                $firstEntry = reset($biayaListrikEntries);
                $validated['penerima'] = $firstEntry['penerima'] ?? null;
            }
        }

        // Extract utilities data array
        $utilityEntries = [];
        if (isset($validated['biaya_utilities_detail']) && is_array($validated['biaya_utilities_detail'])) {
            $utilityEntries = $validated['biaya_utilities_detail'];
            unset($validated['biaya_utilities_detail']);

            // Set main penerima and referensi from the first entry if empty
            if (! empty($utilityEntries)) {
                $firstEntry = reset($utilityEntries);
                if (empty($validated['penerima'])) {
                    $validated['penerima'] = $firstEntry['penerima'] ?? null;
                }
                if (empty($validated['referensi'])) {
                    $validated['referensi'] = $firstEntry['referensi'] ?? null;
                }
            }
        }
        if (empty($validated['biaya_adjustment']) || $validated['biaya_adjustment'] == 0) {
            $validated['biaya_adjustment'] = $validated['pbm_biaya_adjustment'] ?? 0;
        }

        $invoice->update($validated);

        // Update biaya listrik records
        if (! empty($biayaListrikEntries)) {
            // Remove existing entries first
            $invoice->biayaListrik()->delete();

            foreach ($biayaListrikEntries as $biayaListrikData) {
                $biayaListrikData['invoice_aktivitas_lain_id'] = $invoice->id;
                \App\Models\InvoiceAktivitasLainListrik::create($biayaListrikData);
            }

            // Update MasterLwbpLama record based on the first entry's lwbp_baru
            if ($isBiayaListrik) {
                $firstEntry = reset($biayaListrikEntries);
                if (isset($firstEntry['lwbp_baru']) && is_numeric($firstEntry['lwbp_baru'])) {
                    \App\Models\MasterLwbpLama::create([
                        'tahun' => \Carbon\Carbon::parse($request->tanggal_invoice)->format('Y'),
                        'bulan' => \Carbon\Carbon::parse($request->tanggal_invoice)->format('m'),
                        'biaya' => $firstEntry['lwbp_baru'],
                        'status' => 'active',
                    ]);
                }
            }
        }

        // Update utilities records
        if (! empty($utilityEntries)) {
            // Remove existing entries first
            $invoice->biayaUtility()->delete();

            foreach ($utilityEntries as $utilityData) {
                $utilityData['invoice_aktivitas_lain_id'] = $invoice->id;
                \App\Models\InvoiceAktivitasLainUtility::create($utilityData);
            }
        }

        // Handle "pengembalian penuh" logic similar to store()
        if ($request->jenis_penyesuaian == 'pengembalian penuh' && $request->surat_jalan_id) {
            $source = $request->input('surat_jalan_source', 'regular');
            $suratJalan = null;

            if ($source == 'bongkar') {
                $suratJalan = \App\Models\SuratJalanBongkaran::find($request->surat_jalan_id);
            } else {
                $suratJalan = \App\Models\SuratJalan::find($request->surat_jalan_id);
            }

            if ($suratJalan) {
                // Determine Surat Jalan Number
                $noSuratJalan = ($source == 'bongkar') ? $suratJalan->nomor_surat_jalan : $suratJalan->no_surat_jalan;

                // Snapshot data
                $noAccurate = null;
                if (isset($suratJalan->pembayaran_pranota_uang_jalan)) {
                    $noAccurate = $suratJalan->pembayaran_pranota_uang_jalan->nomor_accurate;
                }

                $invoice->update([
                    'keterangan' => json_encode([
                        'snapshot_no_surat_jalan' => $noSuratJalan,
                        'snapshot_no_accurate' => $noAccurate,
                    ]),
                ]);

                // Update related Prospeks
                \App\Models\Prospek::where('surat_jalan_id', $request->surat_jalan_id)
                    ->orWhere('no_surat_jalan', $noSuratJalan)
                    ->update([
                        'surat_jalan_id' => null,
                        'no_surat_jalan' => null,
                    ]);

                // Delete the Surat Jalan record
                $suratJalan->delete();
            }
        }

        return redirect()->route('invoice-aktivitas-lain.show', $id)
            ->with('success', 'Invoice berhasil diupdate.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $invoice = InvoiceAktivitasLain::findOrFail($id);
            $invoice->delete();

            return redirect()->route('invoice-aktivitas-lain.index')
                ->with('success', 'Invoice berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->route('invoice-aktivitas-lain.index')
                ->with('error', 'Gagal menghapus invoice: '.$e->getMessage());
        }
    }

    /**
     * Bulk delete invoices
     */
    public function bulkDelete(Request $request)
    {
        try {
            $ids = $request->input('ids', []);

            if (empty($ids)) {
                return response()->json(['success' => false, 'message' => 'Tidak ada invoice yang dipilih.'], 400);
            }

            $deleted = InvoiceAktivitasLain::whereIn('id', $ids)->delete();

            return response()->json([
                'success' => true,
                'message' => $deleted.' invoice berhasil dihapus.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus invoice: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Print invoice
     */
    public function print(string $id)
    {
        $invoice = InvoiceAktivitasLain::with(['createdBy', 'klasifikasiBiaya', 'klasifikasiBiayaUmum', 'biayaListrik', 'biayaUtility'])->findOrFail($id);

        // check for labuh tambat
        $isLabuhTambat = false;
        if ($invoice->klasifikasiBiaya && (stripos($invoice->klasifikasiBiaya->nama, 'labuh tambat') !== false || stripos($invoice->klasifikasiBiaya->nama, 'labuh tambah') !== false)) {
            $isLabuhTambat = true;
        }
        if (! $isLabuhTambat && $invoice->klasifikasiBiayaUmum && (stripos($invoice->klasifikasiBiayaUmum->nama, 'labuh tambat') !== false || stripos($invoice->klasifikasiBiayaUmum->nama, 'labuh tambah') !== false)) {
            $isLabuhTambat = true;
        }

        if ($isLabuhTambat) {
            return view('invoice-aktivitas-lain.print-labuh-tambat', compact('invoice'));
        }

        // check for listrik
        if ($invoice->klasifikasiBiayaUmum && str_contains(strtolower($invoice->klasifikasiBiayaUmum->nama), 'listrik')) {
            $biayaListrikEntries = $invoice->biayaListrik;
            if ($biayaListrikEntries->isEmpty()) {
                return redirect()->route('invoice-aktivitas-lain.show', $id)
                    ->with('error', 'Data biaya listrik tidak ditemukan untuk invoice ini.');
            }

            return view('invoice-aktivitas-lain.print-listrik', compact('invoice', 'biayaListrikEntries'));
        }

        // check for utilities
        if ($invoice->klasifikasiBiayaUmum && str_contains(strtolower($invoice->klasifikasiBiayaUmum->nama), 'utilities')) {
            if ($invoice->biayaUtility->isEmpty()) {
                return redirect()->route('invoice-aktivitas-lain.show', $id)
                    ->with('error', 'Data biaya utilities tidak ditemukan untuk invoice ini.');
            }

            return view('invoice-aktivitas-lain.print-utilities', compact('invoice'));
        }

        return view('invoice-aktivitas-lain.print', compact('invoice'));
    }

    /**
     * Print invoice khusus untuk Biaya Listrik (dengan PPH)
     */
    public function printListrik(string $id)
    {
        $invoice = InvoiceAktivitasLain::with(['creator', 'approver', 'klasifikasiBiayaUmum', 'biayaListrik', 'biayaUtility'])->findOrFail($id);

        // Pastikan ini invoice biaya listrik
        if ($invoice->klasifikasiBiayaUmum && ! str_contains(strtolower($invoice->klasifikasiBiayaUmum->nama), 'listrik')) {
            return redirect()->route('invoice-aktivitas-lain.print', $id)
                ->with('warning', 'Print khusus listrik hanya untuk invoice biaya listrik.');
        }

        // Pastikan ada data biaya listrik
        // Get all biaya listrik entries for this invoice
        $biayaListrikEntries = $invoice->biayaListrik;

        if ($biayaListrikEntries->isEmpty()) {
            return redirect()->route('invoice-aktivitas-lain.show', $id)
                ->with('error', 'Data biaya listrik tidak ditemukan untuk invoice ini.');
        }

        return view('invoice-aktivitas-lain.print-listrik', compact('invoice', 'biayaListrikEntries'));
    }

    /**
     * Print invoice khusus untuk Labuh Tambat (dengan PPH 2%)
     */
    public function printLabuhTambat(string $id)
    {
        $invoice = InvoiceAktivitasLain::with(['creator', 'approver', 'klasifikasiBiaya', 'klasifikasiBiayaUmum'])->findOrFail($id);

        // Pastikan ini invoice labuh tambat
        $isLabuhTambat = false;
        if ($invoice->klasifikasiBiaya && (stripos($invoice->klasifikasiBiaya->nama, 'labuh tambat') !== false || stripos($invoice->klasifikasiBiaya->nama, 'labuh tambah') !== false)) {
            $isLabuhTambat = true;
        }
        if (! $isLabuhTambat && $invoice->klasifikasiBiayaUmum && (stripos($invoice->klasifikasiBiayaUmum->nama, 'labuh tambat') !== false || stripos($invoice->klasifikasiBiayaUmum->nama, 'labuh tambah') !== false)) {
            $isLabuhTambat = true;
        }

        if (! $isLabuhTambat) {
            return redirect()->route('invoice-aktivitas-lain.print', $id)
                ->with('warning', 'Print khusus labuh tambat hanya untuk invoice labuh tambat.');
        }

        return view('invoice-aktivitas-lain.print-labuh-tambat', compact('invoice'));
    }

    /**
     * Print invoice khusus untuk Biaya PBM
     */
    public function printPbm(string $id)
    {
        $invoice = InvoiceAktivitasLain::with(['createdBy', 'approvedBy', 'klasifikasiBiaya', 'klasifikasiBiayaUmum'])->findOrFail($id);

        // Pastikan ini invoice Biaya PBM
        $isPbm = false;
        if ($invoice->klasifikasiBiaya && stripos($invoice->klasifikasiBiaya->nama, 'PBM') !== false) {
            $isPbm = true;
        }

        // Cek juga jika ada data pbm_detail (JSON)
        if (! $isPbm && ! empty($invoice->pbm_detail)) {
            $pbmArray = json_decode($invoice->pbm_detail, true);
            if (is_array($pbmArray) && count($pbmArray) > 0) {
                $isPbm = true;
            }
        }

        if (! $isPbm) {
            return redirect()->route('invoice-aktivitas-lain.print', $id)
                ->with('warning', 'Print khusus PBM hanya untuk invoice Biaya PBM.');
        }

        return view('invoice-aktivitas-lain.print-pbm', compact('invoice'));
    }
}

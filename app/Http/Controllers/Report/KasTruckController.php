<?php

namespace App\Http\Controllers\Report;

use App\Exports\KasTruckExport;
use App\Http\Controllers\Controller;
use App\Models\Coa;
use App\Models\CoaTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class KasTruckController extends Controller
{
    protected string $accountName = 'Bank BCA Trucking  - 168 2889 955';
    protected ?string $accountNumber = null;
    protected string $reportLabel = 'Kas Truck';
    protected string $routePrefix = 'report.kas-truck';

    protected function reportOptions(): array
    {
        return ['reportLabel' => $this->reportLabel, 'routePrefix' => $this->routePrefix];
    }

    protected function account(): ?Coa
    {
        return $this->accountNumber !== null
            ? Coa::where('nomor_akun', $this->accountNumber)->first()
            : Coa::where('nama_akun', $this->accountName)->first();
    }

    protected function transactionQuery(int $accountId)
    {
        $query = CoaTransaction::where('coa_id', $accountId);
        if ($this->accountNumber === null) {
            $query->whereNotIn('nomor_referensi', function ($query) {
                $query->select('nomor_pembayaran')->from('pembatalan_surat_jalans')
                    ->where('metode_pembatalan', 'utang_karyawan')->whereNotNull('nomor_pembayaran');
            });
        }

        return $query;
    }
    /**
     * Display the index reporting view for Kas Truck.
     */
    public function index(Request $request)
    {
        return view('report.kas-truck.select-date', $this->reportOptions());
    }

    public function export(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d',
            'search' => 'nullable|string|max:255',
        ]);

        $data = $this->view($request)->getData();
        $filename = 'laporan-'.str_replace(' ', '-', strtolower($this->reportLabel)).'-'.($request->input('start_date') ?: 'semua').'-'.($request->input('end_date') ?: 'semua').'.xlsx';

        return Excel::download(new KasTruckExport($data), $filename);
    }

    public function view(Request $request)
    {
        // Name of the account we are tracking (includes double space from database)
        $request->validate([
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'search' => 'nullable|string|max:255',
        ]);
        $accountName = $this->accountName;

        // Find the coa account by its exact name
        $akunCoa = $this->account();

        $transactions = collect([]);
        $saldoAwal = 0;
        $saldoAkhir = 0;
        $totalDebit = 0;
        $totalKredit = 0;

        if ($akunCoa) {
            $query = $this->transactionQuery($akunCoa->id)->with('coa');

            // Apply Date Filters
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');

            if ($startDate) {
                $query->whereDate('tanggal_transaksi', '>=', $startDate);
            }
            if ($endDate) {
                $query->whereDate('tanggal_transaksi', '<=', $endDate);
            }

            // Search functionality
            if ($request->filled('search')) {
                $search = $request->input('search');
                $query->where(function ($q) use ($search) {
                    $q->where('keterangan', 'LIKE', '%'.$search.'%')
                        ->orWhere('nomor_referensi', 'LIKE', '%'.$search.'%');
                    if (Schema::hasColumn('coa_transactions', 'nomor_accurate')) {
                        $q->orWhere('nomor_accurate', 'LIKE', '%'.$search.'%')
                            ->orWhere('memo', 'LIKE', '%'.$search.'%');
                    }
                });
            }

            $transactions = $this->applyPalNetCashAmounts(
                $query->orderBy('tanggal_transaksi', 'asc')->orderBy('id', 'asc')->get(),
                $akunCoa->id
            );

            // Calculate initial balance (before start date) if start date is provided
            if ($startDate) {
                $pastTransactions = $this->applyPalNetCashAmounts(
                    $this->transactionQuery($akunCoa->id)
                        ->whereDate('tanggal_transaksi', '<', $startDate)
                        ->get(),
                    $akunCoa->id
                );

                foreach ($pastTransactions as $pt) {
                    $saldoAwal += $pt->debit;
                    $saldoAwal -= $pt->kredit;
                }
            } else {
                // if no date, original saldo should be from actual account?
                // actually if no start date, we just accumulate from the very first record.
            }

            // -------------------------------------------------------
            // Batch lookup nomor_accurate dari semua tabel transaksi
            // -------------------------------------------------------
            $referensiList = $transactions->pluck('nomor_referensi')->filter()->unique()->values()->toArray();
            $nomorAccurateMap = [];
            $akunPembayaranMap = [];
            $akunPembayaranIds = [];
            $rincianAkunStockMap = [];
            $rincianAkunBatamMap = [];
            $rincianAkunUangJalanMap = [];
            $rincianAkunOngkosTrukMap = [];
            $rincianAkunVendorSupirMap = [];
            $rincianAkunObMap = [];
            $rincianAkunPranotaObMap = [];
            $rincianAkunPalMap = [];
            $arahPembayaranPalMap = [];
            $rincianUtangKaryawanMap = [];

            if (Schema::hasTable('riwayat_utang_karyawans')) {
                $utangIds = $transactions->where('jenis_transaksi', 'Transaksi Utang Karyawan')
                    ->pluck('nomor_referensi')->filter(fn ($ref) => preg_match('/^UTG-\d+$/', (string) $ref))
                    ->map(fn ($ref) => (int) substr($ref, 4));
                foreach (DB::table('riwayat_utang_karyawans')->whereIn('id', $utangIds)->get() as $history) {
                    $rincianUtangKaryawanMap['UTG-'.str_pad((string) $history->id, 6, '0', STR_PAD_LEFT)] = array_map(fn ($detail) => [
                        'nama_akun' => $detail['nama_akun'], 'nomor_akun' => $detail['nomor_akun'],
                        'nominal' => $detail['nominal'], 'memo' => $detail['memo'] ?? null,
                        'debit_kredit' => $history->tipe === 'pengurangan' ? 'kredit' : 'debit',
                    ], json_decode($history->rincian_coa ?? '[]', true) ?: []);
                }
            }

            if (! empty($referensiList)) {
                // Tabel yang menggunakan kolom 'nomor' sebagai primary key referensi
                $tablesWithNomor = [
                    'pembayaran_aktivitas_lains',
                    'pembayaran_invoice_aktivitas_lain',
                    'pembayaran_aktivitas_atbs',
                ];
                foreach ($tablesWithNomor as $tbl) {
                    try {
                        $columns = ['nomor', 'nomor_accurate'];
                        foreach (['akun_coa_id', 'akun_bank_id', 'kas_bank_id', 'bank'] as $column) {
                            if (Schema::hasColumn($tbl, $column)) {
                                $columns[] = $column;
                            }
                        }
                        if ($tbl === 'pembayaran_aktivitas_lains' && Schema::hasColumn($tbl, 'akun_details')) {
                            $columns[] = 'akun_details';
                        }
                        if ($tbl === 'pembayaran_aktivitas_lains' && Schema::hasColumn($tbl, 'debit_kredit')) {
                            $columns[] = 'debit_kredit';
                        }
                        if ($tbl === 'pembayaran_aktivitas_lains') {
                            foreach (['jumlah', 'akun_pph_id', 'pph_nominal', 'pph_persen'] as $column) {
                                if (Schema::hasColumn($tbl, $column)) {
                                    $columns[] = $column;
                                }
                            }
                        }
                        $rows = DB::table($tbl)->whereIn('nomor', $referensiList)->get($columns);
                        foreach ($rows as $row) {
                            $key = $row->nomor;
                            if ($tbl === 'pembayaran_aktivitas_lains' && ! empty($row->akun_details)) {
                                $arahPembayaranPalMap[$key] = $row->debit_kredit ?? null;
                                $details = json_decode($row->akun_details, true);
                                if (is_array($details)) {
                                    foreach ($details as $detail) {
                                        if (is_array($detail) && ! empty($detail['akun_coa_id']) && isset($detail['nominal'])) {
                                            $rincianAkunPalMap[$key][] = $detail;
                                            $akunPembayaranIds[] = $detail['akun_coa_id'];
                                        }
                                    }
                                }
                            }
                            if ($tbl === 'pembayaran_aktivitas_lains' && ! empty($row->akun_pph_id) && (float) ($row->pph_nominal ?? 0) > 0) {
                                $hasDetails = ! empty($rincianAkunPalMap[$key]);
                                if (! $hasDetails && ! empty($row->akun_coa_id) && isset($row->jumlah)) {
                                    $rincianAkunPalMap[$key][] = [
                                        'akun_coa_id' => $row->akun_coa_id,
                                        'nominal' => $row->jumlah,
                                    ];
                                }
                                $pphDirection = $hasDetails || ($row->debit_kredit ?? null) !== 'debit' ? 'kredit' : 'debit';
                                $pphRate = (float) ($row->pph_persen ?? 0) > 0
                                    ? ' '.str_replace('.', ',', (string) (float) $row->pph_persen).'%'
                                    : '';
                                $rincianAkunPalMap[$key][] = [
                                    'akun_coa_id' => $row->akun_pph_id,
                                    'nominal' => $row->pph_nominal,
                                    'memo' => ($pphDirection === 'kredit' ? 'Potongan PPh' : 'Pengembalian PPh').$pphRate,
                                    'debit_kredit' => $pphDirection,
                                ];
                                $akunPembayaranIds[] = $row->akun_pph_id;
                            }
                            if (! empty($row->nomor_accurate) && ! isset($nomorAccurateMap[$key])) {
                                $nomorAccurateMap[$key] = $row->nomor_accurate;
                            }
                            if (! isset($akunPembayaranMap[$key])) {
                                $akunPembayaranMap[$key] = $row->akun_coa_id ?? $row->akun_bank_id ?? $row->kas_bank_id ?? $row->bank ?? null;
                                $akunId = $row->akun_coa_id ?? $row->akun_bank_id ?? $row->kas_bank_id ?? null;
                                if ($akunId) {
                                    $akunPembayaranIds[] = $akunId;
                                }
                            }
                        }
                    } catch (\Exception $e) {
                        // Skip jika tabel/kolom tidak ada
                    }
                }

                // Tabel yang menggunakan kolom 'nomor_pembayaran' sebagai primary key referensi
                $tablesWithNomorPembayaran = [
                    'pembayaran_pranota_uang_jalans',
                    'pembayaran_pranota_uang_jalan_batams',
                    'pembayaran_pranota_uang_jalan_bongkarans',
                    'pembayaran_pranota_obs',
                    'pembayaran_obs',
                    'pembayaran_pranota_kontainer',
                    'pembayaran_pranota_vendor_supirs',
                    'pembayaran_dp_obs',
                    'pembayaran_biaya_kapals',
                    'pembayaran_pranota_lemburs',
                    'pembayaran_pranota_cat',
                    'pembayaran_pranota_rits',
                    'pembayaran_pranota_rit_keneks',
                    'pembayaran_pranota_stocks',
                    'pembayaran_pranota_batams',
                    'pembatalan_surat_jalans',
                    'pembayaran_pranota_ongkos_truks',
                    'pembayaran_pranota_ob_antar_gudangs',
                ];
                foreach ($tablesWithNomorPembayaran as $tbl) {
                    try {
                        $columns = ['nomor_pembayaran', 'nomor_accurate'];
                        foreach (['akun_coa_id', 'akun_bank_id', 'kas_bank_id', 'bank', 'biaya_coa_id'] as $column) {
                            if (Schema::hasColumn($tbl, $column)) {
                                $columns[] = $column;
                            }
                        }
                        $rows = DB::table($tbl)->whereIn('nomor_pembayaran', $referensiList)->get($columns);
                        foreach ($rows as $row) {
                            $key = $row->nomor_pembayaran;
                            if (! empty($row->nomor_accurate) && ! isset($nomorAccurateMap[$key])) {
                                $nomorAccurateMap[$key] = $row->nomor_accurate;
                            }
                            if (! isset($akunPembayaranMap[$key])) {
                                $akunPembayaranMap[$key] = $row->akun_coa_id ?? $row->akun_bank_id ?? $row->kas_bank_id ?? $row->biaya_coa_id ?? $row->bank ?? null;
                                $akunId = $row->akun_coa_id ?? $row->akun_bank_id ?? $row->kas_bank_id ?? $row->biaya_coa_id ?? null;
                                if ($akunId) {
                                    $akunPembayaranIds[] = $akunId;
                                }
                            }
                        }
                    } catch (\Exception $e) {
                        // Skip jika tabel/kolom tidak ada
                    }
                }
            }

            // Fallback: data lama dimana nomor_referensi berupa ID integer
            // (bug lama di PembayaranObController yang mengirim $pembayaran->id bukan nomor_pembayaran)
            if (! empty($referensiList)) {
                $numericReferensiList = collect($referensiList)
                    ->filter(fn ($ref) => ctype_digit((string) $ref))
                    ->map(fn ($ref) => (int) $ref)
                    ->values()
                    ->toArray();

                if (! empty($numericReferensiList)) {
                    try {
                        $rows = DB::table('pembayaran_obs')
                            ->whereIn('id', $numericReferensiList)
                            ->select('id', 'nomor_accurate', 'akun_coa_id')
                            ->get();
                        foreach ($rows as $row) {
                            $idKey = (string) $row->id;
                            if (! empty($row->nomor_accurate) && ! isset($nomorAccurateMap[$idKey])) {
                                $nomorAccurateMap[$idKey] = $row->nomor_accurate;
                            }
                            if (! isset($akunPembayaranMap[$idKey]) && $row->akun_coa_id) {
                                $akunPembayaranMap[$idKey] = $row->akun_coa_id;
                                $akunPembayaranIds[] = $row->akun_coa_id;
                            }
                        }
                    } catch (\Exception $e) {
                        // Skip
                    }
                }
            }
            // -------------------------------------------------------

            if (! empty($referensiList) && Schema::hasTable('pembayaran_pranota_batam_akun_items')) {
                $rincianAkunBatam = DB::table('pembayaran_pranota_batam_akun_items as rincian')
                    ->join('pembayaran_pranota_batams as pembayaran', 'pembayaran.id', '=', 'rincian.pembayaran_id')
                    ->join('akun_coa as akun', 'akun.id', '=', 'rincian.akun_coa_id')
                    ->whereIn('pembayaran.nomor_pembayaran', $referensiList)
                    ->orderBy('rincian.id')
                    ->get(['pembayaran.nomor_pembayaran', 'akun.nama_akun', 'akun.nomor_akun', 'rincian.nominal', 'rincian.keterangan']);
                foreach ($rincianAkunBatam as $rincian) {
                    $rincianAkunBatamMap[$rincian->nomor_pembayaran][] = [
                        'nama_akun' => $rincian->nama_akun,
                        'nomor_akun' => $rincian->nomor_akun,
                        'nominal' => abs((float) $rincian->nominal),
                        'memo' => $rincian->keterangan,
                        'debit_kredit' => (float) $rincian->nominal < 0 ? 'kredit' : 'debit',
                    ];
                }
            }

            if (! empty($referensiList) && Schema::hasTable('pembayaran_pranota_stock_akun_items')) {
                $rincianAkunStock = DB::table('pembayaran_pranota_stock_akun_items as rincian')
                    ->join('pembayaran_pranota_stocks as pembayaran', 'pembayaran.id', '=', 'rincian.pembayaran_pranota_stock_id')
                    ->join('akun_coa as akun', 'akun.id', '=', 'rincian.akun_coa_id')
                    ->whereIn('pembayaran.nomor_pembayaran', $referensiList)
                    ->whereNull('pembayaran.deleted_at')
                    ->orderBy('rincian.id')
                    ->get(['pembayaran.nomor_pembayaran', 'akun.nama_akun', 'rincian.nominal', 'rincian.keterangan']);

                foreach ($rincianAkunStock as $rincian) {
                    $rincianAkunStockMap[$rincian->nomor_pembayaran][] = [
                        'nama_akun' => $rincian->nama_akun,
                        'nominal' => $rincian->nominal,
                        'memo' => $rincian->keterangan,
                    ];
                }
            }

            if (! empty($referensiList) && Schema::hasTable('pembayaran_pranota_uang_jalan_akun_items')) {
                $rincianAkunUangJalan = DB::table('pembayaran_pranota_uang_jalan_akun_items as rincian')
                    ->join('pembayaran_pranota_uang_jalans as pembayaran', 'pembayaran.id', '=', 'rincian.pembayaran_pranota_uang_jalan_id')
                    ->join('akun_coa as akun', 'akun.id', '=', 'rincian.akun_coa_id')
                    ->whereIn('pembayaran.nomor_pembayaran', $referensiList)
                    ->whereNull('pembayaran.deleted_at')
                    ->orderBy('rincian.id')
                    ->get(['pembayaran.nomor_pembayaran', 'pembayaran.jenis_transaksi', 'akun.nama_akun', 'akun.nomor_akun', 'rincian.nominal', 'rincian.memo']);

                foreach ($rincianAkunUangJalan as $rincian) {
                    $rincianAkunUangJalanMap[$rincian->nomor_pembayaran][] = [
                        'nama_akun' => $rincian->nama_akun,
                        'nomor_akun' => $rincian->nomor_akun,
                        'nominal' => $rincian->nominal,
                        'memo' => $rincian->memo,
                        'debit_kredit' => $rincian->jenis_transaksi === 'Debit' ? 'kredit' : 'debit',
                    ];
                }
            }

            if (! empty($referensiList) && Schema::hasTable('pembayaran_pranota_ongkos_truk_akun_items')) {
                $rincianAkunOngkosTruk = DB::table('pembayaran_pranota_ongkos_truk_akun_items as rincian')
                    ->join('pembayaran_pranota_ongkos_truks as pembayaran', 'pembayaran.id', '=', 'rincian.pembayaran_pranota_ongkos_truk_id')
                    ->join('akun_coa as akun', 'akun.id', '=', 'rincian.akun_coa_id')
                    ->whereIn('pembayaran.nomor_pembayaran', $referensiList)
                    ->whereNull('pembayaran.deleted_at')
                    ->orderBy('rincian.id')
                    ->get(['pembayaran.nomor_pembayaran', 'pembayaran.jenis_transaksi', 'akun.nama_akun', 'akun.nomor_akun', 'rincian.nominal', 'rincian.memo']);

                foreach ($rincianAkunOngkosTruk as $rincian) {
                    $rincianAkunOngkosTrukMap[$rincian->nomor_pembayaran][] = [
                        'nama_akun' => $rincian->nama_akun,
                        'nomor_akun' => $rincian->nomor_akun,
                        'nominal' => $rincian->nominal,
                        'memo' => $rincian->memo,
                        'debit_kredit' => $rincian->jenis_transaksi === 'Debit' ? 'kredit' : 'debit',
                    ];
                }
            }

            if (! empty($referensiList) && Schema::hasTable('pembayaran_pranota_vendor_supir_coa_items')) {
                $rincianAkunVendorSupir = DB::table('pembayaran_pranota_vendor_supir_coa_items as rincian')
                    ->join('pembayaran_pranota_vendor_supirs as pembayaran', 'pembayaran.id', '=', 'rincian.pembayaran_id')
                    ->join('akun_coa as akun', 'akun.id', '=', 'rincian.akun_coa_id')
                    ->whereIn('pembayaran.nomor_pembayaran', $referensiList)
                    ->orderBy('rincian.id')
                    ->get(['pembayaran.nomor_pembayaran', 'pembayaran.metode_pembayaran', 'akun.nama_akun', 'akun.nomor_akun', 'rincian.nominal', 'rincian.memo']);

                foreach ($rincianAkunVendorSupir as $rincian) {
                    $rincianAkunVendorSupirMap[$rincian->nomor_pembayaran][] = [
                        'nama_akun' => $rincian->nama_akun,
                        'nomor_akun' => $rincian->nomor_akun,
                        'nominal' => abs((float) $rincian->nominal),
                        'memo' => $rincian->memo,
                        'debit_kredit' => (strtolower($rincian->metode_pembayaran) === 'debit') === ((float) $rincian->nominal < 0) ? 'debit' : 'kredit',
                    ];
                }
            }

            if (! empty($referensiList) && Schema::hasTable('pembayaran_ob_akun_items')) {
                $rincianAkunOb = DB::table('pembayaran_ob_akun_items as rincian')
                    ->join('pembayaran_obs as pembayaran', 'pembayaran.id', '=', 'rincian.pembayaran_ob_id')
                    ->join('akun_coa as akun', 'akun.id', '=', 'rincian.akun_coa_id')
                    ->whereIn('pembayaran.nomor_pembayaran', $referensiList)
                    ->orderBy('rincian.id')
                    ->get(['pembayaran.nomor_pembayaran', 'pembayaran.jenis_transaksi', 'akun.nama_akun', 'akun.nomor_akun', 'rincian.akun_coa_id', 'rincian.nominal', 'rincian.memo']);

                foreach ($rincianAkunOb as $rincian) {
                    $rincianAkunObMap[$rincian->nomor_pembayaran][] = [
                        'nama_akun' => $rincian->nama_akun,
                        'nomor_akun' => $rincian->nomor_akun,
                        'nominal' => $rincian->nominal,
                        'memo' => $rincian->memo,
                        'debit_kredit' => $rincian->jenis_transaksi === 'debit' ? 'kredit' : 'debit',
                    ];
                    $akunPembayaranIds[] = $rincian->akun_coa_id;
                }
            }

            if (! empty($referensiList) && Schema::hasTable('pembayaran_pranota_ob_akun_items')) {
                $rincianAkunPranotaOb = DB::table('pembayaran_pranota_ob_akun_items as rincian')
                    ->join('pembayaran_pranota_obs as pembayaran', 'pembayaran.id', '=', 'rincian.pembayaran_pranota_ob_id')
                    ->join('akun_coa as akun', 'akun.id', '=', 'rincian.akun_coa_id')
                    ->whereIn('pembayaran.nomor_pembayaran', $referensiList)
                    ->orderBy('rincian.id')
                    ->get(['pembayaran.nomor_pembayaran', 'pembayaran.jenis_transaksi', 'akun.nama_akun', 'akun.nomor_akun', 'rincian.nominal', 'rincian.memo']);

                foreach ($rincianAkunPranotaOb as $rincian) {
                    $arahBiaya = strtolower($rincian->jenis_transaksi) === 'debit' ? 'kredit' : 'debit';
                    $rincianAkunPranotaObMap[$rincian->nomor_pembayaran][] = [
                        'nama_akun' => $rincian->nama_akun,
                        'nomor_akun' => $rincian->nomor_akun,
                        'nominal' => $rincian->nominal,
                        'memo' => $rincian->memo,
                        'debit_kredit' => Coa::isPiutangLainLainName($rincian->nama_akun)
                            ? ($arahBiaya === 'debit' ? 'kredit' : 'debit')
                            : $arahBiaya,
                    ];
                }

                if (Schema::hasColumn('pembayaran_pranota_obs', 'akun_dp_id')
                    && Schema::hasColumn('pembayaran_pranota_obs', 'dp_amount')) {
                    $potonganDp = DB::table('pembayaran_pranota_obs as pembayaran')
                        ->leftJoin('akun_coa as akun_dp', 'akun_dp.id', '=', 'pembayaran.akun_dp_id')
                        ->whereIn('pembayaran.nomor_pembayaran', $referensiList)
                        ->where('pembayaran.dp_amount', '>', 0)
                        ->get([
                            'pembayaran.nomor_pembayaran',
                            'pembayaran.jenis_transaksi',
                            'pembayaran.dp_amount',
                            'pembayaran.akun_dp_id',
                            'akun_dp.nama_akun',
                            'akun_dp.nomor_akun',
                        ]);

                    foreach ($potonganDp as $dp) {
                        $rincianAkunPranotaObMap[$dp->nomor_pembayaran][] = [
                            'nama_akun' => $dp->nama_akun ?? 'Akun DP tidak ditemukan',
                            'nomor_akun' => $dp->nomor_akun,
                            'nominal' => $dp->dp_amount,
                            'memo' => 'Potongan DP',
                            'debit_kredit' => strtolower($dp->jenis_transaksi) === 'debit' ? 'debit' : 'kredit',
                        ];

                        if ($dp->akun_dp_id) {
                            $akunPembayaranIds[] = $dp->akun_dp_id;
                        }
                    }
                }
            }

            // CAT stores all selected accounts in detail rows; the header holds only the first account.
            $rincianAkunCatMap = [];
            if (! empty($referensiList) && Schema::hasTable('pembayaran_pranota_cat_akun_items')) {
                $payments = \App\Models\PembayaranPranotaCat::with('akunItems.akunCoa')
                    ->whereIn('nomor_pembayaran', $referensiList)->get();
                foreach ($payments as $payment) {
                    $rincianAkunCatMap[$payment->nomor_pembayaran] = $payment->akunItems->map(fn ($item) => [
                        'nama_akun' => $item->akunCoa?->nama_akun ?? '-',
                        'nomor_akun' => $item->akunCoa?->nomor_akun,
                        'nominal' => (float) $item->nominal,
                        'memo' => $item->memo,
                    ])->all();
                }
            }

            // -------------------------------------------------------
            // Attach nomor_accurate dan Sortir
            // -------------------------------------------------------
            $akunPembayaranIds = array_merge($akunPembayaranIds, $transactions->pluck('akun_coa_id')->filter()->all());
            $akunModels = Coa::whereIn('id', array_unique($akunPembayaranIds))->get()->keyBy('id');
            $namaAkunMap = $akunModels->pluck('nama_akun', 'id');

            foreach ($transactions as $t) {
                $t->nomor_accurate = $t->getRawOriginal('nomor_accurate') ?? $nomorAccurateMap[$t->nomor_referensi] ?? null;
                $akun = $akunPembayaranMap[$t->nomor_referensi] ?? null;
                $t->akun_pembayaran = $namaAkunMap[$akun] ?? $akun;
                if (! empty($rincianAkunCatMap[$t->nomor_referensi])) {
                    $t->rincian_akun_pembayaran = $rincianAkunCatMap[$t->nomor_referensi];
                } elseif ($t->akun_coa_id && $akunModels->has($t->akun_coa_id)) {
                    $account = $akunModels->get($t->akun_coa_id);
                    $t->akun_pembayaran = $account->nama_akun;
                    $t->rincian_akun_pembayaran = [[
                        'nama_akun' => $account->nama_akun,
                        'nomor_akun' => $account->nomor_akun,
                        'nominal' => max((float) $t->debit, (float) $t->kredit),
                        'memo' => $t->memo,
                    ]];
                } elseif ($t->jenis_transaksi === 'Transaksi Utang Karyawan' && ! empty($rincianUtangKaryawanMap[$t->nomor_referensi])) {
                    $t->rincian_akun_pembayaran = $rincianUtangKaryawanMap[$t->nomor_referensi];
                } elseif ($t->jenis_transaksi === 'Pembayaran Aktivitas Lain' && ! empty($rincianAkunPalMap[$t->nomor_referensi])) {
                    $arahPembayaran = $arahPembayaranPalMap[$t->nomor_referensi] ?? null;
                    $t->rincian_akun_pembayaran = array_map(function ($detail) use ($akunModels, $arahPembayaran) {
                        $akunDetail = $akunModels->get($detail['akun_coa_id']);
                        $arahAkun = $detail['debit_kredit'] ?? match ($arahPembayaran) {
                            'debit' => 'kredit',
                            'kredit' => 'debit',
                            default => null,
                        };

                        return [
                            'nama_akun' => $akunDetail?->nama_akun ?? 'Akun dihapus',
                            'nomor_akun' => $akunDetail?->nomor_akun,
                            'nominal' => $detail['nominal'],
                            'memo' => $detail['memo'] ?? null,
                            'debit_kredit' => $arahAkun,
                        ];
                    }, $rincianAkunPalMap[$t->nomor_referensi]);
                } elseif ($t->jenis_transaksi === 'pembayaran_pranota_batam' && ! empty($rincianAkunBatamMap[$t->nomor_referensi])) {
                    $t->rincian_akun_pembayaran = $rincianAkunBatamMap[$t->nomor_referensi];
                } elseif ($t->jenis_transaksi === 'Pembayaran Pranota Uang Jalan' && ! empty($rincianAkunUangJalanMap[$t->nomor_referensi])) {
                    $t->rincian_akun_pembayaran = $rincianAkunUangJalanMap[$t->nomor_referensi];
                } elseif ($t->jenis_transaksi === 'Pembayaran Pranota Ongkos Truk' && ! empty($rincianAkunOngkosTrukMap[$t->nomor_referensi])) {
                    $t->rincian_akun_pembayaran = $rincianAkunOngkosTrukMap[$t->nomor_referensi];
                } elseif ($t->jenis_transaksi === 'Pembayaran Pranota Invoice Vendor' && ! empty($rincianAkunVendorSupirMap[$t->nomor_referensi])) {
                    $t->rincian_akun_pembayaran = $rincianAkunVendorSupirMap[$t->nomor_referensi];
                } elseif ($t->jenis_transaksi === 'Pembayaran Pranota OB' && ! empty($rincianAkunPranotaObMap[$t->nomor_referensi])) {
                    $t->rincian_akun_pembayaran = $rincianAkunPranotaObMap[$t->nomor_referensi];
                } elseif (! empty($rincianAkunObMap[$t->nomor_referensi])) {
                    $t->rincian_akun_pembayaran = $rincianAkunObMap[$t->nomor_referensi];
                } else {
                    $t->rincian_akun_pembayaran = $t->jenis_transaksi === 'Pembayaran Pranota Stock'
                        ? ($rincianAkunStockMap[$t->nomor_referensi] ?? [])
                        : [];
                }
            }

            // Urutkan: TOP UP SALDO AWAL paling atas, sisanya by nomor_accurate
            $transactions = $transactions->sortBy(function ($t) {
                // Prioritas 1: Top Up Saldo Awal (selalu paling atas)
                if (str_contains(strtoupper($t->keterangan ?? ''), 'TOP UP SALDO AWAL')) {
                    return '0000000000';
                }

                $key = $t->nomor_accurate ?? $t->nomor_referensi ?? '';

                // Pastikan null/kosong muncul di paling bawah (setelah transaksi yang punya nomor)
                return $key === '' ? 'ZZZZZZZZZZ' : $key;
            })->values();

            // -------------------------------------------------------
            // Hitung Running Balances (berdasarkan urutan yang sudah disortir)
            // -------------------------------------------------------
            $runningBalance = $saldoAwal;

            foreach ($transactions as $t) {
                $runningBalance += $t->debit;
                $runningBalance -= $t->kredit;

                $totalDebit += $t->debit;
                $totalKredit += $t->kredit;

                // Add virtual attribute for view rendering
                $t->running_balance = $runningBalance;
            }

            $saldoAkhir = $runningBalance;
        }

        return view('report.kas-truck.index', [...$this->reportOptions(), ...compact(
            'akunCoa',
            'accountName',
            'transactions',
            'saldoAwal',
            'saldoAkhir',
            'totalDebit',
            'totalKredit'
        )]);
    }

    private function applyPalNetCashAmounts($transactions, int $bankAccountId)
    {
        $references = $transactions->pluck('nomor_referensi')->filter()->unique();
        if ($references->isEmpty()) {
            return $transactions;
        }

        $netAmounts = DB::table('pembayaran_aktivitas_lains')
            ->whereIn('nomor', $references)
            ->where('akun_bank_id', $bankAccountId)
            ->where('pph_nominal', '>', 0)
            ->whereNull('deleted_at')
            ->pluck('grand_total', 'nomor');

        foreach ($transactions as $transaction) {
            $netAmount = $netAmounts[$transaction->nomor_referensi] ?? null;
            if ($netAmount === null || $transaction->jenis_transaksi !== 'Pembayaran Aktivitas Lain') {
                continue;
            }

            if ($transaction->debit > 0) {
                $transaction->debit = $netAmount;
            } elseif ($transaction->kredit > 0) {
                $transaction->kredit = $netAmount;
            }
        }

        return $transactions;
    }

    public function topup(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'nominal' => 'required|numeric|min:1',
            'keterangan' => 'required|string',
        ]);

        $akunCoa = $this->account();

        if (! $akunCoa) {
            return redirect()->back()->with('error', 'Gagal, Akun COA master tidak ditemukan di sistem.');
        }

        CoaTransaction::create([
            'coa_id' => $akunCoa->id,
            'tanggal_transaksi' => $request->tanggal,
            'nomor_referensi' => $request->no_referensi ?? '-',
            'jenis_transaksi' => 'Debit', // Memasukkan dana
            'keterangan' => $request->keterangan,
            'debit' => $request->nominal,
            'kredit' => 0,
            'created_by' => auth()->id() ?? 1,
        ]);

        return redirect()->back()->with('success', 'Top-Up Saldo berhasil direkam ke riwayat '.$this->reportLabel.'!');
    }

    public function swap($id)
    {
        $account = $this->account();
        abort_unless($account, 404);
        $trx = CoaTransaction::where('coa_id', $account->id)->findOrFail($id);
        if ($trx->jenis_transaksi === 'Top Up Kas Batam') {
            return $this->swapTopupPair($trx);
        }

        // Swap values
        $tempDebit = $trx->debit;
        $trx->debit = $trx->kredit;
        $trx->kredit = $tempDebit;

        // Update jenis_transaksi if needed
        if ($trx->debit > 0) {
            $trx->jenis_transaksi = 'Debit';
        } elseif ($trx->kredit > 0) {
            $trx->jenis_transaksi = 'Kredit';
        }

        $trx->save();

        return redirect()->back()->with('success', 'Berhasil menukar posisi Pemasukan/Pengeluaran!');
    }

    protected function swapTopupPair(CoaTransaction $transaction)
    {
        DB::transaction(function () use ($transaction) {
            $pair = CoaTransaction::find($transaction->paired_transaction_id);
            if (! $pair) {
                throw ValidationException::withMessages(['topup' => 'Pasangan jurnal top up tidak ditemukan.']);
            }
            $accounts = Coa::whereIn('id', [$transaction->coa_id, $pair->coa_id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $entries = CoaTransaction::whereIn('id', [$transaction->id, $pair->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $bankEntry = $entries->get($transaction->id);
            $sourceEntry = $entries->get($pair->id);
            if ($accounts->count() !== 2 || ! $bankEntry || ! $sourceEntry
                || $bankEntry->paired_transaction_id !== $sourceEntry->id || $sourceEntry->paired_transaction_id !== $bankEntry->id
                || $bankEntry->debit !== $sourceEntry->kredit || $bankEntry->kredit !== $sourceEntry->debit) {
                throw ValidationException::withMessages(['topup' => 'Pasangan jurnal top up tidak seimbang dan tidak dapat ditukar.']);
            }
            foreach ($entries as $entry) {
                $account = $accounts->get($entry->coa_id);
                $account->saldo = (float) $account->saldo + 2 * ((float) $entry->kredit - (float) $entry->debit);
                $account->save();
                $entry->update(['debit' => $entry->kredit, 'kredit' => $entry->debit, 'saldo' => $account->saldo]);
            }
        });

        return back()->with('success', 'Posisi debit/kredit kedua jurnal top up dan saldo kedua akun berhasil ditukar.');
    }

    public function updateStartingBalance(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'saldo_awal' => 'required|numeric',
        ]);

        $akunCoa = $this->account();

        if (! $akunCoa) {
            return redirect()->back()->with('error', 'Gagal, Akun COA master tidak ditemukan di sistem.');
        }

        $startDate = $request->input('start_date');
        $newSaldoAwal = $request->input('saldo_awal');

        // Calculate current initial balance (before start date)
        $currentSaldoAwal = 0;
        $pastTransactions = CoaTransaction::where('coa_id', $akunCoa->id)
            ->whereDate('tanggal_transaksi', '<', $startDate)
            ->get();

        foreach ($pastTransactions as $pt) {
            $currentSaldoAwal += $pt->debit;
            $currentSaldoAwal -= $pt->kredit;
        }

        $difference = $newSaldoAwal - $currentSaldoAwal;
        $adjustmentDate = \Carbon\Carbon::parse($startDate)->subDay()->format('Y-m-d');

        // Find existing adjustment transaction on the day before start date
        $adjustmentTrx = CoaTransaction::where('coa_id', $akunCoa->id)
            ->whereDate('tanggal_transaksi', $adjustmentDate)
            ->where('keterangan', 'Penyesuaian Saldo Sebelum Periode')
            ->first();

        if ($adjustmentTrx) {
            $netTrx = $adjustmentTrx->debit - $adjustmentTrx->kredit;
            $newNet = $netTrx + $difference;

            if ($newNet == 0) {
                $adjustmentTrx->delete();
            } else {
                $adjustmentTrx->update([
                    'debit' => $newNet > 0 ? $newNet : 0,
                    'kredit' => $newNet < 0 ? abs($newNet) : 0,
                    'jenis_transaksi' => $newNet > 0 ? 'Debit' : 'Kredit',
                ]);
            }
        } else {
            if ($difference != 0) {
                CoaTransaction::create([
                    'coa_id' => $akunCoa->id,
                    'tanggal_transaksi' => $adjustmentDate,
                    'nomor_referensi' => '-',
                    'jenis_transaksi' => $difference > 0 ? 'Debit' : 'Kredit',
                    'keterangan' => 'Penyesuaian Saldo Sebelum Periode',
                    'debit' => $difference > 0 ? $difference : 0,
                    'kredit' => $difference < 0 ? abs($difference) : 0,
                    'created_by' => auth()->id() ?? 1,
                ]);
            }
        }

        return redirect()->route($this->routePrefix.'.view', [
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'search' => $request->input('search'),
        ])->with('success', 'Saldo Sebelum Periode (Mulai) berhasil disesuaikan!');
    }
}

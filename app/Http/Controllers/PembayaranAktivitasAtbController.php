<?php

namespace App\Http\Controllers;

use App\Models\Coa;
use App\Models\CoaTransaction;
use App\Models\PembayaranAktivitasAtb;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PembayaranAktivitasAtbController extends Controller
{
    public function index(Request $request)
    {
        $query = PembayaranAktivitasAtb::with(['creator', 'approver']);
        if ($request->filled('tanggal_dari')) {
            $query->whereDate('tanggal', '>=', $request->tanggal_dari);
        }
        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('tanggal', '<=', $request->tanggal_sampai);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nomor', 'like', "%{$search}%")
                    ->orWhere('nomor_accurate', 'like', "%{$search}%")
                    ->orWhere('jenis_aktivitas', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }
        $pembayarans = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->withQueryString();
        $akunIds = $pembayarans->pluck('akun_coa_id')->merge($pembayarans->pluck('akun_bank_id'))->filter()->unique();
        $akunCoas = DB::table('akun_coa')->whereIn('id', $akunIds)->get()->keyBy('id');

        return view('pembayaran-aktivitas-atb.index', compact('pembayarans', 'akunCoas'));
    }

    public function create(Request $request)
    {
        // Default: Direct payment form
        $nomor = PembayaranAktivitasAtb::generateNomor();
        $akunBiaya = DB::table('akun_coa')
            ->orderBy('kode_nomor')
            ->get();
        $mobils = DB::table('mobils')
            ->select('id', 'nomor_polisi', 'merek', 'jenis', 'no_kir')
            ->orderBy('nomor_polisi')
            ->get();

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

        $akunBank = DB::table('akun_coa')
            ->where(function ($q) {
                $q->where('tipe_akun', 'like', '%kas%')
                    ->orWhere('tipe_akun', 'like', '%bank%');
            })
            ->orderBy('kode_nomor')
            ->get();

        $karyawans = DB::table('karyawans')
            ->select('id', 'nama_lengkap', 'pekerjaan')
            ->orderBy('nama_lengkap')
            ->get();

        // Get surat jalans for adjustment payments from surat_jalans table
        $suratJalansRegular = DB::table('surat_jalans')
            ->leftJoin('uang_jalans', 'surat_jalans.id', '=', 'uang_jalans.surat_jalan_id')
            ->select(
                'surat_jalans.id',
                'surat_jalans.no_surat_jalan',
                'surat_jalans.tujuan_pengiriman',
                DB::raw('COALESCE(uang_jalans.jumlah_total, 0) as uang_jalan'),
                DB::raw("'regular' as source")
            )
            ->whereNotNull('surat_jalans.no_surat_jalan')
            ->where('surat_jalans.no_surat_jalan', '!=', '')
            ->get();

        // Get surat jalans for adjustment payments from surat_jalan_bongkarans table
        $suratJalansBongkar = DB::table('surat_jalan_bongkarans')
            ->leftJoin('uang_jalans', 'surat_jalan_bongkarans.id', '=', 'uang_jalans.surat_jalan_bongkaran_id')
            ->select(
                'surat_jalan_bongkarans.id',
                DB::raw('surat_jalan_bongkarans.nomor_surat_jalan as no_surat_jalan'),
                'surat_jalan_bongkarans.tujuan_pengiriman',
                DB::raw('COALESCE(uang_jalans.jumlah_total, 0) as uang_jalan'),
                DB::raw("'bongkar' as source")
            )
            ->whereNotNull('surat_jalan_bongkarans.nomor_surat_jalan')
            ->where('surat_jalan_bongkarans.nomor_surat_jalan', '!=', '')
            ->get();

        // Combine both surat jalans
        $suratJalans = $suratJalansRegular->merge($suratJalansBongkar)
            ->sortBy('no_surat_jalan')
            ->values();

        $akunPph = DB::table('akun_coa')->orderBy('nomor_akun')->orderBy('nama_akun')->get();

        return view('pembayaran-aktivitas-atb.create', compact('nomor', 'akunBiaya', 'akunBank', 'akunPph', 'mobils', 'voyages', 'karyawans', 'suratJalans'));
    }

    public function store(Request $request)
    {
        $requiresDoubleBook = PembayaranAktivitasAtb::requiresDoubleBook($request->input('jenis_aktivitas'), $request->input('lokasi'));
        $isVehiclePayment = $request->input('jenis_aktivitas') === 'Pembayaran Kendaraan';
        $usePerAccountDirection = $request->input('jenis_aktivitas') === 'Pembayaran Lain Lain'
            && $request->boolean('gunakan_debit_kredit_per_akun');
        $hasAkunDetails = $request->input('jenis_aktivitas') === 'Pembayaran Lain Lain'
            || ($isVehiclePayment && $request->filled('akun_details'));
        $hasLineDirections = $usePerAccountDirection || ($isVehiclePayment && collect($request->input('akun_details', []))
            ->every(fn ($detail) => is_array($detail) && filled($detail['debit_kredit'] ?? null)));
        $hasVehicleDetails = $isVehiclePayment
            && in_array($request->input('sub_jenis_kendaraan'), ['KIR', 'Lain Lain']);
        if ($hasVehicleDetails) {
            $request->merge([
                'jumlah' => collect($request->input('kendaraan_details', []))->sum('nominal'),
            ]);
        }
        $validVehicleNumbers = DB::table('mobils')
            ->get(['nomor_polisi', 'no_kir'])
            ->map(fn ($mobil) => $mobil->nomor_polisi ?: $mobil->no_kir)
            ->filter()
            ->values()
            ->all();
        $validated = $request->validate([
            'nomor_accurate' => 'nullable|string|max:255',
            'tanggal' => 'required|date',
            'jenis_aktivitas' => 'required|string|max:255',
            'lokasi' => 'required|in:jakarta,batam',
            'pph_persen' => 'required_if:jenis_aktivitas,Pembayaran Kendaraan|nullable|in:0,2,2.5',
            'pph_manual' => 'nullable|boolean',
            'pph_nominal' => 'required_if:pph_manual,1|nullable|integer|min:0|lte:jumlah',
            'jenis_penyesuaian' => 'nullable|string|max:255',
            'tipe_penyesuaian' => 'nullable|array',
            'tipe_penyesuaian.*' => 'string|in:mel,parkir,pelancar,kawalan,krani',
            'tipe_penyesuaian_detail' => 'nullable|array',
            'tipe_penyesuaian_detail.*.tipe' => 'required|string|in:mel,parkir,pelancar,kawalan,krani',
            'tipe_penyesuaian_detail.*.nominal' => 'required|integer|min:0',
            'sub_jenis_kendaraan' => 'nullable|string|max:255',
            'nomor_polisi' => 'nullable|string|max:255',
            'nomor_polisi_list' => [Rule::requiredIf($hasVehicleDetails), 'nullable', 'array', 'min:1'],
            'nomor_polisi_list.*' => 'required|string|max:255|distinct',
            'kendaraan_details' => [Rule::requiredIf($hasVehicleDetails), 'nullable', 'array', 'min:1'],
            'kendaraan_details.*.nomor_polisi' => ['required', 'string', 'max:255', 'distinct', Rule::in($validVehicleNumbers)],
            'kendaraan_details.*.nominal' => 'required|integer|min:1',
            'kendaraan_details.*.memo' => 'nullable|string|max:500',
            'nomor_voyage' => 'nullable|string|max:255',
            'no_surat_jalan' => 'nullable|string|max:255',
            'penerima' => 'required|string|max:255',
            'keterangan' => 'required|string',
            'jumlah' => ($hasAkunDetails ? 'nullable' : 'required').'|integer|min:0',
            'debit_kredit' => ($requiresDoubleBook && (! $hasAkunDetails || (! $isVehiclePayment && ! $hasLineDirections)) ? 'required' : 'nullable').'|in:debit,kredit',
            'akun_coa_id' => ($requiresDoubleBook && ! $hasAkunDetails ? 'required' : 'nullable').'|exists:akun_coa,id',
            'akun_details' => [Rule::requiredIf($hasAkunDetails), 'nullable', 'array', 'min:1'],
            'gunakan_debit_kredit_per_akun' => 'nullable|boolean',
            'akun_details.*.akun_coa_id' => ['required', 'integer', 'exists:akun_coa,id', 'different:akun_bank_id'],
            'akun_details.*.debit_kredit' => [$usePerAccountDirection ? 'required' : 'nullable', 'in:debit,kredit'],
            'akun_details.*.nominal' => ['required', 'integer', 'min:1'],
            'akun_details.*.memo' => ['nullable', 'string', 'max:500'],
            'akun_bank_id' => ($requiresDoubleBook ? 'required' : 'nullable').'|exists:akun_coa,id',
            'akun_pph_id' => [Rule::requiredIf(in_array($request->input('jenis_aktivitas'), ['Pembayaran Kendaraan', 'Pembayaran Lain Lain'], true) && (float) $request->input('pph_persen') > 0), 'nullable', 'exists:akun_coa,id', 'different:akun_coa_id', 'different:akun_bank_id'],
        ]);

        $validated['pph_persen'] = in_array($validated['jenis_aktivitas'], ['Pembayaran Kendaraan', 'Pembayaran Lain Lain'], true)
            ? ($validated['pph_persen'] ?? null)
            : null;
        $validated['pph_manual'] = in_array($validated['jenis_aktivitas'], ['Pembayaran Kendaraan', 'Pembayaran Lain Lain'], true)
            && (bool) ($validated['pph_manual'] ?? false);
        $validated['gunakan_debit_kredit_per_akun'] = $usePerAccountDirection;
        if (! in_array($validated['jenis_aktivitas'], ['Pembayaran Kendaraan', 'Pembayaran Lain Lain'], true) || (float) $validated['pph_persen'] <= 0) {
            $validated['akun_pph_id'] = null;
        }
        if (! $requiresDoubleBook) {
            $validated['debit_kredit'] = null;
            $validated['akun_coa_id'] = null;
            $validated['akun_bank_id'] = null;
        }
        if ($hasAkunDetails) {
            $validated['akun_details'] = array_values($validated['akun_details']);
            if (! $hasLineDirections) {
                $detailDirection = $isVehiclePayment ? 'debit'
                    : ($validated['debit_kredit'] === 'debit' ? 'kredit' : 'debit');
                $validated['akun_details'] = array_map(function ($detail) use ($detailDirection) {
                    $detail['debit_kredit'] = $detailDirection;

                    return $detail;
                }, $validated['akun_details']);
            }
            if ($isVehiclePayment && collect($validated['akun_details'])->contains(fn ($detail) => $detail['debit_kredit'] !== 'debit')) {
                throw ValidationException::withMessages(['akun_details' => 'Rincian akun biaya kendaraan harus berupa debit.']);
            }
            if (! empty($validated['akun_pph_id']) && collect($validated['akun_details'])->contains(fn ($detail) => (int) $detail['akun_coa_id'] === (int) $validated['akun_pph_id'])) {
                throw ValidationException::withMessages(['akun_details' => 'Akun PPh tidak boleh digunakan sebagai akun biaya.']);
            }
            $net = $this->akunDetailsNet($validated['akun_details']);
            if ($net === 0) {
                throw ValidationException::withMessages(['akun_details' => 'Selisih debit dan kredit harus lebih dari nol agar Bank/Kas memiliki nilai transaksi.']);
            }
            $validated['jumlah'] = abs($net);
            $validated['debit_kredit'] = $net > 0 ? 'kredit' : 'debit';
            $validated['akun_coa_id'] = $requiresDoubleBook ? $validated['akun_details'][0]['akun_coa_id'] : null;
        } else {
            $validated['akun_details'] = null;
        }
        $validated['kendaraan_details'] = $hasVehicleDetails
            ? array_values($validated['kendaraan_details'])
            : null;
        if ($hasVehicleDetails) {
            if ($hasAkunDetails && $validated['jumlah'] !== array_sum(array_column($validated['kendaraan_details'], 'nominal'))) {
                throw ValidationException::withMessages(['akun_details' => 'Total rincian akun harus sama dengan total biaya kendaraan.']);
            }
            $validated['nomor_polisi_list'] = array_column($validated['kendaraan_details'], 'nomor_polisi');
            $validated['jumlah'] = array_sum(array_column($validated['kendaraan_details'], 'nominal'));
        } else {
            $validated['nomor_polisi_list'] = $validated['jenis_aktivitas'] === 'Pembayaran Kendaraan'
                && $validated['sub_jenis_kendaraan'] === 'Lain Lain'
                    ? array_values($validated['nomor_polisi_list'])
                    : null;
        }
        if ($validated['nomor_polisi_list']) {
            $validated['nomor_polisi'] = $validated['nomor_polisi_list'][0];
        }

        $maxAttempts = 3;
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                DB::beginTransaction();

                // Generate nomor pembayaran (uses lockForUpdate inside transaction)
                $validated['nomor'] = PembayaranAktivitasAtb::generateNomor();
                $validated['created_by'] = Auth::id();

                // Create main payment record
                $pembayaran = PembayaranAktivitasAtb::create($validated);

                // Implement Double Book Accounting
                if ($requiresDoubleBook) {
                    $this->createDoubleBookJournal($pembayaran, $validated);
                }

                // Logic to delete Prospek record if "Pembayaran Adjusment Uang Jalan" / "Pembayaran Adjustment Uang Jalan" and "pengembalian penuh"
                $isAdjustment = in_array($validated['jenis_aktivitas'], ['Pembayaran Adjusment Uang Jalan', 'Pembayaran Adjustment Uang Jalan']);
                if ($isAdjustment && ($validated['jenis_penyesuaian'] ?? null) === 'pengembalian penuh') {
                    if (! empty($validated['no_surat_jalan'])) {
                        \App\Models\Prospek::where('no_surat_jalan', $validated['no_surat_jalan'])->delete();
                    }
                }

                DB::commit();

                return redirect()->route('pembayaran-aktivitas-atb.index')
                    ->with('success', 'Data pembayaran berhasil disimpan'.($requiresDoubleBook ? ' dengan jurnal double book accounting' : '').
                        (($isAdjustment && ($validated['jenis_penyesuaian'] ?? null) === 'pengembalian penuh') ? ' dan Data Prospek dihapus' : ''));

            } catch (\Illuminate\Database\QueryException $e) {
                DB::rollBack();
                // Retry on duplicate nomor (race condition) up to $maxAttempts times
                if ($e->errorInfo[1] === 1062 && $attempt < $maxAttempts) {
                    continue;
                }

                return back()->withInput()->with('error', 'Gagal menyimpan data: '.$e->getMessage());
            } catch (\Exception $e) {
                DB::rollBack();

                return back()->withInput()->with('error', 'Gagal menyimpan data: '.$e->getMessage());
            }
        }

        return back()->withInput()->with('error', 'Gagal menyimpan data: tidak dapat menghasilkan nomor unik setelah beberapa percobaan.');
    }

    /**
     * Create Double Book Accounting Journal Entries
     */
    private function createDoubleBookJournal($pembayaran, $validated)
    {
        // Get account information
        $akunBank = Coa::find($validated['akun_bank_id']);
        $pphNominal = (int) $pembayaran->pph_nominal;
        $jumlahBank = (int) $pembayaran->grand_total;
        $akunPph = $pphNominal > 0 ? Coa::findOrFail($pembayaran->akun_pph_id) : null;

        $tanggal = $validated['tanggal'];
        $jumlah = $validated['jumlah'];
        $jenisTransaksi = $validated['debit_kredit'];
        $nomorReferensi = $pembayaran->nomor;
        $keterangan = "Pembayaran Aktivitas ATB - {$validated['jenis_aktivitas']}";
        $jenisTransaksiDesc = 'Pembayaran Aktivitas ATB';
        $akunDetails = $validated['akun_details'] ?? [[
            'akun_coa_id' => $validated['akun_coa_id'],
            'nominal' => $jumlah,
        ]];

        if (isset($akunDetails[0]['debit_kredit'])) {
            $net = $this->akunDetailsNet($akunDetails);
            $this->createExpenseJournalLines($akunDetails, $tanggal, $nomorReferensi, $jenisTransaksiDesc, $keterangan.' - '.$validated['keterangan'], true);
            $bankDebit = $net < 0;
            $bankAmount = abs($net) - $pphNominal;
            $bankSaldo = $akunBank->saldo + ($bankDebit ? $bankAmount : -$bankAmount);
            $this->createCoaTransaction([
                'coa_id' => $akunBank->id,
                'tanggal_transaksi' => $tanggal,
                'nomor_referensi' => $nomorReferensi,
                'jenis_transaksi' => $jenisTransaksiDesc,
                'keterangan' => $keterangan.' - '.$validated['keterangan'],
                'debit' => $bankDebit ? $bankAmount : 0,
                'kredit' => $bankDebit ? 0 : $bankAmount,
                'saldo' => $bankSaldo,
                'created_by' => Auth::id(),
            ]);
            $akunBank->update(['saldo' => $bankSaldo]);
            if ($akunPph) {
                $pphSaldo = $akunPph->saldo + ($bankDebit ? $pphNominal : -$pphNominal);
                $this->createCoaTransaction([
                    'coa_id' => $akunPph->id,
                    'tanggal_transaksi' => $tanggal,
                    'nomor_referensi' => $nomorReferensi,
                    'jenis_transaksi' => $jenisTransaksiDesc,
                    'keterangan' => $keterangan.' - Potongan PPh',
                    'debit' => 0,
                    'kredit' => $pphNominal,
                    'saldo' => $pphSaldo,
                    'created_by' => Auth::id(),
                ]);
                $akunPph->update(['saldo' => $pphSaldo]);
            }

            return;
        }

        // Create journal entries based on debit/credit selection
        if ($jenisTransaksi === 'kredit') {
            // KREDIT: Increase expense/cost account, decrease bank account
            // Dr. Expense Account (+)
            $this->createExpenseJournalLines($akunDetails, $tanggal, $nomorReferensi, $jenisTransaksiDesc, $keterangan.' - '.$validated['keterangan'], true);

            // Cr. Bank Account (-)
            $this->createCoaTransaction([
                'coa_id' => $akunBank->id,
                'tanggal_transaksi' => $tanggal,
                'nomor_referensi' => $nomorReferensi,
                'jenis_transaksi' => $jenisTransaksiDesc,
                'keterangan' => $keterangan.' - '.$validated['keterangan'],
                'debit' => 0,
                'kredit' => $jumlahBank,
                'saldo' => $akunBank->saldo - $jumlahBank,
                'created_by' => Auth::id(),
            ]);

            // Update account balance
            $akunBank->update(['saldo' => $akunBank->saldo - $jumlahBank]);
            if ($akunPph) {
                $this->createCoaTransaction([
                    'coa_id' => $akunPph->id,
                    'tanggal_transaksi' => $tanggal,
                    'nomor_referensi' => $nomorReferensi,
                    'jenis_transaksi' => $jenisTransaksiDesc,
                    'keterangan' => $keterangan.' - Potongan PPh',
                    'debit' => 0,
                    'kredit' => $pphNominal,
                    'saldo' => $akunPph->saldo - $pphNominal,
                    'created_by' => Auth::id(),
                ]);
                $akunPph->update(['saldo' => $akunPph->saldo - $pphNominal]);
            }
        } else {
            // DEBIT: Increase bank account, decrease expense/cost account
            // Dr. Bank Account (+)
            $this->createCoaTransaction([
                'coa_id' => $akunBank->id,
                'tanggal_transaksi' => $tanggal,
                'nomor_referensi' => $nomorReferensi,
                'jenis_transaksi' => $jenisTransaksiDesc,
                'keterangan' => $keterangan.' - '.$validated['keterangan'],
                'debit' => $jumlahBank,
                'kredit' => 0,
                'saldo' => $akunBank->saldo + $jumlahBank,
                'created_by' => Auth::id(),
            ]);

            // Update account balance
            $akunBank->update(['saldo' => $akunBank->saldo + $jumlahBank]);

            // Cr. Expense Account (-)
            $this->createExpenseJournalLines($akunDetails, $tanggal, $nomorReferensi, $jenisTransaksiDesc, $keterangan.' - '.$validated['keterangan'], false);
            if ($akunPph) {
                $this->createCoaTransaction([
                    'coa_id' => $akunPph->id,
                    'tanggal_transaksi' => $tanggal,
                    'nomor_referensi' => $nomorReferensi,
                    'jenis_transaksi' => $jenisTransaksiDesc,
                    'keterangan' => $keterangan.' - Pengembalian PPh',
                    'debit' => $pphNominal,
                    'kredit' => 0,
                    'saldo' => $akunPph->saldo + $pphNominal,
                    'created_by' => Auth::id(),
                ]);
                $akunPph->update(['saldo' => $akunPph->saldo + $pphNominal]);
            }
        }
    }

    private function createExpenseJournalLines(array $details, $tanggal, string $nomorReferensi, string $jenisTransaksi, string $keterangan, bool $isDebit): void
    {
        foreach ($details as $detail) {
            $lineIsDebit = isset($detail['debit_kredit']) ? $detail['debit_kredit'] === 'debit' : $isDebit;
            $akun = Coa::findOrFail($detail['akun_coa_id']);
            $nominal = (int) $detail['nominal'];
            $saldo = $akun->saldo + ($lineIsDebit ? $nominal : -$nominal);
            $memo = trim((string) ($detail['memo'] ?? ''));
            $this->createCoaTransaction([
                'coa_id' => $akun->id,
                'tanggal_transaksi' => $tanggal,
                'nomor_referensi' => $nomorReferensi,
                'jenis_transaksi' => $jenisTransaksi,
                'keterangan' => $memo === '' ? $keterangan : $keterangan.' - '.$memo,
                'debit' => $lineIsDebit ? $nominal : 0,
                'kredit' => $lineIsDebit ? 0 : $nominal,
                'saldo' => $saldo,
                'created_by' => Auth::id(),
            ]);
            $akun->update(['saldo' => $saldo]);
        }
    }

    private function akunDetailsNet(array $details): int
    {
        return array_reduce($details, fn (int $net, array $detail) => $net
            + ($detail['debit_kredit'] === 'debit' ? 1 : -1) * (int) $detail['nominal'], 0);
    }

    /**
     * Create individual COA transaction entry
     */
    private function createCoaTransaction($data)
    {
        return CoaTransaction::create($data);
    }

    public function show(PembayaranAktivitasAtb $pembayaranAktivitasAtb)
    {
        $pembayaranAktivitasAtb->load(['creator', 'approver', 'akunPph']);

        return view('pembayaran-aktivitas-atb.show', compact('pembayaranAktivitasAtb'));
    }

    public function edit(PembayaranAktivitasAtb $pembayaranAktivitasAtb)
    {
        $akunBiaya = DB::table('akun_coa')
            ->orderBy('kode_nomor')
            ->get();

        $mobils = DB::table('mobils')
            ->select('id', 'nomor_polisi', 'merek', 'jenis', 'no_kir')
            ->orderBy('nomor_polisi')
            ->get();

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

        $akunBank = DB::table('akun_coa')
            ->where(function ($q) {
                $q->where('tipe_akun', 'like', '%kas%')
                    ->orWhere('tipe_akun', 'like', '%bank%');
            })
            ->orderBy('kode_nomor')
            ->get();

        $karyawans = DB::table('karyawans')
            ->select('id', 'nama_lengkap', 'pekerjaan')
            ->orderBy('nama_lengkap')
            ->get();

        // Get surat jalans for adjustment payments from surat_jalans table
        $suratJalansRegular = DB::table('surat_jalans')
            ->leftJoin('uang_jalans', 'surat_jalans.id', '=', 'uang_jalans.surat_jalan_id')
            ->select(
                'surat_jalans.id',
                'surat_jalans.no_surat_jalan',
                'surat_jalans.tujuan_pengiriman',
                DB::raw('COALESCE(uang_jalans.jumlah_total, 0) as uang_jalan'),
                DB::raw("'regular' as source")
            )
            ->whereNotNull('surat_jalans.no_surat_jalan')
            ->where('surat_jalans.no_surat_jalan', '!=', '')
            ->get();

        // Get surat jalans for adjustment payments from surat_jalan_bongkarans table
        $suratJalansBongkar = DB::table('surat_jalan_bongkarans')
            ->leftJoin('uang_jalans', 'surat_jalan_bongkarans.id', '=', 'uang_jalans.surat_jalan_bongkaran_id')
            ->select(
                'surat_jalan_bongkarans.id',
                DB::raw('surat_jalan_bongkarans.nomor_surat_jalan as no_surat_jalan'),
                'surat_jalan_bongkarans.tujuan_pengiriman',
                DB::raw('COALESCE(uang_jalans.jumlah_total, 0) as uang_jalan'),
                DB::raw("'bongkar' as source")
            )
            ->whereNotNull('surat_jalan_bongkarans.nomor_surat_jalan')
            ->where('surat_jalan_bongkarans.nomor_surat_jalan', '!=', '')
            ->get();

        // Combine both surat jalans
        $suratJalans = $suratJalansRegular->merge($suratJalansBongkar)
            ->sortBy('no_surat_jalan')
            ->values();

        $akunPph = DB::table('akun_coa')->orderBy('nomor_akun')->orderBy('nama_akun')->get();

        return view('pembayaran-aktivitas-atb.edit', compact(
            'pembayaranAktivitasAtb',
            'akunBiaya',
            'akunBank',
            'akunPph',
            'mobils',
            'voyages',
            'karyawans',
            'suratJalans'
        ));
    }

    public function update(Request $request, PembayaranAktivitasAtb $pembayaranAktivitasAtb)
    {
        $requiresDoubleBook = PembayaranAktivitasAtb::requiresDoubleBook($request->input('jenis_aktivitas'), $request->input('lokasi'));
        $isVehiclePayment = $request->input('jenis_aktivitas') === 'Pembayaran Kendaraan';
        $usePerAccountDirection = $request->input('jenis_aktivitas') === 'Pembayaran Lain Lain'
            && $request->boolean('gunakan_debit_kredit_per_akun');
        $hasAkunDetails = $request->input('jenis_aktivitas') === 'Pembayaran Lain Lain'
            || ($isVehiclePayment && $request->filled('akun_details'));
        $hasLineDirections = $usePerAccountDirection || ($isVehiclePayment && collect($request->input('akun_details', []))
            ->every(fn ($detail) => is_array($detail) && filled($detail['debit_kredit'] ?? null)));
        $hasVehicleDetails = $isVehiclePayment
            && in_array($request->input('sub_jenis_kendaraan'), ['KIR', 'Lain Lain']);
        if ($hasVehicleDetails) {
            $request->merge([
                'jumlah' => collect($request->input('kendaraan_details', []))->sum('nominal'),
            ]);
        }
        $validVehicleNumbers = DB::table('mobils')
            ->get(['nomor_polisi', 'no_kir'])
            ->map(fn ($mobil) => $mobil->nomor_polisi ?: $mobil->no_kir)
            ->filter()
            ->values()
            ->all();
        $validated = $request->validate([
            'nomor_accurate' => 'nullable|string|max:255',
            'tanggal' => 'required|date',
            'jenis_aktivitas' => 'required|string|max:255',
            'lokasi' => 'required|in:jakarta,batam',
            'pph_persen' => 'required_if:jenis_aktivitas,Pembayaran Kendaraan|nullable|in:0,2,2.5',
            'pph_manual' => 'nullable|boolean',
            'pph_nominal' => 'required_if:pph_manual,1|nullable|integer|min:0|lte:jumlah',
            'jenis_penyesuaian' => 'nullable|string|max:255',
            'tipe_penyesuaian' => 'nullable|array',
            'tipe_penyesuaian.*' => 'string|in:mel,parkir,pelancar,kawalan,krani',
            'tipe_penyesuaian_detail' => 'nullable|array',
            'tipe_penyesuaian_detail.*.tipe' => 'required|string|in:mel,parkir,pelancar,kawalan,krani',
            'tipe_penyesuaian_detail.*.nominal' => 'required|integer|min:0',
            'sub_jenis_kendaraan' => 'nullable|string|max:255',
            'nomor_polisi' => 'nullable|string|max:255',
            'nomor_polisi_list' => [Rule::requiredIf($hasVehicleDetails), 'nullable', 'array', 'min:1'],
            'nomor_polisi_list.*' => 'required|string|max:255|distinct',
            'kendaraan_details' => [Rule::requiredIf($hasVehicleDetails), 'nullable', 'array', 'min:1'],
            'kendaraan_details.*.nomor_polisi' => ['required', 'string', 'max:255', 'distinct', Rule::in($validVehicleNumbers)],
            'kendaraan_details.*.nominal' => 'required|integer|min:1',
            'kendaraan_details.*.memo' => 'nullable|string|max:500',
            'nomor_voyage' => 'nullable|string|max:255',
            'no_surat_jalan' => 'nullable|string|max:255',
            'penerima' => 'required|string|max:255',
            'keterangan' => 'required|string',
            'jumlah' => ($hasAkunDetails ? 'nullable' : 'required').'|integer|min:0',
            'debit_kredit' => ($requiresDoubleBook && (! $hasAkunDetails || (! $isVehiclePayment && ! $hasLineDirections)) ? 'required' : 'nullable').'|in:debit,kredit',
            'akun_coa_id' => ($requiresDoubleBook && ! $hasAkunDetails ? 'required' : 'nullable').'|exists:akun_coa,id',
            'akun_details' => [Rule::requiredIf($hasAkunDetails), 'nullable', 'array', 'min:1'],
            'gunakan_debit_kredit_per_akun' => 'nullable|boolean',
            'akun_details.*.akun_coa_id' => ['required', 'integer', 'exists:akun_coa,id', 'different:akun_bank_id'],
            'akun_details.*.debit_kredit' => [$usePerAccountDirection ? 'required' : 'nullable', 'in:debit,kredit'],
            'akun_details.*.nominal' => ['required', 'integer', 'min:1'],
            'akun_details.*.memo' => ['nullable', 'string', 'max:500'],
            'akun_bank_id' => ($requiresDoubleBook ? 'required' : 'nullable').'|exists:akun_coa,id',
            'akun_pph_id' => [Rule::requiredIf(in_array($request->input('jenis_aktivitas'), ['Pembayaran Kendaraan', 'Pembayaran Lain Lain'], true) && (float) $request->input('pph_persen') > 0), 'nullable', 'exists:akun_coa,id', 'different:akun_coa_id', 'different:akun_bank_id'],
        ]);

        $validated['pph_persen'] = in_array($validated['jenis_aktivitas'], ['Pembayaran Kendaraan', 'Pembayaran Lain Lain'], true)
            ? ($validated['pph_persen'] ?? null)
            : null;
        $validated['pph_manual'] = in_array($validated['jenis_aktivitas'], ['Pembayaran Kendaraan', 'Pembayaran Lain Lain'], true)
            && (bool) ($validated['pph_manual'] ?? false);
        $validated['gunakan_debit_kredit_per_akun'] = $usePerAccountDirection;
        if (! in_array($validated['jenis_aktivitas'], ['Pembayaran Kendaraan', 'Pembayaran Lain Lain'], true) || (float) $validated['pph_persen'] <= 0) {
            $validated['akun_pph_id'] = null;
        }
        if (! $requiresDoubleBook) {
            $validated['debit_kredit'] = null;
            $validated['akun_coa_id'] = null;
            $validated['akun_bank_id'] = null;
        }
        if ($hasAkunDetails) {
            $validated['akun_details'] = array_values($validated['akun_details']);
            if (! $hasLineDirections) {
                $detailDirection = $isVehiclePayment ? 'debit'
                    : ($validated['debit_kredit'] === 'debit' ? 'kredit' : 'debit');
                $validated['akun_details'] = array_map(function ($detail) use ($detailDirection) {
                    $detail['debit_kredit'] = $detailDirection;

                    return $detail;
                }, $validated['akun_details']);
            }
            if ($isVehiclePayment && collect($validated['akun_details'])->contains(fn ($detail) => $detail['debit_kredit'] !== 'debit')) {
                throw ValidationException::withMessages(['akun_details' => 'Rincian akun biaya kendaraan harus berupa debit.']);
            }
            if (! empty($validated['akun_pph_id']) && collect($validated['akun_details'])->contains(fn ($detail) => (int) $detail['akun_coa_id'] === (int) $validated['akun_pph_id'])) {
                throw ValidationException::withMessages(['akun_details' => 'Akun PPh tidak boleh digunakan sebagai akun biaya.']);
            }
            $net = $this->akunDetailsNet($validated['akun_details']);
            if ($net === 0) {
                throw ValidationException::withMessages(['akun_details' => 'Selisih debit dan kredit harus lebih dari nol agar Bank/Kas memiliki nilai transaksi.']);
            }
            $validated['jumlah'] = abs($net);
            $validated['debit_kredit'] = $net > 0 ? 'kredit' : 'debit';
            $validated['akun_coa_id'] = $requiresDoubleBook ? $validated['akun_details'][0]['akun_coa_id'] : null;
        } else {
            $validated['akun_details'] = null;
        }
        $validated['kendaraan_details'] = $hasVehicleDetails
            ? array_values($validated['kendaraan_details'])
            : null;
        if ($hasVehicleDetails) {
            if ($hasAkunDetails && $validated['jumlah'] !== array_sum(array_column($validated['kendaraan_details'], 'nominal'))) {
                throw ValidationException::withMessages(['akun_details' => 'Total rincian akun harus sama dengan total biaya kendaraan.']);
            }
            $validated['nomor_polisi_list'] = array_column($validated['kendaraan_details'], 'nomor_polisi');
            $validated['jumlah'] = array_sum(array_column($validated['kendaraan_details'], 'nominal'));
        } else {
            $validated['nomor_polisi_list'] = $validated['jenis_aktivitas'] === 'Pembayaran Kendaraan'
                && $validated['sub_jenis_kendaraan'] === 'Lain Lain'
                    ? array_values($validated['nomor_polisi_list'])
                    : null;
        }
        if ($validated['nomor_polisi_list']) {
            $validated['nomor_polisi'] = $validated['nomor_polisi_list'][0];
        }

        try {
            DB::beginTransaction();

            // Reverse old journal entries balances
            $oldTransactions = CoaTransaction::where('nomor_referensi', $pembayaranAktivitasAtb->nomor)->get();
            foreach ($oldTransactions as $transaction) {
                $account = Coa::find($transaction->coa_id);
                if ($account) {
                    if ($transaction->debit > 0) {
                        $account->update(['saldo' => $account->saldo - $transaction->debit]);
                    } elseif ($transaction->kredit > 0) {
                        $account->update(['saldo' => $account->saldo + $transaction->kredit]);
                    }
                }
                $transaction->delete();
            }

            // Update main record
            $pembayaranAktivitasAtb->update($validated);

            // Re-create journal entries
            if ($requiresDoubleBook) {
                $this->createDoubleBookJournal($pembayaranAktivitasAtb, $validated);
            }

            // Logic to delete Prospek record if "Pembayaran Adjusment Uang Jalan" / "Pembayaran Adjustment Uang Jalan" and "pengembalian penuh"
            $isAdjustment = in_array($validated['jenis_aktivitas'], ['Pembayaran Adjusment Uang Jalan', 'Pembayaran Adjustment Uang Jalan']);
            if ($isAdjustment && ($validated['jenis_penyesuaian'] ?? null) === 'pengembalian penuh') {
                if (! empty($validated['no_surat_jalan'])) {
                    \App\Models\Prospek::where('no_surat_jalan', $validated['no_surat_jalan'])->delete();
                }
            }

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Data pembayaran berhasil diupdate',
                    'redirect' => route('pembayaran-aktivitas-atb.show', $pembayaranAktivitasAtb),
                ]);
            }

            return redirect()->route('pembayaran-aktivitas-atb.show', $pembayaranAktivitasAtb)
                ->with('success', 'Data pembayaran berhasil diupdate');
        } catch (\Exception $e) {
            DB::rollBack();

            if ($request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Gagal update data: '.$e->getMessage(),
                ], 500);
            }

            return back()->withInput()->with('error', 'Gagal update data: '.$e->getMessage());
        }
    }

    /**
     * Update only the amount of the payment
     */
    public function updateJumlah(Request $request, PembayaranAktivitasAtb $pembayaranAktivitasAtb)
    {
        if ($pembayaranAktivitasAtb->status === 'paid') {
            return redirect()->back()->with('error', 'Tidak dapat mengubah jumlah untuk pembayaran yang sudah status Paid');
        }

        if ($pembayaranAktivitasAtb->kendaraan_details) {
            return redirect()->back()->with('error', 'Jumlah pembayaran harus diubah melalui rincian biaya setiap kendaraan.');
        }
        if ($pembayaranAktivitasAtb->jenis_aktivitas === 'Pembayaran Lain Lain') {
            return redirect()->back()->with('error', 'Ubah nominal melalui rincian akun pada halaman edit pembayaran.');
        }

        $request->validate([
            'jumlah' => 'required|integer|min:0',
        ]);

        try {
            DB::beginTransaction();

            $newJumlah = (int) $request->jumlah;

            if ($newJumlah === (int) $pembayaranAktivitasAtb->jumlah) {
                DB::rollBack();

                return redirect()->back()->with('info', 'Tidak ada perubahan jumlah');
            }

            $transactions = CoaTransaction::where('nomor_referensi', $pembayaranAktivitasAtb->nomor)->get();
            foreach ($transactions as $transaction) {
                $account = Coa::find($transaction->coa_id);
                if ($account) {
                    $account->update(['saldo' => $account->saldo - $transaction->debit + $transaction->kredit]);
                }
                $transaction->delete();
            }

            $pembayaranAktivitasAtb->update(['jumlah' => $newJumlah, 'pph_manual' => false]);
            if ($pembayaranAktivitasAtb->usesDoubleBook()) {
                $this->createDoubleBookJournal($pembayaranAktivitasAtb, [
                    'akun_coa_id' => $pembayaranAktivitasAtb->akun_coa_id,
                    'akun_bank_id' => $pembayaranAktivitasAtb->akun_bank_id,
                    'tanggal' => $pembayaranAktivitasAtb->tanggal,
                    'jumlah' => $newJumlah,
                    'debit_kredit' => $pembayaranAktivitasAtb->debit_kredit,
                    'jenis_aktivitas' => $pembayaranAktivitasAtb->jenis_aktivitas,
                    'keterangan' => $pembayaranAktivitasAtb->keterangan,
                ]);
            }

            DB::commit();

            return redirect()->route('pembayaran-aktivitas-atb.show', $pembayaranAktivitasAtb)
                ->with('success', 'Jumlah berhasil diperbarui dan jurnal telah disesuaikan');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Gagal memperbarui jumlah: '.$e->getMessage());
        }
    }

    /**
     * Update only the accurate number of the payment
     */
    public function updateNomorAccurate(Request $request, PembayaranAktivitasAtb $pembayaranAktivitasAtb)
    {
        $request->validate([
            'nomor_accurate' => 'nullable|string|max:255',
        ]);

        try {
            $pembayaranAktivitasAtb->update([
                'nomor_accurate' => $request->nomor_accurate,
            ]);

            return redirect()->route('pembayaran-aktivitas-atb.show', $pembayaranAktivitasAtb)
                ->with('success', 'Nomor Accurate berhasil diperbarui');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal memperbarui Nomor Accurate: '.$e->getMessage());
        }
    }

    public function approve(PembayaranAktivitasAtb $pembayaranAktivitasAtb)
    {
        DB::transaction(function () use ($pembayaranAktivitasAtb) {
            $payment = PembayaranAktivitasAtb::lockForUpdate()->findOrFail($pembayaranAktivitasAtb->id);
            abort_unless($payment->status === 'pending', 422, 'Hanya pembayaran pending yang dapat disetujui.');
            $payment->update(['status' => 'approved', 'approved_by' => Auth::id(), 'approved_at' => now()]);
        });

        return redirect()->route('pembayaran-aktivitas-atb.show', $pembayaranAktivitasAtb)
            ->with('success', 'Pembayaran Aktivitas ATB berhasil disetujui.');
    }

    public function markAsPaid(PembayaranAktivitasAtb $pembayaranAktivitasAtb)
    {
        DB::transaction(function () use ($pembayaranAktivitasAtb) {
            $payment = PembayaranAktivitasAtb::lockForUpdate()->findOrFail($pembayaranAktivitasAtb->id);
            abort_unless($payment->status === 'approved', 422, 'Hanya pembayaran approved yang dapat ditandai paid.');
            $payment->update(['status' => 'paid']);
        });

        return redirect()->route('pembayaran-aktivitas-atb.show', $pembayaranAktivitasAtb)
            ->with('success', 'Pembayaran Aktivitas ATB ditandai lunas.');
    }

    public function destroy(PembayaranAktivitasAtb $pembayaranAktivitasAtb)
    {
        try {
            DB::transaction(function () use ($pembayaranAktivitasAtb) {
                $transactions = CoaTransaction::where('nomor_referensi', $pembayaranAktivitasAtb->nomor)->get();
                foreach ($transactions as $transaction) {
                    $account = Coa::find($transaction->coa_id);
                    if ($account) {
                        $account->update(['saldo' => $account->saldo - $transaction->debit + $transaction->kredit]);
                    }
                    $transaction->delete();
                }

                $pembayaranAktivitasAtb->delete();
            });

            return redirect()->route('pembayaran-aktivitas-atb.index')
                ->with('success', 'Data berhasil dihapus');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus data: '.$e->getMessage());
        }
    }

    /**
     * Print list (filtered) of Pembayaran Aktivitas ATB
     */
    public function printIndex(Request $request)
    {
        $query = PembayaranAktivitasAtb::with(['creator', 'approver']);

        if ($request->filled('tanggal_dari')) {
            $query->whereDate('tanggal', '>=', $request->tanggal_dari);
        }
        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('tanggal', '<=', $request->tanggal_sampai);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nomor', 'like', "%{$search}%")
                    ->orWhere('nomor_accurate', 'like', "%{$search}%")
                    ->orWhere('jenis_aktivitas', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        $pembayarans = $query->orderBy('created_at', 'desc')->get();

        // Prepare akun map similar to index
        $akunIds = $pembayarans->pluck('akun_coa_id')->filter()->merge($pembayarans->pluck('akun_bank_id')->filter())->unique();
        $akunCoas = DB::table('akun_coa')->whereIn('id', $akunIds)->get()->keyBy('id');

        return view('pembayaran-aktivitas-atb.print', compact('pembayarans', 'akunCoas'));
    }

    /**
     * Print a single Pembayaran Aktivitas ATB
     */
    public function print(PembayaranAktivitasAtb $pembayaranAktivitasAtb)
    {
        $pembayaranAktivitasAtb->load(['creator', 'approver', 'akunPph']);

        // Jika direct payment (ada no_surat_jalan tapi tidak ada invoice), cari detail surat jalan manual
        if ($pembayaranAktivitasAtb->no_surat_jalan) {
            $sj = \App\Models\SuratJalan::where('no_surat_jalan', $pembayaranAktivitasAtb->no_surat_jalan)->first();
            if (! $sj) {
                $sj = \App\Models\SuratJalanBongkaran::where('nomor_surat_jalan', $pembayaranAktivitasAtb->no_surat_jalan)->first();
            }
            $pembayaranAktivitasAtb->suratJalanDetail = $sj;
        }

        $akunCoas = DB::table('akun_coa')->whereIn('id', [$pembayaranAktivitasAtb->akun_coa_id, $pembayaranAktivitasAtb->akun_bank_id])->get()->keyBy('id');

        return view('pembayaran-aktivitas-atb.print-single', compact('pembayaranAktivitasAtb', 'akunCoas'));
    }
}

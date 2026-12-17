<?php

namespace App\Http\Controllers;

use App\Models\Coa;
use App\Models\PembayaranPranotaOb;
use App\Models\PranotaOb;
use App\Models\PranotaObMuatTemas;
use App\Services\CoaTransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class PembayaranPranotaObController extends Controller
{
    protected CoaTransactionService $coaTransactionService;

    public function __construct(CoaTransactionService $coaTransactionService)
    {
        $this->coaTransactionService = $coaTransactionService;
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $pembayaranList = PembayaranPranotaOb::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nomor_pembayaran', 'like', '%'.$search.'%')
                        ->orWhere('nomor_accurate', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('pembayaran-pranota-ob.index', compact('pembayaranList', 'search'));
    }

    public function show(string $id)
    {
        $pembayaran = PembayaranPranotaOb::with(['pembayaranOb', 'akunItems.akunCoa', 'akunDp'])->findOrFail($id);

        return view('pembayaran-pranota-ob.show', compact('pembayaran'));
    }

    /**
     * Show page to select criteria (kapal, voyage, dp)
     */
    public function selectCriteria()
    {
        // Check permission manually to provide better error message
        if (! Gate::allows('pembayaran-pranota-ob-create')) {
            return redirect()->route('dashboard')
                ->with('error', 'Anda tidak memiliki izin untuk membuat pembayaran pranota OB. Silakan hubungi administrator.');
        }

        // Keep each voyage linked to its ship for both pranota types.
        $criteria = PranotaOb::where('status', 'unpaid')->distinct()->get(['nama_kapal', 'no_voyage'])
            ->concat(PranotaObMuatTemas::where('status', 'unpaid')->distinct()->get(['nama_kapal', 'no_voyage']));
        $kapalList = $criteria->pluck('nama_kapal')
            ->unique()
            ->filter()
            ->sort()
            ->values();

        $voyagesByKapal = $criteria->groupBy('nama_kapal')->map(fn ($pranotas) => $pranotas
            ->pluck('no_voyage')->filter(fn ($voyage) => $voyage !== null && $voyage !== '')
            ->unique()->sort()->values())->all();

        // Get DP list from pembayaran_obs where dp_amount > 0
        $dpList = \App\Models\PembayaranOb::where('dp_amount', '>', 0)
            ->orderBy('tanggal_pembayaran', 'desc')
            ->get();

        return view('pembayaran-pranota-ob.select-criteria', compact('kapalList', 'voyagesByKapal', 'dpList'));
    }

    /**
     * Show form to select pranota OB for payment
     */
    public function create(Request $request)
    {
        // Check permission manually to provide better error message
        if (! Gate::allows('pembayaran-pranota-ob-create')) {
            return redirect()->route('dashboard')
                ->with('error', 'Anda tidak memiliki izin untuk membuat pembayaran pranota OB. Silakan hubungi administrator.');
        }

        // If no criteria provided, redirect to select criteria page
        // Note: DP is optional, only kapal and voyage are required
        if (! $request->has('kapal') || ! $request->has('voyage')) {
            return redirect()->route('pembayaran-pranota-ob.select-criteria')
                ->with('error', 'Silakan pilih kapal dan voyage terlebih dahulu.');
        }

        // Clear any old validation errors from session for fresh form load
        if ($request->isMethod('get')) {
            session()->forget('errors');
        }

        // Get the selected DPs
        $selectedDps = collect();
        $dpSupirData = [];
        if ($request->filled('dp')) {
            $dpIds = is_array($request->dp) ? $request->dp : [$request->dp];
            $selectedDps = \App\Models\PembayaranOb::whereIn('id', $dpIds)->get();

            foreach ($selectedDps as $dp) {
                // Build dpSupirData array dari jumlah_per_supir
                if ($dp && $dp->jumlah_per_supir) {
                    $jumlahPerSupir = is_array($dp->jumlah_per_supir) ? $dp->jumlah_per_supir : json_decode($dp->jumlah_per_supir, true);

                    if (is_array($jumlahPerSupir)) {
                        foreach ($jumlahPerSupir as $supirId => $jumlah) {
                            // Get supir name
                            $supir = \App\Models\Karyawan::find($supirId);
                            if ($supir) {
                                $namaSupir = $supir->nama_panggilan ? $supir->nama_panggilan : $supir->nama_lengkap;
                                $key = strtoupper(trim($namaSupir));
                                if (! isset($dpSupirData[$key])) {
                                    $dpSupirData[$key] = 0;
                                }
                                $dpSupirData[$key] += floatval($jumlah);
                            }
                        }
                    }
                }
            }
        }

        // Get pranota OB filtered by kapal, voyage
        $query = PranotaOb::where('status', 'unpaid');

        if ($request->filled('kapal')) {
            $query->where('nama_kapal', $request->kapal);
        }

        if ($request->filled('voyage')) {
            $query->where('no_voyage', $request->voyage);
        }

        $temasQuery = PranotaObMuatTemas::with('items')->where('status', 'unpaid');
        if ($request->filled('kapal')) {
            $temasQuery->where('nama_kapal', $request->kapal);
        }
        if ($request->filled('voyage')) {
            $temasQuery->where('no_voyage', $request->voyage);
        }
        $pranotaList = $query->get()->concat($temasQuery->get())->sortByDesc('created_at')->values();

        // Check if any pranota found
        if ($pranotaList->isEmpty()) {
            return redirect()->route('pembayaran-pranota-ob.select-criteria')
                ->with('error', 'Tidak ada pranota OB yang sesuai dengan kriteria yang dipilih.');
        }

        // Get all COA accounts for Akun Biaya
        $akunBiaya = Coa::orderBy('kode_nomor')->get();

        // Get Bank/Kas accounts only, sorted by account number
        $akunBank = Coa::where(function ($query) {
            $query->where('tipe_akun', 'Kas/Bank')
                ->orWhere('tipe_akun', 'Bank/Kas')
                ->orWhere('tipe_akun', 'LIKE', '%Kas%')
                ->orWhere('tipe_akun', 'LIKE', '%Bank%');
        })
            ->orderByRaw('CAST(nomor_akun AS UNSIGNED) ASC')
            ->get();

        return view('pembayaran-pranota-ob.create', compact('pranotaList', 'akunBank', 'akunBiaya', 'selectedDps', 'dpSupirData'));
    }

    /**
     * Store payment for pranota OB
     */
    public function store(Request $request)
    {
        // Check permission manually to provide better error message
        if (! Gate::allows('pembayaran-pranota-ob-create')) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Anda tidak memiliki izin untuk membuat pembayaran pranota OB. Silakan hubungi administrator.');
        }

        try {
            DB::beginTransaction();
            Log::info('Starting pembayaran pranota OB store', $request->all());

            if ($request->filled('total_tagihan_penyesuaian')) {
                $request->merge(['total_tagihan_penyesuaian' => str_replace(['.', ','], ['', '.'], $request->input('total_tagihan_penyesuaian'))]);
            }

            $request->validate([
                'nomor_pembayaran' => 'required|string',
                'nomor_accurate' => 'nullable|string|max:255',
                'debit_kredit' => 'required|in:debit,credit',
                'akun_items' => 'required|array|min:1',
                'akun_items.*.akun_coa_id' => 'required|exists:akun_coa,id',
                'akun_items.*.nominal' => 'required|numeric|gt:0',
                'akun_items.*.memo' => 'nullable|string|max:2000',
                'akun_dp_id' => 'nullable|exists:akun_coa,id',
                'akun_bank_id' => 'required|exists:akun_coa,id',
                'tanggal_kas' => 'required|date',
                'pranota_ids' => 'required|array|min:1',
                'pranota_ids.*' => ['required', 'distinct', 'regex:/^(?:muat_temas:)?[1-9][0-9]*$/'],
                'total_tagihan_penyesuaian' => 'nullable|numeric',
                'alasan_penyesuaian' => 'nullable|string',
                'keterangan' => 'nullable|string',
                'kapal' => 'nullable|string',
                'voyage' => 'nullable|string',
                'dp_ids' => 'nullable|array',
                'dp_ids.*' => 'exists:pembayaran_obs,id',
                'breakdown_supir' => 'nullable|json',
            ]);

            $selectedIds = collect($request->input('pranota_ids'));
            $pranotaIds = $selectedIds->reject(fn ($id) => str_starts_with((string) $id, 'muat_temas:'))->map(fn ($id) => (int) $id)->values()->all();
            $temasIds = $selectedIds->filter(fn ($id) => str_starts_with((string) $id, 'muat_temas:'))->map(fn ($id) => (int) substr($id, 11))->values()->all();
            $penyesuaian = floatval($request->input('total_tagihan_penyesuaian', 0));

            // Get and validate pranota records
            $pranotas = PranotaOb::whereIn('id', $pranotaIds)->orderBy('id')->lockForUpdate()->get()->concat(
                PranotaObMuatTemas::with('items')->whereIn('id', $temasIds)->orderBy('id')->lockForUpdate()->get()
            );
            if ($pranotas->count() !== $selectedIds->count()) {
                throw new \Exception('Pranota yang dipilih tidak ditemukan. Silakan muat ulang daftar pranota.');
            }
            Log::info('Found pranotas', ['count' => $pranotas->count(), 'ids' => $pranotaIds]);

            foreach ($pranotas as $pranota) {
                if ($pranota->status !== 'unpaid') {
                    throw new \Exception("Pranota {$pranota->nomor_pranota} sudah dibayar atau tidak dapat diproses");
                }
                if (($request->filled('kapal') && $pranota->nama_kapal !== $request->kapal)
                    || ($request->filled('voyage') && $pranota->no_voyage !== $request->voyage)) {
                    throw new \Exception('Kapal atau voyage pranota tidak sesuai dengan kriteria pembayaran.');
                }
            }

            // Calculate total biaya pranota (total sebelum dikurangi DP)
            $totalBiayaPranota = 0;
            foreach ($pranotas as $pranota) {
                $totalBiayaPranota += $pranota->calculateTotalAmount();
            }
            Log::info('Calculated total biaya pranota', ['total' => $totalBiayaPranota]);

            // Get DP data
            $dpIds = $request->input('dp_ids');
            $dpAmount = 0;
            $selectedDps = collect();

            if (! empty($dpIds)) {
                $selectedDps = \App\Models\PembayaranOb::whereIn('id', $dpIds)->get();
                foreach ($selectedDps as $dp) {
                    $dpAmount += $dp->dp_amount ?? 0;
                }
                Log::info('DPs found', ['dp_ids' => $dpIds, 'total_dp_amount' => $dpAmount]);
            }

            // Total pembayaran = Total Biaya - DP (SISA yang harus dibayar)
            $totalPembayaran = $totalBiayaPranota - $dpAmount;
            if ($totalPembayaran + $penyesuaian < -0.01) {
                throw new \Exception('Potongan DP melebihi total biaya pranota setelah penyesuaian. Catat selisih lebih bayar pada penyesuaian dan akun penampung.');
            }
            $breakdownSupir = json_decode($request->input('breakdown_supir', '[]'), true) ?? [];
            $akunItems = $this->includeDriverDebt(collect($request->input('akun_items')), $breakdownSupir);
            $coaById = Coa::whereIn('id', $akunItems->pluck('akun_coa_id'))->get()->keyBy('id');
            $piutang = $akunItems->sum(fn ($item) => $coaById[$item['akun_coa_id']]->isPiutangLainLain() ? (float) $item['nominal'] : 0);
            $totalAkun = $akunItems->sum(fn ($item) => $coaById[$item['akun_coa_id']]->isPiutangLainLain() ? 0 : (float) $item['nominal']);
            if (abs($totalAkun - ($totalBiayaPranota + $penyesuaian)) > 0.01) {
                throw new \Exception('Jumlah nominal per akun harus sama dengan total biaya pranota ditambah penyesuaian, sebelum potongan DP.');
            }
            if ($totalPembayaran + $penyesuaian - $piutang < -0.01) {
                throw new \Exception('Potongan Piutang Lain-Lain melebihi jumlah yang harus dibayar.');
            }
            if ($dpAmount > 0 && ! $request->filled('akun_dp_id')) {
                throw new \Exception('Pilih akun potongan DP untuk jurnal.');
            }
            Log::info('Calculated total pembayaran (after DP)', [
                'total_biaya' => $totalBiayaPranota,
                'dp_amount' => $dpAmount,
                'total_pembayaran' => $totalPembayaran - $piutang,
            ]);

            // Check for duplicate nomor_pembayaran
            $existingPayment = PembayaranPranotaOb::where('nomor_pembayaran', $request->nomor_pembayaran)->first();
            if ($existingPayment) {
                // If duplicate found, generate a new number
                $request->merge(['nomor_pembayaran' => PembayaranPranotaOb::generateNomorPembayaran()]);
            }

            // Decode breakdown supir from JSON string
            $breakdownSupir = null;
            if ($request->filled('breakdown_supir')) {
                $breakdownSupir = json_decode($request->input('breakdown_supir'), true);
            }

            // Get account names for journaling
            $akunBank = Coa::findOrFail($request->akun_bank_id);

            // Create pembayaran record
            $pembayaran = PembayaranPranotaOb::create([
                'nomor_pembayaran' => $request->nomor_pembayaran,
                'nomor_accurate' => $request->nomor_accurate,
                'nomor_cetakan' => 1,
                'bank' => $akunBank->nama_akun,
                'jenis_transaksi' => $request->debit_kredit,
                'tanggal_kas' => $request->tanggal_kas,
                'total_pembayaran' => $totalPembayaran - $piutang,
                'penyesuaian' => $penyesuaian,
                'total_setelah_penyesuaian' => $totalPembayaran + $penyesuaian - $piutang,
                'alasan_penyesuaian' => $request->alasan_penyesuaian,
                'keterangan' => $request->keterangan,
                'status' => 'approved',
                'pranota_ob_ids' => $pranotaIds,
                'pranota_ob_muat_temas_ids' => $temasIds,
                'pembayaran_ob_id' => ! empty($dpIds) ? $dpIds[0] : null,
                'pembayaran_ob_ids' => $dpIds,
                'kapal' => $request->kapal,
                'voyage' => $request->voyage,
                'dp_amount' => $dpAmount,
                'total_biaya_pranota' => $totalBiayaPranota,
                'breakdown_supir' => $breakdownSupir,
                'akun_coa_id' => $akunItems->first()['akun_coa_id'],
                'akun_dp_id' => $request->akun_dp_id,
                'akun_bank_id' => $request->akun_bank_id,
            ]);
            $pembayaran->akunItems()->createMany($akunItems->all());
            Log::info('Pembayaran record created', ['id' => $pembayaran->id]);

            // Update pranota status to paid
            foreach ($pranotas as $pranota) {
                $pranota->update(['status' => 'paid']);
                Log::info('Pranota status updated', ['pranota_id' => $pranota->id]);
            }

            // Catat transaksi menggunakan double-entry COA
            $keterangan = 'Pembayaran Pranota OB - '.$request->nomor_pembayaran;
            if ($request->keterangan) {
                $keterangan .= ' | '.$request->keterangan;
            }
            if ($request->alasan_penyesuaian) {
                $keterangan .= ' | Penyesuaian: '.$request->alasan_penyesuaian;
            }

            $this->recordPaymentJournal($pembayaran, $keterangan);

            DB::commit();
            Log::info('Transaction committed successfully');

            $message = "Pembayaran pranota OB berhasil dibuat dengan nomor: {$request->nomor_pembayaran}. ";
            $message .= 'Total pranota: '.$pranotas->count().'. ';
            $message .= 'Status: Sudah dibayar.';

            return redirect()->route('pembayaran-pranota-ob.index')->with('success', $message);

        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Error in pembayaran pranota OB store', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);

            return redirect()->back()->withInput()->with('error', 'Gagal membuat pembayaran: '.$e->getMessage());
        }
    }

    public function print(string $id)
    {
        $pembayaran = PembayaranPranotaOb::with(['akunItems.akunCoa', 'akunDp'])->findOrFail($id);

        return view('pembayaran-pranota-ob.print', compact('pembayaran'));
    }

    public function edit(string $id)
    {
        $pembayaran = PembayaranPranotaOb::with(['pembayaranOb', 'akunItems.akunCoa', 'akunDp'])->findOrFail($id);

        // Get all COA accounts for Akun Biaya
        $akunBiaya = Coa::orderBy('kode_nomor')->get();

        // Get Bank/Kas accounts only, sorted by account number
        $akunBank = Coa::where(function ($query) {
            $query->where('tipe_akun', 'Kas/Bank')
                ->orWhere('tipe_akun', 'Bank/Kas')
                ->orWhere('tipe_akun', 'LIKE', '%Kas%')
                ->orWhere('tipe_akun', 'LIKE', '%Bank%');
        })
            ->orderByRaw('CAST(nomor_akun AS UNSIGNED) ASC')
            ->get();

        return view('pembayaran-pranota-ob.edit', compact('pembayaran', 'akunBank', 'akunBiaya'));
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'nomor_accurate' => 'nullable|string|max:255',
            'tanggal_kas' => 'required|date',
            'bank' => 'nullable|string|max:255',
            'jenis_transaksi' => 'nullable|string',
            'debit_kredit' => 'required|in:debit,credit',
            'akun_items' => 'required|array|min:1',
            'akun_items.*.akun_coa_id' => 'required|exists:akun_coa,id',
            'akun_items.*.nominal' => 'required|numeric|gt:0',
            'akun_items.*.memo' => 'nullable|string|max:2000',
            'akun_dp_id' => 'nullable|exists:akun_coa,id',
            'akun_bank_id' => 'required|exists:akun_coa,id',
            'penyesuaian' => 'nullable|string',
            'alasan_penyesuaian' => 'nullable|string',
            'keterangan' => 'nullable|string',
            'breakdown_supir' => 'nullable|json',
        ]);

        try {
            DB::beginTransaction();

            $pembayaran = PembayaranPranotaOb::findOrFail($id);

            // Parse penyesuaian from formatted string to number
            $penyesuaian = 0;
            if (! empty($validated['penyesuaian'])) {
                $penyesuaian = floatval(str_replace(['.', ','], ['', '.'], $validated['penyesuaian']));
            }

            // Parse breakdown_supir to calculate total
            $breakdownSupir = [];
            if (! empty($validated['breakdown_supir'])) {
                $breakdownSupir = json_decode($validated['breakdown_supir'], true) ?? [];
            }

            // Calculate total from breakdown_supir
            $totalPembayaran = 0;
            if (! empty($breakdownSupir)) {
                foreach ($breakdownSupir as $breakdown) {
                    $totalPembayaran += (float) ($breakdown['grand_total'] ?? $breakdown['sisa'] ?? 0);
                    // Debt is credited through the receivable account below, exactly once.
                    $totalPembayaran += (float) ($breakdown['potongan_utang'] ?? 0);
                }
            } else {
                // If no breakdown, keep original total
                $totalPembayaran = (float) $pembayaran->total_pembayaran
                    + $pembayaran->akunItems()->with('akunCoa')->get()
                        ->filter(fn ($item) => $item->akunCoa?->isPiutangLainLain())->sum('nominal');
            }
            $akunItems = $this->includeDriverDebt(collect($validated['akun_items']), $breakdownSupir);
            $coaById = Coa::whereIn('id', $akunItems->pluck('akun_coa_id'))->get()->keyBy('id');
            $piutang = $akunItems->sum(fn ($item) => $coaById[$item['akun_coa_id']]->isPiutangLainLain() ? (float) $item['nominal'] : 0);
            $totalAkun = $akunItems->sum(fn ($item) => $coaById[$item['akun_coa_id']]->isPiutangLainLain() ? 0 : (float) $item['nominal']);
            if (abs($totalAkun - ($totalPembayaran + $penyesuaian + (float) $pembayaran->dp_amount)) > 0.01) {
                throw new \Exception('Jumlah nominal per akun harus sama dengan total tagihan ditambah penyesuaian dan DP.');
            }
            if ($totalPembayaran + $penyesuaian - $piutang < -0.01) {
                throw new \Exception('Potongan Piutang Lain-Lain melebihi jumlah yang harus dibayar.');
            }
            $akunDpId = ! empty($validated['akun_dp_id']) ? $validated['akun_dp_id'] : $pembayaran->defaultAkunDpId();
            if ($pembayaran->dp_amount > 0 && ! $akunDpId) {
                throw new \Exception('Pilih akun potongan DP untuk jurnal.');
            }

            // Update pembayaran record
            $updateData = [
                'nomor_accurate' => $validated['nomor_accurate'] ?? null,
                'tanggal_kas' => $validated['tanggal_kas'],
                'bank' => \App\Models\Coa::find($request->akun_bank_id)?->nama_akun ?? ($validated['bank'] ?? null),
                'jenis_transaksi' => $request->input('debit_kredit', $validated['jenis_transaksi'] ?? null),
                'total_pembayaran' => $totalPembayaran - $piutang,
                'penyesuaian' => $penyesuaian,
                'total_setelah_penyesuaian' => $totalPembayaran + $penyesuaian - $piutang,
                'alasan_penyesuaian' => $validated['alasan_penyesuaian'] ?? null,
                'keterangan' => $validated['keterangan'] ?? null,
                'breakdown_supir' => ! empty($breakdownSupir) ? $breakdownSupir : null,
                'akun_coa_id' => $akunItems->first()['akun_coa_id'],
                'akun_dp_id' => $akunDpId,
                'akun_bank_id' => $request->akun_bank_id,
                'updated_by' => Auth::id(),
            ];

            $pembayaran->update($updateData);
            $pembayaran->akunItems()->delete();
            $pembayaran->akunItems()->createMany($akunItems->all());
            if (! $this->coaTransactionService->deleteTransactionByReference($pembayaran->nomor_pembayaran)) {
                throw new \RuntimeException('Gagal menghapus jurnal lama.');
            }
            $this->recordPaymentJournal($pembayaran->fresh(['akunItems.akunCoa', 'akunDp']), 'Pembayaran Pranota OB - '.$pembayaran->nomor_pembayaran);

            DB::commit();

            return redirect()->route('pembayaran-pranota-ob.index')
                ->with('success', 'Pembayaran pranota OB berhasil diupdate.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating pembayaran pranota OB: '.$e->getMessage());

            return redirect()->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan saat mengupdate pembayaran: '.$e->getMessage());
        }
    }

    public function destroy(string $id)
    {
        // Check permission
        if (! Gate::allows('pembayaran-pranota-ob-delete')) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk menghapus pembayaran pranota OB.');
        }

        try {
            DB::beginTransaction();

            $pembayaran = PembayaranPranotaOb::lockForUpdate()->findOrFail($id);

            // Restore both types, including old payments containing regular IDs only.
            foreach ($pembayaran->pranota_obs as $pranota) {
                $pranota->update(['status' => 'unpaid']);
            }

            // Delete associated COA transactions
            $success = $this->coaTransactionService->deleteTransactionByReference($pembayaran->nomor_pembayaran);
            if (! $success) {
                Log::warning('Failed to delete some COA transactions or transactions not found', ['nomor_pembayaran' => $pembayaran->nomor_pembayaran]);
            }

            // Delete the payment record
            $nomorPembayaran = $pembayaran->nomor_pembayaran;
            $pembayaran->delete();

            DB::commit();
            Log::info('Pembayaran pranota OB deleted successfully', ['id' => $id, 'nomor_pembayaran' => $nomorPembayaran]);

            return redirect()->route('pembayaran-pranota-ob.index')
                ->with('success', "Pembayaran nomor {$nomorPembayaran} berhasil dihapus dan status pranota dikembalikan.");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting pembayaran pranota OB: '.$e->getMessage());

            return redirect()->route('pembayaran-pranota-ob.index')
                ->with('error', 'Gagal menghapus pembayaran: '.$e->getMessage());
        }
    }

    /**
     * Sync payment data with COA transactions.
     */
    public function syncCoa(PembayaranPranotaOb $pembayaranPranotaOb)
    {
        $user = Auth::user();
        // Removed validation guard as requested

        DB::beginTransaction();
        try {
            $pembayaranPranotaOb = PembayaranPranotaOb::lockForUpdate()->findOrFail($pembayaranPranotaOb->id);
            $this->syncDriverDebt($pembayaranPranotaOb);
            // 1. Delete existing COA transactions for this payment reference
            if (! $this->coaTransactionService->deleteTransactionByReference($pembayaranPranotaOb->nomor_pembayaran)) {
                throw new \RuntimeException('Gagal menghapus jurnal lama.');
            }

            $keterangan = 'Pembayaran Pranota OB - '.$pembayaranPranotaOb->nomor_pembayaran.' (Synced)';
            $this->recordPaymentJournal($pembayaranPranotaOb->load(['akunItems.akunCoa', 'akunDp']), $keterangan);

            Log::info('Double Entry Accounting RE-SYNCED for Pembayaran Pranota OB', [
                'nomor_pembayaran' => $pembayaranPranotaOb->nomor_pembayaran,
                'total_pembayaran' => $pembayaranPranotaOb->total_setelah_penyesuaian,
                'synced_by' => $user->name,
            ]);

            DB::commit();

            return redirect()->back()->with('success', 'Transaksi COA untuk '.$pembayaranPranotaOb->nomor_pembayaran.' berhasil disinkronisasi.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error syncing COA for payment: '.$e->getMessage());

            return redirect()->back()->with('error', 'Gagal sinkronisasi COA: '.$e->getMessage());
        }
    }

    private function includeDriverDebt(\Illuminate\Support\Collection $items, array $breakdown): \Illuminate\Support\Collection
    {
        $debt = collect($breakdown)->sum(fn ($row) => max(0, (float) ($row['potongan_utang'] ?? 0)));
        $accounts = Coa::whereIn('id', $items->pluck('akun_coa_id'))->get()->keyBy('id');
        $receivables = $items->filter(fn ($item) => $accounts->get($item['akun_coa_id'])?->isPiutangLainLain());
        $missing = $debt - $receivables->sum('nominal');
        if ($missing <= 0.01) {
            return $items;
        }
        if ($receivables->isNotEmpty()) {
            $key = $receivables->keys()->first();
            $item = $items[$key];
            $item['nominal'] = (float) $item['nominal'] + $missing;
            $items[$key] = $item;
        } else {
            $candidates = Coa::all()->filter(fn ($account) => $account->isPiutangLainLain());
            if ($candidates->count() !== 1) {
                throw new \RuntimeException('Pilih akun Piutang Lain-Lain untuk mencatat potongan utang supir.');
            }
            $items->push(['akun_coa_id' => $candidates->first()->id, 'nominal' => $missing, 'memo' => 'Potongan utang supir']);
        }

        return $items;
    }

    private function syncDriverDebt(PembayaranPranotaOb $payment): void
    {
        $oldItems = $payment->akunItems()->get(['akun_coa_id', 'nominal', 'memo'])->toArray();
        if (empty($oldItems)) {
            return;
        }
        $items = $this->includeDriverDebt(collect($oldItems), $payment->breakdown_supir ?? []);
        $missing = $items->sum('nominal') - collect($oldItems)->sum('nominal');
        if ($missing <= 0.01) {
            return;
        }
        $accounts = Coa::whereIn('id', $items->pluck('akun_coa_id'))->get()->keyBy('id');
        $cash = $items->sum(fn ($item) => ($accounts[$item['akun_coa_id']]->isPiutangLainLain() ? -1 : 1) * (float) $item['nominal']) - (float) $payment->dp_amount;
        $payment->update([
            'total_pembayaran' => $cash - (float) $payment->penyesuaian,
            'total_setelah_penyesuaian' => $cash,
        ]);
        $payment->akunItems()->delete();
        $payment->akunItems()->createMany($items->all());
        $payment->unsetRelation('akunItems');
    }

    private function recordPaymentJournal(PembayaranPranotaOb $pembayaran, string $keterangan): void
    {
        $bank = Coa::findOrFail($pembayaran->akun_bank_id);
        $items = $pembayaran->akunItems;
        $legacy = $items->isEmpty();
        $totalKas = (float) ($pembayaran->total_setelah_penyesuaian ?? $pembayaran->total_pembayaran);
        $piutang = $items->sum(fn ($item) => $item->akunCoa?->isPiutangLainLain() ? (float) $item->nominal : 0);
        if ($totalKas < 0 || (! $legacy && abs($items->sum(fn ($item) => (float) $item->nominal) - 2 * $piutang - $totalKas - (float) $pembayaran->dp_amount) > 0.01)) {
            throw new \RuntimeException('Rincian akun, potongan DP, dan nominal pembayaran tidak seimbang.');
        }
        $tanggal = $pembayaran->tanggal_kas->format('Y-m-d');
        $isCredit = strtolower($pembayaran->jenis_transaksi) !== 'debit';

        if ($legacy) {
            $akun = Coa::findOrFail($pembayaran->akun_coa_id);
            $items = collect([(object) ['akunCoa' => $akun, 'nominal' => $totalKas]]);
        }

        foreach ($items as $item) {
            $akun = $item->akunCoa;
            if (! $akun) {
                throw new \RuntimeException('Akun biaya pembayaran tidak ditemukan.');
            }
            $itemKeterangan = $keterangan;
            if (filled($item->memo ?? null)) {
                $itemKeterangan .= ' | Memo: '.trim($item->memo);
            }
            $this->recordJournalLine($akun, (float) $item->nominal, $akun->isPiutangLainLain() ? ! $isCredit : $isCredit, $pembayaran, $tanggal, $itemKeterangan);
        }

        if (! $legacy && (float) $pembayaran->dp_amount > 0) {
            $akunDp = $pembayaran->akunDp;
            if (! $akunDp) {
                throw new \RuntimeException('Akun potongan DP tidak ditemukan.');
            }
            $this->recordJournalLine($akunDp, (float) $pembayaran->dp_amount, ! $isCredit, $pembayaran, $tanggal, $keterangan.' | Potongan DP');
        }

        $this->recordJournalLine($bank, $totalKas, ! $isCredit, $pembayaran, $tanggal, $keterangan);
    }

    private function recordJournalLine(Coa $akun, float $jumlah, bool $debit, PembayaranPranotaOb $pembayaran, string $tanggal, string $keterangan): void
    {
        if ($jumlah <= 0) {
            return;
        }
        $recorded = $this->coaTransactionService->recordTransaction(
            $akun->nama_akun,
            $debit ? $jumlah : 0,
            $debit ? 0 : $jumlah,
            $tanggal,
            $pembayaran->nomor_pembayaran,
            'Pembayaran Pranota OB',
            $keterangan,
            $akun->id
        );
        if (! $recorded) {
            throw new \RuntimeException('Gagal mencatat jurnal akun '.$akun->nama_akun.'.');
        }
    }

    /**
     * Update payment total based on current pranota totals.
     */
    public function updateTotal(PembayaranPranotaOb $pembayaranPranotaOb)
    {
        $user = Auth::user();
        // Removed validation guard as requested

        DB::beginTransaction();
        try {
            $pranotaObs = $pembayaranPranotaOb->pranota_obs; // Use accessor

            $newTotal = 0;
            $newBreakdownMap = [];

            foreach ($pranotaObs as $pranota) {
                $newTotal += $pranota->calculateTotalAmount();

                // Recalculate breakdown from items
                $items = $pranota instanceof PranotaObMuatTemas ? $pranota->getPaymentItems() : $pranota->getEnrichedItems();
                foreach ($items as $item) {
                    $supir = strtoupper(trim($item['supir'] ?? ''));
                    if (empty($supir) || $supir === '-') {
                        $supir = 'BELUM DITENTUKAN';
                    }

                    if (! isset($newBreakdownMap[$supir])) {
                        $newBreakdownMap[$supir] = [
                            'nama_supir' => $supir,
                            'jumlah_item' => 0,
                            'total_biaya' => 0,
                            'dp' => 0, // DPs are tricky to re-calculate without original context
                            'sisa' => 0,
                            'potongan_utang' => 0,
                            'potongan_tabungan' => 0,
                            'potongan_bpjs' => 0,
                            'grand_total' => 0,
                        ];
                    }

                    $newBreakdownMap[$supir]['jumlah_item'] += 1;
                    $newBreakdownMap[$supir]['total_biaya'] += (float) ($item['biaya'] ?? 0);
                }
            }

            // Sync with existing breakdown (preserved DP and deductions)
            $oldBreakdown = $pembayaranPranotaOb->breakdown_supir ?? [];
            $finalBreakdown = [];

            foreach ($newBreakdownMap as $supir => $newData) {
                // Find matching supir in old breakdown to preserve DP, etc.
                $oldData = collect($oldBreakdown)->first(fn ($v) => strtoupper(trim($v['nama_supir'] ?? '')) === $supir);

                if ($oldData) {
                    $newData['dp'] = $oldData['dp'] ?? 0;
                    $newData['potongan_utang'] = $oldData['potongan_utang'] ?? 0;
                    $newData['potongan_tabungan'] = $oldData['potongan_tabungan'] ?? 0;
                    $newData['potongan_bpjs'] = $oldData['potongan_bpjs'] ?? 0;
                }

                $newData['sisa'] = $newData['total_biaya'] - $newData['dp'];
                $newData['grand_total'] = $newData['sisa'] - $newData['potongan_utang'] - $newData['potongan_tabungan'] - $newData['potongan_bpjs'];

                $finalBreakdown[] = $newData;
            }

            // Update main payment record
            $penyesuaian = $pembayaranPranotaOb->penyesuaian ?? 0;
            $deductions = collect($finalBreakdown)->sum(fn ($row) => (float) $row['potongan_utang'] + (float) $row['potongan_tabungan'] + (float) $row['potongan_bpjs']);
            $potonganUtang = collect($finalBreakdown)->sum(fn ($row) => (float) $row['potongan_utang']);
            $this->syncDriverDebt($pembayaranPranotaOb);
            $akunItems = $pembayaranPranotaOb->akunItems()->with('akunCoa')->orderBy('id')->get();
            $piutang = $akunItems->sum(fn ($item) => $item->akunCoa?->isPiutangLainLain() ? (float) $item->nominal : 0);
            $totalPembayaran = $newTotal - (float) $pembayaranPranotaOb->dp_amount - $deductions + $potonganUtang - $piutang;
            $pembayaranPranotaOb->update([
                'total_pembayaran' => $totalPembayaran,
                'total_biaya_pranota' => $newTotal,
                'total_setelah_penyesuaian' => $totalPembayaran + $penyesuaian,
                'breakdown_supir' => $finalBreakdown,
                'updated_by' => Auth::id(),
            ]);
            if ($akunItems->isNotEmpty()) {
                $selisih = $totalPembayaran + (float) $penyesuaian + (float) $pembayaranPranotaOb->dp_amount
                    - $akunItems->sum(fn ($item) => $item->akunCoa?->isPiutangLainLain() ? 0 : (float) $item->nominal)
                    + $piutang;
                $akunPertama = $akunItems->first(fn ($item) => ! $item->akunCoa?->isPiutangLainLain());
                if (! $akunPertama) {
                    throw new \RuntimeException('Tambahkan akun biaya sebelum memperbarui total.');
                }
                if ((float) $akunPertama->nominal + $selisih <= 0) {
                    throw new \RuntimeException('Nominal akun pertama tidak cukup untuk menampung perubahan total. Edit rincian akun secara manual.');
                }
                $akunPertama->update(['nominal' => (float) $akunPertama->nominal + $selisih]);
            }
            if (! $this->coaTransactionService->deleteTransactionByReference($pembayaranPranotaOb->nomor_pembayaran)) {
                throw new \RuntimeException('Gagal menghapus jurnal lama.');
            }
            $this->recordPaymentJournal($pembayaranPranotaOb->fresh(['akunItems.akunCoa', 'akunDp']), 'Pembayaran Pranota OB - '.$pembayaranPranotaOb->nomor_pembayaran);

            DB::commit();

            return redirect()->back()->with('success', 'Total pembayaran dan breakdown supir berhasil diperbarui sesuai data pranota terbaru.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating payment total: '.$e->getMessage());

            return redirect()->back()->with('error', 'Gagal memperbarui total: '.$e->getMessage());
        }
    }
}

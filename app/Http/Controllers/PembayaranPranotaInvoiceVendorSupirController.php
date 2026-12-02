<?php

namespace App\Http\Controllers;

use App\Models\Coa;
use App\Models\PembayaranPranotaVendorSupir;
use App\Models\PembayaranPranotaVendorSupirItem;
use App\Models\PranotaInvoiceVendorSupir;
use App\Models\VendorSupir; // Added Coa model
use App\Services\CoaTransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PembayaranPranotaInvoiceVendorSupirController extends Controller
{
    protected $coaTransactionService;

    public function __construct(CoaTransactionService $coaTransactionService)
    {
        $this->coaTransactionService = $coaTransactionService;
        $this->middleware('auth');
        // Permissions will be added later if needed, for now use standard auth
    }

    private function saveAccountItems(PembayaranPranotaVendorSupir $payment, array $items): void
    {
        $accounts = Coa::whereIn('id', array_column($items, 'akun_coa_id'))->get()->keyBy('id');
        $amounts = app(\App\Services\VendorPaymentAccountService::class);
        $items = array_map(function ($item) use ($accounts, $amounts) {
            $item['nominal'] = $amounts->signedAmount((float) $item['nominal'], $accounts[$item['akun_coa_id']]->nama_akun);
            return $item;
        }, $items);
        $payment->akunBiayaItems()->delete();
        $payment->akunBiayaItems()->createMany($items);
        $payment->update(['akun_biaya_coa_id' => $items[0]['akun_coa_id']]);
    }

    private function recordAccountJournal(PembayaranPranotaVendorSupir $payment): void
    {
        $items = $payment->akunBiayaItems()->with('akunCoa')->get()->map(fn ($item) => [
            'akun_coa_id' => $item->akun_coa_id, 'nama_akun' => $item->akunCoa->nama_akun,
            'nominal' => $item->nominal, 'memo' => $item->memo,
        ])->all();
        $bankDebit = strtolower($payment->metode_pembayaran) === 'debit';
        $lines = app(\App\Services\VendorPaymentAccountService::class)->lines($items, (float) $payment->total_tagihan_setelah_penyesuaian, $bankDebit);
        foreach ($lines as $line) {
            if (! $this->coaTransactionService->recordTransaction($line['nama_akun'], $line['debit'], $line['kredit'],
                $payment->tanggal_pembayaran, $payment->nomor_pembayaran, 'Pembayaran Pranota Invoice Vendor',
                $line['memo'] ?: $payment->keterangan, $line['akun_coa_id'])) throw new \RuntimeException('Jurnal akun gagal dibuat.');
        }
        $net = (float) $payment->total_tagihan_setelah_penyesuaian;
        if (! $this->coaTransactionService->recordTransaction($payment->bank, $bankDebit ? $net : 0, $bankDebit ? 0 : $net,
            $payment->tanggal_pembayaran, $payment->nomor_pembayaran, 'Pembayaran Pranota Invoice Vendor',
            'Pembayaran Pranota Vendor - '.$payment->nomor_pembayaran)) throw new \RuntimeException('Jurnal bank gagal dibuat.');
    }

    public function index(Request $request)
    {
        $query = PembayaranPranotaVendorSupir::with(['vendor', 'creator']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nomor_pembayaran', 'like', "%{$search}%")
                    ->orWhere('nomor_accurate', 'like', "%{$search}%")
                    ->orWhereHas('vendor', function ($vendorQ) use ($search) {
                        $vendorQ->where('nama_vendor', 'like', "%{$search}%");
                    });
            });
        }

        $pembayarans = $query->latest()->paginate(15);

        // Check which payments are already in COA
        $syncedReferences = \App\Models\CoaTransaction::whereIn('nomor_referensi', $pembayarans->pluck('nomor_pembayaran'))
            ->pluck('nomor_referensi')
            ->toArray();

        foreach ($pembayarans as $pembayaran) {
            $pembayaran->is_synced = in_array($pembayaran->nomor_pembayaran, $syncedReferences);
        }

        return view('pembayaran-pranota-invoice-vendor-supir.index', compact('pembayarans'));
    }

    public function create(Request $request)
    {
        $vendors = VendorSupir::orderBy('nama_vendor')->get();

        $selectedVendorId = $request->vendor_id;
        $pranotas = [];

        if ($selectedVendorId) {
            $pranotas = PranotaInvoiceVendorSupir::where('vendor_id', $selectedVendorId)
                ->where('status_pembayaran', '!=', 'lunas')
                ->orderBy('tanggal_pranota', 'desc')
                ->get();
        }

        // Get akun COA for bank selection
        $akunCoa = Coa::where('tipe_akun', 'LIKE', '%bank%')
            ->orWhere('nama_akun', 'LIKE', '%bank%')
            ->orWhere('nama_akun', 'LIKE', '%kas%')
            ->orderBy('nama_akun')
            ->get();

        $akunBiaya = Coa::orderBy('nomor_akun')->get();

        // Generate nomor pembayaran
        $lastPayment = PembayaranPranotaVendorSupir::latest()->first();
        $nextId = $lastPayment ? $lastPayment->id + 1 : 1;
        $nomorPembayaran = 'PAY-VS-'.date('Ymd').'-'.str_pad($nextId, 4, '0', STR_PAD_LEFT);

        return view('pembayaran-pranota-invoice-vendor-supir.create', compact('vendors', 'pranotas', 'selectedVendorId', 'nomorPembayaran', 'akunCoa', 'akunBiaya'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nomor_pembayaran' => 'required|unique:pembayaran_pranota_vendor_supirs',
            'tanggal_pembayaran' => 'required|date',
            'vendor_id' => 'required|exists:vendor_supirs,id',
            'total_pembayaran' => 'required|numeric|min:0',
            'total_tagihan_penyesuaian' => 'nullable|numeric',
            'total_tagihan_setelah_penyesuaian' => 'required|numeric|min:0',
            'alasan_penyesuaian' => 'nullable|string',
            'metode_pembayaran' => 'required|in:debit,kredit',
            'bank' => 'required|string|max:255',
            'pranota_ids' => 'required|array|min:1',
            'akun_biaya' => 'required|array|min:1',
            'akun_biaya.*.akun_coa_id' => 'required|exists:akun_coa,id',
            'akun_biaya.*.nominal' => 'required|numeric|not_in:0',
            'akun_biaya.*.memo' => 'nullable|string|max:500',
            'pranota_ids.*' => 'required|integer|distinct|exists:pranota_invoice_vendor_supirs,id',
            'nominal_bayar' => 'required|array',
            'nominal_bayar.*' => 'required|numeric|min:0.01',
        ]);

        DB::beginTransaction();
        try {
            $total = collect($request->pranota_ids)->sum(fn ($id) => (float) $request->input("nominal_bayar.$id", 0));
            $request->merge(['total_pembayaran' => $total,
                'total_tagihan_setelah_penyesuaian' => $total + (float) $request->input('total_tagihan_penyesuaian', 0)]);
            $pembayaran = PembayaranPranotaVendorSupir::create([
                'nomor_pembayaran' => $request->nomor_pembayaran,
                'nomor_accurate' => $request->nomor_accurate,
                'tanggal_pembayaran' => $request->tanggal_pembayaran,
                'vendor_id' => $request->vendor_id,
                'total_pembayaran' => $request->total_pembayaran,
                'total_tagihan_penyesuaian' => $request->total_tagihan_penyesuaian,
                'total_tagihan_setelah_penyesuaian' => $request->total_tagihan_setelah_penyesuaian,
                'alasan_penyesuaian' => $request->alasan_penyesuaian,
                'metode_pembayaran' => $request->metode_pembayaran,
                'bank' => $request->bank,
                'keterangan' => $request->keterangan,
                'created_by' => Auth::id(),
            ]);

            foreach ($request->pranota_ids as $pranotaId) {
                $nominal = $request->nominal_bayar[$pranotaId] ?? 0;
                if ($nominal > 0) {
                    PembayaranPranotaVendorSupirItem::create([
                        'pembayaran_id' => $pembayaran->id,
                        'pranota_id' => $pranotaId,
                        'nominal' => $nominal,
                    ]);

                    // Update Pranota Status
                    $pranota = PranotaInvoiceVendorSupir::with('invoiceTagihanVendors.tagihanSupirVendors')->find($pranotaId);
                    $totalTelahDibayar = PembayaranPranotaVendorSupirItem::where('pranota_id', $pranotaId)->sum('nominal');

                    if ($totalTelahDibayar >= ($pranota->grand_total ?? $pranota->total_nominal)) {
                        $newStatus = 'lunas';
                    } else {
                        $newStatus = 'sebagian';
                    }
                    $pranota->status_pembayaran = $newStatus;
                    $pranota->save();

                    // Cascade status to children
                    if ($pranota->invoiceTagihanVendors) {
                        foreach ($pranota->invoiceTagihanVendors as $invoice) {
                            $invoice->status_pembayaran = $newStatus;
                            $invoice->save();

                            if ($invoice->tagihanSupirVendors) {
                                foreach ($invoice->tagihanSupirVendors as $tagihan) {
                                    $tagihan->status_pembayaran = $newStatus;
                                    $tagihan->save();
                                }
                            }
                        }
                    }
                }
            }

            $this->saveAccountItems($pembayaran, $request->input('akun_biaya'));
            $this->recordAccountJournal($pembayaran);

            DB::commit();

            return redirect()->route('pembayaran-pranota-invoice-vendor-supir.index')->with('success', 'Pembayaran berhasil disimpan dan dicatat ke accounting.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error store pembayaran: '.$e->getMessage());

            return back()->with('error', 'Terjadi kesalahan: '.$e->getMessage())->withInput();
        }
    }

    public function show($pembayaran)
    {
        $pembayaran = PembayaranPranotaVendorSupir::with(['vendor', 'items.pranota', 'creator'])->findOrFail($pembayaran);

        return view('pembayaran-pranota-invoice-vendor-supir.show', compact('pembayaran'));
    }

    public function edit(PembayaranPranotaVendorSupir $pembayaran)
    {
        $pembayaran->load('items.pranota', 'akunBiayaItems');
        $vendors = VendorSupir::orderBy('nama_vendor')->get();
        $akunCoa = Coa::where('tipe_akun', 'LIKE', '%bank%')
            ->orWhere('nama_akun', 'LIKE', '%bank%')
            ->orWhere('nama_akun', 'LIKE', '%kas%')
            ->orderBy('nama_akun')->get();
        $akunBiaya = Coa::orderBy('nomor_akun')->get();
        $pranotas = PranotaInvoiceVendorSupir::where('vendor_id', $pembayaran->vendor_id)
            ->where(function ($query) use ($pembayaran) {
                $query->where('status_pembayaran', '!=', 'lunas')
                    ->orWhereIn('id', $pembayaran->items->pluck('pranota_id'));
            })->orderBy('tanggal_pranota', 'desc')->get();
        $selectedItems = $pembayaran->items->keyBy('pranota_id');
        $expenseItems = $pembayaran->akunBiayaItems;
        if ($expenseItems->isEmpty() && $pembayaran->akun_biaya_coa_id) {
            $expenseItems = collect([(object) ['akun_coa_id' => $pembayaran->akun_biaya_coa_id, 'nominal' => $pembayaran->total_tagihan_setelah_penyesuaian, 'memo' => null]]);
        }

        return view('pembayaran-pranota-invoice-vendor-supir.edit', compact('pembayaran', 'vendors', 'akunCoa', 'akunBiaya', 'pranotas', 'selectedItems', 'expenseItems'));
    }

    public function update(Request $request, PembayaranPranotaVendorSupir $pembayaran)
    {
        $data = $request->validate([
            'tanggal_pembayaran' => 'required|date', 'nomor_accurate' => 'nullable|string|max:255',
            'bank' => 'required|string|max:255', 'metode_pembayaran' => 'required|in:debit,kredit',
            'akun_biaya' => 'required|array|min:1',
            'akun_biaya.*.akun_coa_id' => 'required|exists:akun_coa,id',
            'akun_biaya.*.nominal' => 'required|numeric|not_in:0',
            'akun_biaya.*.memo' => 'nullable|string|max:500',
            'total_tagihan_penyesuaian' => 'nullable|numeric', 'alasan_penyesuaian' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string', 'pranota_ids' => 'required|array|min:1',
            'pranota_ids.*' => 'required|integer|distinct|exists:pranota_invoice_vendor_supirs,id',
            'nominal_bayar' => 'required|array', 'nominal_bayar.*' => 'required|numeric|min:0.01',
        ]);

        DB::beginTransaction();
        try {
            $oldPranotaIds = $pembayaran->items()->pluck('pranota_id');
            if (! $this->coaTransactionService->deleteTransactionByReference($pembayaran->nomor_pembayaran)) {
                throw new \RuntimeException('Jurnal COA lama gagal dibatalkan.');
            }
            $pembayaran->items()->delete();
            $total = 0;
            foreach ($data['pranota_ids'] as $pranotaId) {
                $nominal = (float) $data['nominal_bayar'][$pranotaId];
                PembayaranPranotaVendorSupirItem::create(['pembayaran_id' => $pembayaran->id, 'pranota_id' => $pranotaId, 'nominal' => $nominal]);
                $total += $nominal;
            }
            $adjustment = (float) ($data['total_tagihan_penyesuaian'] ?? 0);
            $finalTotal = $total + $adjustment;
            if ($finalTotal <= 0) throw new \RuntimeException('Total pembayaran setelah penyesuaian harus lebih dari nol.');
            $accounts = Coa::whereIn('id', array_column($data['akun_biaya'], 'akun_coa_id'))->get()->keyBy('id');
            $amounts = app(\App\Services\VendorPaymentAccountService::class);
            $accountCents = collect($data['akun_biaya'])->sum(fn ($item) => (int) round($amounts->signedAmount((float) $item['nominal'], $accounts[$item['akun_coa_id']]->nama_akun) * 100));
            if ($accountCents !== (int) round($finalTotal * 100)) {
                throw new \RuntimeException('Total nominal semua akun biaya harus sama dengan total pembayaran.');
            }
            $pembayaran->update([
                'tanggal_pembayaran' => $data['tanggal_pembayaran'], 'nomor_accurate' => $data['nomor_accurate'] ?? null,
                'bank' => $data['bank'], 'metode_pembayaran' => $data['metode_pembayaran'], 'total_pembayaran' => $total,
                'akun_biaya_coa_id' => $data['akun_biaya'][0]['akun_coa_id'],
                'total_tagihan_penyesuaian' => $adjustment, 'total_tagihan_setelah_penyesuaian' => $finalTotal,
                'alasan_penyesuaian' => $data['alasan_penyesuaian'] ?? null, 'keterangan' => $data['keterangan'] ?? null,
                'updated_by' => Auth::id(),
            ]);
            foreach ($oldPranotaIds->merge($data['pranota_ids'])->unique() as $pranotaId) {
                $pranota = PranotaInvoiceVendorSupir::with('invoiceTagihanVendors.tagihanSupirVendors')->find($pranotaId);
                if (! $pranota) continue;
                $paid = (float) PembayaranPranotaVendorSupirItem::where('pranota_id', $pranotaId)->sum('nominal');
                $status = $paid >= (float) ($pranota->grand_total ?? $pranota->total_nominal) ? 'lunas' : ($paid > 0 ? 'sebagian' : 'belum lunas');
                $pranota->update(['status_pembayaran' => $status]);
                foreach ($pranota->invoiceTagihanVendors ?? [] as $invoice) {
                    $invoice->update(['status_pembayaran' => $status]);
                    foreach ($invoice->tagihanSupirVendors ?? [] as $tagihan) $tagihan->update(['status_pembayaran' => $status]);
                }
            }
            $this->saveAccountItems($pembayaran, $data['akun_biaya']);
            $this->recordAccountJournal($pembayaran);
            DB::commit();
            return redirect()->route('pembayaran-pranota-invoice-vendor-supir.index')->with('success', 'Pembayaran berhasil diperbarui.');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error update pembayaran vendor supir', ['id' => $pembayaran->id, 'error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Gagal memperbarui pembayaran: '.$e->getMessage());
        }
    }

    public function updateAccurate(Request $request, $pembayaran)
    {
        $request->validate([
            'nomor_accurate' => 'nullable|string|max:255',
        ]);

        $pembayaran = PembayaranPranotaVendorSupir::findOrFail($pembayaran);
        $pembayaran->nomor_accurate = $request->nomor_accurate;
        $pembayaran->save();

        return redirect()->back()->with('success', 'Nomor Accurate berhasil diperbarui');
    }

    public function syncToCoa(PembayaranPranotaVendorSupir $pembayaran)
    {
        DB::beginTransaction();
        try {
            // Check if transaction already exists in COA
            $existing = \App\Models\CoaTransaction::where('nomor_referensi', $pembayaran->nomor_pembayaran)->first();
            if ($existing) {
                DB::rollBack();
                return back()->with('error', 'Data ini sudah ada di jurnal COA.');
            }

            if ($pembayaran->akunBiayaItems()->exists()) {
                $this->recordAccountJournal($pembayaran);
            } else {
            $totalPembayaranFinal = $pembayaran->total_tagihan_setelah_penyesuaian;
            $bankName = $pembayaran->bank;
            $metodePembayaran = strtolower($pembayaran->metode_pembayaran);
            $keteranganAccounting = 'Pembayaran Pranota Vendor - '.$pembayaran->nomor_pembayaran;

            if ($metodePembayaran == 'debit') {
                $this->coaTransactionService->recordDoubleEntry(
                    ['nama_akun' => $bankName, 'jumlah' => $totalPembayaranFinal],
                    ['nama_akun' => 'Biaya Uang Jalan Vendor', 'jumlah' => $totalPembayaranFinal],
                    $pembayaran->tanggal_pembayaran,
                    $pembayaran->nomor_pembayaran,
                    'Pembayaran Pranota Invoice Vendor',
                    $keteranganAccounting
                );
            } else {
                $this->coaTransactionService->recordDoubleEntry(
                    ['nama_akun' => 'Biaya Uang Jalan Vendor', 'jumlah' => $totalPembayaranFinal],
                    ['nama_akun' => $bankName, 'jumlah' => $totalPembayaranFinal],
                    $pembayaran->tanggal_pembayaran,
                    $pembayaran->nomor_pembayaran,
                    'Pembayaran Pranota Invoice Vendor',
                    $keteranganAccounting
                );
            }

            }
            DB::commit();

            return back()->with('success', 'Data berhasil disinkronkan ke jurnal COA.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error syncToCoa: '.$e->getMessage());

            return back()->with('error', 'Gagal sinkronisasi: '.$e->getMessage());
        }
    }

    public function destroy($pembayaran)
    {
        DB::beginTransaction();
        try {
            $pembayaranRecord = PembayaranPranotaVendorSupir::with('items')->findOrFail($pembayaran);

            // Revert pranota status
            foreach ($pembayaranRecord->items as $item) {
                $pranotaId = $item->pranota_id;

                // Recalculate status pranota after this item is gone
                $pranota = PranotaInvoiceVendorSupir::with('invoiceTagihanVendors.tagihanSupirVendors')->find($pranotaId);

                // We use a temporary delete or sub calculation
                $totalTelahDibayarLainnya = PembayaranPranotaVendorSupirItem::where('pranota_id', $pranotaId)
                    ->where('id', '!=', $item->id)
                    ->sum('nominal');

                if ($totalTelahDibayarLainnya <= 0) {
                    $newStatus = 'belum_dibayar';
                } elseif ($totalTelahDibayarLainnya < ($pranota->grand_total ?? $pranota->total_nominal)) {
                    $newStatus = 'sebagian';
                } else {
                    $newStatus = 'lunas';
                }
                $pranota->status_pembayaran = $newStatus;
                $pranota->save();

                // Cascade status to children
                if ($pranota->invoiceTagihanVendors) {
                    foreach ($pranota->invoiceTagihanVendors as $invoice) {
                        $invoice->status_pembayaran = $newStatus;
                        $invoice->save();

                        if ($invoice->tagihanSupirVendors) {
                            foreach ($invoice->tagihanSupirVendors as $tagihan) {
                                $tagihan->status_pembayaran = $newStatus;
                                $tagihan->save();
                            }
                        }
                    }
                }

                $item->delete();
            }

            // Delete associated COA transactions
            if ($pembayaranRecord->nomor_pembayaran) {
                $this->coaTransactionService->deleteTransactionByReference($pembayaranRecord->nomor_pembayaran);
            }

            $pembayaranRecord->delete();
            DB::commit();

            return redirect()->route('pembayaran-pranota-invoice-vendor-supir.index')->with('success', 'Pembayaran berhasil dihapus dan jurnal COA telah dibatalkan.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error destroy pembayaran: '.$e->getMessage());

            return back()->with('error', 'Terjadi kesalahan saat menghapus: '.$e->getMessage());
        }
    }
}

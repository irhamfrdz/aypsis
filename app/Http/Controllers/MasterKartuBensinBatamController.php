<?php

namespace App\Http\Controllers;

use App\Exports\KartuBensinBatamHistoryExport;
use App\Models\BiayaBensin;
use App\Models\Karyawan;
use App\Models\MasterKartuBensinBatam;
use App\Models\MasterKartuBensinBatamHistory;
use App\Models\Mobil;
use App\Services\BiayaBensinCardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class MasterKartuBensinBatamController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = MasterKartuBensinBatam::with(['mobil', 'createdBy', 'updatedBy']);

        // Search filter
        if ($request->has('search') && ! empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nomor_kartu', 'like', "%{$search}%")
                    ->orWhere('nama_kartu', 'like', "%{$search}%")
                    ->orWhere('provider', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%")
                    ->orWhereHas('mobil', function ($mq) use ($search) {
                        $mq->where('nomor_polisi', 'like', "%{$search}%");
                    });
            });
        }

        // Status filter
        if ($request->has('status') && ! empty($request->status)) {
            $query->where('status', $request->status);
        }

        // Statistics for summary cards
        $statsQuery = clone $query;
        $totalCards = MasterKartuBensinBatam::count();
        $activeCards = MasterKartuBensinBatam::where('status', 'aktif')->count();
        $inactiveCards = MasterKartuBensinBatam::where('status', 'tidak_aktif')->count();

        $items = $query->paginate(20)->appends($request->all());
        $exportCards = MasterKartuBensinBatam::orderBy('nomor_kartu')->get(['id', 'nomor_kartu', 'nama_kartu']);

        return view('master-kartu-bensin-batam.index', compact('items', 'totalCards', 'activeCards', 'inactiveCards', 'exportCards'));
    }

    public function exportHistory(Request $request)
    {
        $data = $request->validate(['kartu_id' => 'required|string']);
        $query = MasterKartuBensinBatam::with('mobil')->orderBy('nomor_kartu');
        if ($data['kartu_id'] !== 'all') {
            $request->validate(['kartu_id' => 'integer|exists:master_kartu_bensin_batams,id']);
            $query->whereKey($data['kartu_id']);
        }
        $cards = $query->get();
        if ($cards->isEmpty()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['kartu_id' => 'Belum ada kartu untuk diunduh.']);
        }

        return Excel::download(new KartuBensinBatamHistoryExport($cards), 'riwayat-kartu-bensin-batam-'.now()->format('Ymd-His').'.xlsx');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $mobils = Mobil::orderBy('nomor_polisi')->get();

        return view('master-kartu-bensin-batam.create', compact('mobils'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nomor_kartu' => 'required|string|max:255|unique:master_kartu_bensin_batams,nomor_kartu',
            'nama_kartu' => 'required|string|max:255',
            'provider' => 'required|string|max:255',
            'mobil_id' => 'nullable|exists:mobils,id',
            'status' => 'required|in:aktif,tidak_aktif',
            'saldo' => 'nullable|numeric|min:0',
            'keterangan' => 'nullable|string',
        ]);

        $validated['saldo'] = $validated['saldo'] ?? 0;
        $validated['created_by'] = auth()->id();

        $card = MasterKartuBensinBatam::create($validated);

        if ($card->saldo > 0) {
            $card->histories()->create([
                'tanggal' => now(),
                'tipe' => 'bertambah',
                'nominal' => $card->saldo,
                'saldo_sebelum' => 0,
                'saldo_sesudah' => $card->saldo,
                'keterangan' => 'Saldo awal saat kartu didaftarkan',
                'created_by' => auth()->id(),
            ]);
        }

        return redirect()->route('master-kartu-bensin-batam.index')
            ->with('success', 'Data kartu bensin Batam berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $item = MasterKartuBensinBatam::findOrFail($id);
        $mobils = Mobil::orderBy('nomor_polisi')->get();

        return view('master-kartu-bensin-batam.edit', compact('item', 'mobils'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $item = MasterKartuBensinBatam::findOrFail($id);

        $validated = $request->validate([
            'nomor_kartu' => 'required|string|max:255|unique:master_kartu_bensin_batams,nomor_kartu,'.$item->id,
            'nama_kartu' => 'required|string|max:255',
            'provider' => 'required|string|max:255',
            'mobil_id' => 'nullable|exists:mobils,id',
            'status' => 'required|in:aktif,tidak_aktif',
            'saldo' => 'nullable|numeric|min:0',
            'keterangan' => 'nullable|string',
        ]);

        $oldSaldo = floatval($item->saldo);
        $newSaldo = floatval($validated['saldo'] ?? 0);
        $validated['saldo'] = $newSaldo;
        $validated['updated_by'] = auth()->id();

        $item->update($validated);

        if ($newSaldo != $oldSaldo) {
            $tipe = $newSaldo > $oldSaldo ? 'bertambah' : 'berkurang';
            $nominal = abs($newSaldo - $oldSaldo);
            $item->histories()->create([
                'tanggal' => now(),
                'tipe' => $tipe,
                'nominal' => $nominal,
                'saldo_sebelum' => $oldSaldo,
                'saldo_sesudah' => $newSaldo,
                'keterangan' => 'Penyesuaian saldo kartu',
                'created_by' => auth()->id(),
            ]);
        }

        return redirect()->route('master-kartu-bensin-batam.index')
            ->with('success', 'Data kartu bensin Batam berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $item = MasterKartuBensinBatam::findOrFail($id);
        $item->delete();

        return redirect()->route('master-kartu-bensin-batam.index')
            ->with('success', 'Data kartu bensin Batam berhasil dihapus.');
    }

    /**
     * Display the usage history of the specified resource.
     */
    public function history($id)
    {
        $card = MasterKartuBensinBatam::findOrFail($id);
        $histories = $card->histories()->with('createdBy')->latest()->paginate(25);

        app(\App\Services\KartuBensinBatamHistoryService::class)
            ->attachLegacyTransactions($card, $histories->getCollection());

        $karyawans = Karyawan::orderBy('nama_lengkap')->get(['id', 'nama_lengkap']);

        return view('master-kartu-bensin-batam.history', compact('card', 'histories', 'karyawans'));
    }

    public function editHistory($id, $historyId)
    {
        $card = MasterKartuBensinBatam::findOrFail($id);
        $log = $card->histories()->findOrFail($historyId);

        return view('master-kartu-bensin-batam.edit-history', compact('card', 'log'));
    }

    public function updateHistory(Request $request, $id, $historyId)
    {
        $existingLog = MasterKartuBensinBatam::findOrFail($id)->histories()->findOrFail($historyId);
        $validated = $request->validate([
            'tanggal' => 'required|date',
            'nominal' => 'required|numeric|gt:0',
            'keterangan' => 'nullable|string|max:1000',
            'biaya_admin' => $existingLog->nomor_pranota ? 'required|numeric|min:0|max:9999999999999.99' : 'prohibited',
        ]);

        DB::transaction(function () use ($id, $historyId, $validated) {
            $card = MasterKartuBensinBatam::lockForUpdate()->findOrFail($id);
            $log = $card->histories()->lockForUpdate()->findOrFail($historyId);
            $oldNominal = (int) round((float) $log->nominal * 100);
            $newNominal = (int) round((float) $validated['nominal'] * 100);
            $delta = ($newNominal - $oldNominal) * ($log->tipe === 'berkurang' ? -1 : 1);
            $newCardSaldo = (int) round((float) $card->saldo * 100) + $delta;
            if ($newCardSaldo < 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'nominal' => 'Perubahan nominal membuat saldo kartu menjadi negatif.',
                ]);
            }

            $following = $card->histories()->where('id', '>=', $log->id)->orderBy('id')->lockForUpdate()->get();
            foreach ($following as $entry) {
                $saldoSesudah = (int) round((float) $entry->saldo_sesudah * 100) + $delta;
                if ($saldoSesudah < 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'nominal' => 'Perubahan nominal membuat saldo riwayat menjadi negatif.',
                    ]);
                }
                $entry->saldo_sesudah = $saldoSesudah / 100;
                if ($entry->id !== $log->id) {
                    $saldoSebelum = (int) round((float) $entry->saldo_sebelum * 100) + $delta;
                    if ($saldoSebelum < 0) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'nominal' => 'Perubahan nominal membuat saldo riwayat menjadi negatif.',
                        ]);
                    }
                    $entry->saldo_sebelum = $saldoSebelum / 100;
                }
                $entry->save();
            }

            $log->update($validated);
            $card->update([
                'saldo' => $newCardSaldo / 100,
                'updated_by' => auth()->id(),
            ]);
        });

        return redirect()->route('master-kartu-bensin-batam.history', $id)
            ->with('success', 'Riwayat kartu bensin berhasil diperbarui.');
    }

    public function destroyHistory($id, $historyId)
    {
        DB::transaction(function () use ($id, $historyId) {
            $card = MasterKartuBensinBatam::lockForUpdate()->findOrFail($id);
            $log = $card->histories()->lockForUpdate()->findOrFail($historyId);

            // Nomor BBS is generated from the ID by an accessor, not a database column.
            $biayaBensinId = preg_match('/^BBS-(\d+)$/', (string) $log->nomor_transaksi, $matches)
                ? (int) $matches[1]
                : null;

            $expense = $biayaBensinId
                ? BiayaBensin::lockForUpdate()->find($biayaBensinId)
                : null;
            if ($expense) {
                if ((string) $expense->nomor_kartu !== (string) $card->nomor_kartu) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'history' => 'Kartu pada biaya bensin berbeda dengan kartu riwayat ini. Periksa biaya bensin terkait terlebih dahulu.',
                    ]);
                }
                app(BiayaBensinCardService::class)->deleteExpense($expense->id, request());

                return;
            }
            if ($log->tipe === 'berkurang' && ! $log->nomor_transaksi
                && str_starts_with((string) $log->keterangan, 'Pengisian bensin Kendaraan ')) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'history' => 'Riwayat lama belum memiliki nomor transaksi biaya bensin. Periksa biaya bensin terkait terlebih dahulu.',
                ]);
            }

            $delta = (int) round((float) $log->nominal * 100) * ($log->tipe === 'bertambah' ? -1 : 1);
            $newSaldo = (int) round((float) $card->saldo * 100) + $delta;
            if ($newSaldo < 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'history' => 'Riwayat ini tidak dapat dihapus karena saldo kartu akan menjadi negatif.',
                ]);
            }

            $following = $card->histories()->where('id', '>', $log->id)->orderBy('id')->lockForUpdate()->get();
            foreach ($following as $entry) {
                $saldoSebelum = (int) round((float) $entry->saldo_sebelum * 100) + $delta;
                $saldoSesudah = (int) round((float) $entry->saldo_sesudah * 100) + $delta;
                if ($saldoSebelum < 0 || $saldoSesudah < 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'history' => 'Riwayat ini tidak dapat dihapus karena saldo transaksi berikutnya akan menjadi negatif.',
                    ]);
                }
                $entry->update(['saldo_sebelum' => $saldoSebelum / 100, 'saldo_sesudah' => $saldoSesudah / 100]);
            }

            $log->delete();
            $card->update(['saldo' => $newSaldo / 100, 'updated_by' => auth()->id()]);
        });

        return redirect()->route('master-kartu-bensin-batam.history', $id)
            ->with('success', 'Riwayat kartu bensin berhasil dihapus.');
    }

    public function topup(Request $request, $id)
    {
        $validated = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d',
            'nominal' => 'required|numeric|min:0.01|max:9999999999999.99|regex:/^\d+(?:\.\d{1,2})?$/',
            'biaya_admin' => 'required|numeric|min:0|max:9999999999999.99',
            'keterangan' => 'required|string|max:1000',
        ]);

        DB::transaction(function () use ($validated, $id) {
            $card = MasterKartuBensinBatam::lockForUpdate()->findOrFail($id);
            $saldoSebelum = $card->saldo;
            $saldoSesudah = round((float) $saldoSebelum + (float) $validated['nominal'], 2);

            $card->update(['saldo' => $saldoSesudah, 'updated_by' => auth()->id()]);
            $log = $card->histories()->create([
                'tanggal' => $validated['tanggal'],
                'tipe' => 'bertambah',
                'nominal' => $validated['nominal'],
                'biaya_admin' => $validated['biaya_admin'],
                'saldo_sebelum' => $saldoSebelum,
                'saldo_sesudah' => $saldoSesudah,
                'keterangan' => $validated['keterangan'],
                'created_by' => auth()->id(),
            ]);
            $log->update(['nomor_pranota' => $this->makePranotaNumber($log)]);
        });

        return redirect()->route('master-kartu-bensin-batam.history', $id)
            ->with('success', 'Top up saldo kartu bensin berhasil disimpan.');
    }

    public function convertHistoryToPranota(Request $request, $id, $historyId)
    {
        $validated = $request->validate([
            'biaya_admin' => 'required|numeric|min:0|max:9999999999999.99',
        ]);

        DB::transaction(function () use ($id, $historyId, $validated) {
            $card = MasterKartuBensinBatam::findOrFail($id);
            $log = $card->histories()->lockForUpdate()->findOrFail($historyId);

            if ($log->tipe !== 'bertambah' || $log->nomor_pranota) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'biaya_admin' => 'Riwayat ini tidak dapat dijadikan pranota.',
                ]);
            }

            $log->update([
                'nomor_pranota' => $this->makePranotaNumber($log),
                'biaya_admin' => $validated['biaya_admin'],
            ]);
        });

        return redirect()->route('master-kartu-bensin-batam.history', $id)
            ->with('success', 'Riwayat top up berhasil dijadikan pranota.');
    }

    private function makePranotaNumber(\App\Models\MasterKartuBensinBatamHistory $log): string
    {
        return 'PR-KBB-'.$log->tanggal->format('Ym').'-'.str_pad((string) $log->id, 6, '0', STR_PAD_LEFT);
    }

    public function showPranota($id, $historyId)
    {
        abort_unless(
            auth()->user()->can('master-kartu-bensin-batam-view') || auth()->user()->can('pranota-topup-kartu-bensin-batam-view'),
            403
        );
        $card = MasterKartuBensinBatam::findOrFail($id);
        $log = $card->histories()->with('penerima')->whereNotNull('nomor_pranota')->findOrFail($historyId);
        $penerima = $log->penerima;

        return view('master-kartu-bensin-batam.pranota', compact('card', 'log', 'penerima'));
    }

    public function savePranotaPenerima(Request $request, $id, $historyId)
    {
        abort_unless(
            auth()->user()->can('master-kartu-bensin-batam-view') || auth()->user()->can('pranota-topup-kartu-bensin-batam-view'),
            403
        );

        $validated = $request->validate([
            'penerima_id' => ['required', 'integer', 'exists:karyawans,id'],
            'nomor_rekening' => ['required', 'string', 'max:50', 'regex:/^[0-9 -]+$/'],
        ]);
        $card = MasterKartuBensinBatam::findOrFail($id);
        $log = $card->histories()->whereNotNull('nomor_pranota')->findOrFail($historyId);
        $log->update([
            'penerima_id' => $validated['penerima_id'],
            'nomor_rekening' => trim($validated['nomor_rekening']),
        ]);

        return redirect()->route('master-kartu-bensin-batam.pranota', [$card->id, $log->id]);
    }

    public function destroyPranota($historyId)
    {
        $log = MasterKartuBensinBatamHistory::whereNotNull('nomor_pranota')->findOrFail($historyId);
        $log->update([
            'nomor_pranota' => null,
            'biaya_admin' => 0,
            'penerima_id' => null,
            'nomor_rekening' => null,
        ]);

        return redirect()->route('pranota-topup-kartu-bensin-batam.index')
            ->with('success', 'Pranota berhasil dihapus. Transaksi top up dan saldo kartu tetap tersimpan.');
    }

    public function pranotaIndex(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'search' => ['nullable', 'string', 'max:100'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => array_filter(['nullable', 'date_format:Y-m-d', $request->filled('start_date') ? 'after_or_equal:start_date' : null]),
        ]);
        if ($validator->fails()) {
            return redirect()->route('pranota-topup-kartu-bensin-batam.index')->withErrors($validator);
        }
        $filters = $validator->validated();

        $query = MasterKartuBensinBatamHistory::query()
            ->with('card')
            ->whereNotNull('nomor_pranota')
            ->where('nomor_pranota', '<>', '');

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('nomor_pranota', 'like', '%'.$search.'%')
                    ->orWhereHas('card', function ($cardQuery) use ($search) {
                        $cardQuery->where('nomor_kartu', 'like', '%'.$search.'%')
                            ->orWhere('nama_kartu', 'like', '%'.$search.'%');
                    });
            });
        }

        if (! empty($filters['start_date'])) {
            $query->whereDate('tanggal', '>=', $filters['start_date']);
        }
        if (! empty($filters['end_date'])) {
            $query->whereDate('tanggal', '<=', $filters['end_date']);
        }

        $pranotas = $query->orderByDesc('tanggal')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('master-kartu-bensin-batam.pranota-index', compact('pranotas'));
    }
}

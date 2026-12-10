<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Coa;
use App\Models\CoaTransaction;
use App\Models\RiwayatUtangKaryawan;
use App\Models\SaldoUtangKaryawan;
use App\Services\CoaTransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaldoUtangSupirController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Karyawan::query()->with('saldoUtang');

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nama_panggilan', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhereHas('riwayatUtang', fn ($history) => $history->where('nomor_accurate', 'like', "%{$search}%"));
            });
        }

        $karyawans = $query->orderBy('nama_lengkap', 'asc')->paginate(20);

        return view('saldo-utang-karyawan.index', compact('karyawans'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $karyawans = Karyawan::orderBy('nama_lengkap', 'asc')->get();
        $accounts = Coa::orderBy('nomor_akun')->get();
        $bankAccounts = $accounts->filter(fn ($account) => preg_match('/kas|bank/i', $account->tipe_akun ?? ''));

        return view('saldo-utang-karyawan.create', compact('karyawans', 'accounts', 'bankAccounts'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        return $this->saveTransaction($request);
    }

    public function editTransaction(Karyawan $karyawan, $transaksi)
    {
        $item = RiwayatUtangKaryawan::where('karyawan_id', $karyawan->id)->findOrFail($transaksi);
        $data = $this->create()->getData();
        $data['karyawans'] = collect([$karyawan]);
        $data['transaksi'] = $item;

        return view('saldo-utang-karyawan.create', $data);
    }

    public function updateTransaction(Request $request, Karyawan $karyawan, $transaksi)
    {
        $item = RiwayatUtangKaryawan::where('karyawan_id', $karyawan->id)->findOrFail($transaksi);
        $request->validate(['karyawan_id' => ['required', \Illuminate\Validation\Rule::in([$karyawan->id])]]);

        return $this->saveTransaction($request, $item);
    }

    private function saveTransaction(Request $request, ?RiwayatUtangKaryawan $existing = null)
    {
        $request->validate([
            'karyawan_id' => 'required|exists:karyawans,id',
            'tanggal' => 'required|date',
            'tipe' => 'required|in:penambahan,pengurangan',
            'referensi' => 'required|string|max:255',
            'nomor_accurate' => 'required|string|max:255',
            'keterangan' => 'nullable|string',
            'nama_bank_karyawan' => 'nullable|required_with:no_rekening_karyawan|string|max:255',
            'no_rekening_karyawan' => 'nullable|required_with:nama_bank_karyawan|string|max:100',
            'bank_coa_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('akun_coa', 'id')->where(fn ($q) => $q->where(fn ($bank) => $bank->where('tipe_akun', 'like', '%kas%')->orWhere('tipe_akun', 'like', '%bank%')))],
            'rincian_coa' => 'required|array|min:1|max:100',
            'rincian_coa.*.coa_id' => ['required', 'integer', 'exists:akun_coa,id', 'different:bank_coa_id'],
            'rincian_coa.*.nominal' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999999.99',
            'rincian_coa.*.memo' => 'nullable|string|max:1000',
        ]);

        $totalCents = collect($request->rincian_coa)->sum(fn ($row) => (int) round((float) $row['nominal'] * 100));
        if ($totalCents > 999999999999999) {
            throw \Illuminate\Validation\ValidationException::withMessages(['rincian_coa' => 'Grand Total melebihi batas nominal transaksi.']);
        }
        $grandTotal = $totalCents / 100;

        DB::beginTransaction();
        try {
            Karyawan::whereKey($request->karyawan_id)->lockForUpdate()->firstOrFail();
            $oldJournals = collect();
            if ($existing) {
                $existing = RiwayatUtangKaryawan::whereKey($existing->id)->lockForUpdate()->firstOrFail();
                $oldJournals = CoaTransaction::where('nomor_referensi', 'UTG-'.str_pad((string) $existing->id, 6, '0', STR_PAD_LEFT))
                    ->where('jenis_transaksi', 'Transaksi Utang Karyawan')->orderBy('id')->lockForUpdate()->get();
            }
            $accounts = Coa::whereIn('id', collect($request->rincian_coa)->pluck('coa_id')->push($request->bank_coa_id)->merge($oldJournals->pluck('coa_id')))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($oldJournals as $oldJournal) {
                $account = $accounts->get($oldJournal->coa_id);
                if (! $account) {
                    throw new \RuntimeException('Akun jurnal lama tidak ditemukan.');
                }
                $account->saldo = ((int) round((float) $account->saldo * 100) - (int) round((float) $oldJournal->debit * 100) + (int) round((float) $oldJournal->kredit * 100)) / 100;
                $account->save();
                $oldJournal->delete();
            }
            $rincianCoa = collect($request->rincian_coa)->map(function ($row) use ($accounts) {
                $account = $accounts->get($row['coa_id']);

                return ['coa_id' => $account->id, 'nomor_akun' => $account->nomor_akun,
                    'nama_akun' => $account->nama_akun, 'nominal' => round((float) $row['nominal'], 2), 'memo' => $row['memo'] ?? null];
            })->values()->all();
            $saldoUtang = SaldoUtangKaryawan::firstOrCreate(
                ['karyawan_id' => $request->karyawan_id],
                ['saldo' => 0.00]
            );

            if ($existing) {
                $oldAmount = $existing->tipe === 'penambahan' ? (float) $existing->nominal : -(float) $existing->nominal;
                $saldoUtang->decrement('saldo', $oldAmount);
            }

            if ($request->tipe === 'penambahan') {
                $saldoUtang->increment('saldo', $grandTotal);
            } else {
                $saldoUtang->decrement('saldo', $grandTotal);
            }

            $riwayat = $existing ?? new RiwayatUtangKaryawan;
            $riwayat->fill([
                'karyawan_id' => $request->karyawan_id,
                'tanggal' => $request->tanggal,
                'tipe' => $request->tipe,
                'nominal' => $grandTotal,
                'referensi' => $request->referensi,
                'nomor_accurate' => $request->nomor_accurate,
                'keterangan' => $request->keterangan,
                'bank_coa_id' => $request->bank_coa_id,
                'nama_bank_karyawan' => $request->nama_bank_karyawan,
                'no_rekening_karyawan' => $request->no_rekening_karyawan,
                'rincian_coa' => $rincianCoa,
            ]);
            $riwayat->save();

            $bank = $accounts->get($riwayat->bank_coa_id);
            $journal = app(CoaTransactionService::class);
            $cashIn = $riwayat->tipe === 'pengurangan';
            $reference = 'UTG-'.str_pad((string) $riwayat->id, 6, '0', STR_PAD_LEFT);
            $description = ($cashIn ? 'Pembayaran Utang Karyawan' : 'Utang Baru Karyawan')
                .' - '.Karyawan::findOrFail($riwayat->karyawan_id)->nama_lengkap.' | '.$riwayat->referensi;
            $entry = $journal->recordTransaction(
                $bank->nama_akun, $cashIn ? $grandTotal : 0, $cashIn ? 0 : $grandTotal,
                $riwayat->tanggal->toDateString(), $reference, 'Transaksi Utang Karyawan', $description, $bank->id
            );
            if (! $entry) {
                throw new \RuntimeException('Jurnal bank/kas gagal dicatat.');
            }
            $entry->update(['nomor_accurate' => $riwayat->nomor_accurate, 'memo' => $riwayat->keterangan]);
            foreach ($rincianCoa as $detail) {
                $account = $accounts->get($detail['coa_id']);
                $entry = $journal->recordTransaction(
                    $account->nama_akun, $cashIn ? 0 : $detail['nominal'], $cashIn ? $detail['nominal'] : 0,
                    $riwayat->tanggal->toDateString(), $reference, 'Transaksi Utang Karyawan', $description, $account->id
                );
                if (! $entry) {
                    throw new \RuntimeException('Jurnal akun lawan gagal dicatat.');
                }
                $entry->update(['nomor_accurate' => $riwayat->nomor_accurate, 'akun_coa_id' => $bank->id, 'memo' => $detail['memo']]);
            }

            DB::commit();

            return ($existing
                ? redirect()->route('saldo-utang-karyawan.show', $riwayat->karyawan_id)
                : redirect()->route('saldo-utang-karyawan.index'))
                ->with('success', 'Transaksi utang karyawan berhasil '.($existing ? 'diperbarui.' : 'disimpan.'));
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Terjadi kesalahan: '.$e->getMessage())->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $karyawan = Karyawan::with('saldoUtang')->findOrFail($id);

        $riwayat = RiwayatUtangKaryawan::where('karyawan_id', $id)
            ->with('bankCoa')
            ->orderBy('tanggal', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(30);

        return view('saldo-utang-karyawan.show', compact('karyawan', 'riwayat'));
    }

    public function print(Karyawan $karyawan, $transaksi)
    {
        $item = RiwayatUtangKaryawan::with('bankCoa')
            ->where('karyawan_id', $karyawan->id)->findOrFail($transaksi);

        return view('saldo-utang-karyawan.print', compact('karyawan', 'item'));
    }

    /**
     * Show import CSV form.
     */
    public function showImportForm()
    {
        return view('saldo-utang-karyawan.import');
    }

    /**
     * Process import CSV.
     */
    public function importProcess(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt',
        ]);

        $file = $request->file('csv_file');
        $path = $file->getRealPath();

        $successCount = 0;
        $unmatchedRows = [];

        DB::beginTransaction();
        try {
            $handle = fopen($path, 'r');
            if ($handle !== false) {
                // Read header row
                $header = fgetcsv($handle, 1000, ';');

                while (($row = fgetcsv($handle, 1000, ';')) !== false) {
                    // Skip empty rows
                    if (count($row) < 3 || empty($row[0]) && empty($row[1])) {
                        continue;
                    }

                    $nikInput = trim($row[0]);
                    $namaInput = trim($row[1]);
                    $saldoInput = trim($row[2]);

                    // Parse balance value
                    // e.g. "650.000,00" -> 650000.00 or "-70.000,00" -> -70000.00
                    $cleanSaldo = str_replace('.', '', $saldoInput); // Remove thousands dots
                    $cleanSaldo = str_replace(',', '.', $cleanSaldo); // Replace decimal comma with dot
                    $saldoFloat = floatval($cleanSaldo);

                    // Find supir / karyawan
                    $karyawan = null;

                    // 1. Match by NIK
                    if (! empty($nikInput)) {
                        // Pad NIK if necessary to match DB representation (e.g. "0012" vs "12")
                        $paddedNik = str_pad($nikInput, 4, '0', STR_PAD_LEFT);
                        $karyawan = Karyawan::where('nik', $nikInput)
                            ->orWhere('nik', $paddedNik)
                            ->first();
                    }

                    // 2. Match by Name if NIK didn't yield a result
                    if (! $karyawan && ! empty($namaInput)) {
                        $cleanedName = $this->cleanKaryawanName($namaInput);
                        $karyawan = Karyawan::where('nama_lengkap', 'like', "%{$cleanedName}%")
                            ->orWhere('nama_panggilan', 'like', "%{$cleanedName}%")
                            ->first();
                    }

                    if ($karyawan) {
                        // Update or create saldo
                        $saldoUtang = SaldoUtangKaryawan::firstOrCreate(
                            ['karyawan_id' => $karyawan->id],
                            ['saldo' => 0.00]
                        );

                        // Overwrite with initial balance from CSV
                        $saldoUtang->saldo = $saldoFloat;
                        $saldoUtang->save();

                        // Add transaction log
                        RiwayatUtangKaryawan::create([
                            'karyawan_id' => $karyawan->id,
                            'tanggal' => now(),
                            'tipe' => $saldoFloat >= 0 ? 'penambahan' : 'pengurangan',
                            'nominal' => abs($saldoFloat),
                            'referensi' => 'Saldo Awal CSV',
                            'keterangan' => "Import saldo awal dari CSV. NIK Asal: {$nikInput}, Nama Asal: {$namaInput}",
                        ]);

                        $successCount++;
                    } else {
                        $unmatchedRows[] = [
                            'nik' => $nikInput,
                            'nama' => $namaInput,
                            'saldo' => $saldoInput,
                        ];
                    }
                }
                fclose($handle);
            }

            DB::commit();

            if (count($unmatchedRows) > 0) {
                return redirect()->route('saldo-utang-karyawan.index')
                    ->with('success', "Sukses mengimpor {$successCount} saldo karyawan.")
                    ->with('warning_data', $unmatchedRows);
            }

            return redirect()->route('saldo-utang-karyawan.index')
                ->with('success', "Sukses mengimpor seluruh {$successCount} data saldo karyawan.");
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Terjadi kesalahan saat memproses file: '.$e->getMessage());
        }
    }

    /**
     * Clean driver name from CSV trailing details
     */
    private function cleanKaryawanName(string $name): string
    {
        $name = preg_replace('/,\s*BP(\s*\(KENEK\))?/i', '', $name);
        $name = preg_replace('/\s*BP\s*(\(KENEK\))?/i', '', $name);
        $name = preg_replace('/\s*\(KENEK\)/i', '', $name);
        $name = preg_replace('/\s*\/[A-Z]+/i', '', $name); // remove e.g. /DULOH

        return trim($name);
    }
}

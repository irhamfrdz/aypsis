<?php

namespace App\Http\Controllers;

use App\Exports\PranotaBpjsTemplateExport;
use App\Models\Karyawan;
use App\Models\KaryawanTidakTetap;
use App\Models\PranotaBpjsDetail;
use App\Models\PranotaBpjsHeader;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PranotaBpjsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:pranota-bpjs-view')->only(['index', 'show', 'print', 'printMultiple']);
        $this->middleware('permission:pranota-bpjs-view')->only(['exportExcel']);
        $this->middleware('permission:pranota-bpjs-create')->only(['create', 'store']);
        $this->middleware('permission:pranota-bpjs-update')->only(['edit', 'update', 'refreshData', 'storeRefresh']);
        $this->middleware('permission:pranota-bpjs-delete')->only(['destroy']);
        $this->middleware('permission:pranota-bpjs-view')->only(['employeeChanges']);
        $this->middleware('permission:pranota-bpjs-create')->only(['merge', 'mergeSelection']);
        $this->middleware('permission:pranota-bpjs-update')->only(['merge', 'mergeSelection']);
    }

    public function mergeSelection()
    {
        $pranotas = PranotaBpjsHeader::whereIn('status', ['draft', 'unpaid'])
            ->whereHas('details')
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('pembayaran_pranota_bpjs_items')
                ->whereColumn('pranota_bpjs_header_id', 'pranota_bpjs_headers.id'))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('pembayaran_pranota_bpjs_parts')
                ->whereColumn('pranota_bpjs_header_id', 'pranota_bpjs_headers.id'))
            ->orderByDesc('tanggal_pranota')->orderByDesc('id')->get();

        return view('pranota-bpjs.merge', compact('pranotas'));
    }

    public function merge(Request $request)
    {
        $data = $request->validate([
            'pranota_ids' => 'required|array|min:2|max:100',
            'pranota_ids.*' => 'required|integer|distinct',
        ]);

        $merged = DB::transaction(function () use ($data) {
            $headers = PranotaBpjsHeader::whereIn('id', $data['pranota_ids'])
                ->orderBy('id')->lockForUpdate()->get();
            $reject = function (string $message) {
                throw \Illuminate\Validation\ValidationException::withMessages(['pranota_ids' => $message]);
            };
            if ($headers->count() !== count($data['pranota_ids'])) {
                $reject('Ada pranota yang tidak tersedia atau sudah digabung. Muat ulang daftar pranota.');
            }
            if ($headers->contains(fn ($header) => ! in_array($header->status, ['draft', 'unpaid'], true))
                || DB::table('pembayaran_pranota_bpjs_items')->whereIn('pranota_bpjs_header_id', $headers->modelKeys())->exists()
                || DB::table('pembayaran_pranota_bpjs_parts')->whereIn('pranota_bpjs_header_id', $headers->modelKeys())->exists()) {
                $reject('Hanya pranota Draft atau Unpaid yang belum memiliki pembayaran yang dapat digabung.');
            }
            if ($headers->map(fn ($header) => $header->periode_tahun.'-'.$header->periode_bulan)->unique()->count() !== 1) {
                $reject('Pranota yang digabung harus memiliki bulan dan tahun periode yang sama.');
            }
            $details = PranotaBpjsDetail::whereIn('pranota_bpjs_header_id', $headers->modelKeys())
                ->orderBy('id')->lockForUpdate()->get();
            if ($headers->contains(fn ($header) => ! $details->contains('pranota_bpjs_header_id', $header->id))) {
                $reject('Pranota kosong tidak dapat digabung.');
            }
            if ($details->map(fn ($detail) => $detail->tipe_karyawan.'_'.$detail->karyawan_id)->unique()->count() !== $details->count()) {
                $reject('Ada karyawan yang sama pada pranota terpilih. Periksa rincian agar tagihan tidak ganda.');
            }
            $first = $headers->first();
            $merged = PranotaBpjsHeader::create([
                'nomor_pranota' => $this->generateNomorPranota(),
                'tanggal_pranota' => now()->toDateString(),
                'periode_bulan' => $first->periode_bulan,
                'periode_tahun' => $first->periode_tahun,
                'status' => 'draft',
                'created_by' => auth()->id(),
                'snapshot_rumus' => $first->snapshot_rumus,
                'total_karyawan' => $details->count(),
                'total_bpjs_kesehatan' => $details->sum('bpjs_kesehatan'),
                'total_bpjs_ketenagakerjaan' => $details->sum('bpjs_ketenagakerjaan'),
                'grand_total' => $details->sum('total'),
                'keterangan' => 'Gabungan pranota: '.$headers->pluck('nomor_pranota')->implode(', ')
                    .$headers->filter(fn ($header) => filled($header->keterangan))
                        ->map(fn ($header) => "\n".$header->nomor_pranota.': '.$header->keterangan)->implode(''),
            ]);
            foreach ($details as $detail) {
                $copy = $detail->replicate();
                $copy->pranota_bpjs_header_id = $merged->id;
                $copy->save();
            }
            // Keep source snapshots for audit while removing their payable headers from active lists.
            foreach ($headers as $header) {
                $header->update(['updated_by' => auth()->id(), 'keterangan' => trim($header->keterangan."\nDigabung ke ".$merged->nomor_pranota)]);
                $header->delete();
            }

            return $merged;
        });

        return redirect()->route('pranota-bpjs.show', $merged)
            ->with('success', 'Pranota berhasil digabung menjadi '.$merged->nomor_pranota.'.');
    }

    public function employeeChanges(Request $request)
    {
        $period = $request->validate([
            'bulan' => 'required|integer|between:1,12',
            'tahun' => 'required|integer|between:2000,9999',
        ]);
        $start = \Carbon\Carbon::createFromDate($period['tahun'], $period['bulan'], 1)->startOfDay();
        $end = $start->copy()->addMonth();
        $logs = \App\Models\AuditLog::query()
            ->where('auditable_type', Karyawan::class)->where('action', 'updated')
            ->where('created_at', '>=', $start)->where('created_at', '<', $end)
            ->get()->filter(fn ($log) => empty($log->old_values['tanggal_berhenti']) && ! empty($log->new_values['tanggal_berhenti']))
            ->keyBy('auditable_id');
        $columns = ['id', 'nik', 'nama_lengkap', 'created_at', 'tanggal_berhenti', 'jkn',
            'no_ketenagakerjaan', 'status_jkn', 'status_bp_jamsostek', 'tipe_jkn',
            'tipe_bp_jamsostek', 'group_jkn', 'group_bp_jamsostek', 'dpp_jkn', 'dpp_bp_jamsostek', 'cabang_bpjs'];
        $new = Karyawan::query()->where('created_at', '>=', $start)->where('created_at', '<', $end)
            ->orderBy('nama_lengkap')->get($columns);
        $stopped = Karyawan::query()->whereNotNull('tanggal_berhenti')
            ->where(function ($query) use ($logs, $start, $end) {
                $query->whereIn('id', $logs->keys())
                    ->orWhere(fn ($q) => $q->where('tanggal_berhenti', '>=', $start->toDateString())
                        ->where('tanggal_berhenti', '<', $end->toDateString()));
            })->orderBy('nama_lengkap')->get($columns);

        return response()->json(['baru' => $new, 'berhenti' => $stopped])->header('Cache-Control', 'no-store');
    }

    public function index(Request $request)
    {
        $query = PranotaBpjsHeader::with(['createdBy']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(fn ($q) => $q->where('nomor_pranota', 'like', '%'.$search.'%')
                ->orWhere('keterangan', 'like', '%'.$search.'%')
                ->orWhereHas('createdBy', fn ($user) => $user->where('name', 'like', '%'.$search.'%')));
        }
        if ($request->filled('bulan')) {
            $query->where('periode_bulan', $request->bulan);
        }
        if ($request->filled('tahun')) {
            $query->where('periode_tahun', $request->tahun);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $summary = (clone $query)->selectRaw("COALESCE(SUM(grand_total), 0) AS total_nominal, COALESCE(SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END), 0) AS draft_count")->first();
        $totalNominal = $summary->total_nominal;
        $draftCount = (int) $summary->draft_count;
        $statuses = PranotaBpjsHeader::query()->distinct()->orderBy('status')->pluck('status');
        $isHistory = $request->routeIs('pranota-bpjs.history');

        $pranotas = $query->orderBy('tanggal_pranota', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10)->withQueryString();

        return view('pranota-bpjs.index', compact('pranotas', 'totalNominal', 'draftCount', 'statuses', 'isHistory'));
    }

    public function refreshData(Request $request, PranotaBpjsHeader $pranota_bpj)
    {
        return $this->create($request, $pranota_bpj);
    }

    public function storeRefresh(Request $request, PranotaBpjsHeader $pranota_bpj)
    {
        return $this->store($request, $pranota_bpj);
    }

    public function create(Request $request, ?PranotaBpjsHeader $refreshPranota = null)
    {
        // Include stopped employees as zero-amount participants.
        $karyawanTetap = Karyawan::query()
            ->orderBy('nama_lengkap')
            ->get([
                'id', 'nik', 'nama_lengkap', 'created_at', 'ktp', 'no_ketenagakerjaan', 'jkn',
                'group_jkn', 'group_bp_jamsostek', 'tipe_jkn', 'tipe_bp_jamsostek', 'dpp_jkn', 'dpp_bp_jamsostek',
                'cabang_bpjs', 'tanggal_lahir', 'penempatan', 'cabang', 'posisi', 'divisi', 'grup', 'is_special_case', 'tanggal_berhenti',
            ])
            ->map(function ($k) {
                $k->unique_id = 'Karyawan_'.$k->id;
                $k->tipe_karyawan = 'App\\Models\\Karyawan';
                $k->tipe_label = 'Tetap';
                $k->nik_ktp = $k->ktp ?? '';
                $k->no_bpjs = $k->no_ketenagakerjaan ?? ($k->jkn ?? '');
                $k->lokasi = $k->cabang ?? ($k->penempatan ?? 'JKT');
                $k->group_posisi = ! empty($k->grup) ? (is_array($k->grup) ? implode(', ', $k->grup) : $k->grup) : ($k->posisi ?? 'Crew');

                return $k;
            });

        $karyawanTidakTetap = KaryawanTidakTetap::query()
            ->orderBy('nama_lengkap')
            ->get([
                'id', 'nik', 'nama_lengkap', 'created_at', 'nik_ktp', 'no_ketenagakerjaan', 'jkn',
                'group_jkn', 'group_bp_jamsostek', 'tipe_jkn', 'tipe_bp_jamsostek', 'dpp_jkn', 'dpp_bp_jamsostek',
                'cabang_bpjs', 'penempatan', 'cabang', 'divisi', 'pekerjaan', 'group', 'is_special_case', 'tanggal_berhenti',
            ])
            ->map(function ($k) {
                $k->unique_id = 'KaryawanTidakTetap_'.$k->id;
                $k->tipe_karyawan = 'App\\Models\\KaryawanTidakTetap';
                $k->tipe_label = 'Tidak Tetap';
                $k->tanggal_lahir = null;
                $k->nik_ktp = $k->nik_ktp ?? '';
                $k->no_bpjs = $k->no_ketenagakerjaan ?? ($k->jkn ?? '');
                $k->lokasi = $k->cabang ?? ($k->penempatan ?? 'JKT');
                $k->group_posisi = ! empty($k->group) ? (is_array($k->group) ? implode(', ', $k->group) : $k->group) : ($k->pekerjaan ?? 'Crew');

                return $k;
            });

        $karyawans = $karyawanTetap->concat($karyawanTidakTetap)->sortBy('nama_lengkap')->values();

        \App\Services\BpjsEffectiveValues::attach($karyawans);
        $rumusBpjs = \App\Models\MasterRumusBpjs::all();
        \App\Services\BpjsEffectiveValues::attach($rumusBpjs);

        if ($refreshPranota) {
            $existing = $refreshPranota->details()->get()->map(fn ($detail) => class_basename($detail->tipe_karyawan).'_'.$detail->karyawan_id);
            $karyawans = $karyawans->reject(fn ($employee) => $existing->contains($employee->unique_id))->values();
            $rumusBpjs = $refreshPranota->snapshot_rumus === null ? $rumusBpjs
                : \App\Services\BpjsSnapshotExclusions::forNewEmployees(
                    $refreshPranota->snapshot_rumus, $rumusBpjs->toArray(), $existing->all());
        }

        if ($request->expectsJson()) {
            return response()->json(compact('karyawans', 'rumusBpjs'))
                ->header('Cache-Control', 'no-store');
        }

        return view('pranota-bpjs.create', compact('karyawans', 'rumusBpjs', 'refreshPranota'));
    }

    public function store(Request $request, ?PranotaBpjsHeader $refreshPranota = null)
    {
        $this->decodeDetails($request);
        $request->validate([
            'tanggal_pranota' => 'required|date',
            'periode_bulan' => 'required|integer|min:1|max:12',
            'periode_tahun' => 'required|integer|min:2000',
            'details' => 'required|array|min:1',
            'details.*.karyawan_id' => 'required|integer|min:1',
            'details.*.snapshot_karyawan' => 'required|array',
            'details.*.snapshot_karyawan.nama_lengkap' => 'required|string',
            'details.*.snapshot_karyawan.unique_id' => 'required|string',
            'details.*.ringkasan_bpjs' => 'required|array:ppu,bpu,jkn,kary_jht,kary_jkn,pt,non_kary',
            'details.*.ringkasan_bpjs.ppu' => 'required|numeric|min:0',
            'details.*.ringkasan_bpjs.bpu' => 'required|numeric|min:0',
            'details.*.ringkasan_bpjs.jkn' => 'required|numeric|min:0',
            'details.*.ringkasan_bpjs.kary_jht' => 'required|numeric|min:0',
            'details.*.ringkasan_bpjs.kary_jkn' => 'required|numeric|min:0',
            'details.*.ringkasan_bpjs.pt' => 'required|numeric|min:0',
            'details.*.ringkasan_bpjs.non_kary' => 'required|numeric|min:0',
            'details.*.ringkasan_bpjs.*' => 'numeric|min:0',
            'snapshot_rumus_json' => 'required|json',
            'details.*.tipe_karyawan' => ['required', \Illuminate\Validation\Rule::in([Karyawan::class, KaryawanTidakTetap::class])],
            'details.*.bpjs_kesehatan' => 'nullable',
            'details.*.bpjs_ketenagakerjaan' => 'nullable',
            'details.*.jht_biaya' => 'nullable',
            'details.*.jht_hutang' => 'nullable',
            'details.*.jkk_tunjangan' => 'nullable',
            'details.*.jkk_hutang' => 'nullable',
            'details.*.jkm_tunjangan' => 'nullable',
            'details.*.bpu_jkk_tunjangan' => 'nullable',
            'details.*.bpu_jkm' => 'nullable',
            'details.*.noncrew_jht_biaya' => 'nullable',
            'details.*.noncrew_jht_hutang' => 'nullable',
            'details.*.noncrew_jkk_tunjangan' => 'nullable',
            'details.*.noncrew_jkm_tunjangan' => 'nullable',
            'details.*.jp_biaya' => 'nullable',
            'details.*.jp_hutang' => 'nullable',
            'details.*.allowance_ppu' => 'nullable|numeric|min:0',
            'details.*.allowance_bpu' => 'nullable|numeric|min:0',
            'details.*.allowance_jkn' => 'nullable|numeric|min:0',
            'details.*.allowance_kary_jht' => 'nullable|numeric|min:0',
            'details.*.allowance_kary_jkn' => 'nullable|numeric|min:0',
            'details.*.allowance_pt' => 'nullable|numeric|min:0',
            'details.*.allowance_non_kary' => 'nullable|numeric|min:0',
            'details.*.no_voucher' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            if ($refreshPranota) {
                $header = PranotaBpjsHeader::whereKey($refreshPranota->id)->lockForUpdate()->firstOrFail();
                if ($header->snapshot_rumus !== null) {
                    $header->snapshot_rumus = \App\Services\BpjsSnapshotExclusions::forNewEmployees(
                        $header->snapshot_rumus, json_decode($request->input('snapshot_rumus_json'), true),
                        $header->details()->get()->map(fn ($detail) => class_basename($detail->tipe_karyawan).'_'.$detail->karyawan_id)->all());
                }
                $existing = $header->details()->get()->map(fn ($detail) => $detail->tipe_karyawan.'_'.$detail->karyawan_id)->all();
            } else {
                $nomorPranota = $this->generateNomorPranota();

                $header = PranotaBpjsHeader::create([
                    'nomor_pranota' => $nomorPranota,
                    'tanggal_pranota' => $request->tanggal_pranota,
                    'periode_bulan' => $request->periode_bulan,
                    'periode_tahun' => $request->periode_tahun,
                    'keterangan' => $request->keterangan,
                    'status' => 'draft',
                    'created_by' => auth()->id(),
                    'snapshot_rumus' => json_decode($request->input('snapshot_rumus_json', 'null'), true),
                ]);
            }

            $totalKes = (float) ($header->total_bpjs_kesehatan ?? 0);
            $totalKet = (float) ($header->total_bpjs_ketenagakerjaan ?? 0);
            $totalKaryawan = (int) ($header->total_karyawan ?? 0);
            $detailRows = [];
            $timestamp = now();

            if ($request->has('details')) {
                foreach ($request->details as $detail) {
                    $detail = \App\Services\BpjsStoppedEmployee::apply($detail);
                    $detail = \App\Services\BpjsEmployeeDebt::apply($detail);
                    $detail = \App\Services\BpjsPranotaScope::apply($detail);
                    $identity = $detail['tipe_karyawan'].'_'.$detail['karyawan_id'];
                    if (in_array($identity, $existing ?? [], true)) {
                        continue;
                    }
                    $existing[] = $identity;
                    $bpjsKes = $this->parseIndonesianNumber($detail['bpjs_kesehatan'] ?? 0);
                    $bpjsKetInput = $this->parseIndonesianNumber($detail['bpjs_ketenagakerjaan'] ?? 0);
                    $jknTotal = $bpjsKes + $bpjsKetInput;

                    $jhtBiaya = $this->parseIndonesianNumber($detail['jht_biaya'] ?? 0)
                              + $this->parseIndonesianNumber($detail['noncrew_jht_biaya'] ?? 0);
                    $jhtHutang = $this->parseIndonesianNumber($detail['jht_hutang'] ?? 0)
                               + $this->parseIndonesianNumber($detail['jkk_hutang'] ?? 0)
                               + $this->parseIndonesianNumber($detail['noncrew_jht_hutang'] ?? 0);
                    $jkkTunjangan = $this->parseIndonesianNumber($detail['jkk_tunjangan'] ?? 0)
                                  + $this->parseIndonesianNumber($detail['bpu_jkk_tunjangan'] ?? 0)
                                  + $this->parseIndonesianNumber($detail['noncrew_jkk_tunjangan'] ?? 0);
                    $jkmTunjangan = $this->parseIndonesianNumber($detail['jkm_tunjangan'] ?? 0)
                                  + $this->parseIndonesianNumber($detail['bpu_jkm'] ?? 0)
                                  + $this->parseIndonesianNumber($detail['noncrew_jkm_tunjangan'] ?? 0);
                    $jpBiaya = $this->parseIndonesianNumber($detail['jp_biaya'] ?? 0);
                    $jpHutang = $this->parseIndonesianNumber($detail['jp_hutang'] ?? 0);

                    $jamsostekTotal = $jhtBiaya + $jhtHutang + $jkkTunjangan + $jkmTunjangan + $jpBiaya + $jpHutang;

                    $total = $jknTotal + $jamsostekTotal;

                    if (! empty($detail['karyawan_id'])) {
                        $tipeKaryawan = $detail['tipe_karyawan'] ?? 'App\\Models\\Karyawan';
                        $detailRows[] = (new PranotaBpjsDetail([
                            'pranota_bpjs_header_id' => $header->id,
                            'tipe_karyawan' => $tipeKaryawan,
                            'karyawan_id' => $detail['karyawan_id'],
                            'bpjs_kesehatan' => $bpjsKes,
                            'bpjs_ketenagakerjaan' => $bpjsKetInput,
                            'jht_biaya' => $jhtBiaya,
                            'jht_hutang' => $jhtHutang,
                            'jkk_tunjangan' => $jkkTunjangan,
                            'jkm_tunjangan' => $jkmTunjangan,
                            'jp_biaya' => $jpBiaya,
                            'jp_hutang' => $jpHutang,
                            'total' => $total,
                            'rincian_bpjs' => $this->componentBreakdown($detail),
                            'snapshot_bpjs' => $this->detailSnapshot($detail),
                            'tunjangan_manual' => $this->manualAllowances($detail),
                            'no_voucher' => $detail['no_voucher'] ?? null,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ]))->getAttributes();

                        $totalKes += $jknTotal;
                        $totalKet += $jamsostekTotal;
                        $totalKaryawan++;
                    }
                }
            }

            // Keep each statement below SQLite's parameter limit as well as MySQL's.
            foreach (array_chunk($detailRows, 40) as $chunk) {
                PranotaBpjsDetail::query()->insert($chunk);
            }

            $header->update([
                'total_bpjs_kesehatan' => $totalKes,
                'total_bpjs_ketenagakerjaan' => $totalKet,
                'grand_total' => $totalKes + $totalKet,
                'total_karyawan' => $totalKaryawan,
            ]);

            if ($refreshPranota) {
                $paid = (float) $header->pembayaran()->sum('pembayaran_pranota_bpjs_items.subtotal');
                $header->update([
                    'updated_by' => auth()->id(),
                    'status' => $paid > 0 ? ($paid >= round($totalKes + $totalKet, 2) ? 'paid' : 'partial') : $header->status,
                ]);
            }

            DB::commit();

            return redirect()->route($refreshPranota ? 'pranota-bpjs.history' : 'pranota-bpjs.index')->with('success', $refreshPranota ? 'Data pranota BPJS berhasil diperbarui. '.count($detailRows).' karyawan ditambahkan.' : 'Pranota BPJS berhasil dibuat.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating Pranota BPJS: '.$e->getMessage());

            return back()->with('error', 'Terjadi kesalahan: '.$e->getMessage())->withInput();
        }
    }

    public function show(PranotaBpjsHeader $pranota_bpj)
    {
        $pranota_bpj->load('details.karyawan', 'createdBy');
        $paidJournal = DB::table('pembayaran_pranota_bpjs_parts')
            ->where('pranota_bpjs_header_id', $pranota_bpj->id)
            ->selectRaw('SUM(tunjangan) as tunjangan, SUM(biaya) as biaya, SUM(hutang) as hutang, SUM(subtotal) as grand_total')
            ->first();

        return view('pranota-bpjs.show', compact('pranota_bpj', 'paidJournal'));
    }

    public function print(PranotaBpjsHeader $pranota_bpj)
    {
        $pranota_bpj->load('details.karyawan', 'createdBy');

        $groups = (new \App\Services\BpjsPaymentParts)->groups($pranota_bpj, includePaid: true);
        $details = $pranota_bpj->details->keyBy('id');
        $journal = new \App\Services\BpjsPaymentJournal;
        $accountTotals = [];
        $accountEmployees = [];
        foreach ($groups as $group) {
            foreach ($group['parts'] as $part) {
                $detail = $details->get($part['pranota_bpjs_detail_id']);
                try {
                    $allocations = $journal->allocations([array_merge($group, ['parts' => [$part]])], $details);
                } catch (ModelNotFoundException | ValidationException) {
                    // Keep the amount visible when this part cannot be allocated to COA.
                    $allocations = ['' => $part['subtotal']];
                }
                foreach ($allocations as $accountId => $amount) {
                    $accountTotals[$accountId] = ($accountTotals[$accountId] ?? 0) + (int) round($amount * 100);
                    $accountEmployees[$accountId][$detail->tipe_karyawan.'|'.$detail->karyawan_id] = true;
                }
            }
        }
        $accounts = \App\Models\Coa::whereIn('id', array_filter(array_keys($accountTotals)))->get()->keyBy('id');
        $accountAllocations = collect($accountTotals)->map(function ($cents, $id) use ($accounts, $accountEmployees) {
            $account = $accounts->get($id);

            return [
                'nomor_akun' => $account?->nomor_akun,
                'nama_akun' => $account?->nama_akun ?? 'Alokasi akun belum dapat ditentukan',
                'subtotal' => $cents / 100,
                'employee_count' => count($accountEmployees[$id]),
                'employee_keys' => array_keys($accountEmployees[$id]),
            ];
        })->sortBy(fn ($allocation) => match ($allocation['nomor_akun']) {
            null => 'zzzzz',
            '2103.002' => 'zzzz',
            default => $allocation['nomor_akun'],
        })->values();

        return view('pranota-bpjs.print', [
            'pranota' => $pranota_bpj,
            'accountAllocations' => $accountAllocations,
            'employeeCount' => $pranota_bpj->details->unique(fn ($detail) => $detail->tipe_karyawan.'|'.$detail->karyawan_id)->count(),
        ]);
    }

    public function printMultiple(Request $request)
    {
        $data = $request->validate([
            'pranota_ids' => ['required', 'array', 'min:1', 'max:100'],
            'pranota_ids.*' => ['required', 'integer', 'distinct', 'exists:pranota_bpjs_headers,id'],
        ]);
        $pranotas = PranotaBpjsHeader::whereIn('id', $data['pranota_ids'])
            ->with('details.karyawan', 'createdBy')->orderBy('id')->get();
        abort_unless($pranotas->count() === count($data['pranota_ids']), 404);
        $documents = $pranotas->map(fn ($pranota) => $this->print($pranota)->getData());
        $accountAllocations = $documents->flatMap(fn ($document) => $document['accountAllocations'])
            ->groupBy(fn ($allocation) => ($allocation['nomor_akun'] ?? '').'|'.$allocation['nama_akun'])
            ->map(function ($allocations) {
                $allocation = $allocations->first();
                $allocation['subtotal'] = $allocations->sum(fn ($item) => (int) round($item['subtotal'] * 100)) / 100;
                $allocation['employee_keys'] = $allocations->flatMap(fn ($item) => $item['employee_keys'])->unique()->values()->all();
                $allocation['employee_count'] = count($allocation['employee_keys']);

                return $allocation;
            })->sortBy(fn ($allocation) => match ($allocation['nomor_akun']) {
                null => 'zzzzz',
                '2103.002' => 'zzzz',
                default => $allocation['nomor_akun'],
            })->values();
        $employeeCount = $pranotas->flatMap(fn ($pranota) => $pranota->details)
            ->unique(fn ($detail) => $detail->tipe_karyawan.'|'.$detail->karyawan_id)->count();

        return view('pranota-bpjs.print-multiple', compact('pranotas', 'accountAllocations', 'employeeCount'));
    }

    public function exportExcel(PranotaBpjsHeader $pranota_bpj)
    {
        $pranota_bpj->load('details.karyawan', 'createdBy');

        return (new PranotaBpjsTemplateExport($pranota_bpj))->toResponse(request());
    }

    public function edit(PranotaBpjsHeader $pranota_bpj)
    {
        if (! in_array($pranota_bpj->status, ['draft', 'unpaid', 'partial'], true)) {
            return redirect()->route('pranota-bpjs.index')->with('error', 'Hanya pranota berstatus Draft, Unpaid atau Partial yang dapat diedit.');
        }

        $pranota_bpj->load('details');

        $karyawanTetap = Karyawan::query()
            ->orderBy('nama_lengkap')
            ->get(['id', 'nik', 'nama_lengkap', 'created_at', 'ktp', 'no_ketenagakerjaan', 'jkn', 'cabang', 'penempatan', 'grup', 'posisi', 'group_jkn', 'group_bp_jamsostek', 'tipe_jkn', 'tipe_bp_jamsostek', 'dpp_jkn', 'dpp_bp_jamsostek', 'cabang_bpjs', 'is_special_case', 'tanggal_berhenti', 'tanggal_lahir'])
            ->map(function ($k) {
                $k->unique_id = 'Karyawan_'.$k->id;
                $k->tipe_karyawan = 'App\\Models\\Karyawan';
                $k->tipe_label = 'Tetap';

                $k->nik_ktp = $k->ktp ?? '';
                $k->no_bpjs = $k->no_ketenagakerjaan ?? ($k->jkn ?? '');
                $k->lokasi = $k->cabang ?? ($k->penempatan ?? 'JKT');
                $k->group_posisi = ! empty($k->grup) ? (is_array($k->grup) ? implode(', ', $k->grup) : $k->grup) : ($k->posisi ?? 'Crew');

                return $k;
            });

        $karyawanTidakTetap = KaryawanTidakTetap::query()
            ->orderBy('nama_lengkap')
            ->get(['id', 'nik', 'nama_lengkap', 'created_at', 'nik_ktp', 'no_ketenagakerjaan', 'jkn', 'cabang', 'penempatan', 'group', 'pekerjaan', 'group_jkn', 'group_bp_jamsostek', 'tipe_jkn', 'tipe_bp_jamsostek', 'dpp_jkn', 'dpp_bp_jamsostek', 'cabang_bpjs', 'is_special_case', 'tanggal_berhenti'])
            ->map(function ($k) {
                $k->unique_id = 'KaryawanTidakTetap_'.$k->id;
                $k->tipe_karyawan = 'App\\Models\\KaryawanTidakTetap';
                $k->tipe_label = 'Tidak Tetap';
                $k->tanggal_lahir = null;

                $k->nik_ktp = $k->nik_ktp ?? '';
                $k->no_bpjs = $k->no_ketenagakerjaan ?? ($k->jkn ?? '');
                $k->lokasi = $k->cabang ?? ($k->penempatan ?? 'JKT');
                $k->group_posisi = ! empty($k->group) ? (is_array($k->group) ? implode(', ', $k->group) : $k->group) : ($k->pekerjaan ?? 'Crew');

                return $k;
            });

        $karyawans = $karyawanTetap->concat($karyawanTidakTetap)->sortBy('nama_lengkap')->values();

        \App\Services\BpjsEffectiveValues::attach($karyawans);
        $rumusBpjs = $pranota_bpj->snapshot_rumus ?? \App\Models\MasterRumusBpjs::all();
        if ($pranota_bpj->snapshot_rumus === null) {
            \App\Services\BpjsEffectiveValues::attach($rumusBpjs);
        } else {
            $rumusBpjs = \App\Services\BpjsSnapshotExclusions::forNewEmployees(
                $rumusBpjs, \App\Models\MasterRumusBpjs::all()->toArray(),
                $pranota_bpj->details->map(fn ($detail) => class_basename($detail->tipe_karyawan).'_'.$detail->karyawan_id)->all());
        }

        // Keep saved employees available even if they have left or were removed from the master.
        $savedEmployees = $pranota_bpj->details->map(fn ($detail) => $detail->snapshot_bpjs['karyawan'] ?? null)->filter();
        // Opening Edit must keep the saved employment status as well as the amounts.
        // A newer termination date would otherwise zero every saved BPJS component.
        $karyawans = $savedEmployees->concat($karyawans)->unique('unique_id')->values();

        return view('pranota-bpjs.edit', compact('pranota_bpj', 'karyawans', 'rumusBpjs'));
    }

    public function update(Request $request, PranotaBpjsHeader $pranota_bpj)
    {
        if (! in_array($pranota_bpj->status, ['draft', 'unpaid', 'partial'], true)) {
            return redirect()->route('pranota-bpjs.index')->with('error', 'Hanya pranota berstatus Draft, Unpaid atau Partial yang dapat diedit.');
        }

        $this->decodeDetails($request);
        $request->validate([
            'tanggal_pranota' => 'required|date',
            'periode_bulan' => 'required|integer|min:1|max:12',
            'periode_tahun' => 'required|integer|min:2000',
            'details' => 'required|array|min:1',
            'details.*.karyawan_id' => 'required|integer|min:1',
            'details.*.snapshot_karyawan' => 'required|array',
            'details.*.snapshot_karyawan.nama_lengkap' => 'required|string',
            'details.*.snapshot_karyawan.unique_id' => 'required|string',
            'details.*.ringkasan_bpjs' => 'required|array:ppu,bpu,jkn,kary_jht,kary_jkn,pt,non_kary',
            'details.*.ringkasan_bpjs.ppu' => 'required|numeric|min:0',
            'details.*.ringkasan_bpjs.bpu' => 'required|numeric|min:0',
            'details.*.ringkasan_bpjs.jkn' => 'required|numeric|min:0',
            'details.*.ringkasan_bpjs.kary_jht' => 'required|numeric|min:0',
            'details.*.ringkasan_bpjs.kary_jkn' => 'required|numeric|min:0',
            'details.*.ringkasan_bpjs.pt' => 'required|numeric|min:0',
            'details.*.ringkasan_bpjs.non_kary' => 'required|numeric|min:0',
            'details.*.ringkasan_bpjs.*' => 'numeric|min:0',
            'snapshot_rumus_json' => 'required|json',
            'details.*.tipe_karyawan' => ['required', \Illuminate\Validation\Rule::in([Karyawan::class, KaryawanTidakTetap::class])],
            'details.*.bpjs_kesehatan' => 'nullable',
            'details.*.bpjs_ketenagakerjaan' => 'nullable',
            'details.*.jht_biaya' => 'nullable',
            'details.*.jht_hutang' => 'nullable',
            'details.*.jkk_tunjangan' => 'nullable',
            'details.*.jkk_hutang' => 'nullable',
            'details.*.jkm_tunjangan' => 'nullable',
            'details.*.bpu_jkk_tunjangan' => 'nullable',
            'details.*.bpu_jkm' => 'nullable',
            'details.*.noncrew_jht_biaya' => 'nullable',
            'details.*.noncrew_jht_hutang' => 'nullable',
            'details.*.noncrew_jkk_tunjangan' => 'nullable',
            'details.*.noncrew_jkm_tunjangan' => 'nullable',
            'details.*.jp_biaya' => 'nullable',
            'details.*.jp_hutang' => 'nullable',
            'details.*.allowance_ppu' => 'nullable|numeric|min:0',
            'details.*.allowance_bpu' => 'nullable|numeric|min:0',
            'details.*.allowance_jkn' => 'nullable|numeric|min:0',
            'details.*.allowance_kary_jht' => 'nullable|numeric|min:0',
            'details.*.allowance_kary_jkn' => 'nullable|numeric|min:0',
            'details.*.allowance_pt' => 'nullable|numeric|min:0',
            'details.*.allowance_non_kary' => 'nullable|numeric|min:0',
            'details.*.no_voucher' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $pranota_bpj = PranotaBpjsHeader::whereKey($pranota_bpj->id)->lockForUpdate()->firstOrFail();
            if (! in_array($pranota_bpj->status, ['draft', 'unpaid', 'partial'], true)) {
                DB::rollBack();

                return redirect()->route('pranota-bpjs.index')->with('error', 'Pranota sudah diproses dan tidak dapat diedit.');
            }
            $pranota_bpj->update([
                'tanggal_pranota' => $request->tanggal_pranota,
                'periode_bulan' => $request->periode_bulan,
                'periode_tahun' => $request->periode_tahun,
                'keterangan' => $request->keterangan,
                'updated_by' => auth()->id(),
                'snapshot_rumus' => $pranota_bpj->snapshot_rumus === null
                    ? json_decode($request->input('snapshot_rumus_json', 'null'), true)
                    : \App\Services\BpjsSnapshotExclusions::forNewEmployees(
                        $pranota_bpj->snapshot_rumus, json_decode($request->input('snapshot_rumus_json'), true),
                        $pranota_bpj->details()->get()->map(fn ($detail) => class_basename($detail->tipe_karyawan).'_'.$detail->karyawan_id)->all()),
            ]);

            // Preserve the detail IDs referenced by partial payments.
            if (in_array($pranota_bpj->status, ['draft', 'unpaid'], true)) {
                $pranota_bpj->details()->delete();
            }

            $totalKes = 0;
            $totalKet = 0;
            $totalKaryawan = 0;
            $detailRows = [];
            $timestamp = now();

            if ($request->has('details')) {
                foreach ($request->details as $detail) {
                    $detail = \App\Services\BpjsStoppedEmployee::apply($detail);
                    $detail = \App\Services\BpjsEmployeeDebt::apply($detail);
                    $detail = \App\Services\BpjsPranotaScope::apply($detail);
                    $bpjsKes = $this->parseIndonesianNumber($detail['bpjs_kesehatan'] ?? 0);
                    $bpjsKetInput = $this->parseIndonesianNumber($detail['bpjs_ketenagakerjaan'] ?? 0);
                    $jknTotal = $bpjsKes + $bpjsKetInput;

                    $jhtBiaya = $this->parseIndonesianNumber($detail['jht_biaya'] ?? 0)
                              + $this->parseIndonesianNumber($detail['noncrew_jht_biaya'] ?? 0);
                    $jhtHutang = $this->parseIndonesianNumber($detail['jht_hutang'] ?? 0)
                               + $this->parseIndonesianNumber($detail['jkk_hutang'] ?? 0)
                               + $this->parseIndonesianNumber($detail['noncrew_jht_hutang'] ?? 0);
                    $jkkTunjangan = $this->parseIndonesianNumber($detail['jkk_tunjangan'] ?? 0)
                                  + $this->parseIndonesianNumber($detail['bpu_jkk_tunjangan'] ?? 0)
                                  + $this->parseIndonesianNumber($detail['noncrew_jkk_tunjangan'] ?? 0);
                    $jkmTunjangan = $this->parseIndonesianNumber($detail['jkm_tunjangan'] ?? 0)
                                  + $this->parseIndonesianNumber($detail['bpu_jkm'] ?? 0)
                                  + $this->parseIndonesianNumber($detail['noncrew_jkm_tunjangan'] ?? 0);
                    $jpBiaya = $this->parseIndonesianNumber($detail['jp_biaya'] ?? 0);
                    $jpHutang = $this->parseIndonesianNumber($detail['jp_hutang'] ?? 0);

                    $jamsostekTotal = $jhtBiaya + $jhtHutang + $jkkTunjangan + $jkmTunjangan + $jpBiaya + $jpHutang;

                    $total = $jknTotal + $jamsostekTotal;

                    if (! empty($detail['karyawan_id'])) {
                        $tipeKaryawan = $detail['tipe_karyawan'] ?? 'App\\Models\\Karyawan';
                        $detailRows[] = (new PranotaBpjsDetail([
                            'pranota_bpjs_header_id' => $pranota_bpj->id,
                            'tipe_karyawan' => $tipeKaryawan,
                            'karyawan_id' => $detail['karyawan_id'],
                            'bpjs_kesehatan' => $bpjsKes,
                            'bpjs_ketenagakerjaan' => $bpjsKetInput,
                            'jht_biaya' => $jhtBiaya,
                            'jht_hutang' => $jhtHutang,
                            'jkk_tunjangan' => $jkkTunjangan,
                            'jkm_tunjangan' => $jkmTunjangan,
                            'jp_biaya' => $jpBiaya,
                            'jp_hutang' => $jpHutang,
                            'total' => $total,
                            'rincian_bpjs' => $this->componentBreakdown($detail),
                            'snapshot_bpjs' => $this->detailSnapshot($detail),
                            'tunjangan_manual' => $this->manualAllowances($detail),
                            'no_voucher' => $detail['no_voucher'] ?? null,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ]))->getAttributes();

                        $totalKes += $jknTotal;
                        $totalKet += $jamsostekTotal;
                        $totalKaryawan++;
                    }
                }
            }

            // Keep each statement below SQLite's parameter limit as well as MySQL's.
            if ($pranota_bpj->status === 'partial') {
                (new \App\Services\BpjsPartialPranotaEditor)->save($pranota_bpj, $detailRows);
            } else {
                foreach (array_chunk($detailRows, 40) as $chunk) {
                    PranotaBpjsDetail::query()->insert($chunk);
                }
            }

            $pranota_bpj->update([
                'total_bpjs_kesehatan' => $totalKes,
                'total_bpjs_ketenagakerjaan' => $totalKet,
                'grand_total' => $totalKes + $totalKet,
                'total_karyawan' => $totalKaryawan,
            ]);

            DB::commit();

            return redirect()->route('pranota-bpjs.index')->with('success', 'Pranota BPJS berhasil diupdate.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating Pranota BPJS: '.$e->getMessage());

            return back()->with('error', 'Terjadi kesalahan: '.$e->getMessage())->withInput();
        }
    }

    public function destroy(PranotaBpjsHeader $pranota_bpj)
    {
        if (! in_array($pranota_bpj->status, ['draft', 'unpaid'], true)) {
            return redirect()->route('pranota-bpjs.index')->with('error', 'Hanya pranota berstatus Draft atau Unpaid yang dapat dihapus.');
        }

        try {
            DB::beginTransaction();
            // Hapus permanen detail terlebih dahulu
            $pranota_bpj = PranotaBpjsHeader::whereKey($pranota_bpj->id)->lockForUpdate()->firstOrFail();
            if (! in_array($pranota_bpj->status, ['draft', 'unpaid'], true)) {
                DB::rollBack();

                return redirect()->route('pranota-bpjs.index')->with('error', 'Pranota sudah diproses dan tidak dapat dihapus.');
            }
            $pranota_bpj->details()->forceDelete();
            // Hapus permanen header dari database
            $pranota_bpj->forceDelete();
            DB::commit();

            return redirect()->route('pranota-bpjs.index')->with('success', 'Pranota BPJS berhasil dihapus permanen.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting Pranota BPJS: '.$e->getMessage());

            return back()->with('error', 'Terjadi kesalahan: '.$e->getMessage());
        }
    }

    /**
     * Parse angka format Indonesia ke float.
     * Contoh: "5.729.880"  → 5729880.0
     *         "5.200.000,50" → 5200000.5
     *         5200000        → 5200000.0  (sudah number)
     */
    private function detailSnapshot(array $detail): ?array
    {
        $employee = $detail['snapshot_karyawan'];
        $employee['id'] = (int) $detail['karyawan_id'];
        $employee['tipe_karyawan'] = $detail['tipe_karyawan'] ?? Karyawan::class;
        $employee['unique_id'] = class_basename($employee['tipe_karyawan']).'_'.$employee['id'];
        $employee['tipe_label'] = $employee['tipe_karyawan'] === KaryawanTidakTetap::class ? 'Tidak Tetap' : 'Tetap';
        $kes = $this->parseIndonesianNumber($detail['bpjs_kesehatan'] ?? 0);
        $biaya = ! empty($employee['is_special_case']) ? $kes : 0;

        return [
            'version' => 1,
            'karyawan' => $employee,
            'input' => array_diff_key($detail, array_flip(['snapshot_karyawan', 'ringkasan_bpjs'])),
            'ringkasan' => array_map(fn ($amount) => (float) $amount, $detail['ringkasan_bpjs'] ?? []),
            'kis_biaya' => $biaya,
            'kis_tunjangan' => $kes - $biaya,
        ];
    }

    private function manualAllowances(array $detail): ?array
    {
        $values = [];
        foreach (['ppu', 'bpu', 'jkn', 'kary_jht', 'kary_jkn', 'pt', 'non_kary'] as $key) {
            $field = 'allowance_'.$key;
            if (isset($detail[$field]) && $detail[$field] !== '') {
                $values[$key] = (float) $detail[$field];
            }
        }

        return $values ?: null;
    }

    private function componentBreakdown(array $detail): ?array
    {
        // The edit form contains legacy aggregate columns. Reuse the saved breakdown
        // only while those totals still match, rather than assigning BPU amounts to PPU.
        if (($detail['tipe_jkn'] ?? null) === 'manual') {
            $snapshot = json_decode($detail['rincian_bpjs'] ?? 'null', true);
            if (! is_array($snapshot)) {
                return null;
            }
            $groups = [
                'jht_biaya' => ['jht_biaya', 'noncrew_jht_biaya'],
                'jht_hutang' => ['jht_hutang', 'jkk_hutang', 'noncrew_jht_hutang'],
                'jkk_tunjangan' => ['jkk_tunjangan', 'bpu_jkk_tunjangan', 'noncrew_jkk_tunjangan'],
                'jkm_tunjangan' => ['jkm_tunjangan', 'bpu_jkm', 'noncrew_jkm_tunjangan'],
                'jp_biaya' => ['jp_biaya'], 'jp_hutang' => ['jp_hutang'],
            ];
            foreach ($groups as $aggregate => $fields) {
                $sum = collect($fields)->sum(fn ($field) => $this->parseIndonesianNumber($snapshot[$field] ?? 0));
                if (abs($sum - $this->parseIndonesianNumber($detail[$aggregate] ?? 0)) > 0.005) {
                    return null;
                }
            }

            return $snapshot;
        }
        $components = [];
        foreach (['jht_biaya', 'jht_hutang', 'jkk_tunjangan', 'jkm_tunjangan',
            'jkk_hutang', 'bpu_jkk_tunjangan', 'bpu_jkm', 'noncrew_jht_biaya',
            'noncrew_jht_hutang', 'noncrew_jkk_tunjangan', 'noncrew_jkm_tunjangan',
            'jp_biaya', 'jp_hutang'] as $field) {
            $components[$field] = $this->parseIndonesianNumber($detail[$field] ?? 0);
        }

        return $components;
    }

    private function decodeDetails(Request $request): void
    {
        $request->validate(['snapshot_rumus_json' => ['required', 'string', 'json']]);
        $formulas = json_decode($request->input('snapshot_rumus_json'), true);
        if (! is_array($formulas) || ! array_is_list($formulas)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'snapshot_rumus_json' => 'Snapshot rumus BPJS tidak valid. Silakan muat ulang form.',
            ]);
        }
        if (! $request->has('details_json')) {
            return;
        }
        $request->validate(['details_json' => ['required', 'string', 'json']]);
        $details = json_decode($request->input('details_json'), true);
        if (! is_array($details) || ! array_is_list($details)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'details_json' => 'Rincian BPJS tidak valid. Silakan muat ulang dan coba kembali.',
            ]);
        }
        $request->merge(['details' => $details]);
    }

    private function parseIndonesianNumber($value): float
    {
        if (is_numeric($value)) {
            return floatval($value);
        }
        // Hapus titik pemisah ribuan, ganti koma desimal → titik
        $cleaned = str_replace('.', '', (string) $value);
        $cleaned = str_replace(',', '.', $cleaned);

        return floatval($cleaned) ?: 0.0;
    }

    private function generateNomorPranota(): string
    {
        $prefix = 'PBPJS'.date('ym');

        // Ambil nomor terakhir berdasarkan prefix bulan ini
        $lastPranota = PranotaBpjsHeader::withTrashed()
            ->where('nomor_pranota', 'like', $prefix.'%')
            ->orderBy('nomor_pranota', 'desc')
            ->first();

        $lastNumber = $lastPranota
            ? (int) substr($lastPranota->nomor_pranota, -4)
            : 0;

        // Loop sampai ketemu nomor yang benar-benar belum ada
        do {
            $lastNumber++;
            $candidate = $prefix.str_pad($lastNumber, 4, '0', STR_PAD_LEFT);
        } while (PranotaBpjsHeader::withTrashed()->where('nomor_pranota', $candidate)->exists());

        return $candidate;
    }
}

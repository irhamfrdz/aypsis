<?php

namespace App\Http\Controllers;

use App\Exports\GajiSupirBatamFilteredExport;
use App\Exports\GajiSupirBatamSlipExport;
use App\Models\GajiSupirBatam;
use App\Models\Karyawan;
use App\Models\PricelistUangJalanBatam;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class GajiSupirBatamController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search') ?? '';
        $bulan = $request->input('bulan') ?? '';
        $tahun = $request->input('tahun') ?? '';
        $karyawanId = $request->input('karyawan_id') ?? '';
        $statusPembayaran = $request->input('status_pembayaran') ?? '';
        $startDate = $request->input('start_date') ?? '';
        $endDate = $request->input('end_date') ?? '';

        $query = $this->filteredSalaryQuery($request)->with('karyawan');

        $query->orderBy('tanggal_mulai', 'desc')->orderBy('id', 'desc');
        $requestedPerPage = (string) $request->input('per_page', '15');
        $perPage = in_array($requestedPerPage, ['15', '30', '50', 'all'], true)
            ? $requestedPerPage
            : '15';
        $gajiList = $perPage === 'all'
            ? $query->get()
            : $query->paginate((int) $perPage)->withQueryString();

        // Get list of Batam supir for filter dropdown
        $supirList = Karyawan::where('cabang', 'BATAM')
            ->where(function ($q) {
                $q->where('pekerjaan', 'like', 'SUPIR%')
                    ->orWhere('pekerjaan', 'like', '%DRIVER%');
            })
            ->orderBy('nama_lengkap')
            ->get();

        return view('gaji-supir-batam.index', compact('gajiList', 'supirList', 'search', 'bulan', 'tahun', 'karyawanId', 'statusPembayaran', 'startDate', 'endDate'));
    }

    private function filteredSalaryQuery(Request $request): Builder
    {
        $search = $request->input('search') ?? '';
        $bulan = $request->input('bulan') ?? '';
        $tahun = $request->input('tahun') ?? '';
        $karyawanId = $request->input('karyawan_id') ?? '';
        $statusPembayaran = $request->input('status_pembayaran') ?? '';
        $startDate = $request->input('start_date') ?? '';
        $endDate = $request->input('end_date') ?? '';

        $query = GajiSupirBatam::query();

        if ($search) {
            $query->whereHas('karyawan', function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('plat', 'like', "%{$search}%");
            });
        }

        if ($bulan !== '') {
            $query->where('periode_bulan', $bulan);
        }

        if ($tahun !== '') {
            $query->where('periode_tahun', $tahun);
        }

        if ($karyawanId !== '') {
            $query->where('karyawan_id', $karyawanId);
        }

        if ($statusPembayaran !== '') {
            $query->where('status_pembayaran', $statusPembayaran);
        }

        if ($startDate !== '') {
            $query->whereDate('tanggal_selesai', '>=', $startDate);
        }

        if ($endDate !== '') {
            $query->whereDate('tanggal_mulai', '<=', $endDate);
        }

        return $query;
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $supirList = Karyawan::where('cabang', 'BATAM')
            ->where(function ($q) {
                $q->where('pekerjaan', 'like', 'SUPIR%')
                    ->orWhere('pekerjaan', 'like', '%DRIVER%');
            })
            ->orderBy('nama_lengkap')
            ->get();

        return view('gaji-supir-batam.create', compact('supirList'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'karyawan_id' => 'required|exists:karyawans,id',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'gaji_pokok' => 'required|numeric|min:0',
            'uang_malam_libur' => 'nullable|numeric|min:0',
            'biaya_bensin' => 'nullable|numeric|min:0',
            'status_pembayaran' => 'required|in:PENDING,CANCELLED',
            'tanggal_dibayar' => 'nullable|date',
            'keterangan' => 'nullable|string',
            'is_potongan_5_persen' => 'nullable|boolean',
        ]);

        // Overlap validation
        $overlap = GajiSupirBatam::where('karyawan_id', $validated['karyawan_id'])
            ->where(function ($q) use ($validated) {
                $q->where(function ($q1) use ($validated) {
                    $q1->whereDate('tanggal_mulai', '<=', $validated['tanggal_selesai'])
                        ->whereDate('tanggal_selesai', '>=', $validated['tanggal_mulai']);
                });
            })
            ->exists();

        if ($overlap) {
            return back()->withInput()->with('error', 'Gaji supir untuk tanggal periode tersebut sudah tumpang tindih dengan data yang ada!');
        }

        $data = $validated;
        $data['uang_malam_libur'] = $validated['uang_malam_libur'] ?? 0;
        $data['biaya_bensin'] = $validated['biaya_bensin'] ?? 0;

        // Derive month and year from tanggal_mulai for fallback fields
        $startDateObj = \Carbon\Carbon::parse($validated['tanggal_mulai']);
        $data['periode_bulan'] = (int) $startDateObj->format('n');
        $data['periode_tahun'] = (int) $startDateObj->format('Y');
        $data['periode_minggu'] = 1;

        $data['is_potongan_5_persen'] = $request->has('is_potongan_5_persen') && $request->is_potongan_5_persen;
        $subtotal = $data['gaji_pokok'] + $data['uang_malam_libur'] - $data['biaya_bensin'];

        if ($data['is_potongan_5_persen']) {
            $data['nominal_potongan_5_persen'] = $subtotal * 0.05;
        } else {
            $data['nominal_potongan_5_persen'] = 0;
        }

        $data['total_gaji'] = $subtotal - $data['nominal_potongan_5_persen'];

        if ($data['status_pembayaran'] === 'PAID' && empty($data['tanggal_dibayar'])) {
            $data['tanggal_dibayar'] = now()->format('Y-m-d');
        }

        GajiSupirBatam::create($data);

        return redirect()->route('gaji-supir-batam.index')
            ->with('success', 'Gaji supir berhasil ditambahkan!');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $gaji = GajiSupirBatam::with('karyawan')->findOrFail($id);

        $karyawan = $gaji->karyawan;
        $supirNames = array_unique(array_filter([
            $karyawan->nama_panggilan,
            $karyawan->nama_lengkap,
        ]));

        $startDate = $gaji->tanggal_mulai;
        $endDate = $gaji->tanggal_selesai;

        if (! $startDate || ! $endDate) {
            $bulan = (int) $gaji->periode_bulan;
            $tahun = (int) $gaji->periode_tahun;
            $periodeMinggu = (int) ($gaji->periode_minggu ?? 1);

            if ($periodeMinggu == 1) {
                $startDate = \Carbon\Carbon::create($tahun, $bulan, 1)->startOfDay();
                $endDate = \Carbon\Carbon::create($tahun, $bulan, 15)->endOfDay();
            } else {
                $startDate = \Carbon\Carbon::create($tahun, $bulan, 16)->startOfDay();
                $endDate = \Carbon\Carbon::create($tahun, $bulan, 1)->endOfMonth()->endOfDay();
            }
        } else {
            $startDate = \Carbon\Carbon::parse($startDate)->startOfDay();
            $endDate = \Carbon\Carbon::parse($endDate)->endOfDay();
        }

        $regularSJs = \App\Models\SuratJalanBatam::whereIn('supir', $supirNames)
            ->whereBetween('tanggal_surat_jalan', [$startDate, $endDate])
            ->get();

        $bongkaranSJs = \App\Models\SuratJalanBongkaranBatam::whereIn('supir', $supirNames)
            ->whereBetween('tanggal_surat_jalan', [$startDate, $endDate])
            ->get();

        $tarikKosongSJs = \App\Models\SuratJalanTarikKosongBatam::whereIn('supir', $supirNames)
            ->whereBetween('tanggal_surat_jalan', [$startDate, $endDate])
            ->get();
        $tarikKosongRings = $tarikKosongSJs->isNotEmpty() ? $this->tarikKosongRingLookup() : [];

        $obList = \App\Models\TagihanOb::whereIn('nama_supir', $supirNames)
            ->where('kegiatan', '!=', 'ANTAR GUDANG')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $obAntarGudangList = \App\Models\TagihanOb::whereIn('nama_supir', $supirNames)
            ->where('kegiatan', 'ANTAR GUDANG')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $langsirBatamList = \App\Models\LangsirBatam::whereIn('supir', $supirNames)
            ->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
            ->get();

        $waybills = [];
        foreach ($regularSJs as $sj) {
            $waybills[] = [
                'type' => 'Regular',
                'no_surat_jalan' => $sj->no_surat_jalan,
                'no_kontainer' => $sj->no_kontainer ?? '-',
                'tujuan' => $sj->tujuanPengirimanRelation->ke ?? $sj->tujuan_pengiriman ?? '-',
                'ring' => $sj->ring ?? '-',
                'tanggal' => $sj->tanggal_surat_jalan->format('d/m/Y'),
                'rit' => is_numeric($sj->uang_jalan) ? (float) $sj->uang_jalan : 0,
            ];
        }
        foreach ($bongkaranSJs as $sj) {
            $waybills[] = [
                'type' => 'Bongkaran',
                'no_surat_jalan' => $sj->nomor_surat_jalan,
                'no_kontainer' => $sj->no_kontainer ?? '-',
                'shipper' => $sj->pengirim ?: '-',
                'nama_barang' => $sj->jenis_barang ?: '-',
                'tujuan' => $sj->tujuan_pengambilan ?: ($sj->tujuan_alamat ?: '-'),
                'ring' => $sj->ring ?? '-',
                'tanggal' => $sj->tanggal_surat_jalan->format('d/m/Y'),
                'rit' => is_numeric($sj->uang_jalan_nominal) ? (float) $sj->uang_jalan_nominal : 0,
            ];
        }
        foreach ($tarikKosongSJs as $sj) {
            $waybills[] = [
                'type' => 'Tarik Kosong',
                'no_surat_jalan' => $sj->no_surat_jalan,
                'no_kontainer' => $sj->no_kontainer ?? '-',
                'tujuan' => $sj->tujuan_pengambilan ?: ($sj->tujuan_alamat ?: '-'),
                'ring' => $this->ringForTarikKosong($sj->tujuan_pengambilan, $tarikKosongRings),
                'tanggal' => $sj->tanggal_surat_jalan->format('d/m/Y'),
                'rit' => is_numeric($sj->uang_jalan) ? (float) $sj->uang_jalan : 0,
            ];
        }
        foreach ($obList as $ob) {
            $waybills[] = [
                'type' => 'OB',
                'no_surat_jalan' => $ob->kapal ? 'Kapal: '.$ob->kapal : '-',
                'no_kontainer' => $ob->nomor_kontainer ?? '-',
                'tujuan' => '-',
                'ring' => '-',
                'tanggal' => $ob->created_at->format('d/m/Y'),
                'rit' => is_numeric($ob->biaya) ? (float) $ob->biaya : 0,
            ];
        }
        foreach ($obAntarGudangList as $ob) {
            $waybills[] = [
                'type' => 'OB Antar Gudang',
                'no_surat_jalan' => '-',
                'no_kontainer' => $ob->nomor_kontainer ?? '-',
                'tujuan' => '-',
                'ring' => '-',
                'tanggal' => $ob->created_at->format('d/m/Y'),
                'rit' => is_numeric($ob->biaya) ? (float) $ob->biaya : 0,
            ];
        }
        foreach ($langsirBatamList as $langsir) {
            $waybills[] = [
                'type' => 'Langsir Batam',
                'no_surat_jalan' => $langsir->no_transaksi,
                'no_kontainer' => $langsir->no_kontainer ?? '-',
                'tujuan' => $langsir->ke ?? '-',
                'ring' => '-',
                'tanggal' => $langsir->tanggal->format('d/m/Y'),
                'rit' => is_numeric($langsir->biaya) ? (float) $langsir->biaya : 0,
            ];
        }

        return view('gaji-supir-batam.show', array_merge(compact('gaji', 'waybills'), $this->salaryDeductionsData($gaji)));
    }

    public function print($id)
    {
        $data = $this->salarySlipData($id);

        return view('gaji-supir-batam.print', array_merge($data, $this->salaryDeductionsData($data['gaji'])));
    }

    private function salaryDeductionsData(GajiSupirBatam $gaji): array
    {
        $item = $gaji->pranotaItem;
        $bpjs = $item
            ? ['amount' => $item->bpjs, 'number' => $item->bpjs_nomor_pranota, 'saved' => true]
            : array_merge(
                app(\App\Services\SupirBatamBpjsService::class)->forSalary($gaji),
                ['saved' => false]
            );

        $pph = (float) ($item?->pph ?? 0);
        // Stored salary is before BPJS/PPh; pranota applies these deductions once.
        $gajiBersih = (round((float) $gaji->total_gaji * 100)
            - round((float) ($bpjs['amount'] ?? 0) * 100) - round($pph * 100)) / 100;

        return compact('bpjs', 'pph', 'gajiBersih');
    }

    public function export($id)
    {
        $data = $this->salarySlipData($id);

        return Excel::download(
            new GajiSupirBatamSlipExport($data['gaji'], $data['waybills'], $data['bensinList']),
            'gaji-supir-batam-'.$data['gaji']->id.'.xlsx'
        );
    }

    public function exportFiltered(Request $request)
    {
        $ids = $this->filteredSalaryQuery($request)
            ->orderBy('tanggal_mulai', 'desc')
            ->orderBy('id', 'desc')
            ->pluck('id');

        if ($ids->isEmpty()) {
            return back()->with('error', 'Tidak ada data gaji supir sesuai filter untuk diunduh.');
        }

        $slips = [];
        foreach ($ids as $id) {
            $data = $this->salarySlipData($id);
            $slips[] = new GajiSupirBatamSlipExport($data['gaji'], $data['waybills'], $data['bensinList']);
        }

        return Excel::download(
            new GajiSupirBatamFilteredExport($slips),
            'gaji-supir-batam-filtered-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    private function salarySlipData($id): array
    {
        $gaji = GajiSupirBatam::with('karyawan')->findOrFail($id);

        $karyawan = $gaji->karyawan;
        $supirNames = array_unique(array_filter([
            $karyawan->nama_panggilan,
            $karyawan->nama_lengkap,
        ]));

        $startDate = $gaji->tanggal_mulai;
        $endDate = $gaji->tanggal_selesai;

        if (! $startDate || ! $endDate) {
            $bulan = (int) $gaji->periode_bulan;
            $tahun = (int) $gaji->periode_tahun;
            $periodeMinggu = (int) ($gaji->periode_minggu ?? 1);

            if ($periodeMinggu == 1) {
                $startDate = \Carbon\Carbon::create($tahun, $bulan, 1)->startOfDay();
                $endDate = \Carbon\Carbon::create($tahun, $bulan, 15)->endOfDay();
            } else {
                $startDate = \Carbon\Carbon::create($tahun, $bulan, 16)->startOfDay();
                $endDate = \Carbon\Carbon::create($tahun, $bulan, 1)->endOfMonth()->endOfDay();
            }
        } else {
            $startDate = \Carbon\Carbon::parse($startDate)->startOfDay();
            $endDate = \Carbon\Carbon::parse($endDate)->endOfDay();
        }

        $regularSJs = \App\Models\SuratJalanBatam::whereIn('supir', $supirNames)
            ->whereBetween('tanggal_surat_jalan', [$startDate, $endDate])
            ->get();

        $bongkaranSJs = \App\Models\SuratJalanBongkaranBatam::with('manifest')->whereIn('supir', $supirNames)
            ->whereBetween('tanggal_surat_jalan', [$startDate, $endDate])
            ->get();

        $tarikKosongSJs = \App\Models\SuratJalanTarikKosongBatam::whereIn('supir', $supirNames)
            ->whereBetween('tanggal_surat_jalan', [$startDate, $endDate])
            ->get();
        $tarikKosongRings = $tarikKosongSJs->isNotEmpty() ? $this->tarikKosongRingLookup() : [];

        $obList = \App\Models\TagihanOb::whereIn('nama_supir', $supirNames)
            ->where('kegiatan', '!=', 'ANTAR GUDANG')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $obAntarGudangList = \App\Models\TagihanOb::whereIn('nama_supir', $supirNames)
            ->where('kegiatan', 'ANTAR GUDANG')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $langsirBatamList = \App\Models\LangsirBatam::whereIn('supir', $supirNames)
            ->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
            ->get();

        $waybills = [];
        foreach ($regularSJs as $sj) {
            $waybills[] = [
                'type' => 'Regular',
                'no_surat_jalan' => $sj->no_surat_jalan,
                'no_kontainer' => $sj->no_kontainer ?? '-',
                'dari' => '-',
                'ke' => $sj->tujuanPengirimanRelation->ke ?? $sj->tujuan_pengiriman ?? '-',
                'tujuan' => $sj->tujuanPengirimanRelation->ke ?? $sj->tujuan_pengiriman ?? '-',
                'ring' => $sj->ring ?? '-',
                'tanggal' => $sj->tanggal_surat_jalan->format('d/m/Y'),
                'rit' => is_numeric($sj->uang_jalan) ? (float) $sj->uang_jalan : 0,
            ];
        }
        foreach ($bongkaranSJs as $sj) {
            $waybills[] = [
                'type' => 'Bongkaran',
                'no_surat_jalan' => $sj->nomor_surat_jalan,
                'no_kontainer' => $sj->no_kontainer ?? '-',
                'size' => $sj->size ?: ($sj->manifest?->size_kontainer ?: '-'),
                'dari' => 'Pelabuhan',
                'ke' => $sj->ring ?: '-',
                'shipper' => $sj->pengirim ?: '-',
                'nama_barang' => $sj->jenis_barang ?: '-',
                'voyage' => $sj->manifest?->no_voyage ?: ($sj->no_voyage ?: '-'),
                'tanggal_berangkat' => $sj->manifest?->tanggal_berangkat?->format('d/m/Y') ?? '-',
                'tujuan' => $sj->tujuan_pengambilan ?: ($sj->tujuan_alamat ?: '-'),
                'ring' => $sj->ring ?? '-',
                'tanggal' => $sj->tanggal_surat_jalan->format('d/m/Y'),
                'rit' => is_numeric($sj->uang_jalan_nominal) ? (float) $sj->uang_jalan_nominal : 0,
            ];
        }
        foreach ($tarikKosongSJs as $sj) {
            $waybills[] = [
                'type' => 'Tarik Kosong',
                'no_surat_jalan' => $sj->no_surat_jalan,
                'no_kontainer' => $sj->no_kontainer ?? '-',
                'size' => $sj->size ?: '-',
                'dari' => 'Gudang Customer Batam',
                'ke' => $this->ringForTarikKosong($sj->tujuan_pengambilan, $tarikKosongRings),
                'tujuan' => $sj->tujuan_pengambilan ?: ($sj->tujuan_alamat ?: '-'),
                'ring' => $this->ringForTarikKosong($sj->tujuan_pengambilan, $tarikKosongRings),
                'tanggal' => $sj->tanggal_surat_jalan->format('d/m/Y'),
                'rit' => is_numeric($sj->uang_jalan) ? (float) $sj->uang_jalan : 0,
            ];
        }
        foreach ($obList as $ob) {
            $waybills[] = [
                'type' => 'OB',
                'no_surat_jalan' => $ob->kapal ? 'Kapal: '.$ob->kapal : '-',
                'no_kontainer' => $ob->nomor_kontainer ?? '-',
                'dari' => '-',
                'ke' => '-',
                'tujuan' => '-',
                'ring' => '-',
                'tanggal' => $ob->created_at->format('d/m/Y'),
                'rit' => is_numeric($ob->biaya) ? (float) $ob->biaya : 0,
            ];
        }
        foreach ($obAntarGudangList as $ob) {
            $waybills[] = [
                'type' => 'OB Antar Gudang',
                'no_surat_jalan' => '-',
                'no_kontainer' => $ob->nomor_kontainer ?? '-',
                'dari' => '-',
                'ke' => '-',
                'tujuan' => '-',
                'ring' => '-',
                'tanggal' => $ob->created_at->format('d/m/Y'),
                'rit' => is_numeric($ob->biaya) ? (float) $ob->biaya : 0,
            ];
        }
        foreach ($langsirBatamList as $langsir) {
            $waybills[] = [
                'type' => 'Langsir Batam',
                'no_surat_jalan' => $langsir->no_transaksi,
                'no_kontainer' => $langsir->no_kontainer ?? '-',
                'size' => $langsir->size ?: '-',
                'dari' => $langsir->dari ?: '-',
                'ke' => $langsir->ke ?: '-',
                'tujuan' => $langsir->ke ?? '-',
                'ring' => '-',
                'tanggal' => $langsir->tanggal->format('d/m/Y'),
                'rit' => is_numeric($langsir->biaya) ? (float) $langsir->biaya : 0,
            ];
        }

        $bensinList = \App\Models\BiayaBensin::where('karyawan_id', $karyawan->id)
            ->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderBy('tanggal')
            ->get();

        return compact('gaji', 'waybills', 'bensinList');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $gaji = GajiSupirBatam::findOrFail($id);
        $supirList = Karyawan::where('cabang', 'BATAM')
            ->where(function ($q) {
                $q->where('pekerjaan', 'like', 'SUPIR%')
                    ->orWhere('pekerjaan', 'like', '%DRIVER%');
            })
            ->orderBy('nama_lengkap')
            ->get();

        return view('gaji-supir-batam.edit', compact('gaji', 'supirList'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $gaji = GajiSupirBatam::findOrFail($id);
        if ($gaji->status_pembayaran === 'PAID' || $gaji->pranotaItem()->exists()) {
            return back()->with('error', 'Gaji yang sudah masuk pranota tidak dapat diubah. Hapus pranotanya terlebih dahulu.');
        }

        $validated = $request->validate([
            'karyawan_id' => 'required|exists:karyawans,id',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'gaji_pokok' => 'required|numeric|min:0',
            'uang_malam_libur' => 'nullable|numeric|min:0',
            'biaya_bensin' => 'nullable|numeric|min:0',
            'status_pembayaran' => 'required|in:PENDING,CANCELLED',
            'tanggal_dibayar' => 'nullable|date',
            'keterangan' => 'nullable|string',
            'is_potongan_5_persen' => 'nullable|boolean',
        ]);

        // Overlap validation excluding self
        $overlap = GajiSupirBatam::where('karyawan_id', $validated['karyawan_id'])
            ->where('id', '!=', $id)
            ->where(function ($q) use ($validated) {
                $q->where(function ($q1) use ($validated) {
                    $q1->whereDate('tanggal_mulai', '<=', $validated['tanggal_selesai'])
                        ->whereDate('tanggal_selesai', '>=', $validated['tanggal_mulai']);
                });
            })
            ->exists();

        if ($overlap) {
            return back()->withInput()->with('error', 'Gaji supir untuk tanggal periode tersebut sudah tumpang tindih dengan data yang ada!');
        }

        $data = $validated;
        $data['uang_malam_libur'] = $validated['uang_malam_libur'] ?? 0;
        $data['biaya_bensin'] = $validated['biaya_bensin'] ?? 0;

        $startDateObj = \Carbon\Carbon::parse($validated['tanggal_mulai']);
        $data['periode_bulan'] = (int) $startDateObj->format('n');
        $data['periode_tahun'] = (int) $startDateObj->format('Y');

        $data['is_potongan_5_persen'] = $request->has('is_potongan_5_persen') && $request->is_potongan_5_persen;
        $subtotal = $data['gaji_pokok'] + $data['uang_malam_libur'] - $data['biaya_bensin'];

        if ($data['is_potongan_5_persen']) {
            $data['nominal_potongan_5_persen'] = $subtotal * 0.05;
        } else {
            $data['nominal_potongan_5_persen'] = 0;
        }

        $data['total_gaji'] = $subtotal - $data['nominal_potongan_5_persen'];

        if ($data['status_pembayaran'] === 'PAID' && empty($data['tanggal_dibayar'])) {
            $data['tanggal_dibayar'] = now()->format('Y-m-d');
        }

        if ($data['status_pembayaran'] !== 'PAID') {
            $data['tanggal_dibayar'] = null;
        }

        $gaji->update($data);

        return redirect()->route('gaji-supir-batam.index')
            ->with('success', 'Gaji supir berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $gaji = GajiSupirBatam::findOrFail($id);
        if ($gaji->status_pembayaran === 'PAID' || $gaji->pranotaItem()->exists()) {
            return back()->with('error', 'Gaji yang sudah masuk pranota tidak dapat dihapus. Hapus pranotanya terlebih dahulu.');
        }
        $gaji->delete();

        return redirect()->route('gaji-supir-batam.index')
            ->with('success', 'Gaji supir berhasil dihapus!');
    }

    /**
     * Mark salary as paid.
     */
    public function updateBpjs(Request $request, $id)
    {
        $data = $request->validate(['bpjs_override' => 'nullable|numeric|min:0|max:9999999999999.99|decimal:0,2']);
        \Illuminate\Support\Facades\DB::transaction(function () use ($id, $data) {
            $gaji = GajiSupirBatam::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($gaji->status_pembayaran !== 'PENDING' || $gaji->pranotaItem()->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['bpjs_override' => 'Potongan hanya dapat diubah sebelum masuk pranota dan sebelum dibayar.']);
            }
            $gaji->update(['bpjs_override' => $data['bpjs_override'] ?? null]);
        });
        return back()->with('success', 'Potongan BPJS diperbarui.');
    }

    public function bayar(Request $request, $id)
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
            $gaji = GajiSupirBatam::findOrFail($id);
            Karyawan::whereKey($gaji->karyawan_id)->lockForUpdate()->firstOrFail();
            $gaji = GajiSupirBatam::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($gaji->status_pembayaran !== 'PENDING') {
                throw \Illuminate\Validation\ValidationException::withMessages(['bpjs' => 'Gaji ini sudah dibayar atau dibatalkan.']);
            }
            $service = app(\App\Services\SupirBatamBpjsService::class);
            $current = $service->forSalary($gaji, true);
            $item = $gaji->pranotaItem;
            if ($item && (float) $item->bpjs > 0 && $current['blocked']) {
                throw \Illuminate\Validation\ValidationException::withMessages(['bpjs' => 'BPJS periode ini sudah dialokasikan/dibayar pada gaji lain. Buat ulang pranota dengan BPJS Rp0 sebelum membayar.']);
            }
            $gaji->update([
                'bpjs_paid' => $item ? (float) $item->bpjs : $current['amount'],
                'status_pembayaran' => 'PAID',
                'tanggal_dibayar' => now()->toDateString(),
            ]);
        });

        return redirect()->route('gaji-supir-batam.index')
            ->with('success', 'Gaji supir berhasil dibayar!');
    }

    /**
     * AJAX endpoint to calculate waybill earnings using custom date range.
     */
    public function calculate(Request $request)
    {
        $validated = $request->validate([
            'karyawan_id' => 'required|exists:karyawans,id',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
        ]);

        $karyawan = Karyawan::findOrFail($validated['karyawan_id']);
        $namaPanggilan = $karyawan->nama_panggilan;

        $startDate = \Carbon\Carbon::parse($validated['tanggal_mulai'])->startOfDay();
        $endDate = \Carbon\Carbon::parse($validated['tanggal_selesai'])->endOfDay();

        $supirNames = array_unique(array_filter([
            $karyawan->nama_panggilan,
            $karyawan->nama_lengkap,
        ]));

        // Search in SuratJalanBatam, SuratJalanBongkaranBatam, and SuratJalanTarikKosongBatam
        $regularSJs = \App\Models\SuratJalanBatam::whereIn('supir', $supirNames)
            ->whereBetween('tanggal_surat_jalan', [$startDate, $endDate])
            ->get();

        $bongkaranSJs = \App\Models\SuratJalanBongkaranBatam::whereIn('supir', $supirNames)
            ->whereBetween('tanggal_surat_jalan', [$startDate, $endDate])
            ->get();

        $tarikKosongSJs = \App\Models\SuratJalanTarikKosongBatam::whereIn('supir', $supirNames)
            ->whereBetween('tanggal_surat_jalan', [$startDate, $endDate])
            ->get();
        $tarikKosongRings = $tarikKosongSJs->isNotEmpty() ? $this->tarikKosongRingLookup() : [];

        $obList = \App\Models\TagihanOb::whereIn('nama_supir', $supirNames)
            ->where('kegiatan', '!=', 'ANTAR GUDANG')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $obAntarGudangList = \App\Models\TagihanOb::whereIn('nama_supir', $supirNames)
            ->where('kegiatan', 'ANTAR GUDANG')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $langsirBatamList = \App\Models\LangsirBatam::whereIn('supir', $supirNames)
            ->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
            ->get();

        $totalRit = 0;
        $waybills = [];

        foreach ($regularSJs as $sj) {
            $ritVal = is_numeric($sj->uang_jalan) ? (float) $sj->uang_jalan : 0;
            $totalRit += $ritVal;
            $waybills[] = [
                'id' => $sj->id,
                'type' => 'Regular',
                'no_surat_jalan' => $sj->no_surat_jalan,
                'no_kontainer' => $sj->no_kontainer ?? '-',
                'tujuan' => $sj->tujuanPengirimanRelation->ke ?? $sj->tujuan_pengiriman ?? '-',
                'ring' => $sj->ring ?? '-',
                'tanggal' => $sj->tanggal_surat_jalan->format('d/m/Y'),
                'rit' => $ritVal,
            ];
        }

        foreach ($bongkaranSJs as $sj) {
            $ritVal = is_numeric($sj->uang_jalan_nominal) ? (float) $sj->uang_jalan_nominal : 0;
            $totalRit += $ritVal;
            $waybills[] = [
                'id' => $sj->id,
                'type' => 'Bongkaran',
                'no_surat_jalan' => $sj->nomor_surat_jalan,
                'no_kontainer' => $sj->no_kontainer ?? '-',
                'tujuan' => $sj->tujuan_pengambilan ?: ($sj->tujuan_alamat ?: '-'),
                'ring' => $sj->ring ?? '-',
                'tanggal' => $sj->tanggal_surat_jalan->format('d/m/Y'),
                'rit' => $ritVal,
            ];
        }

        foreach ($tarikKosongSJs as $sj) {
            $ritVal = is_numeric($sj->uang_jalan) ? (float) $sj->uang_jalan : 0;
            $totalRit += $ritVal;
            $waybills[] = [
                'id' => $sj->id,
                'type' => 'Tarik Kosong',
                'no_surat_jalan' => $sj->no_surat_jalan,
                'no_kontainer' => $sj->no_kontainer ?? '-',
                'tujuan' => $sj->tujuan_pengambilan ?: ($sj->tujuan_alamat ?: '-'),
                'ring' => $this->ringForTarikKosong($sj->tujuan_pengambilan, $tarikKosongRings),
                'tanggal' => $sj->tanggal_surat_jalan->format('d/m/Y'),
                'rit' => $ritVal,
            ];
        }

        foreach ($obList as $ob) {
            $ritVal = is_numeric($ob->biaya) ? (float) $ob->biaya : 0;
            $totalRit += $ritVal;
            $waybills[] = [
                'id' => $ob->id,
                'type' => 'OB',
                'no_surat_jalan' => $ob->kapal ? 'Kapal: '.$ob->kapal : '-',
                'no_kontainer' => $ob->nomor_kontainer ?? '-',
                'tujuan' => '-',
                'ring' => '-',
                'tanggal' => $ob->created_at->format('d/m/Y'),
                'rit' => $ritVal,
            ];
        }

        foreach ($obAntarGudangList as $ob) {
            $ritVal = is_numeric($ob->biaya) ? (float) $ob->biaya : 0;
            $totalRit += $ritVal;
            $waybills[] = [
                'id' => $ob->id,
                'type' => 'OB Antar Gudang',
                'no_surat_jalan' => '-',
                'no_kontainer' => $ob->nomor_kontainer ?? '-',
                'tujuan' => '-',
                'ring' => '-',
                'tanggal' => $ob->created_at->format('d/m/Y'),
                'rit' => $ritVal,
            ];
        }

        foreach ($langsirBatamList as $langsir) {
            $ritVal = is_numeric($langsir->biaya) ? (float) $langsir->biaya : 0;
            $totalRit += $ritVal;
            $waybills[] = [
                'id' => $langsir->id,
                'type' => 'Langsir Batam',
                'no_surat_jalan' => $langsir->no_transaksi,
                'no_kontainer' => $langsir->no_kontainer ?? '-',
                'tujuan' => $langsir->ke ?? '-',
                'ring' => '-',
                'tanggal' => $langsir->tanggal->format('d/m/Y'),
                'rit' => $ritVal,
            ];
        }

        // Query biaya bensin for this driver in the period
        $bensinList = \App\Models\BiayaBensin::where('karyawan_id', $karyawan->id)
            ->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderBy('tanggal')
            ->get();

        $totalBiayaBensin = 0;
        $bensinItems = [];
        foreach ($bensinList as $b) {
            $biaya = is_numeric($b->biaya) ? (float) $b->biaya : 0;
            $biayaSupir = (float) $b->liter * 13800;
            $totalBiayaBensin += $biayaSupir;
            $bensinItems[] = [
                'id' => $b->id,
                'tanggal' => \Carbon\Carbon::parse($b->tanggal)->format('d/m/Y'),
                'liter' => (float) $b->liter,
                'biaya' => $biaya,
                'biaya_supir' => $biayaSupir,
                'keterangan' => $b->keterangan ?? '-',
            ];
        }

        return response()->json([
            'gaji_pokok' => $totalRit,
            'waybills' => $waybills,
            'total_biaya_bensin' => $totalBiayaBensin,
            'bensin_items' => $bensinItems,
        ]);
    }

    private function tarikKosongRingLookup(): array
    {
        $rings = [];

        // Tarik kosong stores the pickup location, while its ring comes from the active pricelist.
        foreach (PricelistUangJalanBatam::activeBbm()->orderBy('ring')->get(['ring', 'expedisi', 'wilayah']) as $pricelist) {
            foreach (explode(',', (string) $pricelist->wilayah) as $wilayah) {
                $name = trim($wilayah);
                if ($name === '') {
                    continue;
                }

                foreach ([$name, $name.' ('.$pricelist->expedisi.')'] as $location) {
                    $key = Str::lower(trim($location));
                    if (! array_key_exists($key, $rings)) {
                        $rings[$key] = $pricelist->ring;
                    }
                }
            }
        }

        return $rings;
    }

    private function ringForTarikKosong(?string $location, array $rings): string
    {
        $key = Str::lower(trim((string) $location));

        return $rings[$key] ?? '-';
    }
}

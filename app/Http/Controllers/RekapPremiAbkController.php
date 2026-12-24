<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\MasterKapal;
use App\Models\PremiAbk;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RekapPremiAbkController extends Controller
{
    public function index()
    {
        $premis = PremiAbk::orderByDesc('tanggal')->orderByDesc('id')->paginate(20);

        return view('rekap-premi-abk.index', compact('premis'));
    }

    public function create()
    {
        $abks = Karyawan::where(fn ($query) => $query->where('divisi', 'ABK')->orWhere('pekerjaan', 'ABK'))
            ->whereNull('tanggal_berhenti')->orderBy('nama_lengkap')->get(['id', 'nik', 'nama_lengkap', 'pekerjaan']);
        $kapals = MasterKapal::aktif()->orderBy('nama_kapal')->get(['id', 'nama_kapal']);

        return view('rekap-premi-abk.create', compact('abks', 'kapals'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'karyawan_id' => ['required', Rule::exists('karyawans', 'id')->where(fn ($query) => $query
                ->whereNull('tanggal_berhenti')
                ->where(fn ($query) => $query->where('divisi', 'ABK')->orWhere('pekerjaan', 'ABK')))],
            'jumlah' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'no_kbj' => ['required', 'string', 'max:100'],
            'kapal_id' => ['required', Rule::exists('master_kapals', 'id')->where('status', 'aktif')->whereNull('deleted_at')],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'karyawan_id' => 'ABK', 'kapal_id' => 'kapal', 'no_kbj' => 'nomor KBJ', 'jumlah' => 'jumlah premi',
        ]);

        $abk = Karyawan::findOrFail($data['karyawan_id']);
        $kapal = MasterKapal::findOrFail($data['kapal_id']);
        $data['nik'] = $abk->nik;
        $data['nama_abk'] = $abk->nama_lengkap;
        $data['bagian'] = $abk->pekerjaan ?? '';
        $data['nama_kapal'] = $kapal->nama_kapal;
        $data['masa'] = Carbon::parse($data['tanggal'])->format('n');
        PremiAbk::create($data);

        return redirect()->route('rekap-premi-abk.index')->with('success', 'Data premi ABK berhasil ditambahkan.');
    }
}

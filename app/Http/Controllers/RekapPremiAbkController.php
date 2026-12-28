<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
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

        return view('rekap-premi-abk.create', compact('abks'));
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
            'nama_kapal' => ['required', 'string', 'max:255', 'regex:/\S/u'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'karyawan_id' => 'ABK', 'nama_kapal' => 'nama kapal', 'no_kbj' => 'nomor KBJ', 'jumlah' => 'jumlah premi',
        ]);

        $abk = Karyawan::findOrFail($data['karyawan_id']);
        $data['nik'] = $abk->nik;
        $data['nama_abk'] = $abk->nama_lengkap;
        $data['bagian'] = $abk->pekerjaan ?? '';
        $data['nama_kapal'] = trim($data['nama_kapal']);
        $data['masa'] = Carbon::parse($data['tanggal'])->format('n');
        PremiAbk::create($data);

        return redirect()->route('rekap-premi-abk.index')->with('success', 'Data premi ABK berhasil ditambahkan.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\PremiAbk;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $isBatch = $request->exists('premis');
        $prefix = $isBatch ? 'premis.*.' : '';
        $rules = $isBatch ? ['premis' => ['required', 'array', 'min:1', 'max:50'], 'premis.*' => ['required', 'array']] : [];
        $rules += [
            $prefix.'karyawan_id' => ['required', Rule::exists('karyawans', 'id')->where(fn ($query) => $query
                ->whereNull('tanggal_berhenti')
                ->where(fn ($query) => $query->where('divisi', 'ABK')->orWhere('pekerjaan', 'ABK')))],
            $prefix.'jumlah' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
            $prefix.'tanggal' => ['required', 'date_format:Y-m-d'],
            $prefix.'no_kbj' => ['required', 'string', 'max:100', 'regex:/\S/u'],
            $prefix.'nama_kapal' => ['required', 'string', 'max:255', 'regex:/\S/u'],
            $prefix.'keterangan' => ['nullable', 'string', 'max:2000'],
        ];
        $data = $request->validate($rules, [], [
            $prefix.'karyawan_id' => 'ABK', $prefix.'nama_kapal' => 'nama kapal',
            $prefix.'no_kbj' => 'nomor KBJ', $prefix.'jumlah' => 'jumlah premi',
            $prefix.'tanggal' => 'tanggal premi', $prefix.'keterangan' => 'keterangan',
        ]);
        $rows = $isBatch ? $data['premis'] : [$data];

        DB::transaction(function () use ($rows) {
            $abks = Karyawan::whereIn('id', array_column($rows, 'karyawan_id'))->get()->keyBy('id');
            foreach ($rows as $row) {
                $abk = $abks->get($row['karyawan_id']);
                PremiAbk::create([
                    'karyawan_id' => $abk->id,
                    'nik' => $abk->nik,
                    'nama_abk' => $abk->nama_lengkap,
                    'bagian' => $abk->pekerjaan ?? '',
                    'jumlah' => $row['jumlah'],
                    'tanggal' => $row['tanggal'],
                    'no_kbj' => trim($row['no_kbj']),
                    'nama_kapal' => trim($row['nama_kapal']),
                    'keterangan' => $row['keterangan'] ?? null,
                    'masa' => Carbon::parse($row['tanggal'])->format('n'),
                ]);
            }
        });

        return redirect()->route('rekap-premi-abk.index')
            ->with('success', count($rows).' data premi ABK berhasil ditambahkan.');
    }
}

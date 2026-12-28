<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\PerencanaanLembur;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MasterPerencanaanLemburController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('start_date'), 'after_or_equal:start_date')],
        ]);
        $plans = PerencanaanLembur::with(['karyawan:id,nik,nama_lengkap,departemen', 'creator:id,username'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nik', 'like', '%'.$search.'%')
                        ->orWhereHas('karyawan', fn ($employee) => $employee->where('nama_lengkap', 'like', '%'.$search.'%')->orWhere('nik', 'like', '%'.$search.'%'));
                });
            })
            ->when($filters['start_date'] ?? null, fn ($query, $date) => $query->whereDate('tanggal', '>=', $date))
            ->when($filters['end_date'] ?? null, fn ($query, $date) => $query->whereDate('tanggal', '<=', $date))
            ->orderByDesc('tanggal')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('master-perencanaan-lembur.index', compact('plans'));
    }

    public function create()
    {
        return $this->form(new PerencanaanLembur);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        PerencanaanLembur::create($data);

        return redirect()->route('master.perencanaan-lembur.index')->with('success', 'Perencanaan lembur berhasil ditambahkan.');
    }

    public function edit(PerencanaanLembur $perencanaanLembur)
    {
        return $this->form($perencanaanLembur);
    }

    public function update(Request $request, PerencanaanLembur $perencanaanLembur)
    {
        $perencanaanLembur->update($this->validated($request, $perencanaanLembur));

        return redirect()->route('master.perencanaan-lembur.index')->with('success', 'Perencanaan lembur berhasil diperbarui.');
    }

    public function destroy(PerencanaanLembur $perencanaanLembur)
    {
        $perencanaanLembur->delete();

        return redirect()->route('master.perencanaan-lembur.index')->with('success', 'Perencanaan lembur berhasil dihapus.');
    }

    private function form(PerencanaanLembur $plan)
    {
        $employees = Karyawan::query()->where(function ($query) use ($plan) {
            $query->whereNull('tanggal_berhenti');
            if ($plan->exists) {
                $query->orWhere('id', $plan->karyawan_id);
            }
        })->orderBy('nama_lengkap')->get(['id', 'nik', 'nama_lengkap', 'departemen']);

        return view('master-perencanaan-lembur.form', compact('plan', 'employees'));
    }

    private function validated(Request $request, ?PerencanaanLembur $plan = null): array
    {
        $data = $request->validate([
            'karyawan_id' => ['required', 'integer', Rule::exists('karyawans', 'id')->where(function ($query) use ($plan) {
                $query->where(function ($query) use ($plan) {
                    $query->whereNull('tanggal_berhenti');
                    if ($plan?->exists) {
                        $query->orWhere('id', $plan->karyawan_id);
                    }
                });
            })],
            'tanggal' => 'required|date_format:Y-m-d',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'nullable|date_format:H:i|different:jam_mulai',
            'keterangan' => 'nullable|string|max:5000',
        ]);
        $data['nik'] = Karyawan::findOrFail($data['karyawan_id'])->nik;

        return $data;
    }
}

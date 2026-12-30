<?php

namespace App\Http\Controllers;

use App\Models\ObPalkaPipa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ObPalkaPipaController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'jenis' => ['nullable', Rule::in(array_keys(ObPalkaPipa::JENIS))],
            'tanggal_dari' => ['nullable', 'date'],
            'tanggal_sampai' => ['nullable', 'date', ...($request->filled('tanggal_dari') ? ['after_or_equal:tanggal_dari'] : [])],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $query = ObPalkaPipa::query()
            ->when($filters['jenis'] ?? null, fn ($q, $jenis) => $q->where('jenis', $jenis))
            ->when($filters['tanggal_dari'] ?? null, fn ($q, $date) => $q->whereDate('tanggal', '>=', $date))
            ->when($filters['tanggal_sampai'] ?? null, fn ($q, $date) => $q->whereDate('tanggal', '<=', $date))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(function ($q) use ($search) {
                foreach (['nama_kapal', 'no_voyage', 'nama_supir', 'nomor_polisi', 'asal', 'tujuan', 'keterangan'] as $column) {
                    $q->orWhere($column, 'like', '%'.$search.'%');
                }
            }));
        $total = (clone $query)->sum('total');
        $records = $query->orderByDesc('tanggal')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('ob-palka-pipa.index', compact('records', 'total'));
    }

    public function create()
    {
        return view('ob-palka-pipa.form', ['record' => new ObPalkaPipa(['tanggal' => today(), 'jumlah' => 1])]);
    }

    public function store(Request $request)
    {
        ObPalkaPipa::create([...$this->validated($request), 'created_by' => Auth::id()]);

        return redirect()->route('ob-palka-pipa.index')->with('success', 'OB Palka/Pipa berhasil ditambahkan.');
    }

    public function edit(ObPalkaPipa $obPalkaPipa)
    {
        return view('ob-palka-pipa.form', ['record' => $obPalkaPipa]);
    }

    public function update(Request $request, ObPalkaPipa $obPalkaPipa)
    {
        $obPalkaPipa->update($this->validated($request));

        return redirect()->route('ob-palka-pipa.index')->with('success', 'OB Palka/Pipa berhasil diperbarui.');
    }

    public function destroy(ObPalkaPipa $obPalkaPipa)
    {
        $obPalkaPipa->delete();

        return redirect()->route('ob-palka-pipa.index')->with('success', 'OB Palka/Pipa berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', Rule::in(array_keys(ObPalkaPipa::JENIS))],
            'nama_kapal' => ['required', 'string', 'max:255'],
            'no_voyage' => ['required', 'string', 'max:100'],
            'nama_supir' => ['required', 'string', 'max:255'],
            'nomor_polisi' => ['required', 'string', 'max:30'],
            'asal' => ['required', 'string', 'max:255'],
            'tujuan' => ['required', 'string', 'max:255'],
            'jumlah' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'tarif' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);
        $data['total'] = round((float) $data['jumlah'] * (float) $data['tarif'], 2);
        if (! is_finite($data['total']) || $data['total'] > 9999999999999.99) {
            throw ValidationException::withMessages(['tarif' => 'Total biaya melebihi batas nominal.']);
        }
        $data['nomor_polisi'] = strtoupper(trim($data['nomor_polisi']));

        return $data;
    }
}

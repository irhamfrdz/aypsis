<?php

namespace App\Http\Controllers;

use App\Models\PembayaranPranotaObAntarGudang;
use App\Models\PranotaObPalkaPipa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PranotaObPalkaPipaController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['belum_dibayar', 'sudah_dibayar'])],
            'tanggal_dari' => ['nullable', 'date'],
            'tanggal_sampai' => ['nullable', 'date', ...($request->filled('tanggal_dari') ? ['after_or_equal:tanggal_dari'] : [])],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50, 100])],
        ]);
        $query = PranotaObPalkaPipa::withCount('transactions')
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['tanggal_dari'] ?? null, fn ($q, $date) => $q->whereDate('tanggal', '>=', $date))
            ->when($filters['tanggal_sampai'] ?? null, fn ($q, $date) => $q->whereDate('tanggal', '<=', $date))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(function ($q) use ($search) {
                $q->where('nomor_pranota', 'like', '%'.$search.'%')->orWhereHas('transactions', function ($q) use ($search) {
                    $q->where(function ($q) use ($search) {
                        foreach (['no_kartu_ob', 'nama_supir', 'nomor_polisi', 'asal', 'tujuan'] as $field) {
                            $q->orWhere($field, 'like', '%'.$search.'%');
                        }
                    });
                });
            }));
        $total = (clone $query)->sum('total');
        $pranotas = $query->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 20))->appends($request->query());

        return view('pranota-ob-palka-pipa.index', compact('pranotas', 'total'));
    }

    public function show(PranotaObPalkaPipa $pranotaObPalkaPipa)
    {
        $pranota = $pranotaObPalkaPipa->load(['transactions' => fn ($q) => $q->orderBy('tanggal')->orderBy('id')]);
        $payments = PembayaranPranotaObAntarGudang::where('status', 'approved')
            ->where(fn ($q) => $q->whereJsonContains('pranota_ob_palka_pipa_ids', $pranota->id)
                ->orWhereJsonContains('pranota_ob_palka_pipa_ids', (string) $pranota->id))
            ->orderByDesc('tanggal_kas')->get();

        return view('pranota-ob-palka-pipa.show', compact('pranota', 'payments'));
    }
}

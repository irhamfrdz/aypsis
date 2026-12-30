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

        return view('pranota-ob-palka-pipa.show', [...compact('pranota', 'payments'), ...$this->driverSummary($pranota)]);
    }

    public function print(PranotaObPalkaPipa $pranotaObPalkaPipa)
    {
        $pranota = $pranotaObPalkaPipa->load(['transactions' => fn ($q) => $q->orderBy('tanggal')->orderBy('id')]);

        return view('pranota-ob-palka-pipa.print', ['pranota' => $pranota, ...$this->driverSummary($pranota)]);
    }

    private function driverSummary(PranotaObPalkaPipa $pranota): array
    {
        $driverSummaries = $pranota->transactions->groupBy(fn ($record) => $record->supir_id
            ? 'id:'.$record->supir_id : 'nama:'.mb_strtoupper(trim($record->nama_supir)))
            ->map(function ($records) {
                $rit = $records->sum(fn ($record) => (int) str_replace('.', '', $record->jumlah));
                $uang = $records->sum(fn ($record) => (int) str_replace('.', '', $record->total));

                return [
                    'nama_supir' => $records->first()->nama_supir,
                    'rit' => sprintf('%d.%02d', intdiv($rit, 100), $rit % 100),
                    'total' => sprintf('%d.%02d', intdiv($uang, 100), $uang % 100),
                ];
            })->sortBy('nama_supir', SORT_NATURAL | SORT_FLAG_CASE)->values();
        $totalRit = $pranota->transactions->sum(fn ($record) => (int) str_replace('.', '', $record->jumlah));
        $totalUang = $pranota->transactions->sum(fn ($record) => (int) str_replace('.', '', $record->total));

        return [
            'driverSummaries' => $driverSummaries,
            'totalRit' => sprintf('%d.%02d', intdiv($totalRit, 100), $totalRit % 100),
            'totalUang' => sprintf('%d.%02d', intdiv($totalUang, 100), $totalUang % 100),
        ];
    }
}

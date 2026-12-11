<?php

namespace App\Http\Controllers;

use App\Imports\TagihanLoloBatamV2ItemsImport;
use App\Models\Karyawan;
use App\Models\TagihanLoloBatamV2;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TagihanLoloBatamV2Controller extends Controller
{
    public function templateItems()
    {
        return \Maatwebsite\Excel\Facades\Excel::download(new class implements \Maatwebsite\Excel\Concerns\FromArray
        {
            public function array(): array
            {
                return [
                    ['nomor_kontainer', 'size', 'tanggal_lolo', 'operator_karyawan_id', 'tarif', 'jumlah'],
                    ['ABCD1234567', '20', now()->format('Y-m-d'), '', 1800, 1],
                ];
            }
        }, 'template-rincian-lolo-batam-v2.xlsx');
    }

    public function importItems(Request $request)
    {
        $request->validate(['file_excel' => 'required|file|mimes:xlsx,xls|max:5120']);
        $import = new TagihanLoloBatamV2ItemsImport;
        try {
            $sheets = \Maatwebsite\Excel\Facades\Excel::toCollection($import, $request->file('file_excel'));
        } catch (\Throwable $exception) {
            report($exception);
            throw ValidationException::withMessages(['file_excel' => 'File Excel tidak dapat dibaca. Gunakan template yang tersedia.']);
        }

        $items = $import->items($sheets->first() ?? collect());
        $names = Karyawan::whereIn('id', collect($items)->pluck('operator_karyawan_id')->filter()->unique())->pluck('nama_lengkap', 'id');
        foreach ($items as &$item) {
            $item['operator'] = $names[$item['operator_karyawan_id'] ?? null] ?? null;
        }
        unset($item);

        return response()->json(['items' => $items]);
    }

    public function searchKontainers(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1']);
        $masters = DB::table('kontainers')->select('nomor_seri_gabungan', 'ukuran')
            ->union(DB::table('stock_kontainers')->select('nomor_seri_gabungan', 'ukuran'));
        $query = DB::query()->fromSub($masters, 'master_kontainers')
            ->whereNotNull('nomor_seri_gabungan')->where('nomor_seri_gabungan', '!=', '')
            ->selectRaw('nomor_seri_gabungan, MIN(ukuran) as ukuran')
            ->groupBy('nomor_seri_gabungan')->orderBy('nomor_seri_gabungan');
        if (! empty($data['q'])) {
            $query->where('nomor_seri_gabungan', 'like', '%'.trim($data['q']).'%');
        }
        $kontainers = $query->simplePaginate(30);

        return response()->json([
            'results' => $kontainers->map(fn ($kontainer) => [
                'id' => $kontainer->nomor_seri_gabungan,
                'text' => $kontainer->nomor_seri_gabungan.($kontainer->ukuran ? ' — '.$kontainer->ukuran : ''),
                'ukuran' => $kontainer->ukuran,
            ])->values(),
            'pagination' => ['more' => $kontainers->hasMorePages()],
        ]);
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'tanggal_dari' => 'nullable|date',
            'tanggal_sampai' => ['nullable', 'date', ...($request->filled('tanggal_dari') ? ['after_or_equal:tanggal_dari'] : [])],
        ]);
        $query = TagihanLoloBatamV2::query();
        if (! empty($filters['search'])) {
            $query->where('nomor_tagihan', 'like', '%'.$filters['search'].'%');
        }
        if (! empty($filters['tanggal_dari'])) {
            $query->whereDate('tanggal_tagihan', '>=', $filters['tanggal_dari']);
        }
        if (! empty($filters['tanggal_sampai'])) {
            $query->whereDate('tanggal_tagihan', '<=', $filters['tanggal_sampai']);
        }
        $tagihans = $query->latest('tanggal_tagihan')->latest('id')->paginate(20)->withQueryString();

        return view('tagihan-lolo-batam-v2.index', compact('tagihans'));
    }

    public function create()
    {
        return view('tagihan-lolo-batam-v2.form', ['tagihan' => new TagihanLoloBatamV2, 'operators' => $this->operators()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $tagihan = DB::transaction(function () use ($data, $request) {
            $items = $data['items'];
            unset($data['items']);
            $data['nomor_tagihan'] = $this->nextNomorTagihan($data['tanggal_tagihan']);
            $tagihan = TagihanLoloBatamV2::create($data + ['created_by' => $request->user()->id, 'updated_by' => $request->user()->id]);
            $tagihan->items()->createMany($items);

            return $tagihan;
        }, 3);

        return redirect()->route('tagihan-lolo-batam-v2.show', $tagihan)->with('success', 'Tagihan berhasil dibuat.');
    }

    public function show(TagihanLoloBatamV2 $tagihan)
    {
        return view('tagihan-lolo-batam-v2.show', ['tagihan' => $tagihan->load('items')]);
    }

    public function edit(TagihanLoloBatamV2 $tagihan)
    {
        $tagihan->load('items');

        return view('tagihan-lolo-batam-v2.form', ['tagihan' => $tagihan, 'operators' => $this->operators($tagihan->items->pluck('operator_karyawan_id')->filter()->all())]);
    }

    public function update(Request $request, TagihanLoloBatamV2 $tagihan)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $request, $tagihan) {
            $items = $data['items'];
            unset($data['items']);
            $tagihan->update($data + ['updated_by' => $request->user()->id]);
            $tagihan->items()->delete();
            $tagihan->items()->createMany($items);
        });

        return redirect()->route('tagihan-lolo-batam-v2.show', $tagihan)->with('success', 'Tagihan berhasil diperbarui.');
    }

    public function destroy(TagihanLoloBatamV2 $tagihan)
    {
        DB::transaction(function () use ($tagihan) {
            $tagihan->items()->delete();
            $tagihan->delete();
        });

        return redirect()->route('tagihan-lolo-batam-v2.index')->with('success', 'Tagihan berhasil dihapus.');
    }

    public function print(TagihanLoloBatamV2 $tagihan)
    {
        return view('tagihan-lolo-batam-v2.print', ['tagihan' => $tagihan->load('items')]);
    }

    private function nextNomorTagihan(string $tanggal): string
    {
        $period = \Carbon\Carbon::parse($tanggal)->format('Ym');
        $prefix = 'LB2-'.$period.'-';
        DB::table('tagihan_lolo_batam_v2_sequences')->insertOrIgnore([
            'periode' => $period, 'nomor_terakhir' => 0,
        ]);
        $sequence = DB::table('tagihan_lolo_batam_v2_sequences')
            ->where('periode', $period)->lockForUpdate()->first();
        $number = (int) $sequence->nomor_terakhir;
        do {
            $number++;
            $nomor = $prefix.str_pad((string) $number, 6, '0', STR_PAD_LEFT);
        } while (TagihanLoloBatamV2::where('nomor_tagihan', $nomor)->exists());
        DB::table('tagihan_lolo_batam_v2_sequences')->where('periode', $period)
            ->update(['nomor_terakhir' => $number]);

        return $nomor;
    }

    private function operators(array $selectedIds = [])
    {
        return Karyawan::where(function ($query) {
            $query->whereNull('tanggal_berhenti')->where(function ($query) {
                $query->where('pekerjaan', 'like', '%FORKLIFT%')
                    ->orWhere('pekerjaan', 'like', '%CRANE%')
                    ->orWhere('pekerjaan', 'like', '%ALAT BERAT%');
            });
        })->orWhereIn('id', $selectedIds)->orderBy('nama_lengkap')->get(['id', 'nama_lengkap']);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'tanggal_tagihan' => 'required|date',
            'keterangan' => 'nullable|string|max:10000',
            'items' => 'required|array|min:1|max:100',
            'items.*.nomor_kontainer' => 'required|string|max:100',
            'items.*.size' => 'nullable|in:20,40,45',
            'items.*.tanggal_lolo' => 'required|date',
            'items.*.kegiatan' => 'nullable|string|max:255',
            'items.*.operator_karyawan_id' => 'nullable|integer|exists:karyawans,id',
            'items.*.tarif' => 'required|numeric|min:0|max:999999999|decimal:0,2',
            'items.*.jumlah' => 'required|integer|min:1|max:1000',
        ]);
        $totalCents = 0;
        $operatorNames = Karyawan::whereIn('id', collect($data['items'])->pluck('operator_karyawan_id')->filter()->unique())->pluck('nama_lengkap', 'id');
        $data['items'] = array_map(function ($item) use (&$totalCents, $operatorNames) {
            $item = array_intersect_key($item, array_flip(['nomor_kontainer', 'size', 'tanggal_lolo', 'kegiatan', 'tarif', 'jumlah', 'operator_karyawan_id']));
            $item['operator_karyawan_id'] = $item['operator_karyawan_id'] ?? null;
            $item['operator'] = $operatorNames[$item['operator_karyawan_id']] ?? null;
            $item['kegiatan'] = $item['kegiatan'] ?? 'LOLO';
            $cents = (int) round((float) $item['tarif'] * 100) * (int) $item['jumlah'];
            $totalCents += $cents;
            $item['nomor_kontainer'] = strtoupper(trim($item['nomor_kontainer']));
            $item['total'] = $cents / 100;

            return $item;
        }, $data['items']);
        if ($totalCents > 999999999999999) {
            throw ValidationException::withMessages(['items' => 'Total tagihan melebihi batas nominal.']);
        }
        $data['total_tagihan'] = $totalCents / 100;

        return $data;
    }
}

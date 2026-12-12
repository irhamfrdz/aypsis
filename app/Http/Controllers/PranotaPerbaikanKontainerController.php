<?php

namespace App\Http\Controllers;

use App\Exports\PranotaPerbaikanKontainerSingleExport;
use App\Models\PerbaikanKontainer;
use App\Models\PranotaPerbaikanKontainer;
use App\Models\Manifest;
use App\Models\SuratJalanBongkaran;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class PranotaPerbaikanKontainerController extends Controller
{
    /**
     * Display a listing of the pranota perbaikan kontainers.
     */
    public function index(Request $request)
    {
        $query = PranotaPerbaikanKontainer::with('creator')->orderBy('created_at', 'desc');

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('tanggal_dari')) {
            $query->whereDate('tanggal_pranota', '>=', $request->input('tanggal_dari'));
        }

        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('tanggal_pranota', '<=', $request->input('tanggal_sampai'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nomor_pranota', 'like', "%{$search}%")
                    ->orWhere('vendor', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }
        $perPage = $request->input('per_page', 15);
        $pranotaPerbaikanKontainers = $query->paginate($perPage)->appends($request->query());

        return view('pranota-perbaikan-kontainer.index', compact('pranotaPerbaikanKontainers'));
    }

    /**
     * Display the specified pranota perbaikan kontainer details.
     */
    public function show($id)
    {
        $pranota = PranotaPerbaikanKontainer::with('creator')->findOrFail($id);

        return view('pranota-perbaikan-kontainer.show', compact('pranota'));
    }

    /**
     * Print the specified pranota perbaikan kontainer.
     */
    public function print($id, Request $request)
    {
        $pranota = PranotaPerbaikanKontainer::findOrFail($id);
        $printType = $request->query('type');

        $items = collect($pranota->items ?? []);
        $nomorKontainers = $items->pluck('no_kontainer')->filter()->unique();
        $repairs = PerbaikanKontainer::withTrashed()->with('bengkel')
            ->whereIn('no_kontainer', $nomorKontainers)->get();
        $repairsByNumber = $repairs->keyBy('no_perbaikan');
        $perbaikanById = $repairs->reject(fn ($repair) => $repair->trashed())->keyBy('id');
        $history = collect();

        if ($nomorKontainers->isNotEmpty()) {
            $previousPranotas = PranotaPerbaikanKontainer::where('id', '!=', $pranota->id)
                ->where(function ($query) use ($nomorKontainers) {
                    foreach ($nomorKontainers as $number) {
                        $query->orWhere('items', 'like', '%'.$number.'%');
                    }
                })->orderByDesc('tanggal_pranota')->get();
            foreach ($previousPranotas->prepend($pranota) as $previous) {
                foreach ($previous->items ?? [] as $item) {
                    if (! $nomorKontainers->contains($item['no_kontainer'] ?? null)) {
                        continue;
                    }
                    $repair = $repairsByNumber->get($item['no_perbaikan'] ?? '');
                    if ($repair?->trashed()) {
                        continue;
                    }
                    $key = ($item['no_kontainer'] ?? '').'|'.($item['no_perbaikan'] ?? $item['id'] ?? $previous->id);
                    if (! $history->has($key)) {
                        $history->put($key, (object) array_merge($item, [
                            'tanggal_perbaikan' => $repair?->tanggal_masuk ?? $previous->tanggal_pranota,
                            'nomor_pranota' => $previous->nomor_pranota,
                            'pranota_sekarang' => $previous->id === $pranota->id,
                        ]));
                    }
                }
            }
        }
        foreach ($perbaikanById as $repair) {
            $key = $repair->no_kontainer.'|'.$repair->no_perbaikan;
            if (! $history->has($key)) {
                $history->put($key, (object) array_merge($repair->getAttributes(), [
                    'tanggal_perbaikan' => $repair->tanggal_masuk,
                    'bengkel' => $repair->bengkel?->nama_bengkel ?? '-',
                    'nomor_pranota' => 'Belum ada pranota',
                ]));
            }
        }
        $shipments = collect();
        $manifests = collect();
        if ($history->isNotEmpty()) {
            $historyContainers = $history->pluck('no_kontainer')->unique();
            $manifests = Manifest::whereIn('nomor_kontainer', $historyContainers)
                ->whereNotNull('tanggal_berangkat')->orderByDesc('tanggal_berangkat')->orderByDesc('id')
                ->get(['id', 'nomor_kontainer', 'tanggal_berangkat', 'no_voyage', 'nama_kapal', 'nomor_bl', 'nama_barang', 'pengirim'])
                ->groupBy('nomor_kontainer');
            $shipments = SuratJalanBongkaran::whereIn('no_kontainer', $historyContainers)
                ->orderByDesc('tanggal_surat_jalan')->orderByDesc('id')
                ->get(['id', 'no_kontainer', 'tanggal_surat_jalan', 'no_voyage', 'pengirim', 'jenis_barang'])
                ->groupBy('no_kontainer');
        }
        foreach ($history as $row) {
            $repairDate = $row->tanggal_perbaikan?->format('Y-m-d');
            // Use the last recorded voyage, including empty returns, rather than an older trucking job.
            $lastManifest = $repairDate ? $manifests->get($row->no_kontainer, collect())->first(
                fn ($manifest) => $manifest->tanggal_berangkat->format('Y-m-d') < $repairDate
            ) : null;
            $lastLoad = $lastManifest ? $manifests->get($row->no_kontainer)->filter(
                fn ($manifest) => $manifest->tanggal_berangkat->equalTo($lastManifest->tanggal_berangkat)
                    && $manifest->no_voyage === $lastManifest->no_voyage
                    && $manifest->nama_kapal === $lastManifest->nama_kapal
            ) : collect();
            $customers = $lastLoad->map(function ($manifest) use ($shipments, $row, $repairDate) {
                $shipment = filled($manifest->no_voyage) ? $shipments->get($row->no_kontainer, collect())->first(
                    fn ($shipment) => $shipment->no_voyage === $manifest->no_voyage
                        && $shipment->tanggal_surat_jalan
                        && $shipment->tanggal_surat_jalan->format('Y-m-d') >= $manifest->tanggal_berangkat->format('Y-m-d')
                        && $shipment->tanggal_surat_jalan->format('Y-m-d') < $repairDate
                        && mb_strtolower(trim((string) $shipment->jenis_barang)) === mb_strtolower(trim((string) $manifest->nama_barang))
                ) : null;

                return $shipment?->pengirim ?: $manifest->pengirim;
            });
            $row->ex_customer = $customers->filter()->unique()->implode('; ') ?: '-';
            $row->nama_muatan = $lastLoad->pluck('nama_barang')->filter()->unique()->implode('; ') ?: '-';
            $row->tanggal_muatan = $lastManifest?->tanggal_berangkat;
            $row->voyage_muatan = $lastManifest?->no_voyage;
        }
        $riwayatPerKontainer = $history->sortByDesc(fn ($item) => $item->tanggal_perbaikan?->format('Y-m-d') ?? '')
            ->groupBy('no_kontainer');

        return view('pranota-perbaikan-kontainer.print', compact('pranota', 'printType', 'perbaikanById', 'riwayatPerKontainer'));
    }

    /**
     * Download the specified pranota perbaikan kontainer as Excel.
     */
    public function excel($id, Request $request)
    {
        $printType = $request->query('type');
        $fileName = 'pranota_perbaikan_'.$id.($printType ? '_'.$printType : '').'.xlsx';

        return Excel::download(new PranotaPerbaikanKontainerSingleExport($id, $printType), $fileName);
    }

    /**
     * Remove the specified pranota perbaikan kontainer from storage.
     */
    public function destroy($id)
    {
        try {
            $pranota = PranotaPerbaikanKontainer::findOrFail($id);

            // Revert status_pranota on related container repair records
            if (is_array($pranota->items)) {
                foreach ($pranota->items as $item) {
                    if (isset($item['id'])) {
                        \App\Models\PerbaikanKontainer::where('id', $item['id'])->update(['status_pranota' => 'Belum']);
                    }
                }
            }

            $pranota->delete();

            return redirect()->route('pranota-perbaikan-kontainer.index')
                ->with('success', 'Pranota perbaikan kontainer berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->route('pranota-perbaikan-kontainer.index')
                ->with('error', 'Gagal menghapus pranota perbaikan kontainer: '.$e->getMessage());
        }
    }

    /**
     * Update the costs of an item in the pranota and update corresponding PerbaikanKontainer.
     */
    public function updateItem(\Illuminate\Http\Request $request, $id)
    {
        try {
            $data = $request->validate([
                'item_id' => 'required|exists:perbaikan_kontainers,id',
                'estimasi_biaya' => 'required|numeric|min:0',
                'biaya_riil' => 'required|numeric|min:0',
                'biaya_cat' => 'nullable|numeric|min:0',
                'keterangan_kerusakan' => 'nullable|string',
            ]);

            $pranota = PranotaPerbaikanKontainer::findOrFail($id);
            $items = $pranota->items;

            if (! is_array($items)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Items pranota tidak valid atau kosong.',
                ], 422);
            }

            $itemUpdated = false;
            $newTotalBiaya = 0;

            foreach ($items as &$item) {
                if (isset($item['id']) && $item['id'] == $data['item_id']) {
                    $item['estimasi_biaya'] = $data['estimasi_biaya'];
                    $item['biaya_riil'] = $data['biaya_riil'];
                    $item['biaya_cat'] = $data['biaya_cat'] ?? 0;
                    if (array_key_exists('keterangan_kerusakan', $data)) {
                        $item['keterangan_kerusakan'] = $data['keterangan_kerusakan'];

                        $perbaikan = \App\Models\PerbaikanKontainer::find($item['id']);
                        if ($perbaikan) {
                            $perbaikan->keterangan_kerusakan = $data['keterangan_kerusakan'];
                            $perbaikan->save();
                        }
                    }
                    $itemUpdated = true;
                }

                // Recalculate each item's biaya_terpakai
                $biayaRiil = floatval($item['biaya_riil'] ?? 0);
                $estimasi = floatval($item['estimasi_biaya'] ?? 0);
                $biayaCat = floatval($item['biaya_cat'] ?? 0);
                $biayaTerpakai = (($biayaRiil > 0) ? $biayaRiil : $estimasi) + $biayaCat;
                $newTotalBiaya += $biayaTerpakai;
            }

            if (! $itemUpdated) {
                return response()->json([
                    'success' => false,
                    'message' => 'Item tidak ditemukan di dalam pranota ini.',
                ], 404);
            }

            $pranota->items = $items;
            $pranota->total_biaya = $newTotalBiaya;
            $pranota->save();

            // Also update PerbaikanKontainer
            $perbaikan = \App\Models\PerbaikanKontainer::findOrFail($data['item_id']);
            $perbaikan->update([
                'estimasi_biaya' => $data['estimasi_biaya'],
                'biaya_riil' => $data['biaya_riil'],
                'biaya_cat' => $data['biaya_cat'] ?? 0,
                'updated_by' => \Illuminate\Support\Facades\Auth::id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Biaya item perbaikan berhasil diperbarui.',
                'subtotal' => $newTotalBiaya,
                'adjustment' => floatval($pranota->adjustment),
                'total_keseluruhan' => $newTotalBiaya + floatval($pranota->adjustment),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui biaya item: '.$e->getMessage(),
            ], 500);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Kontainer;
use App\Models\Manifest;
use App\Models\PerbaikanKontainer;
use App\Exports\RekapPerbaikanKontainerExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\StockKontainer;
use Illuminate\Http\Request;

class RekapPerbaikanKontainerController extends Controller
{
    public function index()
    {
        // Ambil data kontainer dari stock_kontainers
        $stockKontainers = StockKontainer::select('awalan_kontainer', 'nomor_seri_kontainer', 'akhiran_kontainer', 'nomor_seri_gabungan')
            ->get()
            ->map->nomor_kontainer
            ->filter();

        // Ambil data kontainer dari kontainers (sewa)
        $kontainers = Kontainer::select('awalan_kontainer', 'nomor_seri_kontainer', 'akhiran_kontainer', 'nomor_seri_gabungan')
            ->get()
            ->map->nomor_kontainer
            ->filter();

        // Gabungkan dan ambil yang unik
        $allKontainers = $stockKontainers->concat($kontainers)->unique()->sort()->values();

        return view('rekap-perbaikan-kontainer.index', compact('allKontainers'));
    }

    public function show(Request $request)
    {
        return view('rekap-perbaikan-kontainer.show', $this->reportData($request));
    }

    public function export(Request $request)
    {
        $data = $this->reportData($request);
        $filename = preg_replace('/[^A-Za-z0-9_-]/', '_', $data['nomorKontainer']);

        return Excel::download(new RekapPerbaikanKontainerExport($data['nomorKontainer'], $data['riwayatPerbaikan']), 'rekap-perbaikan-'.$filename.'.xlsx');
    }

    public function destroy(Request $request, PerbaikanKontainer $perbaikan)
    {
        $request->validate(['nomor_kontainer' => 'required|string']);
        abort_unless($perbaikan->no_kontainer === $request->nomor_kontainer, 404);
        $perbaikan->delete();

        return redirect()->route('rekap-perbaikan-kontainer.show', ['nomor_kontainer' => $request->nomor_kontainer])
            ->with('success', 'Riwayat perbaikan berhasil dihapus.');
    }

    private function reportData(Request $request): array
    {
        $request->validate([
            'nomor_kontainer' => 'required|string',
        ]);

        $nomorKontainer = $request->nomor_kontainer;

        $riwayatManifest = Manifest::where('nomor_kontainer', $nomorKontainer)
            ->orderByDesc('tanggal_berangkat')
            ->orderByDesc('id')
            ->get();

        // Fetch pranota perbaikan kontainer that contains this container number
        $pranotas = \App\Models\PranotaPerbaikanKontainer::where('items', 'like', '%'.$nomorKontainer.'%')
            ->orderBy('tanggal_pranota', 'desc')
            ->get();

        $riwayatPerbaikan = collect();
        $repairs = PerbaikanKontainer::withTrashed()->where('no_kontainer', $nomorKontainer)->get()->keyBy('no_perbaikan');

        foreach ($pranotas as $pranota) {
            $items = is_array($pranota->items) ? $pranota->items : json_decode($pranota->items, true);
            if ($items) {
                foreach ($items as $item) {
                    if (isset($item['no_kontainer']) && $item['no_kontainer'] === $nomorKontainer) {
                        $repair = $repairs->get($item['no_perbaikan'] ?? '');
                        if ($repair?->trashed()) {
                            continue;
                        }
                        $item['repair_id'] = $repair?->id;
                        // Add pranota details to the item
                        $item['nomor_pranota'] = $pranota->nomor_pranota;
                        $item['tanggal_pranota'] = $pranota->tanggal_pranota;
                        $item['vendor_pranota'] = $pranota->vendor;

                        // Convert to object for easier blade access
                        $riwayatPerbaikan->push((object) $item);
                    }
                }
            }
        }

        // Also fetch from PerbaikanKontainer directly for records not yet in Pranota
        $perbaikans = \App\Models\PerbaikanKontainer::with('bengkel')
            ->where('no_kontainer', $nomorKontainer)
            ->where('status_pranota', '!=', 'Sudah')
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($perbaikans as $perbaikan) {
            $riwayatPerbaikan->push((object) [
                'id' => $perbaikan->id,
                'repair_id' => $perbaikan->id,
                'no_perbaikan' => $perbaikan->no_perbaikan,
                'bengkel' => $perbaikan->bengkel->nama_bengkel ?? '-',
                'estimasi_biaya' => $perbaikan->estimasi_biaya,
                'biaya_riil' => $perbaikan->biaya_riil,
                'biaya_cat' => $perbaikan->biaya_cat,
                'jenis_cat' => $perbaikan->jenis_cat,
                'keterangan_kerusakan' => $perbaikan->keterangan_kerusakan,
                'status' => $perbaikan->status,
                'nomor_pranota' => 'Belum ada pranota',
                'tanggal_pranota' => null,
                'vendor_pranota' => '-',
            ]);
        }

        return compact('nomorKontainer', 'riwayatPerbaikan', 'riwayatManifest');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\MasterKapal;
use Illuminate\Support\Facades\DB;
use App\Models\StockAmprahanUsage;
use App\Models\StockBan;
use App\Models\PembayaranAktivitasLain;
use Illuminate\Http\Request;

class ReportAssetKapalController extends Controller
{
    public function index()
    {
        return view('report.asset-kapal.select-date');
    }

    public function view(Request $request)
    {
        $filters = $request->validate([
            'tanggal_dari' => ['required', 'date_format:Y-m-d'],
            'tanggal_sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
        ]);
        $ships = MasterKapal::query()
            ->whereRaw("UPPER(REPLACE(REPLACE(TRIM(pelayaran), '.', ''), ' ', '')) = ?", ['PTALEXINDOYAKINPRIMA'])
            ->orderBy('nama_kapal')->get();
        $shipIds = $ships->modelKeys();
        $assets = Asset::with('kapal')->where('lokasi', 'Di kapal')->whereIn('kapal_id', $shipIds)
            ->whereDate(DB::raw('COALESCE(tanggal_perolehan, tanggal_tanda_terima, created_at)'), '>=', $filters['tanggal_dari'])
            ->whereDate(DB::raw('COALESCE(tanggal_perolehan, tanggal_tanda_terima, created_at)'), '<=', $filters['tanggal_sampai'])
            ->orderByRaw('COALESCE(tanggal_perolehan, tanggal_tanda_terima, created_at)')->orderBy('id')->get()->groupBy('kapal_id');
        $amprahans = StockAmprahanUsage::with(['stockAmprahan', 'kapal', 'penerima'])->whereIn('kapal_id', $shipIds)
            ->whereDate('tanggal_pengambilan', '>=', $filters['tanggal_dari'])
            ->whereDate('tanggal_pengambilan', '<=', $filters['tanggal_sampai'])
            ->orderBy('tanggal_pengambilan')->orderBy('id')->get()->groupBy('kapal_id');
        $bans = StockBan::with(['kapal', 'namaStockBan'])->whereIn('kapal_id', $shipIds)
            ->whereDate('tanggal_kirim', '>=', $filters['tanggal_dari'])
            ->whereDate('tanggal_kirim', '<=', $filters['tanggal_sampai'])
            ->orderBy('tanggal_kirim')->orderBy('id')->get()->groupBy('kapal_id');
        $payments = PembayaranAktivitasLain::query()
            ->whereNotNull('nomor_voyage')->whereRaw("TRIM(nomor_voyage) <> ''")
            ->whereDate('tanggal', '>=', $filters['tanggal_dari'])
            ->whereDate('tanggal', '<=', $filters['tanggal_sampai'])
            ->orderBy('tanggal')->orderBy('id')->get();

        $normalize = fn ($name) => preg_replace('/[\s.]+/u', '', mb_strtoupper(trim((string) $name)));
        $voyages = $payments->pluck('nomor_voyage')->unique()->values()->all();
        $voyageShips = DB::table('bls')->select('no_voyage as voyage', 'nama_kapal')->whereIn('no_voyage', $voyages)
            ->union(DB::table('pergerakan_kapal')->select('voyage', 'nama_kapal')->whereIn('voyage', $voyages))
            ->get()->groupBy('voyage');
        $ownedNames = $ships->keyBy(fn ($ship) => $normalize($ship->nama_kapal));
        $paymentGroups = collect();
        foreach ($payments as $payment) {
            $names = $voyageShips->get($payment->nomor_voyage, collect())->pluck('nama_kapal')
                ->map($normalize)->filter()->unique()->values();
            $ship = $names->count() === 1 ? $ownedNames->get($names->first()) : null;
            if ($ship) {
                if (! $paymentGroups->has($ship->id)) $paymentGroups->put($ship->id, collect());
                $paymentGroups->get($ship->id)->push($payment);
            }
        }
        $documents = \App\Models\MasterDokumenKapalAlexindo::with('sertifikatKapal')
            ->whereIn('kapal_id', $shipIds)
            ->whereDate(DB::raw('COALESCE(tanggal_terbit, created_at)'), '>=', $filters['tanggal_dari'])
            ->whereDate(DB::raw('COALESCE(tanggal_terbit, created_at)'), '<=', $filters['tanggal_sampai'])
            ->orderByRaw('COALESCE(tanggal_terbit, created_at)')->orderBy('id')->get()->groupBy('kapal_id');

        $shipSections = $ships->map(fn ($ship) => [
            'kapal' => $ship,
            'documents' => $documents->get($ship->id, collect()),
            'assets' => $assets->get($ship->id, collect()),
            'amprahans' => $amprahans->get($ship->id, collect()),
            'bans' => $bans->get($ship->id, collect()),
            'pembayarans' => $paymentGroups->get($ship->id, collect()),
        ]);

        $grouping = app(\App\Services\ReportAssetKapalGroupingService::class);
        $shipSections = $shipSections->map(function ($section) use ($grouping) {
            $section['groups'] = $grouping->group($section);

            return $section;
        });

        return view('report.asset-kapal.index', compact('shipSections', 'filters'));
    }
}

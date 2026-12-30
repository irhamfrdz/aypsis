<?php

namespace App\Http\Controllers;

use App\Models\MasterKapal;
use App\Models\ObPalkaPipa;
use App\Models\PranotaObPalkaPipa;
use App\Services\PalkaPaymentInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50, 100])],
        ]);
        $query = ObPalkaPipa::with('pranota')
            ->when($filters['jenis'] ?? null, fn ($q, $jenis) => $q->where('jenis', $jenis))
            ->when($filters['tanggal_dari'] ?? null, fn ($q, $date) => $q->whereDate('tanggal', '>=', $date))
            ->when($filters['tanggal_sampai'] ?? null, fn ($q, $date) => $q->whereDate('tanggal', '<=', $date))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(function ($q) use ($search) {
                foreach (['no_kartu_ob', 'nama_supir', 'nomor_polisi', 'asal', 'tujuan', 'keterangan'] as $column) {
                    $q->orWhere($column, 'like', '%'.$search.'%');
                }
            }));
        $total = (clone $query)->sum('total');
        $records = $query->orderByDesc('tanggal')->orderByDesc('id')->paginate((int) ($filters['per_page'] ?? 20))->appends($request->query());

        return view('ob-palka-pipa.index', compact('records', 'total'));
    }

    public function create()
    {
        return view('ob-palka-pipa.form', [
            'record' => new ObPalkaPipa(['tanggal' => today(), 'jumlah' => 1]),
            'supirs' => $this->driverOptions(),
            'kapals' => $this->shipOptions(),
        ]);
    }

    public function store(Request $request)
    {
        ObPalkaPipa::create([...$this->validated($request), 'created_by' => Auth::id()]);

        return redirect()->route('ob-palka-pipa.index')->with('success', 'OB Palka/Pipa berhasil ditambahkan.');
    }

    public function edit(ObPalkaPipa $obPalkaPipa)
    {
        $this->ensureNotInPranota($obPalkaPipa);

        return view('ob-palka-pipa.form', ['record' => $obPalkaPipa, 'supirs' => $this->driverOptions(), 'kapals' => $this->shipOptions()]);
    }

    public function update(Request $request, ObPalkaPipa $obPalkaPipa)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($obPalkaPipa, $data) {
            $record = ObPalkaPipa::whereKey($obPalkaPipa->id)->lockForUpdate()->firstOrFail();
            $this->ensureNotInPranota($record);
            $record->update($data);
        });

        return redirect()->route('ob-palka-pipa.index')->with('success', 'OB Palka/Pipa berhasil diperbarui.');
    }

    public function destroy(ObPalkaPipa $obPalkaPipa)
    {
        DB::transaction(function () use ($obPalkaPipa) {
            $record = ObPalkaPipa::whereKey($obPalkaPipa->id)->lockForUpdate()->firstOrFail();
            $this->ensureNotInPranota($record);
            $record->delete();
        });

        return redirect()->route('ob-palka-pipa.index')->with('success', 'OB Palka/Pipa berhasil dihapus.');
    }

    public function storePranota(Request $request)
    {
        $data = $request->validate([
            'ob_ids' => ['required', 'array', 'min:1', 'max:200'],
            'ob_ids.*' => ['required', 'integer', 'distinct'],
            'tanggal_pranota' => ['required', 'date_format:Y-m-d'],
        ]);
        $pranota = DB::transaction(function () use ($data) {
            $records = ObPalkaPipa::whereIn('id', $data['ob_ids'])->orderBy('id')->lockForUpdate()->get();
            if ($records->count() !== count($data['ob_ids'])) {
                throw ValidationException::withMessages(['ob_ids' => 'Sebagian transaksi tidak lagi tersedia. Muat ulang halaman.']);
            }
            $cents = 0;
            foreach ($records as $record) {
                if ($record->pranota_ob_palka_pipa_id || (float) $record->total <= 0) {
                    throw ValidationException::withMessages(['ob_ids' => 'Transaksi #'.$record->id.' sudah masuk pranota atau total biayanya belum valid.']);
                }
                $cents += (int) str_replace('.', '', $record->total);
            }
            if ($cents > 999999999999999) {
                throw ValidationException::withMessages(['ob_ids' => 'Total pranota melebihi batas nominal.']);
            }
            $pranota = PranotaObPalkaPipa::create([
                'nomor_pranota' => (string) Str::uuid(),
                'tanggal' => $data['tanggal_pranota'],
                'total' => sprintf('%d.%02d', intdiv($cents, 100), $cents % 100),
                'status' => 'belum_dibayar', 'created_by' => Auth::id(),
            ]);
            $pranota->update([
                'nomor_pranota' => 'POPP-'.date('Ym', strtotime($data['tanggal_pranota'])).'-'.str_pad($pranota->id, 6, '0', STR_PAD_LEFT),
            ]);
            ObPalkaPipa::whereIn('id', $records->modelKeys())->update(['pranota_ob_palka_pipa_id' => $pranota->id]);

            return $pranota;
        });

        return redirect()->route('ob-palka-pipa.index')->with('success', 'Transaksi berhasil dimasukkan ke pranota '.$pranota->nomor_pranota.'.');
    }

    private function ensureNotInPranota(ObPalkaPipa $record): void
    {
        if ($record->pranota_ob_palka_pipa_id) {
            throw ValidationException::withMessages(['pranota' => 'Transaksi yang sudah masuk pranota tidak dapat diubah atau dihapus.']);
        }
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'no_kartu_ob' => ['nullable', 'string', 'max:100'],
            'jenis' => ['required', Rule::in(array_keys(ObPalkaPipa::JENIS))],
            'supir_id' => ['required', 'integer'],
            'asal' => ['required', 'string', 'max:255', Rule::exists('master_kapals', 'nama_kapal')->whereNull('deleted_at')],
            'tujuan' => ['required', 'string', 'max:255'],
            'jumlah' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'tarif' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);
        $driver = PalkaPaymentInfo::drivers()->whereKey($data['supir_id'])->first();
        if (! $driver) {
            throw ValidationException::withMessages(['supir_id' => 'Pilih supir aktif dari master karyawan.']);
        }
        $plate = $this->driverPlate($driver->id, $driver->plat);
        if ($plate === '' || strlen($plate) > 255) {
            throw ValidationException::withMessages(['supir_id' => 'Periksa nomor polisi supir pada master kendaraan atau master karyawan.']);
        }
        $data['nama_supir'] = $driver->nama_lengkap;
        $data['nomor_polisi'] = $plate;
        $data['total'] = round((float) $data['jumlah'] * (float) $data['tarif'], 2);
        if (! is_finite($data['total']) || $data['total'] > 9999999999999.99) {
            throw ValidationException::withMessages(['tarif' => 'Total biaya melebihi batas nominal.']);
        }

        return $data;
    }

    private function driverPlate(int $driverId, ?string $fallback): string
    {
        $plates = DB::table('mobils')->where('karyawan_id', $driverId)->orderBy('nomor_polisi')->pluck('nomor_polisi');

        return $this->normalizePlates($plates, $fallback);
    }

    private function shipOptions()
    {
        return MasterKapal::query()->whereNotNull('nama_kapal')->where('nama_kapal', '!=', '')
            ->distinct()->orderBy('nama_kapal')->pluck('nama_kapal');
    }

    private function normalizePlates($plates, ?string $fallback): string
    {
        $plate = $plates->map(fn ($value) => strtoupper(trim((string) $value)))
            ->reject(fn ($value) => in_array($value, ['', '-'], true))->unique()->sort()->implode(', ');

        $fallback = strtoupper(trim((string) $fallback));

        return $plate !== '' ? $plate : ($fallback === '-' ? '' : $fallback);
    }

    private function driverOptions()
    {
        $plates = DB::table('mobils')->whereNotNull('karyawan_id')->orderBy('nomor_polisi')
            ->get(['karyawan_id', 'nomor_polisi'])->groupBy('karyawan_id');

        return PalkaPaymentInfo::drivers()->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'nik', 'plat'])
            ->map(function ($driver) use ($plates) {
                $driver->nomor_polisi = $this->normalizePlates($plates->get($driver->id, collect())->pluck('nomor_polisi'), $driver->plat);

                return $driver;
            });
    }
}

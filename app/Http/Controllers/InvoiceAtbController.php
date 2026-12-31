<?php

namespace App\Http\Controllers;

use App\Models\InvoiceAtb;
use App\Models\PranotaAtb;
use App\Models\Mobil;
use App\Models\AlatBerat;
use App\Models\KaryawanTidakTetap;
use App\Models\Manifest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class InvoiceAtbController extends Controller
{

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $invoices = InvoiceAtb::with('pranotaAtb')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('nomor_invoice', 'like', "%{$search}%")
                    ->orWhere('penerima', 'like', "%{$search}%")
                    ->orWhere('referensi', 'like', "%{$search}%");
            }))
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('invoice-atb.index', compact('invoices', 'search'));
    }

    public function create(Request $request)
    {
        $jenisBiaya = $request->query('jenis_biaya');
        if (! is_string($jenisBiaya) || ! array_key_exists($jenisBiaya, InvoiceAtb::JENIS_BIAYA)) {
            return view('invoice-atb.pilih-jenis', ['jenisBiayaOptions' => InvoiceAtb::JENIS_BIAYA]);
        }

        return view('invoice-atb.form', [
            'invoice' => new InvoiceAtb(['jenis_biaya' => $jenisBiaya]),
            'repairOptions' => $jenisBiaya === 'service_forklift' ? $this->repairOptions() : collect(),
            'karyawanOptions' => $jenisBiaya === 'gaji_karyawan' ? KaryawanTidakTetap::orderBy('nama_lengkap')->get(['id', 'nik', 'nama_lengkap']) : collect(),
            'buruhVoyages' => in_array($jenisBiaya, ['buruh', 'trucking', 'tally', 'forklift', 'delivery_terminal', 'stripping'], true) ? $this->buruhVoyages() : collect(),
            ...$this->pelindoViewData(new InvoiceAtb(['jenis_biaya' => $jenisBiaya])),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $items = $this->calculateItems($data['items']);
        $this->validateTotal($data, $items);
        unset($data['items']);

        $invoice = DB::transaction(function () use ($data, $items) {
            $invoice = InvoiceAtb::create([
                ...$data,
                'nomor_invoice' => (string) Str::uuid(),
                'total' => array_sum(array_column($items, 'subtotal')),
                'created_by' => Auth::id(),
            ]);
            $invoice->update([
                'nomor_invoice' => 'IATB-'.date('Ym', strtotime($data['tanggal_transaksi'])).'-'.str_pad($invoice->id, 6, '0', STR_PAD_LEFT),
            ]);
            $invoice->items()->createMany($items);

            if ($invoice->jenis_biaya === 'trucking') {
                app(\App\Services\InvoiceAtbTruckingMovementService::class)->sync($invoice);
            }

            return $invoice;
        });

        return redirect()->route('invoice-atb.create')->with('success', 'Invoice ATB berhasil dibuat.');
    }

    public function edit(InvoiceAtb $invoiceAtb)
    {
        $invoiceAtb->load('items');

        return view('invoice-atb.form', [
            'invoice' => $invoiceAtb,
            'repairOptions' => $invoiceAtb->jenis_biaya === 'service_forklift' ? $this->repairOptions() : collect(),
            'karyawanOptions' => $invoiceAtb->jenis_biaya === 'gaji_karyawan' ? KaryawanTidakTetap::orderBy('nama_lengkap')->get(['id', 'nik', 'nama_lengkap']) : collect(),
            'buruhVoyages' => $this->buruhVoyages(),
            ...$this->pelindoViewData($invoiceAtb),
        ]);
    }

    public function update(Request $request, InvoiceAtb $invoiceAtb)
    {
        $data = $this->validated($request);
        $items = $this->calculateItems($data['items']);
        $this->validateTotal($data, $items);
        unset($data['items']);

        DB::transaction(function () use ($invoiceAtb, $data, $items) {
            $invoice = InvoiceAtb::whereKey($invoiceAtb->id)->lockForUpdate()->firstOrFail();
            if ($invoice->pranota_atb_id) {
                throw ValidationException::withMessages(['invoice' => 'Invoice sudah masuk pranota dan tidak dapat diubah atau dihapus.']);
            }
            $wasTrucking = $invoice->jenis_biaya === 'trucking';
            $invoice->update([
                ...$data,
                'total' => array_sum(array_column($items, 'subtotal')),
            ]);
            $invoice->items()->delete();
            $invoice->items()->createMany($items);
            if ($wasTrucking || $invoice->jenis_biaya === 'trucking') {
                app(\App\Services\InvoiceAtbTruckingMovementService::class)->sync($invoice);
            }
        });

        return redirect()->route('invoice-atb.index')->with('success', 'Invoice ATB berhasil diperbarui.');
    }

    public function destroy(InvoiceAtb $invoiceAtb)
    {
        DB::transaction(function () use ($invoiceAtb) {
            $invoice = InvoiceAtb::whereKey($invoiceAtb->id)->lockForUpdate()->firstOrFail();
            if ($invoice->pranota_atb_id) {
                throw ValidationException::withMessages(['invoice' => 'Invoice sudah masuk pranota dan tidak dapat diubah atau dihapus.']);
            }
            if ($invoice->jenis_biaya === 'trucking') {
                app(\App\Services\InvoiceAtbTruckingMovementService::class)->remove($invoice);
            }
            $invoice->delete();
        });

        return redirect()->route('invoice-atb.index')->with('success', 'Invoice ATB berhasil dihapus.');
    }

    public function storePranota(Request $request)
    {
        $data = $request->validate([
            'invoice_ids' => 'required|array|min:1|max:200',
            'invoice_ids.*' => 'required|integer|distinct|exists:invoice_atbs,id',
            'tanggal' => 'required|date',
            'catatan' => 'nullable|string|max:2000',
        ]);
        $pranota = DB::transaction(function () use ($data) {
            $invoices = InvoiceAtb::whereIn('id', $data['invoice_ids'])->orderBy('id')->lockForUpdate()->get();
            if ($invoices->count() !== count($data['invoice_ids'])) {
                throw ValidationException::withMessages(['invoice_ids' => 'Sebagian invoice tidak lagi tersedia.']);
            }
            $totalCents = 0;
            foreach ($invoices as $invoice) {
                if ($invoice->pranota_atb_id || $invoice->status !== 'terbit' || (float) $invoice->total <= 0) {
                    throw ValidationException::withMessages(['invoice_ids' => 'Invoice '.$invoice->nomor_invoice.' sudah masuk pranota atau belum memenuhi syarat.']);
                }
                $totalCents += (int) str_replace('.', '', $invoice->total);
            }
            if ($totalCents > 999999999999999) {
                throw ValidationException::withMessages(['invoice_ids' => 'Total pranota melebihi batas nominal.']);
            }
            $pranota = PranotaAtb::create([
                'nomor_pranota' => (string) Str::uuid(), 'tanggal' => $data['tanggal'],
                'catatan' => $data['catatan'] ?? null,
                'total' => sprintf('%d.%02d', intdiv($totalCents, 100), $totalCents % 100),
                'status' => 'belum_dibayar', 'created_by' => Auth::id(),
            ]);
            $pranota->update(['nomor_pranota' => 'PATB-'.date('Ym', strtotime($data['tanggal'])).'-'.str_pad($pranota->id, 6, '0', STR_PAD_LEFT)]);
            InvoiceAtb::whereIn('id', $invoices->modelKeys())->update(['pranota_atb_id' => $pranota->id, 'updated_at' => now()]);
            return $pranota;
        });
        return redirect()->route('invoice-atb.index')->with('success', 'Invoice berhasil dimasukkan ke pranota '.$pranota->nomor_pranota.'.');
    }

    public function print(InvoiceAtb $invoiceAtb)
    {
        $invoiceAtb->load('items');

        return view($invoiceAtb->jenis_biaya === 'pelindo' ? 'invoice-atb.print-pelindo' : 'invoice-atb.print', ['invoice' => $invoiceAtb]);
    }

    private function normalizeBuruhShip(string $value): string
    {
        return str_replace('  ', ' ', strtoupper(trim(str_replace('.', '', $value))));
    }

    private function normalizeBuruhContainer(string $value): string
    {
        return strtoupper(str_replace([' ', '-'], '', trim($value)));
    }

    private function buruhManifestQuery(string $ship, string $voyage)
    {
        return Manifest::query()
            ->whereRaw("UPPER(TRIM(REPLACE(REPLACE(nama_kapal, '.', ''), '  ', ' '))) = ?", [$this->normalizeBuruhShip($ship)])
            ->whereRaw('UPPER(TRIM(no_voyage)) = ?', [strtoupper(trim($voyage))]);
    }

    private function buruhContainerOptions(string $ship, string $voyage)
    {
        return $this->buruhManifestQuery($ship, $voyage)->whereNotNull('nomor_kontainer')
            ->pluck('nomor_kontainer')->map(fn ($value) => $this->normalizeBuruhContainer($value))
            ->reject(fn ($value) => in_array($value, ['', '-', 'CARGO'], true))->unique()->sort()->values();
    }

    public function buruhContainers(Request $request)
    {
        $data = $request->validate(['nama_kapal' => 'required|string|max:255', 'no_voyage' => 'required|string|max:255']);
        return response()->json($this->buruhContainerOptions($data['nama_kapal'], $data['no_voyage']));
    }

    private function truckingManifestQuery(string $ship, string $voyage)
    {
        return $this->buruhManifestQuery($ship, $voyage)->where(function ($query) {
            $query->whereRaw("TRIM(COALESCE(nomor_bl, '')) NOT IN ('', '-')")
                ->orWhereRaw("TRIM(COALESCE(nomor_kontainer, '')) NOT IN ('', '-')");
        });
    }

    public function truckingManifests(Request $request)
    {
        $data = $request->validate(['nama_kapal' => 'required|string|max:255', 'no_voyage' => 'required|string|max:255']);

        return response()->json($this->truckingManifestQuery($data['nama_kapal'], $data['no_voyage'])
            ->orderBy('nomor_bl')->orderBy('nomor_kontainer')->orderBy('id')
            ->get(['id', 'nomor_bl', 'nomor_kontainer']));
    }

    private function prepareShipmentInvoice(Request $request, bool $isTally = false): void
    {
        $isForklift = $request->input('jenis_biaya') === 'forklift';
        $input = $request->validate([
            'nama_kapal' => 'required|string|max:255',
            'no_voyage' => 'required|string|max:255',
            'items' => 'required|array|min:1|max:50',
            'items.*.manifest_id' => 'required|integer',
            'items.*.tanggal_kirim' => ($isTally || $isForklift) ? 'exclude' : 'required|date_format:Y-m-d',
            'items.*.keterangan' => $isForklift ? 'nullable|string|max:2000' : 'exclude',
            'items.*.jumlah' => $isTally ? 'required|numeric|min:0.01|max:9999999999.99|decimal:0,2' : 'exclude',
            'items.*.satuan' => $isTally ? 'nullable|string|max:50' : 'exclude',
            'items.*.harga_satuan' => 'required|numeric|min:0|max:999999999999.99|decimal:0,2',
        ]);
        $manifests = $this->truckingManifestQuery($input['nama_kapal'], $input['no_voyage'])
            ->whereIn('id', array_column($input['items'], 'manifest_id'))
            ->get(['id', 'nomor_bl', 'nomor_kontainer'])->keyBy('id');
        $items = [];
        foreach ($input['items'] as $index => $item) {
            $manifest = $manifests->get($item['manifest_id']);
            if (! $manifest) {
                throw ValidationException::withMessages(["items.$index.manifest_id" => 'Pilih nomor BL/kontainer dari manifest kapal dan voyage yang dipilih.']);
            }
            $items[] = [
                'manifest_id' => $manifest->id,
                'nomor_bl' => $manifest->nomor_bl,
                'nomor_kontainer' => $manifest->nomor_kontainer,
                ...(($isTally || $isForklift) ? [] : ['tanggal_kirim' => $item['tanggal_kirim']]),
                ...($isForklift ? ['keterangan' => $item['keterangan'] ?? null] : []),
                'uraian' => Str::limit('BL: '.($manifest->nomor_bl ?: '-').' / Kontainer: '.($manifest->nomor_kontainer ?: '-'), 255, ''),
                'jumlah' => $isTally ? $item['jumlah'] : 1,
                'satuan' => $isTally ? ($item['satuan'] ?? null) : ($isForklift ? 'Pekerjaan' : 'Trip'), 'harga_satuan' => $item['harga_satuan'],
            ];
        }
        $request->merge(['items' => $items]);
    }

    private function prepareBuruhInvoice(Request $request): void
    {
        $isDeliveryTerminal = $request->input('jenis_biaya') === 'delivery_terminal';
        $rows = $request->input('items');
        if (is_array($rows)) {
            foreach ($rows as &$row) {
                if (is_array($row) && is_string($row['nomor_kontainer'] ?? null)) {
                    $row['nomor_kontainer'] = $this->normalizeBuruhContainer($row['nomor_kontainer']);
                }
            }
            unset($row);
            $request->merge(['items' => $rows]);
        }
        $input = $request->validate([
            'nama_kapal' => 'required|string|max:255', 'no_voyage' => 'required|string|max:255',
            'items' => $isDeliveryTerminal ? 'required|array|min:1' : 'required|array|min:1|max:50',
            'items.*.nomor_kontainer' => 'required|string|max:255|distinct',
            'items.*.harga_satuan' => 'required|numeric|min:0|max:999999999999.99|decimal:0,2',
        ]);
        $allowed = $this->buruhContainerOptions($input['nama_kapal'], $input['no_voyage'])->all();
        foreach ($input['items'] as $index => $item) {
            if (! in_array($item['nomor_kontainer'], $allowed, true)) {
                throw ValidationException::withMessages(["items.$index.nomor_kontainer" => 'Kontainer tidak berada pada kapal dan voyage yang dipilih.']);
            }
        }
        $request->merge(['items' => array_map(fn ($item) => [
            ...(in_array($request->input('jenis_biaya'), ['delivery_terminal', 'stripping'], true) ? ['nomor_kontainer' => $item['nomor_kontainer']] : []),
            'uraian' => $item['nomor_kontainer'], 'jumlah' => 1, 'satuan' => 'Kontainer', 'harga_satuan' => $item['harga_satuan'],
        ], $input['items'])]);
    }

    private function buruhVoyages()
    {
        return Manifest::query()->select('nama_kapal', 'no_voyage')
            ->whereNotNull('nama_kapal')->where('nama_kapal', '!=', '')
            ->whereNotNull('no_voyage')->where('no_voyage', '!=', '')
            ->distinct()->orderBy('nama_kapal')->orderByDesc('no_voyage')->get()
            ->map(fn ($row) => (object) ['nama_kapal' => $this->normalizeBuruhShip($row->nama_kapal), 'no_voyage' => strtoupper(trim($row->no_voyage))])
            ->unique(fn ($row) => $row->nama_kapal.'|'.$row->no_voyage)->values();
    }

    private function pelindoViewData(InvoiceAtb $invoice): array
    {
        if ($invoice->jenis_biaya !== 'pelindo') {
            return [];
        }
        $saved = $invoice->pelindo_data ?? [];
        return [
            ...app(BiayaKapalController::class)->pelindoFormData(),
            'pelindoSections' => $saved['input']['pelindo_sections'] ?? [],
            'pelindoAdjustment' => $saved['calculated']['adjustment'] ?? 0,
            'pelindoDefaultLokasi' => 'Jakarta',
            'biayaKapal' => (object) ($saved['calculated'] ?? []),
            'invoicePelindoJumlahUrl' => route('invoice-atb.pelindo-jumlah'),
            'invoicePelindoPenumpukanUrl' => route('invoice-atb.pelindo-penumpukan'),
            'invoicePelindoRcUrl' => route('invoice-atb.pelindo-rc'),
        ];
    }

    private function preparePelindoInvoice(Request $request): void
    {
        foreach (['pelindo_biaya_admin_nota', 'pelindo_adjustment'] as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => str_replace('.', '', $request->input($field))]);
            }
        }
        $input = $request->validate([
            'pelindo_sections' => ['required', 'array', 'min:1'],
            'pelindo_biaya_admin_nota' => ['nullable', 'integer', 'between:0,9999999999999'],
            'pelindo_adjustment' => ['nullable', 'integer', 'between:-9999999999999,9999999999999'],
            'pelindo_ppn_active' => ['nullable', 'boolean'],
            'pelindo_jumlah_palka' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
        ]);
        [$calculated, $details] = app(BiayaKapalController::class)->preparePelindoSections(
            $request, ['jenis_biaya' => 'pelindo', ...$input], true
        );
        $request->attributes->set('pelindo_data', ['input' => $input, 'calculated' => $calculated, 'details' => $details]);
        // Never trust a submitted price: use the same server quote as Biaya Kapal.
        $request->merge(['items' => [[
            'uraian' => 'Tagihan Pelindo - '.implode(', ', $calculated['nama_kapal']),
            'jumlah' => 1, 'satuan' => 'Tagihan', 'harga_satuan' => $calculated['nominal'],
        ]]]);
    }

    private function repairOptions()
    {
        return Mobil::orderBy('nomor_polisi')->get(['id', 'kode_no', 'nomor_polisi'])->map(fn ($unit) => [
            'id' => 'mobil:'.$unit->id, 'label' => 'Mobil - '.$unit->nomor_polisi.' ('.$unit->kode_no.')',
        ])->concat(AlatBerat::orderBy('nama')->get(['id', 'kode_alat', 'nama'])->map(fn ($unit) => [
            'id' => 'alat_berat:'.$unit->id, 'label' => 'Alat Berat - '.$unit->nama.' ('.$unit->kode_alat.')',
        ]))->values();
    }

    private function prepareRepairInvoice(Request $request): void
    {
        $input = $request->validate([
            'items' => 'required|array|min:1|max:50',
            'items.*.catatan_perbaikan' => 'nullable|string|max:2000',
            'items.*.unit' => ['required', 'string', 'distinct', 'regex:/^(mobil|alat_berat):[1-9][0-9]*$/'],
            'items.*.harga_satuan' => 'required|numeric|min:0.01|max:999999999999.99|decimal:0,2',
        ]);
        $options = $this->repairOptions()->keyBy('id');
        $items = [];
        foreach ($input['items'] as $index => $item) {
            if (! $options->has($item['unit'])) {
                throw ValidationException::withMessages(["items.$index.unit" => 'Pilih unit dari Master Mobil atau Master Alat Berat.']);
            }
            [$type, $id] = explode(':', $item['unit']);
            $items[] = [
                'mobil_id' => $type === 'mobil' ? (int) $id : null,
                'alat_berat_id' => $type === 'alat_berat' ? (int) $id : null,
                'uraian' => $options[$item['unit']]['label'], 'jumlah' => 1, 'satuan' => 'Unit',
                'harga_satuan' => $item['harga_satuan'],
                'catatan_perbaikan' => $item['catatan_perbaikan'] ?? null,
            ];
        }
        $request->merge(['items' => $items]);
    }

    private function prepareSalaryInvoice(Request $request): void
    {
        $input = $request->validate([
            'items' => 'required|array|min:1|max:50',
            'items.*.karyawan_tidak_tetap_id' => 'required|integer|distinct|exists:karyawan_tidak_tetaps,id',
            'items.*.harga_satuan' => 'required|numeric|min:0.01|max:999999999999.99|decimal:0,2',
        ]);
        $employees = KaryawanTidakTetap::whereIn('id', array_column($input['items'], 'karyawan_tidak_tetap_id'))->get()->keyBy('id');
        $request->merge(['items' => array_map(fn ($item) => [
            'karyawan_tidak_tetap_id' => (int) $item['karyawan_tidak_tetap_id'],
            'uraian' => $employees[$item['karyawan_tidak_tetap_id']]->nama_lengkap,
            'jumlah' => 1, 'satuan' => 'Karyawan', 'harga_satuan' => $item['harga_satuan'],
        ], $input['items'])]);
    }

    private function validated(Request $request): array
    {
        if (in_array($request->input('jenis_biaya'), ['trucking', 'forklift'], true)) {
            $this->prepareShipmentInvoice($request);
        }
        if ($request->input('jenis_biaya') === 'tally') {
            $this->prepareShipmentInvoice($request, true);
        }
        if ($request->input('jenis_biaya') === 'service_forklift') {
            $this->prepareRepairInvoice($request);
        }
        if ($request->input('jenis_biaya') === 'gaji_karyawan') {
            $this->prepareSalaryInvoice($request);
        }
        if (in_array($request->input('jenis_biaya'), ['buruh', 'delivery_terminal', 'stripping'], true)) {
            $this->prepareBuruhInvoice($request);
        }
        if ($request->input('jenis_biaya') === 'pelindo') {
            $this->preparePelindoInvoice($request);
        }
        $data = $request->validate([
            'jenis_biaya' => [$request->isMethod('post') ? 'required' : 'nullable', Rule::in(array_keys(InvoiceAtb::JENIS_BIAYA))],
            'nama_kapal' => ['exclude_unless:jenis_biaya,buruh,trucking,tally,forklift,delivery_terminal,stripping', 'required', 'string', 'max:255'],
            'no_voyage' => ['exclude_unless:jenis_biaya,buruh,trucking,tally,forklift,delivery_terminal,stripping', 'required', 'string', 'max:255'],
            'tanggal_transaksi' => ['required', 'date'],
            'penerima' => ['nullable', 'string', 'max:255'],
            'referensi' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'items' => $request->input('jenis_biaya') === 'delivery_terminal' ? ['required', 'array', 'min:1'] : ['required', 'array', 'min:1', 'max:50'],
            'items.*.manifest_id' => ['exclude_unless:jenis_biaya,trucking,tally,forklift', 'required', 'integer'],
            'items.*.nomor_bl' => ['exclude_unless:jenis_biaya,trucking,tally,forklift', 'nullable', 'string', 'max:255'],
            'items.*.nomor_kontainer' => ['exclude_unless:jenis_biaya,trucking,tally,forklift,delivery_terminal,stripping', 'nullable', 'string', 'max:255'],
            'items.*.keterangan' => ['exclude_unless:jenis_biaya,forklift', 'nullable', 'string', 'max:2000'],
            'items.*.tanggal_kirim' => ['exclude_unless:jenis_biaya,trucking', 'required', 'date_format:Y-m-d'],
            'items.*.karyawan_tidak_tetap_id' => ['exclude_unless:jenis_biaya,gaji_karyawan', 'required', 'integer', 'distinct', 'exists:karyawan_tidak_tetaps,id'],
            'items.*.catatan_perbaikan' => ['exclude_unless:jenis_biaya,service_forklift', 'nullable', 'string', 'max:2000'],
            'items.*.mobil_id' => ['exclude_unless:jenis_biaya,service_forklift', 'nullable', 'integer'],
            'items.*.alat_berat_id' => ['exclude_unless:jenis_biaya,service_forklift', 'nullable', 'integer'],
            'items.*.uraian' => ['required', 'string', 'max:255'],
            'items.*.jumlah' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99', 'decimal:0,2'],
            'items.*.satuan' => ['nullable', 'string', 'max:50'],
            'items.*.harga_satuan' => ['required', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
        ]);

        if (($data['jenis_biaya'] ?? null) === 'buruh' && ! $this->buruhManifestQuery($data['nama_kapal'], $data['no_voyage'])->exists()) {
            throw ValidationException::withMessages(['no_voyage' => 'Pilih voyage yang sesuai dengan kapal pada manifest.']);
        }
        $data['nama_kapal'] = isset($data['nama_kapal']) ? $this->normalizeBuruhShip($data['nama_kapal']) : null;
        $data['no_voyage'] = isset($data['no_voyage']) ? strtoupper(trim($data['no_voyage'])) : null;
        $data['status'] = 'terbit';
        $data['pelindo_data'] = $request->input('jenis_biaya') === 'pelindo' ? $request->attributes->get('pelindo_data') : null;

        return $data;
    }

    private function calculateItems(array $items): array
    {
        $calculated = array_map(function (array $item) {
            $subtotal = round((float) $item['jumlah'] * (float) $item['harga_satuan'], 2);
            if (! is_finite($subtotal) || $subtotal > 9999999999999.99) {
                throw ValidationException::withMessages(['items' => 'Subtotal rincian melebihi batas nominal.']);
            }
            $item['subtotal'] = $subtotal;

            return $item;
        }, $items);

        if (array_sum(array_column($calculated, 'subtotal')) > 9999999999999.99) {
            throw ValidationException::withMessages(['items' => 'Total transaksi melebihi batas nominal.']);
        }

        return $calculated;
    }

    private function validateTotal(array $data, array $items): void
    {
        if ($data['status'] === 'terbit' && array_sum(array_column($items, 'subtotal')) <= 0) {
            throw ValidationException::withMessages(['items' => 'Invoice terbit harus memiliki total lebih dari nol.']);
        }
    }

}

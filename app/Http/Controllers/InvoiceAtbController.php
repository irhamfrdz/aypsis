<?php

namespace App\Http\Controllers;

use App\Models\InvoiceAtb;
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
        $invoices = InvoiceAtb::query()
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
            'buruhVoyages' => $jenisBiaya === 'buruh' ? $this->buruhVoyages() : collect(),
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

            return $invoice;
        });

        return redirect()->route('invoice-atb.print', $invoice)->with('success', 'Invoice ATB berhasil dibuat.');
    }

    public function edit(InvoiceAtb $invoiceAtb)
    {
        $invoiceAtb->load('items');

        return view('invoice-atb.form', [
            'invoice' => $invoiceAtb,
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
            $invoice->update([
                ...$data,
                'total' => array_sum(array_column($items, 'subtotal')),
            ]);
            $invoice->items()->delete();
            $invoice->items()->createMany($items);
        });

        return redirect()->route('invoice-atb.index')->with('success', 'Invoice ATB berhasil diperbarui.');
    }

    public function destroy(InvoiceAtb $invoiceAtb)
    {
        DB::transaction(function () use ($invoiceAtb) {
            $invoice = InvoiceAtb::whereKey($invoiceAtb->id)->lockForUpdate()->firstOrFail();
            $invoice->delete();
        });

        return redirect()->route('invoice-atb.index')->with('success', 'Invoice ATB berhasil dihapus.');
    }

    public function print(InvoiceAtb $invoiceAtb)
    {
        $invoiceAtb->load('items');

        return view('invoice-atb.print', ['invoice' => $invoiceAtb]);
    }

    public function buruhContainers(Request $request)
    {
        $data = $request->validate(['nama_kapal' => 'required|string|max:255', 'no_voyage' => 'required|string|max:255']);
        return response()->json(Manifest::where('nama_kapal', $data['nama_kapal'])->where('no_voyage', $data['no_voyage'])
            ->whereNotNull('nomor_kontainer')->where('nomor_kontainer', '!=', '')
            ->select('nomor_kontainer')->distinct()->orderBy('nomor_kontainer')->pluck('nomor_kontainer'));
    }

    private function prepareBuruhInvoice(Request $request): void
    {
        $input = $request->validate([
            'nama_kapal' => 'required|string|max:255', 'no_voyage' => 'required|string|max:255',
            'items' => 'required|array|min:1|max:50',
            'items.*.nomor_kontainer' => 'required|string|max:255|distinct',
            'items.*.harga_satuan' => 'required|numeric|min:0|max:999999999999.99|decimal:0,2',
        ]);
        $allowed = Manifest::where('nama_kapal', $input['nama_kapal'])->where('no_voyage', $input['no_voyage'])->pluck('nomor_kontainer')->all();
        foreach ($input['items'] as $index => $item) {
            if (! in_array($item['nomor_kontainer'], $allowed, true)) {
                throw ValidationException::withMessages(["items.$index.nomor_kontainer" => 'Kontainer tidak berada pada kapal dan voyage yang dipilih.']);
            }
        }
        $request->merge(['items' => array_map(fn ($item) => [
            'uraian' => $item['nomor_kontainer'], 'jumlah' => 1, 'satuan' => 'Kontainer', 'harga_satuan' => $item['harga_satuan'],
        ], $input['items'])]);
    }

    private function buruhVoyages()
    {
        return Manifest::query()->select('nama_kapal', 'no_voyage')
            ->whereNotNull('nama_kapal')->where('nama_kapal', '!=', '')
            ->whereNotNull('no_voyage')->where('no_voyage', '!=', '')
            ->distinct()->orderBy('nama_kapal')->orderByDesc('no_voyage')->get();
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

    private function validated(Request $request): array
    {
        if ($request->input('jenis_biaya') === 'buruh') {
            $this->prepareBuruhInvoice($request);
        }
        if ($request->input('jenis_biaya') === 'pelindo') {
            $this->preparePelindoInvoice($request);
        }
        $data = $request->validate([
            'jenis_biaya' => [$request->isMethod('post') ? 'required' : 'nullable', Rule::in(array_keys(InvoiceAtb::JENIS_BIAYA))],
            'nama_kapal' => ['exclude_unless:jenis_biaya,buruh', 'required', 'string', 'max:255'],
            'no_voyage' => ['exclude_unless:jenis_biaya,buruh', 'required', 'string', 'max:255'],
            'tanggal_transaksi' => ['required', 'date'],
            'penerima' => ['nullable', 'string', 'max:255'],
            'referensi' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.uraian' => ['required', 'string', 'max:255'],
            'items.*.jumlah' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99', 'decimal:0,2'],
            'items.*.satuan' => ['nullable', 'string', 'max:50'],
            'items.*.harga_satuan' => ['required', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
        ]);

        if (($data['jenis_biaya'] ?? null) === 'buruh' && ! Manifest::where('nama_kapal', $data['nama_kapal'])->where('no_voyage', $data['no_voyage'])->exists()) {
            throw ValidationException::withMessages(['no_voyage' => 'Pilih voyage yang sesuai dengan kapal pada manifest.']);
        }
        $data['nama_kapal'] = $data['nama_kapal'] ?? null;
        $data['no_voyage'] = $data['no_voyage'] ?? null;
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

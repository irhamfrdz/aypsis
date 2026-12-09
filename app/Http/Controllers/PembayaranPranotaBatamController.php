<?php

namespace App\Http\Controllers;

use App\Models\Coa;
use App\Models\PembayaranPranotaBatam;
use App\Services\PembayaranPranotaBatamService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PembayaranPranotaBatamController extends Controller
{
    public function index(Request $request)
    {
        $payments = PembayaranPranotaBatam::with('bankCoa')->withCount('items')
            ->when($request->filled('search'), fn ($q) => $q->where('nomor_pembayaran', 'like', '%'.$request->string('search').'%'))
            ->latest('tanggal_pembayaran')->latest('id')->paginate(20)->withQueryString();

        return view('pembayaran-pranota-batam.index', compact('payments'));
    }

    public function create(Request $request, PembayaranPranotaBatamService $service)
    {
        return $this->paymentForm($request, $service);
    }

    private function paymentForm(Request $request, PembayaranPranotaBatamService $service, ?PembayaranPranotaBatam $payment = null)
    {
        $request->validate([
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => array_filter(['nullable', 'date_format:Y-m-d', $request->filled('start_date') ? 'after_or_equal:start_date' : null]),
        ]);
        $payment?->load(['items', 'akunItems']);
        $groups = [];
        foreach ($service::SOURCES as $type => [$model, $column, $label]) {
            $date = in_array($type, ['biaya_kapal', 'topup_bensin'], true) ? 'tanggal' : 'tanggal_pranota';
            $documents = $service->query($type)
                ->when($request->filled('start_date'), fn ($q) => $q->whereDate($date, '>=', $request->start_date))
                ->when($request->filled('end_date'), fn ($q) => $q->whereDate($date, '<=', $request->end_date))
                ->latest($date)->get();
            if ($payment) {
                $documents = $documents->merge($model::whereIn('id', $payment->items->pluck($column)->filter())->get())->unique('id');
            }
            $groups[$type] = ['label' => $label, 'documents' => $documents->map(fn ($source) => [
                'id' => $source->id,
                'number' => $type === 'biaya_kapal' ? $source->nomor_invoice : $source->nomor_pranota,
                'date' => $source->$date?->format('d/m/Y'),
                'recipient' => $type === 'topup_bensin' ? ($source->penerima?->nama_lengkap ?? $source->card?->nama_kartu ?? '-') : ($source->penerima ?? $source->vendor ?? $source->nama_vendor ?? '-'),
                'cents' => $service->subtotal($type, $source),
            ])];
        }
        $accounts = Coa::orderBy('nomor_akun')->get();
        $banks = $accounts->filter(fn ($a) => preg_match('/bank|kas/i', $a->tipe_akun.' '.$a->nama_akun));

        return view('pembayaran-pranota-batam.create', compact('groups', 'accounts', 'banks', 'payment'));
    }

    public function store(Request $request, PembayaranPranotaBatamService $service)
    {
        return $this->savePayment($request, $service);
    }

    private function savePayment(Request $request, PembayaranPranotaBatamService $service, ?PembayaranPranotaBatam $payment = null)
    {
        $rules = [
            'tanggal_pembayaran' => 'required|date_format:Y-m-d',
            'bank_coa_id' => 'required|integer|exists:akun_coa,id',
            'akun_items' => 'required|array|min:1|max:100',
            'akun_items.*.akun_coa_id' => 'required|integer|exists:akun_coa,id|different:bank_coa_id',
            'akun_items.*.nominal' => 'required|numeric|not_in:0|decimal:0,2|min:-9999999999999.99|max:9999999999999.99',
            'akun_items.*.keterangan' => 'nullable|string|max:255',
            'total_pembayaran' => 'required|numeric|gt:0|decimal:0,2',
            'total_dokumen' => 'required|numeric|min:0|decimal:0,2',
            'nomor_accurate' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string|max:5000',
        ];
        foreach (array_keys($service::SOURCES) as $type) {
            $rules[$type.'_ids'] = 'nullable|array';
            $rules[$type.'_ids.*'] = 'required|integer|distinct|min:1';
        }
        $data = $request->validate($rules);
        try {
            $payment = $service->pay($data, $payment);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Pembayaran gagal disimpan. Silakan muat ulang dan coba kembali.');
        }

        return redirect()->route('pembayaran-pranota-batam.show', $payment)->with('success', 'Pembayaran Pranota Batam berhasil disimpan.');
    }

    public function edit(Request $request, PembayaranPranotaBatam $pembayaranPranotaBatam, PembayaranPranotaBatamService $service)
    {
        return $this->paymentForm($request, $service, $pembayaranPranotaBatam);
    }

    public function update(Request $request, PembayaranPranotaBatam $pembayaranPranotaBatam, PembayaranPranotaBatamService $service)
    {
        return $this->savePayment($request, $service, $pembayaranPranotaBatam);
    }

    public function show(PembayaranPranotaBatam $pembayaranPranotaBatam)
    {
        $payment = $pembayaranPranotaBatam->load(['items', 'bankCoa', 'biayaCoa', 'akunItems.akunCoa']);

        return view('pembayaran-pranota-batam.show', compact('payment'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\MasterPricelistLangsirBatam;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MasterPricelistLangsirBatamController extends Controller
{
    public function index(Request $request)
    {
        $pricelists = MasterPricelistLangsirBatam::query()
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($q) => $q->where('dari', 'like', '%'.$request->q.'%')->orWhere('ke', 'like', '%'.$request->q.'%')->orWhere('keterangan', 'like', '%'.$request->q.'%')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->orderBy('mode')->orderBy('dari')->orderBy('ke')->orderBy('size')->orderBy('status_kontainer')
            ->paginate(20)->withQueryString();

        return view('master.pricelist-langsir-batam.index', compact('pricelists'));
    }

    public function create()
    {
        return view('master.pricelist-langsir-batam.form', ['pricelist' => new MasterPricelistLangsirBatam, 'editing' => false]);
    }

    public function store(Request $request)
    {
        MasterPricelistLangsirBatam::create($this->validateData($request) + ['created_by' => auth()->id(), 'updated_by' => auth()->id()]);

        return redirect()->route('master.pricelist-langsir-batam.index')->with('success', 'Pricelist Langsir Batam berhasil ditambahkan.');
    }

    public function edit(MasterPricelistLangsirBatam $pricelistLangsirBatam)
    {
        return view('master.pricelist-langsir-batam.form', ['pricelist' => $pricelistLangsirBatam, 'editing' => true]);
    }

    public function update(Request $request, MasterPricelistLangsirBatam $pricelistLangsirBatam)
    {
        $pricelistLangsirBatam->update($this->validateData($request, $pricelistLangsirBatam) + ['updated_by' => auth()->id()]);

        return redirect()->route('master.pricelist-langsir-batam.index')->with('success', 'Pricelist Langsir Batam berhasil diperbarui.');
    }

    public function destroy(MasterPricelistLangsirBatam $pricelistLangsirBatam)
    {
        $pricelistLangsirBatam->delete();

        return redirect()->route('master.pricelist-langsir-batam.index')->with('success', 'Pricelist Langsir Batam berhasil dihapus.');
    }

    private function validateData(Request $request, ?MasterPricelistLangsirBatam $pricelist = null): array
    {
        $data = $request->validate([
            'mode' => 'required|in:RUTE,OB',
            'dari' => 'required_if:mode,RUTE|nullable|string|max:100',
            'ke' => 'required_if:mode,RUTE|nullable|string|max:100',
            'size' => 'required|in:20FT,40FT,45FT,*',
            'status_kontainer' => 'required|in:FULL,EMPTY,*',
            'tarif' => 'required|integer|min:0|max:999999999999',
            'status' => 'required|in:aktif,non-aktif',
            'keterangan' => 'nullable|string|max:2000',
        ]);
        $route = $data['mode'] === 'OB' ? ['PELABUHAN', 'PELABUHAN'] : [strtoupper(trim($data['dari'])), strtoupper(trim($data['ke']))];
        sort($route, SORT_STRING);
        [$data['dari'], $data['ke']] = $route;
        if ($data['mode'] === 'RUTE' && $data['dari'] === '*' && $data['ke'] === '*') {
            throw \Illuminate\Validation\ValidationException::withMessages(['dari' => 'Salah satu lokasi rute harus ditentukan.']);
        }

        $unique = Rule::unique('master_pricelist_langsir_batams', 'status_kontainer')
            ->where(fn ($query) => $query->where('mode', $data['mode'])->where('dari', $data['dari'])->where('ke', $data['ke'])->where('size', $data['size']));
        if ($pricelist) {
            $unique->ignore($pricelist->id);
        }
        validator($data, ['status_kontainer' => [$unique]], ['status_kontainer.unique' => 'Pricelist untuk rute, ukuran dan status kontainer ini sudah ada.'])->validate();

        return $data;
    }
}

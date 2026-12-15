<?php

namespace App\Http\Controllers;

use App\Exports\KodeNomorExport;
use App\Models\KodeNomor;
use App\Models\TipeAkun;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class KodeNomorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $kodeNomors = $this->filteredQuery($request)->paginate(15)->withQueryString();

        return view('master.kode-nomor.index', compact('kodeNomors'));
    }

    public function export(Request $request)
    {
        return Excel::download(
            new KodeNomorExport($this->filteredQuery($request)),
            'master_kode_nomor_'.now()->format('Ymd_His').'.xlsx'
        );
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = KodeNomor::query();
        $search = $request->query('search');

        if (is_string($search) && $search !== '') {
            $query->where('kode', 'like', '%'.$search.'%')
                ->orWhere('catatan', 'like', '%'.$search.'%');
        }

        return $query->orderBy('kode');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $tipeAkuns = TipeAkun::orderBy('tipe_akun')->get();

        return view('master.kode-nomor.create', compact('tipeAkuns'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'kode' => 'required|string|max:50|unique:kode_nomor,kode',
            'catatan' => 'nullable|string|max:1000',
        ]);

        KodeNomor::create($request->all());

        return redirect()->route('master.kode-nomor.index')
            ->with('success', 'Kode Nomor berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(KodeNomor $kodeNomor)
    {
        return view('master.kode-nomor.show', compact('kodeNomor'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(KodeNomor $kodeNomor)
    {
        $tipeAkuns = TipeAkun::orderBy('tipe_akun')->get();

        return view('master.kode-nomor.edit', compact('kodeNomor', 'tipeAkuns'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, KodeNomor $kodeNomor)
    {
        $request->validate([
            'kode' => ['required', 'string', 'max:50', Rule::unique('kode_nomor')->ignore($kodeNomor->id)],
            'catatan' => 'nullable|string|max:1000',
        ]);

        $kodeNomor->update($request->all());

        return redirect()->route('master.kode-nomor.index')
            ->with('success', 'Kode Nomor berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(KodeNomor $kodeNomor)
    {
        $kodeNomor->delete();

        return redirect()->route('master.kode-nomor.index')
            ->with('success', 'Kode Nomor berhasil dihapus.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Exports\MasterNamaBarangAmprahanExport;
use App\Imports\MasterNamaBarangAmprahanImport;
use App\Models\MasterNamaBarangAmprahan;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class MasterNamaBarangAmprahanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = MasterNamaBarangAmprahan::query();

        if ($request->has('search') && ! empty($request->search)) {
            $searchTerm = $request->search;
            $query->where('nama_barang', 'LIKE', '%'.$searchTerm.'%');
        }

        $barangAmprahans = $query->latest()->paginate(15);

        return view('master-nama-barang-amprahan.index', compact('barangAmprahans'));
    }

    /**
     * Export data to Excel.
     */
    public function export(Request $request)
    {
        $filters = [
            'search' => $request->search,
        ];

        return Excel::download(new MasterNamaBarangAmprahanExport($filters), 'master_nama_barang_amprahan_'.date('YmdHis').'.xlsx');
    }

    /**
     * Import data from Excel.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
        ]);

        try {
            Excel::import(new MasterNamaBarangAmprahanImport, $request->file('file'));

            return redirect()->route('master.nama-barang-amprahan.index')
                ->with('success', 'Data Barang Amprahan berhasil diimport.');
        } catch (\Exception $e) {
            return redirect()->route('master.nama-barang-amprahan.index')
                ->with('error', 'Terjadi kesalahan saat import data: '.$e->getMessage());
        }
    }

    /**
     * Download import template.
     */
    public function downloadTemplate()
    {
        $headers = ['nama_barang', 'status', 'kategori'];
        $data = [
            ['Ban Dalam', 'active', 'ban-velg'],
            ['Lampu Loading', 'active', 'kelistrikan'],
        ];

        $filename = 'template_import_barang_amprahan.xlsx';

        return Excel::download(new class($headers, $data) implements \Maatwebsite\Excel\Concerns\FromArray
        {
            private $headers;

            private $data;

            public function __construct($headers, $data)
            {
                $this->headers = $headers;
                $this->data = $data;
            }

            public function array(): array
            {
                return array_merge([$this->headers], $this->data);
            }
        }, $filename);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('master-nama-barang-amprahan.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama_barang' => 'required|string|max:255|unique:master_nama_barang_amprahans,nama_barang',
            'kategori' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(config('amprahan_categories')))],
            'status' => 'required|in:active,inactive',
        ]);

        MasterNamaBarangAmprahan::create($request->all());

        return redirect()->route('master.nama-barang-amprahan.index')
            ->with('success', 'Barang Amprahan berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $barangAmprahan = MasterNamaBarangAmprahan::findOrFail($id);

        return view('master-nama-barang-amprahan.edit', compact('barangAmprahan'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $barangAmprahan = MasterNamaBarangAmprahan::findOrFail($id);

        $request->validate([
            'nama_barang' => 'required|string|max:255|unique:master_nama_barang_amprahans,nama_barang,'.$id,
            'kategori' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(config('amprahan_categories')))],
            'status' => 'required|in:active,inactive',
        ]);

        $barangAmprahan->update($request->all());

        return redirect()->route('master.nama-barang-amprahan.index')
            ->with('success', 'Barang Amprahan berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $barangAmprahan = MasterNamaBarangAmprahan::findOrFail($id);
        $barangAmprahan->delete();

        return redirect()->route('master.nama-barang-amprahan.index')
            ->with('success', 'Barang Amprahan berhasil dihapus.');
    }
}

@extends('layouts.app')

@section('title', 'Master Pricelist Labuh Tambat')
@section('page_title', 'Master Pricelist Labuh Tambat')

@section('content')
<div class="container mx-auto px-4 py-6">
    {{-- Header --}}
    <div class="bg-gradient-to-r from-blue-600 to-blue-700 rounded-lg shadow-lg px-6 py-4 mb-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center">
                <i class="fas fa-anchor mr-3 text-white text-2xl"></i>
                <div>
                    <h1 class="text-2xl font-bold text-white">Master Pricelist Labuh Tambat</h1>
                    <p class="text-blue-100 text-sm">Kelola data pricelist labuh tambat</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('master-pricelist-labuh-tambat-create')
                <a href="{{ route('master.master-pricelist-labuh-tambat.create') }}" class="inline-flex items-center px-4 py-2 bg-white bg-opacity-20 hover:bg-opacity-30 text-white text-sm font-medium rounded-md transition">
                    <i class="fas fa-plus mr-2"></i>Tambah Pricelist
                </a>
                @endcan
                @can('master-pricelist-labuh-tambat-view')
                <a href="{{ route('master.master-pricelist-labuh-tambat.export-template') }}" class="inline-flex items-center px-4 py-2 bg-white bg-opacity-20 hover:bg-opacity-30 text-white text-sm font-medium rounded-md transition">
                    <i class="fas fa-download mr-2"></i>Download Template Excel
                </a>
                @endcan
                @can('master-pricelist-labuh-tambat-create')
                <button type="button" aria-haspopup="dialog" aria-controls="labuh-tambat-import-modal" onclick="document.getElementById('labuh-tambat-import-modal').showModal()" class="inline-flex items-center px-4 py-2 bg-white bg-opacity-20 hover:bg-opacity-30 text-white text-sm font-medium rounded-md transition">
                    <i class="fas fa-upload mr-2"></i>Import Excel
                </button>
                @endcan
            </div>
        </div>
    </div>

    {{-- Alert Messages --}}
    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <i class="fas fa-check-circle mr-2"></i>
            {{ session('success') }}
        </div>
    @endif

    @can('master-pricelist-labuh-tambat-create')
    <dialog id="labuh-tambat-import-modal" aria-labelledby="labuh-tambat-import-title" class="fixed inset-x-0 top-20 bottom-auto mx-auto mt-0 w-96 max-w-[calc(100%-2rem)] rounded-md border bg-white p-5 shadow-lg backdrop:bg-gray-600/50">
        <div class="flex items-center justify-between mb-4">
            <h3 id="labuh-tambat-import-title" class="text-lg font-medium text-gray-900">Import Data Excel</h3>
            <button type="button" aria-label="Tutup" onclick="this.closest('dialog').close()" class="text-2xl text-gray-400 hover:text-gray-600">&times;</button>
        </div>

        <form action="{{ route('master.master-pricelist-labuh-tambat.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label for="labuh-tambat-excel" class="block text-sm font-medium text-gray-700 mb-2">Pilih File Excel</label>
                <input type="file" id="labuh-tambat-excel" name="file" accept=".xlsx,.xls" required class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                <p class="mt-1 text-sm text-gray-500">Gunakan file .xlsx atau .xls dengan ukuran maksimal 5 MB.</p>
            </div>
            <div class="p-4 bg-blue-50 rounded-lg text-xs text-blue-700">
                <h4 class="text-sm font-medium text-blue-800 mb-2">Format Kolom</h4>
                <p class="font-mono bg-white p-2 rounded border">nama_agen, nama_kapal, harga, lokasi, keterangan, is_active</p>
                <p class="mt-2">Isi harga sebagai angka, lokasi dengan Jakarta, Batam, atau Pinang, dan nama kapal sesuai master atau SEMUA KAPAL. Isi is_active dengan 1 untuk aktif atau 0 untuk nonaktif. Jika kosong, tarif baru berstatus aktif.</p>
            </div>
            @error('file')
                <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
            @enderror
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="this.closest('dialog').close()" class="px-3 py-1 bg-gray-300 text-gray-700 rounded text-sm hover:bg-gray-400">Batal</button>
                <button type="submit" class="px-3 py-1 bg-blue-600 text-white rounded text-sm hover:bg-blue-700">Import Data</button>
            </div>
        </form>
    </dialog>
    @if($errors->has('file'))
        <script>document.getElementById('labuh-tambat-import-modal').showModal();</script>
    @endif
    @endcan

    {{-- Filter Section --}}
    <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
        <form method="GET" action="{{ route('master.master-pricelist-labuh-tambat.index') }}">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                {{-- Search --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Pencarian</label>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Nama agen, lokasi, keterangan..."
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                {{-- Lokasi Filter --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Lokasi</label>
                    <select name="lokasi" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Lokasi</option>
                        <option value="Jakarta" {{ request('lokasi') == 'Jakarta' ? 'selected' : '' }}>Jakarta</option>
                        <option value="Batam" {{ request('lokasi') == 'Batam' ? 'selected' : '' }}>Batam</option>
                        <option value="Pinang" {{ request('lokasi') == 'Pinang' ? 'selected' : '' }}>Pinang</option>
                    </select>
                </div>

                {{-- Per Page --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Per Halaman</label>
                    <select name="per_page" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="10" {{ request('per_page') == 10 ? 'selected' : '' }}>10</option>
                        <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                        <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                        <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-between items-center mt-4">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition duration-200">
                    <i class="fas fa-search mr-2"></i>Filter
                </button>
                <a href="{{ route('master.master-pricelist-labuh-tambat.index') }}" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-md transition duration-200">
                    <i class="fas fa-times mr-2"></i>Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Table Section --}}
    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full table-auto">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Agen</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Kapal</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Harga</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lokasi</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Keterangan</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($pricelists as $key => $pricelist)
                    <tr class="hover:bg-gray-50 transition duration-150">
                        <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ $pricelists->firstItem() + $key }}
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                            {{ $pricelist->nama_agen }}
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ $pricelist->nama_kapal }}
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                            Rp {{ number_format($pricelist->harga, 2, ',', '.') }}
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ $pricelist->lokasi ?? '-' }}
                        </td>
                        <td class="px-4 py-4 text-sm text-gray-900">
                            {{ Str::limit($pricelist->keterangan ?? '-', 50) }}
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm">
                            @if($pricelist->is_active)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    <i class="fas fa-check-circle mr-1"></i>Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                    <i class="fas fa-times-circle mr-1"></i>Tidak Aktif
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex items-center space-x-2">
                                @can('master-pricelist-labuh-tambat-update')
                                <a href="{{ route('master.master-pricelist-labuh-tambat.edit', $pricelist->id) }}" 
                                   class="text-blue-600 hover:text-blue-900 transition duration-150"
                                   title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                @endcan
                                @can('master-pricelist-labuh-tambat-delete')
                                <form action="{{ route('master.master-pricelist-labuh-tambat.destroy', $pricelist->id) }}" 
                                      method="POST" 
                                      class="inline"
                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="text-red-600 hover:text-red-900 transition duration-150"
                                            title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                            <i class="fas fa-inbox text-4xl mb-2"></i>
                            <p>Tidak ada data pricelist labuh tambat</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($pricelists->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">
            {{ $pricelists->links() }}
        </div>
        @endif
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Pricelist Langsir Batam')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-gray-900">Pricelist Langsir Batam</h1>
        @can('master-pricelist-langsir-batam-create')
            <a href="{{ route('master.pricelist-langsir-batam.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"><i class="fas fa-plus mr-1"></i> Tambah Pricelist</a>
        @endcan
    </div>
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif
    <form method="GET" class="flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 bg-white p-4">
        <div class="flex-1 min-w-48">
            <label for="q" class="block text-sm font-medium text-gray-700">Cari rute atau keterangan</label>
            <input id="q" name="q" value="{{ request('q') }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm" placeholder="SRIMAS, TPK/RTG...">
        </div>
        <div>
            <label for="status" class="block text-sm font-medium text-gray-700">Status Pricelist</label>
            <select id="status" name="status" class="mt-1 rounded-lg border-gray-300 text-sm">
                <option value="">Semua</option>
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                <option value="non-aktif" @selected(request('status') === 'non-aktif')>Tidak aktif</option>
            </select>
        </div>
        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Filter</button>
        <a href="{{ route('master.pricelist-langsir-batam.index') }}" class="rounded-lg border px-4 py-2 text-sm">Reset</a>
    </form>
    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Rute / Jenis</th><th class="px-4 py-3">Ukuran</th><th class="px-4 py-3">Status Kontainer</th><th class="px-4 py-3 text-right">Tarif</th><th class="px-4 py-3">Status Pricelist</th><th class="px-4 py-3">Keterangan</th><th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($pricelists as $item)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $item->mode === 'OB' ? 'OB Dalam Pelabuhan' : ($item->dari === '*' ? 'Semua lokasi' : $item->dari).' ↔ '.$item->ke }}</td>
                        <td class="px-4 py-3">{{ $item->size === '*' ? 'Semua' : $item->size }}</td>
                        <td class="px-4 py-3">{{ $item->status_kontainer === '*' ? 'Semua' : $item->status_kontainer }}</td>
                        <td class="px-4 py-3 text-right font-semibold text-indigo-700">Rp {{ number_format($item->tarif, 0, ',', '.') }}</td>
                        <td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs {{ $item->status === 'aktif' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">{{ $item->status === 'aktif' ? 'Aktif' : 'Tidak aktif' }}</span></td>
                        <td class="px-4 py-3">{{ $item->keterangan ?: '-' }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @can('master-pricelist-langsir-batam-update')
                                <a href="{{ route('master.pricelist-langsir-batam.edit', $item) }}" class="mr-3 font-medium text-indigo-600">Edit</a>
                            @endcan
                            @can('master-pricelist-langsir-batam-delete')
                                <form method="POST" class="inline" action="{{ route('master.pricelist-langsir-batam.destroy', $item) }}" onsubmit="return confirm('Hapus pricelist ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="font-medium text-red-600">Hapus</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-gray-500">Belum ada pricelist Langsir Batam.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t px-4 py-3">{{ $pricelists->links() }}</div>
    </div>
</div>
@endsection

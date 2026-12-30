@extends('layouts.app')

@section('title', 'OB Palka/Pipa')

@section('content')
<div class="p-6">
    <div class="mb-6 flex items-center justify-between gap-3">
        <h1 class="text-xl font-semibold text-gray-800">OB Palka/Pipa</h1>
        @can('ob-palka-pipa-create')
            <a href="{{ route('ob-palka-pipa.create') }}" class="rounded-lg bg-purple-600 px-4 py-2 text-sm font-medium text-white hover:bg-purple-700">Tambah OB Palka/Pipa</a>
        @endcan
    </div>
    @if(session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800" role="status">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
            <ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <div class="overflow-hidden rounded-lg border bg-white shadow-sm">
        <form method="GET" action="{{ route('ob-palka-pipa.index') }}" class="grid gap-4 border-b bg-gray-50 p-4 md:grid-cols-2 xl:grid-cols-5">
            <div>
                <label for="jenis" class="mb-1 block text-xs font-medium">Jenis</label>
                <select id="jenis" name="jenis" class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="">Semua Jenis</option>
                    @foreach(\App\Models\ObPalkaPipa::JENIS as $key => $label)
                        <option value="{{ $key }}" @selected(request('jenis') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div><label for="tanggal-dari" class="mb-1 block text-xs font-medium">Tanggal Dari</label><input id="tanggal-dari" name="tanggal_dari" type="date" value="{{ request('tanggal_dari') }}" class="w-full rounded-lg border-gray-300 text-sm"></div>
            <div><label for="tanggal-sampai" class="mb-1 block text-xs font-medium">Tanggal Sampai</label><input id="tanggal-sampai" name="tanggal_sampai" type="date" value="{{ request('tanggal_sampai') }}" class="w-full rounded-lg border-gray-300 text-sm"></div>
            <div><label for="search" class="mb-1 block text-xs font-medium">Pencarian</label><input id="search" name="search" maxlength="255" value="{{ request('search') }}" placeholder="Kapal, voyage, supir, plat..." class="w-full rounded-lg border-gray-300 text-sm"></div>
            <div class="flex items-end gap-2">
                <button class="rounded-lg bg-purple-600 px-4 py-2 text-sm text-white hover:bg-purple-700">Filter</button>
                <a href="{{ route('ob-palka-pipa.index') }}" class="rounded-lg border bg-white px-4 py-2 text-sm">Reset</a>
            </div>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b bg-gray-50 text-left text-xs uppercase text-gray-600">
                    <tr>
                        @foreach(['No.', 'Tanggal', 'Jenis', 'Kapal / Voyage', 'Supir / Nomor Polisi', 'Asal / Tujuan', 'Jumlah', 'Tarif', 'Total', 'Keterangan', 'Aksi'] as $label)
                            <th class="whitespace-nowrap px-4 py-3">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($records as $record)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">{{ $records->firstItem() + $loop->index }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $record->tanggal->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">{{ \App\Models\ObPalkaPipa::JENIS[$record->jenis] }}</td>
                            <td class="px-4 py-3"><div>{{ $record->nama_kapal }}</div><div class="text-xs text-gray-500">{{ $record->no_voyage }}</div></td>
                            <td class="px-4 py-3"><div>{{ $record->nama_supir }}</div><div class="text-xs text-gray-500">{{ $record->nomor_polisi }}</div></td>
                            <td class="px-4 py-3"><div>{{ $record->asal }}</div><div class="text-xs text-gray-500">Ke: {{ $record->tujuan }}</div></td>
                            <td class="px-4 py-3 text-right">{{ number_format((float) $record->jumlah, 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">Rp {{ number_format((float) $record->tarif, 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-semibold">Rp {{ number_format((float) $record->total, 2, ',', '.') }}</td>
                            <td class="px-4 py-3"><div class="min-w-40 whitespace-pre-wrap break-words">{{ $record->keterangan ?: '-' }}</div></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @can('ob-palka-pipa-update')<a href="{{ route('ob-palka-pipa.edit', $record) }}" class="text-purple-700 hover:underline">Edit</a>@endcan
                                    @can('ob-palka-pipa-delete')
                                        <form method="POST" action="{{ route('ob-palka-pipa.destroy', $record) }}" onsubmit="return confirm('Hapus data OB Palka/Pipa ini?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-700 hover:underline">Hapus</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="p-8 text-center text-gray-500">Tidak ada data OB Palka/Pipa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t p-4 text-right font-semibold">Total sesuai filter: Rp {{ number_format((float) $total, 2, ',', '.') }}</div>
        <div class="border-t p-4">{{ $records->links() }}</div>
    </div>
</div>
@endsection

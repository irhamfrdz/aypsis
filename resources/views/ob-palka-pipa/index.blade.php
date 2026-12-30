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
                <label for="jenis" class="mb-1 block text-xs font-medium">Jenis Barang</label>
                <select id="jenis" name="jenis" class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="">Semua Jenis Barang</option>
                    @foreach(\App\Models\ObPalkaPipa::JENIS as $key => $label)
                        <option value="{{ $key }}" @selected(request('jenis') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div><label for="tanggal-dari" class="mb-1 block text-xs font-medium">Tanggal Dari</label><input id="tanggal-dari" name="tanggal_dari" type="date" value="{{ request('tanggal_dari') }}" class="w-full rounded-lg border-gray-300 text-sm"></div>
            <div><label for="tanggal-sampai" class="mb-1 block text-xs font-medium">Tanggal Sampai</label><input id="tanggal-sampai" name="tanggal_sampai" type="date" value="{{ request('tanggal_sampai') }}" class="w-full rounded-lg border-gray-300 text-sm"></div>
            <div><label for="search" class="mb-1 block text-xs font-medium">Pencarian</label><input id="search" name="search" maxlength="255" value="{{ request('search') }}" placeholder="Kartu OB, supir, plat, lokasi..." class="w-full rounded-lg border-gray-300 text-sm"></div>
            <div class="flex items-end gap-2">
                <button class="rounded-lg bg-purple-600 px-4 py-2 text-sm text-white hover:bg-purple-700">Filter</button>
                <a href="{{ route('ob-palka-pipa.index') }}" class="rounded-lg border bg-white px-4 py-2 text-sm">Reset</a>
            </div>
        </form>
        @can('ob-palka-pipa-update')
            <div id="ob-selection-bar" hidden>
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-purple-100 bg-purple-50 px-4 py-3">
                    <p class="text-sm font-medium text-purple-800" role="status"><span id="ob-selected-count">0</span> transaksi dipilih · <span id="ob-selected-total" class="tabular-nums">Rp 0</span></p>
                    <button id="ob-open-pranota" type="button" class="min-h-[44px] rounded-lg bg-purple-600 px-4 py-2 text-sm font-semibold text-white hover:bg-purple-700 focus-visible:ring-2 focus-visible:ring-purple-500 focus-visible:ring-offset-2">Masukkan Pranota</button>
                </div>
            </div>
        @endcan
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b bg-gray-50 text-left text-xs uppercase text-gray-600">
                    <tr>
                        @can('ob-palka-pipa-update')
                            <th class="px-4 py-3"><input type="checkbox" id="ob-select-all" aria-label="Pilih semua transaksi yang tersedia di halaman ini" class="h-5 w-5 rounded border-gray-300 text-purple-600 focus:ring-purple-500"></th>
                        @endcan
                        @foreach(['No.', 'Tanggal', 'Nomor Kartu OB', 'Jenis Barang', 'Supir / Nomor Polisi', 'Asal / Tujuan', 'Jumlah', 'Tarif', 'Total', 'Keterangan', 'Pranota', 'Aksi'] as $label)
                            <th class="whitespace-nowrap px-4 py-3">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($records as $record)
                        <tr class="hover:bg-gray-50">
                            @can('ob-palka-pipa-update')
                                <td class="px-4 py-3">
                                    <input type="checkbox" value="{{ $record->id }}" class="ob-row-checkbox h-5 w-5 rounded border-gray-300 text-purple-600 focus:ring-purple-500 disabled:opacity-40" aria-label="Pilih transaksi OB #{{ $record->id }}" @disabled($record->pranota_ob_palka_pipa_id || (float) $record->total <= 0)>
                                </td>
                            @endcan
                            <td class="px-4 py-3">{{ $records->firstItem() + $loop->index }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $record->tanggal->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $record->no_kartu_ob ?? '-' }}</td>
                            <td class="px-4 py-3">{{ \App\Models\ObPalkaPipa::JENIS[$record->jenis] }}</td>
                            <td class="px-4 py-3"><div>{{ $record->nama_supir }}</div><div class="text-xs text-gray-500">{{ $record->nomor_polisi }}</div></td>
                            <td class="px-4 py-3"><div>{{ $record->asal }}</div><div class="text-xs text-gray-500">Ke: {{ $record->tujuan }}</div></td>
                            <td class="px-4 py-3 text-right">{{ number_format((float) $record->jumlah, 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">Rp {{ number_format((float) $record->tarif, 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-semibold">Rp {{ number_format((float) $record->total, 2, ',', '.') }}</td>
                            <td class="px-4 py-3"><div class="min-w-40 whitespace-pre-wrap break-words">{{ $record->keterangan ?: '-' }}</div></td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if($record->pranota)
                                    <span class="text-xs font-semibold text-purple-700">{{ $record->pranota->nomor_pranota }}</span>
                                    <div class="mt-1 text-xs text-gray-500">{{ $record->pranota->tanggal->format('d/m/Y') }}</div>
                                @else
                                    <span class="text-xs text-gray-400">Belum masuk pranota</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($record->pranota_ob_palka_pipa_id)
                                    <span class="text-xs text-gray-400">Terkunci</span>
                                @else
                                <div class="flex items-center gap-3">
                                    @can('ob-palka-pipa-update')<a href="{{ route('ob-palka-pipa.edit', $record) }}" class="text-purple-700 hover:underline">Edit</a>@endcan
                                    @can('ob-palka-pipa-delete')
                                        <form method="POST" action="{{ route('ob-palka-pipa.destroy', $record) }}" onsubmit="return confirm('Hapus data OB Palka/Pipa ini?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-700 hover:underline">Hapus</button>
                                        </form>
                                    @endcan
                                </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()?->can('ob-palka-pipa-update') ? 13 : 12 }}" class="p-8 text-center text-gray-500">Tidak ada data OB Palka/Pipa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t p-4 text-right font-semibold">Total sesuai filter: Rp {{ number_format((float) $total, 2, ',', '.') }}</div>
        <div class="border-t p-4">{{ $records->links() }}</div>
    </div>
</div>
@can('ob-palka-pipa-update')
    @include('ob-palka-pipa._pranota-modal')
@endcan
@endsection

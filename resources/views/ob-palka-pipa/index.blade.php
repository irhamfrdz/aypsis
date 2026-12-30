@extends('layouts.app')

@section('title', 'OB Palka/Pipa')

@section('content')
<div class="mx-auto max-w-screen-2xl px-4 py-6 sm:px-6 lg:py-8">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="mb-1 text-xs font-semibold uppercase tracking-widest text-purple-600">Aktivitas Kapal</p>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">OB Palka/Pipa</h1>
            <p class="mt-2 text-sm leading-6 text-slate-500">Kelola transaksi pengangkutan dan susun pranota dari transaksi terpilih.</p>
        </div>
        @can('ob-palka-pipa-create')
            <a href="{{ route('ob-palka-pipa.create') }}" class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg bg-purple-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-purple-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-purple-500 focus-visible:ring-offset-2"><span aria-hidden="true">+</span> Tambah OB Palka/Pipa</a>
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
    <div class="mb-6 grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Transaksi sesuai filter</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">{{ number_format($records->total(), 0, ',', '.') }} <span class="text-sm font-normal text-slate-400">transaksi</span></p>
        </div>
        <div class="rounded-xl border border-purple-100 bg-purple-50 px-5 py-4">
            <p class="text-xs font-medium text-purple-700">Total biaya sesuai filter</p>
            <p class="mt-2 break-words text-2xl font-bold tracking-tight text-purple-950 tabular-nums">Rp {{ number_format((float) $total, 2, ',', '.') }}</p>
        </div>
    </div>
    <div class="mb-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="mb-4 text-sm font-semibold text-slate-900">Filter transaksi</h2>
        <form id="ob-filter-form" method="GET" action="{{ route('ob-palka-pipa.index') }}" class="grid items-end gap-4 sm:grid-cols-2 xl:grid-cols-12">
            <div class="xl:col-span-2">
                <label for="jenis" class="mb-1 block text-xs font-medium">Jenis Barang</label>
                <select id="jenis" name="jenis" class="min-h-[44px] w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-purple-500 focus:ring-purple-500">
                    <option value="">Semua Jenis Barang</option>
                    @foreach(\App\Models\ObPalkaPipa::JENIS as $key => $label)
                        <option value="{{ $key }}" @selected(request('jenis') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="xl:col-span-2"><label for="tanggal-dari" class="mb-1 block text-xs font-medium">Tanggal Dari</label><input id="tanggal-dari" name="tanggal_dari" type="date" value="{{ request('tanggal_dari') }}" class="min-h-[44px] w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-purple-500 focus:ring-purple-500"></div>
            <div class="xl:col-span-2"><label for="tanggal-sampai" class="mb-1 block text-xs font-medium">Tanggal Sampai</label><input id="tanggal-sampai" name="tanggal_sampai" type="date" value="{{ request('tanggal_sampai') }}" class="min-h-[44px] w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-purple-500 focus:ring-purple-500"></div>
            <div class="xl:col-span-3"><label for="search" class="mb-1 block text-xs font-medium">Pencarian</label><input id="search" name="search" maxlength="255" value="{{ request('search') }}" placeholder="Kartu OB, supir, plat, lokasi..." class="min-h-[44px] w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm placeholder:text-slate-400 focus:border-purple-500 focus:ring-purple-500"></div>
            <div class="flex items-end gap-2 sm:col-span-2 xl:col-span-3">
                <button class="min-h-[44px] flex-1 rounded-lg bg-purple-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-purple-700 focus-visible:ring-2 focus-visible:ring-purple-500 focus-visible:ring-offset-2">Terapkan</button>
                <a href="{{ route('ob-palka-pipa.index') }}" class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-purple-500">Reset</a>
            </div>
        </form>
    </div>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Daftar transaksi</h2>
            <div class="flex flex-wrap items-center gap-3">
                @can('ob-palka-pipa-update')<p class="text-xs text-slate-500">Centang transaksi yang belum masuk pranota untuk diproses.</p>@endcan
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <label for="ob-per-page">Tampilkan</label>
                    <select id="ob-per-page" name="per_page" form="ob-filter-form" onchange="this.form.requestSubmit()" class="min-h-[44px] rounded-lg border border-slate-300 bg-white py-2 pl-3 pr-8 text-sm text-slate-700 focus:border-purple-500 focus:ring-purple-500">
                        @foreach([10, 20, 50, 100] as $perPage)
                            <option value="{{ $perPage }}" @selected($records->perPage() === $perPage)>{{ $perPage }}</option>
                        @endforeach
                    </select>
                    <span>data per halaman</span>
                </div>
            </div>
        </div>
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
                <thead class="border-b border-slate-200 bg-slate-50 text-left text-[11px] uppercase tracking-wider text-slate-500">
                    <tr>
                        @can('ob-palka-pipa-update')
                            <th class="px-4 py-3"><input type="checkbox" id="ob-select-all" aria-label="Pilih semua transaksi yang tersedia di halaman ini" class="h-5 w-5 rounded border-gray-300 text-purple-600 focus:ring-purple-500"></th>
                        @endcan
                        @foreach(['No.', 'Transaksi', 'Jenis Barang', 'Supir / Kendaraan', 'Rute', 'Biaya', 'Keterangan', 'Pranota', 'Aksi'] as $label)
                            <th scope="col" class="whitespace-nowrap px-4 py-3 font-semibold {{ $label === 'Biaya' ? 'text-right' : '' }}">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($records as $record)
                        <tr class="align-top transition-colors hover:bg-slate-50">
                            @can('ob-palka-pipa-update')
                                <td class="px-4 py-3">
                                    <input type="checkbox" value="{{ $record->id }}" class="ob-row-checkbox h-5 w-5 rounded border-gray-300 text-purple-600 focus:ring-purple-500 disabled:opacity-40" aria-label="Pilih transaksi OB #{{ $record->id }}" @disabled($record->pranota_ob_palka_pipa_id || (float) $record->total <= 0)>
                                </td>
                            @endcan
                            <td class="px-4 py-4 text-xs text-slate-400 tabular-nums">{{ $records->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-4"><div class="max-w-40 break-words font-semibold text-slate-900">{{ $record->no_kartu_ob ?: 'OB #'.$record->id }}</div><div class="mt-1 whitespace-nowrap text-xs text-slate-500">{{ $record->tanggal->format('d/m/Y') }}</div></td>
                            <td class="px-4 py-4"><span class="inline-flex rounded-md px-2 py-1 text-xs font-medium {{ $record->jenis === 'palka' ? 'bg-purple-50 text-purple-700' : 'bg-sky-50 text-sky-700' }}">{{ \App\Models\ObPalkaPipa::JENIS[$record->jenis] }}</span></td>
                            <td class="px-4 py-4"><div class="min-w-32 font-medium text-slate-800">{{ $record->nama_supir }}</div><div class="mt-1 text-xs text-slate-500">{{ $record->nomor_polisi }}</div></td>
                            <td class="px-4 py-4"><div class="min-w-32 text-slate-800">{{ $record->asal }}</div><div class="mt-1 text-xs text-slate-500">Ke: {{ $record->tujuan }}</div></td>
                            <td class="px-4 py-4 text-right"><div class="whitespace-nowrap font-semibold text-slate-900 tabular-nums">Rp {{ number_format((float) $record->total, 2, ',', '.') }}</div><div class="mt-1 whitespace-nowrap text-xs text-slate-500 tabular-nums">{{ number_format((float) $record->jumlah, 2, ',', '.') }} × Rp {{ number_format((float) $record->tarif, 2, ',', '.') }}</div></td>
                            <td class="px-4 py-4"><div class="w-40 whitespace-pre-wrap break-words text-xs leading-5 text-slate-500">{{ $record->keterangan ?: '-' }}</div></td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if($record->pranota)
                                    <span class="mb-1 inline-flex rounded-md bg-emerald-50 px-2 py-1 text-[11px] font-medium text-emerald-700">Sudah masuk pranota</span>
                                    <a href="{{ route('ob-palka-pipa.pranota.show', $record->pranota) }}" class="block text-xs font-semibold text-purple-700 hover:underline">{{ $record->pranota->nomor_pranota }}</a>
                                    <div class="mt-1 text-xs text-gray-500">{{ $record->pranota->tanggal->format('d/m/Y') }}</div>
                                @else
                                    <span class="inline-flex rounded-md bg-amber-50 px-2 py-1 text-[11px] font-medium text-amber-700">Belum masuk pranota</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($record->pranota_ob_palka_pipa_id)
                                    <span class="inline-flex min-h-[40px] items-center text-xs text-slate-400">Terkunci</span>
                                @else
                                <div class="flex items-center gap-2">
                                    @can('ob-palka-pipa-update')<a href="{{ route('ob-palka-pipa.edit', $record) }}" class="inline-flex min-h-[40px] items-center rounded-lg border border-purple-100 px-3 text-xs font-medium text-purple-700 hover:bg-purple-50 focus-visible:ring-2 focus-visible:ring-purple-500" aria-label="Edit transaksi OB #{{ $record->id }}">Edit</a>@endcan
                                    @can('ob-palka-pipa-delete')
                                        <form method="POST" action="{{ route('ob-palka-pipa.destroy', $record) }}" onsubmit="return confirm('Hapus data OB Palka/Pipa ini?')">
                                            @csrf @method('DELETE')
                                            <button class="min-h-[40px] rounded-lg border border-red-100 px-3 text-xs font-medium text-red-600 hover:bg-red-50 focus-visible:ring-2 focus-visible:ring-red-500" aria-label="Hapus transaksi OB #{{ $record->id }}">Hapus</button>
                                        </form>
                                    @endcan
                                </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()?->can('ob-palka-pipa-update') ? 10 : 9 }}" class="px-6 py-16 text-center"><p class="font-medium text-slate-700">Tidak ada data OB Palka/Pipa.</p><p class="mt-2 text-xs text-slate-400">Coba ubah filter atau tambahkan transaksi baru.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">
            @if($records->hasPages())
                {{ $records->links() }}
            @else
                <p class="text-xs text-slate-500">Menampilkan {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} dari {{ $records->total() }} transaksi</p>
            @endif
        </div>
    </div>
</div>
@can('ob-palka-pipa-update')
    @include('ob-palka-pipa._pranota-modal')
@endcan
@endsection

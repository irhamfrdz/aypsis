@extends('layouts.app')
@section('title', 'Master Perencanaan Lembur')
@section('page_title', 'Master Perencanaan Lembur')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white p-6">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Master Perencanaan Lembur</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola tanggal dan waktu rencana lembur karyawan.</p>
        </div>
        @can('master-perencanaan-lembur-create')
            <a href="{{ route('master.perencanaan-lembur.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-700"><i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Data</a>
        @endcan
    </div>
    @if(session('success'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif
    <form method="GET" action="{{ route('master.perencanaan-lembur.index') }}" class="grid grid-cols-1 items-end gap-4 rounded-xl border border-slate-200 bg-white p-5 md:grid-cols-4">
        <div>
            <label for="search" class="mb-1 block text-sm font-medium text-slate-700">Nama / NIK</label>
            <input id="search" name="search" value="{{ request('search') }}" maxlength="255" placeholder="Cari karyawan..." class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label for="start_date" class="mb-1 block text-sm font-medium text-slate-700">Dari tanggal</label>
            <input type="date" id="start_date" name="start_date" value="{{ request('start_date') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
        </div>
        <div>
            <label for="end_date" class="mb-1 block text-sm font-medium text-slate-700">Sampai tanggal</label>
            <input type="date" id="end_date" name="end_date" value="{{ request('end_date') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
        </div>
        <div class="flex gap-2">
            <button class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Filter</button>
            <a href="{{ route('master.perencanaan-lembur.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
        </div>
    </form>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 class="font-semibold text-slate-800">Daftar Perencanaan Lembur</h2>
            <span class="text-sm text-slate-500">{{ number_format($plans->total()) }} data</span>
        </div>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Daftar perencanaan lembur">
            <table class="w-full whitespace-nowrap text-left text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        @foreach(['No.', 'Tanggal', 'NIK', 'Karyawan', 'Departemen', 'Mulai', 'Selesai', 'Keterangan', 'Dibuat oleh', 'Aksi'] as $heading)
                            <th scope="col" class="px-4 py-3 font-semibold">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($plans as $plan)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-4 text-slate-400">{{ $plans->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-4">{{ $plan->tanggal->format('d/m/Y') }}</td>
                            <td class="px-4 py-4 font-mono">{{ $plan->nik ?? $plan->karyawan?->nik ?? '-' }}</td>
                            <td class="px-4 py-4 font-medium text-slate-900">{{ $plan->karyawan?->nama_lengkap ?? 'Karyawan tidak ditemukan' }}</td>
                            <td class="px-4 py-4">{{ $plan->karyawan?->departemen ?? '-' }}</td>
                            <td class="px-4 py-4 font-semibold">{{ $plan->jam_mulai ? substr($plan->jam_mulai, 0, 5) : '-' }}</td>
                            <td class="px-4 py-4 font-semibold">
                                {{ $plan->jam_selesai ? substr($plan->jam_selesai, 0, 5) : 's/d selesai' }}
                                @if($plan->jam_mulai && $plan->jam_selesai && $plan->jam_selesai < $plan->jam_mulai)
                                    <span class="block text-xs font-normal text-slate-500">Hari berikutnya</span>
                                @endif
                            </td>
                            <td class="min-w-48 max-w-sm whitespace-normal break-words px-4 py-4">{{ $plan->keterangan ?: '-' }}</td>
                            <td class="px-4 py-4">{{ $plan->creator?->username ?? '-' }}</td>
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-3">
                                    @can('master-perencanaan-lembur-update')
                                        <a href="{{ route('master.perencanaan-lembur.edit', $plan) }}" class="rounded px-2 py-1.5 font-medium text-blue-600 hover:bg-blue-50">Edit</a>
                                    @endcan
                                    @can('master-perencanaan-lembur-delete')
                                        <form method="POST" action="{{ route('master.perencanaan-lembur.destroy', $plan) }}" onsubmit="return confirm('Hapus rencana lembur ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="rounded px-2 py-1.5 font-medium text-red-600 hover:bg-red-50">Hapus</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-4 py-12 text-center text-slate-500">Belum ada perencanaan lembur yang sesuai dengan pencarian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($plans->hasPages())
            <div class="border-t border-slate-200 p-4">{{ $plans->links() }}</div>
        @endif
    </div>
</div>
@endsection

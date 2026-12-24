@extends('layouts.app')

@section('title', 'REKAP PREMI ABK')
@section('page_title', 'REKAP PREMI ABK')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-6">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">REKAP PREMI ABK</h1>
            <p class="mt-1 text-sm text-slate-600">Rekap premi Anak Buah Kapal (ABK).</p>
        </div>
        <div class="flex flex-wrap gap-2">
        @can('rekap-premi-abk-create')
            <a href="{{ route('rekap-premi-abk.create') }}" class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"><i class="fas fa-plus mr-2" aria-hidden="true"></i>Tambah Data Premi</a>
        @endcan
        </div>
    </div>

    @if(session('success'))
        <div role="status" class="mb-4 rounded-lg bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <caption class="sr-only">Rekap premi Anak Buah Kapal</caption>
                <thead class="bg-slate-50">
                    <tr>
                        @foreach(['NO', 'NIK', 'NAMA ABK', 'BAGIAN', 'JUMLAH', 'TANGGAL', 'NO. KBJ', 'KAPAL', 'KETERANGAN', 'MASA'] as $column)
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-xs font-semibold tracking-wider text-slate-600 {{ $column === 'JUMLAH' ? 'text-right' : 'text-left' }}">{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($premis as $premi)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">{{ $premis->firstItem() + $loop->index }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $premi->nik }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $premi->nama_abk }}</td>
                        <td class="px-4 py-3">{{ $premi->bagian }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">Rp {{ number_format($premi->jumlah, 2, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $premi->tanggal->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">{{ $premi->no_kbj }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $premi->nama_kapal }}</td>
                        <td class="min-w-48 whitespace-pre-line break-words px-4 py-3">{{ $premi->keterangan ?: '-' }}</td>
                        <td class="px-4 py-3">{{ $premi->tanggal->format('n') }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="px-4 py-10 text-center">
                            <i class="fas fa-ship mb-4 text-3xl text-slate-400" aria-hidden="true"></i>
                            <p class="font-semibold text-slate-900">Data premi ABK belum tersedia</p>
                            <p class="mt-2 text-sm text-slate-600">Belum ada data premi ABK yang dicatat.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $premis->links() }}</div>
</div>
@endsection

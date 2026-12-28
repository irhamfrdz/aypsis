@extends('layouts.app')

@section('title', 'Rekap Premi ABK')
@section('page_title', 'Rekap Premi ABK')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-blue-600">Premi Anak Buah Kapal</p>
            <h1 class="text-2xl font-bold text-slate-900">Rekap Premi ABK</h1>
            <p class="mt-2 text-sm text-slate-500">Pantau penerima, nilai premi, dan dokumen pelayaran dalam satu daftar.</p>
        </div>
        @can('rekap-premi-abk-create')
            <a href="{{ route('rekap-premi-abk.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-blue-700"><i class="fas fa-plus" aria-hidden="true"></i>Tambah Premi</a>
        @endcan
    </div>

    @if(session('success'))
        <div role="status" class="mb-6 flex items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800"><i class="fas fa-check-circle" aria-hidden="true"></i>{{ session('success') }}</div>
    @endif

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total catatan premi</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($premis->total(), 0, ',', '.') }} <span class="text-sm font-normal text-slate-500">catatan</span></p>
        </div>
        <div class="rounded-xl border border-blue-200 bg-blue-50 p-5">
            <p class="text-sm text-blue-700">Total premi di halaman ini</p>
            <p class="mt-2 text-2xl font-bold text-blue-900">Rp {{ number_format($premis->getCollection()->sum('jumlah'), 2, ',', '.') }}</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
            <h2 class="font-bold text-slate-900">Daftar premi</h2>
            <p class="text-xs text-slate-500">Diurutkan dari tanggal premi terbaru</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <caption class="sr-only">Rekap premi Anak Buah Kapal, diurutkan dari tanggal terbaru</caption>
                <thead class="bg-slate-50">
                    <tr>
                        @foreach(['No.', 'Penerima / NIK', 'Kapal / No. KBJ', 'Tanggal / Masa', 'Jumlah premi', 'Keterangan'] as $column)
                            <th scope="col" class="whitespace-nowrap px-5 py-3 text-xs font-semibold text-slate-600 {{ $column === 'Jumlah premi' ? 'text-right' : 'text-left' }}">{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($premis as $premi)
                    <tr class="align-top transition-colors hover:bg-blue-50/40">
                        <td class="px-5 py-5 text-slate-400">{{ $premis->firstItem() + $loop->index }}</td>
                        <td class="min-w-48 px-5 py-5">
                            <p class="font-semibold text-slate-900">{{ $premi->nama_abk }}</p>
                            <p class="mt-1 text-xs text-slate-500">NIK {{ $premi->nik }}</p>
                            <span class="mt-2 inline-block rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-600">{{ $premi->bagian ?: 'Bagian belum diisi' }}</span>
                        </td>
                        <td class="min-w-48 px-5 py-5">
                            <p class="font-medium text-slate-800">{{ $premi->nama_kapal }}</p>
                            <p class="mt-1 text-xs text-slate-500">KBJ: {{ $premi->no_kbj }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-5">
                            <p class="text-slate-700">{{ $premi->tanggal->translatedFormat('d M Y') }}</p>
                            <p class="mt-1 text-xs text-slate-500">Masa {{ $premi->tanggal->format('n') }} / {{ $premi->tanggal->format('Y') }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-5 text-right font-bold tabular-nums text-slate-900">Rp {{ number_format($premi->jumlah, 2, ',', '.') }}</td>
                        <td class="min-w-48 max-w-xs whitespace-pre-line break-words px-5 py-5 leading-relaxed text-slate-500">{{ $premi->keterangan ?: '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-5 py-16 text-center">
                            <span class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-blue-50 text-blue-500"><i class="fas fa-ship text-xl" aria-hidden="true"></i></span>
                            <p class="font-semibold text-slate-900">Belum ada catatan premi</p>
                            <p class="mt-2 text-sm text-slate-500">Data premi yang disimpan akan muncul di sini.</p>
                            @can('rekap-premi-abk-create')
                                <a href="{{ route('rekap-premi-abk.create') }}" class="mt-5 inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><i class="fas fa-plus" aria-hidden="true"></i>Tambah Premi Pertama</a>
                            @endcan
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 bg-slate-50 px-5 py-4 text-xs text-slate-500">
            Menampilkan {{ $premis->firstItem() ?? 0 }}?{{ $premis->lastItem() ?? 0 }} dari {{ $premis->total() }} catatan premi
        </div>
    </div>
    <div class="mt-5">{{ $premis->links() }}</div>
</div>
@endsection

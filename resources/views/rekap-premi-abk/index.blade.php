@extends('layouts.app')
@section('title', 'Rekap Premi ABK')
@section('page_title', 'Rekap Premi ABK')
@section('content')
<div class="mx-auto max-w-7xl px-4 py-8">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-blue-600">Premi Anak Buah Kapal</p>
            <h1 class="text-2xl font-bold text-slate-900">Rekap Premi ABK</h1>
            <p class="mt-2 text-sm text-slate-500">Satu rekap per tanggal berisi seluruh detail premi. Buka rekap untuk melihat penerima dan rincian pelayarannya.</p>
        </div>
        @can('rekap-premi-abk-create')
            <a href="{{ route('rekap-premi-abk.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-blue-700"><i class="fas fa-plus" aria-hidden="true"></i>Buat Rekap Premi</a>
        @endcan
    </div>
    @if(session('success'))
        <div role="status" class="mb-6 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total rekap</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($rekaps->total(), 0, ',', '.') }} <span class="text-sm font-normal text-slate-500">rekap</span></p>
        </div>
        <div class="rounded-xl border border-blue-200 bg-blue-50 p-5">
            <p class="text-sm text-blue-700">Total premi dari rekap di halaman ini</p>
            <p class="mt-2 text-2xl font-bold text-blue-900">Rp {{ number_format($rekaps->getCollection()->sum('premis_sum_jumlah'), 2, ',', '.') }}</p>
        </div>
    </div>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
            <h2 class="font-bold text-slate-900">Daftar rekap premi</h2>
            <p class="text-xs text-slate-500">Diurutkan dari tanggal rekap terbaru</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <caption class="sr-only">Daftar rekap premi ABK beserta jumlah detail dan total premi</caption>
                <thead class="bg-slate-50"><tr>
                    @foreach(['No.', 'Rekap', 'Tanggal rekap', 'Jumlah detail', 'Premi bruto', 'Potongan BPJS TK', 'Premi bersih', 'Aksi'] as $column)
                        <th scope="col" class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold text-slate-600">{{ $column }}</th>
                    @endforeach
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rekaps as $rekap)
                        <tr class="transition-colors hover:bg-blue-50/40">
                            <td class="px-5 py-5 text-slate-400">{{ $rekaps->firstItem() + $loop->index }}</td>
                            <td class="whitespace-nowrap px-5 py-5 font-semibold text-slate-900">Rekap #{{ $rekap->id }}</td>
                            <td class="whitespace-nowrap px-5 py-5 text-slate-700">{{ $rekap->tanggal->translatedFormat('d M Y') }}</td>
                            <td class="px-5 py-5"><span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">{{ $rekap->premis_count }} detail premi</span></td>
                            <td class="whitespace-nowrap px-5 py-5 font-bold tabular-nums text-slate-900">Rp {{ number_format($rekap->premis_sum_jumlah ?? 0, 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-5 py-5 tabular-nums text-slate-600">Rp {{ number_format($rekap->premis_sum_potongan_bpjs_tk ?? 0, 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-5 py-5 font-bold tabular-nums text-blue-800">Rp {{ number_format(($rekap->premis_sum_jumlah ?? 0) - ($rekap->premis_sum_potongan_bpjs_tk ?? 0), 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-5 py-5">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('rekap-premi-abk.show', $rekap) }}" aria-label="Lihat detail rekap {{ $rekap->id }}" class="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-100"><i class="fas fa-eye" aria-hidden="true"></i>Lihat Detail</a>
                                    <a href="{{ route('rekap-premi-abk.export', $rekap) }}" aria-label="Ekspor Excel rekap {{ $rekap->id }}" class="inline-flex items-center gap-2 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-xs font-semibold text-green-700 hover:bg-green-100"><i class="fas fa-file-excel" aria-hidden="true"></i>Ekspor Excel</a>
                                    <a href="{{ route('rekap-premi-abk.print', $rekap) }}" target="_blank" rel="noopener" aria-label="Print rekap {{ $rekap->id }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100"><i class="fas fa-print" aria-hidden="true"></i>Print</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-16 text-center"><p class="font-semibold text-slate-900">Belum ada rekap premi</p><p class="mt-2 text-sm text-slate-500">Buat rekap dan tambahkan satu atau beberapa detail premi ABK.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 bg-slate-50 px-5 py-4 text-xs text-slate-500">Menampilkan {{ $rekaps->firstItem() ?? 0 }}&ndash;{{ $rekaps->lastItem() ?? 0 }} dari {{ $rekaps->total() }} rekap</div>
    </div>
    <div class="mt-5">{{ $rekaps->links() }}</div>
</div>
@endsection

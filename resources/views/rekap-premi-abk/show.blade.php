@extends('layouts.app')

@section('title', 'Detail Rekap Premi ABK')
@section('page_title', 'Detail Rekap Premi ABK')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-blue-600">Premi Anak Buah Kapal</p>
            <h1 class="text-2xl font-bold text-slate-900">Rekap #{{ $rekap->id }}</h1>
            <p class="mt-2 text-sm text-slate-500">Tanggal rekap {{ $rekap->tanggal->translatedFormat('d F Y') }}. Seluruh detail premi dalam rekap ini.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('rekap-premi-abk.print', $rekap) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-100"><i class="fas fa-print" aria-hidden="true"></i>Print</a>
            <a href="{{ route('rekap-premi-abk.export', $rekap) }}" class="inline-flex items-center gap-2 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-700 hover:bg-green-100"><i class="fas fa-file-excel" aria-hidden="true"></i>Ekspor Excel</a>
            <a href="{{ route('rekap-premi-abk.index') }}" class="rounded-lg border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50">Kembali ke daftar rekap</a>
            @can('rekap-premi-abk-create')
                <a href="{{ route('rekap-premi-abk.create', ['tanggal_rekap' => $rekap->tanggal->format('Y-m-d')]) }}" class="rounded-lg bg-blue-600 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-700">Tambah Detail Premi</a>
            @endcan
        </div>
    </div>

    @if(session('success'))
        <div role="status" class="mb-6 flex items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800"><i class="fas fa-check-circle" aria-hidden="true"></i>{{ session('success') }}</div>
    @endif

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Jumlah detail premi</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($rekap->premis_count, 0, ',', '.') }} <span class="text-sm font-normal text-slate-500">catatan</span></p>
        </div>
        <div class="rounded-xl border border-blue-200 bg-blue-50 p-5">
            <p class="text-sm text-blue-700">Total premi bruto dalam rekap</p>
            <p class="mt-2 text-2xl font-bold text-blue-900">Rp {{ number_format($rekap->premis_sum_jumlah ?? 0, 2, ',', '.') }}</p>
            <p class="mt-2 text-sm text-blue-700">Potongan BPJS TK: Rp {{ number_format($rekap->premis_sum_potongan_bpjs_tk ?? 0, 2, ',', '.') }}</p>
            <p class="mt-2 font-bold text-blue-900">Total bersih: Rp {{ number_format(($rekap->premis_sum_jumlah ?? 0) - ($rekap->premis_sum_potongan_bpjs_tk ?? 0), 2, ',', '.') }}</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
            <h2 class="font-bold text-slate-900">Detail premi</h2>
            <p class="text-xs text-slate-500">Tanggal premi masing-masing detail tetap ditampilkan</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <caption class="sr-only">Detail premi Anak Buah Kapal dalam rekap</caption>
                <thead class="bg-slate-50">
                    <tr>
                        @foreach(['No.', 'Penerima / NIK', 'Kapal / No. KBJ', 'Tanggal / Masa', 'Jumlah premi', 'BPJS TK', 'Premi bersih', 'Keterangan', 'Aksi'] as $column)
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
                        <td class="min-w-48 px-5 py-5 text-sm text-slate-600">
                            <p class="text-xs font-semibold">{{ $premi->bpjs_tk_aktif ? 'Aktif' : 'Nonaktif' }}</p>
                            <p class="mt-1 whitespace-nowrap">Rp {{ number_format($premi->potongan_bpjs_tk, 2, ',', '.') }}</p>
                            @if($premi->bpjs_tk_snapshot)<p class="mt-1 text-xs text-slate-500">{{ $premi->bpjs_tk_snapshot['label'] ?? $premi->bpjs_tk_snapshot['nomor_pranota'] ?? '' }}</p>@endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-5 text-right font-bold tabular-nums text-blue-800">Rp {{ number_format($premi->jumlah_bersih, 2, ',', '.') }}</td>
                        <td class="min-w-48 max-w-xs whitespace-pre-line break-words px-5 py-5 leading-relaxed text-slate-500">{{ $premi->keterangan ?: '-' }}</td>
                        <td class="whitespace-nowrap px-5 py-5">
                            @can('rekap-premi-abk-edit-detail')
                                <a href="{{ route('rekap-premi-abk.edit', [$rekap, $premi]) }}" aria-label="Edit premi {{ $premi->nama_abk }}" class="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-100"><i class="fas fa-pen-to-square" aria-hidden="true"></i>Edit</a>
                            @else
                                <span class="text-slate-400">&mdash;</span>
                            @endcan
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-5 py-16 text-center">
                            <span class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-blue-50 text-blue-500"><i class="fas fa-ship text-xl" aria-hidden="true"></i></span>
                            <p class="font-semibold text-slate-900">Belum ada catatan premi</p>
                            <p class="mt-2 text-sm text-slate-500">Data premi yang disimpan akan muncul di sini.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 bg-slate-50 px-5 py-4 text-xs text-slate-500">
            Menampilkan {{ $premis->firstItem() ?? 0 }}&ndash;{{ $premis->lastItem() ?? 0 }} dari {{ $premis->total() }} catatan premi
        </div>
    </div>
    <div class="mt-5">{{ $premis->links() }}</div>
</div>
@endsection

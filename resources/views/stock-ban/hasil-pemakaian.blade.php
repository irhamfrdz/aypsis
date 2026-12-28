@extends('layouts.app')

@section('title', 'Hasil Pemakaian Ban dan Barang Lainnya')
@section('page_title', 'Hasil Pemakaian Ban dan Barang Lainnya')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b flex flex-wrap justify-between items-center gap-4">
            <div>
                <h1 class="text-xl font-semibold">Pemakaian Ban — {{ $mobil->nomor_polisi ?: $mobil->no_kir }}</h1>
                <p class="text-sm text-gray-600 mt-2">
                    Periode {{ \Carbon\Carbon::parse($filters['start_date'])->format('d/m/Y') }}
                    sampai {{ \Carbon\Carbon::parse($filters['end_date'])->format('d/m/Y') }}
                </p>
                <p class="text-sm text-gray-600 mt-1">Total: {{ number_format($items->total()) }} pemakaian ban</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('stock-ban.pemakaian.print', $filters) }}" target="_blank" rel="noopener" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700"><i class="fas fa-print mr-1"></i> Print</a>
                <a href="{{ route('stock-ban.pemakaian') }}" class="px-4 py-2 border rounded-lg hover:bg-gray-50">Pilih Aktiva / Periode</a>
            </div>
        </div>
        <p class="px-6 py-3 text-sm text-gray-600">Biaya berdasarkan harga beli stok saat ini. Setiap pemakaian ban dihitung 1 unit. Harga yang belum tercatat ditampilkan sebagai "-" dan tidak masuk subtotal.</p>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm text-left divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        @foreach(['Tanggal', 'Bukti Pakai', 'Tipe Ban', 'Kondisi / Siklus', 'Merek', 'Ukuran', 'Nomor Seri', 'Penerima', 'Harga Satuan', 'Total Biaya', 'Keterangan'] as $heading)
                            <th class="px-4 py-3">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($items as $ban)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 whitespace-nowrap">{{ $ban->tanggal_digunakan?->format('d/M/Y') ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $ban->nomor_bukti_pakai ?: '-' }}</td>
                            <td class="px-4 py-3">{{ $ban->nama_ban ?: '-' }}</td>
                            <td class="px-4 py-3">
                                {{ $ban->kondisi ? ucfirst($ban->kondisi) : 'Belum tercatat' }}
                                @if($ban->jumlah_masak > 0)
                                    (Kanisir ke-{{ $ban->jumlah_masak }})
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $ban->merk ?: '-' }}</td>
                            <td class="px-4 py-3">{{ $ban->ukuran ?: '-' }}</td>
                            <td class="px-4 py-3">{{ $ban->nomor_seri ?: '-' }}</td>
                            <td class="px-4 py-3">{{ $ban->penerima_name ?: '-' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-right">{{ $ban->harga_satuan === null ? '-' : 'Rp ' . number_format($ban->harga_satuan, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-right">{{ $ban->total_biaya === null ? '-' : 'Rp ' . number_format($ban->total_biaya, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">{{ $ban->keterangan ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="px-4 py-10 text-center text-gray-500">Tidak ada pemakaian ban untuk aktiva dan periode yang dipilih.</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr class="font-semibold bg-gray-50"><td colspan="9" class="px-4 py-3">Subtotal biaya ban (halaman ini)</td><td class="px-4 py-3 whitespace-nowrap text-right">Rp {{ number_format($items->sum('total_biaya'), 0, ',', '.') }}</td><td></td></tr></tfoot>
            </table>
        </div>
        <div class="p-4">{{ $items->links() }}</div>
        <div class="p-6 border-t">
            @include('stock-ban._pemakaian-barang-lainnya', ['otherTotal' => $otherItems->total()])
            <div class="mt-4">{{ $otherItems->links() }}</div>
        </div>
    </div>
</div>
@endsection

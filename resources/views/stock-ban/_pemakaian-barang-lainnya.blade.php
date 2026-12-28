<h2 class="text-lg font-semibold mb-3" style="margin-top: 20px;">Pemakaian Barang Lainnya</h2>
<p class="text-sm text-gray-600 mb-3">Total: {{ number_format($otherTotal, 0, ',', '.') }} transaksi pemakaian</p>
<div class="overflow-x-auto">
    <table class="data-table min-w-full text-sm text-left divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                @foreach(['Tanggal Pakai', 'Nama Barang', 'Ukuran', 'Jumlah', 'Satuan', 'Penerima', 'Keterangan'] as $heading)
                    <th class="px-4 py-3">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($otherItems as $usage)
                <tr class="row-separator">
                    <td class="px-4 py-3 whitespace-nowrap">{{ ($usage->tanggal_digunakan ?: $usage->tanggal_keluar) ? \Carbon\Carbon::parse($usage->tanggal_digunakan ?: $usage->tanggal_keluar)->format('d M Y') : '-' }}</td>
                    <td class="px-4 py-3">{{ $usage->nama_barang }}</td>
                    <td class="px-4 py-3">{{ $usage->ukuran_barang ?: '-' }}</td>
                    <td class="px-4 py-3">{{ number_format($usage->qty, 0, ',', '.') }}</td>
                    <td class="px-4 py-3">{{ $usage->satuan_barang ?: '-' }}</td>
                    <td class="px-4 py-3">{{ $usage->penerima?->nama_lengkap ?: ($usage->penerima_manual ?: '-') }}</td>
                    <td class="px-4 py-3">{{ $usage->keterangan ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="center px-4 py-10 text-center text-gray-500">Tidak ada pemakaian barang lainnya untuk aktiva dan periode yang dipilih.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="border-t border-gray-200 px-6 py-5">
    <h3 class="font-bold text-gray-900">Hasil Tunjangan UMKM</h3>
    <p class="mt-1 text-sm text-gray-600">Periode {{ $start->format('d/m/Y') }} sampai {{ $end->format('d/m/Y') }}. Tunjangan UMKM = (jumlah rit sesuai Report Rit dikali Rp85.000) + total nominal OB sesuai Report Pranota OB berdasarkan Tanggal OB + total Uang Jalan dari Report Ongkos Truk berdasarkan tanggal tanda terima. Mencakup semua status pembayaran.</p>
    <div class="mt-4 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50"><tr>
                @foreach(['NIK', 'Nama Karyawan', 'Jumlah Rit', 'Tarif per Rit', 'Total RIT', 'Total OB', 'Total Uang Jalan', 'Tunjangan UMKM'] as $label)
                    <th class="px-4 py-3 text-left">{{ $label }}</th>
                @endforeach
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($rows as $row)
                <tr>
                    <td class="px-4 py-3">{{ $row['nik'] ?: '-' }}</td>
                    <td class="px-4 py-3">{{ $row['nama'] }}</td>
                    <td class="px-4 py-3">{{ number_format($row['jumlah_rit'], 0, ',', '.') }}</td>
                    <td class="px-4 py-3">Rp{{ number_format($row['tarif'], 0, ',', '.') }}</td>
                    <td class="px-4 py-3">Rp{{ number_format($row['total_rit'], 0, ',', '.') }}</td>
                    <td class="px-4 py-3">Rp{{ number_format($row['total_ob'], 2, ',', '.') }}</td>
                    <td class="px-4 py-3">Rp{{ number_format($row['total_uang_jalan'], 2, ',', '.') }}</td>
                    <td class="px-4 py-3 font-semibold">Rp{{ number_format($row['total'], 2, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-green-50 font-bold"><tr>
                <td colspan="2" class="px-4 py-3">Total</td>
                <td class="px-4 py-3">{{ number_format($rows->sum('jumlah_rit'), 0, ',', '.') }}</td>
                <td></td>
                <td class="px-4 py-3">Rp{{ number_format($rows->sum('total_rit'), 0, ',', '.') }}</td>
                <td class="px-4 py-3">Rp{{ number_format($rows->sum('total_ob'), 2, ',', '.') }}</td>
                <td class="px-4 py-3">Rp{{ number_format($rows->sum('total_uang_jalan'), 2, ',', '.') }}</td>
                <td class="px-4 py-3">Rp{{ number_format($rows->sum('total'), 2, ',', '.') }}</td>
            </tr></tfoot>
        </table>
    </div>
</div>

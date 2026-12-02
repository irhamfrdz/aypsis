@php
    $rows = collect();
    foreach ($assets as $item) {
        $rows->push([
            'tanggal' => $item->tanggal_perolehan?->format('Y-m-d'), 'sumber' => 'Master Asset Kapal',
            'nomor' => $item->kode_asset, 'nama' => $item->nama_asset, 'voyage' => null,
            'kuantitas' => $item->kuantitas, 'satuan' => $item->satuan, 'nominal' => null,
            'detail' => $item->kategori, 'kondisi' => $item->kondisi, 'keterangan' => $item->keterangan,
        ]);
    }
    foreach ($amprahans as $item) {
        $rows->push([
            'tanggal' => $item->tanggal_pengambilan ? \Carbon\Carbon::parse($item->tanggal_pengambilan)->format('Y-m-d') : null,
            'sumber' => 'Stock Amprahan', 'nomor' => $item->stockAmprahan?->nomor_bukti,
            'nama' => $item->stockAmprahan?->nama_barang, 'voyage' => $item->nomor_voyage,
            'kuantitas' => $item->jumlah, 'satuan' => $item->stockAmprahan?->satuan, 'nominal' => null,
            'detail' => null, 'kondisi' => null, 'keterangan' => $item->keterangan,
        ]);
    }
    foreach ($bans as $item) {
        $rows->push([
            'tanggal' => $item->tanggal_kirim?->format('Y-m-d'), 'sumber' => 'Stock Ban', 'nomor' => $item->nomor_kirim,
            'nama' => trim(($item->namaStockBan?->nama ?? '').' '.$item->merk), 'voyage' => null,
            'kuantitas' => 1, 'satuan' => 'Unit', 'nominal' => null,
            'detail' => $item->nomor_seri, 'kondisi' => $item->status, 'keterangan' => $item->keterangan,
        ]);
    }
    foreach ($pembayarans as $item) {
        $rows->push([
            'tanggal' => $item->tanggal?->format('Y-m-d'), 'sumber' => 'Pembayaran Aktivitas Lain', 'nomor' => $item->nomor,
            'nama' => $item->jenis_aktivitas, 'voyage' => $item->nomor_voyage,
            'kuantitas' => null, 'satuan' => null, 'nominal' => $item->jumlah,
            'detail' => $item->penerima, 'kondisi' => $item->status, 'keterangan' => $item->keterangan,
        ]);
    }
    $rows = $rows->sortBy('tanggal')->values();
@endphp
<div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
    <p class="px-4 py-3 text-sm text-gray-500">{{ $rows->count() }} data</p>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-gray-600"><tr>
                @foreach(['No.', 'Tanggal', 'Sumber', 'Nomor Bukti / Kode Asset', 'Barang / Aktivitas', 'Voyage', 'Kuantitas', 'Satuan', 'Nominal (Rp)', 'Kategori / Nomor Seri / Penerima', 'Kondisi / Status', 'Keterangan'] as $heading)
                    <th class="px-4 py-3 text-left whitespace-nowrap">{{ $heading }}</th>
                @endforeach
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($rows as $row)
                    <tr>
                        <td class="px-4 py-3">{{ $loop->iteration }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $row['tanggal'] ? \Carbon\Carbon::parse($row['tanggal'])->format('d/m/Y') : '-' }}</td>
                        @foreach(['sumber', 'nomor', 'nama', 'voyage', 'kuantitas', 'satuan'] as $field)
                            <td class="px-4 py-3">{{ $row[$field] ?? '-' }}</td>
                        @endforeach
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ $row['nominal'] !== null ? number_format($row['nominal'], 0, ',', '.') : '-' }}</td>
                        @foreach(['detail', 'kondisi', 'keterangan'] as $field)
                            <td class="px-4 py-3">{{ $row[$field] ?? '-' }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="12" class="px-4 py-8 text-center text-gray-500">Tidak ada data pada rentang tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

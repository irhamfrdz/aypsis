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
            'kuantitas' => $item->jumlah, 'satuan' => $item->stockAmprahan?->satuan,
            'nominal' => $item->stockAmprahan?->harga_satuan !== null ? round((float) $item->jumlah * (float) $item->stockAmprahan->harga_satuan, 2) : null,
            'detail' => $item->penerima?->nama_lengkap, 'kondisi' => null, 'keterangan' => $item->keterangan,
        ]);
    }
    foreach ($bans as $item) {
        $rows->push([
            'tanggal' => $item->tanggal_kirim?->format('Y-m-d'), 'sumber' => 'Stock Ban', 'nomor' => $item->nomor_kirim,
            'nama' => trim(($item->namaStockBan?->nama ?? '').' '.$item->merk), 'voyage' => null,
            'kuantitas' => 1, 'satuan' => 'Unit', 'nominal' => $item->harga_beli,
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
    <div class="border-b border-gray-100 px-4 py-3 text-sm text-gray-500">
        <span class="font-semibold text-gray-800">{{ number_format($rows->count(), 0, ',', '.') }}</span> data
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[1300px] table-fixed text-sm text-gray-700">
            <colgroup>
                <col class="w-[4%]">
                <col class="w-[9%]">
                <col class="w-[12%]">
                <col class="w-[20%]">
                <col class="w-[6%]">
                <col class="w-[6%]">
                <col class="w-[10%]">
                <col class="w-[11%]">
                <col class="w-[8%]">
                <col class="w-[14%]">
            </colgroup>
            <thead class="border-b border-gray-200 bg-slate-100 text-xs font-semibold text-slate-600">
                <tr>
                    <th scope="col" class="px-3 py-3 text-center">No.</th>
                    <th scope="col" class="px-3 py-3 text-left">Tanggal</th>
                    <th scope="col" class="px-3 py-3 text-left">Nomor Bukti /<br>Kode Asset</th>
                    <th scope="col" class="px-3 py-3 text-left">Barang / Aktivitas</th>
                    <th scope="col" class="px-3 py-3 text-right">Kuantitas</th>
                    <th scope="col" class="px-3 py-3 text-left">Satuan</th>
                    <th scope="col" class="px-3 py-3 text-right">Nominal (Rp)</th>
                    <th scope="col" class="px-3 py-3 text-left">Kategori / Nomor Seri / Penerima</th>
                    <th scope="col" class="px-3 py-3 text-left">Kondisi / Status</th>
                    <th scope="col" class="px-3 py-3 text-left">Keterangan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($rows as $row)
                    <tr class="align-top odd:bg-white even:bg-slate-50 hover:bg-blue-50 transition-colors">
                        <td class="px-3 py-4 text-center tabular-nums text-gray-400">{{ $loop->iteration }}</td>
                        <td class="px-3 py-4 whitespace-nowrap tabular-nums">{{ $row['tanggal'] ? \Carbon\Carbon::parse($row['tanggal'])->format('d/m/Y') : '-' }}</td>
                        <td class="px-3 py-4 break-words text-gray-600">{{ $row['nomor'] ?: '-' }}</td>
                        <td class="px-3 py-4 break-words font-medium leading-relaxed text-gray-900">{{ $row['nama'] ?: '-' }}</td>
                        <td class="px-3 py-4 text-right tabular-nums">{{ $row['kuantitas'] !== null ? rtrim(rtrim(number_format((float) $row['kuantitas'], 3, ',', '.'), '0'), ',') : '-' }}</td>
                        <td class="px-3 py-4 break-words text-gray-500">{{ $row['satuan'] ?: '-' }}</td>
                        <td class="px-3 py-4 text-right tabular-nums whitespace-nowrap">{{ $row['nominal'] !== null ? number_format($row['nominal'], 0, ',', '.') : '-' }}</td>
                        <td class="px-3 py-4 break-words leading-relaxed text-gray-500">{{ $row['detail'] ?: '-' }}</td>
                        <td class="px-3 py-4 break-words text-gray-500">{{ $row['kondisi'] ?: '-' }}</td>
                        <td class="px-3 py-4 break-words whitespace-pre-line leading-relaxed text-gray-600">{{ $row['keterangan'] ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-4 py-10 text-center text-gray-500">Tidak ada data pada rentang tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

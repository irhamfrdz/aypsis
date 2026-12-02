@php
    $sources = [
        ['title' => 'Stock Amprahan ? Tanggal Pengambilan', 'items' => $amprahans, 'type' => 'amprahan',
            'headings' => ['Tanggal', 'Nomor Bukti', 'Barang', 'Kapal', 'Voyage', 'Jumlah', 'Satuan', 'Keterangan']],
        ['title' => 'Stock Ban ? Tanggal Kirim', 'items' => $bans, 'type' => 'ban',
            'headings' => ['Tanggal', 'Nomor Kirim', 'Barang / Merk', 'Nomor Seri', 'Kapal Tujuan', 'Status', 'Keterangan']],
        ['title' => 'Pembayaran Aktivitas Lain ? Tanggal Pembayaran', 'items' => $pembayarans, 'type' => 'pembayaran',
            'headings' => ['Tanggal', 'Nomor Pembayaran', 'Jenis Aktivitas', 'Voyage', 'Penerima', 'Jumlah (Rp)', 'Status', 'Keterangan']],
    ];
@endphp
@foreach($sources as $source)
<div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
    <h2 class="px-4 py-3 font-semibold text-gray-800">{{ $source['title'] }} <span class="text-sm font-normal text-gray-500">({{ $source['items']->total() }} data)</span></h2>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-gray-600"><tr>
                @foreach($source['headings'] as $heading)
                    <th class="px-4 py-3 text-left whitespace-nowrap">{{ $heading }}</th>
                @endforeach
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($source['items'] as $item)
                    @php
                        $cells = match ($source['type']) {
                            'amprahan' => [
                                $item->tanggal_pengambilan ? \Carbon\Carbon::parse($item->tanggal_pengambilan)->format('d/m/Y') : '-',
                                $item->stockAmprahan?->nomor_bukti ?? '-', $item->stockAmprahan?->nama_barang ?? '-',
                                $item->kapal?->nama_kapal ?? '-', $item->nomor_voyage ?? '-', $item->jumlah,
                                $item->stockAmprahan?->satuan ?? '-', $item->keterangan ?? '-',
                            ],
                            'ban' => [
                                $item->tanggal_kirim?->format('d/m/Y'), $item->nomor_kirim ?? '-',
                                trim(($item->namaStockBan?->nama ?? '').' '.$item->merk), $item->nomor_seri ?? '-',
                                $item->kapal?->nama_kapal ?? '-', $item->status, $item->keterangan ?? '-',
                            ],
                            'pembayaran' => [
                                $item->tanggal?->format('d/m/Y'), $item->nomor, $item->jenis_aktivitas,
                                $item->nomor_voyage, $item->penerima ?? '-', number_format($item->jumlah, 0, ',', '.'),
                                $item->status, $item->keterangan ?? '-',
                            ],
                        };
                    @endphp
                    <tr>@foreach($cells as $cell)<td class="px-4 py-3">{{ $cell }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($source['headings']) }}" class="px-4 py-8 text-center text-gray-500">Tidak ada data pada rentang tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $source['items']->links() }}</div>
</div>
@endforeach

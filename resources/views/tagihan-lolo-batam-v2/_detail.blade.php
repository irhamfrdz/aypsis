<table class="w-full mb-5 text-sm">
    <tr><td class="p-2">Nomor Tagihan</td><td class="p-2">{{ $tagihan->nomor_tagihan }}</td><td class="p-2">Tanggal</td><td class="p-2">{{ $tagihan->tanggal_tagihan->format('d/m/Y') }}</td></tr>
    <tr><td class="p-2">Vendor / Penerima</td><td class="p-2">{{ $tagihan->vendor }}</td><td class="p-2">Kapal / Voyage</td><td class="p-2">{{ $tagihan->kapal ?: '-' }} / {{ $tagihan->voyage ?: '-' }}</td></tr>
</table>
<div class="overflow-x-auto"><table class="w-full text-sm border-collapse" border="1" cellpadding="8">
    <thead class="bg-gray-100"><tr><th>No</th><th>Kontainer</th><th>Size</th><th>Tanggal LOLO</th><th>Kegiatan</th><th>Tarif (Rp)</th><th>Jumlah</th><th>Total (Rp)</th></tr></thead>
    <tbody>@foreach($tagihan->items as $item)<tr>
        <td>{{ $loop->iteration }}</td><td>{{ $item->nomor_kontainer }}</td><td>{{ $item->size ?: '-' }}</td><td>{{ $item->tanggal_lolo->format('d/m/Y') }}</td><td>{{ $item->kegiatan }}</td><td class="text-right">{{ number_format($item->tarif, 2, ',', '.') }}</td><td>{{ $item->jumlah }}</td><td class="text-right">{{ number_format($item->total, 2, ',', '.') }}</td>
    </tr>@endforeach</tbody>
    <tfoot><tr><th colspan="7" class="text-right">GRAND TOTAL</th><th class="text-right">Rp {{ number_format($tagihan->total_tagihan, 2, ',', '.') }}</th></tr></tfoot>
</table></div>
@if($tagihan->keterangan)<p class="mt-5 whitespace-pre-line"><strong>Keterangan:</strong> {{ $tagihan->keterangan }}</p>@endif

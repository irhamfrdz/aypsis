@php($differentSenders = $rows->groupBy($senderKey)->filter(fn ($items, $key) => $senderVariants[$key]->count() > 1))
@if($differentSenders->isNotEmpty())
<div style="margin:12px 0 16px;padding:12px 14px;border:1px solid #fcd34d;border-radius:8px;background:#fffbeb;color:#78350f;">
    <strong>Pengirim sama, pelancar berbeda</strong>
    <p style="margin:4px 0 10px;font-size:11px;">Perbandingan untuk pengirim dan tujuan yang sama. Label varian menunjukkan nominal berbeda, bukan penyebab perbedaannya.</p>
    @foreach($differentSenders as $key => $items)
        <div style="margin-top:8px;">
            <strong>{{ $items->first()['pengirim'] }} — {{ $items->first()['tujuan'] }}</strong>
            <div style="margin-top:4px;">
                @foreach($senderVariants[$key] as $index => $amount)
                    <span style="display:inline-block;margin:0 12px 4px 0;font-size:11px;">Varian {{ $index + 1 }}: <strong>Rp {{ number_format($amount, 0, ',', '.') }}</strong> · {{ $items->filter(fn ($row) => (float) $row['pelancar'] === $amount)->count() }} baris</span>
                @endforeach
                <span style="font-size:11px;">Selisih: <strong>Rp {{ number_format($senderVariants[$key]->max() - $senderVariants[$key]->min(), 0, ',', '.') }}</strong></span>
            </div>
        </div>
    @endforeach
</div>
@endif

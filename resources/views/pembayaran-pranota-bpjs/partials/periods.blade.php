@php
    $paidPeriods = $periodPranotas->sortBy(fn ($item) => sprintf('%04d-%02d', $item->periode_tahun, $item->periode_bulan))
        ->map(fn ($item) => $item->periode_label)->unique()->implode(', ');
@endphp
<p class="mt-2 text-sm text-gray-700"><strong>Periode yang dibayar:</strong> {{ $paidPeriods ?: '-' }}</p>

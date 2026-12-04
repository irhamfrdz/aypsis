@if($suratJalan?->menggunakan_lolo)
    @if($suratJalan->tipe_operator_lolo === 'AYP')
        {{ $suratJalan->operatorLoloKaryawan?->nama_lengkap ?: ($suratJalan->operatorLoloKaryawan?->nama_panggilan ?: '-') }}
    @elseif($suratJalan->tipe_operator_lolo === 'VENDOR')
        {{ $suratJalan->operator_lolo_vendor ?: '-' }}
    @else
        -
    @endif
@else
    -
@endif

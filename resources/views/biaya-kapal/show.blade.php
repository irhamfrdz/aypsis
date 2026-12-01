@extends('layouts.app')

@section('title', 'Detail Biaya Kapal')
@section('page_title', 'Detail Biaya Kapal')

@section('content')
<div class="bg-white shadow-md rounded-lg p-6">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Detail Biaya Kapal</h2>
        <div class="flex space-x-2">
            @can('biaya-kapal-update')
            <a href="{{ route('biaya-kapal.edit', $biayaKapal->id) }}" class="inline-flex items-center px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white text-sm font-medium rounded-md transition duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                </svg>
                Edit
            </a>
            @endcan
            @if($biayaKapal->airDetails->count() > 0)
            <a href="{{ route('biaya-kapal.print-air', $biayaKapal->id) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-cyan-500 hover:bg-cyan-600 text-white text-sm font-medium rounded-md transition duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print Air
            </a>
            @endif
            @if($biayaKapal->truckingDetails->count() > 0)
            <a href="{{ route('biaya-kapal.print-trucking', $biayaKapal->id) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white text-sm font-medium rounded-md transition duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print Trucking
            </a>
            @endif
            @if($biayaKapal->tkbmDetails->count() > 0)
            <a href="{{ route('biaya-kapal.print-tkbm', $biayaKapal->id) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white text-sm font-medium rounded-md transition duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print TKBM
            </a>
            @endif
            @if($biayaKapal->buruhBatamDetails && $biayaKapal->buruhBatamDetails->count() > 0)
            <a href="{{ route('biaya-kapal.print-buruh-batam', $biayaKapal->id) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white text-sm font-medium rounded-md transition duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print Buruh Batam
            </a>
            @endif
            @if($biayaKapal->stuffingDetails->count() > 0)
            <a href="{{ route('biaya-kapal.print-stuffing', $biayaKapal->id) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-rose-500 hover:bg-rose-600 text-white text-sm font-medium rounded-md transition duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print Stuffing
            </a>
            @endif
            @if($biayaKapal->thcDetails->count() > 0)
            <a href="{{ route('biaya-kapal.print-thc', $biayaKapal->id) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-purple-500 hover:bg-purple-600 text-white text-sm font-medium rounded-md transition duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print THC
            </a>
            @endif
            @if($biayaKapal->loloDetails->count() > 0)
            <a href="{{ route('biaya-kapal.print-lolo', $biayaKapal->id) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-pink-500 hover:bg-pink-600 text-white text-sm font-medium rounded-md transition duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print LOLO
            </a>
            @endif
            @if($biayaKapal->labuhTambatDetails->count() > 0)
            <a href="{{ route('biaya-kapal.print-labuh-tambat', $biayaKapal->id) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-indigo-500 hover:bg-indigo-600 text-white text-sm font-medium rounded-md transition duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print Labuh Tambat
            </a>
            @endif
            @if($biayaKapal->storageDetails->count() > 0)
            <a href="{{ route('biaya-kapal.print-storage', $biayaKapal->id) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-sky-500 hover:bg-sky-600 text-white text-sm font-medium rounded-md transition duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print Storage
            </a>
            @endif
            @if($biayaKapal->perlengkapanDetails->count() > 0)
            <a href="{{ route('biaya-kapal.print-perlengkapan', $biayaKapal->id) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-medium rounded-md transition duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print Perlengkapan
            </a>
            @endif
            @if($biayaKapal->operasionalDetails->count() > 0)
            <a href="{{ route('biaya-kapal.print-operasional', $biayaKapal->id) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-slate-500 hover:bg-slate-600 text-white text-sm font-medium rounded-md transition duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print Operasional
            </a>
            @endif

            @if($biayaKapal->meratusDetails->count() > 0)
            <a href="{{ route('biaya-kapal.print-meratus', $biayaKapal->id) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-md transition duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print Meratus
            </a>
            @endif

            @if($biayaKapal->temasDetails->count() > 0)
            <a href="{{ route('biaya-kapal.print-temas', $biayaKapal->id) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-md transition duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print Temas
            </a>
            @endif

            <a href="{{ route('biaya-kapal.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white text-sm font-medium rounded-md transition duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Tanggal</label>
                <p class="text-lg font-semibold text-gray-900">{{ $biayaKapal->tanggal->format('d/m/Y') }}</p>
            </div>

            @if($biayaKapal->nomor_referensi)
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Nomor Referensi</label>
                <p class="text-lg font-semibold text-gray-900">{{ $biayaKapal->nomor_referensi }}</p>
            </div>
            @endif

            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Nomor Invoice</label>
                <p class="text-lg font-semibold text-gray-900">{{ $biayaKapal->nomor_invoice }}</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Nama Kapal</label>
                @php
                    $namaKapals = is_array($biayaKapal->nama_kapal) ? $biayaKapal->nama_kapal : [$biayaKapal->nama_kapal];
                @endphp
                <div class="flex flex-wrap gap-2">
                    @foreach($namaKapals as $kapal)
                        <span class="inline-block px-3 py-1 bg-blue-100 text-blue-800 text-sm font-semibold rounded-full">{{ $kapal }}</span>
                    @endforeach
                </div>
            </div>

            @if($biayaKapal->no_voyage && count($biayaKapal->no_voyage) > 0)
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Nomor Voyage</label>
                @php
                    $noVoyages = is_array($biayaKapal->no_voyage) ? $biayaKapal->no_voyage : [$biayaKapal->no_voyage];
                @endphp
                <div class="flex flex-wrap gap-2">
                    @foreach($noVoyages as $voyage)
                        <span class="inline-block px-3 py-1 bg-green-100 text-green-800 text-sm font-semibold rounded-full">{{ $voyage }}</span>
                    @endforeach
                </div>
            </div>
            @endif

            @if($biayaKapal->pelindoDetails->isNotEmpty())
            <div class="md:col-span-2 space-y-3">
                <h3 class="font-semibold text-gray-800">Detail Tagihan Pelindo</h3>
                @foreach($biayaKapal->pelindoDetails->groupBy(fn ($detail) => $detail->nama_kapal.'|'.$detail->no_voyage) as $kapalDetails)
                <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                    <h4 class="font-semibold text-gray-900">Kapal {{ $loop->iteration }}: {{ $kapalDetails->first()->nama_kapal }} / {{ $kapalDetails->first()->no_voyage }}</h4>
                    @foreach($kapalDetails->groupBy('jenis_tagihan') as $jenisTagihan => $barangDetails)
                    <div class="mt-3 rounded-lg border border-blue-200 bg-white p-3">
                        <h5 class="mb-2 font-semibold text-gray-800">Jenis Tagihan: {{ $jenisTagihan ?: '-' }}@if($barangDetails->first()->lokasi) · Lokasi: {{ $barangDetails->first()->lokasi }}@endif</h5>
                        @foreach($barangDetails as $detail)
                        <div class="grid grid-cols-1 gap-3 border-t border-blue-100 py-2 text-sm md:grid-cols-3">
                        <div><span class="block text-gray-500">{{ $detail->penumpukan ? 'Kontainer / Masa' : 'Barang' }}</span><span class="font-semibold">{{ $detail->penumpukan ? $detail->penumpukan['nomor_kontainer'].' / '.ucfirst($detail->penumpukan['masa']).' / '.$detail->barang_label : ($detail->status_kontainer ? $detail->barang_label : '-') }}</span>
                            @if($detail->penumpukan)<span class="block text-xs text-gray-500">{{ $detail->penumpukan['gudang_awal'] ?? 'CY SUNKEL' }} {{ $detail->penumpukan['tanggal_masuk'] }} &rarr; {{ $detail->penumpukan['gudang_akhir'] ?? 'Naik kapal' }} {{ $detail->penumpukan['tanggal_selesai'] ?? $detail->penumpukan['tanggal_naik_kapal'] }}</span>@endif
                            @if($detail->rc)<span class="block text-sm font-semibold">{{ $detail->rc['nomor_kontainer'] }}</span><span class="block text-xs text-gray-500">Tarif {{ $detail->rc['sumber_tarif'] ?? 'masa 1b' }}, satu kali per kontainer.</span>@endif
                        </div>
                        <div><span class="block text-gray-500">{{ $detail->penumpukan ? 'Jumlah Hari' : 'Jumlah' }}</span><span class="font-semibold">{{ $detail->jumlah !== null ? ($detail->status_kontainer === 'cargo' ? rtrim(rtrim(number_format($detail->jumlah, 3, ',', '.'), '0'), ',').' ton' : number_format($detail->jumlah, 0, ',', '.').($detail->penumpukan ? ' hari' : '')) : '-' }}</span></div>
                        <div><span class="block text-gray-500">Biaya</span><span class="font-semibold">{{ $detail->biaya !== null ? 'Rp '.rtrim(rtrim(number_format($detail->biaya * $detail->jumlah, 2, ',', '.'), '0'), ',') : '-' }}</span></div>
                        </div>
                        @endforeach
                    </div>
                    @endforeach
                </div>
                @endforeach
                <div class="grid grid-cols-1 gap-3 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm md:grid-cols-3">
                    <div><span class="block text-gray-500">Biaya Admin Nota</span><span class="font-semibold">Rp {{ number_format($biayaKapal->pelindo_biaya_admin_nota ?? 0, 0, ',', '.') }}</span></div>
                    <div><span class="block text-gray-500">Biaya Palka ({{ number_format($biayaKapal->pelindo_jumlah_palka ?? 0) }} palka)</span><span class="font-semibold">Rp {{ number_format($biayaKapal->pelindo_biaya_palka ?? 0, 0, ',', '.') }}</span></div>
                    <div><span class="block text-gray-500">Biaya Kebersihan</span><span class="font-semibold">Rp {{ number_format($biayaKapal->pelindo_biaya_kebersihan ?? 0, 0, ',', '.') }}</span></div>
                </div>
                <div class="grid grid-cols-1 gap-3 rounded-lg border border-blue-200 bg-white p-4 text-sm md:grid-cols-3">
                    <div><span class="block text-gray-500">Subtotal</span><span class="font-semibold">Rp {{ rtrim(rtrim(number_format($biayaKapal->nominal - ($biayaKapal->adjustment ?? 0), 2, ',', '.'), '0'), ',') }}</span></div>
                    <div><span class="block text-gray-500">Adjustment</span><span class="font-semibold">{{ ($biayaKapal->adjustment ?? 0) > 0 ? '+ ' : '' }}Rp {{ rtrim(rtrim(number_format($biayaKapal->adjustment ?? 0, 2, ',', '.'), '0'), ',') }}</span></div>
                    <div><span class="block text-gray-500">Grand Total</span><span class="font-semibold text-green-700">Rp {{ rtrim(rtrim(number_format($biayaKapal->nominal, 2, ',', '.'), '0'), ',') }}</span></div>
                </div>
            </div>
            @endif

            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Jenis Biaya</label>
                <div class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold bg-blue-100 text-blue-800">
                    {{ $biayaKapal->jenis_biaya_label }}
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Nominal</label>
                @php
                    $displayNominal = $biayaKapal->formatted_nominal;
                    if (request()->has('kapal') && request()->has('voyage')) {
                        try {
                            $rekappCtrl = app(\App\Http\Controllers\RekapBiayaKapalController::class);
                            $apportioned = $rekappCtrl->getApportionedCostForRecord($biayaKapal, request()->kapal, request()->voyage);
                            if ($apportioned && isset($apportioned['nominal'])) {
                                $displayNominal = 'Rp ' . number_format($apportioned['nominal'], 0, ',', '.');
                            }
                        } catch (\Exception $e) {
                            // fallback to default if error
                        }
                    }
                @endphp
                <p class="text-2xl font-bold text-green-600">{{ $displayNominal }}</p>
            </div>
        </div>

        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Keterangan</label>
                <div class="p-4 bg-gray-50 rounded-lg">
                    <p class="text-gray-900">{{ $biayaKapal->keterangan ?: '-' }}</p>
                </div>
            </div>

            @if(count($biayaKapal->bukti_array) > 0)
            <div class="col-span-1 md:col-span-2 mt-4">
                <label class="block text-sm font-medium text-gray-500 mb-2">Bukti</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($biayaKapal->bukti_array as $index => $file_path)
                        @php
                            $ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
                            $isImage = in_array($ext, ['jpg', 'jpeg', 'png']);
                            $isPdf = $ext === 'pdf';
                        @endphp
                        
                        @if($isImage)
                            <a href="{{ asset('storage/' . $file_path) }}" target="_blank" class="block relative group overflow-hidden rounded-lg shadow-sm border border-gray-200">
                                <img src="{{ asset('storage/' . $file_path) }}" alt="Bukti {{ $index + 1 }}" class="w-full h-48 object-cover group-hover:scale-105 transition-transform duration-300">
                                <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-30 transition-opacity flex items-center justify-center">
                                    <i class="fas fa-search-plus text-white opacity-0 group-hover:opacity-100 text-2xl drop-shadow-md"></i>
                                </div>
                            </a>
                        @elseif($isPdf)
                            <a href="{{ asset('storage/' . $file_path) }}" target="_blank" class="flex flex-col items-center justify-center w-full h-48 bg-red-50 hover:bg-red-100 border border-red-200 rounded-lg shadow-sm transition-colors text-red-600 group">
                                <i class="fas fa-file-pdf text-4xl mb-3 group-hover:scale-110 transition-transform"></i>
                                <span class="text-sm font-semibold">PDF Bukti {{ $index + 1 }}</span>
                            </a>
                        @else
                            <a href="{{ asset('storage/' . $file_path) }}" target="_blank" class="flex flex-col items-center justify-center w-full h-48 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-lg shadow-sm transition-colors text-blue-600 group">
                                <i class="fas fa-file-download text-4xl mb-3 group-hover:scale-110 transition-transform"></i>
                                <span class="text-sm font-semibold">Download File {{ $index + 1 }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
            @endif

            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Dibuat</label>
                <p class="text-sm text-gray-700">{{ $biayaKapal->created_at->format('d/m/Y H:i') }}</p>
            </div>

            @if($biayaKapal->updated_at != $biayaKapal->created_at)
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Terakhir Diubah</label>
                <p class="text-sm text-gray-700">{{ $biayaKapal->updated_at->format('d/m/Y H:i') }}</p>
            </div>
            @endif
        </div>
    </div>
    
    @if($biayaKapal->barangDetails->count() > 0 || $biayaKapal->tenagaKerjaDetails->count() > 0)
    <div class="mt-8">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Detail Buruh & Tenaga Kerja</h3>
        <div class="space-y-6">
            @php
                $allCombinations = $biayaKapal->barangDetails->map(function($i) { return $i->kapal . '|' . $i->voyage; })
                    ->merge($biayaKapal->tenagaKerjaDetails->map(function($i) { return $i->kapal . '|' . $i->voyage; }))
                    ->unique();
            @endphp
            @foreach($allCombinations as $key)
                @php
                    $parts = explode('|', $key);
                    $kapal = $parts[0];
                    $voyage = $parts[1];

                    if (request()->has('kapal') && request()->has('voyage')) {
                        if (strtolower(trim($kapal)) !== strtolower(trim(request()->kapal)) || strtolower(trim($voyage)) !== strtolower(trim(request()->voyage))) {
                            continue;
                        }
                    }

                    $barangItems = $biayaKapal->barangDetails->where('kapal', $kapal)->where('voyage', $voyage);
                    $tenagaKerjaItems = $biayaKapal->tenagaKerjaDetails->where('kapal', $kapal)->where('voyage', $voyage);
                    $firstBarang = $barangItems->first();
                @endphp
                <div class="bg-blue-50 border-2 border-blue-200 rounded-lg p-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <span class="text-xs font-semibold text-blue-600 uppercase tracking-wider">Kapal</span>
                            <p class="text-lg font-bold text-gray-900">{{ $kapal }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-blue-600 uppercase tracking-wider">Voyage</span>
                            <p class="text-lg font-bold text-gray-900">{{ $voyage }}</p>
                        </div>
                    </div>

                    @if($barangItems->whereNotNull('pricelist_buruh_id')->count() > 0)
                    <div class="mt-4">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2 block">Rincian Barang</span>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 border rounded-lg overflow-hidden">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Nama Barang</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Jumlah</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Tarif</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($barangItems->whereNotNull('pricelist_buruh_id') as $item)
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-900">{{ $item->pricelistBuruh->barang ?? '-' }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600 text-right">{{ number_format($item->jumlah, 2, ',', '.') }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600 text-right">Rp {{ number_format($item->tarif, 0, ',', '.') }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600 text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif

                    @if($tenagaKerjaItems->count() > 0)
                    <div class="mt-4">
                        <span class="text-xs font-semibold text-emerald-600 uppercase tracking-wider mb-2 block font-bold">Tenaga Kerja / Buruh</span>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 border rounded-lg overflow-hidden">
                                <thead class="bg-emerald-50">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-emerald-700 uppercase">Nama Buruh</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-emerald-700 uppercase">NIK</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-emerald-700 uppercase">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($tenagaKerjaItems as $tk)
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-900 font-medium">{{ $tk->buruh->nama ?? '-' }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-500">{{ $tk->buruh->nik ?? '-' }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-900 text-right font-semibold">Rp {{ number_format($tk->nominal, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-emerald-50 font-bold">
                                    <tr>
                                        <td colspan="2" class="px-4 py-2 text-sm text-right text-emerald-800 uppercase">Total Tenaga Kerja</td>
                                        <td class="px-4 py-2 text-sm text-right text-emerald-900">Rp {{ number_format($tenagaKerjaItems->sum('nominal'), 0, ',', '.') }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    @endif

                    @if($firstBarang && ($firstBarang->adjustment != 0))
                    <div class="mt-4 flex justify-between items-center p-3 bg-white border border-blue-200 rounded-lg">
                        <div>
                            <span class="text-xs font-semibold text-gray-500 uppercase block">Adjustment</span>
                            <p class="text-sm italic text-gray-600">{{ $firstBarang->notes_adjustment ?: 'Tidak ada catatan' }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-lg font-bold @if($firstBarang->adjustment > 0) text-green-600 @else text-red-600 @endif">
                                {{ $firstBarang->adjustment > 0 ? '+' : '' }} Rp {{ number_format($firstBarang->adjustment, 0, ',', '.') }}
                            </p>
                        </div>
                    </div>
                    @endif
                    
                    <div class="mt-4 flex justify-end">
                        <div class="bg-blue-600 px-4 py-2 rounded-lg shadow-md text-right">
                            <span class="text-xs font-semibold text-blue-100 uppercase">Total Nominal Kapal</span>
                            <p class="text-xl font-black text-white">
                                Rp {{ number_format($barangItems->count() > 0 ? ($barangItems->sum('subtotal') + ($firstBarang->adjustment ?? 0)) : $tenagaKerjaItems->sum('nominal'), 0, ',', '.') }}
                            </p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    @if($biayaKapal->tkbmDetails->count() > 0)
    <div class="mt-8">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Detail TKBM</h3>
        <div class="space-y-6">
            @php
                $groupedTkbm = $biayaKapal->tkbmDetails->groupBy(function($item) {
                     return ($item->kapal ?? '-') . '|' . ($item->voyage ?? '-') . '|' . ($item->no_referensi ?? '-') . '|' . ($item->tanggal_invoice_vendor ?? '-');
                });
            @endphp
            @foreach($groupedTkbm as $groupKey => $details)
                @php
                    list($kapal, $voyage, $noRef, $tglVendor) = explode('|', $groupKey);
                    $first = $details->first();
                @endphp
                <div class="bg-amber-50 border-2 border-amber-200 rounded-lg p-5">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
                        <div>
                            <span class="text-xs font-semibold text-amber-600 uppercase tracking-wider">Kapal</span>
                            <p class="text-lg font-bold text-gray-900">{{ $kapal }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-amber-600 uppercase tracking-wider">Voyage</span>
                            <p class="text-lg font-bold text-gray-900">{{ $voyage }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-amber-600 uppercase tracking-wider">No. Ref</span>
                            <p class="text-lg font-bold text-gray-900">{{ $noRef }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-amber-600 uppercase tracking-wider">Tgl Vendor</span>
                            <p class="text-lg font-bold text-gray-900">{{ $tglVendor != '-' ? \Carbon\Carbon::parse($tglVendor)->format('d/m/Y') : '-' }}</p>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2 block">Barang</span>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 border rounded-lg overflow-hidden">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Nama Barang</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Jumlah</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Tarif</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($details as $item)
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-900">{{ $item->pricelistTkbm->nama_barang ?? '-' }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600 text-right">{{ number_format($item->jumlah, 2, ',', '.') }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600 text-right">Rp {{ number_format($item->tarif, 0, ',', '.') }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600 text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-gray-50 font-bold">
                                    <tr>
                                        <td colspan="3" class="px-4 py-2 text-sm text-right">Biaya (Items)</td>
                                        <td class="px-4 py-2 text-sm text-right">Rp {{ number_format($details->sum('subtotal'), 0, ',', '.') }}</td>
                                    </tr>
                                    @if($first->adjustment != 0)
                                    <tr>
                                        <td colspan="3" class="px-4 py-2 text-sm text-right">Adjustment</td>
                                        <td class="px-4 py-2 text-sm text-right @if($first->adjustment > 0) text-green-600 @else text-red-600 @endif">{{ $first->adjustment > 0 ? '+' : '' }} Rp {{ number_format($first->adjustment, 0, ',', '.') }}</td>
                                    </tr>
                                    @endif
                                    <tr class="bg-blue-50">
                                        <td colspan="3" class="px-4 py-2 text-sm text-right">Total Biaya Per Kapal</td>
                                        <td class="px-4 py-2 text-sm text-right">Rp {{ number_format($details->sum('subtotal') + $first->adjustment, 0, ',', '.') }}</td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="px-4 py-2 text-sm text-right">PPH (2%)</td>
                                        <td class="px-4 py-2 text-sm text-right text-red-600">- Rp {{ number_format($first->pph, 0, ',', '.') }}</td>
                                    </tr>
                                    <tr class="bg-amber-100">
                                        <td colspan="3" class="px-4 py-2 text-base text-right font-black">Grand Total Section</td>
                                        <td class="px-4 py-2 text-base text-right font-black text-amber-800">Rp {{ number_format($first->grand_total, 0, ',', '.') }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    @if($biayaKapal->airDetails->count() > 0)
    <div class="mt-8">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Detail Biaya Agen</h3>
        <div class="space-y-6">
            @php
                $groupedAir = $biayaKapal->airDetails->groupBy(function($item) {
                     return ($item->kapal ?? '-') . '|' . ($item->voyage ?? '-') . '|' . ($item->vendor ?? '-') . '|' . ($item->lokasi ?? '-') . '|' . ($item->tanggal_invoice_vendor ?? '-') . '|' . ($item->nomor_referensi ?? '-');
                });
            @endphp
            @foreach($groupedAir as $groupKey => $details)
                @php
                    $parts = explode('|', $groupKey);
                    $kapal = $parts[0] ?? '-';
                    $voyage = $parts[1] ?? '-';
                    $vendor = $parts[2] ?? '-';
                    $lokasi = $parts[3] ?? '-';
                    $tglVendor = $parts[4] ?? '-';
                    $first = $details->first();
                @endphp
                <div class="bg-cyan-50 border-2 border-cyan-200 rounded-lg p-5">
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-4">
                        <div>
                            <span class="text-xs font-semibold text-cyan-600 uppercase tracking-wider">Kapal</span>
                            <p class="text-lg font-bold text-gray-900">{{ $kapal }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-cyan-600 uppercase tracking-wider">Voyage</span>
                            <p class="text-lg font-bold text-gray-900">{{ $voyage }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-cyan-600 uppercase tracking-wider">Vendor</span>
                            <p class="text-lg font-bold text-gray-900">{{ $vendor }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-cyan-600 uppercase tracking-wider">Lokasi</span>
                            <p class="text-lg font-bold text-gray-900">{{ $lokasi }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-cyan-600 uppercase tracking-wider">Tgl Vendor</span>
                            <p class="text-lg font-bold text-gray-900">{{ $tglVendor != '-' ? \Carbon\Carbon::parse($tglVendor)->format('d/m/Y') : '-' }}</p>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2 block">Item Biaya Agen</span>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 border rounded-lg overflow-hidden">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Tipe / Keterangan</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Kuantitas (TON)</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Harga</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Jasa Air</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($details as $item)
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-900">
                                                {{ $item->type_keterangan }}
                                                @if($item->is_lumpsum)
                                                    <span class="ml-2 px-2 py-0.5 bg-gray-100 text-gray-600 text-[10px] rounded">LUMPSUM</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-2 text-sm text-gray-600 text-right">{{ $item->is_lumpsum ? '-' : number_format($item->kuantitas, 2, ',', '.') }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600 text-right">Rp {{ number_format($item->harga, 0, ',', '.') }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600 text-right">Rp {{ number_format($item->jasa_air, 0, ',', '.') }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600 text-right">Rp {{ number_format($item->sub_total, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-gray-50 font-bold">
                                    <tr>
                                        <td colspan="4" class="px-4 py-2 text-sm text-right">Subtotal Section</td>
                                        <td class="px-4 py-2 text-sm text-right">Rp {{ number_format($details->sum('sub_total'), 0, ',', '.') }}</td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="px-4 py-2 text-sm text-right">PPh 2%</td>
                                        <td class="px-4 py-2 text-sm text-right text-red-600">- Rp {{ number_format($details->sum('pph'), 0, ',', '.') }}</td>
                                    </tr>
                                    <tr class="bg-cyan-100 uppercase">
                                        <td colspan="4" class="px-4 py-2 text-base text-right font-black">Grand Total Section</td>
                                        <td class="px-4 py-2 text-base text-right font-black text-cyan-900">Rp {{ number_format($details->sum('grand_total'), 0, ',', '.') }}</td>
                                    </tr>
                                </tfoot>

                            </table>
                        </div>
                    </div>
                    
                    @if($first->penerima || $first->nomor_rekening || $first->nomor_referensi)
                    <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                        @if($first->penerima)
                        <div>
                            <span class="text-gray-500">Penerima:</span>
                            <span class="font-semibold">{{ $first->penerima }}</span>
                        </div>
                        @endif
                        @if($first->nomor_rekening)
                        <div>
                            <span class="text-gray-500">No. Rekening:</span>
                            <span class="font-semibold">{{ $first->nomor_rekening }} {{ $first->bank ? '(' . $first->bank->name . ')' : '' }}</span>
                        </div>
                        @endif
                        @if($first->nomor_referensi)
                        <div>
                            <span class="text-gray-500">Ref Vendor:</span>
                            <span class="font-semibold">{{ $first->nomor_referensi }}</span>
                        </div>
                        @endif
                    </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
    @endif
    @if($biayaKapal->truckingDetails->count() > 0)
    <div class="mt-8">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Detail Biaya Trucking</h3>
        <div class="space-y-6">
            @foreach($biayaKapal->truckingDetails as $trucking)
                <div class="bg-blue-50 border-2 border-blue-200 rounded-lg p-5">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div>
                            <span class="text-xs font-semibold text-blue-600 uppercase tracking-wider">Kapal</span>
                            <p class="text-lg font-bold text-gray-900">{{ $trucking->kapal }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-blue-600 uppercase tracking-wider">Voyage</span>
                            <p class="text-lg font-bold text-gray-900">{{ $trucking->voyage }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-blue-600 uppercase tracking-wider">Vendor Trucking</span>
                            <p class="text-lg font-bold text-gray-900">{{ $trucking->nama_vendor }}</p>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2 block">Kontainer</span>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 border rounded-lg overflow-hidden">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">No. Kontainer</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Size</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Seal</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @php
                                        $noBls = is_array($trucking->no_bl) ? $trucking->no_bl : [];
                                    @endphp
                                    @foreach($noBls as $blId)
                                        @php
                                            $detail = $blDetails[$blId] ?? null;
                                        @endphp
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-900 font-medium">{{ $detail->kontainer ?? $blId }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600">
                                                @if($detail && $detail->size)
                                                    <span class="bg-gray-100 px-2 py-0.5 rounded text-xs">{{ $detail->size }}ft</span>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td class="px-4 py-2 text-sm text-gray-600">{{ $detail->seal ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                    @if(empty($noBls))
                                        <tr>
                                            <td colspan="3" class="px-4 py-3 text-sm text-gray-500 text-center italic">Tidak ada kontainer terpilih</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4 border-t border-blue-200 pt-4">
                        <div class="bg-white p-3 rounded-lg border border-blue-100 shadow-sm">
                            <span class="text-xs font-semibold text-gray-500 uppercase">Subtotal</span>
                            <p class="text-lg font-bold text-gray-900">Rp {{ number_format($trucking->subtotal, 0, ',', '.') }}</p>
                        </div>
                        <div class="bg-white p-3 rounded-lg border border-blue-100 shadow-sm">
                            <span class="text-xs font-semibold text-red-500 uppercase">PPh 2%</span>
                            <p class="text-lg font-bold text-red-600">- Rp {{ number_format($trucking->pph, 0, ',', '.') }}</p>
                        </div>
                        <div class="bg-blue-600 p-3 rounded-lg shadow-md">
                            <span class="text-xs font-semibold text-blue-100 uppercase">Total Biaya</span>
                            <p class="text-xl font-black text-white">Rp {{ number_format($trucking->total_biaya, 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    @if($biayaKapal->stuffingDetails->count() > 0)
    <div class="mt-8">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Detail Stuffing</h3>
        <div class="space-y-6">
            @foreach($biayaKapal->stuffingDetails as $stuffing)
                <div class="bg-rose-50 border-2 border-rose-200 rounded-lg p-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <span class="text-xs font-semibold text-rose-600 uppercase tracking-wider">Kapal</span>
                            <p class="text-lg font-bold text-gray-900">{{ $stuffing->kapal }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-rose-600 uppercase tracking-wider">Voyage</span>
                            <p class="text-lg font-bold text-gray-900">{{ $stuffing->voyage }}</p>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2 block">Tanda Terima</span>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 border rounded-lg overflow-hidden">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase whitespace-nowrap">No. Surat Jalan</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase whitespace-nowrap">No. Kontainer</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase whitespace-nowrap">Pengirim</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase whitespace-nowrap">Penerima</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($stuffing->getTandaTerimas() as $tt)
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-900 whitespace-nowrap">{{ $tt->no_surat_jalan }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600 whitespace-nowrap">{{ $tt->no_kontainer ?: '-' }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600 whitespace-nowrap text-xs">{{ $tt->pengirim }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600 whitespace-nowrap text-xs">{{ $tt->penerima }}</td>
                                        </tr>
                                    @endforeach
                                    @if(empty($stuffing->tanda_terima_ids))
                                        <tr>
                                            <td colspan="4" class="px-4 py-3 text-sm text-gray-500 text-center italic">Tidak ada Tanda Terima terpilih</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    @if($biayaKapal->labuhTambatDetails->count() > 0)
    <div class="mt-8">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Detail Labuh Tambat</h3>
        <div class="space-y-6">
            @php
                $groupedLabuh = $biayaKapal->labuhTambatDetails->groupBy(function($item) {
                     return ($item->kapal ?? '-') . '|' . ($item->voyage ?? '-') . '|' . ($item->vendor ?? '-') . '|' . ($item->lokasi ?? '-') . '|' . ($item->tanggal_invoice_vendor ?? '-') . '|' . ($item->nomor_referensi ?? $item->no_referensi ?? '-');
                });
            @endphp
            @foreach($groupedLabuh as $groupKey => $details)
                @php
                    $parts = explode('|', $groupKey);
                    $kapal = $parts[0] ?? '-';
                    $voyage = $parts[1] ?? '-';
                    $vendor = $parts[2] ?? '-';
                    $lokasi = $parts[3] ?? '-';
                    $tglVendor = $parts[4] ?? '-';
                    $first = $details->first();
                @endphp
                <div class="bg-indigo-50 border-2 border-indigo-200 rounded-lg p-5">
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-4">
                        <div>
                            <span class="text-xs font-semibold text-indigo-600 uppercase tracking-wider">Kapal</span>
                            <p class="text-lg font-bold text-gray-900">{{ $kapal }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-indigo-600 uppercase tracking-wider">Voyage</span>
                            <p class="text-lg font-bold text-gray-900">{{ $voyage }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-indigo-600 uppercase tracking-wider">Vendor</span>
                            <p class="text-lg font-bold text-gray-900">{{ $vendor }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-indigo-600 uppercase tracking-wider">Lokasi</span>
                            <p class="text-lg font-bold text-gray-900">{{ $lokasi }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-indigo-600 uppercase tracking-wider">Tgl Vendor</span>
                            <p class="text-lg font-bold text-gray-900">{{ $tglVendor != '-' ? \Carbon\Carbon::parse($tglVendor)->format('d/m/Y') : '-' }}</p>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2 block">Item Labuh Tambat</span>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 border rounded-lg overflow-hidden">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Tipe / Keterangan</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Kuantitas (GT)</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Harga</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($details as $item)
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-900">
                                                {{ $item->type_keterangan }}
                                                @if($item->is_lumpsum)
                                                    <span class="ml-2 px-2 py-0.5 bg-gray-100 text-gray-600 text-[10px] rounded">LUMPSUM</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-2 text-sm text-gray-600 text-right">{{ $item->is_lumpsum ? '-' : number_format($item->kuantitas, 2, ',', '.') }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600 text-right">Rp {{ number_format($item->harga, 0, ',', '.') }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600 text-right">Rp {{ number_format($item->sub_total, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-gray-50 font-bold">
                                    <tr>
                                        <td colspan="3" class="px-4 py-2 text-sm text-right">Subtotal Section</td>
                                        <td class="px-4 py-2 text-sm text-right">Rp {{ number_format($details->sum('sub_total'), 0, ',', '.') }}</td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="px-4 py-2 text-sm text-right">PPN (11%)</td>
                                        <td class="px-4 py-2 text-sm text-right text-gray-600">Rp {{ number_format($details->sum('ppn'), 0, ',', '.') }}</td>
                                    </tr>
                                    @if($details->sum('biaya_materai') > 0)
                                    <tr>
                                        <td colspan="3" class="px-4 py-2 text-sm text-right">Biaya Materai</td>
                                        <td class="px-4 py-2 text-sm text-right text-gray-600">Rp {{ number_format($details->sum('biaya_materai'), 0, ',', '.') }}</td>
                                    </tr>
                                    @endif
                                    <tr class="bg-indigo-100 uppercase">
                                        <td colspan="3" class="px-4 py-2 text-base text-right font-black">Grand Total Section</td>
                                        <td class="px-4 py-2 text-base text-right font-black text-indigo-900">Rp {{ number_format($details->sum('grand_total'), 0, ',', '.') }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    
                    @if($first->penerima || $first->nomor_rekening || $first->nomor_referensi)
                    <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                        @if($first->penerima)
                        <div>
                            <span class="text-gray-500">Penerima:</span>
                            <span class="font-semibold">{{ $first->penerima }}</span>
                        </div>
                        @endif
                        @if($first->nomor_rekening)
                        <div>
                            <span class="text-gray-500">No. Rekening:</span>
                            <span class="font-semibold">{{ $first->nomor_rekening }} {{ $first->bank ? '(' . $first->bank->name . ')' : '' }}</span>
                        </div>
                        @endif
                        @if($first->nomor_referensi)
                        <div>
                            <span class="text-gray-500">Ref Vendor:</span>
                            <span class="font-semibold">{{ $first->nomor_referensi }}</span>
                        </div>
                        @endif
                    </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
    @endif
    @if($biayaKapal->oppOptDetails->count() > 0)
    <div class="mt-8">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Detail OPP/OPT</h3>
        <div class="space-y-6">
            @php
                $groupedOppOpt = $biayaKapal->oppOptDetails->groupBy(function($item) {
                     return ($item->kapal ?? '-') . '|' . ($item->voyage ?? '-');
                });
            @endphp
            @foreach($groupedOppOpt as $groupKey => $details)
                @php
                    $parts = explode('|', $groupKey);
                    $kapal = $parts[0] ?? '-';
                    $voyage = $parts[1] ?? '-';
                    $first = $details->first();
                @endphp
                <div class="bg-purple-50 border-2 border-purple-200 rounded-lg p-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <span class="text-xs font-semibold text-purple-600 uppercase tracking-wider">Kapal</span>
                            <p class="text-lg font-bold text-gray-900">{{ $kapal }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-purple-600 uppercase tracking-wider">Voyage</span>
                            <p class="text-lg font-bold text-gray-900">{{ $voyage }}</p>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2 block">Item OPP/OPT</span>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 border rounded-lg overflow-hidden">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Kontainer / BL</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Periode Penumpukan</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Massa</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Status Kontainer</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Vendor</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Catatan</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Tarif</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($details as $item)
                                        @if(isset($item->manifests) && $item->manifests->count() > 0)
                                        @php
                                            $manifestLabels = [];
                                            foreach($item->manifests as $manifest) {
                                                $label = '';
                                                if (!empty($manifest->nomor_kontainer)) $label .= 'Kontainer: ' . $manifest->nomor_kontainer;
                                                if (!empty($manifest->nomor_bl)) $label .= ($label ? ' / ' : '') . 'BL: ' . $manifest->nomor_bl;
                                                if (empty($label)) $label = 'Manifest ID: ' . $manifest->id;
                                                $label .= ' (' . ($manifest->size_kontainer ?: '-') . ' ' . ($manifest->tipe_kontainer ?: '-') . ')';
                                                $manifestLabels[] = $label;
                                            }
                                        @endphp
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-900">{!! implode('<br>', $manifestLabels) !!}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600">
                                                @if($item->tanggal_mulai_penumpukan && $item->tanggal_selesai_penumpukan)
                                                    {{ $item->tanggal_mulai_penumpukan->format('d/m/Y') }} s.d. {{ $item->tanggal_selesai_penumpukan->format('d/m/Y') }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td class="px-4 py-2 text-sm text-gray-600">{{ $item->massa ?: '-' }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600">{{ $item->status_kontainer ? ucfirst($item->status_kontainer) : '-' }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600">{{ $item->vendor ?: '-' }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600">{{ $item->catatan ?: '-' }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600 text-right">Rp {{ number_format($item->tarif, 0, ',', '.') }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600 text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                        </tr>
                                        @endif
                                    @endforeach
                                    @if(!isset($details->first()->manifests) || $details->sum(function($item) { return $item->manifests ? $item->manifests->count() : 0; }) == 0)
                                        <tr>
                                            <td colspan="8" class="px-4 py-3 text-sm text-gray-500 text-center italic">Tidak ada item tercatat</td>
                                        </tr>
                                    @endif
                                </tbody>
                                <tfoot class="bg-gray-50 font-bold">
                                    <tr class="bg-blue-50">
                                        <td colspan="7" class="px-4 py-2 text-sm text-right">Total Nominal Kapal</td>
                                        <td class="px-4 py-2 text-sm text-right font-black text-blue-700">Rp {{ number_format($first->total_nominal, 0, ',', '.') }}</td>
                                    </tr>
                                    <tr>
                                        <td colspan="7" class="px-4 py-2 text-sm text-right">DP</td>
                                        <td class="px-4 py-2 text-sm text-right text-emerald-600">Rp {{ number_format($first->dp, 0, ',', '.') }}</td>
                                    </tr>
                                    <tr class="bg-purple-100">
                                        <td colspan="7" class="px-4 py-2 text-sm text-right">Sisa Pembayaran</td>
                                        <td class="px-4 py-2 text-sm text-right font-black text-purple-700">Rp {{ number_format($first->sisa_pembayaran, 0, ',', '.') }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif


    @if($biayaKapal->storageDetails->count() > 0)
    <div class="mt-8">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Detail Biaya Storage</h3>
        <div class="space-y-6">
            @foreach($biayaKapal->storageDetails as $storage)
                <div class="bg-sky-50 border-2 border-sky-200 rounded-lg p-5">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
                        <div>
                            <span class="text-xs font-semibold text-sky-600 uppercase tracking-wider">Kapal</span>
                            <p class="text-lg font-bold text-gray-900">{{ $storage->kapal }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-sky-600 uppercase tracking-wider">Voyage</span>
                            <p class="text-lg font-bold text-gray-900">{{ $storage->voyage }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-sky-600 uppercase tracking-wider">Vendor</span>
                            <p class="text-lg font-bold text-gray-900">{{ $storage->vendor }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-sky-600 uppercase tracking-wider">Lokasi</span>
                            <p class="text-lg font-bold text-gray-900">{{ $storage->lokasi }}</p>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2 block">Kontainer</span>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 border rounded-lg overflow-hidden">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">No. Kontainer</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Size</th>
                                        <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">Hari</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @php
                                        $kontainerIds = is_array($storage->kontainer_ids) ? $storage->kontainer_ids : [];
                                    @endphp
                                    @foreach($kontainerIds as $k)
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-900 font-medium">{{ $k['nomor_kontainer'] ?? '-' }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-600">
                                                @if(isset($k['size']))
                                                    <span class="bg-gray-100 px-2 py-0.5 rounded text-xs">{{ $k['size'] }}ft</span>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td class="px-4 py-2 text-sm text-gray-800 text-center">
                                                @if(isset($k['hari_massa_1']) || isset($k['hari_massa_2']))
                                                    <div class="flex flex-col items-center">
                                                        @if(isset($k['hari_massa_1']))
                                                            <span class="text-xs text-blue-600 font-bold">M1: {{ $k['hari_massa_1'] }} hr</span>
                                                        @endif
                                                        @if(isset($k['hari_massa_2']))
                                                            <span class="text-xs text-rose-600 font-bold">M2: {{ $k['hari_massa_2'] }} hr</span>
                                                        @endif
                                                    </div>
                                                @else
                                                    <span class="font-bold">{{ $k['hari'] ?? '1' }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    @if(empty($kontainerIds))
                                        <tr>
                                            <td colspan="3" class="px-4 py-3 text-sm text-gray-500 text-center italic">Tidak ada kontainer terpilih</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-1 md:grid-cols-5 gap-4 border-t border-sky-200 pt-4">
                        <div class="bg-white p-3 rounded-lg border border-sky-100 shadow-sm">
                            <span class="text-xs font-semibold text-gray-500 uppercase">Subtotal</span>
                            <p class="text-base font-bold text-gray-900">Rp {{ number_format($storage->subtotal, 0, ',', '.') }}</p>
                        </div>
                        <div class="bg-white p-3 rounded-lg border border-sky-100 shadow-sm">
                            <span class="text-xs font-semibold text-gray-500 uppercase">Materai</span>
                            <p class="text-base font-bold text-gray-900">Rp {{ number_format($storage->biaya_materai, 0, ',', '.') }}</p>
                        </div>
                        <div class="bg-white p-3 rounded-lg border border-sky-100 shadow-sm">
                            <span class="text-xs font-semibold text-blue-500 uppercase">PPN (11%)</span>
                            <p class="text-base font-bold text-blue-600">Rp {{ number_format($storage->ppn, 0, ',', '.') }}</p>
                        </div>
                        <div class="bg-white p-3 rounded-lg border border-sky-100 shadow-sm">
                            <span class="text-xs font-semibold text-red-500 uppercase">PPh 2%</span>
                            <p class="text-base font-bold text-red-600">- Rp {{ number_format($storage->pph, 0, ',', '.') }}</p>
                        </div>
                        <div class="bg-sky-600 p-3 rounded-lg shadow-md">
                            <span class="text-xs font-semibold text-sky-100 uppercase">Total Biaya</span>
                            <p class="text-lg font-black text-white">Rp {{ number_format($storage->total_biaya, 0, ',', '.') }}</p>
                        </div>
                    </div>
                    <div class="mt-4 bg-white p-3 rounded-lg border border-sky-100 text-sm text-gray-700">
                        <span class="font-semibold">Status pembayaran:</span>
                        @if($storage->payment_mode === 'dp')
                            <span class="ml-1 text-amber-700 font-bold">DP / Uang Muka</span>
                        @elseif($storage->payment_mode === 'pelunasan_dp')
                            <span class="ml-1 text-emerald-700 font-bold">Pelunasan DP</span>
                        @else
                            <span class="ml-1 text-emerald-700 font-bold">Lunas</span>
                        @endif
                        <span class="ml-4">Nilai tagihan: <strong>Rp {{ number_format($storage->nilai_tagihan ?: $storage->total_biaya, 0, ',', '.') }}</strong></span>
                        <span class="ml-4">Dibayar: <strong>Rp {{ number_format($storage->nominal_dibayar ?: $storage->total_biaya, 0, ',', '.') }}</strong></span>
                        @if($storage->sisa_pembayaran > 0)
                            <span class="ml-4 text-amber-700">Sisa: <strong>Rp {{ number_format($storage->sisa_pembayaran, 0, ',', '.') }}</strong></span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    @if($biayaKapal->perijinanDetails->count() > 0)
    <div class="mt-8">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-xl font-bold text-gray-800">Detail Biaya Perijinan</h3>
        </div>
        <div class="mb-4 rounded-lg border border-indigo-100 bg-indigo-50 p-4 text-sm text-gray-800">
            <span class="font-semibold">Vendor:</span> {{ $biayaKapal->nama_vendor ?: ($biayaKapal->perijinanDetails->pluck('vendor')->filter()->first() ?: '-') }}
            <span class="ml-6 font-semibold">Nomor Referensi:</span> {{ $biayaKapal->nomor_referensi ?: ($biayaKapal->perijinanDetails->pluck('nomor_referensi')->filter()->first() ?: '-') }}
            @if($biayaKapal->penerima || $biayaKapal->nomor_rekening)
                <div class="mt-2">
                    <span class="font-semibold">Transfer:</span> {{ $biayaKapal->penerima ?: '-' }}
                    @if($biayaKapal->nomor_rekening) ({{ $biayaKapal->nomor_rekening }} - {{ $biayaKapal->bank?->name ?: '-' }}) @endif
                </div>
            @endif
        </div>
        <div class="bg-white border-2 border-indigo-100 rounded-xl overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-indigo-100">
                    <thead class="bg-indigo-50/50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-bold text-indigo-900 uppercase tracking-wider">Kapal / Dokumen</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-indigo-900 uppercase tracking-wider">Rincian Biaya</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-indigo-900 uppercase tracking-wider">Keterangan</th>
                            <th class="px-6 py-4 text-right text-xs font-bold text-indigo-900 uppercase tracking-wider">Total Section</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-indigo-50">
                        @foreach($biayaKapal->perijinanDetails as $detail)
                        <tr class="hover:bg-indigo-50/30 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if(($detail->mode ?? 'perijinan') === 'karantina')
                                    <div class="text-xs font-semibold uppercase text-emerald-600">Karantina</div>
                                    @forelse($detail->karantinaItems as $karantinaItem)
                                        <div class="mt-1 text-sm font-bold text-gray-900">{{ $karantinaItem->nomor_dokumen }}</div>
                                        <div class="text-xs text-gray-500">
                                            {{ str($karantinaItem->source_type)->replace('_', ' ')->title() }} ·
                                            Rp {{ number_format($karantinaItem->nominal, 0, ',', '.') }}
                                        </div>
                                    @empty
                                        <div class="text-sm font-bold text-gray-900">{{ $detail->karantina_nomor_dokumen ?: '-' }}</div>
                                    @endforelse
                                @else
                                    <div class="text-sm font-bold text-gray-900">{{ $detail->nama_kapal }}</div>
                                    <div class="text-xs text-indigo-600 font-medium">Voyage: {{ $detail->no_voyage }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="space-y-1">
                                    <div class="flex justify-between text-xs">
                                        <span class="text-gray-500 uppercase tracking-tighter">BIAYA:</span>
                                        <span class="font-bold text-indigo-600">Rp {{ number_format($detail->jumlah_biaya, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-600">{{ $detail->keterangan ?: '-' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="text-sm font-black text-indigo-700">Rp {{ number_format($detail->jumlah_biaya, 0, ',', '.') }}</div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-indigo-900">
                        <tr>
                            <td colspan="3" class="px-6 py-4 text-right text-sm font-bold text-indigo-100 uppercase">Grand Total Perijinan</td>
                            <td class="px-6 py-4 text-right text-base font-black text-white whitespace-nowrap">
                                Rp {{ number_format($biayaKapal->perijinanDetails->sum('jumlah_biaya'), 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    @endif

    @if($biayaKapal->meratusDetails->count() > 0)
    <div class="mt-8">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Detail Tagihan Meratus</h3>
        <div class="space-y-6">
            @php
                $groupedMeratus = $biayaKapal->meratusDetails->groupBy(function($item) {
                     return ($item->kapal ?? '-') . '|' . ($item->voyage ?? '-') . '|' . ($item->meratus_stage_id ?? 'lama');
                });
            @endphp
            @foreach($groupedMeratus as $groupKey => $details)
                @php
                    [$kapal, $voyage] = explode('|', $groupKey);
                    $first = $details->first();
                @endphp
                <div class="bg-indigo-50 border-2 border-indigo-200 rounded-lg p-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <span class="text-xs font-semibold text-indigo-600 uppercase tracking-wider">Kapal</span>
                            <p class="text-lg font-bold text-gray-900">{{ $kapal }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-indigo-600 uppercase tracking-wider">Voyage</span>
                            <p class="text-lg font-bold text-gray-900">{{ $voyage }}</p>
                        </div>
                    </div>
                    @if($first->stage)
                        <p class="mb-3 text-sm font-medium text-indigo-800">
                            {{ match($first->stage->payment_mode) { 'dp' => 'DP / Uang muka', 'pelunasan_dp' => 'Pelunasan DP', default => 'Bayar langsung' } }}
                            · Nilai tagihan Rp {{ number_format($first->stage->nilai_tagihan, 0, ',', '.') }}
                            · Nominal transaksi Rp {{ number_format($first->stage->nominal_dibayar, 0, ',', '.') }}
                        </p>
                    @endif
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 border rounded-lg overflow-hidden">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Jenis Biaya</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Nomor BL</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Lokasi/Size</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Kuantitas</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Harga</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($details as $item)
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-900">{{ $item->jenis_biaya }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-600">{{ $item->nomor_bl ?: '-' }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-600">{{ $item->lokasi }} / {{ $item->size }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-600 text-right">{{ number_format($item->kuantitas, 0, ',', '.') }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-600 text-right">Rp {{ number_format($item->harga, 0, ',', '.') }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-600 text-right">Rp {{ number_format($item->sub_total, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-gray-50 font-bold">
                                <tr>
                                    <td colspan="5" class="px-4 py-2 text-sm text-right">Subtotal</td>
                                    <td class="px-4 py-2 text-sm text-right">Rp {{ number_format($details->sum('sub_total'), 0, ',', '.') }}</td>
                                </tr>
                                @if($first->ppn_active)
                                <tr>
                                    <td colspan="5" class="px-4 py-2 text-sm text-right">PPN</td>
                                    <td class="px-4 py-2 text-sm text-right">Rp {{ number_format($first->ppn, 0, ',', '.') }}</td>
                                </tr>
                                @endif
                                @if($first->pph_active)
                                <tr>
                                    <td colspan="5" class="px-4 py-2 text-sm text-right">PPH</td>
                                    <td class="px-4 py-2 text-sm text-right text-red-600">- Rp {{ number_format($first->pph, 0, ',', '.') }}</td>
                                </tr>
                                @endif
                                @if($first->biaya_materai > 0)
                                <tr>
                                    <td colspan="5" class="px-4 py-2 text-sm text-right">Materai</td>
                                    <td class="px-4 py-2 text-sm text-right">Rp {{ number_format($first->biaya_materai, 0, ',', '.') }}</td>
                                </tr>
                                @endif
                                @if($first->adjustment != 0)
                                <tr>
                                    <td colspan="5" class="px-4 py-2 text-sm text-right">Adjustment</td>
                                    <td class="px-4 py-2 text-sm text-right">Rp {{ number_format($first->adjustment, 0, ',', '.') }}</td>
                                </tr>
                                @endif
                                <tr class="bg-indigo-100">
                                    <td colspan="5" class="px-4 py-2 text-base text-right font-black">Grand Total</td>
                                    <td class="px-4 py-2 text-base text-right font-black text-indigo-800">Rp {{ number_format($details->sum('grand_total'), 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    @if($biayaKapal->temasDetails->count() > 0)
    <div class="mt-8">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Detail Tagihan Temas</h3>
        <div class="space-y-6">
            @php
                $groupedTemas = $biayaKapal->temasDetails->groupBy(function($item) {
                     return ($item->kapal ?? '-') . '|' . ($item->voyage ?? '-');
                });
            @endphp
            @foreach($groupedTemas as $groupKey => $details)
                @php
                    list($kapal, $voyage) = explode('|', $groupKey);
                    $first = $details->first();
                @endphp
                <div class="bg-blue-50 border-2 border-blue-200 rounded-lg p-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <span class="text-xs font-semibold text-blue-600 uppercase tracking-wider">Kapal</span>
                            <p class="text-lg font-bold text-gray-900">{{ $kapal }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-blue-600 uppercase tracking-wider">Voyage</span>
                            <p class="text-lg font-bold text-gray-900">{{ $voyage }}</p>
                        </div>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 border rounded-lg overflow-hidden">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Jenis Biaya</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Lokasi/Size</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Kuantitas</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Harga</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($details as $item)
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-900">{{ $item->jenis_biaya }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-600">{{ $item->lokasi }} / {{ $item->size }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-600 text-right">{{ number_format($item->kuantitas, 0, ',', '.') }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-600 text-right">Rp {{ number_format($item->harga, 0, ',', '.') }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-600 text-right">Rp {{ number_format($item->sub_total, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-gray-50 font-bold">
                                <tr>
                                    <td colspan="4" class="px-4 py-2 text-sm text-right">Subtotal</td>
                                    <td class="px-4 py-2 text-sm text-right">Rp {{ number_format($details->sum('sub_total'), 0, ',', '.') }}</td>
                                </tr>
                                @if($first->ppn_active)
                                <tr>
                                    <td colspan="4" class="px-4 py-2 text-sm text-right">PPN</td>
                                    <td class="px-4 py-2 text-sm text-right">Rp {{ number_format($first->ppn, 0, ',', '.') }}</td>
                                </tr>
                                @endif
                                @if($first->pph_active)
                                <tr>
                                    <td colspan="4" class="px-4 py-2 text-sm text-right">PPH</td>
                                    <td class="px-4 py-2 text-sm text-right text-red-600">- Rp {{ number_format($first->pph, 0, ',', '.') }}</td>
                                </tr>
                                @endif
                                @if($first->biaya_materai > 0)
                                <tr>
                                    <td colspan="4" class="px-4 py-2 text-sm text-right">Materai</td>
                                    <td class="px-4 py-2 text-sm text-right">Rp {{ number_format($first->biaya_materai, 0, ',', '.') }}</td>
                                </tr>
                                @endif
                                @if($first->adjustment != 0)
                                <tr>
                                    <td colspan="4" class="px-4 py-2 text-sm text-right">Adjustment</td>
                                    <td class="px-4 py-2 text-sm text-right">Rp {{ number_format($first->adjustment, 0, ',', '.') }}</td>
                                </tr>
                                @endif
                                <tr class="bg-blue-100">
                                    <td colspan="4" class="px-4 py-2 text-base text-right font-black">Grand Total</td>
                                    <td class="px-4 py-2 text-base text-right font-black text-blue-800">Rp {{ number_format($details->sum('grand_total'), 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    @if($biayaKapal->notaReturDetails->count() > 0)
    <div class="mt-8">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Detail Nota Retur</h3>
        <div class="space-y-6">
            @foreach($biayaKapal->notaReturDetails as $detail)
                <div class="bg-indigo-50 border-2 border-indigo-200 rounded-lg p-5">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div>
                            <span class="text-xs font-semibold text-indigo-600 uppercase tracking-wider">Nomor Invoice</span>
                            <p class="text-lg font-bold text-gray-900">{{ $detail->no_invoice ?: ($detail->voyage ?: $detail->kapal) }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-indigo-600 uppercase tracking-wider">Vendor</span>
                            <p class="text-lg font-bold text-gray-900">{{ $detail->vendor }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-indigo-600 uppercase tracking-wider">Lokasi</span>
                            <p class="text-lg font-bold text-gray-900">{{ $detail->lokasi }}</p>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-1 md:grid-cols-5 gap-4 border-t border-indigo-200 pt-4">
                        <div class="bg-white p-3 rounded-lg border border-indigo-100 shadow-sm">
                            <span class="text-xs font-semibold text-gray-500 uppercase">Subtotal</span>
                            <p class="text-base font-bold text-gray-900">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</p>
                        </div>
                        @if($detail->biaya_materai > 0)
                        <div class="bg-white p-3 rounded-lg border border-indigo-100 shadow-sm">
                            <span class="text-xs font-semibold text-gray-500 uppercase">Materai</span>
                            <p class="text-base font-bold text-gray-900">Rp {{ number_format($detail->biaya_materai, 0, ',', '.') }}</p>
                        </div>
                        @endif
                        @if($detail->pph > 0)
                        <div class="bg-white p-3 rounded-lg border border-indigo-100 shadow-sm">
                            <span class="text-xs font-semibold text-red-500 uppercase">PPh 2%</span>
                            <p class="text-base font-bold text-red-600">- Rp {{ number_format($detail->pph, 0, ',', '.') }}</p>
                        </div>
                        @endif
                        @if($detail->adjustment != 0)
                        <div class="bg-white p-3 rounded-lg border border-indigo-100 shadow-sm md:col-span-2">
                            <div class="flex justify-between items-center">
                                <div>
                                    <span class="text-xs font-semibold text-gray-500 uppercase block">Adjustment</span>
                                    <span class="text-xs text-gray-400 block italic">{{ $detail->notes_adjustment }}</span>
                                </div>
                                <p class="text-base font-bold @if($detail->adjustment > 0) text-green-600 @else text-red-600 @endif">
                                    {{ $detail->adjustment > 0 ? '+' : '' }} Rp {{ number_format($detail->adjustment, 0, ',', '.') }}
                                </p>
                            </div>
                        </div>
                        @endif
                        <div class="bg-indigo-600 p-3 rounded-lg shadow-md col-span-1 md:col-span-1">
                            <span class="text-xs font-semibold text-indigo-100 uppercase">Total Biaya</span>
                            <p class="text-lg font-black text-white">Rp {{ number_format($detail->total_biaya, 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    @if($biayaKapal->klaimDetails && $biayaKapal->klaimDetails->count() > 0)
    <div class="mt-8">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Detail Klaim</h3>
        <div class="space-y-6">
            @foreach($biayaKapal->klaimDetails as $detail)
                <div class="bg-rose-50 border-2 border-rose-200 rounded-lg p-5">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
                        <div>
                            <span class="text-xs font-semibold text-rose-600 uppercase tracking-wider">Kapal</span>
                            <p class="text-lg font-bold text-gray-900">{{ $detail->kapal ?: '-' }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-rose-600 uppercase tracking-wider">Voyage</span>
                            <p class="text-lg font-bold text-gray-900">{{ $detail->voyage ?: '-' }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-rose-600 uppercase tracking-wider">Vendor / Penerima</span>
                            <p class="text-lg font-bold text-gray-900">{{ $detail->vendor ?: ($detail->penerima ?: '-') }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-rose-600 uppercase tracking-wider">Keterangan</span>
                            <p class="text-sm text-gray-700">{{ $detail->keterangan ?: '-' }}</p>
                        </div>
                    </div>

                    @if(!empty($detail->kontainer_ids) && is_array($detail->kontainer_ids))
                    <div class="mt-4 border-t border-rose-200 pt-3">
                        <span class="text-xs font-semibold text-rose-700 uppercase tracking-wider mb-2 block">Daftar Kontainer & Biaya Klaim</span>
                        <div class="overflow-x-auto bg-white rounded-lg border border-rose-100 shadow-sm">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-rose-100/50">
                                    <tr>
                                        <th class="px-4 py-2 text-left font-semibold text-gray-700">No. Kontainer</th>
                                        <th class="px-4 py-2 text-left font-semibold text-gray-700">Size</th>
                                        <th class="px-4 py-2 text-left font-semibold text-gray-700">Keterangan</th>
                                        <th class="px-4 py-2 text-right font-semibold text-gray-700">Biaya Klaim</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($detail->kontainer_ids as $k)
                                    <tr>
                                        <td class="px-4 py-2 font-medium text-gray-900">{{ $k['nomor_kontainer'] ?? '-' }}</td>
                                        <td class="px-4 py-2 text-gray-600">{{ $k['size'] ?? '-' }}</td>
                                        <td class="px-4 py-2 text-gray-600">{{ $k['keterangan'] ?? '-' }}</td>
                                        <td class="px-4 py-2 text-right font-bold text-gray-900">Rp {{ number_format($k['biaya_klaim'] ?? 0, 0, ',', '.') }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif

                    <div class="mt-4 flex justify-end">
                        <div class="bg-rose-600 p-3 rounded-lg shadow-md text-right min-w-[200px]">
                            <span class="text-xs font-semibold text-rose-100 uppercase block">Total Biaya Klaim</span>
                            <p class="text-lg font-black text-white">Rp {{ number_format($detail->total_biaya, 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    @can('biaya-kapal-delete')
    <div class="mt-8 pt-6 border-t border-gray-200">
        <form action="{{ route('biaya-kapal.destroy', $biayaKapal->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?');" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-md transition duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                </svg>
                Hapus Data
            </button>
        </form>
    </div>
    @endcan
</div>
@endsection

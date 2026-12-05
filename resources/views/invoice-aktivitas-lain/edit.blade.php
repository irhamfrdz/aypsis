@extends('layouts.app')

@section('content')
<script>
    // Pass latest LWBP value from server to JS
    const latestLwbpValue = {{ $latestLwbpValue ?? 0 }};
</script>
<div class="container mx-auto px-4 py-6">
    <div class="mb-6">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Edit Invoice Aktivitas Lain</h1>
                <p class="text-gray-600 mt-1">Update data invoice aktivitas lain</p>
            </div>
            <a href="{{ route('invoice-aktivitas-lain.index') }}" 
               class="px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition inline-flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('invoice-aktivitas-lain.update', $invoice->id) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- Informasi Umum -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Informasi Umum</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Nomor Invoice -->
                <div>
                    <label for="nomor_invoice" class="block text-sm font-medium text-gray-700 mb-2">
                        Nomor Invoice <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="text" 
                                   name="nomor_invoice" 
                                   id="nomor_invoice" 
                                   value="{{ old('nomor_invoice', $invoice->nomor_invoice) }}"
                                   class="w-full {{ $errors->has('nomor_invoice') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm bg-gray-50"
                                   style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                                   placeholder="Loading..."
                                   readonly
                                   required>
                        <div id="invoice_loader" class="absolute right-3 top-1/2 -translate-y-1/2">
                            <svg class="animate-spin h-5 w-5 text-blue-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                    </div>
                    @error('nomor_invoice')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tanggal Invoice -->
                <div>
                    <label for="tanggal_invoice" class="block text-sm font-medium text-gray-700 mb-2">
                        Tanggal Invoice <span class="text-red-500">*</span>
                    </label>
                    <input type="date" 
                           name="tanggal_invoice" 
                           id="tanggal_invoice" 
                           value="{{ old('tanggal_invoice', $invoice->tanggal_invoice->format('Y-m-d')) }}"
                           class="w-full {{ $errors->has('tanggal_invoice') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           required>
                    @error('tanggal_invoice')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Jenis Aktivitas -->
                <div>
                    <label for="jenis_aktivitas" class="block text-sm font-medium text-gray-700 mb-2">
                        Jenis Aktivitas <span class="text-red-500">*</span>
                    </label>
                    <select name="jenis_aktivitas" 
                            id="jenis_aktivitas" 
                            class="w-full {{ $errors->has('jenis_aktivitas') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                            required>
                        <option value="">Pilih Jenis Aktivitas</option>
                        <option value="Pembayaran Kendaraan" {{ old('jenis_aktivitas', $invoice->jenis_aktivitas) == 'Pembayaran Kendaraan' ? 'selected' : '' }}>Pembayaran Kendaraan</option>
                        <option value="Pembayaran Kapal" {{ old('jenis_aktivitas', $invoice->jenis_aktivitas) == 'Pembayaran Kapal' ? 'selected' : '' }}>Pembayaran Kapal</option>
                        <option value="Pembayaran Adjustment Uang Jalan" {{ old('jenis_aktivitas', $invoice->jenis_aktivitas) == 'Pembayaran Adjustment Uang Jalan' ? 'selected' : '' }}>Pembayaran Adjustment Uang Jalan</option>
                        <option value="Pembayaran Lain-lain" {{ old('jenis_aktivitas', $invoice->jenis_aktivitas) == 'Pembayaran Lain-lain' ? 'selected' : '' }}>Pembayaran Lain-lain</option>
                    </select>
                    @error('jenis_aktivitas')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Jenis Biaya (conditional for Pembayaran Lain-lain) -->
                <div id="jenis_biaya_wrapper" class="hidden">
                    <label for="jenis_biaya_dropdown" class="block text-sm font-medium text-gray-700 mb-2">
                        Jenis Biaya
                    </label>
                    <select name="klasifikasi_biaya_umum_id" 
                            id="jenis_biaya_dropdown" 
                            class="w-full {{ $errors->has('klasifikasi_biaya_umum_id') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;">
                        <option value="">Pilih Jenis Biaya</option>
                        @foreach($klasifikasiBiayas as $klasifikasi)
                            <option value="{{ $klasifikasi->id }}" {{ old('klasifikasi_biaya_umum_id', $invoice->klasifikasi_biaya_umum_id) == $klasifikasi->id ? 'selected' : '' }}>
                                {{ $klasifikasi->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('klasifikasi_biaya_umum_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Referensi (conditional for Pembayaran Lain-lain) -->
                <div id="referensi_wrapper" class="hidden">
                    <label for="referensi" class="block text-sm font-medium text-gray-700 mb-2">
                        Referensi
                    </label>
                    <input type="text" 
                           name="referensi" 
                           id="referensi" 
                           class="w-full {{ $errors->has('referensi') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           value="{{ old('referensi', $invoice->referensi) }}"
                           placeholder="Masukkan referensi (opsional)">
                    @error('referensi')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Sub Jenis Kendaraan (conditional) -->
                <div id="sub_jenis_kendaraan_wrapper" class="hidden">
                    <label for="sub_jenis_kendaraan" class="block text-sm font-medium text-gray-700 mb-2">
                        Sub Jenis Kendaraan <span class="text-red-500">*</span>
                    </label>
                    <select name="sub_jenis_kendaraan" 
                            id="sub_jenis_kendaraan" 
                            class="w-full {{ $errors->has('sub_jenis_kendaraan') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;">
                        <option value="">Pilih Sub Jenis Kendaraan</option>
                        <option value="STNK" {{ old('sub_jenis_kendaraan', $invoice->sub_jenis_kendaraan) == 'STNK' ? 'selected' : '' }}>STNK</option>
                        <option value="KIR" {{ old('sub_jenis_kendaraan', $invoice->sub_jenis_kendaraan) == 'KIR' ? 'selected' : '' }}>KIR</option>
                        <option value="PLAT" {{ old('sub_jenis_kendaraan', $invoice->sub_jenis_kendaraan) == 'PLAT' ? 'selected' : '' }}>PLAT</option>
                        <option value="Lain-lain" {{ old('sub_jenis_kendaraan', $invoice->sub_jenis_kendaraan) == 'Lain-lain' ? 'selected' : '' }}>Lain-lain</option>
                    </select>
                    @error('sub_jenis_kendaraan')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Nomor Polisi (conditional) -->
                <div id="nomor_polisi_wrapper" class="hidden">
                    <label for="nomor_polisi" class="block text-sm font-medium text-gray-700 mb-2">
                        Nomor Polisi <span class="text-red-500">*</span>
                    </label>
                    <select name="nomor_polisi" 
                            id="nomor_polisi" 
                            class="w-full {{ $errors->has('nomor_polisi') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;">
                        <option value="">Pilih Nomor Polisi</option>
                        @foreach($mobils as $mobil)
                            <option value="{{ $mobil->nomor_polisi }}" {{ old('nomor_polisi', $invoice->nomor_polisi) == $mobil->nomor_polisi ? 'selected' : '' }}>
                                {{ $mobil->nomor_polisi }} - {{ $mobil->merek }} {{ $mobil->jenis }}
                            </option>
                        @endforeach
                    </select>
                    @error('nomor_polisi')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Nomor Voyage (conditional) -->
                <div id="nomor_voyage_wrapper" class="hidden">
                    <label for="nomor_voyage" class="block text-sm font-medium text-gray-700 mb-2">
                        Nomor Voyage <span class="text-red-500">*</span>
                    </label>
                    <select name="nomor_voyage" 
                            id="nomor_voyage" 
                            class="w-full {{ $errors->has('nomor_voyage') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;">
                        <option value="">Pilih Nomor Voyage</option>
                        @foreach($voyages as $voyage)
                            <option value="{{ $voyage->voyage }}" {{ old('nomor_voyage', $invoice->nomor_voyage) == $voyage->voyage ? 'selected' : '' }}>
                                {{ $voyage->voyage }} - {{ $voyage->nama_kapal }} ({{ $voyage->source }})
                            </option>
                        @endforeach
                    </select>
                    @error('nomor_voyage')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Invoice Vendor (conditional for Pembayaran Kapal) -->
                <div id="invoice_vendor_wrapper" class="hidden">
                    <label for="invoice_vendor" class="block text-sm font-medium text-gray-700 mb-2">
                        Invoice Vendor
                    </label>
                    <input type="text" 
                           name="invoice_vendor" 
                           id="invoice_vendor" 
                           value="{{ old('invoice_vendor', $invoice->invoice_vendor) }}"
                           class="w-full {{ $errors->has('invoice_vendor') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="Masukkan nomor invoice vendor">
                    @error('invoice_vendor')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- BL (conditional for Pembayaran Kapal) -->
                <div id="bl_wrapper" class="hidden md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Daftar BL
                    </label>
                    
                    <!-- Hidden inputs for selected BL values -->
                    <div id="bl_hidden_inputs"></div>
                    
                    <!-- Search input with dropdown -->
                    <div class="relative">
                        <div class="w-full min-h-[42px] px-3 py-2 border border-gray-300 rounded-md focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-500 bg-white cursor-text" 
                             id="bl_container"
                             onclick="document.getElementById('bl_search').focus()">
                             
                            <!-- Selected items (chips) -->
                            <div id="bl_selected_chips" class="flex flex-wrap gap-1 mb-1"></div>
                            
                            <!-- Search input -->
                            <input type="text" 
                                   id="bl_search"
                                   class="border-0 focus:ring-0 outline-none p-0 text-sm w-full"
                                   placeholder="Cari kontainer atau seal..." 
                                   autocomplete="off">
                        </div>
                        
                        <!-- Dropdown list -->
                        <div id="bl_dropdown" 
                             class="absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-md shadow-lg max-h-60 overflow-auto hidden">
                            @foreach($bls as $bl)
                                <div class="bl-option px-3 py-2 cursor-pointer hover:bg-blue-50 border-b border-gray-100"
                                     data-id="{{ $bl->id }}"
                                     data-text="{{ $bl->nomor_bl }}"
                                     data-kontainer="{{ $bl->nomor_kontainer ?? 'N/A' }}"
                                     data-seal="{{ $bl->no_seal ?? 'N/A' }}"
                                     data-voyage="{{ $bl->no_voyage ?? '' }}">
                                    <div class="font-medium text-gray-900">{{ $bl->nomor_kontainer ?? 'N/A' }}</div>
                                    <div class="text-xs text-gray-600">Seal: {{ $bl->no_seal ?? 'N/A' }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    
                    <div class="mt-2 flex justify-between items-center">
                        <span id="bl_selectedCount" class="text-sm text-blue-600">
                            Terpilih: 0 dari {{ count($bls) }} BL
                        </span>
                        <div class="flex gap-2">
                            <button type="button" 
                                    id="bl_selectAllBtn"
                                    class="px-3 py-1 bg-blue-500 hover:bg-blue-600 text-white text-xs rounded transition">
                                Pilih Semua
                            </button>
                            <button type="button" 
                                    id="bl_clearAllBtn"
                                    class="px-3 py-1 bg-red-500 hover:bg-red-600 text-white text-xs rounded transition">
                                Hapus Semua
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Klasifikasi Biaya (conditional for Pembayaran Kapal) -->
                <div id="klasifikasi_biaya_wrapper" class="hidden">
                    <label for="klasifikasi_biaya_select" class="block text-sm font-medium text-gray-700 mb-2">
                        Klasifikasi Biaya <span class="text-red-500">*</span>
                    </label>
                    <select name="klasifikasi_biaya_id" 
                            id="klasifikasi_biaya_select" 
                            class="w-full {{ $errors->has('klasifikasi_biaya_id') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;">
                        <option value="">Pilih Klasifikasi Biaya</option>
                        @foreach($klasifikasiBiayas as $klasifikasi)
                            <option value="{{ $klasifikasi->id }}" data-nama="{{ $klasifikasi->nama }}" {{ old('klasifikasi_biaya_id', $invoice->klasifikasi_biaya_id) == $klasifikasi->id ? 'selected' : '' }}>
                                {{ $klasifikasi->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('klasifikasi_biaya_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Vendor Dokumen (conditional for Klasifikasi Biaya "biaya dokumen") -->
                <div id="vendor_dokumen_wrapper" class="hidden">
                    <label for="vendor_dokumen_select" class="block text-sm font-medium text-gray-700 mb-2">
                        Vendor Dokumen <span class="text-red-500">*</span>
                    </label>
                    <select name="pricelist_biaya_dokumen_id" 
                            id="vendor_dokumen_select" 
                            class="w-full {{ $errors->has('pricelist_biaya_dokumen_id') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;">
                        <option value="">Pilih Vendor Dokumen</option>
                        @foreach($pricelistBiayaDokumen as $pricelist)
                            <option value="{{ $pricelist->id }}" 
                                    data-biaya="{{ $pricelist->biaya }}" 
                                    {{ old('pricelist_biaya_dokumen_id', $invoice->pricelist_biaya_dokumen_id) == $pricelist->id ? 'selected' : '' }}>
                                {{ $pricelist->nama_vendor }} - Rp {{ number_format($pricelist->biaya, 0, ',', '.') }}
                            </option>
                        @endforeach
                    </select>
                    @error('pricelist_biaya_dokumen_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Vendor Labuh Tambat (conditional for Klasifikasi Biaya "biaya labuh tambat") -->
                <div id="vendor_labuh_tambat_wrapper" class="hidden">
                    <label for="vendor_labuh_tambat" class="block text-sm font-medium text-gray-700 mb-2">
                        Vendor Labuh Tambat <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           name="vendor_labuh_tambat" 
                           id="vendor_labuh_tambat" 
                           value="{{ old('vendor_labuh_tambat', $invoice->vendor_labuh_tambat) }}"
                           class="w-full {{ $errors->has('vendor_labuh_tambat') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="Masukkan nama vendor labuh tambat">
                    @error('vendor_labuh_tambat')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    <label for="tanggal_invoice_vendor" class="block text-sm font-medium text-gray-700 mb-2 mt-4">
                        Tanggal Invoice Vendor
                    </label>
                    <input type="date" 
                           name="tanggal_invoice_vendor" 
                           id="tanggal_invoice_vendor" 
                           value="{{ old('tanggal_invoice_vendor', $invoice->tanggal_invoice_vendor ? $invoice->tanggal_invoice_vendor->format('Y-m-d') : '') }}"
                           class="w-full {{ $errors->has('tanggal_invoice_vendor') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;">
                    @error('tanggal_invoice_vendor')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Perhitungan Labuh Tambat (conditional for Labuh Tambat) -->
                <div id="labuh_tambat_calculation_wrapper" class="hidden md:col-span-2 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-1 gap-6">
                        <div>
                            <label for="nomor_rekening_labuh" class="block text-sm font-medium text-gray-700 mb-2">
                                Nomor Rekening
                            </label>
                            <input type="text" 
                                   id="nomor_rekening_labuh" 
                                   name="nomor_rekening_labuh"
                                   value="{{ $invoice->nomor_rekening_labuh }}"
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                   style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                                   placeholder="Masukkan nomor rekening...">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label for="sub_total_labuh" class="block text-sm font-medium text-gray-700 mb-2">
                                Sub Total <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">Rp</span>
                                <input type="text" 
                                       id="sub_total_labuh" 
                                       name="sub_total_labuh"
                                       value="{{ number_format($invoice->subtotal, 0, ',', '.') }}"
                                       class="w-full pl-10 border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                       style="height: 38px; padding: 6px 12px 6px 40px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                                       placeholder="0">
                            </div>
                        </div>
                        <div>
                            <label for="pph_labuh" class="block text-sm font-medium text-gray-700 mb-2">
                                PPH 2%
                            </label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">Rp</span>
                                <input type="text" 
                                       id="pph_labuh" 
                                       name="pph_labuh"
                                       value="{{ number_format($invoice->pph, 0, ',', '.') }}"
                                       class="w-full pl-10 bg-gray-100 cursor-not-allowed border-gray-300 rounded-md shadow-sm"
                                       style="height: 38px; padding: 6px 12px 6px 40px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                                       placeholder="0"
                                       readonly>
                            </div>
                            <p class="mt-1 text-xs text-blue-600 font-medium">PPH = 2% × Sub Total</p>
                        </div>
                        <div>
                            <label for="total_labuh" class="block text-sm font-medium text-gray-700 mb-2">
                                Total
                            </label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">Rp</span>
                                <input type="text" 
                                       id="total_labuh" 
                                       value="{{ number_format($invoice->grand_total, 0, ',', '.') }}"
                                       class="w-full pl-10 bg-green-50 font-semibold cursor-not-allowed border-gray-300 rounded-md shadow-sm"
                                       style="height: 38px; padding: 6px 12px 6px 40px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                                       placeholder="0"
                                       readonly>
                            </div>
                            <p class="mt-1 text-xs text-green-600 font-medium">Total = Sub Total - PPH</p>
                        </div>
                    </div>
                </div>

                <!-- Perhitungan Biaya PBM (multi-row for Biaya PBM) -->
                <div id="biaya_pbm_wrapper" class="hidden md:col-span-2 space-y-4">
                    <div class="flex justify-between items-center mb-2">
                        <h3 class="text-sm font-semibold text-gray-800 uppercase tracking-wider">Detail Invoice PBM</h3>
                        <button type="button" 
                                id="add_pbm_row_btn"
                                class="px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-lg transition transform active:scale-95 flex items-center">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Tambah Invoice
                        </button>
                    </div>
                    <div class="overflow-x-auto border border-gray-200 rounded-lg shadow-sm">
                        <table class="min-w-full divide-y divide-gray-200" id="pbm_table">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="px-3 py-3 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">No. Invoice/Ref</th>
                                    <th class="px-3 py-3 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Nama Kapal</th>
                                    <th class="px-3 py-3 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">No. Voyage (Opsional)</th>
                                    <th class="px-3 py-3 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Penerima</th>
                                    <th class="px-3 py-3 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">No. Bank</th>
                                    <th class="px-3 py-3 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Nama Bank</th>
                                    <th class="px-3 py-3 text-right text-[10px] font-bold text-gray-600 uppercase tracking-wider">Nominal Bayar</th>
                                    <th class="px-3 py-3 text-right text-[10px] font-bold text-gray-600 uppercase tracking-wider">Biaya Admin</th>
                                    <th class="px-3 py-3 text-left text-[10px] font-bold text-gray-600 uppercase tracking-wider">Catatan</th>
                                    <th class="px-3 py-3 text-right text-[10px] font-bold text-gray-600 uppercase tracking-wider">Total</th>
                                    <th class="px-1 py-3 text-center text-[10px] font-bold text-gray-600 uppercase tracking-wider w-10"></th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-100" id="pbm_tbody">
                                <!-- Existing rows will be loaded by JS -->
                            </tbody>
                            <tfoot class="bg-gray-50 border-t border-gray-200 font-bold">
                                <tr>
                                    <td colspan="8" class="px-3 py-3 text-right text-xs font-bold text-gray-700 uppercase italic">Adjustment:</td>
                                    <td class="px-3 py-3 text-right">
                                        <div class="relative">
                                            <span class="absolute left-2 top-1/2 -translate-y-1/2 text-gray-400 text-[10px]">Rp</span>
                                            <input type="text" name="pbm_biaya_adjustment" id="pbm_biaya_adjustment" value="{{ number_format($invoice->biaya_adjustment ?? 0, 0, ',', '.') }}" class="w-full pl-6 text-right border-gray-300 rounded-md text-sm font-bold text-pink-600 shadow-sm focus:ring-blue-500 focus:border-blue-500 pbm-adj-calc" placeholder="0">
                                        </div>
                                    </td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td colspan="8" class="px-3 py-3 text-right text-xs font-bold text-gray-700 uppercase italic">Grand Total PBM:</td>
                                    <td class="px-3 py-3 text-right text-sm font-black text-blue-700" id="grand_total_pbm_sum">Rp 0</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Nama Barang dan Jumlah (conditional for Klasifikasi Biaya "buruh") -->
                <div id="barang_wrapper" class="hidden md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Daftar Barang <span class="text-red-500">*</span>
                    </label>
                    <div id="barang_container" class="space-y-3">
                        <!-- Dynamic barang inputs will be added here -->
                    </div>
                    <button type="button" 

                            id="add_barang_btn" 
                            class="mt-3 px-4 py-2 bg-green-500 hover:bg-green-600 text-white text-sm rounded-lg transition inline-flex items-center">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Tambah Barang
                    </button>
                </div>

                <!-- Surat Jalan (conditional for Adjustment) -->
                <div id="surat_jalan_wrapper" class="hidden">
                    <label for="surat_jalan_select" class="block text-sm font-medium text-gray-700 mb-2">
                        Surat Jalan <span class="text-red-500">*</span>
                    </label>
                    <input type="hidden" name="surat_jalan_source" id="surat_jalan_source" value="{{ old('surat_jalan_source', $invoice->surat_jalan_source ?? '') }}">
                    <select name="surat_jalan_id" 
                            id="surat_jalan_select" 
                            class="w-full {{ $errors->has('surat_jalan_id') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;">
                        <option value="">Pilih Surat Jalan</option>
                        @foreach($suratJalans as $sj)
                            <option value="{{ $sj->id }}" 
                                    data-uang-jalan="{{ $sj->uang_jalan }}" 
                                    data-source="{{ $sj->source }}"
                                 {{ old('surat_jalan_id', $invoice->surat_jalan_id) == $sj->id && (!old('surat_jalan_source', $invoice->surat_jalan_source) || old('surat_jalan_source', $invoice->surat_jalan_source) === $sj->source) ? 'selected' : '' }}>
                                {{ $sj->no_surat_jalan }} - {{ $sj->tujuan_pengiriman }} (Rp {{ number_format($sj->uang_jalan, 0, ',', '.') }})
                                @if(isset($sj->source))
                                    - [{{ $sj->source == 'regular' ? 'Regular' : 'Bongkar' }}]
                                @endif
                            </option>
                        @endforeach
                    </select>
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const sjSelect = document.getElementById('surat_jalan_select');
                            const sjSource = document.getElementById('surat_jalan_source');
                            
                            function updateSjSource() {
                                const selectedOption = sjSelect.options[sjSelect.selectedIndex];
                                if (selectedOption && selectedOption.value) {
                                    sjSource.value = selectedOption.getAttribute('data-source') || 'regular';
                                } else {
                                    sjSource.value = '';
                                }

                                if (typeof updateUangJalanDisplay === 'function') {
                                    updateUangJalanDisplay();
                                }
                            }
                            
                            if (sjSelect) {
                                sjSelect.addEventListener('change', updateSjSource);
                                // Set initial value if already selected
                                if (sjSelect.value) updateSjSource();
                                
                                // Also handle jQuery change if select2 is used
                                $(sjSelect).on('select2:select', updateSjSource);
                            }
                        });
                    </script>
                    
                    <!-- Uang Jalan Info Summary -->
                    <div id="uang_jalan_info" class="mt-3 p-3 bg-blue-50 rounded-lg border border-blue-200 hidden">
                        <h4 class="text-xs font-bold text-blue-800 uppercase tracking-wider mb-2">Ringkasan Uang Jalan</h4>
                        <div class="space-y-1 text-sm">
                            <div class="flex justify-between text-gray-600">
                                <span>Uang Jalan Saat Ini:</span>
                                <span id="current_uang_jalan_display" class="font-medium">Rp 0</span>
                            </div>
                            <div class="flex justify-between text-gray-600">
                                <span id="adjustment_label">Penyesuaian:</span>
                                <span id="adjustment_display" class="font-medium">Rp 0</span>
                            </div>
                            <div class="flex justify-between pt-1 border-t border-blue-200 font-bold text-blue-700">
                                <span>Estimasi Uang Jalan Baru:</span>
                                <span id="new_uang_jalan_display">Rp 0</span>
                            </div>
                        </div>
                    </div>
                    @error('surat_jalan_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Jenis Penyesuaian (conditional for Adjustment) -->
                <div id="jenis_penyesuaian_wrapper" class="hidden">
                    <label for="jenis_penyesuaian_select" class="block text-sm font-medium text-gray-700 mb-2">
                        Jenis Penyesuaian <span class="text-red-500">*</span>
                    </label>
                    <select name="jenis_penyesuaian" 
                            id="jenis_penyesuaian_select" 
                            class="w-full {{ $errors->has('jenis_penyesuaian') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;">
                        <option value="">Pilih Jenis Penyesuaian</option>
                        <option value="pengembalian penuh" {{ old('jenis_penyesuaian', $invoice->jenis_penyesuaian) == 'pengembalian penuh' ? 'selected' : '' }}>Pengembalian Penuh</option>
                        <option value="pengembalian sebagian" {{ old('jenis_penyesuaian', $invoice->jenis_penyesuaian) == 'pengembalian sebagian' ? 'selected' : '' }}>Pengembalian Sebagian</option>
                        <option value="penambahan" {{ old('jenis_penyesuaian', $invoice->jenis_penyesuaian) == 'penambahan' ? 'selected' : '' }}>Penambahan</option>
                    </select>
                    @error('jenis_penyesuaian')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tipe Penyesuaian (conditional for Adjustment with 'penambahan') -->
                <div id="tipe_penyesuaian_wrapper" class="hidden md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Tipe Penyesuaian <span class="text-red-500">*</span>
                    </label>
                    <div id="tipe_penyesuaian_container" class="space-y-3">
                        <!-- Dynamic tipe penyesuaian inputs will be added here -->
                    </div>
                    <button type="button" 
                            id="add_tipe_penyesuaian_btn" 
                            class="mt-3 px-4 py-2 bg-green-500 hover:bg-green-600 text-white text-sm rounded-lg transition inline-flex items-center">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Tambah Tipe Penyesuaian
                    </button>
                </div>

                <!-- Jumlah Retur Galon (conditional for Adjustment with 'retur galon') -->
                <div id="jumlah_retur_wrapper" class="hidden">
                    <label for="jumlah_retur" class="block text-sm font-medium text-gray-700 mb-2">
                        Jumlah Retur <span class="text-red-500">*</span>
                    </label>
                    <input type="number" 
                           name="jumlah_retur" 
                           id="jumlah_retur" 
                           value="{{ old('jumlah_retur', $invoice->jumlah_retur) }}"
                           min="1"
                           step="1"
                           class="w-full {{ $errors->has('jumlah_retur') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="Masukkan jumlah galon">
                    @error('jumlah_retur')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Penerima (hidden for Biaya Listrik) -->
                <div id="penerima_wrapper">
                    <label for="penerima" class="block text-sm font-medium text-gray-700 mb-2">
                        Penerima <span class="text-red-500">*</span>
                    </label>
                    <select name="penerima" 
                            id="penerima" 
                            class="w-full {{ $errors->has('penerima') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;">
                        <option value="">Pilih Penerima</option>
                        @foreach($karyawans as $karyawan)
                            <option value="{{ $karyawan->nama_lengkap }}" {{ old('penerima', $invoice->penerima) == $karyawan->nama_lengkap ? 'selected' : '' }}>
                                {{ $karyawan->nama_lengkap }}
                            </option>
                        @endforeach
                    </select>
                    @error('penerima')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Vendor (conditional for Biaya Listrik) -->
                <div id="vendor_listrik_wrapper" class="hidden">
                    <label for="vendor_listrik" class="block text-sm font-medium text-gray-700 mb-2">
                        Vendor Listrik <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           name="vendor_listrik" 
                           id="vendor_listrik" 
                           value="{{ old('vendor_listrik', $invoice->vendor_listrik) }}"
                           class="w-full {{ $errors->has('vendor_listrik') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="Masukkan nama vendor (misal: PLN, dll)">
                    @error('vendor_listrik')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Biaya Listrik Multiple Entries -->
                <div id="biaya_listrik_wrapper" class="hidden md:col-span-2">
                    <div class="flex justify-between items-center mb-3">
                        <label class="block text-sm font-medium text-gray-700">
                            Detail Biaya Listrik <span class="text-red-500">*</span>
                        </label>
                        <button type="button" 
                                id="add_biaya_listrik_btn"
                                class="px-3 py-1 bg-green-500 hover:bg-green-600 text-white text-sm rounded-lg transition inline-flex items-center">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Tambah Biaya Listrik
                        </button>
                    </div>
                    <div id="biaya_listrik_container" class="space-y-4">
                        <!-- Biaya listrik entries will be added here dynamically -->
                    </div>
                </div>

                <!-- Biaya Utilities / Alat Berat -->
                <div id="biaya_utilities_wrapper" class="{{ $invoice->biayaUtility->count() > 0 ? '' : 'hidden' }} md:col-span-2">
                    <div class="flex justify-between items-center mb-4">
                        <label class="flex items-center text-lg font-bold text-yellow-800">
                            <span class="bg-yellow-100 p-2 rounded-lg mr-3">
                                <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                </svg>
                            </span>
                            Detail Biaya Utilities (Alat Berat)
                        </label>
                        <button type="button" 
                                id="add_biaya_utilities_btn"
                                class="inline-flex items-center px-4 py-2 bg-yellow-600 hover:bg-yellow-700 text-white text-sm font-bold rounded-xl transition-all shadow-md hover:shadow-lg transform active:scale-95">
                            <svg class="w-5 h-5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Tambah Alat Berat
                        </button>
                    </div>

                    <div class="bg-white rounded-2xl border-2 border-yellow-200 shadow-sm overflow-hidden">
                        <!-- Shared Header -->
                        <div class="p-5 bg-yellow-50/50 border-b-2 border-yellow-100">
                            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                                <div>
                                    <label class="block text-[11px] font-black text-yellow-700 uppercase tracking-widest mb-1.5">Tanggal <span class="text-red-500">*</span></label>
                                    <input type="date" id="bu_shared_tanggal" class="w-full pl-3 pr-3 py-2.5 bg-white border-2 border-yellow-100 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm transition-all">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-black text-yellow-700 uppercase tracking-widest mb-1.5">Penerima <span class="text-red-500">*</span></label>
                                    <input type="text" id="bu_shared_penerima" class="w-full px-4 py-2.5 bg-white border-2 border-yellow-100 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm transition-all" placeholder="...">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-black text-yellow-700 uppercase tracking-widest mb-1.5">Vendor</label>
                                    <input type="text" id="bu_shared_vendor" class="w-full px-4 py-2.5 bg-white border-2 border-yellow-100 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm transition-all" placeholder="Nama Vendor">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-black text-yellow-700 uppercase tracking-widest mb-1.5">Kode Bayar</label>
                                    <input type="text" id="bu_shared_kode_bayar" class="w-full px-4 py-2.5 bg-white border-2 border-yellow-100 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm transition-all" placeholder="Kode ...">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-black text-yellow-700 uppercase tracking-widest mb-1.5">Referensi</label>
                                    <input type="text" id="bu_shared_referensi" class="w-full px-4 py-2.5 bg-white border-2 border-yellow-100 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm transition-all" placeholder="...">
                                </div>
                            </div>
                        </div>

                        <div id="biaya_utilities_container" class="divide-y divide-yellow-100">
                            <!-- Rows -->
                        </div>

                        <div class="p-5 bg-yellow-50/30 border-t-2 border-yellow-100">
                            <div class="flex flex-col md:flex-row justify-end items-center gap-6">
                                <div class="text-right">
                                    <span class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1">Total DPP</span>
                                    <span id="bu_total_dpp_display" class="text-lg font-bold text-gray-800">Rp 0</span>
                                </div>
                                <div class="text-right">
                                    <span class="block text-[10px] font-bold text-blue-500 uppercase tracking-widest mb-1">Total PPN 11%</span>
                                    <span id="bu_total_ppn_display" class="text-lg font-bold text-blue-600">Rp 0</span>
                                </div>
                                <div class="text-right">
                                    <span class="block text-[10px] font-bold text-orange-500 uppercase tracking-widest mb-1">Total PPh 10%</span>
                                    <input type="text" name="pph" id="bu_total_pph_display" 
                                           class="w-32 bg-white border-2 border-orange-100 rounded-xl px-3 py-1 text-sm font-bold text-orange-600 text-right focus:ring-2 focus:ring-orange-500 transition-all"
                                           placeholder="0" value="{{ number_format($invoice->pph ?? 0, 0, ',', '.') }}">
                                </div>
                                <div class="text-right">
                                    <span class="block text-[10px] font-bold text-teal-500 uppercase tracking-widest mb-1">Biaya Materai</span>
                                    <input type="text" name="biaya_materai" id="bu_biaya_materai" 
                                           class="w-32 bg-white border-2 border-teal-100 rounded-xl px-3 py-1 text-sm font-bold text-teal-600 text-right focus:ring-2 focus:ring-teal-500 transition-all"
                                           value="{{ number_format($invoice->biaya_materai ?? 0, 0, ',', '.') }}"
                                           placeholder="0">
                                </div>
                                <div class="text-right">
                                    <span class="block text-[10px] font-bold text-pink-500 uppercase tracking-widest mb-1">Adjustment</span>
                                    <input type="text" name="biaya_adjustment" id="bu_biaya_adjustment" 
                                           class="w-32 bg-white border-2 border-pink-100 rounded-xl px-3 py-1 text-sm font-bold text-pink-600 text-right focus:ring-2 focus:ring-pink-500 transition-all"
                                           value="{{ number_format($invoice->biaya_adjustment ?? 0, 0, ',', '.') }}"
                                           placeholder="0">
                                </div>
                                <div class="bg-yellow-600 px-6 py-3 rounded-2xl text-right shadow-md">
                                    <span class="block text-[10px] font-bold text-yellow-100 uppercase tracking-widest mb-0.5">Grand Total Utilities</span>
                                    <span id="bu_total_grand_display" class="text-xl font-black text-white">Rp 0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- LWBP Baru (for Biaya Listrik) -->
                <div id="lwbp_baru_wrapper" class="hidden">
                    <label for="lwbp_baru" class="block text-sm font-medium text-gray-700 mb-2">
                        LWBP Baru
                    </label>
                    <input type="number" 
                           name="lwbp_baru" 
                           id="lwbp_baru" 
                           value="{{ old('lwbp_baru', $invoice->lwbp_baru) }}"
                           class="w-full {{ $errors->has('lwbp_baru') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="Masukkan LWBP baru"
                           step="0.01">
                    @error('lwbp_baru')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- LWBP Lama (for Biaya Listrik) -->
                <div id="lwbp_lama_wrapper" class="hidden">
                    <label for="lwbp_lama" class="block text-sm font-medium text-gray-700 mb-2">
                        LWBP Lama
                    </label>
                    <input type="number" 
                           name="lwbp_lama" 
                           id="lwbp_lama" 
                           value="{{ old('lwbp_lama', $invoice->lwbp_lama) }}"
                           class="w-full {{ $errors->has('lwbp_lama') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="Masukkan LWBP lama"
                           step="0.01">
                    @error('lwbp_lama')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- LWBP (for Biaya Listrik) -->
                <div id="lwbp_wrapper" class="hidden">
                    <label for="lwbp" class="block text-sm font-medium text-gray-700 mb-2">
                        LWBP
                    </label>
                    <input type="number" 
                           name="lwbp" 
                           id="lwbp" 
                           value="{{ old('lwbp', $invoice->lwbp) }}"
                           class="w-full bg-gray-100 cursor-not-allowed {{ $errors->has('lwbp') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="Auto-calculated"
                           step="0.01"
                           readonly>
                    <p class="mt-1 text-xs text-blue-600 font-medium">LWBP = LWBP Baru - LWBP Lama - WBP</p>
                    @error('lwbp')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- WBP (for Biaya Listrik) -->
                <div id="wbp_wrapper" class="hidden">
                    <label for="wbp" class="block text-sm font-medium text-gray-700 mb-2">
                        WBP
                    </label>
                    <input type="number" 
                           name="wbp" 
                           id="wbp" 
                           value="{{ old('wbp', $invoice->wbp) }}"
                           class="w-full bg-gray-100 cursor-not-allowed {{ $errors->has('wbp') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="Auto-calculated"
                           step="0.01"
                           readonly>
                    <p class="mt-1 text-xs text-blue-600 font-medium">WBP = (LWBP Baru - LWBP Lama) × 17%</p>
                    @error('wbp')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- LWBP Tarif (for Biaya Listrik) -->
                <div id="lwbp_tarif_wrapper" class="hidden">
                    <label for="lwbp_tarif" class="block text-sm font-medium text-gray-700 mb-2">
                        LWBP Tarif
                    </label>
                    <input type="number" 
                           name="lwbp_tarif" 
                           id="lwbp_tarif" 
                           value="{{ old('lwbp_tarif', $invoice->lwbp_tarif ?? '1982') }}"
                           class="w-full {{ $errors->has('lwbp_tarif') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="Masukkan LWBP Tarif"
                           step="0.01">
                    @error('lwbp_tarif')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- WBP Tarif (for Biaya Listrik) -->
                <div id="wbp_tarif_wrapper" class="hidden">
                    <label for="wbp_tarif" class="block text-sm font-medium text-gray-700 mb-2">
                        WBP Tarif
                    </label>
                    <input type="number" 
                           name="wbp_tarif" 
                           id="wbp_tarif" 
                           value="{{ old('wbp_tarif', $invoice->wbp_tarif ?? '2975') }}"
                           class="w-full {{ $errors->has('wbp_tarif') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="Masukkan WBP Tarif"
                           step="0.01">
                    @error('wbp_tarif')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tarif 1 (for Biaya Listrik) -->
                <div id="tarif_1_wrapper" class="hidden">
                    <label for="tarif_1" class="block text-sm font-medium text-gray-700 mb-2">
                        Tarif 1
                    </label>
                    <input type="number" 
                           name="tarif_1" 
                           id="tarif_1" 
                           value="{{ old('tarif_1', $invoice->tarif_1) }}"
                           class="w-full bg-gray-100 cursor-not-allowed {{ $errors->has('tarif_1') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="Auto-calculated"
                           step="0.01"
                           readonly>
                    <p class="mt-1 text-xs text-blue-600 font-medium">Tarif 1 = LWBP × LWBP Tarif</p>
                    @error('tarif_1')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tarif 2 (for Biaya Listrik) -->
                <div id="tarif_2_wrapper" class="hidden">
                    <label for="tarif_2" class="block text-sm font-medium text-gray-700 mb-2">
                        Tarif 2
                    </label>
                    <input type="number" 
                           name="tarif_2" 
                           id="tarif_2" 
                           value="{{ old('tarif_2', $invoice->tarif_2) }}"
                           class="w-full bg-gray-100 cursor-not-allowed {{ $errors->has('tarif_2') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="Auto-calculated"
                           step="0.01"
                           readonly>
                    <p class="mt-1 text-xs text-blue-600 font-medium">Tarif 2 = WBP × WBP Tarif</p>
                    @error('tarif_2')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Biaya Beban (for Biaya Listrik) -->
                <div id="biaya_beban_wrapper" class="hidden">
                    <label for="biaya_beban" class="block text-sm font-medium text-gray-700 mb-2">
                        Biaya Beban
                    </label>
                    <input type="number" 
                           name="biaya_beban" 
                           id="biaya_beban" 
                           value="{{ old('biaya_beban', $invoice->biaya_beban) }}"
                           class="w-full {{ $errors->has('biaya_beban') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="Masukkan Biaya Beban"
                           step="0.01">
                    @error('biaya_beban')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- PPJU (for Biaya Listrik) -->
                <div id="ppju_wrapper" class="hidden">
                    <label for="ppju" class="block text-sm font-medium text-gray-700 mb-2">
                        PPJU
                    </label>
                    <input type="number" 
                           name="ppju" 
                           id="ppju" 
                           value="{{ old('ppju', $invoice->ppju) }}"
                           class="w-full bg-gray-100 cursor-not-allowed {{ $errors->has('ppju') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="Auto-calculated"
                           step="0.01"
                           readonly>
                    <p class="mt-1 text-xs text-blue-600 font-medium">PPJU = (Tarif 1 + Tarif 2 + Biaya Beban) × 3%</p>
                    @error('ppju')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- DPP (for Biaya Listrik) -->
                <div id="dpp_wrapper" class="hidden">
                    <label for="dpp" class="block text-sm font-medium text-gray-700 mb-2">
                        DPP
                    </label>
                    <input type="number" 
                           name="dpp" 
                           id="dpp" 
                           value="{{ old('dpp', $invoice->dpp) }}"
                           class="w-full {{ $errors->has('dpp') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="Masukkan DPP"
                           step="0.01">
                    @error('dpp')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Total (for Biaya Listrik) -->
                <div id="total_wrapper" class="hidden">
                    <label for="total" class="block text-sm font-medium text-gray-700 mb-2">
                        Total
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">Rp</span>
                        <input type="text" 
                               name="total" 
                               id="total" 
                               value="{{ old('total', number_format($invoice->total, 0, ',', '.')) }}"
                               class="w-full pl-10 {{ $errors->has('total') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                               style="height: 38px; padding: 6px 12px 6px 40px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                               placeholder="0">
                    </div>
                    @error('total')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- PPH (for Biaya Listrik - 10% dari total) -->
                <div id="pph_wrapper" class="hidden">
                    <label for="pph" class="block text-sm font-medium text-gray-700 mb-2">
                        PPH (10%)
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">Rp</span>
                        <input type="text" 
                               name="pph" 
                               id="pph" 
                               value="{{ old('pph', number_format($invoice->pph, 0, ',', '.')) }}"
                               class="w-full pl-10 bg-gray-100 cursor-not-allowed {{ $errors->has('pph') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                               style="height: 38px; padding: 6px 12px 6px 40px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                               placeholder="0"
                               readonly>
                    </div>
                    <p class="mt-1 text-xs text-blue-600 font-medium">PPH = 10% × DPP</p>
                    @error('pph')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Grand Total (for Biaya Listrik - Total - PPH) -->
                <div id="grand_total_wrapper" class="hidden">
                    <label for="grand_total" class="block text-sm font-medium text-gray-700 mb-2">
                        Grand Total
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">Rp</span>
                        <input type="text" 
                               name="grand_total" 
                               id="grand_total" 
                               value="{{ old('grand_total', number_format($invoice->grand_total, 0, ',', '.')) }}"
                               class="w-full pl-10 bg-green-50 font-semibold cursor-not-allowed {{ $errors->has('grand_total') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                               style="height: 38px; padding: 6px 12px 6px 40px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                               placeholder="0"
                               readonly>
                    </div>
                    <p class="mt-1 text-xs text-green-600 font-medium">Grand Total = DPP - PPH</p>
                    @error('grand_total')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Detail Pembayaran Multiple (conditional for Pembayaran Kapal) -->
            <div id="detail_pembayaran_wrapper" class="mt-6 border-t pt-6 hidden">
                <div class="flex justify-between items-center mb-3">
                    <label class="block text-sm font-medium text-gray-700">
                        Detail Pembayaran (Opsional)
                    </label>
                    <button type="button" 
                            id="add_detail_pembayaran_btn"
                            class="px-3 py-1 bg-green-600 hover:bg-green-700 text-white text-sm rounded-lg transition inline-flex items-center">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Tambah
                    </button>
                </div>
                <div id="detail_pembayaran_container" class="space-y-3">
                    <!-- Dynamic detail pembayaran inputs will be added here -->
                </div>
            </div>

            <!-- Deskripsi -->
            <div class="mt-6">
                <label for="deskripsi" class="block text-sm font-medium text-gray-700 mb-2">
                    Deskripsi
                </label>
                <textarea name="deskripsi" 
                          id="deskripsi" 
                          rows="4"
                          class="w-full {{ $errors->has('deskripsi') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                          style="padding: 8px 12px; font-size: 14px; line-height: 1.5; border: 1px solid #d1d5db; border-radius: 6px;"
                          placeholder="Masukkan deskripsi invoice (opsional)">{{ old('deskripsi', $invoice->deskripsi) }}</textarea>
                @error('deskripsi')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Catatan -->
            <div class="mt-6">
                <label for="catatan" class="block text-sm font-medium text-gray-700 mb-2">
                    Catatan
                </label>
                <textarea name="catatan" 
                          id="catatan" 
                          rows="3"
                          class="w-full {{ $errors->has('catatan') ? 'border-red-500' : 'border-gray-300' }} rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                          style="padding: 8px 12px; font-size: 14px; line-height: 1.5; border: 1px solid #d1d5db; border-radius: 6px;"
                          placeholder="Masukkan catatan tambahan (opsional)">{{ old('catatan', $invoice->catatan) }}</textarea>
                @error('catatan')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center justify-end gap-3 bg-white rounded-lg shadow p-6">
            <a href="{{ route('invoice-aktivitas-lain.index') }}" 
               class="px-6 py-2 bg-gray-300 hover:bg-gray-400 text-gray-700 font-medium rounded-lg transition">
                Batal
            </a>
            <button type="submit" 
                    class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition inline-flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                Simpan Invoice
            </button>
        </div>
    </form>
</div>

<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
.select2-container {
    width: 100% !important;
}
.select2-container .select2-selection--single {
    height: 38px !important;
    padding: 6px 12px !important;
    border: 1px solid #d1d5db !important;
    border-radius: 6px !important;
}
.select2-container .select2-selection--single .select2-selection__rendered {
    line-height: 24px !important;
    padding-left: 0 !important;
}
.select2-container .select2-selection--single .select2-selection__arrow {
    height: 36px !important;
}
.select2-dropdown {
    border: 1px solid #d1d5db !important;
    border-radius: 6px !important;
}
.select2-container--open .select2-selection--single {
    border-color: #3b82f6 !important;
}
.select2-results__option--highlighted {
    background-color: #3b82f6 !important;
}

/* BL Multi-Select Styling */
#bl_container {
    transition: all 0.15s ease;
}

#bl_container:focus-within {
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.bl-selected-chip {
    display: inline-flex;
    align-items: center;
    background-color: #3b82f6;
    color: white;
    font-size: 0.75rem;
    padding: 4px 8px;
    border-radius: 4px;
    margin: 1px;
    gap: 6px;
}

.bl-selected-chip .remove-chip {
    margin-left: 4px;
    cursor: pointer;
    font-weight: bold;
    font-size: 0.875rem;
    opacity: 0.8;
}

.bl-selected-chip .remove-chip:hover {
    opacity: 1;
}

.bl-option {
    transition: background-color 0.15s ease;
}

.bl-option:hover {
    background-color: #eff6ff !important;
}

.bl-option.selected {
    background-color: #dbeafe;
    opacity: 0.6;
}

#bl_search::placeholder {
    color: #9ca3af;
}

#bl_dropdown {
    border-top: none;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}
</style>

<!-- Ensure jQuery + Select2 are available (dynamic loader with fallbacks) -->
<script>
// Store pricelist buruh data as JavaScript variable (v2)
const pricelistBuruhData = @json($pricelistBuruh);
const pricelistBiayaDokumenData = @json($pricelistBiayaDokumen);
const blsData = @json($bls);
const akunCoasData = @json($akunCoas);
const banksData = @json($banks ?? []);
const alatBeratsData = @json($alatBerats);

// Debug: Check for duplicates
console.log('Total pricelist buruh:', pricelistBuruhData.length);
console.log('Pricelist buruh data:', pricelistBuruhData);
console.log('Akun COAs data:', akunCoasData);

(function() {
    function loadScript(src, onload, onerror) {
        const s = document.createElement('script');
        s.src = src;
        s.async = false;
        s.onload = onload;
        s.onerror = onerror;
        document.head.appendChild(s);
    }

    function ensureJQueryAndSelect2(done) {
        // Load jQuery if missing
        function onJqReady() {
            // Load Select2 if missing
            if (typeof jQuery.fn !== 'undefined' && typeof jQuery.fn.select2 === 'undefined') {
                loadScript('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', function() {
                    console.log('Select2 loaded from jsdelivr');
                    done(null, window.jQuery);
                }, function() {
                    console.warn('Select2 jsdelivr failed, trying unpkg fallback');
                    loadScript('https://unpkg.com/select2@4.0.13/dist/js/select2.min.js', function() {
                        console.log('Select2 loaded from unpkg');
                        done(null, window.jQuery);
                    }, function() {
                        console.error('Failed to load Select2 from CDNs');
                        done(new Error('select2'));
                    });
                });
            } else if (typeof jQuery.fn !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined') {
                done(null, window.jQuery);
            } else {
                done(new Error('jQueryMissing'));
            }
        }

        if (typeof window.jQuery === 'undefined') {
            loadScript('https://code.jquery.com/jquery-3.6.0.min.js', function() {
                console.log('jQuery loaded from CDN');
                onJqReady();
            }, function() {
                console.error('Failed to load jQuery from CDN');
                done(new Error('jquery'));
            });
        } else {
            onJqReady();
        }
    }

    function initializeSelect2AndForm($) {
        if (!$ || typeof $.fn.select2 === 'undefined') {
            console.error('Select2 not available for initialization');
            return;
        }

        // Initialize Select2 for dropdowns
        $('#jenis_aktivitas').select2({ placeholder: 'Pilih Jenis Aktivitas', allowClear: true, width: '100%' });
        $('#jenis_biaya_dropdown').select2({ placeholder: 'Pilih Jenis Biaya', allowClear: true, width: '100%' });
        $('#sub_jenis_kendaraan').select2({ placeholder: 'Pilih Sub Jenis Kendaraan', allowClear: true, width: '100%' });
        $('#nomor_polisi').select2({ placeholder: 'Pilih Nomor Polisi', allowClear: true, width: '100%' });
        $('#nomor_voyage').select2({ placeholder: 'Pilih Nomor Voyage', allowClear: true, width: '100%' });
        $('#klasifikasi_biaya_select').select2({ placeholder: 'Pilih Klasifikasi Biaya', allowClear: true, width: '100%' });
        $('#vendor_dokumen_select').select2({ placeholder: 'Pilih Vendor Dokumen', allowClear: true, width: '100%' });
        $('#nama_barang_select').select2({ placeholder: 'Pilih Nama Barang', allowClear: true, width: '100%' });
        $('#surat_jalan_select').select2({ placeholder: 'Pilih Surat Jalan', allowClear: true, width: '100%' });
        $('#jenis_penyesuaian_select').select2({ placeholder: 'Pilih Jenis Penyesuaian', allowClear: true, width: '100%' });
        $('#penerima').select2({ placeholder: 'Pilih atau ketik nama penerima', allowClear: true, width: '100%', tags: true });

        // Format currency input
        const totalInput = document.getElementById('total');
        const pphInput = document.getElementById('pph');
        const grandTotalInput = document.getElementById('grand_total');
        const pphWrapper = document.getElementById('pph_wrapper');
        const grandTotalWrapper = document.getElementById('grand_total_wrapper');
        const lwbpBaruWrapper = document.getElementById('lwbp_baru_wrapper');
        const lwbpLamaWrapper = document.getElementById('lwbp_lama_wrapper');
        const lwbpBaruInput = document.getElementById('lwbp_baru');
        const lwbpLamaInput = document.getElementById('lwbp_lama');
        const lwbpWrapper = document.getElementById('lwbp_wrapper');
        const lwbpInput = document.getElementById('lwbp');
        const wbpWrapper = document.getElementById('wbp_wrapper');
        const wbpInput = document.getElementById('wbp');
        const lwbpTarifWrapper = document.getElementById('lwbp_tarif_wrapper');
        const lwbpTarifInput = document.getElementById('lwbp_tarif');
        const wbpTarifWrapper = document.getElementById('wbp_tarif_wrapper');
        const wbpTarifInput = document.getElementById('wbp_tarif');
        const tarif1Wrapper = document.getElementById('tarif_1_wrapper');
        const tarif1Input = document.getElementById('tarif_1');
        const tarif2Wrapper = document.getElementById('tarif_2_wrapper');
        const tarif2Input = document.getElementById('tarif_2');
        const biayaBebanWrapper = document.getElementById('biaya_beban_wrapper');
        const biayaBebanInput = document.getElementById('biaya_beban');
        const ppjuWrapper = document.getElementById('ppju_wrapper');
        const ppjuInput = document.getElementById('ppju');
        const dppWrapper = document.getElementById('dpp_wrapper');
        const dppInput = document.getElementById('dpp');
        const vendorLabuhTambatWrapper = document.getElementById('vendor_labuh_tambat_wrapper');
        const vendorLabuhTambatInput = document.getElementById('vendor_labuh_tambat');
        const labuhTambatCalculationWrapper = document.getElementById('labuh_tambat_calculation_wrapper');
        const subTotalLabuhInput = document.getElementById('sub_total_labuh');
        const pphLabuhInput = document.getElementById('pph_labuh');
        const totalLabuhInput = document.getElementById('total_labuh');
        const totalWrapper = document.getElementById('total_wrapper');
        const jenisBiayaDropdown = document.getElementById('jenis_biaya_dropdown');

        if (totalInput) {
            totalInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/[^0-9]/g, '');
                if (value) value = parseInt(value).toLocaleString('id-ID');
                e.target.value = value;
                
                // Calculate PPh if Biaya Listrik is selected
                const selectedJenisBiaya = $('#jenis_biaya_dropdown').find('option:selected');
                const namaJenisBiaya = selectedJenisBiaya.text().toLowerCase();
                if (namaJenisBiaya.includes('listrik')) {
                    calculatePph();
                }
            });
            totalInput.closest('form').addEventListener('submit', function(e) {
                // Strip formatting from total
                const plainValue = totalInput.value.replace(/\./g, '');
                totalInput.value = plainValue;
                
                // Strip formatting from PPh and Grand Total
                if (pphInput && pphInput.value) {
                    pphInput.value = pphInput.value.replace(/\./g, '');
                }
                if (grandTotalInput && grandTotalInput.value) {
                    grandTotalInput.value = grandTotalInput.value.replace(/\./g, '');
                }
                
                // Strip formatting from Labuh Tambat fields
                if (subTotalLabuhInput && subTotalLabuhInput.value) {
                    subTotalLabuhInput.value = subTotalLabuhInput.value.replace(/\./g, '');
                }
                if (pphLabuhInput && pphLabuhInput.value) {
                    pphLabuhInput.value = pphLabuhInput.value.replace(/\./g, '');
                }
                if (totalLabuhInput && totalLabuhInput.value) {
                    // Update: also strip total_labuh just in case it's used
                    // totalLabuhInput doesn't have a name but better be safe
                }
                
                // Strip formatting from all detail_biaya inputs
                const detailBiayaInputs = document.querySelectorAll('.detail-biaya');
                detailBiayaInputs.forEach(input => {
                    if (input.value) {
                        input.value = input.value.replace(/\./g, '').replace(/,/g, '');
                    }
                });
            });
        }

        // Calculate PPh (10% dari DPP untuk biaya listrik)
        function calculatePph() {
            const dpp = parseFloat(dppInput.value) || 0;
            
            // PPH = 10% dari DPP
            const pph = Math.round(dpp * 0.10);
            pphInput.value = pph > 0 ? pph.toLocaleString('id-ID') : '0';
            
            // Grand Total = DPP - PPH
            const grandTotal = dpp - pph;
            grandTotalInput.value = grandTotal > 0 ? grandTotal.toLocaleString('id-ID') : '0';
        }

        // Calculate LWBP (LWBP Baru - LWBP Lama - WBP)
        function calculateLwbp() {
            // First calculate WBP
            calculateWbp();
            
            const lwbpBaru = parseFloat(lwbpBaruInput.value) || 0;
            const lwbpLama = parseFloat(lwbpLamaInput.value) || 0;
            const wbp = parseFloat(wbpInput.value) || 0;
            
            // LWBP = LWBP Baru - LWBP Lama - WBP
            const lwbp = lwbpBaru - lwbpLama - wbp;
            lwbpInput.value = lwbp;
            
            // Trigger Tarif 1 calculation when LWBP changes
            calculateTarif1();
        }

        // Calculate WBP ((LWBP Baru - LWBP Lama) × 17%)
        function calculateWbp() {
            const lwbpBaru = parseFloat(lwbpBaruInput.value) || 0;
            const lwbpLama = parseFloat(lwbpLamaInput.value) || 0;
            
            // WBP = (LWBP Baru - LWBP Lama) × 17%
            const wbp = Math.round((lwbpBaru - lwbpLama) * 0.17);
            wbpInput.value = wbp;
            
            // Trigger Tarif 2 calculation when WBP changes
            calculateTarif2();
        }

        // Setup WBP calculation event listeners
        function setupWbpCalculation() {
            if (lwbpBaruInput) {
                lwbpBaruInput.addEventListener('input', calculateWbp);
            }
            if (lwbpLamaInput) {
                lwbpLamaInput.addEventListener('input', calculateWbp);
            }
        }

        // Setup LWBP calculation event listeners
        function setupLwbpCalculation() {
            if (lwbpBaruInput) {
                lwbpBaruInput.addEventListener('input', calculateLwbp);
            }
            if (lwbpLamaInput) {
                lwbpLamaInput.addEventListener('input', calculateLwbp);
            }
        }

        // Calculate Tarif 1 (LWBP × LWBP Tarif)
        function calculateTarif1() {
            const lwbp = parseFloat(lwbpInput.value) || 0;
            const lwbpTarif = parseFloat(lwbpTarifInput.value) || 0;
            
            // Tarif 1 = LWBP × LWBP Tarif
            const tarif1 = lwbp * lwbpTarif;
            tarif1Input.value = tarif1;
            
            // Trigger PPJU calculation when Tarif 1 changes
            calculatePpju();
        }

        // Setup Tarif 1 calculation event listeners
        function setupTarif1Calculation() {
            if (lwbpInput) {
                lwbpInput.addEventListener('change', calculateTarif1);
            }
            if (lwbpTarifInput) {
                lwbpTarifInput.addEventListener('input', calculateTarif1);
            }
        }

        // Calculate Tarif 2 (WBP × WBP Tarif)
        function calculateTarif2() {
            const wbp = parseFloat(wbpInput.value) || 0;
            const wbpTarif = parseFloat(wbpTarifInput.value) || 0;
            
            // Tarif 2 = WBP × WBP Tarif
            const tarif2 = wbp * wbpTarif;
            tarif2Input.value = tarif2;
            
            // Trigger PPJU calculation when Tarif 2 changes
            calculatePpju();
        }

        // Setup Tarif 2 calculation event listeners
        function setupTarif2Calculation() {
            if (wbpInput) {
                wbpInput.addEventListener('change', calculateTarif2);
            }
            if (wbpTarifInput) {
                wbpTarifInput.addEventListener('input', calculateTarif2);
            }
        }

        // Calculate PPJU ((Tarif 1 + Tarif 2 + Biaya Beban) × 3%)
        function calculatePpju() {
            const tarif1 = parseFloat(tarif1Input.value) || 0;
            const tarif2 = parseFloat(tarif2Input.value) || 0;
            const biayaBeban = parseFloat(biayaBebanInput.value) || 0;
            
            // PPJU = (Tarif 1 + Tarif 2 + Biaya Beban) × 3%
            const ppju = Math.round((tarif1 + tarif2 + biayaBeban) * 0.03);
            ppjuInput.value = ppju;
            
            // Trigger DPP calculation when PPJU changes
            calculateDpp();
        }

        // Calculate DPP (Tarif 1 + Tarif 2 + Biaya Beban + PPJU)
        function calculateDpp() {
            const tarif1 = parseFloat(tarif1Input.value) || 0;
            const tarif2 = parseFloat(tarif2Input.value) || 0;
            const biayaBeban = parseFloat(biayaBebanInput.value) || 0;
            const ppju = parseFloat(ppjuInput.value) || 0;
            
            // DPP = Tarif 1 + Tarif 2 + Biaya Beban + PPJU
            const dpp = tarif1 + tarif2 + biayaBeban + ppju;
            dppInput.value = dpp;
            
            // Trigger PPH calculation when DPP changes
            calculatePph();
        }

        // Calculate Labuh Tambat (Sub Total - PPH 2%)
        function calculateLabuhTambat() {
            if (!subTotalLabuhInput) return;
            
            let value = subTotalLabuhInput.value.replace(/[^0-9]/g, '');
            let subTotal = parseInt(value) || 0;
            
            // Format input value
            subTotalLabuhInput.value = subTotal ? subTotal.toLocaleString('id-ID') : '';
            
            // Calculate PPH (2%)
            let pph = Math.round(subTotal * 0.02);
            pphLabuhInput.value = pph ? pph.toLocaleString('id-ID') : '0';
            
            // Calculate Total
            let total = subTotal - pph;
            totalLabuhInput.value = total ? total.toLocaleString('id-ID') : '0';
            
            // Sync with main total
            if (totalInput) {
                totalInput.value = total ? total.toLocaleString('id-ID') : '';
            }
        }

        // Setup Labuh Tambat calculation event listeners
        if (subTotalLabuhInput) {
            subTotalLabuhInput.addEventListener('input', calculateLabuhTambat);
        }

        // Setup PPJU calculation event listeners
        function setupPpjuCalculation() {
            if (tarif1Input) {
                tarif1Input.addEventListener('change', calculatePpju);
            }
            if (tarif2Input) {
                tarif2Input.addEventListener('change', calculatePpju);
            }
            if (biayaBebanInput) {
                biayaBebanInput.addEventListener('input', calculatePpju);
            }
        }

        // Setup DPP calculation event listeners
        function setupDppCalculation() {
            if (tarif1Input) {
                tarif1Input.addEventListener('change', calculateDpp);
            }
            if (tarif2Input) {
                tarif2Input.addEventListener('change', calculateDpp);
            }
            if (biayaBebanInput) {
                biayaBebanInput.addEventListener('input', calculateDpp);
            }
            if (ppjuInput) {
                ppjuInput.addEventListener('change', calculateDpp);
            }
        }

        // Toggle conditional fields
        const jenisAktivitasSelect = document.getElementById('jenis_aktivitas');
        const jenisBiayaWrapper = document.getElementById('jenis_biaya_wrapper');
        const subJenisKendaraanWrapper = document.getElementById('sub_jenis_kendaraan_wrapper');
        const subJenisKendaraanSelect = document.getElementById('sub_jenis_kendaraan');
        const nomorPolisiWrapper = document.getElementById('nomor_polisi_wrapper');
        const nomorPolisiSelect = document.getElementById('nomor_polisi');
        const nomorVoyageWrapper = document.getElementById('nomor_voyage_wrapper');
        const nomorVoyageSelect = document.getElementById('nomor_voyage');
        const invoiceVendorWrapper = document.getElementById('invoice_vendor_wrapper');
        const invoiceVendorInput = document.getElementById('invoice_vendor');
        const blWrapper = document.getElementById('bl_wrapper');
        const klasifikasiBiayaWrapper = document.getElementById('klasifikasi_biaya_wrapper');
        const klasifikasiBiayaSelect = document.getElementById('klasifikasi_biaya_select');
        const vendorDokumenWrapper = document.getElementById('vendor_dokumen_wrapper');
        const vendorDokumenSelect = document.getElementById('vendor_dokumen_select');
        const barangWrapper = document.getElementById('barang_wrapper');
        const suratJalanWrapper = document.getElementById('surat_jalan_wrapper');
        const suratJalanSelect = document.getElementById('surat_jalan_select');
        const jenisPenyesuaianWrapper = document.getElementById('jenis_penyesuaian_wrapper');
        const jenisPenyesuaianSelect = document.getElementById('jenis_penyesuaian_select');
        const tipePenyesuaianWrapper = document.getElementById('tipe_penyesuaian_wrapper');
        const detailPembayaranWrapper = document.getElementById('detail_pembayaran_wrapper');
        const biayaListrikWrapper = document.getElementById('biaya_listrik_wrapper');
        const vendorListrikWrapper = document.getElementById('vendor_listrik_wrapper');
        const vendorListrikInput = document.getElementById('vendor_listrik');
        const referensiWrapper = document.getElementById('referensi_wrapper');
        const referensiInput = document.getElementById('referensi');
        const penerimaWrapper = document.getElementById('penerima_wrapper');
        const penerimaInput = document.getElementById('penerima');
        const biayaUtilitiesWrapper = document.getElementById('biaya_utilities_wrapper');

        // Toggle PPh fields based on jenis biaya selection
        if (jenisBiayaDropdown) {
            $('#jenis_biaya_dropdown').on('change', function() {
                const selectedOption = $(this).find('option:selected');
                const namaJenisBiaya = selectedOption.text().toLowerCase();
                
                // Show PPh and LWBP fields for Biaya Listrik
                if (namaJenisBiaya.includes('listrik')) {
                    // Show biaya listrik wrapper (new multiple entries system)
                    if (biayaListrikWrapper) {
                        biayaListrikWrapper.classList.remove('hidden');
                        initializeBiayaListrikInputs();
                    }
                    
                    // Show vendor listrik field
                    if (vendorListrikWrapper) {
                        vendorListrikWrapper.classList.remove('hidden');
                        if (vendorListrikInput) vendorListrikInput.setAttribute('required', 'required');
                    }
                    
                    // HIDE penerima field (each biaya listrik entry has its own)
                    if (penerimaWrapper) {
                        penerimaWrapper.classList.add('hidden');
                        if (penerimaInput) {
                            penerimaInput.value = '';
                            penerimaInput.removeAttribute('required');
                        }
                    }
                    
                    // HIDE referensi field (each biaya listrik entry has its own)
                    if (referensiWrapper) {
                        referensiWrapper.classList.add('hidden');
                        if (referensiInput) referensiInput.value = '';
                    }
                    
                    // HIDE total field for biaya listrik (not needed, calculated from entries)
                    if (totalWrapper) {
                        totalWrapper.classList.add('hidden');
                        if (totalInput) {
                            totalInput.value = '';
                            totalInput.removeAttribute('required');
                        }
                    }
                    
                    // HIDE old summary fields (PPH and Grand Total) - each entry has its own
                    if (pphWrapper) {
                        pphWrapper.classList.add('hidden');
                        if (pphInput) pphInput.value = '';
                    }
                    if (grandTotalWrapper) {
                        grandTotalWrapper.classList.add('hidden');
                        if (grandTotalInput) grandTotalInput.value = '';
                    }
                    
                    // HIDE all old single-entry fields (replaced by multiple entries)
                    if (lwbpBaruWrapper) {
                        lwbpBaruWrapper.classList.add('hidden');
                        if (lwbpBaruInput) {
                            lwbpBaruInput.value = '';
                            lwbpBaruInput.removeAttribute('required');
                        }
                    }
                    if (lwbpLamaWrapper) {
                        lwbpLamaWrapper.classList.add('hidden');
                        if (lwbpLamaInput) {
                            lwbpLamaInput.value = '';
                            lwbpLamaInput.removeAttribute('required');
                        }
                    }
                    if (lwbpWrapper) {
                        lwbpWrapper.classList.add('hidden');
                        if (lwbpInput) lwbpInput.value = '';
                    }
                    if (wbpWrapper) {
                        wbpWrapper.classList.add('hidden');
                        if (wbpInput) wbpInput.value = '';
                    }
                    if (lwbpTarifWrapper) {
                        lwbpTarifWrapper.classList.add('hidden');
                        if (lwbpTarifInput) {
                            lwbpTarifInput.value = '';
                            lwbpTarifInput.removeAttribute('required');
                        }
                    }
                    if (wbpTarifWrapper) {
                        wbpTarifWrapper.classList.add('hidden');
                        if (wbpTarifInput) {
                            wbpTarifInput.value = '';
                            wbpTarifInput.removeAttribute('required');
                        }
                    }
                    if (tarif1Wrapper) {
                        tarif1Wrapper.classList.add('hidden');
                        if (tarif1Input) tarif1Input.value = '';
                    }
                    if (tarif2Wrapper) {
                        tarif2Wrapper.classList.add('hidden');
                        if (tarif2Input) tarif2Input.value = '';
                    }
                    if (biayaBebanWrapper) {
                        biayaBebanWrapper.classList.add('hidden');
                        if (biayaBebanInput) {
                            biayaBebanInput.value = '';
                            biayaBebanInput.removeAttribute('required');
                        }
                    }
                    if (ppjuWrapper) {
                        ppjuWrapper.classList.add('hidden');
                        if (ppjuInput) ppjuInput.value = '';
                    }
                    if (dppWrapper) {
                        dppWrapper.classList.add('hidden');
                        if (dppInput) dppInput.value = '';
                    }
                             // Show/Hide summary fields (PPH and Grand Total)
                    if (pphWrapper) pphWrapper.classList.add('hidden');
                    if (grandTotalWrapper) grandTotalWrapper.classList.add('hidden');
                } else if (namaJenisBiaya.includes('utilities') || namaJenisBiaya.includes('utility')) {
                    // SHOW utilities wrapper
                    if (biayaUtilitiesWrapper) {
                        if (biayaUtilitiesWrapper.classList.contains('hidden')) {
                            biayaUtilitiesWrapper.classList.remove('hidden');
                            initializeBiayaUtilitiesInputs();
                        }
                        
                        // Set required for shared fields when visible
                        if (document.getElementById('bu_shared_tanggal')) document.getElementById('bu_shared_tanggal').setAttribute('required', 'required');
                        if (document.getElementById('bu_shared_penerima')) document.getElementById('bu_shared_penerima').setAttribute('required', 'required');
                    }
                    
                    // HIDE other dynamic sections
                    if (biayaListrikWrapper) {
                        biayaListrikWrapper.classList.add('hidden');
                        clearBiayaListrikInputs();
                    }
                    if (vendorListrikWrapper) {
                        vendorListrikWrapper.classList.add('hidden');
                        if (vendorListrikInput) vendorListrikInput.removeAttribute('required');
                    }
                    
                    // HIDE common fields replaced by utilities
                    if (penerimaWrapper) {
                        penerimaWrapper.classList.add('hidden');
                        if (penerimaInput) {
                            penerimaInput.value = '';
                            penerimaInput.removeAttribute('required');
                        }
                    }
                    if (referensiWrapper) {
                        referensiWrapper.classList.add('hidden');
                        if (referensiInput) referensiInput.value = '';
                    }
                    if (totalWrapper) {
                        totalWrapper.classList.add('hidden');
                        if (totalInput) {
                            totalInput.value = '';
                            totalInput.removeAttribute('required');
                        }
                    }
                    if (pphWrapper) pphWrapper.classList.add('hidden');
                    if (grandTotalWrapper) grandTotalWrapper.classList.add('hidden');
                } else {
                    // Hide both for other jenis biaya
                    if (biayaListrikWrapper) {
                        biayaListrikWrapper.classList.add('hidden');
                        clearBiayaListrikInputs();
                    }
                    if (biayaUtilitiesWrapper) {
                        biayaUtilitiesWrapper.classList.add('hidden');
                        clearBiayaUtilitiesInputs();
                        
                        // Remove required when hidden
                        if (document.getElementById('bu_shared_tanggal')) document.getElementById('bu_shared_tanggal').removeAttribute('required');
                        if (document.getElementById('bu_shared_penerima')) document.getElementById('bu_shared_penerima').removeAttribute('required');
                    }
                    
                    // Hide vendor listrik field for other jenis biaya
                    if (vendorListrikWrapper) {
                        vendorListrikWrapper.classList.add('hidden');
                        if (vendorListrikInput) {
                            vendorListrikInput.value = '';
                            vendorListrikInput.removeAttribute('required');
                        }
                    }
                    
                    // Show penerima field for other jenis biaya
                    if (penerimaWrapper) {
                        penerimaWrapper.classList.remove('hidden');
                        if (penerimaInput) penerimaInput.setAttribute('required', 'required');
                    }
                    
                    // Show referensi field for other jenis biaya
                    if (referensiWrapper) {
                        referensiWrapper.classList.remove('hidden');
                    }
                    
                    // Handle Labuh Tambah/Tambat for Pembayaran Lain-lain
                    if (namaJenisBiaya.includes('labuh tambat') || namaJenisBiaya.includes('labuh tambah')) {
                        if (penerimaWrapper) penerimaWrapper.classList.remove('hidden');
                        if (referensiWrapper) referensiWrapper.classList.remove('hidden');
                        if (vendorLabuhTambatWrapper) {
                            vendorLabuhTambatWrapper.classList.remove('hidden');
                            if (vendorLabuhTambatInput) vendorLabuhTambatInput.setAttribute('required', 'required');
                        }
                        if (labuhTambatCalculationWrapper) {
                            labuhTambatCalculationWrapper.classList.remove('hidden');
                        }
                        if (totalWrapper) {
                            totalWrapper.classList.add('hidden');
                            if (totalInput) totalInput.removeAttribute('required');
                        }
                    } else if (namaJenisBiaya.includes('pbm')) {
                        if (penerimaWrapper) {
                            penerimaWrapper.classList.add('hidden');
                            if (penerimaInput) penerimaInput.removeAttribute('required');
                        }
                        if (referensiWrapper) referensiWrapper.classList.add('hidden');

                        const pbmWrapper = document.getElementById('biaya_pbm_wrapper');
                        if (pbmWrapper) {
                            pbmWrapper.classList.remove('hidden');
                            const tbody = document.getElementById('pbm_tbody');
                            if (tbody && tbody.children.length === 0 && window.addPBMLine) {
                                window.addPBMLine();
                            }
                            // Recalculate and sync total
                            if (window.calculatePBMRows) window.calculatePBMRows();
                        }
                        if (totalWrapper) {
                            totalWrapper.classList.add('hidden');
                            if (totalInput) totalInput.removeAttribute('required');
                        }
                    } else {
                        // Show penerima & referensi for other types
                        if (penerimaWrapper) {
                            penerimaWrapper.classList.remove('hidden');
                            if (penerimaInput) penerimaInput.setAttribute('required', 'required');
                        }
                        if (referensiWrapper) referensiWrapper.classList.remove('hidden');

                        // Show total field for other jenis biaya
                        if (totalWrapper) {
                            totalWrapper.classList.remove('hidden');
                            if (totalInput) totalInput.setAttribute('required', 'required');
                        }
                        if (vendorLabuhTambatWrapper) {
                            vendorLabuhTambatWrapper.classList.add('hidden');
                            if (vendorLabuhTambatInput) {
                                vendorLabuhTambatInput.value = '';
                                vendorLabuhTambatInput.removeAttribute('required');
                            }
                        }
                        if (labuhTambatCalculationWrapper) {
                            labuhTambatCalculationWrapper.classList.add('hidden');
                        }
                        const pbmWrapper = document.getElementById('biaya_pbm_wrapper');
                        if (pbmWrapper) {
                            pbmWrapper.classList.add('hidden');
                            const tbody = document.getElementById('pbm_tbody');
                            if (tbody) tbody.innerHTML = '';
                        }
                    }
                    
                    // Hide PPh and LWBP fields for other jenis biaya
                    if (pphWrapper) pphWrapper.classList.add('hidden');
                    if (grandTotalWrapper) grandTotalWrapper.classList.add('hidden');
                    if (lwbpBaruWrapper) lwbpBaruWrapper.classList.add('hidden');
                    if (lwbpLamaWrapper) lwbpLamaWrapper.classList.add('hidden');
                    if (lwbpWrapper) lwbpWrapper.classList.add('hidden');
                    if (wbpWrapper) wbpWrapper.classList.add('hidden');
                    if (lwbpTarifWrapper) lwbpTarifWrapper.classList.add('hidden');
                    if (wbpTarifWrapper) wbpTarifWrapper.classList.add('hidden');
                    if (tarif1Wrapper) tarif1Wrapper.classList.add('hidden');
                    if (tarif2Wrapper) tarif2Wrapper.classList.add('hidden');
                    if (biayaBebanWrapper) biayaBebanWrapper.classList.add('hidden');
                    if (ppjuWrapper) ppjuWrapper.classList.add('hidden');
                    if (dppWrapper) dppWrapper.classList.add('hidden');

                    if (pphInput) pphInput.value = '0';
                    if (grandTotalInput) grandTotalInput.value = '';
                }
            });
        }

        let isInitializing = true;
        function toggleConditionalFields() {
            const jenisVal = jenisAktivitasSelect.value;
            
            if (!isInitializing) {
                // Hide all conditional fields first
            jenisBiayaWrapper.classList.add('hidden');
            jenisBiayaDropdown.removeAttribute('required');
            $('#jenis_biaya_dropdown').val('').trigger('change');
            
            // Hide LWBP fields
            if (totalWrapper) {
                totalWrapper.classList.add('hidden');
                if (totalInput) totalInput.removeAttribute('required');
            }
            if (lwbpBaruWrapper) lwbpBaruWrapper.classList.add('hidden');
            if (lwbpLamaWrapper) lwbpLamaWrapper.classList.add('hidden');
            if (lwbpWrapper) lwbpWrapper.classList.add('hidden');
            if (wbpWrapper) wbpWrapper.classList.add('hidden');
            if (lwbpTarifWrapper) lwbpTarifWrapper.classList.add('hidden');
            if (wbpTarifWrapper) wbpTarifWrapper.classList.add('hidden');
            if (tarif1Wrapper) tarif1Wrapper.classList.add('hidden');
            if (tarif2Wrapper) tarif2Wrapper.classList.add('hidden');
            if (biayaBebanWrapper) biayaBebanWrapper.classList.add('hidden');
            if (ppjuWrapper) ppjuWrapper.classList.add('hidden');
            if (dppWrapper) dppWrapper.classList.add('hidden');
            if (biayaUtilitiesWrapper) {
                biayaUtilitiesWrapper.classList.add('hidden');
                clearBiayaUtilitiesInputs();
                
                // Remove required when hidden
                if (document.getElementById('bu_shared_tanggal')) document.getElementById('bu_shared_tanggal').removeAttribute('required');
                if (document.getElementById('bu_shared_penerima')) document.getElementById('bu_shared_penerima').removeAttribute('required');
            }
            if (totalInput) totalInput.value = '';
            if (lwbpBaruInput) lwbpBaruInput.value = '';
            if (lwbpLamaInput) lwbpLamaInput.value = '';
            if (lwbpInput) lwbpInput.value = '';
            if (wbpInput) wbpInput.value = '';
            if (lwbpTarifInput) lwbpTarifInput.value = '';
            if (wbpTarifInput) wbpTarifInput.value = '';
            if (tarif1Input) tarif1Input.value = '';
            if (tarif2Input) tarif2Input.value = '';
            if (biayaBebanInput) biayaBebanInput.value = '';
            if (ppjuInput) ppjuInput.value = '';
            if (dppInput) dppInput.value = '';
            
            if (referensiWrapper) {
                referensiWrapper.classList.add('hidden');
                if (referensiInput) referensiInput.value = '';
            }
            
            subJenisKendaraanWrapper.classList.add('hidden');
            subJenisKendaraanSelect.removeAttribute('required');
            $('#sub_jenis_kendaraan').val('').trigger('change');
            
            nomorPolisiWrapper.classList.add('hidden');
            nomorPolisiSelect.removeAttribute('required');
            $('#nomor_polisi').val('').trigger('change');
            
            nomorVoyageWrapper.classList.add('hidden');
            nomorVoyageSelect.removeAttribute('required');
            $('#nomor_voyage').val('').trigger('change');
            
            if (invoiceVendorWrapper) {
                invoiceVendorWrapper.classList.add('hidden');
                if (invoiceVendorInput) invoiceVendorInput.value = '';
            }
            
            blWrapper.classList.add('hidden');
            clearBlInputs();
            
            klasifikasiBiayaWrapper.classList.add('hidden');
            klasifikasiBiayaSelect.removeAttribute('required');
            $('#klasifikasi_biaya_select').val('').trigger('change');
            
            vendorDokumenWrapper.classList.add('hidden');
            vendorDokumenSelect.removeAttribute('required');
            $('#vendor_dokumen_select').val('').trigger('change');

            if (vendorLabuhTambatWrapper) {
                vendorLabuhTambatWrapper.classList.add('hidden');
                if (vendorLabuhTambatInput) {
                    vendorLabuhTambatInput.value = '';
                    vendorLabuhTambatInput.removeAttribute('required');
                }
                const tanggalInvoiceVendorInput = document.getElementById('tanggal_invoice_vendor');
                if (tanggalInvoiceVendorInput) {
                    tanggalInvoiceVendorInput.value = '';
                }
            }

            if (labuhTambatCalculationWrapper) {
                labuhTambatCalculationWrapper.classList.add('hidden');
                if (subTotalLabuhInput) subTotalLabuhInput.value = '';
                if (pphLabuhInput) pphLabuhInput.value = '0';
                if (totalLabuhInput) totalLabuhInput.value = '0';
            }
            
            barangWrapper.classList.add('hidden');
            clearBarangInputs();
            
            suratJalanWrapper.classList.add('hidden');
            suratJalanSelect.removeAttribute('required');
            $('#surat_jalan_select').val('').trigger('change');
            
                jenisPenyesuaianWrapper.classList.add('hidden');
                jenisPenyesuaianSelect.removeAttribute('required');
                $('#jenis_penyesuaian_select').val('').trigger('change');
                
                tipePenyesuaianWrapper.classList.add('hidden');
                clearTipePenyesuaianInputs();
                
                detailPembayaranWrapper.classList.add('hidden');
                clearDetailPembayaranInputs();
            }
            
            // Show relevant fields based on jenis aktivitas
            if (jenisVal === 'Pembayaran Kendaraan') {
                subJenisKendaraanWrapper.classList.remove('hidden');
                subJenisKendaraanSelect.setAttribute('required', 'required');
                nomorPolisiWrapper.classList.remove('hidden');
                nomorPolisiSelect.setAttribute('required', 'required');
                if (totalWrapper) {
                    totalWrapper.classList.remove('hidden');
                    if (totalInput) totalInput.setAttribute('required', 'required');
                }
                
                setTimeout(() => {
                    $('#nomor_polisi').select2({ placeholder: 'Pilih Nomor Polisi', allowClear: true, width: '100%' });
                }, 100);
            } else if (jenisVal === 'Pembayaran Kapal') {
                nomorVoyageWrapper.classList.remove('hidden');
                nomorVoyageSelect.setAttribute('required', 'required');
                if (invoiceVendorWrapper) {
                    invoiceVendorWrapper.classList.remove('hidden');
                }
                blWrapper.classList.remove('hidden');
                initializeBlInputs();
                klasifikasiBiayaWrapper.classList.remove('hidden');
                klasifikasiBiayaSelect.setAttribute('required', 'required');
                
                setTimeout(() => {
                    $('#nomor_voyage').select2({ placeholder: 'Pilih Nomor Voyage', allowClear: true, width: '100%' });
                    $('#klasifikasi_biaya_select').select2({ placeholder: 'Pilih Klasifikasi Biaya', allowClear: true, width: '100%' });
                }, 100);
                
                // Setup klasifikasi biaya change event
                setupKlasifikasiBiayaToggle();
                
                // Show detail pembayaran section
                detailPembayaranWrapper.classList.remove('hidden');
            } else if (jenisVal === 'Pembayaran Adjustment Uang Jalan') {
                suratJalanWrapper.classList.remove('hidden');
                suratJalanSelect.setAttribute('required', 'required');
                jenisPenyesuaianWrapper.classList.remove('hidden');
                jenisPenyesuaianSelect.setAttribute('required', 'required');
                
                setTimeout(() => {
                    $('#surat_jalan_select').select2({ placeholder: 'Pilih Surat Jalan', allowClear: true, width: '100%' });
                    $('#jenis_penyesuaian_select').select2({ placeholder: 'Pilih Jenis Penyesuaian', allowClear: true, width: '100%' });
                }, 100);
            } else if (jenisVal === 'Pembayaran Lain-lain') {
                jenisBiayaWrapper.classList.remove('hidden');
                
                if (referensiWrapper) {
                    referensiWrapper.classList.remove('hidden');
                }
                
                setTimeout(() => {
                    $('#jenis_biaya_dropdown').select2({ placeholder: 'Pilih Jenis Biaya', allowClear: true, width: '100%' });
                }, 100);
            }
        }

        function toggleTipePenyesuaian() {
            const jenisPenyesuaian = jenisPenyesuaianSelect.value;
            const totalInput = document.getElementById('total');
            const jumlahReturWrapper = document.getElementById('jumlah_retur_wrapper');
            const jumlahReturInput = document.getElementById('jumlah_retur');
            
            // Hide all conditional fields first
            tipePenyesuaianWrapper.classList.add('hidden');
            clearTipePenyesuaianInputs();
            
            if (jumlahReturWrapper) {
                jumlahReturWrapper.classList.add('hidden');
                if (jumlahReturInput) {
                    jumlahReturInput.removeAttribute('required');
                    jumlahReturInput.value = '';
                }
            }
            
            if (jenisPenyesuaian === 'pengembalian penuh') {
                tipePenyesuaianWrapper.classList.add('hidden');
                clearTipePenyesuaianInputs();
                if (totalWrapper) {
                    totalWrapper.classList.add('hidden');
                    if (totalInput) totalInput.removeAttribute('required');
                }
                
                // Set total from surat jalan
                const selectedSJ = $('#surat_jalan_select').find('option:selected');
                const uangJalan = selectedSJ.data('uang-jalan');
                if (uangJalan) {
                    totalInput.value = parseInt(uangJalan).toLocaleString('id-ID');
                }
            } else if (jenisPenyesuaian === 'pengembalian sebagian') {
                tipePenyesuaianWrapper.classList.add('hidden');
                clearTipePenyesuaianInputs();
                // Total can be entered manually
                if (totalWrapper) {
                    totalWrapper.classList.remove('hidden');
                    if (totalInput) totalInput.setAttribute('required', 'required');
                }
            } else if (jenisPenyesuaian === 'penambahan') {
                tipePenyesuaianWrapper.classList.remove('hidden');
                initializeTipePenyesuaianInputs();
                if (totalWrapper) {
                    totalWrapper.classList.add('hidden');
                    if (totalInput) totalInput.removeAttribute('required');
                }
            } else {
                tipePenyesuaianWrapper.classList.add('hidden');
                clearTipePenyesuaianInputs();
                if (totalWrapper) {
                    totalWrapper.classList.add('hidden');
                    if (totalInput) totalInput.removeAttribute('required');
                }
            }
        }

        function initializeTipePenyesuaianInputs() {
            const container = document.getElementById('tipe_penyesuaian_container');
            container.innerHTML = '';
            addTipePenyesuaianInput();
        }

        function clearTipePenyesuaianInputs() {
            const container = document.getElementById('tipe_penyesuaian_container');
            if (container) container.innerHTML = '';
        }

        function addTipePenyesuaianInput(existingTipe = '', existingNominal = '') {
            const container = document.getElementById('tipe_penyesuaian_container');
            const index = container.children.length;
            
            const inputGroup = document.createElement('div');
            inputGroup.className = 'flex items-end gap-3 p-3 bg-gray-50 rounded-md';
            inputGroup.innerHTML = `
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tipe Penyesuaian</label>
                    <select name="tipe_penyesuaian_detail[${index}][tipe]" 
                            class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                            required>
                        <option value="">Pilih Tipe</option>
                        <option value="mel" ${existingTipe === 'mel' ? 'selected' : ''}>MEL</option>
                        <option value="krani" ${existingTipe === 'krani' ? 'selected' : ''}>Krani</option>
                        <option value="parkir" ${existingTipe === 'parkir' ? 'selected' : ''}>Parkir</option>
                        <option value="pelancar" ${existingTipe === 'pelancar' ? 'selected' : ''}>Pelancar</option>
                        <option value="kawalan" ${existingTipe === 'kawalan' ? 'selected' : ''}>Kawalan</option>
                        <option value="retur galon" ${existingTipe === 'retur galon' ? 'selected' : ''}>Retur Galon</option>
                    </select>
                </div>
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nominal (Rp)</label>
                    <input type="number" 
                           name="tipe_penyesuaian_detail[${index}][nominal]" 
                           value="${existingNominal}"
                           min="0" 
                           step="1"
                           class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="0"
                           required>
                </div>
                <div class="flex-shrink-0">
                    <button type="button" 
                            onclick="removeTipePenyesuaianInput(this)" 
                            class="px-3 py-2 bg-red-500 hover:bg-red-600 text-white text-sm rounded-lg transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </div>
            `;
            
            container.appendChild(inputGroup);
            
            // Initialize Select2 for new select
            setTimeout(() => {
                $(inputGroup).find('select').select2({
                    placeholder: 'Pilih Tipe',
                    allowClear: true,
                    width: '100%'
                });
            }, 100);
            
            // Add event listener for auto-calculation
            const nominalInput = inputGroup.querySelector('input');
            nominalInput.addEventListener('input', function(e) {
                calculateTotalFromTipePenyesuaian();
                updateUangJalanDisplay();
            });
        }

        window.removeTipePenyesuaianInput = function(button) {
            const container = document.getElementById('tipe_penyesuaian_container');
            if (container.children.length > 1) {
                button.closest('.flex.items-end.gap-3').remove();
                calculateTotalFromTipePenyesuaian();
            }
        };

        function calculateTotalFromTipePenyesuaian() {
            const container = document.getElementById('tipe_penyesuaian_container');
            const nominalInputs = container.querySelectorAll('input[name*="[nominal]"]');
            let total = 0;
            
            nominalInputs.forEach(input => {
                const value = parseFloat(input.value) || 0;
                total += value;
            });
            
            const totalInput = document.getElementById('total');
            if (total > 0) {
                totalInput.value = total.toLocaleString('id-ID');
            }
            updateUangJalanDisplay();
        }

        window.updateUangJalanDisplay = function() {
            const selectedSJ = $('#surat_jalan_select').find('option:selected');
            const currentUJ = parseFloat(selectedSJ.data('uang-jalan')) || 0;
            const jenisPenyesuaian = $('#jenis_penyesuaian_select').val();
            
            const infoWrapper = document.getElementById('uang_jalan_info');
            const currentDisplay = document.getElementById('current_uang_jalan_display');
            const newDisplay = document.getElementById('new_uang_jalan_display');
            const adjustmentLabel = document.getElementById('adjustment_label');
            const adjustmentDisplay = document.getElementById('adjustment_display');

            if (!selectedSJ.val() || !jenisPenyesuaian) {
                if (infoWrapper) infoWrapper.classList.add('hidden');
                return;
            }

            if (infoWrapper) infoWrapper.classList.remove('hidden');
            if (currentDisplay) currentDisplay.textContent = 'Rp ' + currentUJ.toLocaleString('id-ID');

            let adjustment = 0;
            if (jenisPenyesuaian === 'penambahan') {
                const container = document.getElementById('tipe_penyesuaian_container');
                const nominalInputs = container ? container.querySelectorAll('input[name*="[nominal]"]') : [];
                nominalInputs.forEach(input => {
                    adjustment += parseFloat(input.value) || 0;
                });
                adjustmentLabel.textContent = 'Penambahan:';
                adjustmentDisplay.textContent = '+ Rp ' + adjustment.toLocaleString('id-ID');
                adjustmentDisplay.className = 'font-medium text-green-600';
                newDisplay.textContent = 'Rp ' + (currentUJ + adjustment).toLocaleString('id-ID');
            } else if (jenisPenyesuaian === 'pengembalian sebagian') {
                const totalInput = document.getElementById('total');
                const val = totalInput ? totalInput.value.replace(/\./g, '').replace(/,/g, '') : '0';
                adjustment = parseFloat(val) || 0;
                adjustmentLabel.textContent = 'Pengembalian:';
                adjustmentDisplay.textContent = '- Rp ' + adjustment.toLocaleString('id-ID');
                adjustmentDisplay.className = 'font-medium text-red-600';
                newDisplay.textContent = 'Rp ' + Math.max(0, currentUJ - adjustment).toLocaleString('id-ID');
            } else if (jenisPenyesuaian === 'pengembalian penuh') {
                adjustment = currentUJ;
                adjustmentLabel.textContent = 'Pengembalian Penuh:';
                adjustmentDisplay.textContent = '- Rp ' + adjustment.toLocaleString('id-ID');
                adjustmentDisplay.className = 'font-medium text-red-600';
                newDisplay.textContent = 'Rp 0';
            } else {
                if (infoWrapper) infoWrapper.classList.add('hidden');
            }
        }

        function setupKlasifikasiBiayaToggle() {
            $('#klasifikasi_biaya_select').off('change').on('change', function() {
                const selectedOption = $(this).find('option:selected');
                const namaKlasifikasi = selectedOption.text().toLowerCase();
                
                vendorDokumenWrapper.classList.add('hidden');
                vendorDokumenSelect.removeAttribute('required');
                $('#vendor_dokumen_select').val('').trigger('change');
                
                if (vendorLabuhTambatWrapper) {
                    vendorLabuhTambatWrapper.classList.add('hidden');
                    vendorLabuhTambatInput.removeAttribute('required');
                }
                
                // Show relevant field based on klasifikasi biaya
                if (namaKlasifikasi.includes('buruh')) {
                    barangWrapper.classList.remove('hidden');
                    initializeBarangInputs();
                    if (totalWrapper) {
                        totalWrapper.classList.add('hidden');
                        if (totalInput) totalInput.removeAttribute('required');
                    }
                } else if (namaKlasifikasi.includes('biaya dokumen') || namaKlasifikasi.includes('dokumen')) {
                    vendorDokumenWrapper.classList.remove('hidden');
                    vendorDokumenSelect.setAttribute('required', 'required');
                    
                    // Re-initialize Select2
                    setTimeout(() => {
                        $('#vendor_dokumen_select').select2({ placeholder: 'Pilih Vendor Dokumen', allowClear: true, width: '100%' });
                    }, 100);
                    if (totalWrapper) {
                        totalWrapper.classList.add('hidden');
                        if (totalInput) totalInput.removeAttribute('required');
                    }
                } else if (namaKlasifikasi.includes('labuh tambat') || namaKlasifikasi.includes('labuh tambah')) {
                    if (vendorLabuhTambatWrapper) {
                        vendorLabuhTambatWrapper.classList.remove('hidden');
                        vendorLabuhTambatInput.setAttribute('required', 'required');
                    }
                    if (labuhTambatCalculationWrapper) {
                        labuhTambatCalculationWrapper.classList.remove('hidden');
                    }
                    if (totalWrapper) {
                        totalWrapper.classList.add('hidden');
                        if (totalInput) totalInput.removeAttribute('required');
                    }
                } else {
                    if (totalWrapper) {
                        totalWrapper.classList.remove('hidden');
                        if (totalInput) totalInput.setAttribute('required', 'required');
                    }
                }
            });
            
            // Setup auto-calculate total when vendor dokumen is selected
            $('#vendor_dokumen_select').off('change').on('change', function() {
                calculateTotalFromVendorDokumen();
            });
        }
        
        // Calculate total from vendor dokumen × number of BLs
        function calculateTotalFromVendorDokumen() {
            const selectedOption = $('#vendor_dokumen_select').find('option:selected');
            const biaya = selectedOption.data('biaya');
            
            if (biaya) {
                const blContainer = document.getElementById('bl_container');
                const blCount = blContainer ? blContainer.children.length : 0;
                const totalBiaya = parseInt(biaya) * blCount;
                
                const totalInput = document.getElementById('total');
                totalInput.value = totalBiaya.toLocaleString('id-ID');
            }
        }
        
        // BL management functions
        function initializeBlInputs() {
            const container = document.getElementById('bl_container');
            container.innerHTML = '';
            addBlInput();
        }
        
        function clearBlInputs() {
            const container = document.getElementById('bl_container');
            if (container) container.innerHTML = '';
        }
        

        // BL Searchable Multi-Select Management
        let selectedBLs = [];
        
        const blSearch = document.getElementById('bl_search');
        const blDropdown = document.getElementById('bl_dropdown');
        const blSelectedChips = document.getElementById('bl_selected_chips');
        const blHiddenInputs = document.getElementById('bl_hidden_inputs');
        const blSelectAllBtn = document.getElementById('bl_selectAllBtn');
        const blClearAllBtn = document.getElementById('bl_clearAllBtn');
        const blOptions = document.querySelectorAll('.bl-option');
        const blSelectedCount = document.getElementById('bl_selectedCount');
        
        // Show dropdown on focus
        if (blSearch) {
            blSearch.addEventListener('focus', function() {
                blDropdown.classList.remove('hidden');
                filterBLOptions();
            });
            
            // Search/filter options
            blSearch.addEventListener('input', function() {
                filterBLOptions();
            });
        }
        
        // Hide dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('#bl_container') && !e.target.closest('#bl_dropdown')) {
                if (blDropdown) blDropdown.classList.add('hidden');
            }
        });
        
        function filterBLOptions() {
            const searchTerm = blSearch.value.toLowerCase();
            const selectedVoyage = $('#nomor_voyage').val();
            
            blOptions.forEach(option => {
                const kontainer = option.getAttribute('data-kontainer').toLowerCase();
                const seal = option.getAttribute('data-seal').toLowerCase();
                const voyage = option.getAttribute('data-voyage');
                
                // Filter by search term
                const matchesSearch = kontainer.includes(searchTerm) || seal.includes(searchTerm);
                
                // Filter by selected voyage (if any)
                const matchesVoyage = !selectedVoyage || voyage === selectedVoyage;
                
                const shouldShow = matchesSearch && matchesVoyage;
                option.style.display = shouldShow ? 'block' : 'none';
            });
        }
        
        // Handle option selection
        blOptions.forEach(option => {
            option.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const kontainer = this.getAttribute('data-kontainer');
                const seal = this.getAttribute('data-seal');
                
                if (!selectedBLs.find(bl => bl.id === id)) {
                    selectedBLs.push({ id, kontainer, seal });
                    addBLChip(id, kontainer, seal);
                    updateBLSelectedCount();
                    updateBLHiddenInputs();
                    this.classList.add('selected');
                    calculateTotalFromVendorDokumen();
                }
                
                blSearch.value = '';
                blDropdown.classList.add('hidden');
            });
        });
        
        function addBLChip(id, kontainer, seal) {
            const chip = document.createElement('span');
            chip.className = 'bl-selected-chip';
            chip.setAttribute('data-id', id);
            chip.innerHTML = `
                <div class="flex flex-col">
                    <span class="font-medium">${kontainer}</span>
                    <span class="text-xs opacity-75">Seal: ${seal}</span>
                </div>
                <span class="remove-chip" onclick="removeBLChip('${id}')">&times;</span>
            `;
            blSelectedChips.appendChild(chip);
        }
        
        // Remove chip function (global scope for onclick)
        window.removeBLChip = function(id) {
            selectedBLs = selectedBLs.filter(bl => bl.id !== id);
            const chipEl = document.querySelector(`[data-id="${id}"].bl-selected-chip`);
            if (chipEl) chipEl.remove();
            const optionEl = document.querySelector(`[data-id="${id}"].bl-option`);
            if (optionEl) optionEl.classList.remove('selected');
            updateBLSelectedCount();
            updateBLHiddenInputs();
            calculateTotalFromVendorDokumen();
        };
        
        // Select All button
        if (blSelectAllBtn) {
            blSelectAllBtn.addEventListener('click', function() {
                const selectedVoyage = $('#nomor_voyage').val();
                
                blOptions.forEach(option => {
                    const id = option.getAttribute('data-id');
                    const kontainer = option.getAttribute('data-kontainer');
                    const seal = option.getAttribute('data-seal');
                    const voyage = option.getAttribute('data-voyage');
                    
                    // Only select BLs matching the selected voyage
                    const matchesVoyage = !selectedVoyage || voyage === selectedVoyage;
                    
                    if (matchesVoyage && !selectedBLs.find(bl => bl.id === id)) {
                        selectedBLs.push({ id, kontainer, seal });
                        addBLChip(id, kontainer, seal);
                        option.classList.add('selected');
                    }
                });
                
                updateBLSelectedCount();
                updateBLHiddenInputs();
                calculateTotalFromVendorDokumen();
            });
        }
        
        // Clear All button  
        if (blClearAllBtn) {
            blClearAllBtn.addEventListener('click', function() {
                clearBlInputs();
            });
        }
        
        function updateBLHiddenInputs() {
            blHiddenInputs.innerHTML = '';
            selectedBLs.forEach(bl => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'bl_details[]';
                input.value = bl.id;
                blHiddenInputs.appendChild(input);
            });
        }
        
        function updateBLSelectedCount() {
            if (blSelectedCount) {
                blSelectedCount.textContent = `Terpilih: ${selectedBLs.length} dari ${blOptions.length} BL`;
            }
        }
        
        function clearBlInputs() {
            selectedBLs = [];
            if (blSelectedChips) blSelectedChips.innerHTML = '';
            if (blHiddenInputs) blHiddenInputs.innerHTML = '';
            blOptions.forEach(option => {
                option.classList.remove('selected');
            });
            updateBLSelectedCount();
            calculateTotalFromVendorDokumen();
        }
        
        function initializeBlInputs() {
            // Clear any existing selections
            clearBlInputs();
        }
        
        // Barang management functions
        function initializeBarangInputs(existingData = []) {
            const container = document.getElementById('barang_container');
            if (!container) return;
            container.innerHTML = '';
            if (existingData && existingData.length > 0) {
                existingData.forEach(item => addBarangInput(item.pricelist_buruh_id, item.jumlah));
            } else {
                addBarangInput();
            }
        }
        
        function clearBarangInputs() {
            const container = document.getElementById('barang_container');
            if (container) container.innerHTML = '';
        }
        
        function clearDetailPembayaranInputs() {
            const container = document.getElementById('detail_pembayaran_container');
            if (container) container.innerHTML = '';
        }
        
        function addBarangInput(existingBarangId = '', existingJumlah = '') {
            const container = document.getElementById('barang_container');
            const index = container.children.length;
            
            const inputGroup = document.createElement('div');
            inputGroup.className = 'flex items-end gap-3 p-3 bg-gray-50 rounded-md';
            
            // Build options from JavaScript data
            let barangOptions = '<option value="">Pilih Nama Barang</option>';
            pricelistBuruhData.forEach(pricelist => {
                const selected = existingBarangId == pricelist.id ? 'selected' : '';
                barangOptions += `<option value="${pricelist.id}" data-tarif="${pricelist.tarif}" ${selected}>${pricelist.barang}</option>`;
            });
            
            inputGroup.innerHTML = `
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Barang</label>
                    <select name="barang_detail[${index}][pricelist_buruh_id]" 
                            class="barang-select w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                            required>
                        ${barangOptions}
                    </select>
                </div>
                <div class="w-32">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah</label>
                    <input type="number" 
                           name="barang_detail[${index}][jumlah]" 
                           value="${existingJumlah || '1'}"
                           min="0.01" 
                           step="0.01"
                           class="jumlah-input w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                           style="height: 38px; padding: 6px 12px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 6px;"
                           placeholder="Contoh: 1.5"
                           required>
                </div>
                <div class="flex-shrink-0">
                    <button type="button" 
                            onclick="removeBarangInput(this)" 
                            class="px-3 py-2 bg-red-500 hover:bg-red-600 text-white text-sm rounded-lg transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </div>
            `;
            
            container.appendChild(inputGroup);
            
            // Initialize Select2 for new select
            setTimeout(() => {
                $(inputGroup).find('.barang-select').select2({
                    placeholder: 'Pilih Nama Barang',
                    allowClear: true,
                    width: '100%'
                });
            }, 100);
            
            // Add event listeners for auto-calculation
            const barangSelect = inputGroup.querySelector('.barang-select');
            const jumlahInput = inputGroup.querySelector('.jumlah-input');
            
            $(barangSelect).on('change', function() {
                calculateTotalFromBarang();
            });
            
            jumlahInput.addEventListener('input', function() {
                calculateTotalFromBarang();
            });
        }
        
        window.removeBarangInput = function(button) {
            const container = document.getElementById('barang_container');
            if (container.children.length > 1) {
                button.closest('.flex.items-end.gap-3').remove();
                calculateTotalFromBarang();
            }
        };
        
        function calculateTotalFromBarang() {
            const container = document.getElementById('barang_container');
            const barangSelects = container.querySelectorAll('.barang-select');
            const jumlahInputs = container.querySelectorAll('.jumlah-input');
            let total = 0;
            
            barangSelects.forEach((select, index) => {
                const selectedOption = $(select).find('option:selected');
                const tarif = parseFloat(selectedOption.data('tarif')) || 0;
                const jumlah = parseInt(jumlahInputs[index].value) || 0;
                total += tarif * jumlah;
            });
            
            if (total > 0) {
                const totalInput = document.getElementById('total');
                totalInput.value = total.toLocaleString('id-ID');
            }
        }
        
        // Add button for barang
        const addBarangBtn = document.getElementById('add_barang_btn');
        if (addBarangBtn) {
            addBarangBtn.addEventListener('click', function() {
                addBarangInput();
            });
        }
        
        if (jenisAktivitasSelect) {
            $('#jenis_aktivitas').on('change', function() {
                jenisAktivitasSelect.value = this.value;
                toggleConditionalFields();
            });
            toggleConditionalFields();
        }
        
        // Add event listener for voyage change to filter BL options
        if (nomorVoyageSelect) {
            $('#nomor_voyage').on('change', function() {
                // Clear BL selections when voyage changes
                clearBlInputs();
                // Refilter BL options based on new voyage
                if (blSearch) filterBLOptions();
            });
        }
        
        if (jenisPenyesuaianSelect) {
            $('#jenis_penyesuaian_select').on('change', function() {
                toggleTipePenyesuaian();
                if (typeof updateUangJalanDisplay === 'function') {
                    updateUangJalanDisplay();
                }
            });
        }

        // Also watch for total input changes for 'pengembalian sebagian'
        $('#total').on('input', function() {
            if ($('#jenis_penyesuaian_select').val() === 'pengembalian sebagian') {
                if (typeof updateUangJalanDisplay === 'function') {
                    updateUangJalanDisplay();
                }
            }
        });

        // Trigger initial update for edit page
        setTimeout(() => {
            if (typeof updateUangJalanDisplay === 'function') {
                updateUangJalanDisplay();
            }
        }, 500);
        
        // Add button for tipe penyesuaian
        const addTipeBtn = document.getElementById('add_tipe_penyesuaian_btn');
        if (addTipeBtn) {
            addTipeBtn.addEventListener('click', function() {
                addTipePenyesuaianInput();
            });
        }
        
        // Biaya Listrik Management Functions
        function initializeBiayaListrikInputs(existingData = []) {
            const container = document.getElementById('biaya_listrik_container');
            if (!container) return;
            container.innerHTML = '';
            if (existingData && existingData.length > 0) {
                existingData.forEach(item => addBiayaListrikInput(item));
            } else {
                addBiayaListrikInput();
            }
        }
        
        function clearBiayaListrikInputs() {
            const container = document.getElementById('biaya_listrik_container');
            if (container) container.innerHTML = '';
        }
        
        function addBiayaListrikInput(existingData = {}) {
            const container = document.getElementById('biaya_listrik_container');
            const index = container.children.length;
            
            const inputGroup = document.createElement('div');
            inputGroup.className = 'grid grid-cols-1 md:grid-cols-3 gap-3 p-4 bg-blue-50 rounded-lg border-2 border-blue-200';
            inputGroup.setAttribute('data-bl-index', index);
            
            const removeButton = container.children.length > 0 ? `
                <button type="button" 
                        onclick="removeBiayaListrikInput(this)"
                        class="text-red-600 hover:text-red-800 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </button>
            ` : '';
            
            inputGroup.innerHTML = `
                <div class="md:col-span-3 flex justify-between items-center border-b-2 border-blue-300 pb-2 mb-2">
                    <span class="text-sm font-bold text-blue-700">Biaya Listrik #${index + 1}</span>
                    ${removeButton}
                </div>
                
                <!-- Referensi -->
                <div class="md:col-span-3">
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        Referensi <small class="text-gray-500">(Opsional)</small>
                    </label>
                    <input type="text" 
                           name="biaya_listrik[${index}][referensi]" 
                           class="bl-referensi w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="Masukkan referensi (misal: Nomor Meteran, Lokasi, dll)"
                           value="${existingData.referensi || ''}">
                </div>
                
                <!-- Penerima -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        Penerima <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           name="biaya_listrik[${index}][penerima]" 
                           class="bl-penerima w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="Nama penerima pembayaran"
                           value="${existingData.penerima || ''}"
                           required>
                </div>
                
                <!-- Tanggal -->
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        Tanggal <span class="text-red-500">*</span>
                    </label>
                    <input type="date" 
                           name="biaya_listrik[${index}][tanggal]" 
                           class="bl-tanggal w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           value="${existingData.tanggal || ''}"
                           required>
                </div>
                
                <!-- Akun COA -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        Akun COA <small class="text-gray-500">(Opsional)</small>
                    </label>
                    <select name="biaya_listrik[${index}][akun_coa_id]" 
                            class="bl-akun-coa w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="">Pilih Akun COA</option>
                        ${akunCoasData.map(akun => `<option value="${akun.id}" ${existingData.akun_coa_id == akun.id ? 'selected' : ''}>${akun.nomor_akun} - ${akun.nama_akun}</option>`).join('')}
                    </select>
                </div>
                
                <!-- Tipe Transaksi -->
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        Tipe Transaksi <small class="text-gray-500">(Opsional)</small>
                    </label>
                    <select name="biaya_listrik[${index}][tipe_transaksi]" 
                            class="bl-tipe-transaksi w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="">Pilih Tipe</option>
                        <option value="debit" ${existingData.tipe_transaksi === 'debit' ? 'selected' : ''}>Debit</option>
                        <option value="kredit" ${existingData.tipe_transaksi === 'kredit' ? 'selected' : ''}>Kredit</option>
                    </select>
                </div>
                
                <!-- Pilih Bank -->
                <div class="md:col-span-1">
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        Bank <small class="text-gray-500">(Opsional)</small>
                    </label>
                    <select name="biaya_listrik[${index}][bank_id]" 
                            class="bl-bank w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="">Pilih Bank</option>
                        ${banksData.map(bank => `<option value="${bank.id}" ${existingData.bank_id == bank.id ? 'selected' : ''}>${bank.name}</option>`).join('')}
                    </select>
                </div>
                
                <!-- Virtual Account -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        Virtual Account <small class="text-gray-500">(Opsional)</small>
                    </label>
                    <input type="text" 
                           name="biaya_listrik[${index}][virtual_account]" 
                           class="bl-virtual-account w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="Masukkan Virtual Account"
                           value="${existingData.virtual_account || ''}">
                </div>
                
                <!-- LWBP Baru -->
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        LWBP Baru <span class="text-red-500">*</span>
                    </label>
                    <input type="number" 
                           name="biaya_listrik[${index}][lwbp_baru]" 
                           class="bl-lwbp-baru w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="0"
                           step="0.01"
                           value="${existingData.lwbp_baru || ''}"
                           required>
                </div>
                
                <!-- LWBP Lama -->
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        LWBP Lama <span class="text-red-500">*</span>
                    </label>
                    <input type="number" 
                           name="biaya_listrik[${index}][lwbp_lama]" 
                           class="bl-lwbp-lama w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="0"
                           step="0.01"
                           value="${existingData.lwbp_lama || ''}"
                           required>
                </div>
                
                <!-- WBP (Auto-calculated) -->
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        WBP <small class="text-gray-500">(Auto)</small>
                    </label>
                    <input type="number" 
                           name="biaya_listrik[${index}][wbp]" 
                           class="bl-wbp w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-gray-100"
                           placeholder="0"
                           step="0.01"
                           readonly
                           value="${existingData.wbp || ''}">
                </div>
                
                <!-- LWBP (Auto-calculated) -->
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        LWBP <small class="text-gray-500">(Auto)</small>
                    </label>
                    <input type="number" 
                           name="biaya_listrik[${index}][lwbp]" 
                           class="bl-lwbp w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-gray-100"
                           placeholder="0"
                           step="0.01"
                           readonly
                           value="${existingData.lwbp || ''}">
                </div>
                
                <!-- LWBP Tarif -->
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        LWBP Tarif <span class="text-red-500">*</span>
                    </label>
                    <input type="number" 
                           name="biaya_listrik[${index}][lwbp_tarif]" 
                           class="bl-lwbp-tarif w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="1982"
                           step="0.01"
                           value="${existingData.lwbp_tarif || '1982'}"
                           required>
                </div>
                
                <!-- WBP Tarif -->
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        WBP Tarif <span class="text-red-500">*</span>
                    </label>
                    <input type="number" 
                           name="biaya_listrik[${index}][wbp_tarif]" 
                           class="bl-wbp-tarif w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="2975"
                           step="0.01"
                           value="${existingData.wbp_tarif || '2975'}"
                           required>
                </div>
                
                <!-- Tarif 1 (Auto-calculated) -->
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        Tarif 1 <small class="text-gray-500">(Auto)</small>
                    </label>
                    <input type="number" 
                           name="biaya_listrik[${index}][tarif_1]" 
                           class="bl-tarif-1 w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-gray-100"
                           placeholder="0"
                           step="0.01"
                           readonly
                           value="${existingData.tarif_1 || ''}">
                </div>
                
                <!-- Tarif 2 (Auto-calculated) -->
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        Tarif 2 <small class="text-gray-500">(Auto)</small>
                    </label>
                    <input type="number" 
                           name="biaya_listrik[${index}][tarif_2]" 
                           class="bl-tarif-2 w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-gray-100"
                           placeholder="0"
                           step="0.01"
                           readonly
                           value="${existingData.tarif_2 || ''}">
                </div>
                
                <!-- Biaya Beban -->
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        Biaya Beban <span class="text-red-500">*</span>
                    </label>
                    <input type="number" 
                           name="biaya_listrik[${index}][biaya_beban]" 
                           class="bl-biaya-beban w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="893200"
                           step="0.01"
                           value="${existingData.biaya_beban || '893200'}"
                           required>
                </div>
                
                <!-- PPJU (Auto-calculated) -->
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        PPJU <small class="text-gray-500">(Auto)</small>
                    </label>
                    <input type="number" 
                           name="biaya_listrik[${index}][ppju]" 
                           class="bl-ppju w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-gray-100"
                           placeholder="0"
                           step="0.01"
                           readonly
                           value="${existingData.ppju || ''}">
                </div>
                
                <!-- DPP (Auto-calculated) -->
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        DPP <small class="text-gray-500">(Auto)</small>
                    </label>
                    <input type="number" 
                           name="biaya_listrik[${index}][dpp]" 
                           class="bl-dpp w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-gray-100"
                           placeholder="0"
                           step="0.01"
                           readonly
                           value="${existingData.dpp || ''}">
                </div>
                
                <!-- PPH 10% (Auto-calculated) -->
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        PPH 10% <small class="text-gray-500">(Auto)</small>
                    </label>
                    <input type="number" 
                           name="biaya_listrik[${index}][pph]" 
                           class="bl-pph w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-gray-100"
                           placeholder="0"
                           step="0.01"
                           readonly
                           value="${existingData.pph || ''}">
                </div>
                
                <!-- Adjustment -->
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        Adjustment <small class="text-gray-500">(Opsional)</small>
                    </label>
                    <input type="number" 
                           name="biaya_listrik[${index}][adjustment]" 
                           class="bl-adjustment w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="0"
                           step="0.01"
                           value="${existingData.adjustment || ''}">
                </div>
                
                <!-- Grand Total (Auto-calculated) -->
                <div class="md:col-span-3">
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                        Grand Total <small class="text-gray-500">(DPP - PPH + Adjustment)</small>
                    </label>
                    <input type="number" 
                           name="biaya_listrik[${index}][grand_total]" 
                           class="bl-grand-total w-full px-3 py-2 text-sm border-2 border-green-400 rounded-md bg-green-50 font-bold"
                           placeholder="0"
                           step="0.01"
                           readonly
                           value="${existingData.grand_total || ''}">
                </div>
            `;
            
            container.appendChild(inputGroup);
            
            // Setup auto-calculations for this entry
            setupBiayaListrikCalculations(inputGroup);
            
            // Update total invoice
            updateTotalFromBiayaListrik();
        }
        
        window.removeBiayaListrikInput = function(button) {
            const container = document.getElementById('biaya_listrik_container');
            if (container.children.length > 1) {
                button.closest('.grid').remove();
                
                // Reindex entries
                const entries = container.querySelectorAll('.grid');
                entries.forEach((entry, index) => {
                    entry.setAttribute('data-bl-index', index);
                    const label = entry.querySelector('span.text-blue-700');
                    if (label) label.textContent = `Biaya Listrik #${index + 1}`;
                    
                    // Update input names
                    entry.querySelectorAll('input').forEach(input => {
                        const name = input.getAttribute('name');
                        if (name && name.startsWith('biaya_listrik[')) {
                            const fieldName = name.substring(name.indexOf('][') + 2, name.lastIndexOf(']'));
                            input.setAttribute('name', `biaya_listrik[${index}][${fieldName}]`);
                        }
                    });
                });
                
                // Update total
                updateTotalFromBiayaListrik();
            }
        };
        
        function setupBiayaListrikCalculations(entry) {
            const lwbpBaruInput = entry.querySelector('.bl-lwbp-baru');
            const lwbpLamaInput = entry.querySelector('.bl-lwbp-lama');
            const wbpInput = entry.querySelector('.bl-wbp');
            const lwbpInput = entry.querySelector('.bl-lwbp');
            const lwbpTarifInput = entry.querySelector('.bl-lwbp-tarif');
            const wbpTarifInput = entry.querySelector('.bl-wbp-tarif');
            const tarif1Input = entry.querySelector('.bl-tarif-1');
            const tarif2Input = entry.querySelector('.bl-tarif-2');
            const biayaBebanInput = entry.querySelector('.bl-biaya-beban');
            const ppjuInput = entry.querySelector('.bl-ppju');
            const dppInput = entry.querySelector('.bl-dpp');
            const pphInput = entry.querySelector('.bl-pph');
            const adjustmentInput = entry.querySelector('.bl-adjustment');
            const grandTotalInput = entry.querySelector('.bl-grand-total');
            
            function calculateWBP() {
                const lwbpBaru = parseFloat(lwbpBaruInput.value) || 0;
                const lwbpLama = parseFloat(lwbpLamaInput.value) || 0;
                const wbp = Math.round((lwbpBaru - lwbpLama) * 0.17);
                wbpInput.value = wbp;
                calculateLWBP();
                calculateTarif2();
            }
            
            function calculateLWBP() {
                const lwbpBaru = parseFloat(lwbpBaruInput.value) || 0;
                const lwbpLama = parseFloat(lwbpLamaInput.value) || 0;
                const wbp = parseFloat(wbpInput.value) || 0;
                const lwbp = lwbpBaru - lwbpLama - wbp;
                lwbpInput.value = lwbp;
                calculateTarif1();
            }
            
            function calculateTarif1() {
                const lwbp = parseFloat(lwbpInput.value) || 0;
                const lwbpTarif = parseFloat(lwbpTarifInput.value) || 0;
                const tarif1 = lwbp * lwbpTarif;
                tarif1Input.value = tarif1;
                calculatePPJU();
            }
            
            function calculateTarif2() {
                const wbp = parseFloat(wbpInput.value) || 0;
                const wbpTarif = parseFloat(wbpTarifInput.value) || 0;
                const tarif2 = wbp * wbpTarif;
                tarif2Input.value = tarif2;
                calculatePPJU();
            }
            
            function calculatePPJU() {
                const tarif1 = parseFloat(tarif1Input.value) || 0;
                const tarif2 = parseFloat(tarif2Input.value) || 0;
                const biayaBeban = parseFloat(biayaBebanInput.value) || 0;
                const ppju = Math.round((tarif1 + tarif2 + biayaBeban) * 0.03);
                ppjuInput.value = ppju;
                calculateDPP();
            }
            
            function calculateDPP() {
                const tarif1 = parseFloat(tarif1Input.value) || 0;
                const tarif2 = parseFloat(tarif2Input.value) || 0;
                const biayaBeban = parseFloat(biayaBebanInput.value) || 0;
                const ppju = parseFloat(ppjuInput.value) || 0;
                const dpp = tarif1 + tarif2 + biayaBeban + ppju;
                dppInput.value = dpp;
                calculatePPH();
            }
            
            function calculatePPH() {
                const dpp = parseFloat(dppInput.value) || 0;
                const pph = Math.round(dpp * 0.10);
                pphInput.value = pph;
                calculateGrandTotal();
            }
            
            function calculateGrandTotal() {
                const dpp = parseFloat(dppInput.value) || 0;
                const pph = parseFloat(pphInput.value) || 0;
                const adjustment = parseFloat(adjustmentInput.value) || 0;
                const grandTotal = dpp - pph + adjustment;
                grandTotalInput.value = grandTotal;
                updateTotalFromBiayaListrik();
            }
            
            // Add event listeners
            lwbpBaruInput.addEventListener('input', calculateWBP);
            lwbpLamaInput.addEventListener('input', calculateWBP);
            lwbpTarifInput.addEventListener('input', calculateTarif1);
            wbpTarifInput.addEventListener('input', calculateTarif2);
            biayaBebanInput.addEventListener('input', calculatePPJU);
            if (adjustmentInput) {
                adjustmentInput.addEventListener('input', calculateGrandTotal);
            }
        }
        
        function updateTotalFromBiayaListrik() {
            const container = document.getElementById('biaya_listrik_container');
            const entries = container.querySelectorAll('.grid');
            let totalGrand = 0;
            
            entries.forEach(entry => {
                const grandTotal = parseFloat(entry.querySelector('.bl-grand-total').value) || 0;
                totalGrand += grandTotal;
            });
            
            // Update main total input if exists
            const totalInput = document.getElementById('total');
            if (totalInput) {
                totalInput.value = totalGrand > 0 ? Math.round(totalGrand).toLocaleString('id-ID') : '';
            }
            
            // Also update pph and grand total main fields
            const pphInput = document.getElementById('pph');
            const grandTotalInputMain = document.getElementById('grand_total');
            
            let totalPPH = 0;
            entries.forEach(entry => {
                const pph = parseFloat(entry.querySelector('.bl-pph').value) || 0;
                totalPPH += pph;
            });
            
            if (pphInput) {
                pphInput.value = totalPPH > 0 ? Math.round(totalPPH).toLocaleString('id-ID') : '0';
            }
            if (grandTotalInputMain) {
                grandTotalInputMain.value = totalGrand > 0 ? Math.round(totalGrand).toLocaleString('id-ID') : '0';
            }
        }
        
        // Add button for biaya listrik
        const addBiayaListrikBtn = document.getElementById('add_biaya_listrik_btn');
        if (addBiayaListrikBtn) {
            addBiayaListrikBtn.addEventListener('click', function() {
                addBiayaListrikInput();
            });
        }
        
        // Biaya Utilities Management
        function initializeBiayaUtilitiesInputs() {
            const container = document.getElementById('biaya_utilities_container');
            container.innerHTML = '';
            
            // Clear shared fields
            document.getElementById('bu_shared_tanggal').value = '';
            document.getElementById('bu_shared_penerima').value = '';
            document.getElementById('bu_shared_vendor').value = '';
            document.getElementById('bu_shared_kode_bayar').value = '';
            document.getElementById('bu_shared_referensi').value = '';
            
            // Check if there's existing utility data
            const existingUtilities = @json($invoice->biayaUtility);
            
            if (existingUtilities && existingUtilities.length > 0) {
                existingUtilities.forEach(utility => {
                    addBiayaUtilitiesInput(utility);
                });
            } else {
                addBiayaUtilitiesInput();
            }
        }
        
        function clearBiayaUtilitiesInputs() {
            const container = document.getElementById('biaya_utilities_container');
            if (container) container.innerHTML = '';
        }

        // Shared fields sync logic
        function syncSharedUtilitiesFields() {
            const tanggal = document.getElementById('bu_shared_tanggal').value;
            const penerima = document.getElementById('bu_shared_penerima').value;
            const vendor = document.getElementById('bu_shared_vendor').value;
            const kodeBayar = document.getElementById('bu_shared_kode_bayar').value;
            const referensi = document.getElementById('bu_shared_referensi').value;
            
            document.querySelectorAll('.bu-hidden-tanggal').forEach(input => input.value = tanggal);
            document.querySelectorAll('.bu-hidden-penerima').forEach(input => input.value = penerima);
            document.querySelectorAll('.bu-hidden-vendor').forEach(input => input.value = vendor);
            document.querySelectorAll('.bu-hidden-kode-bayar').forEach(input => input.value = kodeBayar);
            document.querySelectorAll('.bu-hidden-referensi').forEach(input => input.value = referensi);
        }

        // Add listeners for shared fields
        const buSharedFields = ['bu_shared_tanggal', 'bu_shared_penerima', 'bu_shared_vendor', 'bu_shared_kode_bayar', 'bu_shared_referensi'];
        buSharedFields.forEach(id => {
            const el = document.getElementById(id);
            if (el) el.addEventListener('input', syncSharedUtilitiesFields);
        });

        window.addBiayaUtilitiesInput = function(existingData = {}) {
            const container = document.getElementById('biaya_utilities_container');
            const index = container.children.length;
            
            // Populate shared fields if this is the first entry and we have existing data
            if (index === 0 && (existingData.penerima || existingData.vendor || existingData.kode_bayar)) {
                document.getElementById('bu_shared_tanggal').value = existingData.tanggal || '';
                document.getElementById('bu_shared_penerima').value = existingData.penerima || '';
                document.getElementById('bu_shared_vendor').value = existingData.vendor || '';
                document.getElementById('bu_shared_kode_bayar').value = existingData.kode_bayar || '';
                document.getElementById('bu_shared_referensi').value = existingData.referensi || '';
            }

            const inputGroup = document.createElement('div');
            inputGroup.className = 'bu-entry-row relative p-6 transition-colors hover:bg-yellow-50/30';
            inputGroup.setAttribute('data-bu-index', index);
            
            const removeBtnHtml = index > 0 ? `
                <button type="button" 
                        onclick="removeBiayaUtilitiesInput(this)"
                        class="p-2 text-red-400 hover:text-red-600 hover:bg-red-50 rounded-xl transition-all"
                        title="Hapus baris ini">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </button>
            ` : '';

            let alatBeratOptions = '<option value="">Pilih Alat Berat</option>';
            alatBeratsData.forEach(alat => {
                const selected = existingData.alat_berat_id == alat.id ? 'selected' : '';
                alatBeratOptions += `<option value="${alat.id}" data-harian="${alat.tarif_harian || 0}" data-bulanan="${alat.tarif_bulanan || 0}" ${selected}>${alat.kode_alat} | ${alat.nama} - ${alat.merk}</option>`;
            });
            
            const sharedTanggal = document.getElementById('bu_shared_tanggal').value;
            const sharedPenerima = document.getElementById('bu_shared_penerima').value;
            const sharedVendor = document.getElementById('bu_shared_vendor').value;
            const sharedKodeBayar = document.getElementById('bu_shared_kode_bayar').value;
            const sharedReferensi = document.getElementById('bu_shared_referensi').value;

            inputGroup.innerHTML = `
                <!-- Hidden Shared Fields (Synced) -->
                <input type="hidden" name="biaya_utilities_detail[${index}][tanggal]" class="bu-hidden-tanggal" value="${existingData.tanggal || sharedTanggal}">
                <input type="hidden" name="biaya_utilities_detail[${index}][penerima]" class="bu-hidden-penerima" value="${existingData.penerima || sharedPenerima}">
                <input type="hidden" name="biaya_utilities_detail[${index}][vendor]" class="bu-hidden-vendor" value="${existingData.vendor || sharedVendor}">
                <input type="hidden" name="biaya_utilities_detail[${index}][kode_bayar]" class="bu-hidden-kode-bayar" value="${existingData.kode_bayar || sharedKodeBayar}">
                <input type="hidden" name="biaya_utilities_detail[${index}][referensi]" class="bu-hidden-referensi" value="${existingData.referensi || sharedReferensi}">

                <div class="flex items-center gap-4">
                    <!-- Row Number -->
                    <div class="flex-none bg-yellow-100 text-yellow-700 w-8 h-8 rounded-xl flex items-center justify-center text-sm font-black shadow-inner">
                        ${index + 1}
                    </div>

                    <div class="flex-grow grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                        <div class="md:col-span-3">
                            <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Alat Berat</label>
                            <select name="biaya_utilities_detail[${index}][alat_berat_id]" 
                                    class="bu-alat-berat w-full border-2 border-gray-100 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm h-10 transition-all" required>
                                ${alatBeratOptions}
                            </select>
                        </div>
                        
                        <div class="md:col-span-2">
                            <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Tarif</label>
                            <select name="biaya_utilities_detail[${index}][jenis_tarif]" 
                                    class="bu-jenis-tarif w-full border-2 border-gray-100 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm h-10 transition-all" required>
                                <option value="harian" ${existingData.jenis_tarif === 'harian' ? 'selected' : ''}>Harian</option>
                                <option value="bulanan" ${existingData.jenis_tarif === 'bulanan' ? 'selected' : ''}>Bulanan</option>
                            </select>
                        </div>

                        <div class="md:col-span-1">
                            <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 text-center">Qty</label>
                            <input type="number" name="biaya_utilities_detail[${index}][jumlah_periode]" 
                                   class="bu-jumlah-periode w-full border-2 border-gray-100 rounded-xl text-center text-sm focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 h-10 transition-all font-bold"
                                   min="0" step="0.01" value="${existingData.jumlah_periode || '1'}" required>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Tarif Satuan</label>
                            <input type="number" name="biaya_utilities_detail[${index}][tarif_satuan]" 
                                   class="bu-tarif-satuan w-full border-2 border-gray-100 rounded-xl text-sm px-3 focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 h-10 transition-all font-bold text-gray-700"
                                   placeholder="0" step="0.01" value="${existingData.tarif_satuan || ''}" required>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-[10px] font-black text-blue-400 uppercase tracking-widest mb-1">Subtotal DPP</label>
                            <input type="number" name="biaya_utilities_detail[${index}][dpp]" 
                                   class="bu-dpp w-full bg-blue-50/50 border-2 border-blue-100 rounded-xl px-3 text-sm h-10 font-bold text-blue-600 text-right"
                                   placeholder="0" step="0.01" readonly value="${existingData.dpp || ''}">
                        </div>

                        <div class="md:col-span-2 flex items-center gap-2">
                            <div class="flex-grow">
                                <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Catatan</label>
                                <input type="text" name="biaya_utilities_detail[${index}][keterangan]"
                                       class="bu-keterangan w-full border-2 border-gray-100 rounded-xl px-3 focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm h-10 transition-all"
                                       placeholder="..." value="${existingData.keterangan || ''}">
                            </div>
                            <div class="flex-none pt-4">
                                ${removeBtnHtml}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Hidden Financial Fields (Keep individual for DB) -->
                <input type="hidden" name="biaya_utilities_detail[${index}][pph]" class="bu-pph" value="${existingData.pph || '0'}">
                <input type="hidden" name="biaya_utilities_detail[${index}][ppn]" class="bu-ppn" value="${existingData.ppn || '0'}">
                <input type="hidden" name="biaya_utilities_detail[${index}][grand_total]" class="bu-grand-total" value="${existingData.grand_total || ''}">
            `;
            
            container.appendChild(inputGroup);

            // Initialize select2
            setTimeout(() => {
                $(inputGroup).find('.bu-alat-berat').select2({
                    placeholder: 'Pilih Alat Berat',
                    allowClear: true,
                    width: '100%'
                });
            }, 100);

            setupBiayaUtilitiesCalculations(inputGroup);
            updateTotalFromBiayaUtilities();
        };

        window.removeBiayaUtilitiesInput = function(button) {
            const container = document.getElementById('biaya_utilities_container');
            if (container.children.length > 1) {
                const entry = button.closest('.bu-entry-row');
                entry.remove();
                
                // Reindex entries
                const entries = container.querySelectorAll('.bu-entry-row');
                entries.forEach((entry, index) => {
                    entry.setAttribute('data-bu-index', index);
                    
                    // Update index label
                    const label = entry.querySelector('.bg-yellow-500');
                    if (label) label.textContent = index + 1;
                    
                    // Update input names and internal references
                    entry.querySelectorAll('input, select').forEach(input => {
                        const name = input.getAttribute('name');
                        if (name && name.startsWith('biaya_utilities_detail[')) {
                            const fieldName = name.substring(name.indexOf('][') + 2, name.lastIndexOf(']'));
                            input.setAttribute('name', `biaya_utilities_detail[${index}][${fieldName}]`);
                        }
                    });
                });
                
                updateTotalFromBiayaUtilities();
            }
        };

        function setupBiayaUtilitiesCalculations(entry) {
            const alatBeratSelect = entry.querySelector('.bu-alat-berat');
            const jenisTarifSelect = entry.querySelector('.bu-jenis-tarif');
            const jumlahPeriodeInput = entry.querySelector('.bu-jumlah-periode');
            const tarifSatuanInput = entry.querySelector('.bu-tarif-satuan');
            const dppInput = entry.querySelector('.bu-dpp');
            const pphInput = entry.querySelector('.bu-pph');
            const ppnInput = entry.querySelector('.bu-ppn');
            const grandTotalInput = entry.querySelector('.bu-grand-total');

            function applyTarifFromAlat() {
                const selectedOption = $(alatBeratSelect).find('option:selected');
                const jenisTarif = jenisTarifSelect.value;
                let tarif = 0;
                if (selectedOption.length) {
                    if (jenisTarif === 'harian') {
                        tarif = parseFloat(selectedOption.data('harian')) || 0;
                    } else if (jenisTarif === 'bulanan') {
                        tarif = parseFloat(selectedOption.data('bulanan')) || 0;
                    }
                }
                tarifSatuanInput.value = tarif;
                calculateAll();
            }

            function calculateAll() {
                const jumlah = parseFloat(jumlahPeriodeInput.value) || 0;
                const tarif = parseFloat(tarifSatuanInput.value) || 0;
                const dpp = jumlah * tarif;
                dppInput.value = dpp;
                
                // PPh is 10%
                let pph = Math.round(dpp * 0.10);
                // PPN is 11%
                let ppn = Math.round(dpp * 0.11);
                
                // Set PPh and PPN
                pphInput.value = pph;
                ppnInput.value = ppn;

                const grandTotal = dpp + ppn - pph;
                grandTotalInput.value = grandTotal;
                
                updateTotalFromBiayaUtilities();
            }

            $(alatBeratSelect).on('select2:select', applyTarifFromAlat);
            jenisTarifSelect.addEventListener('change', applyTarifFromAlat);
            
            jumlahPeriodeInput.addEventListener('input', calculateAll);
            tarifSatuanInput.addEventListener('input', calculateAll);
            pphInput.addEventListener('input', calculateAll); // Manual pph updates grand total

            // Add formatting and recalculation for global PPh
            const globalPphDisplay = document.getElementById('bu_total_pph_display');
            if (globalPphDisplay) {
                globalPphDisplay.addEventListener('input', function(e) {
                    let value = e.target.value;
                    let numericValue = value.replace(/\D/g, '');
                    if (numericValue) {
                        e.target.value = parseInt(numericValue).toLocaleString('id-ID');
                    }
                    updateTotalFromBiayaUtilities();
                });
            }
            
            // Initial calculation if data loaded
            if (dppInput.value === '') calculateAll();
        }

        function updateTotalFromBiayaUtilities() {
            const entries = document.querySelectorAll('.bu-entry-row');
            let baseDPP = 0;
            let basePPH = 0;
            let basePPN = 0;
            
            document.querySelectorAll('.bu-entry-row').forEach(row => {
                const dppInput = row.querySelector('.bu-dpp');
                const pphInput = row.querySelector('.bu-pph');
                const ppnInput = row.querySelector('.bu-ppn');
                
                const dpp = dppInput ? parseFloat(dppInput.value) || 0 : 0;
                const pph = pphInput ? parseFloat(pphInput.value) || 0 : 0;
                const ppn = ppnInput ? parseFloat(ppnInput.value) || 0 : 0;
                
                baseDPP += dpp;
                basePPH += pph;
                basePPN += ppn;
            });
            
            const adjustmentInput = document.getElementById('bu_biaya_adjustment');
            let rawAdjValue = adjustmentInput ? adjustmentInput.value.replace(/\./g, '') : '0';
            const adjustment = parseFloat(rawAdjValue) || 0;
            
            // Adjust DPP
            const totalDPP = baseDPP + adjustment;
            
            // Recalculate taxes for adjustment (11% and 10%)
            const adjPPN = adjustment * 0.11;
            const adjPPH = adjustment * 0.10;
            
            const totalPPN = Math.round(basePPN + adjPPN);
            const totalPPH = Math.round(basePPH + adjPPH);
            
            const materaiInput = document.getElementById('bu_biaya_materai');
            const materai = materaiInput ? parseFloat(materaiInput.value.replace(/\./g, '')) || 0 : 0;
            
            let totalGrand = totalDPP + totalPPN - totalPPH + materai;
            
            // Update Utilities Section Footer Display
            const dppDisplay = document.getElementById('bu_total_dpp_display');
            const pphDisplay = document.getElementById('bu_total_pph_display');
            const ppnDisplay = document.getElementById('bu_total_ppn_display');
            const grandDisplay = document.getElementById('bu_total_grand_display');
            
            if (dppDisplay) dppDisplay.textContent = 'Rp ' + Math.round(totalDPP).toLocaleString('id-ID');
            
            // For PPh, we check if it's currently focused to avoid overwriting user typing
            if (pphDisplay && document.activeElement !== pphDisplay) {
                // If it's already filled from server, we might want to preserve it?
                // But usually we update it to show the 10% by default unless manual.
                pphDisplay.value = Math.round(totalPPH).toLocaleString('id-ID');
            }

            // Recalculate totalGrand based on current (possibly manual) pphDisplay value
            const currentPPH = pphDisplay ? parseFloat(pphDisplay.value.replace(/\./g, '')) || 0 : totalPPH;
            totalGrand = totalDPP + totalPPN - currentPPH + materai;

            if (ppnDisplay) ppnDisplay.textContent = 'Rp ' + Math.round(totalPPN).toLocaleString('id-ID');
            if (grandDisplay) grandDisplay.textContent = 'Rp ' + Math.round(totalGrand).toLocaleString('id-ID');
            
            // Only update main totals if utilities wrapper is not hidden
            const utilitiesWrapper = document.getElementById('biaya_utilities_wrapper');
            if (utilitiesWrapper && !utilitiesWrapper.classList.contains('hidden')) {
                const totalInput = document.getElementById('total');
                const pphInputMain = document.getElementById('pph');
                const grandTotalInputMain = document.getElementById('grand_total');

                if (totalInput) {
                    totalInput.value = totalGrand > 0 ? Math.round(totalGrand).toLocaleString('id-ID') : '';
                }
                if (pphInputMain) {
                    pphInputMain.value = totalPPH > 0 ? Math.round(totalPPH).toLocaleString('id-ID') : '0';
                }
                if (grandTotalInputMain) {
                    grandTotalInputMain.value = totalGrand > 0 ? Math.round(totalGrand).toLocaleString('id-ID') : '0';
                }
            }
        }

        // Add button listener
        const addBiayaUtilitiesBtn = document.getElementById('add_biaya_utilities_btn');
        if (addBiayaUtilitiesBtn) {
            addBiayaUtilitiesBtn.addEventListener('click', function() {
                addBiayaUtilitiesInput();
            });
        }

        // Biaya Materai listener
        const buMateraiInput = document.getElementById('bu_biaya_materai');
        if (buMateraiInput) {
            buMateraiInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value) {
                    e.target.value = parseInt(value).toLocaleString('id-ID');
                }
                updateTotalFromBiayaUtilities();
            });
        }

        // Biaya Adjustment listener
        const buAdjustmentInput = document.getElementById('bu_biaya_adjustment');
        if (buAdjustmentInput) {
            buAdjustmentInput.addEventListener('input', function(e) {
                // Allow negative sign and numbers
                let value = e.target.value;
                let isNegative = value.startsWith('-');
                
                let numericValue = value.replace(/\D/g, '');
                if (numericValue) {
                    let formatted = parseInt(numericValue).toLocaleString('id-ID');
                    e.target.value = isNegative ? '-' + formatted : formatted;
                }
                updateTotalFromBiayaUtilities();
            });
        }
        
        // Detail Pembayaran management functions
        function addDetailPembayaranInput(existingData = {}) {
            const container = document.getElementById('detail_pembayaran_container');
            const index = container.children.length;
            
            const inputGroup = document.createElement('div');
            inputGroup.className = 'grid grid-cols-1 md:grid-cols-3 gap-3 p-4 bg-gray-50 rounded-lg border border-gray-200';
            
            inputGroup.innerHTML = `
                <div class="md:col-span-3 flex justify-between items-center border-b border-gray-300 pb-2 mb-2">
                    <span class="text-sm font-semibold text-gray-700">Detail #${index + 1}</span>
                    <button type="button" 
                            onclick="removeDetailPembayaranInput(this)"
                            class="text-red-600 hover:text-red-800 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Klasifikasi Biaya</label>
                    <select name="detail_pembayaran[${index}][klasifikasi_biaya_id]" 
                            class="detail-klasifikasi-biaya w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500">
                        <option value="">--Pilih Klasifikasi Biaya--</option>
                        @foreach($klasifikasiBiayas as $klasifikasi)
                            <option value="{{ $klasifikasi->id }}" ${existingData.klasifikasi_biaya_id == {{ $klasifikasi->id }} ? 'selected' : ''}>{{ $klasifikasi->nama }}</option>
                        @endforeach
                    </select>
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Biaya</label>
                    <input type="text" 
                           name="detail_pembayaran[${index}][biaya]" 
                           value="${existingData.biaya || ''}"
                           class="detail-biaya w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500"
                           placeholder="0">
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Keterangan</label>
                    <input type="text" 
                           name="detail_pembayaran[${index}][keterangan]" 
                           value="${existingData.keterangan || ''}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500"
                           placeholder="Keterangan">
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Tanggal Kas</label>
                    <input type="date" 
                           name="detail_pembayaran[${index}][tanggal_kas]" 
                           value="${existingData.tanggal_kas || ''}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">No Bukti</label>
                    <input type="text" 
                           name="detail_pembayaran[${index}][no_bukti]" 
                           value="${existingData.no_bukti || ''}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500"
                           placeholder="No Bukti">
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Penerima</label>
                    <select name="detail_pembayaran[${index}][penerima]" 
                            class="detail-penerima w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500">
                        <option value="">--Pilih Penerima--</option>
                        @foreach($karyawans as $karyawan)
                            <option value="{{ $karyawan->nama_lengkap }}" ${existingData.penerima == "{{ $karyawan->nama_lengkap }}" ? 'selected' : ''}>{{ $karyawan->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
            `;
            
            container.appendChild(inputGroup);
            
            // Initialize Select2 for new selects
            setTimeout(() => {
                $(inputGroup).find('.detail-klasifikasi-biaya').select2({
                    placeholder: 'Pilih Klasifikasi Biaya',
                    allowClear: true,
                    width: '100%'
                });
                $(inputGroup).find('.detail-penerima').select2({
                    placeholder: 'Pilih Penerima',
                    allowClear: true,
                    width: '100%',
                    tags: true
                });
            }, 100);
            
            // Format currency for biaya input and add auto-calculation
            const biayaInput = inputGroup.querySelector('.detail-biaya');
            biayaInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/[^0-9]/g, '');
                if (value) value = parseInt(value).toLocaleString('id-ID');
                e.target.value = value;
                // Auto-calculate total from detail pembayaran
                calculateTotalFromDetailPembayaran();
            });
        }
        
        window.removeDetailPembayaranInput = function(button) {
            const container = document.getElementById('detail_pembayaran_container');
            button.closest('.grid').remove();
            
            // Reindex detail numbers
            const details = container.querySelectorAll('.grid');
            details.forEach((detail, index) => {
                const label = detail.querySelector('span');
                if (label) label.textContent = `Detail #${index + 1}`;
            });
            
            // Recalculate total after removing
            calculateTotalFromDetailPembayaran();
        };
        
        function calculateTotalFromDetailPembayaran() {
            const container = document.getElementById('detail_pembayaran_container');
            const biayaInputs = container.querySelectorAll('.detail-biaya');
            let total = 0;
            
            biayaInputs.forEach(input => {
                const value = input.value.replace(/\./g, '').replace(/,/g, '');
                const numValue = parseFloat(value) || 0;
                total += numValue;
            });
            
            if (total > 0) {
                const totalInput = document.getElementById('total');
                totalInput.value = total.toLocaleString('id-ID');
            }
        }
        
        // Add button for detail pembayaran
        const addDetailPembayaranBtn = document.getElementById('add_detail_pembayaran_btn');
        if (addDetailPembayaranBtn) {
            addDetailPembayaranBtn.addEventListener('click', function() {
                addDetailPembayaranInput();
            });
        }
        
        // Surat jalan change event to auto-fill total for pengembalian penuh
        $('#surat_jalan_select').on('change', function() {
            const jenisPenyesuaian = jenisPenyesuaianSelect.value;
            if (jenisPenyesuaian === 'pengembalian penuh') {
                const selectedSJ = $(this).find('option:selected');
                const uangJalan = selectedSJ.data('uang-jalan');
                if (uangJalan) {
                    const totalInput = document.getElementById('total');
                    totalInput.value = parseInt(uangJalan).toLocaleString('id-ID');
                }
            }
        });

        // Labuh Tambat Calculation
        function setupLabuhTambatCalculations() {
            const subTotalLabuhInput = document.getElementById('sub_total_labuh');
            const pphLabuhInput = document.getElementById('pph_labuh');
            const totalLabuhInput = document.getElementById('total_labuh');
            const totalInput = document.getElementById('total');

            if (subTotalLabuhInput) {
                // Initialize if value exists
                if (subTotalLabuhInput.value) {
                    calculateLabuhTambat();
                }

                subTotalLabuhInput.addEventListener('input', function(e) {
                    // Format currency for display
                    let value = e.target.value.replace(/\D/g, '');
                    if (value) {
                        const numValue = parseFloat(value);
                        e.target.value = numValue.toLocaleString('id-ID');
                    }
                    calculateLabuhTambat();
                });
            }

            function calculateLabuhTambat() {
                const value = subTotalLabuhInput.value.replace(/\./g, '').replace(/,/g, '');
                
                if (value) {
                    const numValue = parseFloat(value);
                    
                    // Calculate PPH 2%
                    const pph = Math.round(numValue * 0.02);
                    if (pphLabuhInput) {
                        pphLabuhInput.value = pph.toLocaleString('id-ID');
                    }
                    
                    // Calculate Total (Sub Total - PPH)
                    const total = numValue - pph;
                    
                    if (totalLabuhInput) {
                        totalLabuhInput.value = total.toLocaleString('id-ID');
                    }
                    
                    // Connect to main Total input (critical for backend)
                    if (totalInput) {
                         totalInput.value = total.toLocaleString('id-ID');
                    }
                } else {
                    if (pphLabuhInput) pphLabuhInput.value = '0';
                    if (totalLabuhInput) totalLabuhInput.value = '0';
                    if (totalInput) totalInput.value = '';
                }
            }
        }

        // Initialize Labuh Tambat
        setupLabuhTambatCalculations();

        console.log('Select2 initialized for invoice-aktivitas-lain');
        
        // Initialization for edit mode (moved inside to access local functions)
        const jenisAktivitas = '{{ $invoice->jenis_aktivitas }}';
        if (jenisAktivitas) {
            isInitializing = true;
            $('#jenis_aktivitas').val(jenisAktivitas).trigger('change');
            
            // Restore sub-dropdowns with small delays to ensure change events finish
            setTimeout(() => {
                // Handle Adjustment
                @if($invoice->jenis_aktivitas == 'Pembayaran Adjustment Uang Jalan')
                    const sjId = '{{ $invoice->surat_jalan_id }}';
                    const jenisPenj = '{{ $invoice->jenis_penyesuaian }}';
                    if (sjId) $('#surat_jalan_select').val(sjId).trigger('change');
                    if (jenisPenj) $('#jenis_penyesuaian_select').val(jenisPenj).trigger('change');
                @endif

                // Handle Kendaraan
                @if($invoice->jenis_aktivitas == 'Pembayaran Kendaraan')
                    const subJenis = '{{ $invoice->sub_jenis_kendaraan }}';
                    const noPol = '{{ $invoice->nomor_polisi }}';
                    if (subJenis) $('#sub_jenis_kendaraan').val(subJenis).trigger('change');
                    if (noPol) $('#nomor_polisi').val(noPol).trigger('change');
                @endif

                // Handle Lain-lain / Biaya Listrik / Utilities
                @if($invoice->klasifikasi_biaya_umum_id)
                    const umumId = '{{ $invoice->klasifikasi_biaya_umum_id }}';
                    $('#jenis_biaya_dropdown').val(umumId).trigger('change');
                    
                    // Handle Biaya Listrik
                    @if($invoice->jenis_aktivitas == 'Pembayaran Lain-lain' && str_contains(strtolower($invoice->klasifikasiBiayaUmum->nama ?? ''), 'listrik'))
                        initializeBiayaListrikInputs(@json($invoice->biayaListrik));
                        updateTotalFromBiayaListrik();
                    @endif

                    // Handle Utilities
                    @if($invoice->jenis_aktivitas == 'Pembayaran Lain-lain' && str_contains(strtolower($invoice->klasifikasiBiayaUmum->nama ?? ''), 'utilities'))
                        initializeBiayaUtilitiesInputs();
                    @endif
                @endif

                // Handle Tipe Penyesuaian
                @if($invoice->jenis_penyesuaian == 'penambahan' && $invoice->tipe_penyesuaian)
                    const tipeContainer = document.getElementById('tipe_penyesuaian_container');
                    if (tipeContainer) {
                        tipeContainer.innerHTML = '';
                        const tipeData = @json(json_decode($invoice->tipe_penyesuaian, true));
                        if (Array.isArray(tipeData)) {
                            tipeData.forEach(data => addTipePenyesuaianInput(data.tipe, data.nominal));
                        }
                        calculateTotalFromTipePenyesuaian();
                    }
                @endif
                
                // Handle Detail Pembayaran
                @if($invoice->detail_pembayaran)
                    const container = document.getElementById('detail_pembayaran_container');
                    if (container) {
                        container.innerHTML = '';
                        const detailData = @json($invoice->detail_pembayaran_array);
                        detailData.forEach(data => addDetailPembayaranInput(data));
                    }
                @endif
            }, 300);
            
            // If Pembayaran Kapalis selected, handle sub-dropdowns
            @if($invoice->klasifikasi_biaya_id)
                setTimeout(() => {
                    const klasId = '{{ $invoice->klasifikasi_biaya_id }}';
                    $('#klasifikasi_biaya_select').val(klasId).trigger('change');
                    
                    // Handle Buruh (Barang)
                    @if($invoice->barang_detail)
                        initializeBarangInputs(@json($invoice->barang_detail_array));
                        calculateTotalFromBarang();
                    @endif
                    
                    // Handle BL selection
                    @if($invoice->bl_details)
                        @php 
                            $blIds = collect(json_decode($invoice->bl_details, true))->pluck('manifest_id')->toArray();
                            if (empty($blIds)) {
                                $blIds = collect(json_decode($invoice->bl_details, true))->pluck('bl_id')->toArray();
                            }
                        @endphp
                        const selectedBlIds = @json($blIds);
                        selectedBlIds.forEach(id => {
                            const option = document.querySelector(`.bl-option[data-id="${id}"]`);
                            if (option) {
                                const kontainer = option.getAttribute('data-kontainer');
                                const seal = option.getAttribute('data-seal');
                                const voyage = option.getAttribute('data-voyage');
                                
                                selectedBLs.push({ id, kontainer, seal, voyage });
                                addBLChip(id, kontainer, seal);
                            }
                        });
                        updateBLSelectedCount();
                        updateBLHiddenInputs();
                    @endif
                }, 500);
            @endif

            // Set isInitializing to false after all initial setups have finished
            setTimeout(() => {
                isInitializing = false;
            }, 600);
        } else {
            isInitializing = false;
        }
        
        // Initialize Labuh Tambat
        setupLabuhTambatCalculations();

        // PBM Calculation
        function setupPBMCalculations() {
            const addBtn = document.getElementById('add_pbm_row_btn');
            const tbody = document.getElementById('pbm_tbody');
            const totalSumDisplay = document.getElementById('grand_total_pbm_sum');
            const mainTotalInput = document.getElementById('total');
            let pbmRowIndex = 0;

            function addPBMLine(data = {}) {
                const defaultPenerima = "SDR MUHAMMAD SUHARMIN";
                const defaultNomorBank = "1232290277";
                const defaultNamaBank = "MANDIRI";
                
                const initialPenerima = data.penerima !== undefined ? data.penerima : defaultPenerima;
                const initialNomorBank = data.nomor_bank !== undefined ? data.nomor_bank : defaultNomorBank;
                const initialNamaBank = data.nama_bank !== undefined ? data.nama_bank : defaultNamaBank;

                const row = document.createElement('tr');
                row.className = 'hover:bg-gray-50 transition-colors';
                row.innerHTML = `
                    <td class="px-2 py-2">
                        <input type="text" name="pbm_detail[${pbmRowIndex}][referensi]" value="${data.referensi || ''}" class="w-full border-gray-300 rounded-md text-xs shadow-sm focus:ring-blue-500 focus:border-blue-500" placeholder="No. Ref...">
                    </td>
                    <td class="px-2 py-2">
                        <select name="pbm_detail[${pbmRowIndex}][nama_kapal]" class="pbm-kapal-select w-full border-gray-300 rounded-md text-xs shadow-sm">
                            <option value="">Pilih Kapal</option>
                        </select>
                    </td>
                    <td class="px-2 py-2">
                        <select name="pbm_detail[${pbmRowIndex}][nomor_voyage]" class="pbm-voyage-select w-full border-gray-300 rounded-md text-xs shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Pilih kapal terlebih dahulu</option>
                        </select>
                    </td>
                    <td class="px-2 py-2">
                        <input type="text" name="pbm_detail[${pbmRowIndex}][penerima]" value="${initialPenerima}" class="w-full border-gray-300 rounded-md text-xs shadow-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Penerima...">
                    </td>
                    <td class="px-2 py-2">
                        <input type="text" name="pbm_detail[${pbmRowIndex}][nomor_bank]" value="${initialNomorBank}" class="w-full border-gray-300 rounded-md text-xs shadow-sm focus:ring-blue-500 focus:border-blue-500" placeholder="No. Bank...">
                    </td>
                    <td class="px-2 py-2">
                        <input type="text" name="pbm_detail[${pbmRowIndex}][nama_bank]" value="${initialNamaBank}" class="w-full border-gray-300 rounded-md text-xs shadow-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Nama Bank...">
                    </td>
                    <td class="px-2 py-2">
                        <div class="relative">
                            <span class="absolute left-2 top-1/2 -translate-y-1/2 text-gray-400 text-[10px]">Rp</span>
                            <input type="text" name="pbm_detail[${pbmRowIndex}][nominal_bayar]" value="${data.nominal_bayar ? parseInt(data.nominal_bayar).toLocaleString('id-ID') : ''}" class="w-full pl-6 text-right border-gray-300 rounded-md text-xs shadow-sm focus:ring-blue-500 focus:border-blue-500 pbm-row-calc" placeholder="0">
                        </div>
                    </td>
                    <td class="px-2 py-2">
                        <div class="relative">
                            <span class="absolute left-2 top-1/2 -translate-y-1/2 text-gray-400 text-[10px]">Rp</span>
                            <input type="text" name="pbm_detail[${pbmRowIndex}][biaya_admin]" value="${data.biaya_admin || ''}" class="w-full pl-6 text-right border-gray-300 rounded-md text-xs shadow-sm focus:ring-blue-500 focus:border-blue-500 pbm-row-calc" placeholder="0">
                        </div>
                    </td>
                    <td class="px-2 py-2">
                        <input type="text" name="pbm_detail[${pbmRowIndex}][catatan]" value="${data.catatan || ''}" class="w-full border-gray-300 rounded-md text-xs shadow-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Catatan...">
                    </td>
                    <td class="px-2 py-2">
                        <div class="relative">
                            <span class="absolute left-2 top-1/2 -translate-y-1/2 text-gray-400 text-[10px]">Rp</span>
                            <input type="text" name="pbm_detail[${pbmRowIndex}][grand_total]" value="${data.grand_total || ''}" class="w-full pl-6 text-right bg-gray-50 border-gray-300 rounded-md text-xs shadow-sm cursor-not-allowed font-semibold pbm-row-total" readonly placeholder="0">
                        </div>
                    </td>
                    <td class="px-1 py-2 text-center">
                        <button type="button" class="remove-pbm-row text-red-500 hover:text-red-700 transition transform active:scale-90">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                        </button>
                    </td>
                `;
                tbody.appendChild(row);
                pbmRowIndex++;
                
                // Add listeners to new fields
                row.querySelectorAll('.pbm-row-calc').forEach(input => {
                    input.addEventListener('input', () => {
                        formatCurrency(input);
                        calculatePBMRows();
                    });
                });

                const kapalEl = row.querySelector('.pbm-kapal-select');
                const selectEl = row.querySelector('.pbm-voyage-select');
                const voyages = @json($voyages);
                const kapals = @json($pbmKapals);
                // Infer the ship for older invoices only when the voyage identifies one ship.
                const matches = [...new Set(voyages.filter(v => v.voyage === data.nomor_voyage).map(v => v.nama_kapal).filter(Boolean))];
                const initialKapal = data.nama_kapal || (matches.length === 1 ? matches[0] : '');
                if (initialKapal && !kapals.includes(initialKapal)) kapals.push(initialKapal);
                kapals.forEach(kapal => kapalEl.add(new Option(kapal, kapal)));
                $(kapalEl).select2({ placeholder: 'Pilih Kapal', allowClear: true, width: '100%' });
                $(selectEl).select2({ placeholder: 'Voyage (opsional)', allowClear: true, width: '100%' });
                function updateVoyages(selectedVoyage = '') {
                    const kapal = kapalEl.value;
                    selectEl.replaceChildren(new Option('', ''));
                    const options = [...new Set(voyages.filter(v => v.nama_kapal === kapal).map(v => v.voyage))];
                    // Keep historical voyage values when opening an existing invoice.
                    if (selectedVoyage && !options.includes(selectedVoyage)) options.push(selectedVoyage);
                    options.forEach(voyage => selectEl.add(new Option(voyage, voyage)));
                    selectEl.disabled = !kapal && !selectedVoyage;
                    $(selectEl).val(selectedVoyage || '').trigger('change');
                }
                $(kapalEl).on('change', () => updateVoyages());
                $(kapalEl).val(initialKapal).trigger('change');
                updateVoyages(data.nomor_voyage || '');

                row.querySelector('.remove-pbm-row').addEventListener('click', () => {
                    row.remove();
                    calculatePBMRows();
                });
            }

            function formatCurrency(input) {
                let isNegative = input.value.trim().startsWith('-');
                let val = input.value.replace(/[^0-9]/g, '');
                if (val) {
                    let formatted = parseInt(val).toLocaleString('id-ID');
                    input.value = (isNegative ? '-' : '') + formatted;
                } else {
                    input.value = isNegative ? '-' : '';
                }
            }

            function calculatePBMRows() {
                let totalSum = 0;
                tbody.querySelectorAll('tr').forEach(row => {
                    const nominalInput = row.querySelector('input[name*="[nominal_bayar]"]');
                    const adminInput = row.querySelector('input[name*="[biaya_admin]"]');
                    const rowTotalInput = row.querySelector('.pbm-row-total');
                    
                    const isNominalNegative = nominalInput.value.trim().startsWith('-');
                    const nominalVal = nominalInput.value.replace(/[^0-9]/g, '');
                    const nominal = (parseInt(nominalVal) || 0) * (isNominalNegative ? -1 : 1);
                    
                    const isAdminNegative = adminInput.value.trim().startsWith('-');
                    const adminVal = adminInput.value.replace(/[^0-9]/g, '');
                    const admin = (parseInt(adminVal) || 0) * (isAdminNegative ? -1 : 1);
                    
                    const rowTotal = nominal + admin;
                    
                    let formattedRowTotal = Math.abs(rowTotal).toLocaleString('id-ID');
                    rowTotalInput.value = (rowTotal < 0 ? '-' : '') + formattedRowTotal;
                    totalSum += rowTotal;
                });
                
                const adjInput = document.getElementById('pbm_biaya_adjustment');
                let adjValue = 0;
                if (adjInput) {
                    const isAdjNegative = adjInput.value.trim().startsWith('-');
                    const adjValRaw = adjInput.value.replace(/[^0-9]/g, '');
                    adjValue = (parseInt(adjValRaw) || 0) * (isAdjNegative ? -1 : 1);
                }
                
                let grandTotalSum = totalSum + adjValue;
                
                let formattedTotalSum = Math.abs(grandTotalSum).toLocaleString('id-ID');
                if (totalSumDisplay) {
                    totalSumDisplay.textContent = (grandTotalSum < 0 ? '-Rp ' : 'Rp ') + formattedTotalSum;
                }
                
                // Sync with main total field
                const pbmWrapper = document.getElementById('biaya_pbm_wrapper');
                if (mainTotalInput && pbmWrapper && !pbmWrapper.classList.contains('hidden')) {
                    mainTotalInput.value = grandTotalSum !== 0 ? (grandTotalSum < 0 ? '-' : '') + Math.abs(grandTotalSum).toLocaleString('id-ID') : '';
                }
            }
            
            const pbmAdjInputEl = document.getElementById('pbm_biaya_adjustment');
            if (pbmAdjInputEl) {
                pbmAdjInputEl.addEventListener('input', () => {
                    formatCurrency(pbmAdjInputEl);
                    calculatePBMRows();
                });
            }

            // Expose for use in toggle logic
            window.calculatePBMRows = calculatePBMRows;

            if (addBtn) addBtn.addEventListener('click', () => addPBMLine());
            
            // Load existing data
            const existingDetails = @json(old('pbm_detail', $invoice->pbm_detail_array));
            console.log('Existing PBM details:', existingDetails);
            if (existingDetails && existingDetails.length > 0) {
                existingDetails.forEach(detail => addPBMLine(detail));
                calculatePBMRows();
            } else {
                // If it's a PBM invoice but no details yet (legacy from previous step), add one row with legacy data
                @if($invoice->klasifikasiBiayaUmum && str_contains(strtolower($invoice->klasifikasiBiayaUmum->nama ?? ''), 'pbm'))
                    addPBMLine({
                        nomor_voyage: @json($invoice->nomor_voyage),
                        referensi: '{{ $invoice->referensi }}',
                        penerima: '{{ $invoice->penerima }}',
                        nomor_bank: '{{ $invoice->nomor_bank }}',
                        nama_bank: '{{ $invoice->nama_bank }}',
                        nominal_bayar: '{{ (int)$invoice->nominal_bayar }}',
                        biaya_admin: '{{ (int)$invoice->biaya_admin }}',
                        grand_total: '{{ (int)$invoice->total }}'
                    });
                    calculatePBMRows();
                @endif
            }

            // Expose addPBMLine for use in toggle logic
            window.addPBMLine = addPBMLine;
        }
        
        setupPBMCalculations();
        
        generateInvoiceNumber();
    }

    // Start ensuring libraries and initialize
    ensureJQueryAndSelect2(function(err, jqInstance) {
        if (err) {
            console.error('jQuery or Select2 not loaded properly:', err);
            // If needed, we can show a user-visible message here
            return;
        }
        // Use provided jQuery instance and wait for DOM ready
        const $ = jqInstance || window.jQuery;
        $(document).ready(function() {
            initializeSelect2AndForm($);
        });
    });

    // Generate Invoice Number automatically
    function generateInvoiceNumber() {
        const invoiceInput = document.getElementById('nomor_invoice');
        if (invoiceInput && invoiceInput.value && invoiceInput.value !== 'Loading...' && invoiceInput.value !== '') return;
        const loader = document.getElementById('invoice_loader');
        
        // Fetch next invoice number from server
        fetch('{{ route("invoice-aktivitas-lain.get-next-number", [], false) }}', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success && data.invoice_number) {
                invoiceInput.value = data.invoice_number;
                if (loader) loader.style.display = 'none';
            } else {
                throw new Error('Invalid response format');
            }
        })
        .catch(error => {
            console.error('Error fetching invoice number:', error);
            // Fallback: generate client-side (without checking database)
            const now = new Date();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const year = String(now.getFullYear()).slice(-2);
            const runningNumber = '000001'; // Placeholder - should come from server
            
            invoiceInput.value = `IAL-${month}-${year}-${runningNumber}`;
            invoiceInput.placeholder = 'Nomor otomatis (offline mode)';
            if (loader) loader.style.display = 'none';
            
            // Show warning
            const warning = document.createElement('p');
            warning.className = 'mt-1 text-sm text-yellow-600';
            warning.textContent = 'Menggunakan nomor offline - pastikan koneksi server tersedia';
            invoiceInput.parentElement.appendChild(warning);
        });
    }
})();
</script>
@endsection

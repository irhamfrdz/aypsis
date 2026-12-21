@extends('layouts.app')

@section('content')
<!-- Ensure CSRF token is available -->
<meta name="csrf-token" content="{{ csrf_token() }}">

<div class="payment-create min-h-screen bg-slate-50 px-3 py-5 sm:px-6 lg:py-8">
    <div class="mx-auto max-w-6xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 bg-gradient-to-r from-indigo-700 to-indigo-600 px-5 py-6 text-white sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <div>
                <p class="mb-1 text-xs font-semibold uppercase tracking-widest text-indigo-200">Pembayaran aktivitas lain</p>
                <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Tambah Pembayaran</h1>
                <p class="mt-2 text-sm text-indigo-100">Isi transaksi, pilih akun, lalu periksa jumlah sebelum menyimpan.</p>
            </div>
            <a href="{{ route('pembayaran-aktivitas-lain.index') }}" class="inline-flex shrink-0 items-center justify-center rounded-lg border border-white/30 bg-white/10 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-white/20">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Kembali
            </a>
        </div>

        <form action="{{ route('pembayaran-aktivitas-lain.store') }}" method="POST" class="space-y-6 px-4 py-5 sm:p-7" id="pembayaran_form">
            @csrf
            
            <!-- Display Laravel validation errors -->
            @if ($errors->any())
                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-red-600 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                        </svg>
                        <div class="flex-1">
                            <h3 class="text-sm font-semibold text-red-800 mb-2">Terdapat Error pada Form</h3>
                            <ul class="text-sm text-red-700 space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>• {{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Display session flash messages -->
            @if(session('error'))
                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-red-600 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                        </svg>
                        <div class="flex-1">
                            <h3 class="text-sm font-semibold text-red-800 mb-2">Error</h3>
                            <p class="text-sm text-red-700">{{ session('error') }}</p>
                        </div>
                    </div>
                </div>
            @endif

            @if(session('success'))
                <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg">
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-green-600 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        <div class="flex-1">
                            <h3 class="text-sm font-semibold text-green-800 mb-2">Berhasil</h3>
                            <p class="text-sm text-green-700">{{ session('success') }}</p>
                        </div>
                    </div>
                </div>
            @endif
            
            <!-- Penjelasan jurnal dapat dibuka saat diperlukan -->
            <details class="rounded-xl border border-indigo-100 bg-indigo-50/70">
                <summary class="cursor-pointer px-5 py-3 text-sm font-semibold text-indigo-900">Cara kerja jurnal otomatis <span class="ml-1 font-normal text-indigo-700">(lihat penjelasan)</span></summary>
                <div class="border-t border-indigo-100 p-4">
                <div class="flex items-start">
                    <svg class="w-5 h-5 text-blue-600 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                    </svg>
                    <div class="flex-1">
                        <h3 class="text-sm font-semibold text-blue-800 mb-2">📊 Sistem Double Book Accounting</h3>
                        <div class="text-sm text-blue-700 space-y-1">
                            <p><strong>Otomatis Jurnal Akuntansi:</strong></p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                                <div class="bg-white p-3 rounded border border-blue-200">
                                    <p class="font-medium text-green-700">✅ Jika Bank/Kas KREDIT:</p>
                                    <p class="text-xs mt-1">• <strong>Dr.</strong> Akun yang dipilih (Biaya/Beban) <span class="text-green-600">+</span></p>
                                    <p class="text-xs">• <strong>Cr.</strong> Akun Bank yang dipilih <span class="text-red-600">-</span></p>
                                </div>
                                <div class="bg-white p-3 rounded border border-blue-200">
                                    <p class="font-medium text-blue-700">✅ Jika Bank/Kas DEBIT:</p>
                                    <p class="text-xs mt-1">• <strong>Dr.</strong> Akun Bank yang dipilih <span class="text-green-600">+</span></p>
                                    <p class="text-xs">• <strong>Cr.</strong> Akun yang dipilih (Biaya/Beban) <span class="text-red-600">-</span></p>
                                </div>
                            </div>
                            <p class="text-xs mt-3 font-medium">💡 <strong>Keuntungan:</strong> Tidak perlu input manual jurnal, otomatis seimbang (Debit = Kredit), akurat & konsisten</p>
                        </div>
                    </div>
                </div>
                </div>
            </details>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5 flex items-start gap-3 border-b border-slate-100 pb-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-sm font-bold text-indigo-700">01</span>
                    <div><h2 class="font-semibold text-slate-900">Informasi transaksi</h2><p class="mt-0.5 text-xs text-slate-500">Pilih jenis aktivitas untuk menampilkan input yang sesuai.</p></div>
                </div>
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <!-- Nomor -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Nomor</label>
                    <input type="text" value="{{ $nomor }}" readonly class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 text-sm">
                </div>

                <!-- Nomor Accurate -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Nomor Accurate</label>
                    <input type="text" name="nomor_accurate" value="{{ old('nomor_accurate') }}" placeholder="Masukkan nomor accurate" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('nomor_accurate') border-red-500 @enderror">
                    @error('nomor_accurate')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tanggal -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal <span class="text-red-500">*</span></label>
                    <input type="date" name="tanggal" value="{{ old('tanggal', date('Y-m-d')) }}" required class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('tanggal') border-red-500 @enderror">
                    @error('tanggal')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Jenis Aktivitas -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Jenis Aktivitas <span class="text-red-500">*</span></label>
                    <select name="jenis_aktivitas" id="jenis_aktivitas" required onchange="const importPanel=document.getElementById('akun_excel_import_wrap'); if(importPanel) importPanel.style.display=this.value==='Pembayaran Kendaraan'?'':'none';" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('jenis_aktivitas') border-red-500 @enderror">
                        <option value="">Pilih Jenis Aktivitas</option>
                        <option value="Pembayaran Kendaraan" {{ old('jenis_aktivitas') == 'Pembayaran Kendaraan' ? 'selected' : '' }}>Pembayaran Kendaraan</option>
                        <option value="Pembayaran Kapal" {{ old('jenis_aktivitas') == 'Pembayaran Kapal' ? 'selected' : '' }}>Pembayaran Kapal</option>
                        <option value="Pembayaran Pengantaran Palka" {{ old('jenis_aktivitas') == 'Pembayaran Pengantaran Palka' ? 'selected' : '' }}>Pembayaran Pengantaran Palka</option>
                        <option value="Pembayaran Adjustment Uang Jalan" {{ in_array(old('jenis_aktivitas'), ['Pembayaran Adjusment Uang Jalan', 'Pembayaran Adjustment Uang Jalan']) ? 'selected' : '' }}>Pembayaran Adjustment Uang Jalan</option>
                        <option value="Pembayaran Lain Lain" {{ old('jenis_aktivitas') == 'Pembayaran Lain Lain' ? 'selected' : '' }}>Pembayaran Lain Lain</option>
                    </select>
                    @error('jenis_aktivitas')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                @include('pembayaran-aktivitas-lain._barang-palka', ['payment' => null])

                <!-- Lokasi pembayaran -->
                <div id="lokasi_kendaraan_field">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Lokasi <span class="text-red-500">*</span></label>
                    <select name="lokasi" id="lokasi_kendaraan_select" required class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('lokasi') border-red-500 @enderror">
                        <option value="">Pilih Lokasi</option>
                        <option value="jakarta" {{ old('lokasi') === 'jakarta' ? 'selected' : '' }}>Jakarta</option>
                        <option value="batam" {{ old('lokasi') === 'batam' ? 'selected' : '' }}>Batam</option>
                    </select>
                    @error('lokasi')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- PPh untuk pembayaran kendaraan dan lain lain -->
                <div id="pph_kendaraan_field" class="{{ in_array(old('jenis_aktivitas'), ['Pembayaran Kendaraan', 'Pembayaran Lain Lain']) ? '' : 'hidden' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-2">PPh <span class="text-red-500">*</span></label>
                    <select name="pph_persen" id="pph_kendaraan_select" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('pph_persen') border-red-500 @enderror" {{ in_array(old('jenis_aktivitas'), ['Pembayaran Kendaraan', 'Pembayaran Lain Lain']) ? 'required' : '' }}>
                        <option value="">Pilih PPh</option>
                        <option value="0" {{ old('pph_persen') === '0' ? 'selected' : '' }}>Tidak menggunakan PPh</option>
                        <option value="2" {{ old('pph_persen') === '2' ? 'selected' : '' }}>2%</option>
                        <option value="2.5" {{ old('pph_persen') === '2.5' ? 'selected' : '' }}>2,5%</option>
                    </select>
                    @error('pph_persen')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Surat Jalan (Hidden by default) -->
                <div id="surat_jalan_field" class="hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Surat Jalan <span class="text-red-500">*</span></label>
                    <select name="no_surat_jalan" id="surat_jalan_select" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('no_surat_jalan') border-red-500 @enderror">
                        <option value="">Pilih Surat Jalan</option>
                        @foreach($suratJalans as $suratJalan)
                            <option value="{{ $suratJalan->no_surat_jalan }}" 
                                    data-uang-jalan="{{ $suratJalan->uang_jalan }}" 
                                    data-source="{{ $suratJalan->source }}"
                                    {{ old('no_surat_jalan') == $suratJalan->no_surat_jalan ? 'selected' : '' }}>
                                {{ $suratJalan->no_surat_jalan }} - {{ $suratJalan->tujuan_pengiriman }}
                                @if(isset($suratJalan->source))
                                    - [{{ $suratJalan->source == 'regular' ? 'Regular' : 'Bongkar' }}]
                                @endif
                            </option>
                        @endforeach
                    </select>
                    @error('no_surat_jalan')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Jenis Penyesuaian (Hidden by default) -->
                <div id="jenis_penyesuaian_field" class="{{ in_array(old('jenis_aktivitas'), ['Pembayaran Adjusment Uang Jalan', 'Pembayaran Adjustment Uang Jalan']) ? '' : 'hidden' }}" style="{{ in_array(old('jenis_aktivitas'), ['Pembayaran Adjusment Uang Jalan', 'Pembayaran Adjustment Uang Jalan']) ? '' : 'display:none' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Jenis Penyesuaian <span class="text-red-500">*</span></label>
                    <select name="jenis_penyesuaian" id="jenis_penyesuaian_select" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('jenis_penyesuaian') border-red-500 @enderror">
                        <option value="">Pilih Jenis Penyesuaian</option>
                        <option value="pengurangan" {{ old('jenis_penyesuaian') == 'pengurangan' ? 'selected' : '' }}>Pengurangan</option>
                        <option value="penambahan" {{ old('jenis_penyesuaian') == 'penambahan' ? 'selected' : '' }}>Penambahan</option>
                        <option value="pengembalian penuh" {{ old('jenis_penyesuaian') == 'pengembalian penuh' ? 'selected' : '' }}>Pengembalian Penuh</option>
                        <option value="pengembalian sebagian" {{ old('jenis_penyesuaian') == 'pengembalian sebagian' ? 'selected' : '' }}>Pengembalian Sebagian</option>
                    </select>
                    @error('jenis_penyesuaian')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tipe Penyesuaian (Hidden by default) -->
                <div id="tipe_penyesuaian_field" class="md:col-span-2 {{ in_array(old('jenis_aktivitas'), ['Pembayaran Adjusment Uang Jalan', 'Pembayaran Adjustment Uang Jalan']) ? '' : 'hidden' }}" style="{{ in_array(old('jenis_aktivitas'), ['Pembayaran Adjusment Uang Jalan', 'Pembayaran Adjustment Uang Jalan']) ? '' : 'display:none' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tipe Penyesuaian <span class="text-red-500">*</span></label>

                    <!-- Container untuk input dinamis -->
                    <div id="tipe_penyesuaian_container" class="space-y-3">
                        <!-- Template untuk input baru akan ditambahkan di sini -->
                    </div>

                    <!-- Tombol tambah -->
                    <button type="button" id="add_tipe_penyesuaian_btn" class="mt-3 inline-flex items-center px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-md transition duration-150 ease-in-out">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                        </svg>
                        Tambah Tipe Penyesuaian
                    </button>

                    @error('tipe_penyesuaian_detail')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                    @error('tipe_penyesuaian_detail.*.tipe')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                    @error('tipe_penyesuaian_detail.*.nominal')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Sub Jenis Kendaraan (Hidden by default) -->
                <div id="sub_jenis_kendaraan" class="hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Sub Jenis Kendaraan <span class="text-red-500">*</span></label>
                    <select name="sub_jenis_kendaraan" id="sub_jenis_kendaraan_select" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('sub_jenis_kendaraan') border-red-500 @enderror">
                        <option value="">Pilih Sub Jenis</option>
                        <option value="STNK" {{ old('sub_jenis_kendaraan') == 'STNK' ? 'selected' : '' }}>STNK</option>
                        <option value="KIR" {{ old('sub_jenis_kendaraan') == 'KIR' ? 'selected' : '' }}>KIR</option>
                        <option value="Plat" {{ old('sub_jenis_kendaraan') == 'Plat' ? 'selected' : '' }}>Plat</option>
                        <option value="Lain Lain" {{ old('sub_jenis_kendaraan') == 'Lain Lain' ? 'selected' : '' }}>Lain Lain</option>
                    </select>
                    @error('sub_jenis_kendaraan')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Nomor Polisi (Hidden by default) -->
                <div id="nomor_polisi_field" class="hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Nomor Polisi <span class="text-red-500">*</span></label>
                    <select name="nomor_polisi" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('nomor_polisi') border-red-500 @enderror">
                        <option value="">Pilih Nomor Polisi</option>
                        @foreach($mobils as $mobil)
                            @php
                                $val = $mobil->nomor_polisi ?: $mobil->no_kir;
                                $label = ($mobil->nomor_polisi ?: $mobil->no_kir ?: 'Tanpa Plat/KIR') . ' - ' . $mobil->merek . ' ' . $mobil->jenis;
                                if ($mobil->nomor_polisi && $mobil->no_kir) {
                                    $label .= ' (KIR: ' . $mobil->no_kir . ')';
                                }
                            @endphp
                            <option value="{{ $val }}" {{ old('nomor_polisi') == $val ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('nomor_polisi')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div id="nomor_polisi_list_field" class="hidden md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Kendaraan <span class="text-red-500">*</span></label>
                    <select name="nomor_polisi_list[]" id="nomor_polisi_list_select" multiple class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('nomor_polisi_list') border-red-500 @enderror">
                        @foreach($mobils as $mobil)
                            @php
                                $val = $mobil->nomor_polisi ?: $mobil->no_kir;
                                $label = ($val ?: 'Tanpa Plat/KIR') . ' - ' . $mobil->merek . ' ' . $mobil->jenis;
                            @endphp
                            @if($val)
                                <option value="{{ $val }}" {{ in_array($val, (array) old('nomor_polisi_list', [])) ? 'selected' : '' }}>{{ $label }}</option>
                            @endif
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Pilih satu atau lebih kendaraan.</p>
                    @error('nomor_polisi_list')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    @error('nomor_polisi_list.*')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div id="kendaraan_kir_details_field" class="hidden md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Biaya per Kendaraan <span class="text-red-500">*</span></label>
                    <div id="kendaraan_kir_details_container" class="space-y-2"></div>
                    <p class="text-xs text-gray-500 mt-1">Jumlah pembayaran dihitung otomatis dari seluruh nominal kendaraan.</p>
                    @error('kendaraan_details')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    @error('kendaraan_details.*.nomor_polisi')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    @error('kendaraan_details.*.nominal')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    @error('kendaraan_details.*.memo')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <!-- Nomor Voyage (Hidden by default) -->
                <div id="nomor_voyage_field" class="hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Nomor Voyage <span class="text-red-500">*</span></label>
                    <select name="nomor_voyage" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('nomor_voyage') border-red-500 @enderror">
                        <option value="">Pilih Nomor Voyage</option>
                        @foreach($voyages as $voyage)
                            <option value="{{ $voyage->voyage }}" {{ old('nomor_voyage') == $voyage->voyage ? 'selected' : '' }}>
                                {{ $voyage->voyage }} - {{ $voyage->nama_kapal }} ({{ $voyage->source }})
                            </option>
                        @endforeach
                    </select>
                    @error('nomor_voyage')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5 flex items-start gap-3 border-b border-slate-100 pb-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-sm font-bold text-indigo-700">02</span>
                    <div><h2 id="payment_section_two_title" class="font-semibold text-slate-900">Nilai pembayaran & pajak</h2><p id="payment_section_two_hint" class="mt-0.5 text-xs text-slate-500">Masukkan jumlah dan periksa nominal PPh bila berlaku.</p></div>
                </div>
                @include('pembayaran-aktivitas-lain._palka-driver-ship', ['payment' => null])
                <div id="payment_amount_fields" class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <!-- Jumlah -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Jumlah (Rp) <span class="text-red-500">*</span></label>
                    <input type="text" id="jumlah_input_display" value="{{ old('jumlah') ? number_format(old('jumlah'), 0, ',', '.') : '' }}" required placeholder="0" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm text-right @error('jumlah') border-red-500 @enderror">
                    <input type="hidden" name="jumlah" id="jumlah_input_value" value="{{ old('jumlah') }}">
                    @error('jumlah')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div id="pph_summary_field" class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm md:col-span-2 {{ in_array(old('jenis_aktivitas'), ['Pembayaran Kendaraan', 'Pembayaran Lain Lain']) ? '' : 'hidden' }}">
                    <label for="pph_nominal_input" class="block text-gray-700 mb-2">Nominal PPh (Rp)</label>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <input type="number" name="pph_nominal" id="pph_nominal_input" min="0" step="1" value="{{ old('pph_nominal') }}" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm text-right @error('pph_nominal') border-red-500 @enderror">
                        <button type="button" id="pph_auto_button" class="min-h-11 whitespace-nowrap rounded-lg border border-blue-300 bg-white px-4 py-2 font-medium text-blue-700 transition hover:bg-blue-100">Hitung otomatis</button>
                    </div>
                    <input type="hidden" name="pph_manual" id="pph_manual_input" value="{{ old('pph_manual', '0') }}">
                    <p class="text-xs text-gray-600 mt-1">Untuk PPh 2,5%, nominal otomatis dihitung hanya dari rincian akun dengan memo berisi kata "jasa". Nominal dapat diubah manual.</p>
                    @error('pph_nominal')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                    <p id="pph_nominal_error" class="hidden text-red-500 text-xs mt-1">Nominal PPh harus berupa angka bulat antara 0 dan Jumlah.</p>
                    <div id="akun_pph_field" class="mt-3 {{ in_array(old('jenis_aktivitas'), ['Pembayaran Kendaraan', 'Pembayaran Lain Lain']) && (float) old('pph_persen', 0) > 0 ? '' : 'hidden' }}">
                        <label for="akun_pph_select" class="block text-gray-700 mb-2">Pilih Akun PPh <span class="text-red-500">*</span></label>
                        <select name="akun_pph_id" id="akun_pph_select" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('akun_pph_id') border-red-500 @enderror">
                            <option value="">Pilih Akun COA</option>
                            @foreach($akunPph as $akun)
                                <option value="{{ $akun->id }}" @selected((string) old('akun_pph_id') === (string) $akun->id)>{{ $akun->nomor_akun ? $akun->nomor_akun.' - ' : '' }}{{ $akun->nama_akun }}</option>
                            @endforeach
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Nominal PPh dicatat pada akun yang dipilih.</p>
                        @error('akun_pph_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div id="pph_account_amount_row" class="mt-2 flex justify-between text-blue-900 hidden"><span>Akun PPh</span><span id="pph_account_amount">Rp 0</span></div>
                    <div class="mt-2 flex justify-between border-t border-blue-200 pt-2 font-semibold text-blue-900"><span>Grand Total</span><span id="grand_total_display">-</span></div>
                </div>

                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5 flex items-start gap-3 border-b border-slate-100 pb-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-sm font-bold text-indigo-700">03</span>
                    <div><h2 class="font-semibold text-slate-900">Akun & jurnal</h2><p class="mt-0.5 text-xs text-slate-500">Pilih akun biaya, Bank/Kas, dan arah transaksi.</p></div>
                </div>
                <div id="palka_amount_target" class="hidden mb-5"></div>
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <!-- Akun Biaya -->
                <div id="akun_coa_field" class="{{ old('jenis_aktivitas') === 'Pembayaran Kendaraan' && old('lokasi') === 'batam' ? 'hidden' : '' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Pilih Akun Biaya <span class="text-red-500">*</span></label>
                    <select name="akun_coa_id" id="akun_coa_select" {{ old('jenis_aktivitas') === 'Pembayaran Kendaraan' && old('lokasi') === 'batam' ? '' : 'required' }} class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('akun_coa_id') border-red-500 @enderror">
                        <option value="">Pilih Akun COA</option>
                        @foreach($akunBiaya as $akun)
                            <option value="{{ $akun->id }}" data-nama="{{ $akun->nama_akun }}" data-kode="{{ $akun->kode_nomor }}" {{ old('akun_coa_id') == $akun->id ? 'selected' : '' }}>
                                {{ $akun->nomor_akun }}@if($akun->kode_nomor && $akun->kode_nomor !== $akun->nomor_akun) ({{ $akun->kode_nomor }})@endif - {{ $akun->nama_akun }}
                            </option>
                        @endforeach
                    </select>
                    @error('akun_coa_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Rincian biaya per akun -->
                <div id="debit_kredit_per_akun_field" class="md:col-span-2">
                    <input type="hidden" name="gunakan_debit_kredit_per_akun" value="0">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700">
                        <input type="checkbox" id="gunakan_debit_kredit_per_akun" name="gunakan_debit_kredit_per_akun" value="1" @checked(old('gunakan_debit_kredit_per_akun')) @disabled(old('jenis_aktivitas') !== 'Pembayaran Lain Lain') class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-50">
                        Gunakan debit/kredit per akun
                    </label>
                    <p class="mt-1 text-xs text-gray-500">Tersedia untuk Pembayaran Lain Lain. Tentukan debit atau kredit pada setiap akun; arah dan jumlah Bank/Kas dihitung dari selisihnya.</p>
                </div>
                @include('pembayaran-aktivitas-lain._akun-details', ['bankDirectionMode' => true, 'allowPerAccountMode' => true])

                <!-- Akun Bank -->
                <div id="akun_bank_field" class="{{ old('jenis_aktivitas') === 'Pembayaran Kendaraan' && old('lokasi') === 'batam' ? 'hidden' : '' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Pilih Bank/Kas <span class="text-red-500">*</span></label>
                    <select name="akun_bank_id" id="akun_bank_select" {{ old('jenis_aktivitas') === 'Pembayaran Kendaraan' && old('lokasi') === 'batam' ? '' : 'required' }} class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('akun_bank_id') border-red-500 @enderror">
                        <option value="">Pilih Bank/Kas</option>
                        @foreach($akunBank as $akun)
                            <option value="{{ $akun->id }}" data-nama="{{ $akun->nama_akun }}" data-kode="{{ $akun->kode_nomor }}" {{ old('akun_bank_id') == $akun->id ? 'selected' : '' }}>
                                {{ $akun->nomor_akun }}@if($akun->kode_nomor && $akun->kode_nomor !== $akun->nomor_akun) ({{ $akun->kode_nomor }})@endif - {{ $akun->nama_akun }}
                            </option>
                        @endforeach
                    </select>
                    @error('akun_bank_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Arah jurnal pada Bank/Kas -->
                <div id="debit_kredit_field" class="{{ old('jenis_aktivitas') === 'Pembayaran Kendaraan' && old('lokasi') === 'batam' ? 'hidden' : '' }}">
                    <label for="debit_kredit" class="block text-sm font-medium text-gray-700 mb-2">Debit/Kredit Bank/Kas <span class="text-red-500">*</span></label>
                    <select name="debit_kredit" id="debit_kredit" {{ old('jenis_aktivitas') === 'Pembayaran Kendaraan' && old('lokasi') === 'batam' ? '' : 'required' }} class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('debit_kredit') border-red-500 @enderror">
                        <option value="">Pilih Debit/Kredit Bank/Kas</option>
                        <option value="debit" {{ old('debit_kredit') == 'debit' ? 'selected' : '' }}>DEBIT (Bank bertambah)</option>
                        <option value="kredit" {{ old('debit_kredit') == 'kredit' ? 'selected' : '' }}>KREDIT (Bank berkurang)</option>
                    </select>
                    @error('debit_kredit')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    <div id="journal_preview" class="mt-2 p-2 bg-gray-50 border border-gray-200 rounded text-xs hidden">
                        <p class="font-medium text-gray-700 mb-1">Preview Jurnal Akuntansi:</p>
                        <div id="journal_content" class="text-gray-600"></div>
                    </div>
                </div>

                </div>
            </section>

            <section id="payment_recipient_section" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5 flex items-start gap-3 border-b border-slate-100 pb-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-sm font-bold text-indigo-700">04</span>
                    <div><h2 class="font-semibold text-slate-900">Penerima & catatan</h2><p class="mt-0.5 text-xs text-slate-500">Pilih karyawan atau ketik nama penerima, lalu isi keterangan.</p></div>
                </div>
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <!-- Penerima -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Penerima <span class="text-red-500">*</span></label>
                    <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
                        <select id="penerima_dropdown" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                            <option value="">Pilih dari Karyawan</option>
                            @foreach($karyawans as $karyawan)
                                <option value="{{ $karyawan->nama_lengkap }}">{{ $karyawan->nama_lengkap }} - {{ $karyawan->pekerjaan }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="penerima" id="penerima_input" value="{{ old('penerima') }}" placeholder="Atau ketik nama penerima..." required class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('penerima') border-red-500 @enderror">
                    </div>
                    @error('penerima')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Keterangan -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Keterangan <span class="text-red-500">*</span></label>
                    <textarea name="keterangan" rows="4" placeholder="Keterangan tambahan..." required class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm @error('keterangan') border-red-500 @enderror">{{ old('keterangan') }}</textarea>
                    @error('keterangan')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                </div>
            </section>

            <!-- Action Buttons -->
            <div class="sticky bottom-0 z-20 -mx-4 flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 bg-white/95 px-4 py-4 shadow-[0_-8px_24px_rgba(15,23,42,0.06)] backdrop-blur sm:-mx-7 sm:px-7">
                <!-- Debug button untuk test error (hanya untuk development) -->
                @if(config('app.debug'))
                    <button type="button" onclick="showErrorMessage('Test error message untuk memastikan error handling berfungsi dengan baik.')" class="px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white font-medium text-sm rounded-md transition">
                        Test Error
                    </button>
                @endif
                
                <a href="{{ route('pembayaran-aktivitas-lain.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2" id="submit_btn">
                    <svg class="w-4 h-4 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Error/Success notification area -->
<div id="notification-area" class="fixed top-4 right-4 z-50"></div>

<!-- Modal for Vehicle Master Data -->
<div id="vehicleMasterModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 hidden">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-medium text-gray-900">Edit Data Master Kendaraan</h3>
                <button id="closeModal" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <form id="vehicleMasterForm">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Nomor Polisi</label>
                        <input type="text" id="modal_nomor_polisi" readonly class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Merek</label>
                        <input type="text" id="modal_merek" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Jenis</label>
                        <input type="text" id="modal_jenis" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Tahun</label>
                        <input type="number" id="modal_tahun" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Warna</label>
                        <input type="text" id="modal_warna" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select id="modal_status" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                            <option value="aktif">Aktif</option>
                            <option value="tidak_aktif">Tidak Aktif</option>
                            <option value="maintenance">Maintenance</option>
                        </select>
                    </div>
                </div>
                
                <div class="mt-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Keterangan</label>
                    <textarea id="modal_keterangan" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm" placeholder="Keterangan tambahan..."></textarea>
                </div>
            </form>
            
            <div class="flex justify-end gap-3 mt-6">
                <button id="cancelModalBtn" class="px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white font-medium text-sm rounded-md transition">
                    Batal
                </button>
                <button id="saveVehicleBtn" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium text-sm rounded-md transition">
                    <svg class="w-4 h-4 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    Simpan Perubahan
                </button>
            </div>
        </div>
    </div>
</div>

@push('styles')
<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.payment-create #pembayaran_form input:not([type="hidden"]):not([type="checkbox"]),
.payment-create #pembayaran_form select,
.payment-create #pembayaran_form textarea {
    min-height: 44px;
    border-radius: 8px;
}
.payment-create #pembayaran_form textarea {
    min-height: 112px;
}
.payment-create #pembayaran_form input:not([type="hidden"]):not([type="checkbox"]):focus,
.payment-create #pembayaran_form select:focus,
.payment-create #pembayaran_form textarea:focus {
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.14);
    outline: none;
}
.payment-create #pembayaran_form input[readonly] {
    color: #475569;
}
.select2-container {
    width: 100% !important;
}
.select2-container .select2-selection--single {
    height: 44px !important;
    padding: 9px 12px !important;
    border: 1px solid #d1d5db !important;
    border-radius: 8px !important;
    font-size: 14px !important;
}
.select2-container .select2-selection--single .select2-selection__rendered {
    line-height: 24px !important;
}
.select2-container .select2-selection--single .select2-selection__arrow {
    height: 42px !important;
    right: 6px !important;
}
.select2-container .select2-selection--multiple {
    min-height: 44px !important;
    border: 1px solid #d1d5db !important;
    border-radius: 8px !important;
}
.select2-dropdown {
    border-radius: 8px !important;
}
.select2-container--open .select2-selection--single {
    border-color: #6366f1 !important;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.14) !important;
}
.select2-container--focus .select2-selection--multiple {
    border-color: #6366f1 !important;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.14) !important;
}
.select2-results__option--highlighted {
    background-color: #4f46e5 !important;
}
</style>
@endpush

@push('scripts')
<script>
// Ensure jQuery is available globally first
window.jQuery = window.$ = window.$ || function() {
    console.error('jQuery is not loaded');
    return null;
};

// Load scripts in sequence
function loadScripts() {
    // Load jQuery if not already available
    if (typeof window.jQuery === 'undefined' || typeof window.jQuery.fn === 'undefined') {
        const jqueryScript = document.createElement('script');
        jqueryScript.src = 'https://code.jquery.com/jquery-3.6.0.min.js';
        jqueryScript.onload = function() {
            console.log('jQuery loaded');
            loadSelect2();
        };
        jqueryScript.onerror = function() {
            console.error('Failed to load jQuery');
        };
        document.head.appendChild(jqueryScript);
    } else {
        loadSelect2();
    }
}

function loadSelect2() {
    // Load Select2
    const select2Script = document.createElement('script');
    select2Script.src = 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js';
    select2Script.onload = function() {
        console.log('Select2 loaded');
        // Wait a bit for everything to initialize
        setTimeout(initializeSelect2, 100);
    };
    select2Script.onerror = function() {
        console.error('Failed to load Select2');
    };
    document.head.appendChild(select2Script);
}

function initializeSelect2() {
    if (typeof $ === 'undefined' || typeof $.fn.select2 === 'undefined') {
        console.error('Select2 or jQuery not available');
        return;
    }

    console.log('Initializing Select2...');
    
    // Initialize Select2 for all dropdowns
    $('#jenis_aktivitas').select2({
        placeholder: "Pilih Jenis Aktivitas",
        allowClear: true,
        width: '100%'
    });

    $('#sub_jenis_kendaraan_select').select2({
        placeholder: "Pilih Sub Jenis",
        allowClear: true,
        width: '100%'
    });

    $('select[name="nomor_polisi"]').select2({
        placeholder: "Pilih Nomor Polisi",
        allowClear: true,
        width: '100%'
    });

    $('select[name="nomor_voyage"]').select2({
        placeholder: "Pilih Nomor Voyage",
        allowClear: true,
        width: '100%'
    });

    $('#akun_coa_select').select2({
        placeholder: "Pilih Akun Biaya",
        allowClear: true,
        width: '100%'
    });
    window.initializeAkunDetailSelects?.();
    window.initializePalkaSearchSelects?.();

    $('#akun_bank_select').select2({
        placeholder: "Pilih Bank/Kas",
        allowClear: true,
        width: '100%'
    });

    $('#akun_pph_select').select2({
        placeholder: "Pilih Akun PPh",
        allowClear: true,
        width: '100%'
    });

    $('#penerima_dropdown').select2({
        placeholder: "Pilih dari Karyawan",
        allowClear: true,
        width: '100%'
    });

    $('#debit_kredit').select2({
        placeholder: "Pilih Jenis Transaksi",
        allowClear: true,
        width: '100%'
    });

    $('#surat_jalan_select').select2({
        placeholder: "Pilih Surat Jalan",
        allowClear: true,
        width: '100%'
    });

    $('#jenis_penyesuaian_select').select2({
        placeholder: "Pilih Jenis Penyesuaian",
        allowClear: true,
        width: '100%'
    });

    // Initialize main functionality after Select2 is ready
    initializeMainFunctionality();
}

    // Initialize main functionality
    function initializeMainFunctionality() {
        const jenisAktivitas = document.getElementById('jenis_aktivitas');
        const subJenisKendaraan = document.getElementById('sub_jenis_kendaraan');
        
        // Add form submit handler to ensure jumlah matches display
        // Add form submit handler to ensure jumlah matches display
        const paymentForm = document.querySelector('form');
        if (paymentForm) {
            paymentForm.addEventListener('submit', function() {
                const displayInput = document.getElementById('jumlah_input_display');
                const valueInput = document.getElementById('jumlah_input_value');
                
                if (displayInput && valueInput) {
                    // Strip non-numeric chars (dots) from display value to set hidden value
                    valueInput.value = displayInput.value.replace(/[^\d]/g, '');
                }
            });
        }

    const subJenisSelect = document.getElementById('sub_jenis_kendaraan_select');
    const nomorPolisiField = document.getElementById('nomor_polisi_field');
    const nomorPolisiSelect = nomorPolisiField.querySelector('select');
    const nomorPolisiListField = document.getElementById('nomor_polisi_list_field');
    const nomorPolisiListSelect = document.getElementById('nomor_polisi_list_select');
    const kendaraanKirDetailsField = document.getElementById('kendaraan_kir_details_field');
    const kendaraanKirDetailsContainer = document.getElementById('kendaraan_kir_details_container');
    const initialKirDetails = new Map(@json(old('kendaraan_details', [])).map(item => [item.nomor_polisi, { nominal: item.nominal, memo: item.memo || '' }]));
    const nomorVoyageField = document.getElementById('nomor_voyage_field');
    const nomorVoyageSelect = nomorVoyageField.querySelector('select');
    
    // Initialize jumlah input formatting
    initializeJumlahInput();

    const jumlahDisplay = document.getElementById('jumlah_input_display');
    const pphSummary = document.getElementById('pph_summary_field');
    const pphSelect = document.getElementById('pph_kendaraan_select');
    const pphInput = document.getElementById('pph_nominal_input');
    const pphManualInput = document.getElementById('pph_manual_input');
    const pphAutoButton = document.getElementById('pph_auto_button');
    const pphError = document.getElementById('pph_nominal_error');
    const akunPphField = document.getElementById('akun_pph_field');
    const akunPphSelect = document.getElementById('akun_pph_select');
    function updatePphSummary(recalculate = false) {
        const isVehicle = ['Pembayaran Kendaraan', 'Pembayaran Lain Lain'].includes(jenisAktivitas.value);
        pphSummary.classList.toggle('hidden', !isVehicle);
        const hasRate = isVehicle && pphSelect.value !== '';
        const canEdit = hasRate && Number(pphSelect.value) > 0;
        akunPphField.classList.toggle('hidden', !canEdit);
        akunPphSelect.disabled = !canEdit;
        akunPphSelect.required = canEdit;
        document.getElementById('pph_account_amount_row').classList.toggle('hidden', !canEdit);
        pphInput.disabled = !canEdit;
        pphInput.required = canEdit;
        pphAutoButton.disabled = !canEdit;
        pphInput.setCustomValidity('');
        pphError.classList.add('hidden');
        if (!isVehicle || pphSelect.value === '') {
            pphInput.value = '';
            pphManualInput.value = '0';
            document.getElementById('grand_total_display').textContent = '-';
            return;
        }

        const jumlah = Number(jumlahDisplay.value.replace(/[^\d]/g, '')) || 0;
        const taxableAmount = Number(pphSelect.value) === 2.5
            ? Array.from(document.querySelectorAll('#akun_details_rows .akun-detail-row'))
                .reduce((sum, row) => /\bjasa\b/i.test(row.querySelector('.akun-detail-memo')?.value || '')
                    ? sum + (Number(row.querySelector('.akun-detail-nominal')?.value) || 0) : sum, 0)
            : jumlah;
        pphInput.max = String(jumlah);
        if (recalculate || !canEdit || pphManualInput.value !== '1') {
            pphInput.value = Math.round(taxableAmount * Number(pphSelect.value) / 100);
            pphManualInput.value = '0';
        }
        if (pphInput.value === '') {
            document.getElementById('pph_account_amount').textContent = 'Rp 0';
            document.getElementById('grand_total_display').textContent = '-';
            return;
        }
        const pphNominal = Number(pphInput.value);
        if (!Number.isInteger(pphNominal) || pphNominal < 0 || pphNominal > jumlah) {
            document.getElementById('pph_account_amount').textContent = 'Rp 0';
            pphInput.setCustomValidity('Nominal PPh harus berupa angka bulat antara 0 dan Jumlah.');
            pphError.classList.remove('hidden');
            document.getElementById('grand_total_display').textContent = '-';
            return;
        }
        document.getElementById('pph_account_amount').textContent = 'Rp ' + pphNominal.toLocaleString('id-ID');
        document.getElementById('grand_total_display').textContent = 'Rp ' + (jumlah - pphNominal).toLocaleString('id-ID');
    }
    jumlahDisplay.addEventListener('input', () => updatePphSummary());
    $(pphSelect).on('change', () => updatePphSummary(true));
    $(jenisAktivitas).on('change', () => updatePphSummary(true));
    pphInput.addEventListener('input', () => {
        pphManualInput.value = '1';
        updatePphSummary();
    });
    pphAutoButton.addEventListener('click', () => updatePphSummary(true));
    updatePphSummary(pphManualInput.value !== '1');

    function initializeJumlahInput() {
        const displayInput = document.getElementById('jumlah_input_display');
        const valueInput = document.getElementById('jumlah_input_value');
        
        if (!displayInput || !valueInput) return;

        // Function to format number with thousands separator
        function formatNumber(num) {
            return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        }

        // Function to strip non-numeric characters
        function cleanNumber(str) {
            return str.replace(/[^\d]/g, '');
        }

        displayInput.addEventListener('input', function(e) {
            // Get current cursor position to restore later mechanism (complex, simplified here)
            let value = cleanNumber(this.value);
            
            // Update hidden value
            valueInput.value = value;
            
            // Format display
            if (value) {
                this.value = formatNumber(value);
            } else {
                this.value = '';
            }
            
            // Trigger auto journal calculation if function exists
            if (typeof calculateJournalPreview === 'function') {
                const debitKreditSelect = document.getElementById('debit_kredit');
                if (debitKreditSelect && debitKreditSelect.value) {
                    calculateJournalPreview(debitKreditSelect.value);
                }
            }
        });
        
        // Also listen for change to ensure sync
        displayInput.addEventListener('change', function() {
            let value = cleanNumber(this.value);
            valueInput.value = value;
        });
    }

    function toggleSubJenisKendaraan() {
        const jenisVal = (jenisAktivitas.value || '').trim();
        const lokasiField = document.getElementById('lokasi_kendaraan_field');
        const lokasiSelect = document.getElementById('lokasi_kendaraan_select');
        const pphField = document.getElementById('pph_kendaraan_field');
        const pphSelect = document.getElementById('pph_kendaraan_select');
        console.debug('toggleSubJenisKendaraan called, jenisVal=', jenisVal);
        if (jenisVal === 'Pembayaran Kendaraan') {
            lokasiField.classList.remove('hidden');
            lokasiSelect.required = true;
            pphField.classList.remove('hidden');
            pphSelect.required = true;
            subJenisKendaraan.classList.remove('hidden');
            subJenisSelect.setAttribute('required', 'required');
            // Reinitialize Select2 after showing
            setTimeout(() => {
                $('#sub_jenis_kendaraan_select').select2({
                    placeholder: "Pilih Sub Jenis",
                    allowClear: true,
                    width: '100%'
                });
            }, 100);
        } else {
            const usesPph = jenisVal === 'Pembayaran Lain Lain';
            pphField.classList.toggle('hidden', !usesPph);
            pphSelect.required = usesPph;
            if (!usesPph) pphSelect.value = '';
            subJenisKendaraan.classList.add('hidden');
            subJenisSelect.removeAttribute('required');
            $('#sub_jenis_kendaraan_select').val('').trigger('change');
            nomorPolisiField.classList.add('hidden');
            nomorPolisiSelect.removeAttribute('required');
            $('select[name="nomor_polisi"]').val('').trigger('change');
        }
        
        if (jenisVal === 'Pembayaran Kapal') {
            nomorVoyageField.classList.remove('hidden');
            nomorVoyageSelect.setAttribute('required', 'required');
            // Reinitialize Select2 after showing
            setTimeout(() => {
                $('select[name="nomor_voyage"]').select2({
                    placeholder: "Pilih Nomor Voyage",
                    allowClear: true,
                    width: '100%'
                });
            }, 100);
            // Hide any adjustment fields if previously visible (Kapal doesn't use penyesuaian)
            var jenisPenyesuaianFieldEl = document.getElementById('jenis_penyesuaian_field');
            var jenisPenyesuaianSelectEl = document.getElementById('jenis_penyesuaian_select');
            var tipePenyesuaianFieldEl = document.getElementById('tipe_penyesuaian_field');
            if (jenisPenyesuaianFieldEl) jenisPenyesuaianFieldEl.classList.add('hidden');
            if (jenisPenyesuaianSelectEl) { jenisPenyesuaianSelectEl.removeAttribute('required'); $(jenisPenyesuaianSelectEl).val('').trigger('change'); }
            if (tipePenyesuaianFieldEl) tipePenyesuaianFieldEl.classList.add('hidden');
            // Clear dynamic tipe penyesuaian inputs, if any
            clearTipePenyesuaianInputs();
            // Ensure jumlah is editable and visual indicators are removed
            const jumlahInputForKapal = document.querySelector('input[name="jumlah"]');
            if (jumlahInputForKapal) {
                jumlahInputForKapal.readOnly = false;
                jumlahInputForKapal.classList.remove('bg-gray-100', 'cursor-not-allowed');
                const indicator = jumlahInputForKapal.parentNode.querySelector('.auto-calc-indicator');
                if (indicator) indicator.remove();
            }
        } else {
            nomorVoyageField.classList.add('hidden');
            nomorVoyageSelect.removeAttribute('required');
            $('select[name="nomor_voyage"]').val('').trigger('change');
        }
        
        const suratJalanField = document.getElementById('surat_jalan_field');
        const suratJalanSelect = document.getElementById('surat_jalan_select');
        
        if (jenisVal === 'Pembayaran Adjusment Uang Jalan' || jenisVal === 'Pembayaran Adjustment Uang Jalan') {
            suratJalanField.classList.remove('hidden');
            suratJalanSelect.setAttribute('required', 'required');
        } else {
            suratJalanField.classList.add('hidden');
            suratJalanSelect.removeAttribute('required');
            $('#surat_jalan_select').val('').trigger('change');
        }
        
        const jenisPenyesuaianField = document.getElementById('jenis_penyesuaian_field');
        const jenisPenyesuaianSelect = document.getElementById('jenis_penyesuaian_select');
        
        const tipePenyesuaianField = document.getElementById('tipe_penyesuaian_field');
        const tipePenyesuaianSelect = document.getElementById('tipe_penyesuaian_select');
        
        if (jenisVal === 'Pembayaran Adjusment Uang Jalan' || jenisVal === 'Pembayaran Adjustment Uang Jalan') {
            jenisPenyesuaianField.classList.remove('hidden');
            jenisPenyesuaianField.style.display = '';
            jenisPenyesuaianSelect.setAttribute('required', 'required');

            // Toggle tipe penyesuaian based on jenis penyesuaian
            toggleTipePenyesuaian();
        } else {
            jenisPenyesuaianField.classList.add('hidden');
            jenisPenyesuaianField.style.display = 'none';
            jenisPenyesuaianSelect.removeAttribute('required');
            $('#jenis_penyesuaian_select').val('').trigger('change');
            jenisPenyesuaianField.style.display = 'none';
            if (tipePenyesuaianField) tipePenyesuaianField.style.display = 'none';

            // Clear all dynamic inputs
            clearTipePenyesuaianInputs();
        }
        
        // Update jumlah field state (read-only for adjustment payments)
        calculateTotalJumlah();
    }

    function calculateKirTotal() {
        if (jenisAktivitas.value !== 'Pembayaran Kendaraan' || !['KIR', 'Lain Lain'].includes(subJenisSelect.value)) return;

        const total = Array.from(kendaraanKirDetailsContainer.querySelectorAll('.kir-nominal'))
            .reduce((sum, input) => sum + (Number(input.value) || 0), 0);
        jumlahDisplay.value = total ? total.toLocaleString('id-ID') : '';
        document.getElementById('jumlah_input_value').value = total || '';
        jumlahDisplay.readOnly = true;
        jumlahDisplay.classList.add('bg-gray-100', 'cursor-not-allowed');
        jumlahDisplay.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function renderKirDetails() {
        const isKir = jenisAktivitas.value === 'Pembayaran Kendaraan' && ['KIR', 'Lain Lain'].includes(subJenisSelect.value);
        kendaraanKirDetailsField.classList.toggle('hidden', !isKir);
        if (!isKir) {
            kendaraanKirDetailsContainer.innerHTML = '';
            jumlahDisplay.readOnly = false;
            jumlahDisplay.classList.remove('bg-gray-100', 'cursor-not-allowed');
            return;
        }

        kendaraanKirDetailsContainer.querySelectorAll('.kir-nominal').forEach(input => {
            const memo = input.closest('.vehicle-detail-row').querySelector('.kir-memo').value;
            initialKirDetails.set(input.dataset.nomorPolisi, { nominal: input.value, memo });
        });
        kendaraanKirDetailsContainer.innerHTML = '';

        Array.from(nomorPolisiListSelect.selectedOptions).forEach((option, index) => {
            const row = document.createElement('div');
            row.className = 'vehicle-detail-row grid grid-cols-1 md:grid-cols-2 gap-2 items-center rounded-md border border-gray-200 bg-gray-50 p-3';

            const vehicle = document.createElement('div');
            vehicle.className = 'text-sm font-medium text-gray-700';
            vehicle.textContent = option.textContent.trim();

            const amountWrapper = document.createElement('div');
            amountWrapper.className = 'flex items-center gap-2';
            const prefix = document.createElement('span');
            prefix.className = 'text-sm text-gray-500';
            prefix.textContent = 'Rp';
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = `kendaraan_details[${index}][nomor_polisi]`;
            hidden.value = option.value;
            const amount = document.createElement('input');
            amount.type = 'number';
            amount.name = `kendaraan_details[${index}][nominal]`;
            amount.min = '1';
            amount.step = '1';
            amount.required = true;
            amount.placeholder = 'Biaya kendaraan';
            amount.value = initialKirDetails.get(option.value)?.nominal || '';
            amount.dataset.nomorPolisi = option.value;
            amount.className = 'kir-nominal w-full px-3 py-2 border border-gray-300 rounded-md text-sm text-right';
            amount.addEventListener('input', calculateKirTotal);

            const memo = document.createElement('input');
            memo.type = 'text';
            memo.name = `kendaraan_details[${index}][memo]`;
            memo.maxLength = 500;
            memo.placeholder = 'Memo biaya kendaraan (opsional)';
            memo.setAttribute('aria-label', `Memo biaya ${option.textContent.trim()}`);
            memo.value = initialKirDetails.get(option.value)?.memo || '';
            memo.className = 'kir-memo md:col-span-2 w-full px-3 py-2 border border-gray-300 rounded-md text-sm';

            amountWrapper.append(prefix, hidden, amount);
            row.append(vehicle, amountWrapper, memo);
            kendaraanKirDetailsContainer.appendChild(row);
        });

        calculateKirTotal();
    }

    function toggleNomorPolisi() {
        const subJenis = subJenisSelect.value;
        if (jenisAktivitas.value === 'Pembayaran Kendaraan' && (subJenis === 'Lain Lain' || subJenis === 'KIR')) {
            nomorPolisiField.classList.add('hidden');
            nomorPolisiSelect.removeAttribute('required');
            $(nomorPolisiSelect).val('').trigger('change');
            nomorPolisiListField.classList.remove('hidden');
            nomorPolisiListSelect.required = true;
            $(nomorPolisiListSelect).select2({ placeholder: 'Pilih Kendaraan', width: '100%' });
            renderKirDetails();
        } else if (jenisAktivitas.value === 'Pembayaran Kendaraan' && (subJenis === 'Plat' || subJenis === 'STNK')) {
            nomorPolisiListField.classList.add('hidden');
            nomorPolisiListSelect.required = false;
            $(nomorPolisiListSelect).val(null).trigger('change');
            renderKirDetails();
            nomorPolisiField.classList.remove('hidden');
            nomorPolisiSelect.setAttribute('required', 'required');
            // Reinitialize Select2 after showing
            setTimeout(() => {
                $('select[name="nomor_polisi"]').select2({
                    placeholder: "Pilih Nomor Polisi",
                    allowClear: true,
                    width: '100%'
                });
            }, 100);
        } else {
            nomorPolisiListField.classList.add('hidden');
            nomorPolisiListSelect.required = false;
            $(nomorPolisiListSelect).val(null).trigger('change');
            renderKirDetails();
            nomorPolisiField.classList.add('hidden');
            nomorPolisiSelect.removeAttribute('required');
            $('select[name="nomor_polisi"]').val('').trigger('change');
        }
    }

    function toggleTipePenyesuaian() {
        const jenisPenyesuaian = document.getElementById('jenis_penyesuaian_select').value;
        const tipePenyesuaianField = document.getElementById('tipe_penyesuaian_field');
        const jumlahDisplay = document.getElementById('jumlah_input_display');
        
        if (jenisPenyesuaian === 'pengembalian penuh') {
            // Sembunyikan tipe penyesuaian
            tipePenyesuaianField.classList.add('hidden');
            // Clear all dynamic inputs
            clearTipePenyesuaianInputs();
            // Set jumlah ke uang jalan dari surat jalan yang dipilih
            const selectedSuratJalan = $('#surat_jalan_select').find('option:selected');
            let uangJalanVal = selectedSuratJalan.data('uang-jalan');
            
            // Parse to float and truncate decimals to avoid "565000.00" becoming "56500000"
            // due to cleanNumber removing the dot
            const uangJalan = uangJalanVal ? Math.floor(parseFloat(uangJalanVal)) : 0;
            
            if (uangJalan > 0) {
                jumlahDisplay.value = uangJalan;
                
                // Set hidden value explicitly
                const jumlahValueInput = document.getElementById('jumlah_input_value');
                if (jumlahValueInput) {
                    jumlahValueInput.value = Math.floor(uangJalan);
                }

                // Dispatch input event to trigger formatting
                jumlahDisplay.dispatchEvent(new Event('input'));
                
                jumlahDisplay.readOnly = true;
                jumlahDisplay.classList.add('bg-gray-100', 'cursor-not-allowed');
                
                // Remove existing indicators to prevent duplicates
                jumlahDisplay.parentNode.querySelectorAll('.auto-calc-indicator').forEach(el => el.remove());
                
                // Tambahkan indicator
                let indicator = document.createElement('p');
                indicator.className = 'auto-calc-indicator text-xs text-blue-600 mt-1';
                indicator.innerHTML = '🔄 Jumlah diisi otomatis dari uang jalan surat jalan';
                jumlahDisplay.parentNode.appendChild(indicator);
            }
        } else if (jenisPenyesuaian === 'pengembalian sebagian') {
            // Sembunyikan tipe penyesuaian
            tipePenyesuaianField.classList.add('hidden');
            // Clear all dynamic inputs
            clearTipePenyesuaianInputs();
            // Jumlah bisa diinputkan manual, editable
            jumlahDisplay.readOnly = false;
            jumlahDisplay.classList.remove('bg-gray-100', 'cursor-not-allowed');
            // Remove indicator if exists
            jumlahDisplay.parentNode.querySelectorAll('.auto-calc-indicator').forEach(el => el.remove());
        } else if (jenisPenyesuaian) {
            // Tampilkan tipe penyesuaian
            tipePenyesuaianField.classList.remove('hidden');
            tipePenyesuaianField.style.display = '';
            // Initialize dynamic input fields for tipe penyesuaian
            if (initialTipePenyesuaianDetails.length) {
                initializeTipePenyesuaianInputsFromData(initialTipePenyesuaianDetails);
                initialTipePenyesuaianDetails = [];
            } else {
                initializeTipePenyesuaianInputs();
            }
            // Hitung total dari nominal tipe penyesuaian
            calculateTotalJumlah();
        } else {
            tipePenyesuaianField.classList.add('hidden');
            clearTipePenyesuaianInputs();
        }
    }

    // Functions for dynamic tipe penyesuaian inputs
    let initialTipePenyesuaianDetails = Object.values(@json(old('tipe_penyesuaian_detail', [])));

    function initializeTipePenyesuaianInputs() {
        const container = document.getElementById('tipe_penyesuaian_container');
        const addBtn = document.getElementById('add_tipe_penyesuaian_btn');

        // Clear existing inputs
        container.innerHTML = '';

        // Add event listener to add button
        addBtn.onclick = function() {
            addTipePenyesuaianInput();
        };

        // Add at least one input by default
        addTipePenyesuaianInput();
    }

    function initializeTipePenyesuaianInputsFromData(data) {
        const container = document.getElementById('tipe_penyesuaian_container');
        const addBtn = document.getElementById('add_tipe_penyesuaian_btn');

        container.innerHTML = '';
        addBtn.onclick = function() {
            addTipePenyesuaianInput();
        };
        data.forEach(item => addTipePenyesuaianInput(item.tipe, item.nominal));
    }

    function clearTipePenyesuaianInputs() {
        const container = document.getElementById('tipe_penyesuaian_container');
        container.innerHTML = '';
    }

    function addTipePenyesuaianInput(existingTipe = '', existingNominal = '') {
        const container = document.getElementById('tipe_penyesuaian_container');
        const inputCount = container.children.length;

        const inputGroup = document.createElement('div');
        inputGroup.className = 'flex items-end gap-3 p-3 bg-gray-50 rounded-md';
        inputGroup.innerHTML = `
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">Tipe Penyesuaian</label>
                <select name="tipe_penyesuaian_detail[${inputCount}][tipe]" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm" required>
                    <option value="">Pilih Tipe</option>
                    <option value="mel" ${existingTipe === 'mel' ? 'selected' : ''}>MEL</option>
                    <option value="krani" ${existingTipe === 'krani' ? 'selected' : ''}>Krani</option>
                    <option value="parkir" ${existingTipe === 'parkir' ? 'selected' : ''}>Parkir</option>
                    <option value="pelancar" ${existingTipe === 'pelancar' ? 'selected' : ''}>Pelancar</option>
                    <option value="kawalan" ${existingTipe === 'kawalan' ? 'selected' : ''}>Kawalan</option>
                </select>
            </div>
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">Nominal (Rp)</label>
                <input type="number" name="tipe_penyesuaian_detail[${inputCount}][nominal]" value="${existingNominal}" min="0" step="1" placeholder="0" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm" required>
            </div>
            <div class="flex-shrink-0">
                <button type="button" onclick="removeTipePenyesuaianInput(this)" class="px-3 py-2 bg-red-500 hover:bg-red-600 text-white text-sm font-medium rounded-md transition duration-150 ease-in-out">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </button>
            </div>
        `;

        container.appendChild(inputGroup);

        // Reinitialize Select2 for new select elements
        setTimeout(() => {
            $(inputGroup).find('select').select2({
                placeholder: "Pilih Tipe",
                allowClear: true,
                width: '100%'
            });
        }, 100);

        // Add event listener to nominal input for auto-calculation
        const nominalInput = inputGroup.querySelector('input[name*="[nominal]"]');
        if (nominalInput) {
            nominalInput.addEventListener('input', calculateTotalJumlah);
        }
    }

    // Make removeTipePenyesuaianInput available globally
    window.removeTipePenyesuaianInput = function(button) {
        const container = document.getElementById('tipe_penyesuaian_container');
        const inputGroup = button.closest('.flex.items-end.gap-3');

        // Only remove if there's more than one input
        if (container.children.length > 1) {
            inputGroup.remove();
            // Reindex remaining inputs
            reindexTipePenyesuaianInputs();
        } else {
            showErrorMessage('Minimal harus ada satu tipe penyesuaian!');
        }
    };

    function reindexTipePenyesuaianInputs() {
        const container = document.getElementById('tipe_penyesuaian_container');
        const inputs = container.querySelectorAll('.flex.items-end.gap-3');

        inputs.forEach((inputGroup, index) => {
            const select = inputGroup.querySelector('select');
            const input = inputGroup.querySelector('input');

            if (select) {
                select.name = `tipe_penyesuaian_detail[${index}][tipe]`;
            }
            if (input) {
                input.name = `tipe_penyesuaian_detail[${index}][nominal]`;
            }
        });



        // Recalculate total after reindexing
        calculateTotalJumlah();
    }

    function calculateTotalJumlah() {
        const jenisAktivitas = document.getElementById('jenis_aktivitas').value;
        const jumlahDisplay = document.getElementById('jumlah_input_display');
        const jumlahValue = document.getElementById('jumlah_input_value');
        
        if (!jumlahDisplay) return;
        if (['Pembayaran Lain Lain', 'Pembayaran Pengantaran Palka'].includes(jenisAktivitas)) {
            window.updateAkunDetails?.();
            return;
        }

        if (jenisAktivitas === 'Pembayaran Kendaraan' && ['KIR', 'Lain Lain'].includes(subJenisSelect.value)) {
            calculateKirTotal();
            return;
        }

        // Only auto-calculate for "Pembayaran Adjusment Uang Jalan" or "Pembayaran Adjustment Uang Jalan"
        if (jenisAktivitas === 'Pembayaran Adjusment Uang Jalan' || jenisAktivitas === 'Pembayaran Adjustment Uang Jalan') {
            const jenisPenyesuaian = document.getElementById('jenis_penyesuaian_select').value;
            
            if (jenisPenyesuaian === 'pengembalian penuh') {
                // Jumlah sudah di-set di toggleTipePenyesuaian, pastikan read-only
                jumlahDisplay.readOnly = true;
                jumlahDisplay.classList.add('bg-gray-100', 'cursor-not-allowed');
                // Indicator sudah ditambahkan di toggleTipePenyesuaian
            } else if (jenisPenyesuaian === 'pengembalian sebagian') {
                // Jumlah editable, remove read-only
                jumlahDisplay.readOnly = false;
                jumlahDisplay.classList.remove('bg-gray-100', 'cursor-not-allowed');
                // Remove indicator if exists (already done above)
            } else { // Other adjustment types (e.g., 'penyesuaian')
                const tipePenyesuaianField = document.getElementById('tipe_penyesuaian_field');
                if (tipePenyesuaianField && tipePenyesuaianField.classList.contains('hidden')) {
                    // If tipe penyesuaian field is hidden, don't calculate from inputs
                    jumlahDisplay.readOnly = false;
                    jumlahDisplay.classList.remove('bg-gray-100', 'cursor-not-allowed');
                    return;
                }


                const nominalInputs = document.querySelectorAll('input[name^="tipe_penyesuaian_detail"][name$="[nominal]"]');
                
                let total = 0;
                nominalInputs.forEach(input => {
                    const value = parseFloat(input.value) || 0;
                    total += value;
                });
                
                // Update jumlah field
                jumlahDisplay.value = total;
                jumlahDisplay.readOnly = true;
                jumlahDisplay.classList.add('bg-gray-100', 'cursor-not-allowed');
                
                // Add visual indicator
                jumlahDisplay.parentNode.querySelectorAll('.auto-calc-indicator').forEach(el => el.remove());
                let indicator = document.createElement('p');
                indicator.className = 'auto-calc-indicator text-xs text-blue-600 mt-1';
                indicator.innerHTML = '🔄 Jumlah dihitung otomatis dari total nominal tipe penyesuaian';
                jumlahDisplay.parentNode.appendChild(indicator);
                
                // Trigger input event to update journal preview and formatting
                jumlahDisplay.dispatchEvent(new Event('input', { bubbles: true }));
            }
        } else {
            // Remove read-only and indicator for other activity types
            jumlahDisplay.readOnly = false;
            jumlahDisplay.classList.remove('bg-gray-100', 'cursor-not-allowed');
            
            const indicator = jumlahDisplay.parentNode.querySelector('.auto-calc-indicator');
            if (indicator) {
                indicator.remove();
            }
        }
    }

    toggleSubJenisKendaraan();
    toggleNomorPolisi();
    
    // Initialize jumlah field state
    calculateTotalJumlah();

    // Use Select2 change events - include select2-specific events for reliability
    $('#jenis_aktivitas').on('change select2:select select2:unselect', function() {
        jenisAktivitas.value = this.value;
        toggleSubJenisKendaraan();
        window.updateAkunDetails?.();
    });
    
    $('#sub_jenis_kendaraan_select').on('change', function() {
        subJenisSelect.value = this.value;
        toggleNomorPolisi();
    });

    $('#nomor_polisi_list_select').on('change', renderKirDetails);
    
    $('#jenis_penyesuaian_select').on('change', function() {
        toggleTipePenyesuaian();
    });

    $('#surat_jalan_select').on('change', function() {
        const jenisPenyesuaian = $('#jenis_penyesuaian_select').val();
        if (typeof toggleTipePenyesuaian === 'function' && jenisPenyesuaian === 'pengembalian penuh') {
            toggleTipePenyesuaian();
        }
    });

    // Force hide jenis/tipes penyesuaian on init unless it's adjust money type
    if (jenisAktivitas.value !== 'Pembayaran Adjusment Uang Jalan' && jenisAktivitas.value !== 'Pembayaran Adjustment Uang Jalan') {
        const jenisPenyesuaianFieldInit = document.getElementById('jenis_penyesuaian_field');
        const jenisPenyesuaianSelectInit = document.getElementById('jenis_penyesuaian_select');
        const tipePenyesuaianFieldInit = document.getElementById('tipe_penyesuaian_field');
        if (jenisPenyesuaianFieldInit) jenisPenyesuaianFieldInit.classList.add('hidden');
        if (jenisPenyesuaianSelectInit) { jenisPenyesuaianSelectInit.removeAttribute('required'); $(jenisPenyesuaianSelectInit).val('').trigger('change'); }
        if (tipePenyesuaianFieldInit) tipePenyesuaianFieldInit.classList.add('hidden');
        clearTipePenyesuaianInputs();
    }
    
    // Event listener for surat jalan selection to auto-fill jumlah
    $('#surat_jalan_select').on('change', function() {
        const selectedOption = $(this).find('option:selected');
        const uangJalan = selectedOption.data('uang-jalan');
        const jumlahInput = $('input[name="jumlah"]');
        const jenisAktivitas = document.getElementById('jenis_aktivitas').value;
        const jenisPenyesuaian = document.getElementById('jenis_penyesuaian_select').value;
        
        if (jenisAktivitas === 'Pembayaran Adjusment Uang Jalan' || jenisAktivitas === 'Pembayaran Adjustment Uang Jalan') {
            if (jenisPenyesuaian === 'pengembalian penuh') {
                if (uangJalan && !isNaN(uangJalan)) {
                    jumlahInput.val(uangJalan);
                    // Trigger input event to update journal preview
                    jumlahInput.trigger('input');
                } else {
                    jumlahInput.val('');
                }
            }
            // For other adjustment types, jumlah is calculated from tipe penyesuaian
        } else {
            // For non-adjustment payments, fill jumlah with uang jalan
            if (uangJalan && !isNaN(uangJalan)) {
                jumlahInput.val(uangJalan);
                // Trigger input event to update journal preview
                jumlahInput.trigger('input');
            } else {
                jumlahInput.val('');
            }
        }
    });
    
    const penerimaDropdown = document.getElementById('penerima_dropdown');
    const penerimaInput = document.getElementById('penerima_input');
    
    // Use Select2 change event for penerima dropdown
    $('#penerima_dropdown').on('change', function() {
        if (this.value) {
            penerimaInput.value = this.value;
        }
    });
    
    const debitKreditSelect = document.getElementById('debit_kredit');
    const akunBiayaSelect = document.getElementById('akun_coa_select');
    const akunBankSelect = document.getElementById('akun_bank_select');
    const jumlahInput = document.querySelector('input[name="jumlah"]');
    const journalPreview = document.getElementById('journal_preview');
    const journalContent = document.getElementById('journal_content');

    function toggleDoubleBookFields() {
        const isBatamVehicle = jenisAktivitas.value === 'Pembayaran Kendaraan'
            && document.getElementById('lokasi_kendaraan_select').value === 'batam';
        const isMultiAccount = ['Pembayaran Lain Lain', 'Pembayaran Kendaraan', 'Pembayaran Pengantaran Palka'].includes(jenisAktivitas.value);
        [
            ['debit_kredit_field', debitKreditSelect],
            ['akun_coa_field', akunBiayaSelect],
            ['akun_bank_field', akunBankSelect]
        ].forEach(([fieldId, select]) => {
            const hidden = isBatamVehicle || (isMultiAccount && fieldId === 'akun_coa_field')
                || (jenisAktivitas.value === 'Pembayaran Lain Lain' && fieldId === 'debit_kredit_field'
                    && document.getElementById('gunakan_debit_kredit_per_akun').checked)
                || (['Pembayaran Kendaraan', 'Pembayaran Pengantaran Palka'].includes(jenisAktivitas.value) && fieldId === 'debit_kredit_field');
            document.getElementById(fieldId).classList.toggle('hidden', hidden);
            select.required = !hidden;
            select.disabled = hidden;
            if (isBatamVehicle) $(select).val('').trigger('change');
        });
        if (isBatamVehicle) journalPreview.classList.add('hidden');
        else updateJournalPreview();
    }
    jenisAktivitas.addEventListener('change', toggleDoubleBookFields);
    document.getElementById('gunakan_debit_kredit_per_akun').addEventListener('change', toggleDoubleBookFields);
    document.getElementById('lokasi_kendaraan_select').addEventListener('change', toggleDoubleBookFields);
    toggleDoubleBookFields();
    
    function updateJournalPreview() {
        if (['Pembayaran Lain Lain', 'Pembayaran Kendaraan', 'Pembayaran Pengantaran Palka'].includes(jenisAktivitas.value)) {
            journalPreview.classList.add('hidden');
            return;
        }
        if (jenisAktivitas.value === 'Pembayaran Kendaraan' && document.getElementById('lokasi_kendaraan_select').value === 'batam') {
            journalPreview.classList.add('hidden');
            return;
        }
        const jenisTransaksi = debitKreditSelect.value;
        const akunBiaya = akunBiayaSelect.selectedOptions[0];
        const akunBank = akunBankSelect.selectedOptions[0];
        const jumlah = parseFloat(jumlahInput.value) || 0;
        const pph = ['Pembayaran Kendaraan', 'Pembayaran Lain Lain'].includes(jenisAktivitas.value) ? Number(pphInput.value) || 0 : 0;
        const akunPph = akunPphSelect.selectedOptions[0];
        
        if (!jenisTransaksi || !akunBiaya || !akunBank || jumlah <= 0) {
            journalPreview.classList.add('hidden');
            return;
        }
        
        const akunBiayaNama = akunBiaya.dataset.nama || akunBiaya.textContent;
        const akunBankNama = akunBank.dataset.nama || akunBank.textContent;
        const jumlahFormatted = new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0
        }).format(jumlah);
        const bankFormatted = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(jumlah - pph);
        const pphFormatted = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(pph);
        
        let journalHtml = '';
        
        if (jenisTransaksi === 'kredit') {
            journalHtml = `
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-green-50 p-2 rounded border border-green-200">
                        <p class="font-medium text-green-700">DEBIT (+)</p>
                        <p class="text-xs text-green-600">${akunBiayaNama}</p>
                        <p class="font-bold text-green-700">${jumlahFormatted}</p>
                    </div>
                    <div class="bg-red-50 p-2 rounded border border-red-200">
                        <p class="font-medium text-red-700">KREDIT (-)</p>
                        <p class="text-xs text-red-600">${akunBankNama}</p>
                        <p class="font-bold text-red-700">${bankFormatted}</p>
                    </div>
                </div>
                <p class="text-xs text-gray-600 mt-1">💡 <strong>Efek:</strong> ${akunBiayaNama} bertambah, ${akunBankNama} berkurang</p>
            `;
        } else {
            journalHtml = `
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-green-50 p-2 rounded border border-green-200">
                        <p class="font-medium text-green-700">DEBIT (+)</p>
                        <p class="text-xs text-green-600">${akunBankNama}</p>
                        <p class="font-bold text-green-700">${bankFormatted}</p>
                    </div>
                    <div class="bg-red-50 p-2 rounded border border-red-200">
                        <p class="font-medium text-red-700">KREDIT (-)</p>
                        <p class="text-xs text-red-600">${akunBiayaNama}</p>
                        <p class="font-bold text-red-700">${jumlahFormatted}</p>
                    </div>
                </div>
                <p class="text-xs text-gray-600 mt-1">💡 <strong>Efek:</strong> ${akunBankNama} bertambah, ${akunBiayaNama} berkurang</p>
            `;
        }
        if (pph > 0 && akunPphSelect.value) {
            journalHtml += `<div class="mt-2 rounded border p-2 ${jenisTransaksi === 'kredit' ? 'border-red-200 bg-red-50 text-red-700' : 'border-green-200 bg-green-50 text-green-700'}">
                <span class="font-medium">${jenisTransaksi === 'kredit' ? 'KREDIT (-)' : 'DEBIT (+)'} PPh:</span>
                ${akunPph.textContent} — ${pphFormatted}
            </div>`;
        }
        
        journalContent.innerHTML = journalHtml;
        journalPreview.classList.remove('hidden');
    }
    // Use Select2 change events for journal preview
    $('#debit_kredit').on('change', updateJournalPreview);
    $('#akun_coa_select').on('change', updateJournalPreview);
    $('#akun_bank_select').on('change', updateJournalPreview);
    $('#akun_pph_select').on('change', updateJournalPreview);
    pphInput.addEventListener('input', updateJournalPreview);
    pphSelect.addEventListener('change', updateJournalPreview);
    pphAutoButton.addEventListener('click', updateJournalPreview);
    jumlahInput.addEventListener('input', updateJournalPreview);
    
    updateJournalPreview();
    
    const pembayaranForm = document.querySelector('form');
    const vehicleMasterModal = document.getElementById('vehicleMasterModal');
    const closeModalBtn = document.getElementById('closeModal');
    const cancelModalBtn = document.getElementById('cancelModalBtn');
    const saveVehicleBtn = document.getElementById('saveVehicleBtn');
    
    let isSubmittingAfterModal = false;
    
    pembayaranForm.addEventListener('submit', function(e) {
        e.preventDefault(); // Always prevent default submission
        
        if (isSubmittingAfterModal) {
            isSubmittingAfterModal = false; // Reset flag
        }
        
        // Validate form before submission
        if (!validateForm()) {
            return;
        }
        
        const jenisAktivitasValue = document.getElementById('jenis_aktivitas').value;
        const nomorPolisiValue = document.querySelector('select[name="nomor_polisi"]').value;
        
        if (jenisAktivitasValue === 'Pembayaran Kendaraan' && nomorPolisiValue && !isSubmittingAfterModal) {
            if (confirm('Apakah Anda ingin mengubah data master kendaraan untuk plat nomor: ' + nomorPolisiValue + '?')) {
                showVehicleMasterModal(nomorPolisiValue);
                return;
            }
        }
        
        // Submit form via AJAX
        submitFormWithErrorHandling();
    });
    
    // Form validation function
    function validateForm() {
        const requiredFields = [
            { id: 'tanggal', name: 'Tanggal' },
            { id: 'jenis_aktivitas', name: 'Jenis Aktivitas' },
            { id: 'lokasi_kendaraan_select', name: 'Lokasi' },
            { name: 'jumlah', name: 'Jumlah' },
            { name: 'keterangan', name: 'Keterangan' }
        ];
        if (document.getElementById('jenis_aktivitas').value !== 'Pembayaran Pengantaran Palka') {
            requiredFields.push({ id: 'penerima_input', name: 'Penerima' });
        }
        
        const jenisAktivitas = document.getElementById('jenis_aktivitas').value;
        if (jenisAktivitas !== 'Pembayaran Kendaraan' || document.getElementById('lokasi_kendaraan_select').value !== 'batam') {
            if (!['Pembayaran Kendaraan', 'Pembayaran Pengantaran Palka'].includes(jenisAktivitas)
                && !(jenisAktivitas === 'Pembayaran Lain Lain' && document.getElementById('gunakan_debit_kredit_per_akun').checked)) requiredFields.push({ id: 'debit_kredit', name: 'Debit/Kredit Bank/Kas' });
            if (!['Pembayaran Lain Lain', 'Pembayaran Kendaraan', 'Pembayaran Pengantaran Palka'].includes(jenisAktivitas)) requiredFields.push({ id: 'akun_coa_select', name: 'Akun Biaya' });
            requiredFields.push({ id: 'akun_bank_select', name: 'Bank/Kas' });
        }
        if (['Pembayaran Lain Lain', 'Pembayaran Kendaraan', 'Pembayaran Pengantaran Palka'].includes(jenisAktivitas) && !window.validateAkunDetails()) {
            showErrorMessage('Pilih akun, arah Bank/Kas, dan nominal positif.');
            return false;
        }
        
        // Add conditional required fields
        if (['Pembayaran Kendaraan', 'Pembayaran Lain Lain'].includes(jenisAktivitas)) {
            requiredFields.push({ id: 'pph_kendaraan_select', name: 'PPh' });
            if (Number(document.getElementById('pph_kendaraan_select').value) > 0) {
                requiredFields.push({ id: 'akun_pph_select', name: 'Akun PPh' });
            }
            requiredFields.push({ id: 'sub_jenis_kendaraan_select', name: 'Sub Jenis Kendaraan' });
            
            const subJenis = document.getElementById('sub_jenis_kendaraan_select').value;
            if (subJenis === 'Lain Lain' || subJenis === 'KIR') {
                requiredFields.push({ id: 'nomor_polisi_list_select', name: 'Kendaraan' });
            }
            if (subJenis === 'Plat' || subJenis === 'STNK') {
                requiredFields.push({ name: 'nomor_polisi', name: 'Nomor Polisi' });
            }
            if (subJenis === 'KIR' || subJenis === 'Lain Lain') {
                const kirNominals = kendaraanKirDetailsContainer.querySelectorAll('.kir-nominal');
                if (!kirNominals.length || Array.from(kirNominals).some(input => !Number.isInteger(Number(input.value)) || Number(input.value) <= 0)) {
                    showErrorMessage('Biaya setiap kendaraan harus berupa angka bulat positif!');
                    return false;
                }
            }
        } else if (jenisAktivitas === 'Pembayaran Kapal') {
            requiredFields.push({ name: 'nomor_voyage', name: 'Nomor Voyage' });
        } else if (jenisAktivitas === 'Pembayaran Adjusment Uang Jalan') {
            requiredFields.push({ id: 'surat_jalan_select', name: 'Surat Jalan' });
            requiredFields.push({ id: 'jenis_penyesuaian_select', name: 'Jenis Penyesuaian' });
            const jenisPenyesuaian = document.getElementById('jenis_penyesuaian_select').value;
            if (jenisPenyesuaian !== 'pengembalian penuh' && jenisPenyesuaian !== 'pengembalian sebagian') {
                // For non-full refund and non-partial refund, require tipe penyesuaian
                const container = document.getElementById('tipe_penyesuaian_container');
                const nominalInputs = container.querySelectorAll('input[name*="[nominal]"]');
                if (nominalInputs.length === 0 || Array.from(nominalInputs).every(input => !input.value.trim())) {
                    showErrorMessage('Minimal harus ada satu tipe penyesuaian dengan nominal!');
                    return false;
                }
            }
        }
        for (const field of requiredFields) {
            let element;
            if (field.id) {
                element = document.getElementById(field.id);
            } else {
                element = document.querySelector(`[name="${field.name.toLowerCase()}"]`) || 
                         document.querySelector(`[name="${field.name}"]`);
            }
            
            let value = element ? element.value.trim() : '';
            
            if (!element || !value) {
                showErrorMessage(`${field.name} harus diisi!`);
                if (element) element.focus();
                return false;
            }
        }

        if (['Pembayaran Kendaraan', 'Pembayaran Lain Lain'].includes(jenisAktivitas) && Number(document.getElementById('pph_kendaraan_select').value) > 0) {
            const pphInput = document.getElementById('pph_nominal_input');
            const pphNominal = Number(pphInput.value);
            const jumlah = Number(document.getElementById('jumlah_input_value').value);
            if (pphInput.value === '' || !Number.isInteger(pphNominal) || pphNominal < 0 || pphNominal > jumlah) {
                showErrorMessage('Nominal PPh harus berupa angka bulat antara 0 dan Jumlah.');
                pphInput.focus();
                return false;
            }
        }
        
        // Validate jumlah (skip for auto-calculated adjustment payments)
        const currentJenisAktivitas = document.getElementById('jenis_aktivitas').value;
        if (currentJenisAktivitas !== 'Pembayaran Adjusment Uang Jalan') {
            const jumlah = parseFloat(document.querySelector('[name="jumlah"]').value);
            if (isNaN(jumlah) || jumlah <= 0 || !Number.isInteger(jumlah)) {
                showErrorMessage('Jumlah harus berupa angka bulat positif!');
                document.querySelector('[name="jumlah"]').focus();
                return false;
            }
        } else {
            const jenisPenyesuaian = document.getElementById('jenis_penyesuaian_select').value;
            if (jenisPenyesuaian === 'pengembalian sebagian') {
                const jumlah = parseFloat(document.querySelector('[name="jumlah"]').value);
                if (isNaN(jumlah) || jumlah <= 0 || !Number.isInteger(jumlah)) {
                    showErrorMessage('Jumlah pengembalian sebagian harus berupa angka bulat positif!');
                    document.querySelector('[name="jumlah"]').focus();
                    return false;
                }
            } else {
                // For other adjustment types, validate that total is > 0
                const totalJumlah = parseFloat(document.querySelector('[name="jumlah"]').value);
                if (isNaN(totalJumlah) || totalJumlah <= 0) {
                    showErrorMessage('Total nominal tipe penyesuaian harus lebih dari 0!');
                    return false;
                }
            }
        }
        
        return true;
    }
    
    // Function to handle form submission with error handling
    function submitFormWithErrorHandling() {
        const submitBtn = document.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn.innerHTML;
        
        try {
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<svg class="w-4 h-4 inline-block mr-1 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>Menyimpan...';
            
            // Collect form data
            const formData = new FormData(pembayaranForm);
            
            // Make AJAX request
            fetch(pembayaranForm.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content') || 
                                   document.querySelector('input[name="_token"]').value
                }
            })
            .then(response => {
                if (response.ok) {
                    return response.json().catch(() => {
                        // If response is not JSON (maybe redirect), handle as success
                        if (response.redirected) {
                            window.location.href = response.url;
                            return;
                        }
                        throw new Error('Invalid response format');
                    });
                } else {
                    return response.json().then(data => {
                        throw new Error(data.message || `HTTP ${response.status}: ${response.statusText}`);
                    }).catch(() => {
                        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                    });
                }
            })
            .then(data => {
                if (data) {
                    // Success response
                    showSuccessMessage(data.message || 'Data berhasil disimpan!');
                    
                    // Redirect after short delay
                    setTimeout(() => {
                        if (data.redirect) {
                            window.location.href = data.redirect;
                        } else {
                            // Default redirect to index
                            window.location.href = "{{ route('pembayaran-aktivitas-lain.index', [], false) }}";
                        }
                    }, 1500);
                }
            })
            .catch(error => {
                console.error('Error submitting form:', error);
                
                // Try to extract meaningful error message
                let errorMessage = 'Terjadi kesalahan saat menyimpan data.';
                
                if (error.message) {
                    if (error.message.includes('HTTP 422')) {
                        errorMessage = 'Data tidak valid. Periksa kembali form Anda.';
                    } else if (error.message.includes('HTTP 500')) {
                        errorMessage = 'Terjadi kesalahan server. Silakan hubungi administrator.';
                    } else if (error.message.includes('HTTP 419')) {
                        errorMessage = 'Sesi telah habis. Silakan refresh halaman dan coba lagi.';
                    } else if (error.message.includes('Network')) {
                        errorMessage = 'Koneksi internet bermasalah. Periksa koneksi Anda.';
                    } else {
                        errorMessage = error.message;
                    }
                }
                
                showErrorMessage(errorMessage);
            })
            .finally(() => {
                // Reset button
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            });
            
        } catch (error) {
            console.error('Error in form submission:', error);
            showErrorMessage('Terjadi kesalahan saat menyimpan data. Silakan coba lagi.');
            
            // Reset button
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
        }
    }
    
    function showVehicleMasterModal(nomorPolisi) {
        const mobilSelect = document.querySelector('select[name="nomor_polisi"]');
        const selectedOption = mobilSelect.options[mobilSelect.selectedIndex];
        const mobilText = selectedOption.text;
        
        const parts = mobilText.split(' - ');
        const plat = parts[0] || '';
        const merekJenis = parts[1] || '';
        const merekJenisParts = merekJenis.split(' ');
        const merek = merekJenisParts[0] || '';
        const jenis = merekJenisParts.slice(1).join(' ') || '';
        
        document.getElementById('modal_nomor_polisi').value = plat;
        document.getElementById('modal_merek').value = merek;
        document.getElementById('modal_jenis').value = jenis;
        document.getElementById('modal_tahun').value = '';
        document.getElementById('modal_warna').value = '';
        document.getElementById('modal_status').value = 'aktif';
        document.getElementById('modal_keterangan').value = '';
        
        vehicleMasterModal.classList.remove('hidden');
    }
    
    function closeModal() {
        vehicleMasterModal.classList.add('hidden');
    }
    
    closeModalBtn.addEventListener('click', closeModal);
    cancelModalBtn.addEventListener('click', closeModal);
    
    saveVehicleBtn.addEventListener('click', function() {
        const vehicleData = {
            nomor_polisi: document.getElementById('modal_nomor_polisi').value,
            merek: document.getElementById('modal_merek').value,
            jenis: document.getElementById('modal_jenis').value,
            tahun: document.getElementById('modal_tahun').value,
            warna: document.getElementById('modal_warna').value,
            status: document.getElementById('modal_status').value,
            keterangan: document.getElementById('modal_keterangan').value
        };
        
        // Validate required fields
        if (!vehicleData.nomor_polisi || !vehicleData.merek || !vehicleData.jenis) {
            showErrorMessage('Nomor polisi, merek, dan jenis kendaraan harus diisi!');
            return;
        }
        
        saveVehicleBtn.disabled = true;
        saveVehicleBtn.innerHTML = '<svg class="w-4 h-4 inline-block mr-1 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>Menyimpan...';
        
        // Simulate API call with error handling
        setTimeout(() => {
            // Simulate random success/failure (80% success rate)
            const isSuccess = Math.random() > 0.2;
            
            if (isSuccess) {
                showSuccessMessage('Data master kendaraan berhasil diperbarui!');
                closeModal();
                
                saveVehicleBtn.disabled = false;
                saveVehicleBtn.innerHTML = '<svg class="w-4 h-4 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>Simpan Perubahan';
                
                isSubmittingAfterModal = true;
                submitFormWithErrorHandling();
            } else {
                // Handle error case
                saveVehicleBtn.disabled = false;
                saveVehicleBtn.innerHTML = '<svg class="w-4 h-4 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>Simpan Perubahan';
                
                showErrorMessage('Gagal memperbarui data master kendaraan. Silakan coba lagi atau hubungi administrator.');
            }
        }, 2000);
    });
    
    vehicleMasterModal.addEventListener('click', function(e) {
        if (e.target === vehicleMasterModal) {
            closeModal();
        }
    });
    
    // Utility functions for showing messages
    function showErrorMessage(message) {
        // Remove any existing notifications
        removeExistingNotifications();
        
        // Handle multiline messages
        const formattedMessage = message.replace(/\n/g, '<br>');
        
        const notification = document.createElement('div');
        notification.className = 'fixed top-4 right-4 bg-red-500 text-white px-6 py-4 rounded-lg shadow-lg z-50 max-w-md';
        notification.innerHTML = `
            <div class="flex items-start">
                <svg class="w-5 h-5 mr-3 mt-1 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                </svg>
                <div class="flex-1">
                    <p class="font-medium">Error!</p>
                    <div class="text-sm mt-1">${formattedMessage}</div>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-red-200 hover:text-white">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                    </svg>
                </button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 8 seconds for errors (longer since they might be important)
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 8000);
        
        // Also log to console for debugging
        console.error('Error:', message);
    }
    
    function showSuccessMessage(message) {
        // Remove any existing notifications
        removeExistingNotifications();
        
        const notification = document.createElement('div');
        notification.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-4 rounded-lg shadow-lg z-50 max-w-md';
        notification.innerHTML = `
            <div class="flex items-center">
                <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <div>
                    <p class="font-medium">Berhasil!</p>
                    <p class="text-sm mt-1">${message}</p>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-green-200 hover:text-white">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                    </svg>
                </button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 3000);
    }
    
    function removeExistingNotifications() {
        const existingNotifications = document.querySelectorAll('.fixed.top-4.right-4');
        existingNotifications.forEach(notification => {
            if (notification.parentNode) {
                notification.remove();
            }
        });
    }
}

// Start loading scripts when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, starting script initialization...');
    const activity = document.getElementById('jenis_aktivitas');
    const pphField = document.getElementById('pph_kendaraan_field');
    const pphSelect = document.getElementById('pph_kendaraan_select');
    const syncPphField = () => {
        const isVehicle = ['Pembayaran Kendaraan', 'Pembayaran Lain Lain'].includes(activity.value);
        pphField.classList.toggle('hidden', !isVehicle);
        pphSelect.required = isVehicle;
    };
    activity.addEventListener('change', syncPphField);
    syncPphField();
    loadScripts();
});

// Add error event listener to catch any unhandled errors
window.addEventListener('error', function(event) {
    console.error('JavaScript Error:', event.error);
    console.error('Error details:', {
        message: event.message,
        filename: event.filename,
        lineno: event.lineno,
        colno: event.colno
    });
});

// Add unhandled promise rejection listener
window.addEventListener('unhandledrejection', function(event) {
    console.error('Unhandled Promise Rejection:', event.reason);
    console.error('Promise:', event.promise);
});
</script>

<script>
(() => {
    const wrap = document.getElementById('akun_excel_import_wrap');
    const activity = document.getElementById('jenis_aktivitas');
    const fileInput = document.getElementById('akun_excel_import_file');
    const status = document.getElementById('akun_excel_import_status');
    const syncImportVisibility = () => {
        if (wrap && activity) wrap.style.display = activity.value === 'Pembayaran Kendaraan' ? '' : 'none';
    };
    activity.addEventListener('change', syncImportVisibility);
    syncImportVisibility();

    document.getElementById('akun_excel_import_button')?.addEventListener('click', async () => {
        const file = fileInput.files[0];
        if (!file) { status.textContent = 'Pilih file Excel terlebih dahulu.'; return; }
        status.textContent = 'Membaca file...';
        try {
            if (!window.XLSX) {
                await new Promise((resolve, reject) => {
                    const script = document.createElement('script');
                    script.src = 'https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js';
                    script.onload = resolve;
                    script.onerror = () => reject(new Error('Library pembaca Excel gagal dimuat.'));
                    document.head.appendChild(script);
                });
            }
            const workbook = XLSX.read(await file.arrayBuffer(), { type: 'array' });
            const data = XLSX.utils.sheet_to_json(workbook.Sheets[workbook.SheetNames[0]], { header: 1, defval: '' });
            const normalize = value => String(value ?? '').trim().toLowerCase().replace(/[^a-z0-9]/g, '');
            const headerAliases = {
                account: ['noakun', 'nomorakun'], name: ['namaakun'], memo: ['catatan'], amount: ['nilaibayar'],
                vehicle: ['nopolisi', 'nomorpolisi', 'platnomor', 'nomorplat', 'nopol', 'plat', 'kendaraan', 'nomorkendaraan', 'mobil']
            };
            let headerRowIndex = -1;
            let headers = [];
            for (let index = 0; index < Math.min(data.length, 15); index++) {
                const candidate = (data[index] || []).map(normalize);
                if (candidate.some(value => headerAliases.account.includes(value))
                    && candidate.some(value => headerAliases.amount.includes(value))) {
                    headerRowIndex = index;
                    headers = candidate;
                    break;
                }
            }
            if (headerRowIndex < 0) throw new Error('Header no.akun dan nilai bayar tidak ditemukan pada 15 baris pertama.');
            data.splice(0, headerRowIndex + 1);
            const findColumn = names => headers.findIndex(header => names.includes(header));
            const columns = {
                account: findColumn(headerAliases.account), name: findColumn(headerAliases.name),
                memo: findColumn(headerAliases.memo), amount: findColumn(headerAliases.amount),
                vehicle: findColumn(headerAliases.vehicle)
            };
            if (columns.account < 0 || columns.memo < 0 || columns.amount < 0) {
                throw new Error('Header wajib: no.akun, catatan, nilai bayar. Nama akun bersifat opsional.');
            }
            const optionRows = [...document.querySelectorAll('#akun_details_rows .akun-detail-row')];
            const rows = document.getElementById('akun_details_rows');
            optionRows.forEach((row, index) => { if (index > 0) row.querySelector('.remove-akun-detail')?.click(); });
            const addButton = document.getElementById('add_akun_detail');
            const imported = data.filter(row => row.some(value => String(value).trim()));
            if (!imported.length) throw new Error('Tidak ada data transaksi di file.');
            for (let index = 0; index < imported.length; index++) {
                const row = imported[index];
                if (index > 0) addButton.click();
                const target = rows.lastElementChild;
                const accountNo = String(row[columns.account] ?? '').trim();
                const accountName = columns.name >= 0 ? String(row[columns.name] ?? '').trim().toLowerCase() : '';
                const select = target.querySelector('.akun-detail-select');
                const match = [...select.options].find(option => {
                    const text = option.textContent.trim();
                    const number = text.split(/[ (]/)[0];
                    return number === accountNo || (accountName && text.toLowerCase().includes(accountName));
                });
                if (!match) throw new Error(`Akun ${accountNo}${accountName ? ' - ' + accountName : ''} tidak ditemukan di baris ${index + 2}.`);
                select.value = match.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                target.querySelector('.akun-detail-memo').value = String(row[columns.memo] ?? '').trim();
                const rawAmount = row[columns.amount];
                const amount = typeof rawAmount === 'number' ? Math.round(rawAmount) : Number(String(rawAmount).replace(/[^\d,-]/g, '').replace(/\./g, '').replace(',', '.'));
                if (!Number.isSafeInteger(amount) || amount <= 0) throw new Error(`Nilai bayar tidak valid di baris ${index + 2}.`);
                target.querySelector('.akun-detail-nominal').value = amount;
            }
            if (columns.vehicle >= 0 || columns.memo >= 0) {
                const vehicleFromMemo = value => {
                    const match = String(value ?? '').toUpperCase().match(/\b([A-Z]{1,2})[.\s-]*([0-9]{1,4})[.\s-]*([A-Z]{1,3})\b/);
                    return match ? `${match[1]}.${match[2]} ${match[3]}` : '';
                };
                const vehicleRows = imported.map(row => ({
                    row,
                    plate: (columns.vehicle >= 0 ? String(row[columns.vehicle] ?? '').trim() : '')
                        || vehicleFromMemo(row[columns.memo])
                })).filter(item => item.plate);
                const vehicleSelect = document.getElementById('nomor_polisi_list_select');
                const normalizeVehicle = value => String(value ?? '').toUpperCase().replace(/[^A-Z0-9]/g, '');
                const vehicleValues = [...new Set(vehicleRows.map(item => item.plate))];
                if (vehicleValues.length) {
                    const missingVehicles = vehicleValues.filter(value => ![...vehicleSelect.options].some(option => normalizeVehicle(option.value) === normalizeVehicle(value)));
                    if (missingVehicles.length) throw new Error(`Nomor polisi tidak ditemukan: ${missingVehicles.join(', ')}.`);

                    const subJenisSelect = document.getElementById('sub_jenis_kendaraan_select');
                    subJenisSelect.value = 'KIR';
                    subJenisSelect.dispatchEvent(new Event('change', { bubbles: true }));
                    $(vehicleSelect).val(vehicleValues.map(value => [...vehicleSelect.options].find(option => normalizeVehicle(option.value) === normalizeVehicle(value)).value)).trigger('change');
                    vehicleRows.forEach(({ row, plate }) => {
                        const value = normalizeVehicle(plate);
                        const detail = [...document.querySelectorAll('#kendaraan_kir_details_container .vehicle-detail-row')]
                            .find(item => normalizeVehicle(item.querySelector('input[type="hidden"]')?.value) === value);
                        if (!detail) return;
                        const amount = row[columns.amount];
                        const nominal = typeof amount === 'number' ? Math.round(amount) : Number(String(amount).replace(/[^\d,-]/g, '').replace(/\./g, '').replace(',', '.'));
                        detail.querySelector('.kir-nominal').value = nominal;
                        detail.querySelector('.kir-memo').value = String(row[columns.memo] ?? '').trim();
                    });
                    document.getElementById('kendaraan_kir_details_container').dispatchEvent(new Event('input', { bubbles: true }));
                }
            }
            rows.dispatchEvent(new Event('input', { bubbles: true }));
            rows.dispatchEvent(new Event('change', { bubbles: true }));
            const importedVehicleCount = document.querySelectorAll('#kendaraan_kir_details_container .vehicle-detail-row').length;
            status.textContent = `${imported.length} rincian akun berhasil dimasukkan. ${importedVehicleCount} kendaraan terisi dari nomor polisi pada file/catatan.`;
            status.className = 'mt-2 text-xs text-emerald-800';
        } catch (error) {
            status.textContent = error.message;
            status.className = 'mt-2 text-xs text-red-700';
        }
    });
})();
</script>
@endpush
@endsection

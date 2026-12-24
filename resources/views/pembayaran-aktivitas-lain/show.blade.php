@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-6">
    <div class="bg-white rounded-lg shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
            <h1 class="text-xl font-semibold text-gray-800">Detail Pembayaran Aktivitas Lain</h1>
            <div class="flex gap-2">
                @can('pembayaran-aktivitas-lain-update')
                    @if($pembayaranAktivitasLain->status == 'pending')
                        <a href="{{ route('pembayaran-aktivitas-lain.edit', $pembayaranAktivitasLain) }}" class="inline-flex items-center px-3 py-2 bg-amber-500 hover:bg-amber-600 text-white text-sm font-medium rounded-md transition duration-150 ease-in-out">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            Edit
                        </a>
                    @endif
                @endcan
                <a href="{{ route('pembayaran-aktivitas-lain.index') }}" class="inline-flex items-center px-3 py-2 bg-gray-500 hover:bg-gray-600 text-white text-sm font-medium rounded-md transition duration-150 ease-in-out">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    Kembali
                </a>
            </div>
        </div>

        <div class="p-6">
            <!-- Status Badge -->
            <div class="mb-6">
                @if($pembayaranAktivitasLain->status == 'pending')
                    <span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full bg-yellow-100 text-yellow-800">
                        <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                        </svg>
                        Pending
                    </span>
                @elseif($pembayaranAktivitasLain->status == 'approved')
                    <span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full bg-blue-100 text-blue-800">
                        <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        Approved
                    </span>
                @else
                    <span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full bg-green-100 text-green-800">
                        <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        Paid
                    </span>
                @endif
            </div>

            <!-- Detail Information -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-500">Nomor</label>
                        <p class="mt-1 text-base font-semibold text-gray-900">{{ $pembayaranAktivitasLain->nomor }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500">Nomor Accurate</label>
                        <div class="flex items-center gap-2 mt-1">
                            <p id="nomor-accurate-display" class="text-base font-semibold text-gray-900 text-blue-600">{{ $pembayaranAktivitasLain->nomor_accurate ?? '-' }}</p>
                            @can('pembayaran-aktivitas-lain-update')
                                <button onclick="toggleEditNomorAccurate()" class="text-gray-400 hover:text-blue-600 transition" title="Edit Nomor Accurate">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </button>
                            @endcan
                        </div>

                        @can('pembayaran-aktivitas-lain-update')
                            <form id="edit-nomor-accurate-form" action="{{ route('pembayaran-aktivitas-lain.update-nomor-accurate', $pembayaranAktivitasLain) }}" method="POST" class="hidden mt-2 flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="text" name="nomor_accurate" value="{{ $pembayaranAktivitasLain->nomor_accurate }}" 
                                       class="px-3 py-1.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm w-48" 
                                       placeholder="Nomor Accurate">
                                <button type="submit" class="p-1.5 bg-green-100 text-green-700 rounded-lg hover:bg-green-200 transition">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                                <button type="button" onclick="toggleEditNomorAccurate()" class="p-1.5 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </form>
                        @endcan
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500">Tanggal</label>
                        <p class="mt-1 text-base text-gray-900">{{ $pembayaranAktivitasLain->tanggal->format('d F Y') }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500">Jenis Aktivitas</label>
                        <p class="mt-1 text-base text-gray-900">{{ $pembayaranAktivitasLain->jenis_aktivitas }}</p>
                    </div>

                    @if($pembayaranAktivitasLain->jenis_aktivitas === 'Pembayaran Pengantaran Palka')
                        <div>
                            <label class="block text-sm font-medium text-gray-500">{{ $pembayaranAktivitasLain->jenis_barang_palka === 'GENERAL' ? 'Dari Kapal' : 'Dari Gudang' }}</label>
                            <p class="mt-1 text-base text-gray-900">{{ $pembayaranAktivitasLain->jenis_barang_palka === 'GENERAL' ? ($pembayaranAktivitasLain->palkaKapal?->nama_kapal ?? '-') : ($pembayaranAktivitasLain->palkaGudang?->nama_gudang ?? '-') }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500">Qty</label>
                            <p class="mt-1 text-base text-gray-900">{{ $pembayaranAktivitasLain->palka_qty ?? '-' }}</p>
                        </div>
                        @if($pembayaranAktivitasLain->palka_details)
                            @php
                                $palkaDetails = $pembayaranAktivitasLain->palka_details;
                                $detailDrivers = \App\Models\Karyawan::whereIn('id', array_column($palkaDetails, 'palka_supir_id'))->pluck('nama_lengkap', 'id');
                                $detailWarehouses = \App\Models\Gudang::whereIn('id', array_column($palkaDetails, 'palka_gudang_id'))->pluck('nama_gudang', 'id');
                                $detailShips = \App\Models\MasterKapal::withTrashed()->whereIn('id', array_column($palkaDetails, 'palka_kapal_id'))->pluck('nama_kapal', 'id');
                            @endphp
                            <div class="md:col-span-2 space-y-3">
                                <h3 class="font-semibold">Data Pengantaran Tambahan</h3>
                                @foreach($palkaDetails as $detail)
                                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-3 border rounded-md p-4 text-sm">
                                        @foreach([
                                            'Tanggal' => $detail['tanggal'],
                                            'Barang' => match ($detail['jenis_barang_palka']) { 'PIPA' => 'PALKA', 'GENERAL' => 'Cargo General', default => $detail['jenis_barang_palka'] },
                                            'Qty' => $detail['palka_qty'] ?? '-',
                                            'No Kartu OB' => $detail['no_kartu_ob'] ?? '-',
                                            'Lokasi' => ucfirst($detail['lokasi']),
                                            'Supir' => $detailDrivers[$detail['palka_supir_id']] ?? '-',
                                            'Plat Kendaraan' => $detail['palka_plat'] ?? '-',
                                            ($detail['jenis_barang_palka'] === 'GENERAL' ? 'Dari Kapal' : 'Dari Gudang') => $detail['jenis_barang_palka'] === 'GENERAL' ? ($detailShips[$detail['palka_kapal_id']] ?? '-') : ($detailWarehouses[$detail['palka_gudang_id'] ?? null] ?? '-'),
                                            ($detail['jenis_barang_palka'] === 'GENERAL' ? 'Ke Area' : 'Kapal') => $detail['jenis_barang_palka'] === 'GENERAL' ? ($detail['palka_ke_area'] ?? '-') : ($detailShips[$detail['palka_kapal_id']] ?? '-'),
                                            'Keterangan' => $detail['keterangan'],
                                        ] as $label => $value)
                                            <div><dt class="text-gray-500">{{ $label }}</dt><dd class="whitespace-pre-line">{{ $value }}</dd></div>
                                        @endforeach
                                    </dl>
                                @endforeach
                            </div>
                        @endif
                        <div>
                            <label class="block text-sm font-medium text-gray-500">No Kartu OB</label>
                            <p class="mt-1 text-base text-gray-900">{{ $pembayaranAktivitasLain->no_kartu_ob ?: '-' }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500">Barang</label>
                            <p class="mt-1 text-base text-gray-900">{{ match ($pembayaranAktivitasLain->jenis_barang_palka) { 'PIPA' => 'PALKA', 'GENERAL' => 'Cargo General', default => $pembayaranAktivitasLain->jenis_barang_palka ?: '-' } }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500">Supir</label>
                            <p class="mt-1 text-base text-gray-900">{{ $pembayaranAktivitasLain->palkaSupir?->nama_lengkap ?? '-' }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500">Plat Kendaraan</label>
                            <p class="mt-1 text-base text-gray-900">{{ $pembayaranAktivitasLain->palka_plat ?: '-' }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500">{{ $pembayaranAktivitasLain->jenis_barang_palka === 'GENERAL' ? 'Ke Area' : 'Kapal' }}</label>
                            <p class="mt-1 text-base text-gray-900">{{ $pembayaranAktivitasLain->jenis_barang_palka === 'GENERAL' ? ($pembayaranAktivitasLain->palka_ke_area ?: '-') : ($pembayaranAktivitasLain->palkaKapal?->nama_kapal ?? '-') }}</p>
                        </div>
                    @endif

                    @if($pembayaranAktivitasLain->jenis_aktivitas === 'Pembayaran Kendaraan')
                        <div>
                            <label class="block text-sm font-medium text-gray-500">Sub Jenis Kendaraan</label>
                            <p class="mt-1 text-base text-gray-900">{{ $pembayaranAktivitasLain->sub_jenis_kendaraan ?: '-' }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500">Lokasi</label>
                            <p class="mt-1 text-base text-gray-900">{{ $pembayaranAktivitasLain->lokasi ? ucfirst($pembayaranAktivitasLain->lokasi) : '-' }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500">PPh</label>
                            <p class="mt-1 text-base text-gray-900">{{ $pembayaranAktivitasLain->pph_persen === null || (float) $pembayaranAktivitasLain->pph_persen === 0.0 ? 'Tidak menggunakan PPh' : ((float) $pembayaranAktivitasLain->pph_persen === 2.0 ? '2%' : '2,5%') }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500">Kendaraan</label>
                            @php
                                $nomorPolisiList = in_array($pembayaranAktivitasLain->sub_jenis_kendaraan, ['Lain Lain', 'KIR'])
                                    ? ($pembayaranAktivitasLain->nomor_polisi_list ?: array_filter([$pembayaranAktivitasLain->nomor_polisi]))
                                    : array_filter([$pembayaranAktivitasLain->nomor_polisi]);
                            @endphp
                            <p class="mt-1 text-base text-gray-900">{{ $nomorPolisiList ? implode(', ', $nomorPolisiList) : '-' }}</p>
                        </div>
                        @if(in_array($pembayaranAktivitasLain->sub_jenis_kendaraan, ['KIR', 'Lain Lain']) && $pembayaranAktivitasLain->kendaraan_details)
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-500">Rincian Biaya Kendaraan</label>
                                <div class="mt-2 overflow-hidden rounded-lg border border-gray-200">
                                    @foreach($pembayaranAktivitasLain->kendaraan_details as $detail)
                                        <div class="flex justify-between gap-4 px-3 py-2 text-sm {{ !$loop->last ? 'border-b border-gray-200' : '' }}">
                                            <span class="text-gray-700">{{ $detail['nomor_polisi'] }}
                                                @if(!empty($detail['memo']))
                                                    <span class="block text-xs text-gray-500 whitespace-pre-wrap">{{ $detail['memo'] }}</span>
                                                @endif
                                            </span>
                                            <span class="font-semibold text-gray-900">Rp {{ number_format($detail['nominal'], 0, ',', '.') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-gray-500">Jumlah</label>
                        <div class="flex items-center gap-2 mt-1">
                            <p id="jumlah-display" class="text-lg font-bold text-blue-600">Rp {{ number_format($pembayaranAktivitasLain->jumlah, 0, ',', '.') }}</p>
                            @can('pembayaran-aktivitas-lain-update')
                                @if($pembayaranAktivitasLain->status != 'paid' && !in_array($pembayaranAktivitasLain->jenis_aktivitas, ['Pembayaran Lain Lain', 'Pembayaran Pengantaran Palka']) && !$pembayaranAktivitasLain->kendaraan_details)
                                <button onclick="toggleEditJumlah()" class="text-gray-400 hover:text-blue-600 transition" title="Edit Jumlah">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </button>
                                @endif
                            @endcan
                        </div>

                        @can('pembayaran-aktivitas-lain-update')
                            @if($pembayaranAktivitasLain->status != 'paid' && !in_array($pembayaranAktivitasLain->jenis_aktivitas, ['Pembayaran Lain Lain', 'Pembayaran Pengantaran Palka']) && !$pembayaranAktivitasLain->kendaraan_details)
                            <form id="edit-jumlah-form" action="{{ route('pembayaran-aktivitas-lain.update-jumlah', $pembayaranAktivitasLain) }}" method="POST" class="hidden mt-2 flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-500 text-sm">Rp</span>
                                    <input type="number" name="jumlah" value="{{ $pembayaranAktivitasLain->jumlah }}" 
                                           class="pl-9 pr-3 py-1.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm w-40" 
                                           step="1" required>
                                </div>
                                <button type="submit" class="p-1.5 bg-green-100 text-green-700 rounded-lg hover:bg-green-200 transition">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                                <button type="button" onclick="toggleEditJumlah()" class="p-1.5 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </form>
                            @endif
                        @endcan
                    </div>
                    @if($pembayaranAktivitasLain->jenis_aktivitas === 'Pembayaran Kendaraan')
                        <div>
                            <label class="block text-sm font-medium text-gray-500">Potongan PPh</label>
                            <p class="mt-1 text-base text-gray-900">Rp {{ number_format($pembayaranAktivitasLain->pph_nominal, 0, ',', '.') }}</p>
                            @if($pembayaranAktivitasLain->pph_manual)
                                <p class="text-xs text-gray-500">Nominal disesuaikan manual</p>
                            @endif
                        </div>
                        @if($pembayaranAktivitasLain->akunPph)
                            <div>
                                <label class="block text-sm font-medium text-gray-500">Akun PPh</label>
                                <p class="mt-1 text-base text-gray-900">{{ $pembayaranAktivitasLain->akunPph->nomor_akun }} - {{ $pembayaranAktivitasLain->akunPph->nama_akun }}</p>
                            </div>
                        @endif
                        <div>
                            <label class="block text-sm font-medium text-gray-500">Grand Total</label>
                            <p class="mt-1 text-lg font-bold text-blue-600">Rp {{ number_format($pembayaranAktivitasLain->grand_total, 0, ',', '.') }}</p>
                        </div>
                    @endif
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-500">Metode Pembayaran</label>
                        <p class="mt-1 text-base text-gray-900">{{ ucfirst($pembayaranAktivitasLain->metode_pembayaran) }}</p>
                    </div>

                    @if($pembayaranAktivitasLain->usesDoubleBook() || $pembayaranAktivitasLain->akun_details)
                    @if(!$pembayaranAktivitasLain->akun_details)
                    <div>
                        <label class="block text-sm font-medium text-gray-500">Debit/Kredit</label>
                        <p class="mt-1 text-base text-gray-900">{{ ucfirst($pembayaranAktivitasLain->debit_kredit ?? '-') }}</p>
                    </div>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-gray-500">Akun Biaya</label>
                        @php
                            $akunCoa = $pembayaranAktivitasLain->akun_coa_id ? DB::table('akun_coa')->find($pembayaranAktivitasLain->akun_coa_id) : null;
                        @endphp
                        @if($pembayaranAktivitasLain->akun_details)
                            @php $detailAccounts = DB::table('akun_coa')->whereIn('id', array_column($pembayaranAktivitasLain->akun_details, 'akun_coa_id'))->get()->keyBy('id'); @endphp
                            <div class="mt-1 space-y-1">
                                @foreach($pembayaranAktivitasLain->akun_details as $detail)
                                    @php $detailAccount = $detailAccounts[$detail['akun_coa_id']] ?? null; @endphp
                                    <div class="text-sm">
                                        <div class="flex justify-between gap-3"><span>{{ $detailAccount->nomor_akun ?? '-' }}@if($detailAccount?->kode_nomor && $detailAccount->kode_nomor !== $detailAccount->nomor_akun) ({{ $detailAccount->kode_nomor }})@endif - {{ $detailAccount->nama_akun ?? 'Akun dihapus' }}</span><strong>{{ ucfirst($detail['debit_kredit'] ?? ($pembayaranAktivitasLain->debit_kredit === 'debit' ? 'kredit' : 'debit')) }} Rp {{ number_format($detail['nominal'], 0, ',', '.') }}</strong></div>
                                        @if(!empty($detail['memo']))<p class="mt-1 text-gray-500">Memo: {{ $detail['memo'] }}</p>@endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                        <p class="mt-1 text-base text-gray-900">
                            @if($akunCoa)
                                {{ $akunCoa->nomor_akun }}@if($akunCoa->kode_nomor && $akunCoa->kode_nomor !== $akunCoa->nomor_akun) ({{ $akunCoa->kode_nomor }})@endif - {{ $akunCoa->nama_akun }}
                            @else
                                -
                            @endif
                        </p>
                        @endif
                    </div>
                    @else
                    <p class="text-sm text-gray-600">Double book tidak diperlukan untuk pembayaran kendaraan Batam.</p>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-gray-500">Dibuat Oleh</label>
                        <p class="mt-1 text-base text-gray-900">{{ $pembayaranAktivitasLain->creator->name ?? '-' }}</p>
                        <p class="text-sm text-gray-500">{{ $pembayaranAktivitasLain->created_at->format('d/m/Y H:i') }}</p>
                    </div>

                    @if($pembayaranAktivitasLain->approved_by)
                    <div>
                        <label class="block text-sm font-medium text-gray-500">Disetujui Oleh</label>
                        <p class="mt-1 text-base text-gray-900">{{ $pembayaranAktivitasLain->approver->name ?? '-' }}</p>
                        <p class="text-sm text-gray-500">{{ $pembayaranAktivitasLain->approved_at->format('d/m/Y H:i') }}</p>
                    </div>
                    @endif
                </div>

                @if($pembayaranAktivitasLain->keterangan)
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-500">Keterangan</label>
                    <p class="mt-1 text-base text-gray-900 whitespace-pre-line">{{ $pembayaranAktivitasLain->keterangan }}</p>
                </div>
                @endif
            </div>

            <!-- Action Buttons -->
            <div class="mt-8 pt-6 border-t border-gray-200 flex gap-3">
                @can('pembayaran-aktivitas-lain-approve')
                    @if($pembayaranAktivitasLain->status == 'pending')
                        <form action="{{ route('pembayaran-aktivitas-lain.approve', $pembayaranAktivitasLain) }}" method="POST" class="inline-block">
                            @csrf
                            <button type="submit" onclick="return confirm('Apakah Anda yakin ingin menyetujui pembayaran ini?')" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white font-medium text-sm rounded-md transition">
                                <svg class="w-4 h-4 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Approve
                            </button>
                        </form>
                    @elseif($pembayaranAktivitasLain->status == 'approved')
                        <form action="{{ route('pembayaran-aktivitas-lain.mark-as-paid', $pembayaranAktivitasLain) }}" method="POST" class="inline-block">
                            @csrf
                            <button type="submit" onclick="return confirm('Tandai sebagai Paid?')" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium text-sm rounded-md transition">
                                <svg class="w-4 h-4 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                Tandai Paid
                            </button>
                        </form>
                    @endif
                @endcan

                @can('pembayaran-aktivitas-lain-delete')
                    @if($pembayaranAktivitasLain->status != 'paid')
                        <form action="{{ route('pembayaran-aktivitas-lain.destroy', $pembayaranAktivitasLain) }}" method="POST" class="inline-block">
                            @csrf
                            @method('DELETE')
                            <button type="submit" onclick="return confirm('Apakah Anda yakin ingin menghapus data ini?')" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-medium text-sm rounded-md transition">
                                <svg class="w-4 h-4 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                                Hapus
                            </button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
    function toggleEditJumlah() {
        const display = document.getElementById('jumlah-display').parentElement;
        const form = document.getElementById('edit-jumlah-form');
        
        if (form.classList.contains('hidden')) {
            form.classList.remove('hidden');
            display.classList.add('hidden');
        } else {
            form.classList.add('hidden');
            display.classList.remove('hidden');
        }
    }

    function toggleEditNomorAccurate() {
        const display = document.getElementById('nomor-accurate-display').parentElement;
        const form = document.getElementById('edit-nomor-accurate-form');
        
        if (form.classList.contains('hidden')) {
            form.classList.remove('hidden');
            display.classList.add('hidden');
        } else {
            form.classList.add('hidden');
            display.classList.remove('hidden');
        }
    }
</script>
@endpush

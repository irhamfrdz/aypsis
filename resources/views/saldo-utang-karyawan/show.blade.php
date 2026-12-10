@extends('layouts.app')

@section('title', 'Riwayat Utang ' . strtoupper($karyawan->nama_lengkap) . ' - AYPSIS')

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- Back Button & Title -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
        <div class="flex items-center space-x-4">
            <a href="{{ route('saldo-utang-karyawan.index') }}" class="w-10 h-10 bg-white border border-gray-200 rounded-xl flex items-center justify-center text-gray-500 hover:text-gray-900 shadow-sm transition-all duration-200">
                <i class="fas fa-arrow-left text-xs"></i>
            </a>
            <div>
                <h1 class="text-xl font-black text-gray-900 tracking-tight">Detail Riwayat Utang</h1>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-0.5">{{ strtoupper($karyawan->nama_lengkap) }} ({{ $karyawan->nik ?? 'TANPA NIK' }})</p>
            </div>
        </div>
        
        <!-- Big Balance Display -->
        @php
            $saldo = $karyawan->saldoUtang ? $karyawan->saldoUtang->saldo : 0;
            $isNegative = $saldo < 0;
        @endphp
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm px-6 py-4 flex items-center space-x-4">
            <div class="w-10 h-10 rounded-full {{ $isNegative ? 'bg-rose-50 border border-rose-100 text-rose-600' : 'bg-emerald-50 border border-emerald-100 text-emerald-600' }} flex items-center justify-center">
                <i class="fas fa-wallet text-sm"></i>
            </div>
            <div>
                <div class="text-[8px] font-black text-gray-400 uppercase tracking-widest">Saldo Utang Saat Ini</div>
                <div class="text-lg font-black {{ $isNegative ? 'text-rose-600' : 'text-emerald-600' }} font-mono">
                    {{ $isNegative ? '-' : '' }}Rp {{ number_format(abs($saldo), 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>

    <!-- History Table -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-xs font-black text-gray-900 uppercase tracking-wider">Mutasi Rekening Utang</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-50/75 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Tanggal</th>
                        <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Referensi</th>
                        <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Jenis Transaksi</th>
                        <th class="px-6 py-4 text-right text-[10px] font-black text-gray-400 uppercase tracking-widest">Nominal</th>
                        <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Keterangan</th>
                        <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($riwayat as $item)
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-4 text-xs text-gray-600">
                                {{ $item->tanggal->format('d/m/Y') }}
                            </td>
                            <td class="px-6 py-4 text-xs font-semibold text-gray-950">
                                {{ $item->referensi }}
                                <div class="mt-1 text-xs font-medium text-indigo-600">No. Accurate: {{ $item->nomor_accurate ?: '-' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                @if($item->tipe === 'penambahan')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-100 uppercase tracking-wider">
                                        Kredit (Utang Baru Karyawan)
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-100 uppercase tracking-wider">
                                        Debit (Pembayaran Utang Karyawan)
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right font-mono text-xs font-bold">
                                @if($item->tipe === 'penambahan')
                                    <span class="text-rose-600">+Rp {{ number_format($item->nominal, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-emerald-600">-Rp {{ number_format($item->nominal, 0, ',', '.') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-400">
                                {{ $item->keterangan ?? '-' }}
                                @if($item->nama_bank_karyawan || $item->no_rekening_karyawan)
                                    <div class="mt-2 text-gray-600"><strong>Bank Karyawan:</strong> {{ $item->nama_bank_karyawan ?: '-' }}<br><strong>No. Rekening:</strong> {{ $item->no_rekening_karyawan ?: '-' }}</div>
                                @endif
                                @if($item->bankCoa)
                                    <div class="mt-2 text-gray-600"><strong>Bank / Kas:</strong> {{ $item->bankCoa->nomor_akun }} — {{ $item->bankCoa->nama_akun }}</div>
                                @endif
                                @foreach($item->rincian_coa ?? [] as $account)
                                    <div class="mt-2 rounded-lg bg-gray-50 p-2 text-gray-600">
                                        <div class="font-semibold">{{ $account['nomor_akun'] }} — {{ $account['nama_akun'] }}</div>
                                        @if(isset($account['nominal']))
                                            <div>Nominal: Rp {{ number_format($account['nominal'], 2, ',', '.') }}</div>
                                        @endif
                                        <div class="whitespace-pre-wrap">Memo: {{ $account['memo'] ?: '-' }}</div>
                                    </div>
                                @endforeach
                            </td>
                            <td class="px-6 py-4">
                                @can('saldo-utang-karyawan-create')
                                    <a href="{{ route('saldo-utang-karyawan.transaksi.edit', ['karyawan' => $karyawan->id, 'transaksi' => $item->id]) }}" class="inline-flex items-center gap-2 whitespace-nowrap rounded-lg bg-amber-50 px-3 py-2 mb-2 text-xs font-semibold text-amber-700 hover:bg-amber-100" aria-label="Edit transaksi {{ $item->referensi }}"><i class="fas fa-pen" aria-hidden="true"></i>Edit</a>
                                @endcan
                                <a href="{{ route('saldo-utang-karyawan.print', ['karyawan' => $karyawan->id, 'transaksi' => $item->id]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 whitespace-nowrap rounded-lg bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100" aria-label="Cetak pranota {{ $item->referensi }}">
                                    <i class="fas fa-print" aria-hidden="true"></i>Cetak Pranota
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="w-12 h-12 bg-gray-50 rounded-full flex items-center justify-center border border-gray-100 mb-3">
                                        <i class="fas fa-file-invoice text-gray-400"></i>
                                    </div>
                                    <span class="text-xs text-gray-400 font-semibold">Belum ada riwayat transaksi utang</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($riwayat->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">
                {{ $riwayat->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Laporan '.$reportLabel)
@section('page_title', 'Laporan '.$reportLabel)

@section('content')
<div class="container mx-auto px-4 py-4">
    <div class="max-w-7xl mx-auto bg-white rounded-lg shadow-sm border border-gray-200">
        <!-- Header with Back Button Option -->
        <div class="p-4 border-b border-gray-200">
            <a href="{{ route($routePrefix.'.index') }}" class="inline-flex items-center text-sm font-medium text-indigo-600 hover:text-indigo-800 mb-2">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Kembali ke Pilih Periode
            </a>
        </div>
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 p-4 border-b border-gray-200">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">Laporan {{ $reportLabel }}</h1>
                <p class="text-xs text-gray-600 mt-1">Mutasi Transaksi Rekening: <span class="font-medium text-blue-700">{{ $accountName }}</span></p>
                @if($akunCoa)
                <button type="button" onclick="openTopupModal()" class="mt-3 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 shadow-sm transition-colors duration-200">
                    <svg class="-ml-1 mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                    Top Up Saldo
                </button>
                @endif
            </div>
            <div class="flex gap-4 text-sm">
                <a href="{{ route($routePrefix.'.export', request()->only(['start_date', 'end_date', 'search'])) }}" class="self-center whitespace-nowrap rounded-md bg-green-600 px-4 py-2 font-medium text-white hover:bg-green-700">
                    <i class="fas fa-file-excel mr-1"></i> Download Excel
                </a>
                <div class="text-center">
                    <div class="text-lg font-semibold text-gray-600">Rp {{ number_format($saldoAwal, 0, ',', '.') }}</div>
                    <div class="text-gray-500 text-xs">Saldo Awal</div>
                </div>
                <div class="text-center">
                    <div class="text-lg font-semibold text-green-600">Rp {{ number_format($totalDebit, 0, ',', '.') }}</div>
                    <div class="text-gray-500 text-xs">Pemasukan (Debit)</div>
                </div>
                <div class="text-center">
                    <div class="text-lg font-semibold text-red-600">Rp {{ number_format($totalKredit, 0, ',', '.') }}</div>
                    <div class="text-gray-500 text-xs">Pengeluaran (Kredit)</div>
                </div>
                <div class="text-center">
                    <div class="text-lg font-semibold text-blue-600">Rp {{ number_format($saldoAkhir, 0, ',', '.') }}</div>
                    <div class="text-gray-500 text-xs">Saldo Akhir</div>
                </div>
            </div>
        </div>

        <div class="p-4">
            @if(session('success'))
                <div class="mb-4 bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-md" role="alert">
                    <div class="flex items-center">
                        <span class="font-medium text-sm">{{ session('success') }}</span>
                    </div>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-md" role="alert">
                    <div class="flex items-center">
                        <span class="font-medium text-sm">{{ session('error') }}</span>
                    </div>
                </div>
            @endif

            @error('topup')
                <div role="alert" class="mb-4 rounded-md border-l-4 border-red-500 bg-red-100 p-4 text-sm font-medium text-red-700">{{ $message }}</div>
            @enderror

            @if(!$akunCoa)
                <div class="mb-4 bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 rounded-md" role="alert">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        <span class="font-medium">Peringatan:</span> Aku COA "{{ $accountName }}" tidak ditemukan dalam sistem database referensi!
                    </div>
                </div>
            @else
            <!-- Search and Filter -->
            <div class="mb-6 bg-gray-50 p-4 rounded-lg border border-gray-100">
                <form method="GET" action="{{ route($routePrefix.'.view') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Pencarian</label>
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="Cari keterangan / no referensi..."
                               class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Mulai</label>
                        <input type="date" name="start_date" value="{{ request('start_date') }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Akhir</label>
                        <input type="date" name="end_date" value="{{ request('end_date') }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
                            Cari
                        </button>
                        <a href="{{ route($routePrefix.'.view', ['start_date' => request('start_date'), 'end_date' => request('end_date')]) }}" class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 text-sm">
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto border border-gray-200 rounded-lg">
                <table class="min-w-[1120px] w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Tanggal
                            </th>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                No. Accurate
                            </th>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Keterangan
                            </th>
                            <th scope="col" class="min-w-[320px] px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Akun
                            </th>
                            <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Pemasukan
                            </th>
                            <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Pengeluaran
                            </th>
                            <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Saldo
                            </th>
                            @if(Auth::user()->isSuperAdmin())
                            <th scope="col" class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Aksi
                            </th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <!-- Initial Balance Row -->
                        <tr class="bg-gray-50">
                            <td class="px-4 py-3 text-sm font-medium text-gray-600" colspan="6">Saldo Sebelum Periode (Mulai)</td>
                            <td class="px-4 py-3 text-sm font-semibold text-gray-900 text-right">Rp {{ number_format($saldoAwal, 0, ',', '.') }}</td>
                            @if(Auth::user()->isSuperAdmin())
                            <td class="px-4 py-3 text-center">
                                @if(request('start_date'))
                                <button type="button" onclick="openEditSaldoModal({{ $saldoAwal }})" class="text-indigo-600 hover:text-indigo-900 p-1 rounded-full hover:bg-indigo-50 transition-colors duration-200" title="Ubah Saldo Sebelum Periode">
                                    <svg class="w-5 h-5 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
                                    </svg>
                                </button>
                                @endif
                            </td>
                            @endif
                        </tr>

                        @forelse($transactions as $trx)
                            <tr class="hover:bg-gray-50 transition-colors duration-150">
                                <td class="px-4 py-3 align-top whitespace-nowrap text-sm text-gray-900">
                                    {{ \Carbon\Carbon::parse($trx->tanggal_transaksi)->format('d/M/Y') }}
                                </td>
                                <td class="px-4 py-3 align-top whitespace-nowrap text-sm font-medium">
                                    @if($trx->nomor_accurate)
                                        <span class="text-blue-600">{{ $trx->nomor_accurate }}</span>
                                    @elseif($trx->nomor_referensi && $trx->nomor_referensi !== '-')
                                        <span class="text-gray-400 text-xs italic">{{ $trx->nomor_referensi }}</span>
                                    @else
                                        <span class="text-gray-300">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-top text-sm text-gray-700">
                                    {{ $trx->keterangan ?? '-' }}
                                </td>
                                <td class="px-4 py-3 align-top text-sm text-gray-700">
                                    @if(!empty($trx->rincian_akun_pembayaran))
                                        <details class="group">
                                            <summary class="flex cursor-pointer list-none items-center justify-between gap-2 rounded-md px-2 py-1.5 font-medium text-indigo-700 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                <span class="min-w-0 truncate">{{ $trx->rincian_akun_pembayaran[0]['nama_akun'] ?? 'Rincian akun' }}</span>
                                                <span class="flex-none rounded bg-indigo-100 px-1.5 py-0.5 text-xs">{{ count($trx->rincian_akun_pembayaran) }} akun</span>
                                                <svg class="h-4 w-4 flex-none transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6"/></svg>
                                            </summary>
                                            <div class="mt-2 divide-y divide-gray-100 rounded-md border border-gray-200 bg-gray-50 px-3">
                                                @foreach($trx->rincian_akun_pembayaran as $rincian)
                                                    <div class="py-2">
                                                        <div class="flex items-start justify-between gap-3">
                                                            <span class="min-w-0 break-words font-medium text-gray-800">@if(!empty($rincian['nomor_akun'])){{ $rincian['nomor_akun'] }} - @endif{{ $rincian['nama_akun'] }}</span>
                                                            <span class="flex-none whitespace-nowrap font-semibold text-gray-900">
                                                                @if(!empty($rincian['debit_kredit']))
                                                                    <span class="mr-1 text-xs {{ $rincian['debit_kredit'] === 'debit' ? 'text-green-700' : 'text-red-700' }}">{{ ucfirst($rincian['debit_kredit']) }}</span>
                                                                @endif
                                                                Rp {{ number_format($rincian['nominal'], 0, ',', '.') }}
                                                            </span>
                                                        </div>
                                                        @if(!empty($rincian['memo']))<p class="mt-1 break-words text-xs leading-5 text-gray-500">Memo: {{ $rincian['memo'] }}</p>@endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </details>
                                    @else
                                        {{ $trx->akun_pembayaran ?: '-' }}
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-top text-sm text-right font-medium text-green-600">
                                    @if($trx->debit > 0)
                                        Rp {{ number_format($trx->debit, 0, ',', '.') }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-top text-sm text-right font-medium text-red-600">
                                    @if($trx->kredit > 0)
                                        Rp {{ number_format($trx->kredit, 0, ',', '.') }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-top text-sm text-right font-semibold text-gray-900">
                                    Rp {{ number_format($trx->running_balance, 0, ',', '.') }}
                                </td>
                                @if(Auth::user()->isSuperAdmin())
                                <td class="px-4 py-3 align-top text-sm text-center">
                                    <div class="flex items-center justify-center gap-1">
                                    <form action="{{ route($routePrefix.'.swap', $trx->id) }}" method="POST" onsubmit="return confirm('Tukar posisi Pemasukan/Pengeluaran transaksi ini?')">
                                        @csrf
                                        <button type="submit" class="text-indigo-600 hover:text-indigo-900 p-1 rounded-full hover:bg-indigo-50 transition-colors duration-200" title="Tukar Pemasukan/Pengeluaran">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"></path>
                                            </svg>
                                        </button>
                                    </form>
                                    @if($routePrefix === 'report.kas-batam' && strtolower((string) Auth::user()->username) === 'kiky' && $trx->can_delete_topup)
                                        <form action="{{ route('report.kas-batam.topup.destroy', $trx->id) }}" method="POST" onsubmit="return confirm('Hapus top up ini? Jurnal top up akan dihapus dan saldo terkait disesuaikan. Tindakan ini tidak dapat dibatalkan.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-full p-1 text-red-600 transition-colors duration-200 hover:bg-red-50 hover:text-red-800 focus:outline-none focus:ring-2 focus:ring-red-500" title="Hapus Top Up" aria-label="Hapus top up {{ $trx->nomor_accurate ?: $trx->nomor_referensi }}">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m4 0V4a1 1 0 011-1h4a1 1 0 011 1v3M3 7h18m-8 4v6m-4-6v6"/></svg>
                                            </button>
                                        </form>
                                    @endif
                                    </div>
                                </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ Auth::user()->isSuperAdmin() ? 8 : 7 }}" class="px-4 py-8 whitespace-nowrap text-sm text-gray-500 text-center">
                                    Tidak ada transaksi kas pada periode yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- TOPUP MODAL -->
<div id="topupModal" class="fixed z-50 inset-0 overflow-y-auto hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <!-- Background overlay -->
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeTopupModal()"></div>

        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full">
            <form action="{{ route($routePrefix.'.topup') }}" method="POST">
                @csrf
                @isset($topupAccounts)<input type="hidden" name="_topup_batam" value="1">@endisset
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-green-100 sm:mx-0 sm:h-10 sm:w-10">
                            <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                            <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                Top Up Saldo {{ $reportLabel }}
                            </h3>
                            <div class="mt-2 text-sm text-gray-500 mb-4">
                                Masukkan detail mutasi masuk (Pemasukan) untuk rekening {{ $accountName }}.
                            </div>

                            <div class="space-y-4">
                                @if(isset($topupAccounts) && old('_topup_batam') && $errors->any())
                                    <div role="alert" class="rounded-md bg-red-50 p-3 text-left text-sm text-red-700"><ul class="list-disc pl-4">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                                @endif
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Transaksi <span class="text-red-500">*</span></label>
                                    <input type="date" name="tanggal" value="{{ old('tanggal', date('Y-m-d')) }}" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Total Nominal Top Up (Rp) <span class="text-red-500">*</span></label>
                                    <input type="number" name="nominal" value="{{ old('nominal') }}" min="1" step="0.01" placeholder="Contoh: 5000000" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                                </div>
                                @isset($topupAccounts)
                                    <div>
                                        <label for="topup-nomor-accurate" class="mb-1 block text-sm font-medium text-gray-700">Nomor Accurate (Opsional)</label>
                                        <input type="text" id="topup-nomor-accurate" name="nomor_accurate" value="{{ old('nomor_accurate') }}" maxlength="255" placeholder="Masukkan nomor Accurate..." class="w-full rounded-md border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                                    </div>
                                    <div>
                                        <label for="topup-akun-coa" class="mb-1 block text-sm font-medium text-gray-700">Akun Sumber (Kredit) <span class="text-red-500">*</span></label>
                                        <select required id="topup-akun-coa" name="akun_coa_id" class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                                            <option value="">Pilih akun</option>
                                            @foreach($topupAccounts as $account)
                                                <option value="{{ $account->id }}" @selected(old('akun_coa_id') == $account->id)>{{ $account->nomor_akun }} - {{ $account->nama_akun }}</option>
                                            @endforeach
                                        </select>
                                        <p class="mt-1 text-xs text-gray-500">Top up mendebit Kas Batam dan mengkredit akun sumber dengan nominal yang sama.</p>
                                    </div>
                                    <div>
                                        <label for="topup-memo" class="mb-1 block text-sm font-medium text-gray-700">Memo Akun (Opsional)</label>
                                        <textarea id="topup-memo" name="memo" rows="2" maxlength="255" placeholder="Tuliskan memo untuk akun ini..." class="w-full rounded-md border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">{{ old('memo') }}</textarea>
                                    </div>
                                @endisset
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Nomor Referensi (Opsional)</label>
                                    <input type="text" name="no_referensi" value="{{ old('no_referensi') }}" maxlength="255" placeholder="Ketik nomor referensi bank..." class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Keterangan Laporan <span class="text-red-500">*</span></label>
                                    <textarea name="keterangan" rows="2" placeholder="Tuliskan keterangan top-up di sini..." required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">{{ old('keterangan') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-green-600 text-base font-medium text-white hover:bg-green-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm transition-colors duration-200">
                        Simpan Top Up
                    </button>
                    <button type="button" onclick="closeTopupModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors duration-200">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EDIT SALDO MODAL -->
<div id="editSaldoModal" class="fixed z-50 inset-0 overflow-y-auto hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <!-- Background overlay -->
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeEditSaldoModal()"></div>

        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full">
            <form action="{{ route($routePrefix.'.update-starting-balance') }}" method="POST">
                @csrf
                <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                <input type="hidden" name="search" value="{{ request('search') }}">
                
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-indigo-100 sm:mx-0 sm:h-10 sm:w-10">
                            <svg class="h-6 w-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
                            </svg>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                            <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                Ubah Saldo Sebelum Periode (Mulai)
                            </h3>
                            <div class="mt-2 text-sm text-gray-500 mb-4">
                                Menyesuaikan saldo sebelum tanggal <strong class="text-gray-700">{{ request('start_date') ? \Carbon\Carbon::parse(request('start_date'))->format('d/M/Y') : '' }}</strong>.
                            </div>

                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Saldo Mulai Baru (Rp) <span class="text-red-500">*</span></label>
                                    <input type="number" id="input_saldo_awal" name="saldo_awal" step="any" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm transition-colors duration-200">
                        Simpan Perubahan
                    </button>
                    <button type="button" onclick="closeEditSaldoModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors duration-200">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openTopupModal() {
    document.getElementById('topupModal').classList.remove('hidden');
}

function closeTopupModal() {
    document.getElementById('topupModal').classList.add('hidden');
}

function openEditSaldoModal(currentSaldo) {
    document.getElementById('input_saldo_awal').value = currentSaldo;
    document.getElementById('editSaldoModal').classList.remove('hidden');
}

function closeEditSaldoModal() {
    document.getElementById('editSaldoModal').classList.add('hidden');
}
</script>
@endsection

@isset($topupAccounts)
@push('styles')
<style>
    #topupModal .select2-container .select2-selection--single { height: 40px; border: 1px solid #d1d5db; border-radius: 6px; }
    #topupModal .select2-container .select2-selection__rendered { line-height: 38px; padding-left: 12px; font-size: 14px; }
    #topupModal .select2-container .select2-selection__arrow { height: 38px; }
</style>
@endpush
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && window.jQuery.fn.select2) {
        window.jQuery('#topup-akun-coa').select2({
            width: '100%',
            dropdownParent: window.jQuery('#topupModal'),
            placeholder: 'Cari nomor atau nama akun...',
            minimumResultsForSearch: 0,
            language: { noResults: function () { return 'Akun tidak ditemukan'; } }
        });
    }
    @if(old('_topup_batam') && $errors->any())
        openTopupModal();
    @endif
});
</script>
@endpush
@endisset

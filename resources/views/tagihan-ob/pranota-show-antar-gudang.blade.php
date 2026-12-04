@extends('layouts.app')

@section('title', 'Detail Pranota OB Antar Gudang')

@section('content')
<div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8 pb-24">
    <div class="bg-white shadow-sm rounded-lg overflow-hidden border border-teal-100">
        {{-- Header --}}
        <div class="bg-teal-700 text-white px-6 py-4">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h5 class="text-lg font-bold flex items-center font-mono">
                        <i class="fas fa-file-invoice-dollar mr-2"></i>
                        {{ $pranota->nomor_pranota }}
                    </h5>
                    <p class="text-teal-100 text-xs mt-1">Detail invoice / pranota hasil pengelompokan tagihan antar gudang</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('pranota-ob-antar-gudang.print', $pranota->id) }}" target="_blank" class="bg-yellow-500 hover:bg-yellow-400 text-teal-950 px-4 py-2 rounded-md text-sm font-bold transition duration-150 ease-in-out">
                        <i class="fas fa-print mr-1"></i>
                        Cetak Pranota
                    </a>
                    <a href="{{ route('pranota-ob-antar-gudang.index') }}" class="bg-teal-600 hover:bg-teal-500 text-white border border-teal-500 px-4 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out">
                        <i class="fas fa-arrow-left mr-1"></i>
                        Kembali ke Daftar Pranota
                    </a>
                </div>
            </div>
        </div>

        <div class="p-6">
            @if (session('success'))
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-md mb-4" role="alert">
                    <div class="flex justify-between items-center">
                        <span>{{ session('success') }}</span>
                        <button type="button" class="text-green-500 hover:text-green-700" onclick="this.parentElement.parentElement.remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            @endif

            @if (session('error'))
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md mb-4" role="alert">
                    <div class="flex justify-between items-center">
                        <span>{{ session('error') }}</span>
                        <button type="button" class="text-red-500 hover:text-red-700" onclick="this.parentElement.parentElement.remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            @endif

            {{-- Info Cards Grid --}}
            @if($errors->any())
                <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
            @endif
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                {{-- Info Utama --}}
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-5">
                    <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Informasi Pranota</h3>
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span class="text-xs text-gray-500">Tanggal Pranota:</span>
                            @can('pembayaran-pranota-ob-antar-gudang-edit')
                                <form method="POST" action="{{ route('pranota-ob-antar-gudang.update-tanggal', $pranota->id) }}" class="flex flex-wrap items-center justify-end gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <label for="tanggal-pranota" class="sr-only">Tanggal Pranota</label>
                                    <input id="tanggal-pranota" type="date" name="tanggal_pranota" required value="{{ old('tanggal_pranota', $pranota->tanggal_pranota ? \Carbon\Carbon::parse($pranota->tanggal_pranota)->format('Y-m-d') : '') }}" class="h-9 rounded-md border border-gray-300 px-2 text-xs text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                                    <button type="submit" class="h-9 rounded-md bg-teal-600 px-3 text-xs font-semibold text-white hover:bg-teal-700">Simpan</button>
                                </form>
                            @else
                                <span class="text-xs font-semibold text-gray-900">{{ \Carbon\Carbon::parse($pranota->tanggal_pranota)->format('d/m/Y') }}</span>
                            @endcan
                        </div>
                        <div class="flex justify-between">
                            <span class="text-xs text-gray-500">Dibuat Pada:</span>
                            <span class="text-xs font-semibold text-gray-900">{{ $pranota->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-xs text-gray-500">Dibuat Oleh:</span>
                            <span class="text-xs font-semibold text-gray-900">{{ $pranota->creator->name ?? '-' }}</span>
                        </div>
                        <div class="flex justify-between items-center border-t border-gray-200 pt-2 mt-2">
                            <span class="text-xs text-gray-500">Status Pembayaran:</span>
                            <form action="{{ route('pranota-ob-antar-gudang.update-status', $pranota->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin mengubah status pembayaran pranota ini?')">
                                @csrf
                                @method('PATCH')
                                @if(($pranota->status_pembayaran ?? 'Belum Lunas') === 'Lunas')
                                    <button type="submit" name="status_pembayaran" value="Belum Lunas" class="inline-flex px-2 py-0.5 text-[10px] font-bold rounded-full bg-green-100 text-green-800 hover:bg-green-200 transition duration-150 cursor-pointer" title="Klik untuk ubah ke Belum Lunas">
                                        <i class="fas fa-check-circle mr-1"></i> Lunas
                                    </button>
                                @else
                                    <button type="submit" name="status_pembayaran" value="Lunas" class="inline-flex px-2 py-0.5 text-[10px] font-bold rounded-full bg-red-100 text-red-800 hover:bg-red-200 transition duration-150 cursor-pointer" title="Klik untuk ubah ke Lunas">
                                        <i class="fas fa-times-circle mr-1"></i> Belum Lunas
                                    </button>
                                @endif
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Keterangan --}}
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-5">
                    <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Catatan / Keterangan</h3>
                    <p class="text-xs text-gray-700 italic">
                        {{ $pranota->keterangan ?: 'Tidak ada catatan tambahan.' }}
                    </p>
                </div>

                {{-- Ringkasan Biaya --}}
                <div class="bg-teal-50 border border-teal-200 rounded-lg p-5">
                    <h3 class="text-xs font-bold text-teal-800 uppercase tracking-wider mb-3">Ringkasan Biaya</h3>
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span class="text-xs text-teal-700">Subtotal (Nominal):</span>
                            <span class="text-xs font-bold text-teal-900">Rp {{ number_format($pranota->nominal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-xs text-teal-700">Adjustment:</span>
                            <span class="text-xs font-bold {{ $pranota->adjustment >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                Rp {{ number_format($pranota->adjustment, 0, ',', '.') }}
                            </span>
                        </div>
                        @if($pranota->alasan_adjustment)
                            <div class="text-[10px] text-teal-600 italic bg-white/50 px-2 py-0.5 rounded border border-teal-100">
                                Alasan: {{ $pranota->alasan_adjustment }}
                            </div>
                        @endif
                        <div class="flex justify-between border-t border-teal-200 pt-2">
                            <span class="text-sm font-bold text-teal-800">Grand Total:</span>
                            <span class="text-sm font-extrabold text-teal-950">Rp {{ number_format($pranota->grand_total, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Table Kontainer --}}
            <h3 class="text-sm font-bold text-gray-900 mb-3 flex items-center">
                <i class="fas fa-cubes text-teal-600 mr-2"></i>
                Daftar Kontainer Terkait ({{ $pranota->items->sum(fn ($detail) => 1 + (filled($detail->tagihanOb?->nomor_kontainer_kedua) ? 1 : 0)) }} Kontainer)
            </h3>
            <div class="overflow-x-auto shadow ring-1 ring-black ring-opacity-5 rounded-lg">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">No</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Tanggal Tagihan</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">No. Kontainer</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Nama Supir</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Keterangan Rute</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Biaya</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach ($pranota->items as $index => $item)
                            @if($item->tagihanOb)
                                <tr class="hover:bg-teal-50/10 transition duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-900">{{ $index + 1 }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-900">{{ $item->tagihanOb->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-xs font-semibold font-mono text-gray-900">{{ $item->tagihanOb->nomor_kontainer }}@if(filled($item->tagihanOb->nomor_kontainer_kedua))<br>{{ $item->tagihanOb->nomor_kontainer_kedua }}@endif</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-900">{{ $item->tagihanOb->nama_supir }}</td>
                                    <td class="px-6 py-4 text-xs text-gray-900">{{ $item->tagihanOb->keterangan }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-xs">
                                        <span class="inline-flex px-2 py-0.5 text-[10px] font-semibold rounded-full {{ $item->tagihanOb->status_kontainer === 'full' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                            {{ ucfirst($item->tagihanOb->status_kontainer) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-xs text-right font-bold text-gray-900">
                                        Rp {{ number_format($item->tagihanOb->biaya, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @else
                                <tr>
                                    <td colspan="7" class="px-6 py-4 text-xs text-gray-400 italic">Data tagihan OB tidak ditemukan (mungkin telah dihapus)</td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

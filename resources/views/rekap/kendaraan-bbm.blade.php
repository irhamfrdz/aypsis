@extends(request()->ajax() ? 'rekap.bbm-popup' : 'layouts.app')

@section('title', 'Detail Transaksi BBM')
@section('page_title', 'Detail Transaksi BBM')

@section('content')
<style>
    .bbm-detail { padding: 24px; background: #f8fafc; color: #0f172a; }
    .bbm-hero { border-left: 4px solid #2563eb; padding: 4px 0 4px 16px; }
    .bbm-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin: 24px 0; }
    .bbm-stat { padding: 18px; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; }
    .bbm-stat dt { font-size: 12px; color: #64748b; font-weight: 500; }
    .bbm-stat dd { margin: 8px 0 0; font-size: 23px; font-weight: 700; letter-spacing: -0.5px; overflow-wrap: anywhere; }
    .bbm-stat small { font-size: 12px; font-weight: 400; color: #64748b; letter-spacing: 0; }
    .bbm-stat-cost { background: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }
    .bbm-period { display: inline-flex; gap: 8px; align-items: center; margin-top: 14px; padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; font-size: 12px; color: #475569; }
    .bbm-ledger { border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; overflow: hidden; }
    .bbm-ledger-title { padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; gap: 12px; align-items: center; }
    .bbm-ledger table { width: 100%; border-collapse: collapse; }
    .bbm-ledger th { background: #f1f5f9; font-size: 10px; letter-spacing: .06em; padding: 13px 16px; }
    .bbm-ledger td { padding: 16px; vertical-align: top; border-bottom: 1px solid #f1f5f9; font-size: 12px; }
    .bbm-ledger tbody tr:hover { background: #f8fafc; }
    .bbm-number { text-align: right; font-variant-numeric: tabular-nums; }
    .bbm-badge { display: inline-flex; align-items: center; gap: 6px; padding: 5px 9px; border-radius: 999px; white-space: nowrap; font-size: 10px; font-weight: 600; background: #f1f5f9; color: #475569; }
    .bbm-badge::before { content: ''; width: 5px; height: 5px; border-radius: 50%; background: currentColor; }
    .bbm-approved { background: #ecfdf5; color: #047857; }
    .bbm-pending { background: #fffbeb; color: #b45309; }
    .bbm-rejected { background: #fff1f2; color: #be123c; }
    @media(max-width: 640px) { .bbm-detail { padding: 16px; } .bbm-summary { grid-template-columns: 1fr; gap: 10px; } .bbm-stat { padding: 14px; } .bbm-stat dd { font-size: 20px; } }
</style>
<div class="bbm-detail">
    <div>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="bbm-hero">
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Riwayat Pengisian BBM · Batam</p>
                <h2 class="mt-1 text-2xl font-bold text-gray-900">{{ $mobil->nomor_polisi }}</h2>
                <p class="mt-1 text-sm text-gray-500">Sumber data Biaya Bensin · Mencakup semua status transaksi</p>
            </div>
            @unless(request()->ajax())
                <a href="{{ route('rekap-kendaraan.index', request()->only(['search', 'lokasi', 'start_date', 'end_date'])) }}" class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200">Kembali ke Rekap Kendaraan</a>
            @endunless
        </div>
        <p class="bbm-period"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Periode:
            {{ request('start_date') ? \Carbon\Carbon::parse(request('start_date'))->format('d/m/Y') : 'Awal' }}
            s/d {{ request('end_date') ? \Carbon\Carbon::parse(request('end_date'))->format('d/m/Y') : 'Seterusnya' }}
        </p>
        <dl class="bbm-summary">
            <div class="bbm-stat"><dt><i class="fas fa-receipt mr-2" aria-hidden="true"></i>Total Transaksi</dt><dd>{{ number_format($items->total(), 0, ',', '.') }} <small>kali pengisian</small></dd></div>
            <div class="bbm-stat"><dt><i class="fas fa-gas-pump mr-2" aria-hidden="true"></i>Total BBM</dt><dd>{{ number_format($summary->total_liter, 2, ',', '.') }} <small>liter</small></dd></div>
            <div class="bbm-stat bbm-stat-cost"><dt><i class="fas fa-wallet mr-2" aria-hidden="true"></i>Total Biaya</dt><dd><small>Rp</small> {{ number_format($summary->total_biaya, 0, ',', '.') }}</dd></div>
        </dl>
        <div class="bbm-ledger">
            <div class="bbm-ledger-title"><h3 class="text-sm font-semibold">Rincian Transaksi</h3><span class="text-xs text-gray-500">Terbaru lebih dahulu</span></div>
            <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs uppercase text-gray-600">
                    <tr>
                        @foreach(['No.', 'Nomor Transaksi', 'Tanggal', 'Supir', 'Liter', 'Biaya', 'Status', 'Keterangan'] as $label)
                            <th scope="col" class="whitespace-nowrap {{ in_array($label, ['Liter', 'Biaya']) ? 'bbm-number' : '' }}">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($items as $item)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">{{ $items->firstItem() + $loop->index }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-blue-700">{{ $item->nomor_transaksi }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $item->tanggal?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $item->supir->nama_lengkap ?? '-' }}</td>
                            <td class="bbm-number whitespace-nowrap">{{ number_format($item->liter, 2, ',', '.') }} L</td>
                            <td class="bbm-number whitespace-nowrap font-semibold">Rp {{ number_format($item->biaya, 0, ',', '.') }}</td>
                            <td><span class="bbm-badge {{ ['approved' => 'bbm-approved', 'pending' => 'bbm-pending', 'rejected' => 'bbm-rejected'][$item->status] ?? '' }}">{{ ['approved' => 'Disetujui', 'pending' => 'Menunggu', 'rejected' => 'Ditolak'][$item->status] ?? ($item->status ?: '-') }}</span></td>
                            <td class="px-4 py-3">{{ $item->keterangan ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-12 text-center text-gray-500">Tidak ada transaksi BBM pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
        <p class="mt-3 text-xs text-gray-500">Ringkasan dihitung dari seluruh transaksi dalam periode yang dipilih.</p>
        <div class="mt-4">{{ $items->links() }}</div>
    </div>
</div>
@endsection

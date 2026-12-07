<div class="mobil-fuel">
    <div class="mobil-fuel-heading">
        <div class="mobil-fuel-symbol"><i class="fas fa-gas-pump" aria-hidden="true"></i></div>
        <div><p class="mobil-fuel-eyebrow">RIWAYAT BBM KENDARAAN</p><h3 class="text-xl font-bold text-gray-900">{{ $mobil->nomor_polisi }}</h3><p class="mt-1 text-xs text-gray-500">Sumber Biaya Bensin · Semua status transaksi</p></div>
        <span class="mobil-fuel-location"><i class="fas fa-location-dot" aria-hidden="true"></i> {{ ['BTM' => 'Batam', 'JKT' => 'Jakarta'][$mobil->lokasi] ?? ($mobil->lokasi ?: '-') }}</span>
    </div>
    @if($errors->any())
        <div role="alert" class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif
    <div class="mobil-fuel-filter-box">
    <div class="mobil-fuel-filter-heading"><span><i class="fas fa-calendar-alt" aria-hidden="true"></i> Periode Pengisian</span><span>Kosongkan tanggal untuk seluruh periode</span></div>
    <form action="{{ route('master.mobil.show', $mobil->id) }}" method="GET" class="mobil-fuel-filters">
        <input type="hidden" name="tab" value="bbm">
        <div>
            <label for="bbm-start-date" class="mb-1 block text-xs font-medium text-gray-600">Tanggal Mulai</label>
            <input type="date" id="bbm-start-date" name="start_date" value="{{ request('start_date') }}" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
        </div>
        <div>
            <label for="bbm-end-date" class="mb-1 block text-xs font-medium text-gray-600">Tanggal Akhir</label>
            <input type="date" id="bbm-end-date" name="end_date" value="{{ request('end_date') }}" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
        </div>
        <button type="submit" class="mobil-fuel-apply"><i class="fas fa-filter" aria-hidden="true"></i> Terapkan Filter</button>
        <a href="{{ route('master.mobil.show', ['mobil' => $mobil->id, 'tab' => 'bbm']) }}" class="mobil-fuel-reset"><i class="fas fa-rotate-left" aria-hidden="true"></i> Reset</a>
    </form>
    </div>
    <dl class="mobil-fuel-summary">
        @foreach(['Total Pengisian' => number_format($bbmSummary->total_transaksi, 0, ',', '.').' kali', 'Total BBM' => number_format($bbmSummary->total_liter, 2, ',', '.').' liter', 'Total Biaya' => 'Rp '.number_format($bbmSummary->total_biaya, 0, ',', '.')] as $label => $value)
            <div class="mobil-fuel-stat {{ $loop->last ? 'mobil-fuel-stat-cost' : '' }}"><dt><i class="fas {{ ['fa-receipt', 'fa-gas-pump', 'fa-wallet'][$loop->index] }}" aria-hidden="true"></i> {{ $label }}</dt><dd>{{ $value }}</dd><p>{{ request('start_date') || request('end_date') ? 'Dalam periode yang dipilih' : 'Akumulasi seluruh periode' }}</p></div>
        @endforeach
    </dl>
    <div class="mobil-fuel-ledger">
        <div class="mobil-fuel-ledger-heading"><div><h4>Rincian Pengisian Bensin</h4><p>{{ $bbmItems->total() ? 'Menampilkan '.$bbmItems->firstItem().'–'.$bbmItems->lastItem().' dari '.$bbmItems->total().' transaksi' : 'Belum ada transaksi pada periode ini' }}</p></div><span><i class="fas fa-arrow-down-short-wide" aria-hidden="true"></i> Terbaru lebih dahulu</span></div>
        <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-100 text-left text-xs text-gray-600"><tr>
                @foreach(['No.', 'Nomor Transaksi', 'Tanggal', 'Supir', 'Liter', 'Biaya', 'Status', 'Keterangan'] as $label)
                    <th scope="col" class="whitespace-nowrap px-4 py-3 {{ in_array($label, ['Liter', 'Biaya']) ? 'text-right' : '' }}">{{ $label }}</th>
                @endforeach
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($bbmItems as $item)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">{{ $bbmItems->firstItem() + $loop->index }}</td>
                        <td class="whitespace-nowrap px-4 py-3 font-semibold text-blue-700">{{ $item->nomor_transaksi }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $item->tanggal?->format('d/m/Y') ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $item->supir->nama_lengkap ?? '-' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">{{ number_format($item->liter, 2, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">Rp {{ number_format($item->biaya, 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3"><span class="mobil-fuel-status {{ ['approved' => 'fuel-approved', 'pending' => 'fuel-pending', 'rejected' => 'fuel-rejected'][$item->status] ?? '' }}">{{ ['approved' => 'Disetujui', 'pending' => 'Menunggu', 'rejected' => 'Ditolak'][$item->status] ?? ($item->status ?: '-') }}</span></td>
                        <td class="px-4 py-3" style="min-width:160px; max-width:300px; overflow-wrap:anywhere;">{{ $item->keterangan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-12 text-center text-gray-500"><i class="fas fa-gas-pump" style="display:block;font-size:28px;color:#94a3b8;margin-bottom:14px;" aria-hidden="true"></i><p class="font-semibold text-gray-700">Belum ada pengisian bensin</p><p class="mt-2 text-xs">Tidak ada transaksi pada periode ini. Coba ubah rentang tanggal.</p></td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>
    <div class="mt-4">{{ $bbmItems->links() }}</div>
</div>

@push('styles')
<style>
    .mobil-fuel { padding: 24px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; }
    .mobil-fuel-heading { display: flex; align-items: center; gap: 14px; margin-bottom: 24px; }
    .mobil-fuel-symbol { display: flex; align-items: center; justify-content: center; width: 52px; height: 52px; flex-shrink: 0; border-radius: 14px; background: #dbeafe; color: #2563eb; font-size: 23px; }
    .mobil-fuel-eyebrow { font-size: 9px; font-weight: 700; letter-spacing: .12em; color: #64748b; margin-bottom: 4px; }
    .mobil-fuel-location { display: inline-flex; align-items: center; gap: 7px; margin-left: auto; padding: 7px 12px; border-radius: 8px; background: #f0fdfa; border: 1px solid #ccfbf1; color: #0f766e; font-size: 11px; font-weight: 600; }
    .mobil-fuel-filter-box { padding: 18px 20px; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; }
    .mobil-fuel-filter-heading { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; margin-bottom: 16px; font-size: 12px; font-weight: 600; color: #334155; }
    .mobil-fuel-filter-heading > span:last-child { color: #94a3b8; font-size: 11px; font-weight: 400; }
    .mobil-fuel-filter-heading i { margin-right: 6px; color: #2563eb; }
    .mobil-fuel-filters { display: grid; grid-template-columns: minmax(0,1fr) minmax(0,1fr) auto auto; gap: 12px; align-items: end; }
    .mobil-fuel-filters input[type=date] { width: 100%; min-width: 0; height: 40px; border: 1px solid #e2e8f0; background: #f8fafc; font-size: 12px; }
    .mobil-fuel-filters input:focus { outline: 2px solid #bfdbfe; outline-offset: 2px; }
    .mobil-fuel-apply, .mobil-fuel-reset { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 0 16px; height: 40px; border-radius: 8px; font-size: 12px; font-weight: 600; }
    .mobil-fuel-apply { color: #fff; background: #2563eb; } .mobil-fuel-apply:hover { background: #1d4ed8; }
    .mobil-fuel-reset { background: #f1f5f9; color: #475569; } .mobil-fuel-reset:hover { background: #e2e8f0; }
    .mobil-fuel-summary { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 16px; margin: 20px 0; }
    .mobil-fuel-stat { padding: 20px; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 2px 3px rgba(15,23,42,.02); }
    .mobil-fuel-stat dt { font-size: 12px; font-weight: 500; color: #64748b; } .mobil-fuel-stat dt i { margin-right: 6px; }
    .mobil-fuel-stat dd { margin-top: 12px; font-size: 24px; font-weight: 700; color: #0f172a; letter-spacing: -.5px; overflow-wrap: anywhere; font-variant-numeric: tabular-nums; }
    .mobil-fuel-stat p { margin-top: 6px; font-size: 10px; color: #94a3b8; }
    .mobil-fuel-stat-cost { background: #eff6ff; border-color: #bfdbfe; } .mobil-fuel-stat-cost dd { color: #1d4ed8; }
    .mobil-fuel-ledger { overflow: hidden; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; }
    .mobil-fuel-ledger-heading { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; padding: 18px 20px; }
    .mobil-fuel-ledger-heading h4 { font-size: 13px; font-weight: 600; color: #0f172a; } .mobil-fuel-ledger-heading p { margin-top: 4px; font-size: 10px; color: #94a3b8; } .mobil-fuel-ledger-heading > span { font-size: 10px; color: #64748b; }
    .mobil-fuel-ledger th { font-size: 10px; text-transform: uppercase; letter-spacing: .05em; background: #f1f5f9; padding: 13px 16px; }
    .mobil-fuel-ledger td { font-size: 12px; padding: 16px; vertical-align: top; font-variant-numeric: tabular-nums; }
    .mobil-fuel-status { display: inline-flex; align-items: center; gap: 6px; border-radius: 20px; padding: 5px 9px; font-size: 10px; font-weight: 600; background: #f1f5f9; color: #475569; }
    .mobil-fuel-status::before { content: ''; width: 5px; height: 5px; border-radius: 50%; background: currentColor; }
    .mobil-fuel-status.fuel-approved { background: #ecfdf5; color: #047857; } .mobil-fuel-status.fuel-pending { background: #fffbeb; color: #b45309; } .mobil-fuel-status.fuel-rejected { background: #fff1f2; color: #be123c; }
    @media(max-width:768px) { .mobil-fuel { padding: 16px; } .mobil-fuel-filters { grid-template-columns: repeat(2,minmax(0,1fr)); } .mobil-fuel-summary { grid-template-columns: 1fr; gap: 10px; } .mobil-fuel-stat dd { font-size: 22px; } }
    @media(max-width:480px) { .mobil-fuel-filters { grid-template-columns: 1fr; } .mobil-fuel-heading { flex-wrap: wrap; } .mobil-fuel-location { margin-left: 0; } }
</style>
@endpush

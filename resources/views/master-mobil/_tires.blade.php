<div class="mobil-fuel">
    <div class="mobil-fuel-heading">
        <div class="mobil-fuel-symbol"><i class="fas fa-circle" aria-hidden="true"></i></div>
        <div><p class="mobil-fuel-eyebrow">RIWAYAT PERGANTIAN BAN &amp; VELG</p><h3 class="text-xl font-bold text-gray-900">{{ $mobil->nomor_polisi }}</h3><p class="mt-1 text-xs text-gray-500">Sumber: Pemakaian Ban · Berdasarkan kendaraan yang menerima komponen</p></div>
    </div>
    @if($errors->any())
        <div role="alert" class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif
    <div class="mobil-fuel-filter-box">
        <div class="mobil-fuel-filter-heading"><span>Periode Pergantian</span><span>Kosongkan tanggal untuk seluruh periode</span></div>
        <form action="{{ route('master.mobil.show', $mobil->id) }}" method="GET" class="mobil-fuel-filters">
            <input type="hidden" name="tab" value="ban">
            <div>
                <label for="tire-component" class="mb-1 block text-xs text-gray-600">Jenis Komponen</label>
                <select id="tire-component" name="tire_component" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm" style="width:100%;height:40px;">
                    <option value="">Semua Ban &amp; Velg</option>
                    <optgroup label="Ban">
                        @foreach(['ban_all' => 'Semua Ban', 'ban' => 'Ban Luar', 'ban_dalam' => 'Ban Dalam', 'ban_perut' => 'Ban Perut'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('tire_component') === $value)>{{ $label }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Velg">
                        @foreach(['velg_all' => 'Semua Velg', 'ring_velg' => 'Ring Velg', 'velg_8' => 'Velg Lubang 8', 'velg_10' => 'Velg Lubang 10'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('tire_component') === $value)>{{ $label }}</option>
                        @endforeach
                    </optgroup>
                </select>
            </div>
            <div><label for="tire-start" class="mb-1 block text-xs text-gray-600">Tanggal Mulai</label><input type="date" id="tire-start" name="tire_start_date" value="{{ request('tire_start_date') }}" class="rounded-lg px-3 py-2"></div>
            <div><label for="tire-end" class="mb-1 block text-xs text-gray-600">Tanggal Akhir</label><input type="date" id="tire-end" name="tire_end_date" value="{{ request('tire_end_date') }}" class="rounded-lg px-3 py-2"></div>
            <button type="submit" class="mobil-fuel-apply">Terapkan Filter</button>
            <a href="{{ route('master.mobil.show', ['mobil' => $mobil->id, 'tab' => 'ban']) }}" class="mobil-fuel-reset">Reset</a>
        </form>
    </div>
    <dl class="mobil-fuel-summary">
        @foreach(['Transaksi Pergantian' => number_format($tireSummary->total_transaksi, 0, ',', '.').' transaksi', 'Ban Terpasang' => number_format($tireSummary->total_ban, 0, ',', '.').' unit', 'Velg Terpasang' => number_format($tireSummary->total_velg, 0, ',', '.').' unit'] as $label => $value)
            <div class="mobil-fuel-stat"><dt>{{ $label }}</dt><dd>{{ $value }}</dd><p>{{ $loop->index === 1 ? 'Ban luar, ban dalam, dan ban perut' : ($loop->index === 2 ? 'Velg dan ring velg' : 'Jumlah catatan pemakaian komponen') }}</p></div>
        @endforeach
    </dl>
    <div class="mobil-fuel-ledger">
        <div class="mobil-fuel-ledger-heading"><div><h4>Rincian Pergantian Ban &amp; Velg</h4><p>Diurutkan berdasarkan tanggal digunakan, terbaru lebih dahulu</p></div></div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead><tr>@foreach(['No.', 'Tanggal', 'No. Bukti', 'Komponen', 'Merek / Ukuran', 'No. Seri', 'Jumlah', 'Harga Satuan', 'Subtotal', 'Penerima', 'Keterangan'] as $label)<th scope="col" class="whitespace-nowrap {{ in_array($label, ['Harga Satuan', 'Subtotal']) ? 'text-right' : '' }}">{{ $label }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse($tireItems as $item)
                        <tr class="border-t border-gray-100 hover:bg-gray-50">
                            <td>{{ $tireItems->firstItem() + $loop->index }}</td>
                            <td class="whitespace-nowrap">{{ $item->tanggal_digunakan ? \Carbon\Carbon::parse($item->tanggal_digunakan)->format('d/m/Y') : '-' }}</td>
                            <td class="font-semibold text-blue-700">{{ $item->nomor_bukti_pakai ?: '-' }}</td>
                            <td>{{ ['ban' => 'Ban Luar', 'ban_dalam' => 'Ban Dalam', 'ban_perut' => 'Ban Perut', 'ring_velg' => 'Ring Velg', 'velg' => 'Velg'][$item->jenis_komponen] ?? $item->nama_barang }}</td>
                            <td>{{ $item->merk ?: '-' }} / {{ $item->ukuran ?: '-' }}</td>
                            <td>{{ $item->nomor_seri ?: '-' }}</td>
                            <td class="whitespace-nowrap font-semibold">{{ number_format($item->qty, 0, ',', '.') }} unit</td>
                            <td class="whitespace-nowrap text-right">{{ $item->harga_satuan !== null ? 'Rp '.number_format($item->harga_satuan, 0, ',', '.') : '—' }}</td>
                            <td class="whitespace-nowrap text-right font-semibold">{{ $item->subtotal !== null ? 'Rp '.number_format($item->subtotal, 0, ',', '.') : '—' }}</td>
                            <td>{{ $item->penerima_name ?: '-' }}</td>
                            <td style="min-width:160px;overflow-wrap:anywhere;">{{ $item->keterangan ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-gray-500">Tidak ada pergantian ban atau velg pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <p class="mt-3 text-xs text-gray-500">Harga satuan memakai harga beli pada data stok saat ini. Subtotal = jumlah × harga satuan. Harga yang belum tersedia ditampilkan “—”.</p>
    <div class="mt-4">{{ $tireItems->links() }}</div>
</div>

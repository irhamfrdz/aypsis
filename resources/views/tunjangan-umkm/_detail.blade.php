<details class="umkm-detail" data-detail-key="{{ $row['id'] }}-{{ $type }}">
    <summary aria-label="Lihat detail {{ $label }} {{ $row['nama'] }}">Lihat detail</summary>
    <div class="umkm-detail-panel" tabindex="0" aria-label="Rincian {{ $label }} {{ $row['nama'] }}">
    <table class="umkm-detail-table">
        <caption class="sr-only">Detail {{ $label }} {{ $row['nama'] }}</caption>
        <thead><tr><th scope="col">Tanggal</th><th scope="col">Nominal</th></tr></thead>
        <tbody>
            @forelse($row['details'][$type] as $detail)
                <tr>
                    <td>
                        @if($type !== 'total' && ($type !== 'ob' || isset($detail['ob_choice'])))
                            <label class="umkm-date-toggle">
                                <input type="checkbox" class="umkm-include-date" data-exclusion-key="{{ $row['id'] }}_{{ $type }}_{{ $detail['tanggal'] ?: 'undated' }}" @checked(!($detail['excluded'] ?? false)) aria-label="Sertakan {{ $label }} {{ $row['nama'] }} tanggal {{ $detail['tanggal'] ?: 'tanpa tanggal' }}">
                                <span>{{ $detail['tanggal'] ? \Carbon\Carbon::parse($detail['tanggal'])->format('d/m/Y') : '-' }}</span>
                            </label>
                        @else
                            {{ $detail['tanggal'] ? \Carbon\Carbon::parse($detail['tanggal'])->format('d/m/Y') : '-' }}
                        @endif
                        @if($type === 'ob' && isset($detail['ob_choice']))
                            <select class="umkm-ob-date-choice" data-choice-key="{{ $row['id'] }}_{{ $detail['tanggal'] }}" aria-label="Jenis OB {{ $row['nama'] }} tanggal {{ $detail['tanggal'] }}">
                                @foreach(['all' => 'Semua OB', 'reguler' => 'OB Reguler saja', 'muat' => 'OB Muat saja', 'bongkar' => 'OB Bongkar saja', 'antar_gudang' => 'OB Antar Gudang saja'] as $value => $option)
                                    <option value="{{ $value }}" @selected($detail['ob_choice'] === $value)>{{ $option }}</option>
                                @endforeach
                            </select>
                        @endif
                        @if(isset($detail['sumber']))
                            <span class="umkm-source {{ $detail['sumber'] === 'OB Antar Gudang' ? 'umkm-source-warehouse' : '' }}">{{ $detail['sumber'] }}</span>
                        @endif
                    </td>
                    <td class="{{ ($detail['excluded'] ?? false) ? 'umkm-excluded' : '' }}">
                        <span class="umkm-detail-amount">Rp{{ number_format($detail['nominal'], 2, ',', '.') }}</span>
                        @if($detail['excluded'] ?? false)<span class="umkm-excluded-note">Tidak dihitung</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="2">Tidak ada rincian.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
</details>

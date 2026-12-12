<section class="umkm-card">
    <div class="umkm-section-head">
        <div class="umkm-heading"><span class="umkm-step">03</span><div><h3>Hasil Tunjangan UMKM</h3><p>Tinjau rincian atau lepas centang tanggal yang tidak ingin dihitung.</p></div></div>
    </div>
    <div class="umkm-summary">
        <div class="umkm-summary-item umkm-summary-main"><div class="umkm-summary-label">Total tunjangan UMKM</div><div class="umkm-summary-value">Rp{{ number_format($rows->sum('total'), 2, ',', '.') }}</div></div>
        <div class="umkm-summary-item"><div class="umkm-summary-label">Karyawan</div><div class="umkm-summary-value">{{ number_format($rows->count(), 0, ',', '.') }}</div></div>
        <div class="umkm-summary-item"><div class="umkm-summary-label">Jumlah RIT</div><div class="umkm-summary-value">{{ number_format($rows->sum('jumlah_rit'), 0, ',', '.') }}</div></div>
        <div class="umkm-summary-item"><div class="umkm-summary-label">Jumlah OB</div><div class="umkm-summary-value">{{ number_format($rows->sum('jumlah_ob'), 0, ',', '.') }}</div></div>
    </div>
    <div class="umkm-result-periods">
        @foreach(['rit' => 'RIT', 'ob' => 'OB', 'uang_jalan' => 'Uang Jalan', 'bpjs' => 'BPJS'] as $component => $label)
            <span><strong>{{ $label }}</strong>{{ $ranges[$component]['start']->format('d/m/Y') }} – {{ $ranges[$component]['end']->format('d/m/Y') }}</span>
        @endforeach
    </div>
    <details class="umkm-method" data-detail-key="calculation-method">
        <summary>Rumus dan sumber perhitungan</summary>
        <p>Tunjangan UMKM = (jumlah RIT × Rp85.000) + Total OB + Uang Jalan + BPJS + BPJS BIAYA. RIT mengikuti Report Rit; OB reguler dan Antar Gudang mengikuti Tanggal OB; Uang Jalan mengikuti Report Ongkos Truk berdasarkan tanggal tanda terima; BPJS mengikuti tanggal pranota tersimpan. Mencakup semua status pembayaran.</p>
        <p>BPJS berisi JHT 2% (BIAYA). BPJS BIAYA berisi JKK 1% (TUNJ) + JKM (RP). Pilih jenis OB pada setiap tanggal melalui detail. Tanggal yang dilepas centangnya tidak dihitung. Pilihan berlaku selama halaman ini terbuka.</p>
    </details>
    <div class="umkm-table-wrap umkm-results-wrap">
        <table class="umkm-table umkm-results-table">
            <thead><tr>
                @foreach(['NIK', 'Nama Karyawan', 'Jumlah Rit', 'Tarif per Rit', 'Total RIT', 'Jumlah OB', 'Total OB', 'Total Uang Jalan', 'BPJS', 'BPJS BIAYA', 'Tunjangan UMKM'] as $label)
                    <th >{{ $label }}
                    </th>
                @endforeach
            </tr></thead>
            <tbody>
                @foreach($rows as $row)
                <tr>
                    <td >{{ $row['nik'] ?: '-' }}</td>
                    <td class="umkm-name">{{ $row['nama'] }}</td>
                    <td >{{ number_format($row['jumlah_rit'], 0, ',', '.') }}</td>
                    <td >Rp{{ number_format($row['tarif'], 0, ',', '.') }}</td>
                    <td >Rp{{ number_format($row['total_rit'], 0, ',', '.') }}
                        @include('tunjangan-umkm._detail', ['type' => 'rit', 'label' => 'Total RIT'])
                    </td>
                    <td >{{ number_format($row['jumlah_ob'], 0, ',', '.') }}</td>
                    <td >Rp{{ number_format($row['total_ob'], 2, ',', '.') }}
                        @if($row['jumlah_ob_antar_gudang'] > 0)
                            <span class="umkm-badge">Termasuk OB Antar Gudang ({{ $row['jumlah_ob_antar_gudang'] }})</span>
                        @endif
                        @include('tunjangan-umkm._detail', ['type' => 'ob', 'label' => 'Total OB'])
                    </td>
                    <td >Rp{{ number_format($row['total_uang_jalan'], 2, ',', '.') }}
                        @include('tunjangan-umkm._detail', ['type' => 'uang_jalan', 'label' => 'Total Uang Jalan'])
                    </td>
                    <td >Rp{{ number_format($row['total_bpjs'], 2, ',', '.') }}
                        @include('tunjangan-umkm._detail', ['type' => 'bpjs', 'label' => 'BPJS JHT 2% (BIAYA)'])
                    </td>
                    <td >Rp{{ number_format($row['total_bpjs_biaya'], 2, ',', '.') }}
                        @include('tunjangan-umkm._detail', ['type' => 'bpjs_biaya', 'label' => 'BPJS BIAYA JKK 1% (TUNJ) + JKM (RP)'])
                    </td>
                    <td >Rp{{ number_format($row['total'], 2, ',', '.') }}
                        @include('tunjangan-umkm._detail', ['type' => 'total', 'label' => 'Tunjangan UMKM'])
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot><tr>
                <td colspan="2" >Total</td>
                <td >{{ number_format($rows->sum('jumlah_rit'), 0, ',', '.') }}</td>
                <td></td>
                <td >Rp{{ number_format($rows->sum('total_rit'), 0, ',', '.') }}</td>
                <td >{{ number_format($rows->sum('jumlah_ob'), 0, ',', '.') }}</td>
                <td >Rp{{ number_format($rows->sum('total_ob'), 2, ',', '.') }}</td>
                <td >Rp{{ number_format($rows->sum('total_uang_jalan'), 2, ',', '.') }}</td>
                <td >Rp{{ number_format($rows->sum('total_bpjs'), 2, ',', '.') }}</td>
                <td >Rp{{ number_format($rows->sum('total_bpjs_biaya'), 2, ',', '.') }}</td>
                <td >Rp{{ number_format($rows->sum('total'), 2, ',', '.') }}</td>
            </tr></tfoot>
        </table>
    </div>
</section>

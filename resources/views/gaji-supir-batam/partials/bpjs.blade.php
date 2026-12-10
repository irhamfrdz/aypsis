<div style="break-inside: avoid; page-break-inside: avoid;">
    <div style="font-weight: bold; margin-bottom: 5px;">Rincian BPJS Supir :</div>
    <table class="rincian-table">
        <thead>
            <tr>
                <th>Komponen BPJS</th>
                <th>No. Pranota BPJS</th>
                <th class="text-right">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>JHT 2% (Hutang)</td>
                <td>{{ $bpjs['number'] ?: '-' }}</td>
                <td class="text-right font-bold">{{ $bpjs['amount'] === null ? '—' : 'Rp '.number_format((float) $bpjs['amount'], 2, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
    <p style="font-size: 9pt; margin-top: -15px; margin-bottom: 20px;">
        @if($bpjs['saved'])
            {{ $bpjs['amount'] === null ? 'Potongan BPJS belum diterapkan pada pranota gaji lama.' : 'Nominal BPJS yang diterapkan pada pranota gaji supir ini.' }}
        @else
            {{ $bpjs['number'] ? 'BPJS terbaru diperhitungkan dalam gaji bersih slip ini; nominal final disimpan saat pembuatan pranota gaji.' : 'Belum ada data pranota BPJS untuk supir ini.' }}
        @endif
    </p>
</div>

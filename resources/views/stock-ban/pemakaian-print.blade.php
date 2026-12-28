<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemakaian Ban - {{ $mobil->nomor_polisi ?: $mobil->no_kir }}</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            font-size: 11px;
            color: #000;
            margin: 20px;
            background: #fff;
        }
        .header-container {
            text-align: center;
            margin-bottom: 20px;
        }
        .company-name {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .report-title {
            font-size: 18px;
            font-weight: bold;
            color: #6b21a8; /* Purple to match the button */
            margin-bottom: 5px;
        }
        .report-period {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 15px;
        }
        .filter-text {
            text-align: right;
            font-size: 10px;
            margin-bottom: 5px;
        }
        .info-table {
            width: 100%;
            margin-bottom: 15px;
        }
        .info-table td {
            vertical-align: top;
            color: #5b21b6; /* Dark purple for info labels */
            font-weight: bold;
        }
        .info-table td.label-col {
            width: 120px;
        }
        .info-table td.value-col {
            width: auto;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table.data-table th, table.data-table td {
            padding: 6px 4px;
        }
        table.data-table th {
            color: #5b21b6;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            font-weight: bold;
            text-align: left;
        }
        table.data-table th.right, table.data-table td.right {
            text-align: right;
        }
        table.data-table th.center, table.data-table td.center {
            text-align: center;
        }
        table.data-table .row-separator {
            border-bottom: 1px solid #eee;
        }
        table.data-table .totals-row td {
            font-weight: bold;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            color: #5b21b6;
        }
        @media print {
            body {
                margin: 0;
            }
            @page {
                size: landscape;
                margin: 1cm;
            }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="header-container">
        <div class="company-name">AYPSIS</div>
        <div class="report-title">Rincian Pemakaian Stock Ban dan Barang Lainnya</div>
        <div class="report-period">Dari {{ \Carbon\Carbon::parse($filters['start_date'])->format('d M Y') }} ke {{ \Carbon\Carbon::parse($filters['end_date'])->format('d M Y') }}</div>
    </div>
    <p>Biaya berdasarkan harga beli stok saat ini. Setiap pemakaian ban dihitung 1 unit. Harga yang belum tercatat ditampilkan sebagai "-" dan tidak masuk total.</p>
    <div class="filter-text">Filter berdasarkan : Tanggal, Aktiva / Kendaraan</div>
    <table class="info-table">
        <tr><td class="label-col">Kategori Pemakai</td><td class="value-col">: Kendaraan</td></tr>
        <tr><td class="label-col">Nama Pemakai</td><td class="value-col">: {{ $mobil->nomor_polisi ?: $mobil->no_kir }}{{ $mobil->nama ? ' - ' . $mobil->nama : '' }}</td></tr>
    </table>
    <table class="data-table">
        <thead>
            <tr>
                @foreach(['Tanggal Pakai', 'Bukti Pakai', 'Tipe Ban', 'Kondisi / Siklus', 'Merek', 'Ukuran', 'Nomor Seri', 'Penerima', 'Harga Satuan', 'Total Biaya', 'Keterangan'] as $heading)
                    <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($items as $ban)
                <tr class="row-separator">
                    <td>{{ $ban->tanggal_digunakan?->format('d M Y') ?? '-' }}</td>
                    <td>{{ $ban->nomor_bukti_pakai ?: '-' }}</td>
                    <td>{{ $ban->nama_ban ?: '-' }}</td>
                    <td>
                        {{ $ban->kondisi ? ucfirst($ban->kondisi) : 'Belum tercatat' }}
                        @if($ban->jumlah_masak > 0)
                            (Kanisir ke-{{ $ban->jumlah_masak }})
                        @endif
                    </td>
                    <td>{{ $ban->merk ?: '-' }}</td>
                    <td>{{ $ban->ukuran ?: '-' }}</td>
                    <td>{{ $ban->nomor_seri ?: '-' }}</td>
                    <td>{{ $ban->penerima_name ?: '-' }}</td>
                    <td class="right">{{ $ban->harga_satuan === null ? '-' : 'Rp ' . number_format($ban->harga_satuan, 0, ',', '.') }}</td>
                    <td class="right">{{ $ban->total_biaya === null ? '-' : 'Rp ' . number_format($ban->total_biaya, 0, ',', '.') }}</td>
                    <td>{{ $ban->keterangan ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="11" class="center" style="padding: 20px;">Tidak ada transaksi pemakaian dalam periode ini.</td></tr>
            @endforelse
            <tr class="totals-row"><td colspan="11">TOTAL: {{ number_format($items->count(), 0, ',', '.') }} pemakaian ban</td></tr>
            <tr class="totals-row"><td colspan="9">TOTAL BIAYA BAN</td><td class="right">Rp {{ number_format($items->sum('total_biaya'), 0, ',', '.') }}</td><td></td></tr>
        </tbody>
    </table>
    @include('stock-ban._pemakaian-barang-lainnya', ['otherTotal' => $otherItems->count()])
</body>
</html>

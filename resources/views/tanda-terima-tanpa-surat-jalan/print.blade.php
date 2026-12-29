@php
    $number = $isLcl ? $receipt->nomor_tanda_terima : $receipt->no_tanda_terima;
    $sender = $isLcl ? $receipt->nama_pengirim : $receipt->pengirim;
    $recipient = $isLcl ? $receipt->nama_penerima : $receipt->penerima;
    $destination = $isLcl ? $receipt->tujuanPengiriman?->nama_tujuan : $receipt->tujuan_pengiriman;
    $items = $isLcl ? $receipt->items : $receipt->dimensiItems;
    if ($items->isEmpty()) {
        $items = collect([(object) [
            'nama_barang' => $receipt->nama_barang ?: $receipt->jenis_barang,
            'jumlah' => $receipt->jumlah_barang,
            'satuan' => $receipt->satuan_barang,
            'keterangan_barang' => $receipt->keterangan_barang,
        ]]);
    }
    $pages = $items->chunk(5);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tanda Terima {{ $number }}</title>
    <style>
        @page { size: 215mm 165mm; margin: 7mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #000; font: 11px Arial, sans-serif; background: #e5e7eb; }
        .toolbar { padding: 16px; text-align: center; font: 14px Arial, sans-serif; }
        button { padding: 8px 20px; cursor: pointer; }
        .sheet { width: 201mm; min-height: 151mm; padding: 0; margin: 0 auto 20px; background: white; }
        .header { display: grid; grid-template-columns: 32% 30% 38%; gap: 0; }
        .company { text-align: center; font-family: 'Times New Roman', serif; padding-top: 4mm; }
        .company strong { font-size: 14px; }
        h1 { margin: 5mm 0 2mm; font-size: 21px; }
        .number { font-size: 15px; font-weight: bold; overflow-wrap: anywhere; }
        .received { padding-left: 5mm; line-height: 1.8; }
        .line { min-height: 6mm; border-bottom: 1px dotted #777; overflow-wrap: anywhere; }
        .shipping { margin-top: 2mm; line-height: 1.8; }
        .shipping span { display: inline-block; width: 43mm; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 2mm; }
        th, td { padding: 2mm; border-left: 1px solid #000; border-right: 1px solid #000; overflow-wrap: anywhere; vertical-align: top; }
        th { border-top: 2px solid #000; border-bottom: 1px solid #000; font-weight: normal; letter-spacing: 1px; }
        th:first-child, td:first-child { border-left: 0; }
        th:last-child, td:last-child { border-right: 0; }
        .goods { height: 47mm; }
        .delivery td { height: 13mm; vertical-align: bottom; }
        tfoot td { border-top: 1px solid #000; border-bottom: 1px solid #000; }
        .footer { display: flex; justify-content: space-between; padding-top: 3mm; }
        .notice { width: 59%; font-size: 9px; }
        .notice strong { display: block; text-align: center; text-decoration: underline; margin-bottom: 1mm; }
        ol { margin: 0; padding-left: 4mm; }
        .signature { width: 35%; text-align: center; }
        .signature-line { margin: 18mm auto 0; width: 40mm; border-bottom: 1px solid #000; }
        .page-number { text-align: right; font-size: 9px; margin-top: 2mm; }
        @media print {
            body { background: white; }
            .toolbar { display: none; }
            .sheet { margin: 0; break-after: page; }
            .sheet:last-child { break-after: auto; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Cetak</button>
        <p>Kertas setengah folio (215 × 165 mm), skala 100%. Nonaktifkan header dan footer browser.</p>
    </div>
    @foreach($pages as $page)
        <section class="sheet">
            <div class="header">
                <div class="company">
                    Jasa Expedisi &amp; Angkutan<br>
                    <strong>PT. ALEXINDO YAKINPRIMA</strong><br>
                    Jl. Pluit Raya No. 8 Blok D No. 12, Jakarta 14440
                </div>
                <div><h1>TANDA TERIMA</h1><div class="number">NO. : {{ $number }}</div></div>
                <div class="received">
                    Jakarta, {{ $receipt->tanggal_tanda_terima?->format('d-m-Y') }}<br>
                    Telah terima dari:
                    <div class="line">{{ $sender }}</div>
                    <div class="line">{{ $receipt->alamat_pengirim }}</div>
                </div>
            </div>
            <div class="shipping">
                <div><span>Akan dikirim dengan kapal</span>: ______________________________</div>
                <div><span>Tgl. Berangkat</span>: ______________________________</div>
                <div><span>Tujuan</span>: {{ $destination }}</div>
            </div>
            <table>
                <colgroup><col style="width:17%"><col style="width:12%"><col style="width:43%"><col style="width:28%"></colgroup>
                <thead><tr><th>Merek/Code</th><th>Banyaknya</th><th>NAMA BARANG</th><th>Keterangan</th></tr></thead>
                <tbody class="goods">
                    @foreach($page as $item)
                        <tr>
                            <td></td>
                            <td>{{ $item->jumlah }} {{ $item->satuan }}</td>
                            <td>{{ $item->nama_barang }}</td>
                            <td>{{ $isLcl ? $item->keterangan_barang : $receipt->keterangan_barang }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tbody><tr class="delivery"><td></td><td></td><td>Dikirim kepada: <strong>{{ $recipient }}</strong><br>{{ $receipt->alamat_penerima }}</td><td></td></tr></tbody>
                <tfoot><tr><td>Jumlah Colli</td><td>{{ $page->sum('jumlah') }}</td><td></td><td></td></tr></tfoot>
            </table>
            <div class="footer">
                <div class="notice">
                    <strong>PERHATIAN!</strong>
                    Hal-hal yang di luar tanggung jawab Ekspedisi:
                    <ol>
                        <li>Terjadinya kecelakaan seperti kebakaran, tenggelamnya kapal dan sebagainya yang di luar kemampuan kami.</li>
                        <li>Terjadinya kekurangan/kerusakan barang karena packingnya tidak baik/kuat.</li>
                        <li>Terjadinya kekurangan/kerusakan dari isi barang tetapi packingnya dalam keadaan baik.</li>
                    </ol>
                </div>
                <div class="signature">Hormat kami,<div class="signature-line"></div></div>
            </div>
            @if($pages->count() > 1)<div class="page-number">Halaman {{ $loop->iteration }} / {{ $pages->count() }} · Colli keseluruhan: {{ $items->sum('jumlah') }}</div>@endif
        </section>
    @endforeach
</body>
</html>

@php
    $number = $isLcl ? $receipt->nomor_tanda_terima : $receipt->no_tanda_terima;
    $sender = $isLcl ? $receipt->nama_pengirim : $receipt->pengirim;
    $recipient = $isLcl ? $receipt->nama_penerima : $receipt->penerima;
    $destination = $isLcl ? $receipt->tujuanPengiriman?->nama_tujuan : $receipt->tujuan_pengiriman;
    $destinationKey = preg_replace('/[^a-z0-9]/', '', strtolower(trim($destination ?? '')));
    $destinationOption = match ($destinationKey) {
        'batam' => 'batam',
        'tanjungpinang', 'tjpinang', 'tpinang' => 'pinang',
        default => filled($destination) ? 'other' : null,
    };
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
        @page { size: 215mm 165mm; margin: 0; }
        * { box-sizing: border-box; }
        :root { --offset-x: 0mm; --offset-y: 0mm; }
        body { margin: 0; color: #000; font: 11px Arial, sans-serif; background: #e5e7eb; }
        .toolbar { padding: 16px; text-align: center; font-size: 14px; }
        .controls { display: flex; justify-content: center; flex-wrap: wrap; gap: 16px; align-items: center; }
        input[type=number] { width: 75px; padding: 6px; }
        button { padding: 8px 20px; cursor: pointer; }
        .sheet { position: relative; width: 215mm; height: 165mm; margin: 0 auto 20px; background: #fff; }
        .data { position: absolute; inset: 0; transform: translate(var(--offset-x), var(--offset-y)); }
        .field { position: absolute; overflow-wrap: anywhere; white-space: pre-line; line-height: 1.35; }
        .number { left: 102mm; top: 23mm; width: 32mm; font-size: 10px; display: none; }
        body.print-number .number { display: block; }
        .date { left: 157mm; top: 9mm; width: 48mm; }
        .sender { left: 139mm; top: 22mm; width: 65mm; }
        .sender-address { left: 139mm; top: 30mm; width: 65mm; font-size: 10px; }
        .destination { left: 101mm; top: 44mm; width: 32mm; font-size: 10px; }
        .destination-check { position: absolute; top: 44mm; width: 2.5mm; height: 2.5mm; }
        .destination-check::after { content: ''; position: absolute; left: 0.7mm; top: -0.4mm; width: 1.4mm; height: 2.8mm; border: solid #000; border-width: 0 0.45mm 0.45mm 0; transform: rotate(45deg); }
        .destination-batam { left: 55mm; }
        .destination-pinang { left: 72mm; }
        .destination-other { left: 95mm; }
        .items { position: absolute; left: 43mm; top: 59mm; width: 162mm; }
        .item { display: grid; grid-template-columns: 22mm 83mm 57mm; min-height: 9mm; break-inside: avoid; }
        .item > div { padding: 0 2mm; overflow-wrap: anywhere; white-space: pre-line; line-height: 1.35; }
        .recipient { left: 69mm; top: 113mm; width: 76mm; }
        .recipient-address { left: 69mm; top: 119mm; width: 76mm; font-size: 10px; }
        .total { left: 45mm; top: 130mm; width: 20mm; }
        @media print {
            body { background: white; }
            .toolbar { display: none; }
            .sheet { margin: 0; break-after: page; }
            .sheet:last-of-type { break-after: auto; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="controls">
            <button type="button" onclick="window.print()">Cetak pada form</button>
            <label>Geser kanan (mm) <input id="offset-x" type="number" min="-20" max="20" step="0.5" value="0"></label>
            <label>Geser bawah (mm) <input id="offset-y" type="number" min="-20" max="20" step="0.5" value="0"></label>
            <label><input id="print-number" type="checkbox"> Cetak nomor tanda terima</label>
        </div>
        <p>Form pre-printed 215 &times; 165 mm. Skala 100%, margin tidak ada, header/footer browser dimatikan.</p>
        <p>Hanya data yang dicetak. Nomor tidak dicetak kecuali dicentang karena form sudah bernomor.</p>
        <p>Uji pada kertas kosong terlebih dahulu. Nilai negatif menggeser ke kiri/atas. Pengaturan tersimpan di browser ini.</p>
    </div>
    @foreach($pages as $page)
        <section class="sheet" aria-label="Data tanda terima halaman {{ $loop->iteration }}">
            <div class="data">
                <div class="field number">{{ $number }}</div>
                <div class="field date">{{ $receipt->tanggal_tanda_terima?->format('d-m-Y') }}</div>
                <div class="field sender">{{ $sender }}</div>
                <div class="field sender-address">{{ $receipt->alamat_pengirim }}</div>
                @if($destinationOption)
                    <span class="destination-check destination-{{ $destinationOption }}" role="img" aria-label="Tujuan {{ $destination }}"></span>
                    @if($destinationOption === 'other')
                        <div class="field destination">{{ $destination }}</div>
                    @endif
                @endif
                <div class="items">
                    @foreach($page as $item)
                        <div class="item">
                            <div>{{ $item->jumlah }} {{ $item->satuan }}</div>
                            <div>{{ $item->nama_barang }}</div>
                            <div>{{ $isLcl ? $item->keterangan_barang : $receipt->keterangan_barang }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="field recipient">{{ $recipient }}</div>
                <div class="field recipient-address">{{ $receipt->alamat_penerima }}</div>
                <div class="field total">{{ $page->sum('jumlah') }}</div>
            </div>
        </section>
    @endforeach
    <script>
        const settingsKey = 'aypsis-receipt-preprinted-v1';
        const offsetX = document.getElementById('offset-x');
        const offsetY = document.getElementById('offset-y');
        const printNumber = document.getElementById('print-number');
        function offset(value) {
            const number = Number(value);
            return Number.isFinite(number) ? Math.max(-20, Math.min(20, number)) : 0;
        }
        function applySettings() {
            const settings = { x: offset(offsetX.value), y: offset(offsetY.value), number: printNumber.checked };
            document.documentElement.style.setProperty('--offset-x', settings.x + 'mm');
            document.documentElement.style.setProperty('--offset-y', settings.y + 'mm');
            document.body.classList.toggle('print-number', settings.number);
            try { localStorage.setItem(settingsKey, JSON.stringify(settings)); } catch (error) {}
        }
        try {
            const settings = JSON.parse(localStorage.getItem(settingsKey) || '{}');
            offsetX.value = offset(settings.x);
            offsetY.value = offset(settings.y);
            printNumber.checked = settings.number === true;
        } catch (error) {}
        [offsetX, offsetY, printNumber].forEach(input => input.addEventListener('input', applySettings));
        applySettings();
    </script>
</body>
</html>

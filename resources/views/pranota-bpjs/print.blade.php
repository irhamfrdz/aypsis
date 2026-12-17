<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Permohonan Transfer BPJS {{ $pranota->nomor_pranota }}</title>
    @include('pranota-bpjs.partials.print-styles')
</head>
<body>
    <div class="toolbar"><span>Pratinjau permohonan transfer · A4 potret</span><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
    @include('pranota-bpjs.partials.print-document')
</body>
</html>

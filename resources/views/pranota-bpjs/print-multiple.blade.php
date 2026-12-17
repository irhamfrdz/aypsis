<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gabungan {{ $pranotas->count() }} Pranota BPJS</title>
    @include('pranota-bpjs.partials.print-styles')
</head>
<body>
    <div class="toolbar"><span>Gabungan {{ $pranotas->count() }} pranota BPJS · satu dokumen permohonan transfer</span><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
    @include('pranota-bpjs.partials.print-document')
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak {{ $documents->count() }} Pranota BPJS</title>
    @include('pranota-bpjs.partials.print-styles')
    <style>@media print { .sheet + .sheet { break-before: page; page-break-before: always; } }</style>
</head>
<body>
    <div class="toolbar"><span>{{ $documents->count() }} pranota BPJS · setiap pranota mulai pada halaman baru</span><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
    @foreach($documents as $document)
        @include('pranota-bpjs.partials.print-document', $document)
    @endforeach
</body>
</html>

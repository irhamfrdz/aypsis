<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><title>Tagihan LOLO Batam Ver2 - {{ $tagihan->nomor_tagihan }}</title>
<style>
    @page { size: A4 landscape; margin: 12mm; }
    body { font: 12px Arial, sans-serif; color: #000; }
    table { width: 100%; border-collapse: collapse; margin: 16px 0; }
    td, th { padding: 6px; overflow-wrap: anywhere; }
    thead { display: table-header-group; }
    tr { break-inside: avoid; }
    .text-right { text-align: right; }
    .whitespace-pre-line { white-space: pre-line; }
    @media print { .no-print { display: none; } }
</style></head><body>
<button class="no-print" onclick="window.print()">Cetak</button>
<h2 style="text-align:center">TAGIHAN LOLO BATAM VER2</h2>
@include('tagihan-lolo-batam-v2._detail')
</body></html>

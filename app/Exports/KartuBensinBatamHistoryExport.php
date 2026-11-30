<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class KartuBensinBatamHistoryExport implements WithMultipleSheets
{
    public function __construct(private Collection $cards) {}

    public function sheets(): array
    {
        return $this->cards->values()->map(fn ($card, $index) => new KartuBensinBatamHistorySheet($card, $index + 1))->all();
    }
}

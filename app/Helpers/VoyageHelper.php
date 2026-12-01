<?php

namespace App\Helpers;

class VoyageHelper
{
    public static function newestFirst(array $voyages): array
    {
        $voyages = array_values(array_unique(array_filter(array_map(
            fn ($voyage) => strtoupper(trim((string) $voyage)), $voyages
        ), fn ($voyage) => $voyage !== '' && preg_replace('/\s+/', '', $voyage) !== 'AYP0004632')));

        usort($voyages, function ($a, $b) {
            if (($a === 'DOCK') !== ($b === 'DOCK')) {
                return $a === 'DOCK' ? 1 : -1;
            }
            $yearA = preg_match('/(\d{2})$/', $a, $matchesA) ? (int) $matchesA[1] : 0;
            $yearB = preg_match('/(\d{2})$/', $b, $matchesB) ? (int) $matchesB[1] : 0;

            return ($yearB <=> $yearA) ?: strcmp(strtolower($b), strtolower($a));
        });

        return $voyages;
    }
}

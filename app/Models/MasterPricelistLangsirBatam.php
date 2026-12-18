<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class MasterPricelistLangsirBatam extends Model
{
    use Auditable;

    protected $table = 'master_pricelist_langsir_batams';

    protected $fillable = ['mode', 'dari', 'ke', 'size', 'status_kontainer', 'tarif', 'status', 'keterangan', 'created_by', 'updated_by'];

    protected $casts = ['tarif' => 'integer'];

    public static function activeTariffs()
    {
        return static::where('status', 'aktif')->orderBy('id')->get(['mode', 'dari', 'ke', 'size', 'status_kontainer', 'tarif']);
    }

    public static function resolveTariff($tariffs, ?string $dari, ?string $ke, ?string $size, ?string $status, bool $ob, ?string $gudangTujuan = null): ?int
    {
        $dari = strtoupper(trim($dari ?? ''));
        $ke = strtoupper(trim($ke ?? ''));
        $size = preg_replace('/\s+/', '', strtoupper(trim($size ?? '')));
        if (ctype_digit($size)) {
            $size .= 'FT';
        }
        $status = strtoupper(trim($status ?? ''));
        $gudangTujuan = strtoupper(trim($gudangTujuan ?? ''));

        $matches = $tariffs->filter(function ($tariff) use ($dari, $ke, $size, $status, $ob, $gudangTujuan) {
            if ($tariff->mode !== ($ob ? 'OB' : 'RUTE') || ! in_array($tariff->size, [$size, '*'], true) || ! in_array($tariff->status_kontainer, [$status, '*'], true)) {
                return false;
            }
            if ($ob) {
                return true;
            }
            if ($tariff->dari === '*') {
                return in_array($tariff->ke, [$dari, $ke, $gudangTujuan], true);
            }

            return ($tariff->dari === $dari && $tariff->ke === $ke) || ($tariff->dari === $ke && $tariff->ke === $dari);
        });
        $match = $matches->sortByDesc(fn ($tariff) => ($tariff->dari === '*' && $tariff->ke === $gudangTujuan ? 8 : 0)
            + ($tariff->dari !== '*' ? 4 : 0) + ($tariff->size !== '*' ? 2 : 0) + ($tariff->status_kontainer !== '*' ? 1 : 0))->first();

        return $match?->tarif;
    }
}

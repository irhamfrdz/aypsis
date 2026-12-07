<?php

namespace App\Services;

class AmprahanCategoryService
{
    public static function suggest(string $name): ?string
    {
        // Service work takes precedence over the component mentioned in its name.
        foreach ([
            'jasa-perbaikan' => '/\b(tambal|bongkar\s*pasang|jasa|servis|service|ongkos|upah)\b/i',
            'ban-velg' => '/\b(ban|velg|veleg|selendang|flap)\b/i',
            'kelistrikan' => '/\b(aki|accu|lampu|kabel|socket|soket|sekering|sekring|relay|alternator|dinamo)\b/i',
            'oli-pelumas' => '/\b(oli|pelumas|grease|gemuk)\b/i',
        ] as $category => $pattern) {
            if (preg_match($pattern, $name)) {
                // Oil filters belong with engine parts, not consumable oil.
                if ($category === 'oli-pelumas' && preg_match('/\b(filter|saringan)\b/i', $name)) {
                    return 'mesin-filter';
                }
                return $category;
            }
        }
        return preg_match('/\b(filter|saringan|mesin|piston|injector|injektor|radiator)\b/i', $name) ? 'mesin-filter' : null;
    }
}

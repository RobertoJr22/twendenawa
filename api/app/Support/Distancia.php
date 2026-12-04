<?php

namespace App\Support;

/** Distância em linha recta entre dois pontos GPS (fórmula de Haversine). */
class Distancia
{
    private const RAIO_TERRA_METROS = 6_371_000;

    public static function metros(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return self::RAIO_TERRA_METROS * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}

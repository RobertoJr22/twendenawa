<?php

namespace App\Support;

/**
 * Normaliza números de telefone para o formato E.164 (+244XXXXXXXXX).
 * Aceita "923 456 789", "923456789", "244923456789", "+244 923-456-789", "00244…".
 */
class Telefone
{
    public const INDICATIVO_ANGOLA = '244';

    public static function normalizar(?string $numero): ?string
    {
        if ($numero === null || trim($numero) === '') {
            return null;
        }

        $digitos = preg_replace('/\D+/', '', $numero);
        $comMais = str_starts_with(trim($numero), '+');

        if (str_starts_with($digitos, '00')) {
            $digitos = substr($digitos, 2);
            $comMais = true;
        }

        // Número nacional angolano (9 dígitos, começa por 2 ou 9)
        if (! $comMais && strlen($digitos) === 9 && preg_match('/^[29]/', $digitos)) {
            $digitos = self::INDICATIVO_ANGOLA.$digitos;
        }

        return '+'.$digitos;
    }

    /** Válido se, depois de normalizado, tiver entre 8 e 15 dígitos (limite E.164). */
    public static function valido(?string $numero): bool
    {
        $normalizado = self::normalizar($numero);

        return $normalizado !== null && preg_match('/^\+\d{8,15}$/', $normalizado) === 1;
    }
}

<?php

namespace App\Enums;

enum EstadoViagem: string
{
    /** Aberta pelo motorista; a registar embarques, ainda não arrancou. */
    case Preparacao = 'preparacao';
    case EmCurso = 'em_curso';
    case Concluida = 'concluida';
    case Cancelada = 'cancelada';

    public function estaActiva(): bool
    {
        return $this === self::Preparacao || $this === self::EmCurso;
    }
}

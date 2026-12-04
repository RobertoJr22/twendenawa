<?php

namespace App\Enums;

/** Para que viagens do dia vale um aviso de ausência. */
enum TipoAusencia: string
{
    case Ida = 'ida';
    case Regresso = 'regresso';
    case DiaTodo = 'dia_todo';
}

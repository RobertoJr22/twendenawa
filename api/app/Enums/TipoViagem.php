<?php

namespace App\Enums;

enum TipoViagem: string
{
    /** Casa → escola */
    case Ida = 'ida';
    /** Escola → casa */
    case Regresso = 'regresso';
}

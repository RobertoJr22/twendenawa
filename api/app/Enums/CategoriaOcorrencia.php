<?php

namespace App\Enums;

enum CategoriaOcorrencia: string
{
    case Atraso = 'atraso';
    case Avaria = 'avaria';
    case Incidente = 'incidente';
    case Comportamento = 'comportamento';
    case Outro = 'outro';
}

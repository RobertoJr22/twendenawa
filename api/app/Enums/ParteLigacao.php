<?php

namespace App\Enums;

/** Que lado fez o pedido de ligação. */
enum ParteLigacao: string
{
    case Escola = 'escola';
    case Motorista = 'motorista';
    case Estudante = 'estudante';
    case Encarregado = 'encarregado';
}

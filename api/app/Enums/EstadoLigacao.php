<?php

namespace App\Enums;

/**
 * Estado de uma ligação entre duas partes (escola↔motorista, escola↔estudante,
 * encarregado↔estudante). Funciona como um pedido de amizade:
 * pendente → aceite | recusado | cancelado;  aceite → terminado.
 */
enum EstadoLigacao: string
{
    case Pendente = 'pendente';
    case Aceite = 'aceite';
    case Recusado = 'recusado';
    case Cancelado = 'cancelado';
    case Terminado = 'terminado';

    /** Estados em que a ligação ainda "ocupa" o par (não se pode pedir outra igual). */
    public static function abertos(): array
    {
        return [self::Pendente, self::Aceite];
    }

    public function estaAberta(): bool
    {
        return in_array($this, self::abertos(), true);
    }
}

<?php

namespace App\Enums;

/** Papel do utilizador na plataforma. */
enum Papel: string
{
    case Admin = 'admin';
    case GestorEscola = 'gestor_escola';
    case Motorista = 'motorista';
    case Estudante = 'estudante';
    case Encarregado = 'encarregado';

    /** Papéis que qualquer pessoa pode escolher no registo público. */
    public static function publicos(): array
    {
        return [self::Motorista, self::Estudante, self::Encarregado];
    }

    public function rotulo(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::GestorEscola => 'Gestor de escola',
            self::Motorista => 'Motorista',
            self::Estudante => 'Estudante',
            self::Encarregado => 'Encarregado de educação',
        };
    }
}

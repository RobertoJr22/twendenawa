<?php

namespace App\Enums;

use App\Models\EncarregadoEstudante;
use App\Models\EscolaMotorista;
use App\Models\Matricula;
use Illuminate\Database\Eloquent\Model;

/** As três relações que funcionam como "pedido de amizade". */
enum TipoLigacao: string
{
    case EscolaMotorista = 'escola_motorista';
    case Matricula = 'matricula';
    case EncarregadoEstudante = 'encarregado_estudante';

    /** @return class-string<Model> */
    public function modelo(): string
    {
        return match ($this) {
            self::EscolaMotorista => EscolaMotorista::class,
            self::Matricula => Matricula::class,
            self::EncarregadoEstudante => EncarregadoEstudante::class,
        };
    }

    /** Os dois lados da ligação. @return array{0: ParteLigacao, 1: ParteLigacao} */
    public function partes(): array
    {
        return match ($this) {
            self::EscolaMotorista => [ParteLigacao::Escola, ParteLigacao::Motorista],
            self::Matricula => [ParteLigacao::Escola, ParteLigacao::Estudante],
            self::EncarregadoEstudante => [ParteLigacao::Encarregado, ParteLigacao::Estudante],
        };
    }

    /** Relações a carregar para mostrar a ligação. */
    public function relacoes(): array
    {
        return match ($this) {
            self::EscolaMotorista => ['escola', 'motorista.user'],
            self::Matricula => ['escola', 'estudante.user', 'rota', 'paragem', 'turno'],
            self::EncarregadoEstudante => ['encarregado.user', 'estudante.user'],
        };
    }

    public function rotulo(): string
    {
        return match ($this) {
            self::EscolaMotorista => 'ligação escola–motorista',
            self::Matricula => 'matrícula',
            self::EncarregadoEstudante => 'ligação encarregado–estudante',
        };
    }

    public static function doModelo(Model $ligacao): self
    {
        return match (true) {
            $ligacao instanceof EscolaMotorista => self::EscolaMotorista,
            $ligacao instanceof Matricula => self::Matricula,
            $ligacao instanceof EncarregadoEstudante => self::EncarregadoEstudante,
        };
    }
}

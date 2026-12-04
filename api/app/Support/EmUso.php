<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

/**
 * Apagar um registo protegido por chaves estrangeiras (restrictOnDelete):
 * se a base de dados recusar por estar em uso, responde 409 em vez de 500.
 */
class EmUso
{
    public static function apagar(Model $modelo, string $mensagem): void
    {
        try {
            $modelo->delete();
        } catch (QueryException $e) {
            if (static::violaRestricao($e)) {
                abort(409, $mensagem);
            }
            throw $e;
        }
    }

    public static function violaRestricao(QueryException $e): bool
    {
        // SQLSTATE 23000 (MySQL/SQLite) ou 23503 (PostgreSQL): violação de integridade.
        return in_array((string) $e->getCode(), ['23000', '23503'], true)
            || str_contains($e->getMessage(), 'FOREIGN KEY constraint failed');
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Comum;

use App\Enums\Papel;
use App\Http\Controllers\Controller;
use App\Http\Resources\EscolaResumoResource;
use App\Http\Resources\UtilizadorPublicoResource;
use App\Models\Escola;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Encontrar com quem fazer uma ligação. Devolve só dados públicos e no máximo 10 resultados.
 *
 * @tags Pesquisa
 */
class PesquisaController extends Controller
{
    /**
     * Pesquisar utilizadores por username
     *
     * Procura pelo início do username (mínimo 3 caracteres). Só motoristas, estudantes e
     * encarregados activos; filtrar com `papel`.
     */
    public function utilizadores(Request $request): AnonymousResourceCollection
    {
        $dados = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:50'],
            'papel' => ['nullable', Rule::in(array_map(fn (Papel $p) => $p->value, Papel::publicos()))],
        ]);

        $termo = str_replace('%', '', mb_strtolower(ltrim($dados['username'], '@')));

        $utilizadores = User::query()
            ->where('ativo', true)
            ->whereIn('papel', Papel::publicos())
            ->when($dados['papel'] ?? null, fn ($q, $papel) => $q->where('papel', $papel))
            ->where('username', 'like', $termo.'%')
            ->whereKeyNot($request->user()->id)
            ->orderByRaw('length(username)')
            ->orderBy('username')
            ->limit(10)
            ->get();

        return UtilizadorPublicoResource::collection($utilizadores);
    }

    /**
     * Pesquisar escolas por nome
     *
     * Só escolas activas (mínimo 3 caracteres).
     */
    public function escolas(Request $request): AnonymousResourceCollection
    {
        $dados = $request->validate(['nome' => ['required', 'string', 'min:3', 'max:100']]);
        $termo = str_replace('%', '', $dados['nome']);

        $escolas = Escola::where('ativo', true)
            ->where('nome', 'like', '%'.$termo.'%')
            ->orderBy('nome')
            ->limit(10)
            ->get();

        return EscolaResumoResource::collection($escolas);
    }
}

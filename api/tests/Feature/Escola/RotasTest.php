<?php

use App\Models\Atribuicao;
use App\Models\Escola;
use App\Models\Matricula;
use App\Models\Paragem;
use App\Models\Rota;

beforeEach(function () {
    $this->escola = Escola::factory()->create();
    entrarComoGestor($this->escola);
    $this->base = "/api/v1/escolas/{$this->escola->id}/rotas";
});

function paragensDe(Rota $rota): array
{
    return $rota->paragens()->pluck('nome')->all();
}

function criarParagens(Rota $rota, array $nomes): array
{
    return collect($nomes)->values()->map(fn ($nome, $i) => Paragem::factory()->create([
        'rota_id' => $rota->id, 'ordem' => $i + 1, 'nome' => $nome,
    ])->id)->all();
}

it('cria uma rota com paragens pela ordem dada', function () {
    $this->postJson($this->base, [
        'nome' => 'Alvalade – Maianga',
        'descricao' => 'Percurso da manhã',
        'paragens' => [
            ['nome' => 'Largo', 'latitude' => -8.83, 'longitude' => 13.23],
            ['nome' => 'Mercado', 'latitude' => -8.84, 'longitude' => 13.24],
        ],
    ])
        ->assertCreated()
        ->assertJsonCount(2, 'data.paragens')
        ->assertJsonPath('data.paragens.0.ordem', 1)
        ->assertJsonPath('data.paragens.1.nome', 'Mercado');

    $this->getJson($this->base)->assertJsonPath('data.0.total_paragens', 2);
});

it('o nome da rota é único na escola', function () {
    Rota::factory()->create(['escola_id' => $this->escola->id, 'nome' => 'Talatona']);

    $this->postJson($this->base, ['nome' => 'Talatona'])
        ->assertJsonValidationErrors('nome')
        ->assertJsonPath('errors.nome.0', 'A escola já tem uma rota com este nome.');
});

it('insere uma paragem numa posição e as seguintes avançam', function () {
    $rota = Rota::factory()->create(['escola_id' => $this->escola->id]);
    criarParagens($rota, ['A', 'B', 'C']);

    $this->postJson("{$this->base}/{$rota->id}/paragens", [
        'nome' => 'Nova', 'latitude' => -8.8, 'longitude' => 13.2, 'ordem' => 2,
    ])->assertCreated()->assertJsonPath('data.ordem', 2);

    expect(paragensDe($rota))->toBe(['A', 'Nova', 'B', 'C']);

    $this->postJson("{$this->base}/{$rota->id}/paragens", ['nome' => 'Fim', 'latitude' => -8.8, 'longitude' => 13.2])
        ->assertJsonPath('data.ordem', 5);
});

it('reordena as paragens e exige a lista completa', function () {
    $rota = Rota::factory()->create(['escola_id' => $this->escola->id]);
    [$a, $b, $c] = criarParagens($rota, ['A', 'B', 'C']);

    $this->postJson("{$this->base}/{$rota->id}/paragens/ordenar", ['ids' => [$c, $a, $b]])
        ->assertOk()
        ->assertJsonPath('data.0.nome', 'C')
        ->assertJsonPath('data.0.ordem', 1);
    expect(paragensDe($rota))->toBe(['C', 'A', 'B']);

    $this->postJson("{$this->base}/{$rota->id}/paragens/ordenar", ['ids' => [$a, $b]])
        ->assertJsonValidationErrors('ids');
});

it('apagar uma paragem fecha o buraco na ordem', function () {
    $rota = Rota::factory()->create(['escola_id' => $this->escola->id]);
    [, $b] = criarParagens($rota, ['A', 'B', 'C']);

    $this->deleteJson("{$this->base}/{$rota->id}/paragens/{$b}")->assertNoContent();

    expect($rota->paragens()->pluck('ordem', 'nome')->all())->toBe(['A' => 1, 'C' => 2]);
});

it('não apaga uma paragem com estudantes matriculados', function () {
    $rota = Rota::factory()->create(['escola_id' => $this->escola->id]);
    [$a] = criarParagens($rota, ['A']);
    Matricula::factory()->aceite()->create(['escola_id' => $this->escola->id, 'rota_id' => $rota->id, 'paragem_id' => $a]);

    $this->deleteJson("{$this->base}/{$rota->id}/paragens/{$a}")->assertStatus(409);
});

it('apaga uma rota livre (soft delete) e recusa uma rota em serviço', function () {
    $livre = Rota::factory()->create(['escola_id' => $this->escola->id]);
    $this->deleteJson("{$this->base}/{$livre->id}")->assertNoContent();
    expect(Rota::withTrashed()->find($livre->id)->trashed())->toBeTrue();

    $atribuicao = Atribuicao::factory()->create(['escola_id' => $this->escola->id]);
    $this->deleteJson("{$this->base}/{$atribuicao->rota_id}")->assertStatus(409);
});

it('uma paragem de outra rota não é encontrada nesta', function () {
    $rota = Rota::factory()->create(['escola_id' => $this->escola->id]);
    $outra = Rota::factory()->create(['escola_id' => $this->escola->id]);
    [$p] = criarParagens($outra, ['A']);

    $this->patchJson("{$this->base}/{$rota->id}/paragens/{$p}", ['nome' => 'Z'])->assertNotFound();
});

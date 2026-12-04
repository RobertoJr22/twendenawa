<?php

use App\Models\Atribuicao;
use App\Models\Escola;
use App\Models\EscolaMotorista;
use App\Models\Motorista;
use App\Models\Rota;
use App\Models\Turno;
use App\Models\Veiculo;
use App\Models\Viagem;

beforeEach(function () {
    $this->escola = Escola::factory()->create();
    entrarComoGestor($this->escola);
    $this->motorista = Motorista::factory()->create(['carta_validade' => now()->addYear()]);
    EscolaMotorista::factory()->aceite()->create(['escola_id' => $this->escola->id, 'motorista_id' => $this->motorista->id]);
    $this->dados = fn (array $extra = []) => $extra + [
        'motorista_id' => $this->motorista->id,
        'veiculo_id' => Veiculo::factory()->create(['escola_id' => $this->escola->id])->id,
        'rota_id' => Rota::factory()->create(['escola_id' => $this->escola->id])->id,
        'turno_id' => Turno::factory()->create(['escola_id' => $this->escola->id])->id,
    ];
    $this->base = "/api/v1/escolas/{$this->escola->id}/atribuicoes";
});

it('atribui veículo, rota e turno a um motorista ligado', function () {
    $this->postJson($this->base, ($this->dados)())
        ->assertCreated()
        ->assertJsonPath('data.activa', true)
        ->assertJsonPath('data.motorista.id', $this->motorista->id)
        ->assertJsonPath('data.inicio', today()->toDateString());

    $this->getJson("/api/v1/escolas/{$this->escola->id}/motoristas")
        ->assertJsonPath('data.0.atribuicao.veiculo_id', Atribuicao::first()->veiculo_id);
});

it('recusa motorista não ligado, carta expirada e recursos de outra escola', function () {
    $alheio = Motorista::factory()->create();
    $this->postJson($this->base, ($this->dados)(['motorista_id' => $alheio->id]))->assertJsonValidationErrors('motorista_id');

    $this->motorista->update(['carta_validade' => now()->subDay()]);
    $this->postJson($this->base, ($this->dados)())->assertJsonValidationErrors('motorista_id');
    $this->motorista->update(['carta_validade' => now()->addYear()]);

    $this->postJson($this->base, ($this->dados)(['veiculo_id' => Veiculo::factory()->create()->id]))
        ->assertJsonValidationErrors('veiculo_id');
});

it('um motorista só tem uma atribuição activa e o veículo só uma por turno', function () {
    $dados = ($this->dados)();
    $this->postJson($this->base, $dados)->assertCreated();
    $this->postJson($this->base, ($this->dados)())->assertStatus(409);

    $outro = Motorista::factory()->create(['carta_validade' => now()->addYear()]);
    EscolaMotorista::factory()->aceite()->create(['escola_id' => $this->escola->id, 'motorista_id' => $outro->id]);
    $this->postJson($this->base, ['motorista_id' => $outro->id] + $dados)
        ->assertStatus(409)
        ->assertJsonPath('message', 'O veículo já está atribuído a outro motorista neste turno.');
});

it('termina a atribuição, mas não com uma viagem aberta', function () {
    $atribuicao = Atribuicao::factory()->create(['escola_id' => $this->escola->id, 'motorista_id' => $this->motorista->id]);
    $viagem = Viagem::factory()->create(['atribuicao_id' => $atribuicao->id]);

    $this->postJson("{$this->base}/{$atribuicao->id}/terminar")->assertStatus(409);

    $viagem->update(['estado' => 'concluida']);
    $this->postJson("{$this->base}/{$atribuicao->id}/terminar")->assertOk()->assertJsonPath('data.activa', false);
    $this->postJson("{$this->base}/{$atribuicao->id}/terminar")->assertStatus(409);

    $this->getJson($this->base)->assertJsonCount(0, 'data');
    $this->getJson("{$this->base}?todas=1")->assertJsonCount(1, 'data');
});

it('a atribuição de outra escola não é encontrada', function () {
    $alheia = Atribuicao::factory()->create();

    $this->getJson("{$this->base}/{$alheia->id}")->assertNotFound();
});

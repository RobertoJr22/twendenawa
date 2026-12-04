<?php

use App\Models\Atribuicao;
use App\Models\Escola;
use App\Models\Modelo;
use App\Models\Veiculo;

beforeEach(function () {
    $this->escola = Escola::factory()->create();
    entrarComoGestor($this->escola);
    $this->base = "/api/v1/escolas/{$this->escola->id}/veiculos";
});

it('regista um veículo normalizando a matrícula', function () {
    $modelo = Modelo::factory()->create();

    $this->postJson($this->base, [
        'modelo_id' => $modelo->id,
        'matricula' => 'ld 01 23 ab',
        'capacidade' => 18,
        'cor' => 'Branco',
    ])
        ->assertCreated()
        ->assertJsonPath('data.matricula', 'LD-01-23-AB')
        ->assertJsonPath('data.modelo.id', $modelo->id)
        ->assertJsonPath('data.modelo.marca.id', $modelo->marca_id);
});

it('a matrícula é única em toda a plataforma', function () {
    Veiculo::factory()->create(['matricula' => 'LD-99-99-ZZ']);

    $this->postJson($this->base, [
        'modelo_id' => Modelo::factory()->create()->id,
        'matricula' => 'LD-99-99-ZZ',
        'capacidade' => 15,
    ])->assertJsonValidationErrors('matricula');
});

it('mostra se o veículo está em serviço e recusa apagá-lo nesse caso', function () {
    $atribuicao = Atribuicao::factory()->create(['escola_id' => $this->escola->id]);
    $livre = Veiculo::factory()->create(['escola_id' => $this->escola->id]);

    $this->getJson("{$this->base}/{$atribuicao->veiculo_id}")->assertJsonPath('data.em_servico', true);
    $this->deleteJson("{$this->base}/{$atribuicao->veiculo_id}")->assertStatus(409);

    $this->deleteJson("{$this->base}/{$livre->id}")->assertNoContent();
    expect(Veiculo::find($livre->id))->toBeNull();
});

it('actualiza capacidade e estado', function () {
    $veiculo = Veiculo::factory()->create(['escola_id' => $this->escola->id]);

    $this->patchJson("{$this->base}/{$veiculo->id}", ['capacidade' => 25, 'ativo' => false])
        ->assertOk()
        ->assertJsonPath('data.capacidade', 25)
        ->assertJsonPath('data.ativo', false);
});

<?php

use App\Models\Escola;
use App\Models\User;

it('o gestor vê e actualiza os dados da sua escola', function () {
    $escola = Escola::factory()->create();
    entrarComoGestor($escola);

    $this->getJson("/api/v1/escolas/{$escola->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $escola->id)
        ->assertJsonStructure(['data' => ['localizacao' => ['bairro', 'distrito', 'municipio'], 'gestores', 'totais']]);

    $this->patchJson("/api/v1/escolas/{$escola->id}", ['telefone' => '912 000 111', 'morada' => 'Rua Nova'])
        ->assertOk()
        ->assertJsonPath('data.telefone', '+244912000111')
        ->assertJsonPath('data.morada', 'Rua Nova');
});

it('o gestor não pode activar/desactivar a própria escola', function () {
    $escola = Escola::factory()->create();
    entrarComoGestor($escola);

    $this->patchJson("/api/v1/escolas/{$escola->id}", ['ativo' => false])->assertOk();
    expect($escola->fresh()->ativo)->toBeTrue();
});

it('o gestor acrescenta outro gestor à escola', function () {
    $escola = Escola::factory()->create();
    entrarComoGestor($escola);

    $this->postJson("/api/v1/escolas/{$escola->id}/gestores", [
        'nome' => 'Carlos Domingos',
        'email' => 'carlos@escola.test',
        'password' => 'segredo123',
        'cargo' => 'Secretário',
    ])->assertCreated()->assertJsonPath('data.cargo', 'Secretário');

    $this->getJson("/api/v1/escolas/{$escola->id}/gestores")->assertJsonCount(2, 'data');
    expect(User::where('email', 'carlos@escola.test')->first()->geresEscola($escola->id))->toBeTrue();
});

it('remove um gestor mas nunca o último', function () {
    $escola = Escola::factory()->create();
    $eu = entrarComoGestor($escola);
    $outro = User::factory()->gestor()->create();
    $escola->gestores()->attach($outro->id);

    $this->deleteJson("/api/v1/escolas/{$escola->id}/gestores/{$outro->id}")->assertNoContent();
    expect(User::find($outro->id))->toBeNull();

    $this->deleteJson("/api/v1/escolas/{$escola->id}/gestores/{$eu->id}")
        ->assertUnprocessable()
        ->assertJsonPath('message', 'A escola tem de ter pelo menos um gestor.');
});

it('não remove gestores de outra escola', function () {
    $escola = Escola::factory()->create();
    entrarComoGestor($escola);
    $alheio = User::factory()->gestor()->create();
    Escola::factory()->create()->gestores()->attach($alheio->id);

    $this->deleteJson("/api/v1/escolas/{$escola->id}/gestores/{$alheio->id}")->assertNotFound();
});

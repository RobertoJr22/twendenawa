<?php

use App\Enums\Papel;
use App\Models\Motorista;
use App\Models\User;

it('lista utilizadores filtrando por papel e pesquisa', function () {
    entrarComoAdmin();
    User::factory()->papel(Papel::Motorista)->create(['nome' => 'Pedro Motorista']);
    User::factory()->papel(Papel::Encarregado)->create(['nome' => 'Paula Encarregada']);

    $this->getJson('/api/v1/admin/utilizadores?papel=motorista')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nome', 'Pedro Motorista');

    $this->getJson('/api/v1/admin/utilizadores?pesquisa=paula')
        ->assertJsonCount(1, 'data');

    $this->getJson('/api/v1/admin/utilizadores?papel=inventado')->assertUnprocessable();
});

it('mostra o utilizador com o perfil do papel', function () {
    entrarComoAdmin();
    $motorista = Motorista::factory()->create();

    $this->getJson("/api/v1/admin/utilizadores/{$motorista->user_id}")
        ->assertOk()
        ->assertJsonPath('data.motorista.bi', $motorista->bi);
});

it('desactivar uma conta termina as sessões dela', function () {
    entrarComoAdmin();
    $utilizador = User::factory()->create();
    $utilizador->createToken('web');

    $this->patchJson("/api/v1/admin/utilizadores/{$utilizador->id}/estado", ['ativo' => false])
        ->assertOk()
        ->assertJsonPath('data.ativo', false);

    expect($utilizador->tokens()->count())->toBe(0);
});

it('o admin não pode desactivar a própria conta', function () {
    $admin = entrarComoAdmin();

    $this->patchJson("/api/v1/admin/utilizadores/{$admin->id}/estado", ['ativo' => false])
        ->assertUnprocessable();
    expect($admin->fresh()->ativo)->toBeTrue();
});

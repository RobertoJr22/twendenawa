<?php

use App\Enums\Papel;
use App\Models\Escola;
use App\Models\Motorista;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('pesquisa utilizadores pelo início do username, só com dados públicos', function () {
    $motorista = Motorista::factory()->create();
    $motorista->user->update(['username' => 'paulo.ngola']);
    User::factory()->admin()->create(['username' => 'paulo.admin']);
    User::factory()->papel(Papel::Encarregado)->inactivo()->create(['username' => 'paulo.inactivo']);
    entrarComoGestor();

    $this->getJson('/api/v1/pesquisa/utilizadores?username=@paulo')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.username', 'paulo.ngola')
        ->assertJsonMissingPath('data.0.email')
        ->assertJsonMissingPath('data.0.telefone');

    $this->getJson('/api/v1/pesquisa/utilizadores?username=pa')->assertJsonValidationErrors('username');
});

it('pesquisa escolas activas pelo nome', function () {
    Escola::factory()->create(['nome' => 'Colégio Girassol']);
    Escola::factory()->create(['nome' => 'Colégio Girafa', 'ativo' => false]);
    Sanctum::actingAs(Motorista::factory()->create()->user);

    $this->getJson('/api/v1/pesquisa/escolas?nome=gira')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nome', 'Colégio Girassol');
});

it('a pesquisa exige sessão', function () {
    $this->getJson('/api/v1/pesquisa/escolas?nome=abc')->assertUnauthorized();
});

it('marca notificações como lidas', function () {
    $escola = Escola::factory()->create();
    $motorista = Motorista::factory()->create();
    entrarComoGestor($escola);
    $this->postJson('/api/v1/ligacoes', ['tipo' => 'escola_motorista', 'username' => $motorista->user->username]);
    $this->postJson('/api/v1/ligacoes', ['tipo' => 'escola_motorista', 'username' => Motorista::factory()->create()->user->username]);

    Sanctum::actingAs($motorista->user);
    $id = $this->getJson('/api/v1/notificacoes?nao_lidas=1')->assertJsonCount(1, 'data')->json('data.0.id');

    $this->postJson("/api/v1/notificacoes/{$id}/lida")->assertJsonPath('data.lida', true);
    $this->getJson('/api/v1/notificacoes')->assertJsonPath('meta.nao_lidas', 0);

    // Notificação de outra pessoa: 404
    $alheia = User::whereKeyNot($motorista->user_id)->whereHas('notifications')->first()->notifications()->first();
    $this->postJson("/api/v1/notificacoes/{$alheia->id}/lida")->assertNotFound();
});

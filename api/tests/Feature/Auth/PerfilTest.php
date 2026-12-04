<?php

use App\Enums\Papel;
use App\Models\Escola;
use App\Models\Motorista;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('mostra os meus dados com o perfil do papel', function () {
    $motorista = Motorista::factory()->create();
    Sanctum::actingAs($motorista->user);

    $this->getJson('/api/v1/auth/eu')
        ->assertOk()
        ->assertJsonPath('data.papel', 'motorista')
        ->assertJsonPath('data.motorista.carta_numero', $motorista->carta_numero)
        ->assertJsonMissingPath('data.estudante');
});

it('mostra a escola de um gestor', function () {
    $escola = Escola::factory()->create();
    $gestor = User::factory()->gestor()->create();
    $escola->gestores()->attach($gestor->id);
    Sanctum::actingAs($gestor);

    $this->getJson('/api/v1/auth/eu')
        ->assertOk()
        ->assertJsonPath('data.escola.id', $escola->id);
});

it('actualiza nome, telefone e campos do perfil, mas não o papel nem o email', function () {
    $motorista = Motorista::factory()->create();
    $email = $motorista->user->email;
    Sanctum::actingAs($motorista->user);

    $this->patchJson('/api/v1/auth/eu', [
        'nome' => 'João Novo',
        'telefone' => '00244 912 000 111',
        'endereco' => 'Viana',
        'papel' => 'admin',
        'email' => 'outro@exemplo.ao',
    ])
        ->assertOk()
        ->assertJsonPath('data.nome', 'João Novo')
        ->assertJsonPath('data.telefone', '+244912000111')
        ->assertJsonPath('data.motorista.endereco', 'Viana')
        ->assertJsonPath('data.papel', 'motorista')
        ->assertJsonPath('data.email', $email);

    expect($motorista->user->fresh()->papel)->toBe(Papel::Motorista);
});

it('recusa username já usado por outra pessoa', function () {
    User::factory()->create(['username' => 'ocupado']);
    Sanctum::actingAs(User::factory()->create());

    $this->patchJson('/api/v1/auth/eu', ['username' => 'Ocupado'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['username']);
});

it('altera a senha com a senha actual e termina as outras sessões', function () {
    $user = User::factory()->create(['password' => 'senhaAntiga1']);
    $actual = $user->createToken('actual')->plainTextToken;
    $user->createToken('outro');

    $this->withToken($actual)->putJson('/api/v1/auth/eu/senha', [
        'senha_actual' => 'senhaAntiga1',
        'password' => 'senhaNova22',
        'password_confirmation' => 'senhaNova22',
    ])->assertNoContent();

    expect($user->tokens()->count())->toBe(1);

    $this->postJson('/api/v1/auth/login', ['login' => $user->email, 'password' => 'senhaNova22'])->assertOk();
});

it('recusa alterar a senha com a senha actual errada', function () {
    $user = User::factory()->create(['password' => 'senhaAntiga1']);
    Sanctum::actingAs($user);

    $this->putJson('/api/v1/auth/eu/senha', [
        'senha_actual' => 'errada',
        'password' => 'senhaNova22',
        'password_confirmation' => 'senhaNova22',
    ])->assertUnprocessable()->assertJsonValidationErrors(['senha_actual']);
});

<?php

use App\Models\Estudante;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

beforeEach(function () {
    $this->user = User::factory()->create([
        'email' => 'carlos@exemplo.ao',
        'username' => 'carlos',
        'password' => 'senhaSegura1',
    ]);
});

it('inicia sessão com email ou com username', function (string $login) {
    $this->postJson('/api/v1/auth/login', ['login' => $login, 'password' => 'senhaSegura1'])
        ->assertOk()
        ->assertJsonPath('data.utilizador.id', $this->user->id)
        ->assertJsonStructure(['data' => ['token', 'tipo_token', 'utilizador']]);
})->with(['carlos@exemplo.ao', 'CARLOS', 'carlos']);

it('recusa senha errada com mensagem em português', function () {
    $this->postJson('/api/v1/auth/login', ['login' => 'carlos', 'password' => 'errada'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.login.0', 'Email/nome de utilizador ou senha incorrectos.');
});

it('bloqueia depois de 5 tentativas falhadas', function () {
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/v1/auth/login', ['login' => 'carlos', 'password' => 'errada'])->assertUnprocessable();
    }

    $this->postJson('/api/v1/auth/login', ['login' => 'carlos', 'password' => 'senhaSegura1'])
        ->assertStatus(429);
});

it('recusa contas desactivadas', function () {
    $this->user->update(['ativo' => false]);

    $this->postJson('/api/v1/auth/login', ['login' => 'carlos', 'password' => 'senhaSegura1'])
        ->assertForbidden()
        ->assertJsonPath('message', __('auth.inactiva'));
});

it('não deixa entrar um estudante sem login', function () {
    $estudante = Estudante::factory()->semLogin()->create();

    $this->postJson('/api/v1/auth/login', ['login' => $estudante->user->username, 'password' => ''])
        ->assertUnprocessable();
    $this->postJson('/api/v1/auth/login', ['login' => $estudante->user->username, 'password' => 'qualquer'])
        ->assertUnprocessable();
});

it('termina a sessão revogando só o token actual', function () {
    $tokenA = $this->user->createToken('telemovel')->plainTextToken;
    $this->user->createToken('pc');

    $this->withToken($tokenA)->postJson('/api/v1/auth/logout')->assertNoContent();

    expect(PersonalAccessToken::count())->toBe(1);

    $this->app['auth']->forgetGuards();
    $this->withToken($tokenA)->getJson('/api/v1/auth/eu')->assertUnauthorized();
});

it('responde 401 em português sem token', function () {
    $this->getJson('/api/v1/auth/eu')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Não autenticado. Inicia sessão.');
});

it('corta o acesso a uma conta desactivada que ainda tem token', function () {
    $token = $this->user->createToken('pc')->plainTextToken;
    $this->user->update(['ativo' => false]);

    $this->withToken($token)->getJson('/api/v1/auth/eu')->assertForbidden();

    expect($this->user->tokens()->count())->toBe(0);
});

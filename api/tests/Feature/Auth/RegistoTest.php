<?php

use App\Enums\Papel;
use App\Models\Motorista;
use App\Models\User;

function dadosRegisto(string $papel, array $extra = []): array
{
    $base = [
        'papel' => $papel,
        'nome' => 'Maria da Silva',
        'email' => 'Maria@Exemplo.ao',
        'password' => 'senhaSegura1',
        'password_confirmation' => 'senhaSegura1',
        'telefone' => '923 456 789',
    ];

    $porPapel = match ($papel) {
        'motorista' => [
            'data_nascimento' => '1985-01-10',
            'bi' => '004567890la041',
            'sexo' => 'F',
            'carta_numero' => 'LD-1234567',
            'carta_validade' => now()->addYears(2)->toDateString(),
        ],
        'estudante' => ['data_nascimento' => '2012-05-01', 'sexo' => 'F'],
        default => [],
    };

    return array_merge($base, $porPapel, $extra);
}

it('regista um motorista com perfil, telefone normalizado e token', function () {
    $resposta = $this->postJson('/api/v1/auth/registo', dadosRegisto('motorista'));

    $resposta->assertCreated()
        ->assertJsonPath('data.tipo_token', 'Bearer')
        ->assertJsonPath('data.utilizador.papel', 'motorista')
        ->assertJsonPath('data.utilizador.email', 'maria@exemplo.ao')
        ->assertJsonPath('data.utilizador.telefone', '+244923456789')
        ->assertJsonPath('data.utilizador.username', 'maria.silva')
        ->assertJsonPath('data.utilizador.motorista.bi', '004567890LA041');

    expect($resposta->json('data.token'))->toBeString()->not->toBeEmpty()
        ->and(Motorista::count())->toBe(1);
});

it('regista estudante e encarregado com o perfil certo', function (string $papel, string $relacao) {
    $this->postJson('/api/v1/auth/registo', dadosRegisto($papel, ['email' => "$papel@exemplo.ao"]))
        ->assertCreated()
        ->assertJsonPath('data.utilizador.papel', $papel);

    expect(User::where('email', "$papel@exemplo.ao")->first()->{$relacao})->not->toBeNull();
})->with([
    ['estudante', 'estudante'],
    ['encarregado', 'encarregado'],
]);

it('recusa registo como admin ou gestor de escola', function (string $papel) {
    $this->postJson('/api/v1/auth/registo', dadosRegisto($papel))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['papel']);

    expect(User::count())->toBe(0);
})->with(['admin', 'gestor_escola', 'qualquer']);

it('valida os campos obrigatórios do motorista, com mensagens em português', function () {
    $this->postJson('/api/v1/auth/registo', ['papel' => 'motorista'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nome', 'email', 'password', 'telefone', 'data_nascimento', 'bi', 'sexo', 'carta_numero', 'carta_validade'])
        ->assertJsonPath('errors.email.0', 'O campo email é obrigatório.');
});

it('recusa motorista menor de idade, BI mal formado e carta caducada', function () {
    $this->postJson('/api/v1/auth/registo', dadosRegisto('motorista', [
        'data_nascimento' => now()->subYears(17)->toDateString(),
        'bi' => '12345',
        'carta_validade' => now()->subDay()->toDateString(),
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['data_nascimento', 'bi', 'carta_validade']);
});

it('recusa email repetido e senha fraca', function () {
    User::factory()->create(['email' => 'maria@exemplo.ao']);

    $this->postJson('/api/v1/auth/registo', dadosRegisto('encarregado', [
        'password' => 'abc', 'password_confirmation' => 'abc',
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password']);
});

it('não cria nada se o perfil falhar (transacção)', function () {
    Motorista::factory()->create(['carta_numero' => 'LD-1234567']);
    $antes = User::count();

    $this->postJson('/api/v1/auth/registo', dadosRegisto('motorista'))->assertUnprocessable();

    expect(User::count())->toBe($antes)
        ->and(User::where('papel', Papel::Motorista)->where('email', 'maria@exemplo.ao')->exists())->toBeFalse();
});

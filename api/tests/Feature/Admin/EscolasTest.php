<?php

use App\Enums\Papel;
use App\Models\Bairro;
use App\Models\Escola;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function dadosNovaEscola(array $extra = []): array
{
    return array_replace_recursive([
        'nome' => 'Colégio Novo Horizonte',
        'telefone' => '923 456 789',
        'bairro_id' => Bairro::factory()->create()->id,
        'morada' => 'Rua 1',
        'latitude' => -8.83,
        'longitude' => 13.24,
        'gestor' => [
            'nome' => 'Maria Fernanda Lopes',
            'email' => 'Maria@Escola.test',
            'password' => 'segredo123',
            'cargo' => 'Directora',
        ],
    ], $extra);
}

it('o admin cria uma escola com o primeiro gestor', function () {
    entrarComoAdmin();

    $resposta = $this->postJson('/api/v1/admin/escolas', dadosNovaEscola())
        ->assertCreated()
        ->assertJsonPath('data.nome', 'Colégio Novo Horizonte')
        ->assertJsonPath('data.telefone', '+244923456789')
        ->assertJsonPath('data.gestores.0.email', 'maria@escola.test')
        ->assertJsonPath('data.gestores.0.cargo', 'Directora');

    $gestor = User::where('email', 'maria@escola.test')->first();
    expect($gestor->papel)->toBe(Papel::GestorEscola)
        ->and($gestor->username)->toBe('maria.lopes')
        ->and($gestor->geresEscola($resposta->json('data.id')))->toBeTrue();

    // O gestor consegue entrar e ver a sua escola
    $this->postJson('/api/v1/auth/login', ['login' => 'maria.lopes', 'password' => 'segredo123'])->assertOk();
});

it('não cria nada se os dados do gestor forem inválidos', function () {
    entrarComoAdmin();
    User::factory()->create(['email' => 'usado@escola.test']);

    $this->postJson('/api/v1/admin/escolas', dadosNovaEscola(['gestor' => ['email' => 'usado@escola.test']]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('gestor.email');

    expect(Escola::count())->toBe(0);
});

it('só o admin acede à área de administração', function () {
    entrarComoGestor();

    $this->getJson('/api/v1/admin/escolas')->assertForbidden();
    $this->postJson('/api/v1/admin/escolas', dadosNovaEscola())->assertForbidden();
});

it('lista escolas com pesquisa e filtro de estado', function () {
    entrarComoAdmin();
    Escola::factory()->create(['nome' => 'Colégio Alfa']);
    Escola::factory()->create(['nome' => 'Colégio Beta', 'ativo' => false]);

    $this->getJson('/api/v1/admin/escolas?pesquisa=alfa')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nome', 'Colégio Alfa')
        ->assertJsonPath('data.0.totais.rotas', 0)
        ->assertJsonStructure(['data', 'links', 'meta']);

    $this->getJson('/api/v1/admin/escolas?ativo=0')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nome', 'Colégio Beta');
});

it('desactivar a escola corta o acesso dos gestores; reactivar devolve-o', function () {
    $escola = Escola::factory()->create();
    $gestor = User::factory()->gestor()->create();
    $escola->gestores()->attach($gestor->id);
    $gestor->createToken('web');

    entrarComoAdmin();
    $this->postJson("/api/v1/admin/escolas/{$escola->id}/desactivar")
        ->assertOk()
        ->assertJsonPath('data.ativo', false);

    expect($gestor->fresh()->ativo)->toBeFalse()
        ->and($gestor->tokens()->count())->toBe(0);

    $this->postJson("/api/v1/admin/escolas/{$escola->id}/activar")->assertJsonPath('data.ativo', true);
    expect($gestor->fresh()->ativo)->toBeTrue();
});

it('um gestor de escola inactiva não consegue geri-la', function () {
    $escola = Escola::factory()->create(['ativo' => false]);
    entrarComoGestor($escola);

    $this->getJson("/api/v1/escolas/{$escola->id}")->assertForbidden();
});

it('o admin vê e edita qualquer escola', function () {
    $escola = Escola::factory()->create();
    entrarComoAdmin();

    $this->patchJson("/api/v1/escolas/{$escola->id}", ['nome' => 'Nome Corrigido'])
        ->assertOk()
        ->assertJsonPath('data.nome', 'Nome Corrigido');
});

it('a área de admin responde 401 sem sessão e 403 a outros papéis', function () {
    $this->getJson('/api/v1/admin/escolas')->assertUnauthorized();

    Sanctum::actingAs(User::factory()->papel(Papel::Motorista)->create());
    $this->getJson('/api/v1/admin/escolas')->assertForbidden();
});

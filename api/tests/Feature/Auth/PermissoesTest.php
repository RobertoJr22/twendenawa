<?php

use App\Enums\Papel;
use App\Models\Escola;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Route::middleware(['api', 'auth:sanctum', 'conta.activa', 'papel:admin,gestor_escola'])
        ->get('/api/v1/_teste/gestao', fn () => ['ok' => true]);
});

it('deixa passar só os papéis indicados no middleware', function (Papel $papel, int $estado) {
    Sanctum::actingAs(User::factory()->papel($papel)->create());

    $this->getJson('/api/v1/_teste/gestao')->assertStatus($estado);
})->with([
    [Papel::Admin, 200],
    [Papel::GestorEscola, 200],
    [Papel::Motorista, 403],
    [Papel::Estudante, 403],
    [Papel::Encarregado, 403],
]);

it('responde 403 em português quando falta permissão', function () {
    Sanctum::actingAs(User::factory()->papel(Papel::Motorista)->create());

    $this->getJson('/api/v1/_teste/gestao')
        ->assertForbidden()
        ->assertJsonPath('message', 'Não tens permissão para esta acção.');
});

it('só deixa o gestor gerir a sua própria escola; o admin gere todas', function () {
    [$minha, $outra] = Escola::factory()->count(2)->create();
    $gestor = User::factory()->gestor()->create();
    $minha->gestores()->attach($gestor->id);
    $admin = User::factory()->admin()->create();

    expect($gestor->can('gerir', $minha))->toBeTrue()
        ->and($gestor->can('gerir', $outra))->toBeFalse()
        ->and($gestor->can('delete', $minha))->toBeFalse()
        ->and($gestor->can('create', Escola::class))->toBeFalse()
        ->and($admin->can('gerir', $outra))->toBeTrue()
        ->and($admin->can('delete', $outra))->toBeTrue();
});

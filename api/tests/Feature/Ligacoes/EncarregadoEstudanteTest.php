<?php

use App\Enums\Papel;
use App\Models\Encarregado;
use App\Models\EncarregadoEstudante;
use App\Models\Estudante;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('o encarregado regista um estudante sem conta e a ligação nasce aceite', function () {
    $encarregado = Encarregado::factory()->create();
    Sanctum::actingAs($encarregado->user);

    $this->postJson('/api/v1/encarregado/estudantes', [
        'nome' => 'Tomás Mbuta Neto',
        'data_nascimento' => now()->subYears(7)->toDateString(),
        'sexo' => 'M',
        'parentesco' => 'Pai',
    ])
        ->assertCreated()
        ->assertJsonPath('data.utilizador.username', 'tomas.neto')
        ->assertJsonPath('data.tem_login', false)
        ->assertJsonPath('data.parentesco', 'Pai');

    $user = User::where('username', 'tomas.neto')->first();
    expect($user->papel)->toBe(Papel::Estudante)
        ->and($user->estudante->criado_por_id)->toBe($encarregado->user_id);

    $this->getJson('/api/v1/encarregado/estudantes')->assertJsonCount(1, 'data');
});

it('o estudante pede ligação ao encarregado, que aceita', function () {
    $estudante = Estudante::factory()->create();
    $encarregado = Encarregado::factory()->create();

    Sanctum::actingAs($estudante->user);
    $id = $this->postJson('/api/v1/ligacoes', [
        'tipo' => 'encarregado_estudante',
        'username' => $encarregado->user->username,
        'parentesco' => 'Mãe',
    ])->assertCreated()->assertJsonPath('data.parentesco', 'Mãe')->json('data.id');

    Sanctum::actingAs($encarregado->user);
    $this->postJson("/api/v1/ligacoes/encarregado_estudante/{$id}/aceitar")->assertJsonPath('data.estado', 'aceite');
    $this->getJson('/api/v1/encarregado/estudantes')->assertJsonCount(1, 'data');
});

it('um segundo encarregado de uma criança sem conta é aceite pelo primeiro', function () {
    $primeira = EncarregadoEstudante::factory()->aceite()->create([
        'estudante_id' => Estudante::factory()->semLogin()->create()->id,
    ]);
    $segundo = Encarregado::factory()->create();

    Sanctum::actingAs($segundo->user);
    $id = $this->postJson('/api/v1/ligacoes', [
        'tipo' => 'encarregado_estudante',
        'username' => $primeira->estudante->user->username,
    ])->assertCreated()->json('data.id');

    // O segundo não pode aceitar o próprio pedido
    $this->postJson("/api/v1/ligacoes/encarregado_estudante/{$id}/aceitar")->assertForbidden();

    Sanctum::actingAs($primeira->encarregado->user);
    $this->getJson('/api/v1/ligacoes?direcao=recebidos')->assertJsonCount(1, 'data');
    $this->postJson("/api/v1/ligacoes/encarregado_estudante/{$id}/aceitar")->assertJsonPath('data.estado', 'aceite');
});

it('só os papéis certos chegam à área do encarregado', function () {
    Sanctum::actingAs(Estudante::factory()->create()->user);

    $this->getJson('/api/v1/encarregado/estudantes')->assertForbidden();
});

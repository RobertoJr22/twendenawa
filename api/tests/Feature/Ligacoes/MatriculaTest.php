<?php

use App\Models\EncarregadoEstudante;
use App\Models\Escola;
use App\Models\Estudante;
use App\Models\Matricula;
use App\Models\Paragem;
use App\Models\Rota;
use App\Models\Turno;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->escola = Escola::factory()->create();
    $this->rota = Rota::factory()->create(['escola_id' => $this->escola->id]);
    $this->paragem = Paragem::factory()->create(['rota_id' => $this->rota->id, 'ordem' => 1]);
    $this->turno = Turno::factory()->create(['escola_id' => $this->escola->id]);
});

it('o estudante pede matrícula e a escola aceita definindo o transporte', function () {
    $estudante = Estudante::factory()->create();
    Sanctum::actingAs($estudante->user);

    $id = $this->postJson('/api/v1/ligacoes', ['tipo' => 'matricula', 'escola_id' => $this->escola->id])
        ->assertCreated()
        ->json('data.id');

    entrarComoGestor($this->escola);
    $this->postJson("/api/v1/ligacoes/matricula/{$id}/aceitar", [
        'rota_id' => $this->rota->id,
        'paragem_id' => $this->paragem->id,
        'turno_id' => $this->turno->id,
    ])
        ->assertOk()
        ->assertJsonPath('data.estado', 'aceite')
        ->assertJsonPath('data.transporte.rota.id', $this->rota->id)
        ->assertJsonPath('data.transporte.paragem.id', $this->paragem->id);

    $this->getJson("/api/v1/escolas/{$this->escola->id}/matriculas")->assertJsonCount(1, 'data');
});

it('recusa uma paragem que não é da rota', function () {
    entrarComoGestor($this->escola);
    $estudante = Estudante::factory()->create();
    $outraParagem = Paragem::factory()->create(['ordem' => 1]);

    $this->postJson('/api/v1/ligacoes', [
        'tipo' => 'matricula',
        'username' => $estudante->user->username,
        'rota_id' => $this->rota->id,
        'paragem_id' => $outraParagem->id,
    ])->assertJsonValidationErrors('paragem_id');
});

it('o encarregado pede matrícula para um estudante a seu cargo, e só para esses', function () {
    $ligacao = EncarregadoEstudante::factory()->aceite()->create();
    $encarregado = $ligacao->encarregado->user;
    Sanctum::actingAs($encarregado);

    $this->postJson('/api/v1/ligacoes', [
        'tipo' => 'matricula',
        'escola_id' => $this->escola->id,
        'username' => $ligacao->estudante->user->username,
    ])->assertCreated()->assertJsonPath('data.solicitado_por', 'estudante');

    $alheio = Estudante::factory()->create();
    $this->postJson('/api/v1/ligacoes', [
        'tipo' => 'matricula',
        'escola_id' => $this->escola->id,
        'username' => $alheio->user->username,
    ])->assertJsonValidationErrors('username');
});

it('a escola convida; o encarregado aceita pelo estudante sem login', function () {
    $estudante = Estudante::factory()->semLogin()->create();
    $encarregado = EncarregadoEstudante::factory()->aceite()->create(['estudante_id' => $estudante->id])->encarregado->user;

    entrarComoGestor($this->escola);
    $id = $this->postJson('/api/v1/ligacoes', ['tipo' => 'matricula', 'username' => $estudante->user->username])
        ->assertCreated()
        ->json('data.id');

    // Quem recebe o aviso é o encarregado (o estudante não tem login)
    expect($encarregado->notifications()->count())->toBe(1)
        ->and($estudante->user->notifications()->count())->toBe(0);

    Sanctum::actingAs($encarregado);
    $this->postJson("/api/v1/ligacoes/matricula/{$id}/aceitar")->assertJsonPath('data.estado', 'aceite');
});

it('o estudante só tem uma matrícula activa', function () {
    $matricula = Matricula::factory()->aceite()->create();
    entrarComoGestor($this->escola);

    $this->postJson('/api/v1/ligacoes', ['tipo' => 'matricula', 'username' => $matricula->estudante->user->username])
        ->assertStatus(409);
});

it('a escola muda a rota e a paragem antiga é limpa', function () {
    $matricula = Matricula::factory()->aceite()->create([
        'escola_id' => $this->escola->id, 'rota_id' => $this->rota->id, 'paragem_id' => $this->paragem->id,
    ]);
    $novaRota = Rota::factory()->create(['escola_id' => $this->escola->id]);
    entrarComoGestor($this->escola);

    $this->patchJson("/api/v1/escolas/{$this->escola->id}/matriculas/{$matricula->id}", ['rota_id' => $novaRota->id])
        ->assertOk()
        ->assertJsonPath('data.transporte.rota.id', $novaRota->id)
        ->assertJsonPath('data.transporte.paragem', null);

    $this->patchJson("/api/v1/escolas/{$this->escola->id}/matriculas/{$matricula->id}", ['turno_id' => Turno::factory()->create()->id])
        ->assertJsonValidationErrors('turno_id');
});

it('o gestor não vê matrículas de outra escola', function () {
    $alheia = Matricula::factory()->aceite()->create();
    entrarComoGestor($this->escola);

    $this->getJson("/api/v1/ligacoes/matricula/{$alheia->id}")->assertNotFound();
    $this->patchJson("/api/v1/escolas/{$this->escola->id}/matriculas/{$alheia->id}", ['rota_id' => null])->assertNotFound();
});

it('filtra os estudantes sem rota, paragem ou turno', function () {
    $completa = ['escola_id' => $this->escola->id, 'rota_id' => $this->rota->id, 'paragem_id' => $this->paragem->id, 'turno_id' => $this->turno->id];
    Matricula::factory()->aceite()->create($completa);
    $semTurno = Matricula::factory()->aceite()->create(['turno_id' => null] + $completa);
    $semNada = Matricula::factory()->aceite()->create(['escola_id' => $this->escola->id, 'rota_id' => null, 'paragem_id' => null, 'turno_id' => null]);

    entrarComoGestor($this->escola);
    $ids = $this->getJson("/api/v1/escolas/{$this->escola->id}/matriculas?sem_transporte=1")->assertOk()->json('data.*.id');

    expect($ids)->toEqualCanonicalizing([$semTurno->id, $semNada->id]);
});

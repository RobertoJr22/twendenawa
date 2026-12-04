<?php

use App\Models\Atribuicao;
use App\Models\Escola;
use App\Models\Matricula;
use App\Models\Turno;

beforeEach(function () {
    $this->escola = Escola::factory()->create();
    entrarComoGestor($this->escola);
    $this->base = "/api/v1/escolas/{$this->escola->id}/turnos";
});

it('cria, lista e actualiza turnos', function () {
    $id = $this->postJson($this->base, ['nome' => 'Manhã', 'hora_ida' => '06:30', 'hora_regresso' => '12:45'])
        ->assertCreated()
        ->assertJsonPath('data.hora_ida', '06:30')
        ->json('data.id');

    $this->getJson($this->base)->assertOk()->assertJsonCount(1, 'data');

    $this->patchJson("{$this->base}/{$id}", ['hora_regresso' => '13:00'])
        ->assertOk()
        ->assertJsonPath('data.hora_regresso', '13:00');
});

it('o regresso tem de ser depois da ida, também em actualizações parciais', function () {
    $this->postJson($this->base, ['nome' => 'Tarde', 'hora_ida' => '13:00', 'hora_regresso' => '12:00'])
        ->assertJsonValidationErrors('hora_regresso');

    $turno = Turno::factory()->create(['escola_id' => $this->escola->id, 'hora_ida' => '07:00', 'hora_regresso' => '12:00']);
    $this->patchJson("{$this->base}/{$turno->id}", ['hora_ida' => '12:30'])
        ->assertJsonValidationErrors('hora_regresso');
});

it('o nome do turno é único na escola, mas pode repetir noutra', function () {
    Turno::factory()->create(['escola_id' => $this->escola->id, 'nome' => 'Manhã']);
    Turno::factory()->create(['nome' => 'Tarde']);

    $this->postJson($this->base, ['nome' => 'Manhã', 'hora_ida' => '06:30', 'hora_regresso' => '12:00'])
        ->assertJsonValidationErrors('nome');
    $this->postJson($this->base, ['nome' => 'Tarde', 'hora_ida' => '12:30', 'hora_regresso' => '18:00'])
        ->assertCreated();
});

it('apaga um turno livre e recusa (409) um turno em uso', function () {
    $livre = Turno::factory()->create(['escola_id' => $this->escola->id]);
    $this->deleteJson("{$this->base}/{$livre->id}")->assertNoContent();

    $comMatricula = Turno::factory()->create(['escola_id' => $this->escola->id]);
    Matricula::factory()->aceite()->create(['escola_id' => $this->escola->id, 'turno_id' => $comMatricula->id]);
    $this->deleteJson("{$this->base}/{$comMatricula->id}")->assertStatus(409);

    $atribuicao = Atribuicao::factory()->terminada()->create(['escola_id' => $this->escola->id]);
    $this->deleteJson("{$this->base}/{$atribuicao->turno_id}")->assertStatus(409);
});

<?php

use App\Models\Atribuicao;
use App\Models\EncarregadoEstudante;
use App\Models\Escola;
use App\Models\EscolaMotorista;
use App\Models\Estudante;
use App\Models\Matricula;
use App\Models\Paragem;
use App\Models\Viagem;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $ligacao = EncarregadoEstudante::factory()->aceite()->create();
    $this->estudante = $ligacao->estudante;
    $this->encarregado = $ligacao->encarregado->user;
    $this->base = "/api/v1/encarregado/estudantes/{$this->estudante->id}/ausencias";
});

it('o encarregado avisa e retira uma ausência', function () {
    Sanctum::actingAs($this->encarregado);

    $id = $this->postJson($this->base, ['dia' => today()->addDay()->toDateString(), 'tipo' => 'dia_todo', 'motivo' => 'Consulta'])
        ->assertCreated()
        ->json('data.id');
    $this->postJson($this->base, ['dia' => today()->addDay()->toDateString(), 'tipo' => 'dia_todo'])->assertStatus(409);
    $this->postJson($this->base, ['dia' => today()->subDay()->toDateString(), 'tipo' => 'ida'])->assertJsonValidationErrors('dia');

    $this->getJson($this->base)->assertJsonCount(1, 'data');
    $this->deleteJson("/api/v1/encarregado/ausencias/{$id}")->assertNoContent();
});

it('não mexe em estudantes que não estão a cargo', function () {
    Sanctum::actingAs($this->encarregado);
    $alheio = Estudante::factory()->create();

    $this->postJson("/api/v1/encarregado/estudantes/{$alheio->id}/ausencias", ['dia' => today()->toDateString(), 'tipo' => 'ida'])
        ->assertNotFound();
    $this->getJson("/api/v1/encarregado/estudantes/{$alheio->id}/viagem-actual")->assertNotFound();

    $ausenciaAlheia = $alheio->ausencias()->create(['data' => today(), 'tipo' => 'ida']);
    $this->deleteJson("/api/v1/encarregado/ausencias/{$ausenciaAlheia->id}")->assertNotFound();
});

it('o estudante com login também avisa', function () {
    Sanctum::actingAs($this->estudante->user);

    $this->postJson('/api/v1/estudante/ausencias', ['dia' => today()->toDateString(), 'tipo' => 'regresso'])->assertCreated();
    $this->getJson('/api/v1/estudante/painel')->assertJsonCount(1, 'data.proximas_ausencias');
});

it('o motorista vê o aviso na lista de esperados (só no sentido certo)', function () {
    $escola = Escola::factory()->create();
    $motorista = EscolaMotorista::factory()->aceite()->create(['escola_id' => $escola->id])->motorista;
    $atribuicao = Atribuicao::factory()->create(['escola_id' => $escola->id, 'motorista_id' => $motorista->id]);
    Matricula::factory()->aceite()->create([
        'escola_id' => $escola->id, 'estudante_id' => $this->estudante->id, 'rota_id' => $atribuicao->rota_id,
        'turno_id' => $atribuicao->turno_id, 'paragem_id' => Paragem::factory()->create(['rota_id' => $atribuicao->rota_id])->id,
    ]);
    $this->estudante->ausencias()->create(['data' => today(), 'tipo' => 'regresso', 'motivo' => 'Fica com a avó']);

    $ida = Viagem::factory()->create(['atribuicao_id' => $atribuicao->id, 'tipo' => 'ida']);
    $regresso = Viagem::factory()->create(['atribuicao_id' => $atribuicao->id, 'tipo' => 'regresso', 'estado' => 'concluida']);

    Sanctum::actingAs($motorista->user);
    $this->getJson("/api/v1/motorista/viagens/{$ida->id}")->assertJsonPath('esperados.0.aviso_ausencia', null);
    $this->getJson("/api/v1/motorista/viagens/{$regresso->id}")->assertJsonPath('esperados.0.aviso_ausencia.motivo', 'Fica com a avó');
});

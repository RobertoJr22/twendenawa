<?php

use App\Models\Atribuicao;
use App\Models\EncarregadoEstudante;
use App\Models\Escola;
use App\Models\EscolaMotorista;
use App\Models\Estudante;
use App\Models\Matricula;
use App\Models\Paragem;
use App\Models\Rota;
use App\Models\Turno;
use App\Models\User;
use App\Models\Viagem;
use Laravel\Sanctum\Sanctum;

/*
| Um dia de transporte: o motorista abre a ida, embarca os estudantes pelas paragens,
| arranca, chega à escola e termina. Encarregados e escola acompanham.
*/

beforeEach(function () {
    $this->travelTo(today()->setTime(6, 30));

    $this->escola = Escola::factory()->create();
    $rota = Rota::factory()->create(['escola_id' => $this->escola->id]);
    $this->p1 = Paragem::factory()->create(['rota_id' => $rota->id, 'ordem' => 1, 'nome' => 'Largo']);
    $this->p2 = Paragem::factory()->create(['rota_id' => $rota->id, 'ordem' => 2, 'nome' => 'Mercado']);
    $turno = Turno::factory()->create(['escola_id' => $this->escola->id, 'hora_ida' => '07:00', 'hora_regresso' => '13:00']);

    $this->motorista = EscolaMotorista::factory()->aceite()->create(['escola_id' => $this->escola->id])->motorista;
    $this->atribuicao = Atribuicao::factory()->create([
        'escola_id' => $this->escola->id, 'motorista_id' => $this->motorista->id,
        'rota_id' => $rota->id, 'turno_id' => $turno->id,
    ]);

    $matricular = fn (Estudante $e, Paragem $p) => Matricula::factory()->aceite()->create([
        'escola_id' => $this->escola->id, 'estudante_id' => $e->id,
        'rota_id' => $rota->id, 'paragem_id' => $p->id, 'turno_id' => $turno->id,
    ]);

    // Ana (com login) na paragem 2; Tomás (sem login, com encarregado) na paragem 1
    $this->ana = Estudante::factory()->create();
    $this->tomas = Estudante::factory()->semLogin()->create();
    $matricular($this->ana, $this->p2);
    $matricular($this->tomas, $this->p1);
    $this->encarregado = EncarregadoEstudante::factory()->aceite()->create(['estudante_id' => $this->tomas->id])->encarregado->user;

    Sanctum::actingAs($this->motorista->user);
});

it('faz o ciclo completo de uma viagem de ida', function () {
    $this->getJson('/api/v1/motorista/atribuicao')
        ->assertJsonPath('data.id', $this->atribuicao->id)
        ->assertJsonCount(2, 'data.rota.paragens');

    // Abrir: a lista vem pela ordem das paragens
    $id = $this->postJson('/api/v1/motorista/viagens', ['tipo' => 'ida'])
        ->assertCreated()
        ->assertJsonPath('data.estado', 'preparacao')
        ->assertJsonPath('esperados.0.estudante_id', $this->tomas->id)
        ->assertJsonPath('esperados.0.paragem.nome', 'Largo')
        ->assertJsonPath('esperados.1.estudante_id', $this->ana->id)
        ->json('data.id');

    $this->getJson('/api/v1/motorista/viagem-actual')->assertJsonPath('data.id', $id);

    // Arranca a horas
    $this->postJson("/api/v1/motorista/viagens/{$id}/iniciar")
        ->assertOk()
        ->assertJsonPath('data.estado', 'em_curso')
        ->assertJsonPath('data.atraso_minutos', 0);

    // Tomás embarca: o encarregado é avisado (Tomás não tem login)
    $this->postJson("/api/v1/motorista/viagens/{$id}/embarques", ['estudante_id' => $this->tomas->id, 'accao' => 'embarcar'])
        ->assertOk()
        ->assertJsonPath('data.situacao', 'a_bordo')
        ->assertJsonPath('data.paragem.nome', 'Largo');
    expect($this->encarregado->notifications()->first()->data['mensagem'])
        ->toContain('embarcou às 06:30 na ida para a escola (paragem Largo)');

    // O encarregado acompanha a viagem
    Sanctum::actingAs($this->encarregado);
    $this->getJson("/api/v1/encarregado/estudantes/{$this->tomas->id}/viagem-actual")
        ->assertJsonPath('data.id', $id)
        ->assertJsonPath('minha_situacao', 'a_bordo')
        ->assertJsonPath('data.motorista.utilizador.username', $this->motorista->user->username);

    // Ana não aparece
    Sanctum::actingAs($this->motorista->user);
    $this->postJson("/api/v1/motorista/viagens/{$id}/embarques", ['estudante_id' => $this->ana->id, 'accao' => 'ausente'])
        ->assertJsonPath('data.situacao', 'ausente');
    expect($this->ana->user->notifications()->count())->toBe(1);

    // Chega e termina: Tomás é dado como desembarcado
    $this->travelTo(today()->setTime(7, 20));
    $this->postJson("/api/v1/motorista/viagens/{$id}/terminar")
        ->assertOk()
        ->assertJsonPath('data.estado', 'concluida')
        ->assertJsonPath('data.totais.embarcados', 1)
        ->assertJsonPath('data.totais.a_bordo', 0)
        ->assertJsonPath('data.totais.ausentes', 1);
    expect($this->encarregado->notifications()->first()->data['mensagem'])->toContain('chegou à escola às 07:20');

    // A escola vê a viagem e o painel do dia
    entrarComoGestor($this->escola);
    $this->getJson("/api/v1/escolas/{$this->escola->id}/viagens")
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.totais.embarcados', 1);
    $this->getJson("/api/v1/escolas/{$this->escola->id}/viagens/{$id}")
        ->assertJsonCount(2, 'data.embarques')
        ->assertJsonPath('esperados.0.situacao', 'desembarcou');
    $this->getJson("/api/v1/escolas/{$this->escola->id}/painel")
        ->assertJsonPath('data.viagens.concluida', 1)
        ->assertJsonPath('data.estudantes_transportados', 1);

    // Histórico do estudante
    Sanctum::actingAs($this->encarregado);
    $this->getJson("/api/v1/encarregado/estudantes/{$this->tomas->id}/viagens")
        ->assertJsonPath('data.0.situacao', 'desembarcou')
        ->assertJsonPath('data.0.viagem.id', $id);
});

it('não deixa iniciar cedo demais e regista o atraso', function () {
    $this->travelTo(today()->setTime(5, 0));
    $id = $this->postJson('/api/v1/motorista/viagens', ['tipo' => 'ida'])->json('data.id');

    $this->postJson("/api/v1/motorista/viagens/{$id}/iniciar")
        ->assertStatus(409)
        ->assertJsonPath('message', 'Ainda é cedo: só pode iniciar esta viagem a partir das 06:15.');

    $this->travelTo(today()->setTime(7, 25));
    $this->postJson("/api/v1/motorista/viagens/{$id}/iniciar")->assertJsonPath('data.atraso_minutos', 25);
});

it('cada viagem de ida e regresso faz-se uma vez por dia, uma de cada vez', function () {
    $id = $this->postJson('/api/v1/motorista/viagens', ['tipo' => 'ida'])->json('data.id');
    $this->postJson('/api/v1/motorista/viagens', ['tipo' => 'regresso'])
        ->assertStatus(409)
        ->assertJsonPath('message', 'Já tem uma viagem aberta. Termine-a primeiro.');

    $this->postJson("/api/v1/motorista/viagens/{$id}/cancelar")->assertJsonPath('data.estado', 'cancelada');
    $this->postJson('/api/v1/motorista/viagens', ['tipo' => 'ida'])
        ->assertStatus(409)
        ->assertJsonPath('message', 'A viagem de ida de hoje já foi feita.');
    $this->postJson('/api/v1/motorista/viagens', ['tipo' => 'regresso'])->assertCreated();
});

it('sem atribuição activa não abre viagem', function () {
    $this->atribuicao->update(['fim' => today()->subDay()]);

    $this->postJson('/api/v1/motorista/viagens', ['tipo' => 'ida'])
        ->assertStatus(409)
        ->assertJsonPath('message', 'Não tem nenhuma atribuição activa. Fale com a escola.');
});

it('só movimenta estudantes da rota e turno, e com as regras de estado', function () {
    $id = $this->postJson('/api/v1/motorista/viagens', ['tipo' => 'ida'])->json('data.id');
    $url = "/api/v1/motorista/viagens/{$id}/embarques";

    $this->postJson($url, ['estudante_id' => Estudante::factory()->create()->id, 'accao' => 'embarcar'])
        ->assertJsonValidationErrors('estudante_id');

    // Em preparação pode embarcar, mas não desembarcar
    $this->postJson($url, ['estudante_id' => $this->ana->id, 'accao' => 'embarcar'])->assertOk();
    $this->postJson($url, ['estudante_id' => $this->ana->id, 'accao' => 'embarcar'])->assertStatus(409);
    $this->postJson($url, ['estudante_id' => $this->ana->id, 'accao' => 'desembarcar'])->assertStatus(409);
    $this->postJson($url, ['estudante_id' => $this->ana->id, 'accao' => 'ausente'])->assertStatus(409);

    // Com alguém a bordo não se cancela
    $this->postJson("/api/v1/motorista/viagens/{$id}/cancelar")->assertStatus(409);
});

it('a viagem de outro motorista não é encontrada', function () {
    $alheia = Viagem::factory()->create();

    $this->getJson("/api/v1/motorista/viagens/{$alheia->id}")->assertNotFound();
    $this->postJson("/api/v1/motorista/viagens/{$alheia->id}/iniciar")->assertNotFound();
});

it('regista uma ocorrência e avisa os gestores', function () {
    $gestor = User::factory()->gestor()->create();
    $this->escola->gestores()->attach($gestor->id);
    $id = $this->postJson('/api/v1/motorista/viagens', ['tipo' => 'ida'])->json('data.id');

    $this->postJson("/api/v1/motorista/viagens/{$id}/ocorrencias", ['categoria' => 'avaria', 'descricao' => 'Pneu furado na Av. Deolinda'])
        ->assertCreated()
        ->assertJsonPath('data.categoria', 'avaria');

    expect($gestor->notifications()->first()->data['mensagem'])->toContain('registou uma ocorrência (avaria)');
});

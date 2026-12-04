<?php

use App\Enums\EstadoLigacao;
use App\Models\Atribuicao;
use App\Models\Escola;
use App\Models\EscolaMotorista;
use App\Models\Motorista;
use App\Models\Viagem;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->escola = Escola::factory()->create();
    $this->motorista = Motorista::factory()->create();
});

it('a escola convida o motorista pelo username e ele aceita', function () {
    $gestor = entrarComoGestor($this->escola);

    $id = $this->postJson('/api/v1/ligacoes', [
        'tipo' => 'escola_motorista',
        'username' => '@'.$this->motorista->user->username,
    ])
        ->assertCreated()
        ->assertJsonPath('data.estado', 'pendente')
        ->assertJsonPath('data.solicitado_por', 'escola')
        ->assertJsonPath('data.motorista.username', $this->motorista->user->username)
        ->assertJsonPath('data.pode.cancelar', true)
        ->assertJsonPath('data.pode.aceitar', false)
        ->json('data.id');

    // O motorista recebe a notificação e vê o pedido nos "recebidos"
    Sanctum::actingAs($this->motorista->user);
    $this->getJson('/api/v1/notificacoes')
        ->assertJsonPath('meta.nao_lidas', 1)
        ->assertJsonPath('data.0.mensagem', "{$this->escola->nome} enviou um pedido de ligação escola–motorista.");
    $this->getJson('/api/v1/ligacoes?direcao=recebidos')->assertJsonCount(1, 'data');

    $this->postJson("/api/v1/ligacoes/escola_motorista/{$id}/aceitar")
        ->assertOk()
        ->assertJsonPath('data.estado', 'aceite');

    // O gestor é avisado e passa a ver o motorista na escola
    expect($gestor->notifications()->count())->toBe(1);
    Sanctum::actingAs($gestor);
    $this->getJson("/api/v1/escolas/{$this->escola->id}/motoristas")
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.motorista_id', $this->motorista->id);
});

it('o motorista pede para entrar numa escola e a escola recusa', function () {
    Sanctum::actingAs($this->motorista->user);
    $id = $this->postJson('/api/v1/ligacoes', ['tipo' => 'escola_motorista', 'escola_id' => $this->escola->id])
        ->assertCreated()
        ->assertJsonPath('data.solicitado_por', 'motorista')
        ->json('data.id');

    entrarComoGestor($this->escola);
    $this->postJson("/api/v1/ligacoes/escola_motorista/{$id}/recusar")->assertJsonPath('data.estado', 'recusado');

    // Depois de recusado, pode voltar a pedir
    Sanctum::actingAs($this->motorista->user);
    $this->postJson('/api/v1/ligacoes', ['tipo' => 'escola_motorista', 'escola_id' => $this->escola->id])->assertCreated();
});

it('só o outro lado responde; só quem pediu cancela', function () {
    entrarComoGestor($this->escola);
    $id = $this->postJson('/api/v1/ligacoes', ['tipo' => 'escola_motorista', 'username' => $this->motorista->user->username])
        ->json('data.id');

    $this->postJson("/api/v1/ligacoes/escola_motorista/{$id}/aceitar")
        ->assertForbidden()
        ->assertJsonPath('message', 'Só o outro lado pode responder a este pedido.');

    Sanctum::actingAs($this->motorista->user);
    $this->postJson("/api/v1/ligacoes/escola_motorista/{$id}/cancelar")->assertForbidden();

    entrarComoGestor($this->escola); // outro gestor da mesma escola também fala pela escola
    $this->postJson("/api/v1/ligacoes/escola_motorista/{$id}/cancelar")->assertJsonPath('data.estado', 'cancelado');
    $this->postJson("/api/v1/ligacoes/escola_motorista/{$id}/cancelar")->assertStatus(409);
});

it('não deixa pedidos repetidos nem duas escolas activas para o mesmo motorista', function () {
    entrarComoGestor($this->escola);
    $pedido = ['tipo' => 'escola_motorista', 'username' => $this->motorista->user->username];
    $this->postJson('/api/v1/ligacoes', $pedido)->assertCreated();
    $this->postJson('/api/v1/ligacoes', $pedido)->assertStatus(409);

    $outraEscola = Escola::factory()->create();
    EscolaMotorista::factory()->aceite()->create(['escola_id' => $outraEscola->id, 'motorista_id' => Motorista::factory()->create()->id]);
    $ligado = EscolaMotorista::factory()->aceite()->create(['escola_id' => $outraEscola->id])->motorista;

    $this->postJson('/api/v1/ligacoes', ['tipo' => 'escola_motorista', 'username' => $ligado->user->username])
        ->assertStatus(409);
});

it('não aceita se entretanto o motorista se ligou a outra escola', function () {
    $pendente = EscolaMotorista::factory()->create(['escola_id' => $this->escola->id, 'motorista_id' => $this->motorista->id]);
    EscolaMotorista::factory()->aceite()->create(['motorista_id' => $this->motorista->id]);

    Sanctum::actingAs($this->motorista->user);
    $this->postJson("/api/v1/ligacoes/escola_motorista/{$pendente->id}/aceitar")->assertStatus(409);
});

it('terminar a ligação fecha as atribuições do motorista nessa escola', function () {
    $ligacao = EscolaMotorista::factory()->aceite()->create(['escola_id' => $this->escola->id, 'motorista_id' => $this->motorista->id]);
    $atribuicao = Atribuicao::factory()->create(['escola_id' => $this->escola->id, 'motorista_id' => $this->motorista->id]);

    Sanctum::actingAs($this->motorista->user);
    $this->postJson("/api/v1/ligacoes/escola_motorista/{$ligacao->id}/terminar")
        ->assertOk()
        ->assertJsonPath('data.estado', 'terminado');

    expect($atribuicao->fresh()->fim)->not->toBeNull();
});

it('não termina a ligação com uma viagem em curso', function () {
    $ligacao = EscolaMotorista::factory()->aceite()->create(['escola_id' => $this->escola->id, 'motorista_id' => $this->motorista->id]);
    $atribuicao = Atribuicao::factory()->create(['escola_id' => $this->escola->id, 'motorista_id' => $this->motorista->id]);
    Viagem::factory()->emCurso()->create(['atribuicao_id' => $atribuicao->id]);

    entrarComoGestor($this->escola);
    $this->postJson("/api/v1/ligacoes/escola_motorista/{$ligacao->id}/terminar")->assertStatus(409);
    expect($ligacao->fresh()->estado)->toBe(EstadoLigacao::Aceite);
});

it('quem não é parte não vê nem mexe na ligação (404)', function () {
    $ligacao = EscolaMotorista::factory()->create(['escola_id' => $this->escola->id, 'motorista_id' => $this->motorista->id]);

    entrarComoGestor(); // gestor de outra escola
    $this->getJson("/api/v1/ligacoes/escola_motorista/{$ligacao->id}")->assertNotFound();
    $this->postJson("/api/v1/ligacoes/escola_motorista/{$ligacao->id}/aceitar")->assertNotFound();

    Sanctum::actingAs(Motorista::factory()->create()->user);
    $this->postJson("/api/v1/ligacoes/escola_motorista/{$ligacao->id}/aceitar")->assertNotFound();
});

it('valida o username e o perfil de quem pede', function () {
    entrarComoGestor($this->escola);
    $this->postJson('/api/v1/ligacoes', ['tipo' => 'escola_motorista', 'username' => 'nao.existe'])
        ->assertJsonValidationErrors('username');

    Sanctum::actingAs($this->motorista->user);
    $this->postJson('/api/v1/ligacoes', ['tipo' => 'escola_motorista', 'escola_id' => Escola::factory()->create(['ativo' => false])->id])
        ->assertJsonValidationErrors('escola_id');
    $this->postJson('/api/v1/ligacoes', ['tipo' => 'encarregado_estudante', 'username' => 'x'])
        ->assertForbidden();
});

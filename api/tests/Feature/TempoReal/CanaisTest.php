<?php

use App\Broadcasting\ViagemChannel;
use App\Models\Atribuicao;
use App\Models\EncarregadoEstudante;
use App\Models\Escola;
use App\Models\Estudante;
use App\Models\Matricula;
use App\Models\Motorista;
use App\Models\User;
use App\Models\Viagem;

/*
| Quem pode ouvir o canal privado viagem.{id}.
*/

beforeEach(function () {
    $this->escola = Escola::factory()->create();
    $atribuicao = Atribuicao::factory()->create(['escola_id' => $this->escola->id]);
    $this->viagem = Viagem::factory()->emCurso()->create(['atribuicao_id' => $atribuicao->id]);

    $this->estudante = Estudante::factory()->create();
    Matricula::factory()->aceite()->create([
        'escola_id' => $this->escola->id, 'estudante_id' => $this->estudante->id,
        'rota_id' => $atribuicao->rota_id, 'turno_id' => $atribuicao->turno_id,
    ]);
    $this->canal = new ViagemChannel;
});

it('deixa entrar a escola, o motorista e as famílias dos estudantes da rota', function () {
    $gestor = User::factory()->gestor()->create();
    $this->escola->gestores()->attach($gestor->id);
    $encarregado = EncarregadoEstudante::factory()->aceite()->create(['estudante_id' => $this->estudante->id])->encarregado->user;

    expect($this->canal->join($gestor, $this->viagem))->toBeTrue()
        ->and($this->canal->join($this->viagem->motorista->user, $this->viagem))->toBeTrue()
        ->and($this->canal->join($this->estudante->user, $this->viagem))->toBeTrue()
        ->and($this->canal->join($encarregado, $this->viagem))->toBeTrue();
});

it('não deixa entrar quem não tem nada a ver com a viagem', function () {
    $outroGestor = User::factory()->gestor()->create();
    Escola::factory()->create()->gestores()->attach($outroGestor->id);

    expect($this->canal->join($outroGestor, $this->viagem))->toBeFalse()
        ->and($this->canal->join(Motorista::factory()->create()->user, $this->viagem))->toBeFalse()
        ->and($this->canal->join(Estudante::factory()->create()->user, $this->viagem))->toBeFalse()
        ->and($this->canal->join(EncarregadoEstudante::factory()->aceite()->create()->encarregado->user, $this->viagem))->toBeFalse();
});

it('as famílias deixam de ter acesso quando a viagem termina', function () {
    $this->viagem->update(['estado' => 'concluida']);

    expect($this->canal->join($this->estudante->user, $this->viagem))->toBeFalse();
});

it('a autorização de canais exige o token', function () {
    $this->postJson('/api/broadcasting/auth', ['channel_name' => "private-viagem.{$this->viagem->id}"])
        ->assertUnauthorized();
});

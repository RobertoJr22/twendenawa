<?php

use App\Events\PosicaoRegistada;
use App\Events\ViagemActualizada;
use App\Models\Atribuicao;
use App\Models\EncarregadoEstudante;
use App\Models\Escola;
use App\Models\EscolaMotorista;
use App\Models\Estudante;
use App\Models\Matricula;
use App\Models\Paragem;
use App\Models\Viagem;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo(today()->setTime(7, 0));
    $this->escola = Escola::factory()->create();
    $this->motorista = EscolaMotorista::factory()->aceite()->create(['escola_id' => $this->escola->id])->motorista;
    $atribuicao = Atribuicao::factory()->create(['escola_id' => $this->escola->id, 'motorista_id' => $this->motorista->id]);

    // Paragem no Largo da Mutamba (aprox.)
    $this->paragem = Paragem::factory()->create([
        'rota_id' => $atribuicao->rota_id, 'ordem' => 1, 'nome' => 'Mutamba', 'latitude' => -8.8160, 'longitude' => 13.2330,
    ]);
    $this->estudante = Estudante::factory()->semLogin()->create();
    Matricula::factory()->aceite()->create([
        'escola_id' => $this->escola->id, 'estudante_id' => $this->estudante->id, 'rota_id' => $atribuicao->rota_id,
        'turno_id' => $atribuicao->turno_id, 'paragem_id' => $this->paragem->id,
    ]);
    $this->encarregado = EncarregadoEstudante::factory()->aceite()->create(['estudante_id' => $this->estudante->id])->encarregado->user;

    $this->viagem = Viagem::factory()->emCurso()->create(['atribuicao_id' => $atribuicao->id]);
    $this->url = "/api/v1/motorista/viagens/{$this->viagem->id}/posicoes";
    Sanctum::actingAs($this->motorista->user);
});

/** Um ponto a ~2 km da paragem e outro a ~300 m. */
$longe = ['latitude' => -8.8340, 'longitude' => 13.2330];
$perto = ['latitude' => -8.8187, 'longitude' => 13.2330];

it('guarda a posição e transmite-a no canal da viagem e da escola', function () use ($longe) {
    Event::fake([PosicaoRegistada::class]);

    $this->postJson($this->url, ['posicoes' => [$longe + ['velocidade' => 32]]])
        ->assertCreated()
        ->assertJsonPath('data.guardadas', 1)
        ->assertJsonPath('data.ultima.latitude', -8.834);

    expect($this->viagem->posicoes()->count())->toBe(1);
    Event::assertDispatched(PosicaoRegistada::class, function (PosicaoRegistada $e) {
        $canais = collect($e->broadcastOn())->map->name->all();

        return $canais === ["private-viagem.{$this->viagem->id}", "private-escola.{$this->escola->id}"];
    });
});

it('aceita um lote de posições guardadas sem rede e transmite a mais recente', function () use ($longe) {
    Event::fake([PosicaoRegistada::class]);
    $this->travel(5)->minutes(); // a viagem arrancou às 07:00; as posições são das 07:03–07:05

    $this->postJson($this->url, ['posicoes' => [
        $longe + ['registada_em' => now()->subMinutes(2)->toIso8601String()],
        ['latitude' => -8.83, 'longitude' => 13.23, 'registada_em' => now()->toIso8601String()],
        $longe + ['registada_em' => now()->subMinute()->toIso8601String()],
    ]])->assertCreated()->assertJsonPath('data.guardadas', 3)->assertJsonPath('data.ultima.latitude', -8.83);
});

it('só aceita posições da própria viagem em curso, com coordenadas válidas', function () use ($longe) {
    $this->postJson($this->url, ['posicoes' => [['latitude' => 120, 'longitude' => 13.2]]])
        ->assertJsonValidationErrors('posicoes.0.latitude');

    $this->viagem->update(['estado' => 'concluida']);
    $this->postJson($this->url, ['posicoes' => [$longe]])->assertStatus(409);

    $alheia = Viagem::factory()->emCurso()->create();
    $this->postJson("/api/v1/motorista/viagens/{$alheia->id}/posicoes", ['posicoes' => [$longe]])->assertNotFound();
});

it('avisa a família uma só vez quando o transporte se aproxima da paragem', function () use ($longe, $perto) {
    $this->postJson($this->url, ['posicoes' => [$longe]])->assertCreated();
    expect($this->encarregado->notifications()->count())->toBe(0);

    $this->postJson($this->url, ['posicoes' => [$perto]])->assertCreated();
    $this->postJson($this->url, ['posicoes' => [$perto]])->assertCreated();

    expect($this->encarregado->notifications()->count())->toBe(1)
        ->and($this->encarregado->notifications()->first()->data['mensagem'])
        ->toContain('está a cerca de 300 m da paragem Mutamba');
});

it('não avisa na ida quem já avisou que falta', function () use ($perto) {
    $this->estudante->ausencias()->create(['data' => today(), 'tipo' => 'dia_todo']);

    $this->postJson($this->url, ['posicoes' => [$perto]])->assertCreated();

    expect($this->encarregado->notifications()->count())->toBe(0);
});

it('a família recebe o trajecto e o canal na viagem actual; a escola vê o trajecto completo', function () use ($longe, $perto) {
    $this->postJson($this->url, ['posicoes' => [$longe, $perto]]);

    Sanctum::actingAs($this->encarregado);
    $this->getJson("/api/v1/encarregado/estudantes/{$this->estudante->id}/viagem-actual?trajecto=1")
        ->assertJsonPath('ultima_posicao.latitude', -8.8187)
        ->assertJsonPath('trajecto.total_pontos', 2)
        ->assertJsonPath('canal', "private-viagem.{$this->viagem->id}")
        ->assertJsonPath('minha_paragem_id', $this->paragem->id)
        ->assertJsonPath('paragens.0.nome', 'Mutamba')
        ->assertJsonPath('paragens.0.latitude', -8.816);

    entrarComoGestor($this->escola);
    $resposta = $this->getJson("/api/v1/escolas/{$this->escola->id}/viagens/{$this->viagem->id}/trajecto")->assertOk();
    expect($resposta->json('data.distancia_km'))->toBeGreaterThan(1.6)->toBeLessThan(1.8);
});

it('as mudanças de estado da viagem são transmitidas', function () {
    Event::fake([ViagemActualizada::class]);

    $this->postJson("/api/v1/motorista/viagens/{$this->viagem->id}/terminar")->assertOk();

    Event::assertDispatched(ViagemActualizada::class, fn ($e) => $e->viagem->estado->value === 'concluida');
});

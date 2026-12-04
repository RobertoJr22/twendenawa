<?php

use App\Enums\Papel;
use App\Models\Escola;
use App\Models\Paragem;
use App\Models\Rota;
use App\Models\Turno;
use App\Models\User;
use App\Models\Veiculo;
use Laravel\Sanctum\Sanctum;

/*
| Um gestor só vê e mexe na sua escola. Os recursos de outra escola
| dão 403 (escola alheia) ou 404 (recurso que não pertence à escola do URL).
*/

beforeEach(function () {
    $this->minha = Escola::factory()->create();
    $this->outra = Escola::factory()->create();
    entrarComoGestor($this->minha);
});

it('recusa (403) qualquer rota de gestão de outra escola', function (string $metodo, string $caminho) {
    $this->json($metodo, "/api/v1/escolas/{$this->outra->id}{$caminho}")->assertForbidden();
})->with([
    ['GET', ''],
    ['PATCH', ''],
    ['GET', '/gestores'],
    ['POST', '/gestores'],
    ['GET', '/turnos'],
    ['POST', '/turnos'],
    ['GET', '/rotas'],
    ['POST', '/rotas'],
    ['GET', '/veiculos'],
    ['POST', '/veiculos'],
]);

it('não encontra (404) recursos de outra escola pelo URL da minha', function () {
    $turno = Turno::factory()->create(['escola_id' => $this->outra->id]);
    $rota = Rota::factory()->create(['escola_id' => $this->outra->id]);
    $veiculo = Veiculo::factory()->create(['escola_id' => $this->outra->id]);
    $paragem = Paragem::factory()->create(['rota_id' => $rota->id]);
    $base = "/api/v1/escolas/{$this->minha->id}";

    $this->getJson("{$base}/turnos/{$turno->id}")->assertNotFound();
    $this->patchJson("{$base}/turnos/{$turno->id}", ['nome' => 'X'])->assertNotFound();
    $this->deleteJson("{$base}/rotas/{$rota->id}")->assertNotFound();
    $this->getJson("{$base}/rotas/{$rota->id}/paragens")->assertNotFound();
    $this->deleteJson("{$base}/rotas/{$rota->id}/paragens/{$paragem->id}")->assertNotFound();
    $this->deleteJson("{$base}/veiculos/{$veiculo->id}")->assertNotFound();

    expect(Rota::find($rota->id))->not->toBeNull()
        ->and(Veiculo::find($veiculo->id))->not->toBeNull();
});

it('as listagens só mostram dados da própria escola', function () {
    Rota::factory()->create(['escola_id' => $this->minha->id]);
    Rota::factory()->count(2)->create(['escola_id' => $this->outra->id]);
    Veiculo::factory()->create(['escola_id' => $this->outra->id]);

    $this->getJson("/api/v1/escolas/{$this->minha->id}/rotas")->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/escolas/{$this->minha->id}/veiculos")->assertJsonCount(0, 'data');
});

it('outros papéis não têm acesso à gestão da escola', function (Papel $papel) {
    Sanctum::actingAs(User::factory()->papel($papel)->create());

    $this->getJson("/api/v1/escolas/{$this->minha->id}/rotas")->assertForbidden();
})->with([Papel::Motorista, Papel::Estudante, Papel::Encarregado]);

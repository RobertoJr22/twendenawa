<?php

use App\Models\Bairro;
use App\Models\Distrito;
use App\Models\Escola;
use App\Models\Marca;
use App\Models\Modelo;

it('cria, renomeia e apaga itens de catálogo', function () {
    entrarComoAdmin();
    $marca = Marca::factory()->create();

    $id = $this->postJson('/api/v1/admin/catalogo/modelos', ['nome' => 'Coaster', 'marca_id' => $marca->id])
        ->assertCreated()
        ->assertJsonPath('data.marca_id', $marca->id)
        ->json('data.id');

    $this->patchJson("/api/v1/admin/catalogo/modelos/{$id}", ['nome' => 'Coaster XL'])
        ->assertOk()
        ->assertJsonPath('data.nome', 'Coaster XL');

    $this->deleteJson("/api/v1/admin/catalogo/modelos/{$id}")->assertNoContent();
    expect(Modelo::find($id))->toBeNull();
});

it('o nome é único dentro do mesmo pai', function () {
    entrarComoAdmin();
    $distrito = Distrito::factory()->create();
    Bairro::factory()->create(['distrito_id' => $distrito->id, 'nome' => 'Prenda']);

    $this->postJson('/api/v1/admin/catalogo/bairros', ['nome' => 'Prenda', 'distrito_id' => $distrito->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('nome');

    // Noutro distrito pode repetir
    $this->postJson('/api/v1/admin/catalogo/bairros', ['nome' => 'Prenda', 'distrito_id' => Distrito::factory()->create()->id])
        ->assertCreated();
});

it('responde 409 ao apagar um item em uso', function () {
    entrarComoAdmin();
    $escola = Escola::factory()->create();

    $this->deleteJson("/api/v1/admin/catalogo/bairros/{$escola->bairro_id}")
        ->assertStatus(409)
        ->assertJsonPath('message', 'Este item está a ser usado e não pode ser apagado.');
});

it('responde 404 para um catálogo desconhecido', function () {
    entrarComoAdmin();

    $this->postJson('/api/v1/admin/catalogo/planetas', ['nome' => 'Marte'])->assertNotFound();
});

it('só o admin gere os catálogos', function () {
    entrarComoGestor();

    $this->postJson('/api/v1/admin/catalogo/marcas', ['nome' => 'Iveco'])->assertForbidden();
});

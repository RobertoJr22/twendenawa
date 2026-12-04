<?php

use App\Models\Bairro;
use App\Models\Distrito;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\Municipio;

it('lista municípios, distritos e bairros sem autenticação', function () {
    $municipio = Municipio::factory()->create(['nome' => 'Luanda']);
    $distrito = Distrito::factory()->create(['municipio_id' => $municipio->id, 'nome' => 'Maianga']);
    Bairro::factory()->create(['distrito_id' => $distrito->id, 'nome' => 'Alvalade']);
    Distrito::factory()->create(); // de outro município

    $this->getJson('/api/v1/catalogo/municipios')->assertOk()->assertJsonFragment(['nome' => 'Luanda']);

    $this->getJson("/api/v1/catalogo/municipios/{$municipio->id}/distritos")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nome', 'Maianga');

    $this->getJson("/api/v1/catalogo/distritos/{$distrito->id}/bairros")
        ->assertOk()
        ->assertJsonPath('data.0.nome', 'Alvalade')
        ->assertJsonPath('data.0.distrito_id', $distrito->id);
});

it('lista marcas e os modelos de cada marca', function () {
    $marca = Marca::factory()->create(['nome' => 'Toyota']);
    Modelo::factory()->create(['marca_id' => $marca->id, 'nome' => 'Hiace']);
    Modelo::factory()->create();

    $this->getJson('/api/v1/catalogo/marcas')->assertOk()->assertJsonFragment(['nome' => 'Toyota']);
    $this->getJson("/api/v1/catalogo/marcas/{$marca->id}/modelos")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nome', 'Hiace');
});

it('responde 404 em português para um pai inexistente', function () {
    $this->getJson('/api/v1/catalogo/marcas/999/modelos')
        ->assertNotFound()
        ->assertJsonPath('message', 'Recurso não encontrado.');
});

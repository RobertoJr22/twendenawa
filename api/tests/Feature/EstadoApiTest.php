<?php

use Illuminate\Support\Facades\Gate;

it('responde em /api/v1/estado', function () {
    $this->getJson('/api/v1/estado')
        ->assertOk()
        ->assertJsonPath('data.app', 'Twendenawa')
        ->assertJsonPath('data.versao', 'v1');
});

it('devolve erros da API em JSON, mesmo sem cabeçalho Accept', function () {
    $this->get('/api/v1/nao-existe')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/json');
});

it('gera a documentação OpenAPI com as rotas v1', function () {
    Gate::define('viewApiDocs', fn ($user = null) => true);

    $this->get('/docs/api.json')
        ->assertOk()
        ->assertJsonPath('info.title', 'Twendenawa API')
        ->assertJsonStructure(['paths' => ['/estado']]);
});

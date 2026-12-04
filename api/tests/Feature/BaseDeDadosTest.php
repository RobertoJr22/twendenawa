<?php

use App\Enums\EstadoLigacao;
use App\Enums\Papel;
use App\Enums\ParteLigacao;
use App\Models\Atribuicao;
use App\Models\EncarregadoEstudante;
use App\Models\Escola;
use App\Models\EscolaMotorista;
use App\Models\Estudante;
use App\Models\Matricula;
use App\Models\Motorista;
use App\Models\Rota;
use App\Models\User;
use App\Models\Viagem;
use Database\Seeders\CatalogoSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\QueryException;

it('corre os seeders de catálogo e de demonstração sem erros e pode repetir o catálogo', function () {
    $this->seed([CatalogoSeeder::class, DemoSeeder::class]);
    $this->seed(CatalogoSeeder::class); // idempotente

    expect(User::where('papel', Papel::Admin)->count())->toBe(1)
        ->and(Escola::first()->motoristas()->count())->toBe(1)
        ->and(Matricula::aceites()->count())->toBe(2)
        ->and(EscolaMotorista::pendentes()->count())->toBe(1);
});

it('cria todos os modelos pelas factories', function () {
    $viagem = Viagem::factory()->create();

    expect($viagem->escola_id)->toBe($viagem->atribuicao->escola_id)
        ->and($viagem->veiculo->escola_id)->toBe($viagem->escola_id)
        ->and($viagem->rota->escola_id)->toBe($viagem->escola_id);

    EncarregadoEstudante::factory()->aceite()->create();
    Matricula::factory()->create();
    EscolaMotorista::factory()->create();

    expect(User::count())->toBeGreaterThan(0);
});

it('aceita o mesmo nome de rota em escolas diferentes, mas não na mesma', function () {
    [$a, $b] = Escola::factory()->count(2)->create();

    Rota::factory()->create(['escola_id' => $a->id, 'nome' => 'Rota Viana']);
    Rota::factory()->create(['escola_id' => $b->id, 'nome' => 'Rota Viana']);

    expect(fn () => Rota::factory()->create(['escola_id' => $a->id, 'nome' => 'Rota Viana']))
        ->toThrow(QueryException::class);
});

it('gera usernames únicos e sem acentos', function () {
    $primeiro = User::gerarUsername('João António Mbuta');
    User::factory()->create(['username' => $primeiro]);

    expect($primeiro)->toBe('joao.mbuta')
        ->and(User::gerarUsername('João Mbuta'))->toBe('joao.mbuta2');
});

it('permite estudante sem login, que não pode iniciar sessão', function () {
    $encarregado = User::factory()->create();
    $estudante = Estudante::factory()->semLogin($encarregado)->create();

    expect($estudante->user->email)->toBeNull()
        ->and($estudante->user->podeIniciarSessao())->toBeFalse()
        ->and($estudante->criadoPor->is($encarregado))->toBeTrue();
});

it('trata o estado das ligações como enum, com scopes', function () {
    $pendente = EscolaMotorista::factory()->create();
    EscolaMotorista::factory()->aceite()->create();
    EscolaMotorista::factory()->create(['estado' => EstadoLigacao::Recusado]);

    expect($pendente->fresh()->estado)->toBe(EstadoLigacao::Pendente)
        ->and($pendente->fresh()->solicitado_por)->toBe(ParteLigacao::Escola)
        ->and(EscolaMotorista::abertas()->count())->toBe(2)
        ->and(EscolaMotorista::aceites()->count())->toBe(1);
});

it('só considera activa a atribuição sem data de fim', function () {
    $motorista = Motorista::factory()->create();
    Atribuicao::factory()->terminada()->create(['motorista_id' => $motorista->id]);

    expect($motorista->atribuicaoActiva)->toBeNull();

    $activa = Atribuicao::factory()->create(['motorista_id' => $motorista->id]);

    expect($motorista->fresh()->atribuicaoActiva->is($activa))->toBeTrue();
});

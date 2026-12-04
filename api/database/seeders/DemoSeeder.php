<?php

namespace Database\Seeders;

use App\Enums\EstadoLigacao;
use App\Enums\Papel;
use App\Enums\ParteLigacao;
use App\Enums\Sexo;
use App\Models\Atribuicao;
use App\Models\Bairro;
use App\Models\EncarregadoEstudante;
use App\Models\Escola;
use App\Models\EscolaMotorista;
use App\Models\Matricula;
use App\Models\Modelo;
use App\Models\Motorista;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Dados de demonstração para desenvolvimento local: um cenário completo e coerente.
 * Todas as contas usam a senha "password" e emails @twendenawa.test.
 *
 *   admin@twendenawa.test        Administrador
 *   gestor@twendenawa.test       Gestor do Colégio Kinaxixi
 *   motorista@twendenawa.test    Motorista ligado e com atribuição (Hiace, Rota Alvalade, Manhã)
 *   motorista2@twendenawa.test   Motorista com convite pendente da escola
 *   encarregado@twendenawa.test  Encarregado da Ana (com login) e do Tomás (sem login)
 *   ana@twendenawa.test          Estudante com login, matriculada na Rota Alvalade
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->utilizador('Administrador Twendenawa', 'admin', Papel::Admin);

        // ── Escola, gestor, turnos, frota e rota ─────────────────
        $escola = Escola::create([
            'nome' => 'Colégio Kinaxixi',
            'email' => 'geral@colegio-kinaxixi.test',
            'telefone' => '+244222000111',
            'bairro_id' => Bairro::where('nome', 'Kinaxixi')->value('id'),
            'morada' => 'Largo do Kinaxixi',
            'latitude' => -8.8193,
            'longitude' => 13.2400,
        ]);
        $gestor = $this->utilizador('Marta Gestora', 'gestor', Papel::GestorEscola);
        $escola->gestores()->attach($gestor->id, ['cargo' => 'Directora']);

        $manha = $escola->turnos()->create(['nome' => 'Manhã', 'hora_ida' => '07:00', 'hora_regresso' => '12:30']);
        $escola->turnos()->create(['nome' => 'Tarde', 'hora_ida' => '12:30', 'hora_regresso' => '18:00']);

        $veiculo = $escola->veiculos()->create([
            'modelo_id' => Modelo::where('nome', 'Hiace')->value('id'),
            'matricula' => 'LD-01-23-AB',
            'capacidade' => 15,
            'cor' => 'Amarelo',
        ]);

        $rota = $escola->rotas()->create(['nome' => 'Rota Alvalade', 'descricao' => 'Alvalade → Maianga → Kinaxixi']);
        $p1 = $rota->paragens()->create(['ordem' => 1, 'nome' => 'Alvalade (Igreja)', 'latitude' => -8.8360, 'longitude' => 13.2270]);
        $p2 = $rota->paragens()->create(['ordem' => 2, 'nome' => 'Maianga (Largo)', 'latitude' => -8.8285, 'longitude' => 13.2335]);
        $rota->paragens()->create(['ordem' => 3, 'nome' => 'Colégio Kinaxixi', 'latitude' => -8.8193, 'longitude' => 13.2400]);

        // ── Motoristas ────────────────────────────────────────────
        $motorista = $this->motorista('João Motorista', 'motorista');
        EscolaMotorista::create([
            'escola_id' => $escola->id, 'motorista_id' => $motorista->id,
            'estado' => EstadoLigacao::Aceite, 'solicitado_por' => ParteLigacao::Escola,
            'solicitado_por_user_id' => $gestor->id, 'respondido_em' => now(),
        ]);
        Atribuicao::create([
            'escola_id' => $escola->id, 'motorista_id' => $motorista->id, 'veiculo_id' => $veiculo->id,
            'rota_id' => $rota->id, 'turno_id' => $manha->id, 'inicio' => now()->startOfMonth(),
        ]);

        $motorista2 = $this->motorista('Pedro Candidato', 'motorista2');
        EscolaMotorista::create([
            'escola_id' => $escola->id, 'motorista_id' => $motorista2->id,
            'estado' => EstadoLigacao::Pendente, 'solicitado_por' => ParteLigacao::Escola,
            'solicitado_por_user_id' => $gestor->id,
        ]);

        // ── Encarregado e estudantes ─────────────────────────────
        $encUser = $this->utilizador('Carlos Encarregado', 'encarregado', Papel::Encarregado);
        $encarregado = $encUser->encarregado()->create(['sexo' => Sexo::Masculino, 'endereco' => 'Alvalade']);

        $ana = $this->utilizador('Ana Estudante', 'ana', Papel::Estudante)
            ->estudante()->create(['data_nascimento' => '2011-03-14', 'sexo' => Sexo::Feminino, 'endereco' => 'Alvalade']);

        // Estudante pequeno: perfil sem login, criado pelo encarregado
        $tomasUser = User::create([
            'nome' => 'Tomás Pequeno', 'username' => User::gerarUsername('Tomás Pequeno'),
            'papel' => Papel::Estudante,
        ]);
        $tomas = $tomasUser->estudante()->create([
            'data_nascimento' => '2018-09-02', 'sexo' => Sexo::Masculino, 'endereco' => 'Maianga',
            'criado_por_id' => $encUser->id,
        ]);

        foreach ([[$ana, $p1, 'pai'], [$tomas, $p2, 'pai']] as [$estudante, $paragem, $parentesco]) {
            Matricula::create([
                'escola_id' => $escola->id, 'estudante_id' => $estudante->id, 'rota_id' => $rota->id,
                'paragem_id' => $paragem->id, 'turno_id' => $manha->id,
                'estado' => EstadoLigacao::Aceite, 'solicitado_por' => ParteLigacao::Escola,
                'solicitado_por_user_id' => $gestor->id, 'respondido_em' => now(),
            ]);
            EncarregadoEstudante::create([
                'encarregado_id' => $encarregado->id, 'estudante_id' => $estudante->id, 'parentesco' => $parentesco,
                'estado' => EstadoLigacao::Aceite, 'solicitado_por' => ParteLigacao::Encarregado,
                'solicitado_por_user_id' => $encUser->id, 'respondido_em' => now(),
            ]);
        }
    }

    private function utilizador(string $nome, string $login, Papel $papel): User
    {
        return User::create([
            'nome' => $nome,
            'username' => $login,
            'email' => "{$login}@twendenawa.test",
            'email_verified_at' => now(),
            'password' => 'password',
            'telefone' => '+2449'.str_pad((string) crc32($login) % 100000000, 8, '0', STR_PAD_LEFT),
            'papel' => $papel,
        ]);
    }

    private function motorista(string $nome, string $login): Motorista
    {
        return $this->utilizador($nome, $login, Papel::Motorista)->motorista()->create([
            'data_nascimento' => '1985-06-20',
            'bi' => strtoupper(substr(md5($login), 0, 9)).'LA041',
            'sexo' => Sexo::Masculino,
            'endereco' => 'Luanda',
            'carta_numero' => 'LD-'.str_pad((string) crc32($login) % 10000000, 7, '0', STR_PAD_LEFT),
            'carta_validade' => now()->addYears(3)->toDateString(),
        ]);
    }
}

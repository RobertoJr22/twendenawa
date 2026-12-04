<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Motorista + veículo + rota + turno, definido pela escola. fim = null → activa.
        Schema::create('atribuicoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('escolas')->restrictOnDelete();
            $table->foreignId('motorista_id')->constrained('motoristas')->restrictOnDelete();
            $table->foreignId('veiculo_id')->constrained('veiculos')->restrictOnDelete();
            $table->foreignId('rota_id')->constrained('rotas')->restrictOnDelete();
            $table->foreignId('turno_id')->constrained('turnos')->restrictOnDelete();
            $table->date('inicio');
            $table->date('fim')->nullable();
            $table->timestamps();
            $table->index(['motorista_id', 'fim']);
            $table->index(['veiculo_id', 'turno_id', 'fim']);
        });

        // Uma viagem = uma ida ou um regresso, num dia, de uma atribuição
        Schema::create('viagens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('escolas')->restrictOnDelete();
            $table->foreignId('atribuicao_id')->constrained('atribuicoes')->restrictOnDelete();
            $table->foreignId('motorista_id')->constrained('motoristas')->restrictOnDelete();
            $table->foreignId('veiculo_id')->constrained('veiculos')->restrictOnDelete();
            $table->foreignId('rota_id')->constrained('rotas')->restrictOnDelete();
            $table->foreignId('turno_id')->constrained('turnos')->restrictOnDelete();
            $table->string('tipo', 10);
            $table->date('data');
            $table->string('estado', 20)->default('preparacao');
            $table->timestamp('iniciada_em')->nullable();
            $table->timestamp('terminada_em')->nullable();
            $table->timestamps();
            $table->unique(['atribuicao_id', 'data', 'tipo']);
            $table->index(['escola_id', 'data']);
            $table->index('estado');
        });

        Schema::create('embarques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('viagem_id')->constrained('viagens')->cascadeOnDelete();
            $table->foreignId('estudante_id')->constrained('estudantes')->restrictOnDelete();
            $table->foreignId('paragem_id')->nullable()->constrained('paragens')->nullOnDelete();
            $table->timestamp('embarcou_em')->nullable();
            $table->timestamp('desembarcou_em')->nullable();
            $table->boolean('ausente')->default(false);
            $table->timestamps();
            $table->unique(['viagem_id', 'estudante_id']);
        });

        // Aviso do encarregado (ou do estudante) de que não vai num dia
        Schema::create('ausencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudante_id')->constrained('estudantes')->cascadeOnDelete();
            $table->date('data');
            $table->string('tipo', 10)->default('dia_todo');
            $table->string('motivo')->nullable();
            $table->foreignId('criado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['estudante_id', 'data', 'tipo']);
        });

        Schema::create('ocorrencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('viagem_id')->constrained('viagens')->cascadeOnDelete();
            $table->foreignId('motorista_id')->constrained('motoristas')->restrictOnDelete();
            $table->string('categoria', 20);
            $table->text('descricao');
            $table->timestamps();
        });

        // Trajecto GPS da viagem (a última linha é a posição actual)
        Schema::create('posicoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('viagem_id')->constrained('viagens')->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('velocidade', 5, 2)->nullable();
            $table->decimal('precisao', 7, 2)->nullable();
            $table->timestamp('registada_em');
            $table->index(['viagem_id', 'registada_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posicoes');
        Schema::dropIfExists('ocorrencias');
        Schema::dropIfExists('ausencias');
        Schema::dropIfExists('embarques');
        Schema::dropIfExists('viagens');
        Schema::dropIfExists('atribuicoes');
    }
};

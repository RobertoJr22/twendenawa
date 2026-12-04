<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * As três ligações têm o mesmo formato de "pedido de amizade":
     * estado (pendente/aceite/recusado/cancelado/terminado), quem pediu e quando respondeu.
     */
    public function up(): void
    {
        Schema::create('escola_motoristas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('escolas')->cascadeOnDelete();
            $table->foreignId('motorista_id')->constrained('motoristas')->cascadeOnDelete();
            $this->colunasDeLigacao($table);
            $table->index(['escola_id', 'estado']);
            $table->index(['motorista_id', 'estado']);
        });

        // Matrícula do estudante no transporte de uma escola (rota, paragem e turno)
        Schema::create('matriculas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('escolas')->cascadeOnDelete();
            $table->foreignId('estudante_id')->constrained('estudantes')->cascadeOnDelete();
            $table->foreignId('rota_id')->nullable()->constrained('rotas')->nullOnDelete();
            $table->foreignId('paragem_id')->nullable()->constrained('paragens')->nullOnDelete();
            $table->foreignId('turno_id')->nullable()->constrained('turnos')->nullOnDelete();
            $this->colunasDeLigacao($table);
            $table->index(['escola_id', 'estado']);
            $table->index(['estudante_id', 'estado']);
        });

        Schema::create('encarregado_estudante', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encarregado_id')->constrained('encarregados')->cascadeOnDelete();
            $table->foreignId('estudante_id')->constrained('estudantes')->cascadeOnDelete();
            $table->string('parentesco', 30)->nullable();
            $this->colunasDeLigacao($table);
            $table->index(['encarregado_id', 'estado']);
            $table->index(['estudante_id', 'estado']);
        });
    }

    private function colunasDeLigacao(Blueprint $table): void
    {
        $table->string('estado', 20)->default('pendente');
        $table->string('solicitado_por', 20);
        $table->foreignId('solicitado_por_user_id')->nullable()->constrained('users')->nullOnDelete();
        $table->timestamp('respondido_em')->nullable();
        $table->timestamp('terminado_em')->nullable();
        $table->timestamps();
    }

    public function down(): void
    {
        Schema::dropIfExists('encarregado_estudante');
        Schema::dropIfExists('matriculas');
        Schema::dropIfExists('escola_motoristas');
    }
};

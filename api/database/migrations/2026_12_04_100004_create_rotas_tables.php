<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('escolas')->restrictOnDelete();
            $table->string('nome');
            $table->text('descricao')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
            // Único por escola (na v1 era único em toda a plataforma)
            $table->unique(['escola_id', 'nome']);
        });

        // Paragens ordenadas de uma rota, com coordenadas para o mapa
        Schema::create('paragens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rota_id')->constrained('rotas')->cascadeOnDelete();
            $table->unsignedSmallInteger('ordem');
            $table->string('nome');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamps();
            $table->unique(['rota_id', 'ordem']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paragens');
        Schema::dropIfExists('rotas');
    }
};

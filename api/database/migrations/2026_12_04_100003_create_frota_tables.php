<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Catálogo de marcas/modelos e veículos de cada escola. */
    public function up(): void
    {
        Schema::create('marcas', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->timestamps();
        });

        Schema::create('modelos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marca_id')->constrained('marcas')->restrictOnDelete();
            $table->string('nome');
            $table->timestamps();
            $table->unique(['marca_id', 'nome']);
        });

        Schema::create('veiculos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('escolas')->restrictOnDelete();
            $table->foreignId('modelo_id')->constrained('modelos')->restrictOnDelete();
            $table->string('matricula', 20)->unique();
            $table->string('vin', 17)->nullable()->unique();
            $table->unsignedSmallInteger('capacidade');
            $table->string('cor', 30)->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('veiculos');
        Schema::dropIfExists('modelos');
        Schema::dropIfExists('marcas');
    }
};

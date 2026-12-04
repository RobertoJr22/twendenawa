<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Catálogo de localização: município → distrito → bairro. */
    public function up(): void
    {
        Schema::create('municipios', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->timestamps();
        });

        Schema::create('distritos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('municipio_id')->constrained('municipios')->restrictOnDelete();
            $table->string('nome');
            $table->timestamps();
            $table->unique(['municipio_id', 'nome']);
        });

        Schema::create('bairros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distrito_id')->constrained('distritos')->restrictOnDelete();
            $table->string('nome');
            $table->timestamps();
            $table->unique(['distrito_id', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bairros');
        Schema::dropIfExists('distritos');
        Schema::dropIfExists('municipios');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escolas', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('nif', 20)->nullable()->unique();
            $table->string('email')->nullable();
            $table->string('telefone', 20);
            $table->foreignId('bairro_id')->constrained('bairros')->restrictOnDelete();
            $table->string('morada')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('foto')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Pessoas que gerem a escola. Cada gestor pertence a uma só escola.
        Schema::create('escola_gestores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('escolas')->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('cargo')->nullable();
            $table->timestamps();
        });

        // Cada escola define os seus turnos e horários
        Schema::create('turnos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('escolas')->cascadeOnDelete();
            $table->string('nome', 50);
            $table->time('hora_ida');
            $table->time('hora_regresso');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->unique(['escola_id', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('turnos');
        Schema::dropIfExists('escola_gestores');
        Schema::dropIfExists('escolas');
    }
};

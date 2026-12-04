<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Dados próprios de cada papel (1:1 com users). */
    public function up(): void
    {
        Schema::create('motoristas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->date('data_nascimento');
            $table->string('bi', 20)->unique();
            $table->char('sexo', 1);
            $table->string('endereco')->nullable();
            $table->string('carta_numero', 30)->unique();
            $table->date('carta_validade')->nullable();
            $table->timestamps();
        });

        Schema::create('encarregados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->date('data_nascimento')->nullable();
            $table->string('bi', 20)->nullable()->unique();
            $table->char('sexo', 1)->nullable();
            $table->string('endereco')->nullable();
            $table->timestamps();
        });

        Schema::create('estudantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->date('data_nascimento');
            $table->char('sexo', 1);
            $table->string('endereco')->nullable();
            // Quem criou o perfil, quando o estudante não se registou sozinho
            $table->foreignId('criado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estudantes');
        Schema::dropIfExists('encarregados');
        Schema::dropIfExists('motoristas');
    }
};

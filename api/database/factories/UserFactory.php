<?php

namespace Database\Factories;

use App\Enums\Papel;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /** Senha usada em testes e dados de demonstração: "password". */
    protected static ?string $password;

    public function definition(): array
    {
        $nome = fake()->name();

        return [
            'nome' => $nome,
            'username' => Str::slug(Str::ascii($nome), '.').'.'.fake()->unique()->numberBetween(1, 999999),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'telefone' => '+2449'.fake()->numerify('########'),
            'papel' => Papel::Encarregado,
            'ativo' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function papel(Papel $papel): static
    {
        return $this->state(fn () => ['papel' => $papel]);
    }

    public function admin(): static
    {
        return $this->papel(Papel::Admin);
    }

    public function gestor(): static
    {
        return $this->papel(Papel::GestorEscola);
    }

    /** Perfil sem login (ex.: estudante pequeno criado pelo encarregado). */
    public function semLogin(): static
    {
        return $this->state(fn () => ['email' => null, 'password' => null, 'email_verified_at' => null]);
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['ativo' => false]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}

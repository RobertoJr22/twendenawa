<?php

namespace App\Models;

use App\Enums\Papel;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

/**
 * Qualquer pessoa na plataforma. O papel diz que perfil tem
 * (motorista, estudante, encarregado) ou que acesso tem (admin, gestor de escola).
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $table = 'users';

    protected $fillable = [
        'nome',
        'username',
        'email',
        'password',
        'telefone',
        'papel',
        'foto',
        'ativo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'papel' => Papel::class,
            'ativo' => 'boolean',
        ];
    }

    // ── Perfis ──────────────────────────────────────────────

    public function motorista(): HasOne
    {
        return $this->hasOne(Motorista::class);
    }

    public function estudante(): HasOne
    {
        return $this->hasOne(Estudante::class);
    }

    public function encarregado(): HasOne
    {
        return $this->hasOne(Encarregado::class);
    }

    /** Se for gestor, a ligação à escola que gere. */
    public function gestao(): HasOne
    {
        return $this->hasOne(EscolaGestor::class);
    }

    // ── Ajudas ──────────────────────────────────────────────

    public function temPapel(Papel ...$papeis): bool
    {
        return in_array($this->papel, $papeis, true);
    }

    /** Nome da relação com o perfil deste papel (para eager loading), ou null. */
    public function relacaoDoPerfil(): ?string
    {
        return match ($this->papel) {
            Papel::Motorista => 'motorista',
            Papel::Estudante => 'estudante',
            Papel::Encarregado => 'encarregado',
            Papel::GestorEscola => 'gestao.escola',
            default => null,
        };
    }

    /** Id da escola que este utilizador gere (só gestores). */
    public function escolaGeridaId(): ?int
    {
        if ($this->papel !== Papel::GestorEscola) {
            return null;
        }

        return $this->gestao?->escola_id;
    }

    public function geresEscola(int $escolaId): bool
    {
        return $this->escolaGeridaId() === $escolaId;
    }

    /** Perfis sem email/senha (ex.: estudante pequeno) não podem iniciar sessão. */
    public function podeIniciarSessao(): bool
    {
        return $this->ativo && $this->email !== null && $this->password !== null;
    }

    /**
     * Gera um username único a partir do nome: "Ana Maria Costa" → "ana.costa", "ana.costa2"…
     */
    public static function gerarUsername(string $nome): string
    {
        $partes = preg_split('/\s+/', trim(Str::ascii($nome)));
        $base = Str::lower(Str::slug(
            count($partes) > 1 ? $partes[0].' '.end($partes) : $partes[0],
            '.'
        )) ?: 'utilizador';
        $base = Str::limit($base, 40, '');

        $username = $base;
        $n = 1;
        while (static::withTrashed()->where('username', $username)->exists()) {
            $username = $base.(++$n);
        }

        return $username;
    }
}

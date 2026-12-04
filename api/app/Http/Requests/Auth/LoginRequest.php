<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /** Tentativas permitidas por minuto, por login + IP. */
    private const MAX_TENTATIVAS = 5;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Email ou nome de utilizador
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            // Nome do dispositivo, para o utilizador ver/revogar sessões (ex.: "Chrome no PC")
            'dispositivo' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Valida as credenciais e devolve o utilizador. Conta tentativas falhadas
     * e bloqueia temporariamente após demasiadas.
     */
    public function autenticar(): User
    {
        $this->garantirQueNaoEstaBloqueado();

        $login = mb_strtolower(trim($this->string('login')));
        $user = User::where('email', $login)->orWhere('username', $login)->first();

        if (! $user || ! $user->password || ! Hash::check($this->string('password'), $user->password)) {
            RateLimiter::hit($this->chaveLimite(), 60);

            throw ValidationException::withMessages(['login' => __('auth.failed')]);
        }

        RateLimiter::clear($this->chaveLimite());

        return $user;
    }

    private function garantirQueNaoEstaBloqueado(): void
    {
        if (! RateLimiter::tooManyAttempts($this->chaveLimite(), self::MAX_TENTATIVAS)) {
            return;
        }

        event(new Lockout($this));

        throw ValidationException::withMessages([
            'login' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($this->chaveLimite())]),
        ])->status(429);
    }

    private function chaveLimite(): string
    {
        return Str::transliterate(Str::lower($this->string('login')).'|'.$this->ip());
    }
}

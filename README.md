# Twendenawa

Plataforma de transporte escolar para várias escolas: cada escola gere os seus
estudantes, motoristas, veículos e rotas, e as famílias acompanham as viagens em
tempo real. *"Vamos bem, vamos longe!"*

## Estrutura

| Pasta | Conteúdo |
|---|---|
| `api/` | **v2** — backend em Laravel 12, só API REST (`/api/v1`), Sanctum, Reverb |
| `web/` | **v2** — frontend em React (ainda por criar) |
| `docs/` | Plano de arquitectura e decisões ([PLANO-V2.md](docs/PLANO-V2.md)) |
| `legacy/` | **v1** — aplicação Laravel 11 com Blade, mantida só para consulta |

## API (desenvolvimento)

Requisitos: PHP 8.2+ (com `pdo_sqlite` ou `pdo_mysql`) e Composer.

```bash
cd api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve          # http://localhost:8000
```

- Estado da API: `GET http://localhost:8000/api/v1/estado`
- Documentação interactiva: `http://localhost:8000/docs/api` (só em `APP_ENV=local`)
- Testes: `php vendor/bin/pest`
- Tempo real: `php artisan reverb:start`

Por omissão o desenvolvimento usa SQLite (`api/database/database.sqlite`). Para MySQL,
muda `DB_CONNECTION` e as variáveis `DB_*` no `api/.env`.

# Twendenawa

Plataforma de transporte escolar para várias escolas: cada escola gere os seus
estudantes, motoristas, veículos e rotas, e as famílias acompanham as viagens em
tempo real. *"Vamos bem, vamos longe!"*

## Estrutura

| Pasta | Conteúdo |
|---|---|
| `api/` | **v2** — backend em Laravel 12, só API REST (`/api/v1`), Sanctum, Reverb |
| `web/` | **v2** — frontend em React + TypeScript (Vite, shadcn/ui), em construção ([web/README.md](web/README.md)) |
| `docs/` | Plano de arquitectura e decisões ([PLANO-V2.md](docs/PLANO-V2.md)) |
| `legacy/` | **v1** — aplicação Laravel 11 com Blade, mantida só para consulta |

## API (desenvolvimento)

Requisitos: PHP 8.3 (com `pdo_sqlite`) e Composer.

```bash
cd api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed   # dados de demonstração; senha de todas as contas: password
```

Depois, um processo por terminal:

```bash
php artisan serve          # http://localhost:8000
php artisan reverb:start   # tempo real, ws://localhost:8080
php artisan queue:work     # entrega os eventos e as notificações
```

- Estado: `GET http://localhost:8000/api/v1/estado`
- Documentação interactiva: `http://localhost:8000/docs/api` (só com `APP_ENV=local`)
- Testes: `php artisan test`

Contas de demonstração, convenções, mapa de endpoints e guia do tempo real para o
frontend: **[api/README.md](api/README.md)**.

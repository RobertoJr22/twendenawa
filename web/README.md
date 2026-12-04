# Twendenawa Web (v2)

Frontend React da plataforma. Fala com a API em `../api` por HTTP (token Bearer) e WebSockets (Reverb).
Guia da API, contas de demonstração e eventos em tempo real: [api/README.md](../api/README.md).

- Vite, React 19, TypeScript, React Router, TanStack Query
- Tailwind 4 + shadcn/ui (componentes em `src/components/ui`)
- Laravel Echo + pusher-js (tempo real); Leaflet + OpenStreetMap (mapas)
- Vitest + Testing Library

## Correr

Requisitos: Node 20+ e a API a correr (`php artisan serve`, `reverb:start`, `queue:work`).

```bash
cd web
npm install
cp .env.example .env.local   # VITE_REVERB_APP_KEY = REVERB_APP_KEY do api/.env
npm run dev                  # http://localhost:5173
```

| Comando             | O quê                               |
|---------------------|-------------------------------------|
| `npm run dev`       | Servidor de desenvolvimento         |
| `npm test`          | Testes (Vitest)                     |
| `npm run typecheck` | Verificação de tipos                |
| `npm run build`     | Build de produção em `dist/`        |
| `npm run lint`      | Oxlint                              |

Para adicionar componentes shadcn: `npx shadcn@latest add <nome>`.

## Organização

```
src/
  lib/api.ts          cliente da API: token, erros (ApiError com .status e .campo())
  lib/tempo-real.ts   ligação ao Reverb (Echo); eventos com ponto à frente: .posicao
  lib/tipos.ts        tipos das respostas da API
  lib/catalogo.ts     useCatalogo (municípios, distritos, bairros, marcas, modelos)
  auth/               AuthProvider (sessão, login, registo, logout) e guardas de rota
  layout/             moldura da app e menu de cada papel
  notificacoes/       sino, hooks e notificações em directo
  ligacoes/           pedidos de ligação (comum a todos os papéis)
  escola/             hooks das páginas do gestor (/escolas/{id}/...)
  viagens/            mapa da viagem, badges, hooks do motorista (GPS) e canais em tempo real
  familia/            viagem actual, histórico e ausências (estudante e encarregado)
  admin/              hooks e filtros das páginas de administração
  paginas/            uma pasta/ficheiro por área
  components/         componentes partilhados (Campo, Cabecalho, Paginacao, Logo) e ui/ (shadcn)
  rotas.tsx           todas as rotas
```

Regras:
- As regras de negócio ficam na API. O frontend mostra as mensagens dela (`ApiError.message`,
  `ApiError.campo('x')` junto a cada input) e usa o campo `pode` para decidir que botões mostrar.
- Um 401 em qualquer pedido termina a sessão e volta ao login.
- Cada papel tem a sua área (`/admin`, `/escola`, `/motorista`, `/estudante`, `/encarregado`);
  as páginas comuns são `/perfil`, `/notificacoes` e `/ligacoes`.

## Estado

A Fase 8 (ver `docs/PLANO-V2.md` §10) está completa: todas as páginas de todos os papéis.

| Papel        | Páginas                                                                                      |
|--------------|----------------------------------------------------------------------------------------------|
| Todos        | login, registo, perfil, notificações em tempo real, ligações                                  |
| Admin        | escolas (criar com o primeiro gestor, editar, desactivar), utilizadores (pesquisa, filtros, activar/desactivar contas), catálogo (localização, marcas e modelos) |
| Gestor       | painel, viagens ao vivo, estudantes, motoristas, atribuições, rotas e paragens no mapa, turnos, veículos, gestores |
| Motorista    | viagem de hoje (abrir, iniciar, embarques, ocorrências, GPS, terminar) e histórico            |
| Estudante    | viagem actual ao vivo, histórico, ausências                                                   |
| Encarregado  | estudantes a cargo (com registo de filhos sem conta) e, por estudante, viagem, histórico e ausências |

Tempo real nas viagens: a posição e o estado chegam no canal `viagem.{id}`; os embarques só no
canal `escola.{id}` (têm dados dos estudantes). O GPS do motorista (`useEnvioGps`) guarda as
leituras numa fila e envia-as de 10 em 10 s, em lotes de até 50; sem rede, ficam para a próxima.
As famílias não ouvem o canal da escola: a situação do estudante muda quando chega a notificação
de embarque (canal do utilizador), e enquanto não há viagem a página verifica de minuto a minuto.
Para testar fora de horas, arranque a API com `VIAGEM_ANTECEDENCIA_MINUTOS=1440`.

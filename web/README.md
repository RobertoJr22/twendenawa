# Twendenawa Web (v2)

Frontend React da plataforma. Fala com a API em `../api` por HTTP (token Bearer) e WebSockets (Reverb).
Guia da API, contas de demonstração e eventos em tempo real: [api/README.md](../api/README.md).

- Vite, React 19, TypeScript, React Router, TanStack Query
- Tailwind 4 + shadcn/ui (componentes em `src/components/ui`)
- Laravel Echo + pusher-js (tempo real); Leaflet + OpenStreetMap (mapas, a partir da 8.3)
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
  auth/               AuthProvider (sessão, login, registo, logout) e guardas de rota
  layout/             moldura da app e menu de cada papel
  notificacoes/       sino, hooks e notificações em directo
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

Ver `docs/PLANO-V2.md` §10. Feito: 8.1 (base: login, registo, perfil, layout por papel,
notificações em tempo real) e 8.2 (ligações: recebidos, enviados, activas, histórico, novo pedido
com pesquisa por @username ou escola) e 8.3 (gestor: painel, turnos, rotas e paragens no mapa,
veículos, motoristas, estudantes, atribuições, gestores) e 8.4 (viagens: lista do dia e viagem
ao vivo no mapa para o gestor; motorista: viagem de hoje com abrir/iniciar/terminar/cancelar,
embarques, ocorrências, envio do GPS e histórico) e 8.5 (famílias: viagem actual ao vivo com a
paragem do estudante realçada, histórico e avisos de ausência, para o estudante e para o
encarregado; o encarregado regista filhos sem conta). As restantes páginas mostram
"chega na sub-fase 8.x".

Tempo real nas viagens: a posição e o estado chegam no canal `viagem.{id}`; os embarques só no
canal `escola.{id}` (têm dados dos estudantes). O GPS do motorista (`useEnvioGps`) guarda as
leituras numa fila e envia-as de 10 em 10 s, em lotes de até 50; sem rede, ficam para a próxima.
As famílias não ouvem o canal da escola: a situação do estudante muda quando chega a notificação
de embarque (canal do utilizador), e enquanto não há viagem a página verifica de minuto a minuto.
Para testar fora de horas, arranque a API com `VIAGEM_ANTECEDENCIA_MINUTOS=1440`.

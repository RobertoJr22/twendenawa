# Twendenawa v2 — Plano de arquitectura

> Estado: **Fases 0–8 concluídas** (API em `api/`, frontend em `web/`). Por fazer: ver o fim da §9.
> Decisões já tomadas: Laravel 12 (só API) · monorepo `api/` + `web/` (React, depois) · base de dados nova (sem migrar dados) · autenticação por token (Sanctum) para servir web agora e app móvel depois.

---

## 1. O que muda e porquê

| Hoje (v1) | v2 |
|---|---|
| Controllers que devolvem views Blade, com consultas SQL longas lá dentro | API REST `/api/v1`, controllers finos; a lógica vive em **Actions/Services** |
| Permissões feitas nas views (esconder botões) | Permissões no servidor: **middleware de papel + Policies** em cada pedido |
| Campo `estado` (0,1,2,3,4) com significados diferentes em cada tabela | **Enums** com nomes (`pendente`, `aceite`, `recusado`…) e uma coluna `ativo` / soft deletes à parte |
| Ligações (escola↔motorista, escola↔estudante, encarregado↔estudante) cada uma com regras próprias | **Um só mecanismo de "pedido de ligação"** (como pedido de amizade), igual para as três |
| `server.js` (Socket.IO) separado, com token próprio | **Laravel Reverb** (já está nas dependências) com canais privados autorizados pelas Policies |
| Stored procedures fora das migrações | Tudo em migrações + Eloquent; `php artisan migrate --seed` monta a base completa |
| Sem testes | Testes de feature para cada endpoint (Pest) |
| Sem documentação de API | Documentação OpenAPI gerada automaticamente (Scramble) |

---

## 2. Base de dados — problemas encontrados e correcção

| # | Problema na v1 | Correcção na v2 |
|---|---|---|
| 1 | `estado` inteiro com significados diferentes (em `escolas_motoristas` 3 = convite, em `estudantes_responsavels` 2/4 = pedido de um ou outro lado) | Enum `estado` com nomes + coluna `solicitado_por` (quem fez o pedido) |
| 2 | Telefones como `integer` (perde o `+244`, zeros, espaços) | `string` normalizada em formato E.164 |
| 3 | `rotas.nome` e `rotas.PontoB` únicos **em toda a plataforma** — duas escolas não podem ter destino "Viana" | Únicos **por escola** (`unique(escola_id, nome)`) |
| 4 | Rota é só texto "Ponto A → Ponto B" | Rota com **paragens ordenadas** (nome + coordenadas); cada estudante tem a sua paragem |
| 5 | `escolas_estudantes` e `estudantes_rotas` duplicam a mesma ligação com estados separados | Uma tabela `matriculas` (escola, estudante, rota, paragem, estado) |
| 6 | `carteiras` é uma tabela 1:1 só com o número da carta | Colunas `carta_numero` e `carta_validade` em `motoristas` |
| 7 | `sexos` e `tipo_usuarios` são tabelas para valores fixos | Enums PHP (`Sexo`, `Papel`) |
| 8 | Turnos globais (Manhã/Tarde) iguais para todas as escolas | **Turnos por escola** |
| 9 | `dados_viagems` mistura estudantes a bordo **e** relatórios (linhas com `estudantes_id` nulo) | `embarques` (quem entrou/saiu e quando) e `ocorrencias` (relatórios) separados |
| 10 | `viagems` só tem `motorista` e `estado` | Viagem com escola, atribuição, rota, veículo, turno, **tipo (ida/regresso)**, data, `iniciada_em`, `terminada_em` |
| 11 | Localização não é guardada (só passa pelo socket) | `posicoes` da viagem guardadas (histórico do trajecto + última posição) |
| 12 | Escola é um utilizador: só uma pessoa consegue gerir a escola | `escolas` é uma entidade; **vários gestores** (utilizadores) por escola |
| 13 | Desactivar = `estado = 0` à mão em várias tabelas | `ativo` + soft deletes (`deleted_at`) |
| 14 | Nomes misturados (`viagems`, `Responsavels`, `motoristas_id`) | Nomes consistentes em português, `*_id` no singular, `$table` explícito nos models |
| 15 | Stored procedures `GetMotoristasByEscola` / `GetVeiculosDisponiveis` não estão nas migrações | Removidas; consultas Eloquent com scopes |
| 16 | Poucas chaves estrangeiras e índices | FKs com `restrict`/`cascade` pensados e índices nas colunas de pesquisa |

### 2.1 Modelo de dados v2

```
users                 id, nome, email, username, telefone, password, papel(enum), ativo, foto, timestamps, deleted_at
                      papel: admin | gestor_escola | motorista | estudante | encarregado

municipios / distritos / bairros   (catálogo, como hoje)

escolas               id, nome, nif, telefone, email, bairro_id, morada, foto, ativo, timestamps, deleted_at
escola_gestores       escola_id, user_id, cargo                -- vários gestores por escola

turnos                id, escola_id, nome, hora_ida, hora_regresso, ativo      -- unique(escola_id, nome)

marcas / modelos      (catálogo)
veiculos              id, escola_id, modelo_id, matricula(unique), vin(unique), capacidade, ativo, deleted_at

rotas                 id, escola_id, nome, descricao, ativo, deleted_at       -- unique(escola_id, nome)
paragens              id, rota_id, ordem, nome, latitude, longitude

motoristas            id, user_id, data_nascimento, bi, sexo, endereco, carta_numero, carta_validade
estudantes            id, user_id, data_nascimento, sexo, endereco
encarregados          id, user_id, data_nascimento, bi, sexo, endereco

-- Ligações (todas com o mesmo formato de "pedido de amizade")
escola_motoristas     id, escola_id, motorista_id, estado, solicitado_por, respondido_em, terminado_em
matriculas            id, escola_id, estudante_id, rota_id, paragem_id, turno_id, estado, solicitado_por, respondido_em, terminado_em
encarregado_estudante id, encarregado_id, estudante_id, parentesco, estado, solicitado_por, respondido_em, terminado_em
                      estado: pendente | aceite | recusado | cancelado | terminado

-- Operação
atribuicoes           id, escola_id, motorista_id, veiculo_id, rota_id, turno_id, inicio, fim
                      (motorista só pode ter 1 atribuição activa; veículo só 1 por turno)
viagens               id, atribuicao_id, escola_id, motorista_id, veiculo_id, rota_id, turno_id,
                      tipo(ida|regresso), data, estado(preparacao|em_curso|concluida|cancelada),
                      iniciada_em, terminada_em
embarques             id, viagem_id, estudante_id, paragem_id, embarcou_em, desembarcou_em, ausente(bool)
ocorrencias           id, viagem_id, motorista_id, categoria, descricao, created_at
posicoes              id, viagem_id, latitude, longitude, velocidade, registada_em

notifications         (tabela padrão do Laravel)
personal_access_tokens (Sanctum)
```

---

## 3. Ligações como "pedido de amizade"

Um só fluxo para as três relações, implementado uma vez (`LigacaoService` + trait `TemEstadoDeLigacao`):

```
            pedir                aceitar
  (nada) ─────────▶ pendente ─────────────▶ aceite ──── terminar ───▶ terminado
                       │  ╲ recusar                         (qualquer lado)
                       │   ╲──────────▶ recusado
                       └── cancelar (quem pediu) ──▶ cancelado
```

- **Qualquer lado pode pedir**: a escola convida o motorista **ou** o motorista pede para entrar na escola. O mesmo para escola↔estudante e encarregado↔estudante.
- Só o **outro lado** pode aceitar ou recusar; só **quem pediu** pode cancelar.
- Regras de negócio verificadas no servidor, por exemplo: o motorista só pode ter **uma escola activa**; o estudante só uma matrícula activa; não pode haver dois pedidos pendentes iguais.
- Cada mudança gera uma notificação para o outro lado.
- **O motorista só opera depois da ligação aceite e de uma atribuição** (veículo + rota + turno) feita pela escola, como disseste.

---

## 4. Organização do código (`api/`)

```
api/app/
├── Enums/                 Papel, EstadoLigacao, EstadoViagem, TipoViagem, Sexo, CategoriaOcorrencia
├── Models/                Escola, Motorista, Estudante, Encarregado, Rota, Paragem, Veiculo, Viagem…
├── Http/
│   ├── Controllers/Api/V1/
│   │   ├── Auth/          RegistoController, SessaoController, PerfilController
│   │   ├── Admin/         EscolaController, UtilizadorController, CatalogoController
│   │   ├── Escola/        TurnoController, RotaController, ParagemController, VeiculoController,
│   │   │                  MotoristaController, MatriculaController, AtribuicaoController, ViagemController
│   │   ├── Motorista/     AtribuicaoActualController, ViagemController, EmbarqueController,
│   │   │                  PosicaoController, OcorrenciaController
│   │   ├── Estudante/     PainelController, ViagemController
│   │   ├── Encarregado/   EstudanteController, ViagemController, AusenciaController
│   │   └── Comum/         LigacaoController, NotificacaoController, LocalizacaoController (municípios…)
│   ├── Requests/          um Form Request por acção (validação)
│   ├── Resources/         um API Resource por modelo (formato JSON estável)
│   └── Middleware/        GarantirPapel, GarantirContaActiva
├── Policies/              quem pode ver/alterar cada recurso
├── Actions/               uma classe por operação de negócio: PedirLigacao, AceitarLigacao,
│                          AtribuirMotorista, IniciarViagem, RegistarEmbarque, TerminarViagem…
├── Events/ + Listeners/   EstudanteEmbarcou, ViagemIniciada… → notificações e broadcast
├── Notifications/
└── Broadcasting/          canal privado viagem.{id}
api/routes/
├── api.php                monta /api/v1 e inclui os ficheiros abaixo
├── api/auth.php · admin.php · escola.php · motorista.php · estudante.php · encarregado.php · comum.php
└── channels.php
api/tests/Feature/         um ficheiro de testes por grupo de endpoints
```

Convenções: respostas JSON padronizadas (`data`, `meta`, `errors`), paginação em listas, códigos HTTP correctos (201, 403, 404, 409, 422), mensagens de erro em português.

---

## 5. Endpoints (resumo)

> Resumo do plano original. Os caminhos reais ficaram um pouco diferentes (ver a secção 9); a referência actual é o [README da API](../api/README.md) e `/docs/api`.

**Autenticação** — `POST /auth/registo` (só papéis públicos: motorista, estudante, encarregado — o papel **nunca** vem livre do cliente) · `POST /auth/login` · `POST /auth/logout` · `GET|PATCH /auth/eu`

**Admin** — CRUD `/admin/escolas` (+ criar o 1.º gestor) · `/admin/utilizadores` (listar, activar/desactivar) · catálogos `/admin/marcas`, `/admin/modelos`

**Escola (gestor)** — CRUD `/escola/turnos`, `/escola/rotas` (+ `/rotas/{id}/paragens`), `/escola/veiculos` · `/escola/motoristas` (ligados) · `/escola/estudantes` (matrículas) · `/escola/atribuicoes` · `/escola/viagens` (em curso, histórico, embarques, ocorrências) · `/escola/painel` (números do dia)

**Ligações (todos)** — `GET /ligacoes?estado=pendente` · `POST /ligacoes` (pedir) · `POST /ligacoes/{tipo}/{id}/aceitar|recusar|cancelar|terminar` · `GET /pesquisa/utilizadores?username=` (devolve só dados públicos)

**Motorista** — `GET /motorista/atribuicao` · `GET /motorista/viagem-actual` · `POST /motorista/viagens` (abrir: ida/regresso) · `GET /motorista/viagens/{id}/estudantes-esperados` · `POST .../embarques` · `PATCH .../embarques/{id}` (desembarque/ausente) · `POST .../iniciar` · `POST .../terminar` · `POST .../posicoes` · `POST .../ocorrencias`

**Estudante** — `GET /estudante/painel` · `GET /estudante/viagens` (histórico) · `GET /estudante/viagem-actual`

**Encarregado** — `GET /encarregado/estudantes` · `GET /encarregado/estudantes/{id}/viagem-actual` · `GET .../viagens` · `POST .../ausencias` (avisar que não vai)

**Comum** — `GET /notificacoes` · `POST /notificacoes/{id}/lida` · `GET /municipios`, `/distritos?municipio=`, `/bairros?distrito=`

**Tempo real** — o motorista envia `POST .../posicoes`; a API guarda e transmite no canal privado `viagem.{id}`; só entram a escola da viagem, os estudantes a bordo/matriculados e os seus encarregados aceites.

---

## 6. Melhorias funcionais propostas

**Escola**
- Vários gestores por escola; turnos definidos pela própria escola.
- Rotas com **paragens no mapa**; cada estudante associado à sua paragem.
- **Painel**: viagens em curso, mapa da frota, embarques do dia, ocorrências.
- Histórico de viagens e relatórios por motorista, veículo e rota.
- Editar/arquivar rotas, veículos, turnos; terminar matrículas e ligações.

**Motorista**
- Ao abrir a viagem vê a **lista de estudantes esperados** da rota/turno e marca "embarcou" / "ausente" — deixa de procurar um por um pelo username.
- Iniciar/terminar com **janela de tolerância** (ex.: ±30 min) em vez da hora exacta.
- Desembarque individual (cada estudante entregue na escola ou em casa).
- Ocorrências com categoria (atraso, avaria, incidente, comportamento).

**Encarregado**
- Mapa em tempo real e **aviso de chegada próxima** à paragem.
- **Avisar ausência** ("hoje não vai") — aparece ao motorista.
- Histórico de viagens com horas de embarque/desembarque.

**Estudante**
- Painel com viagem actual, histórico e notificações.

**Admin**
- Gestão de escolas e gestores, utilizadores, catálogos e estatísticas gerais.

**Para mais tarde** — pagamentos/mensalidades, app móvel do motorista (a API já fica pronta para ela).

---

## 7. Fases de implementação

| Fase | Conteúdo | Resultado verificável |
|---|---|---|
| 0 | Criar `api/` (Laravel 12 + Sanctum + Reverb + Pest + Scramble), mover v1 para `legacy/` | `php artisan test` passa; `/docs/api` abre |
| 1 | Migrações, models, enums, factories e seeders (catálogos + dados de demo) | `migrate:fresh --seed` sem erros |
| 2 | Autenticação, papéis, middleware, Policies base | testes de registo/login/permissões |
| 3 | Admin + Escola: turnos, rotas/paragens, veículos | testes CRUD + isolamento entre escolas |
| 4 | Ligações (as três relações) + pesquisa por username + notificações | testes do fluxo pedir/aceitar/recusar/cancelar/terminar |
| 5 | Atribuições + viagens + embarques + ocorrências | testes do ciclo completo de uma viagem |
| 6 | Tempo real (posições + Reverb) + histórico | teste de broadcast e autorização de canal |
| 7 | Revisão, documentação, README de instalação | API pronta para o React |
| 8 | Frontend React em `web/` (decisões à parte) | — |

Cada fase termina com commit e testes a passar.

---

## 8. Decisões (04/12/2026)

1. **Estudantes: login opcional.** Todo o estudante é um `user` (tem username para as ligações); o estudante pequeno fica sem email/senha e não inicia sessão — o perfil é criado pelo encarregado ou pela escola (`estudantes.criado_por_id`).
2. **Rotas com paragens e coordenadas** — aprovado.
3. **Vários gestores por escola** — aprovado (`escola_gestores`).
4. **Ida e regresso são duas viagens separadas** — aprovado.
5. Relatórios/estatísticas específicos — a definir mais tarde.

---

## 9. Estado após a Fase 7 e desvios ao plano

Fases 0–7 concluídas: 91 rotas, documentação OpenAPI em `/docs/api`, testes Pest a passar e
um teste ao vivo do tempo real (Reverb + fila) feito com sucesso. Guia para o frontend em
[api/README.md](../api/README.md).

**Diferenças em relação às secções 5 e 6:**

| Plano | Implementado | Porquê |
|---|---|---|
| `/escola/turnos`, `/escola/rotas`, ... | `/escolas/{escola}/turnos`, ... | Um gestor pode gerir mais do que uma escola; a escola vai no caminho e as rotas filhas usam `scopeBindings` (id de outra escola → 404) |
| `/escola/estudantes` | `/escolas/{escola}/matriculas` | O que a escola gere é a matrícula (rota, paragem, turno), não o estudante |
| `/admin/marcas`, `/admin/modelos` | `/admin/catalogo/{tipo}` (municípios, distritos, bairros, marcas, modelos) | Um só controlador para todos os catálogos; apagar um item em uso dá 409 |
| `/municipios`, `/distritos?municipio=` | `/catalogo/municipios/{id}/distritos`, `/catalogo/distritos/{id}/bairros` | Leitura pública, em árvore |
| `GET .../estudantes-esperados`, `PATCH .../embarques/{id}` | `GET /motorista/viagens/{id}` traz `esperados`; `POST .../embarques` com `accao` (`embarcar`, `desembarcar`, `ausente`) | Um só pedido por toque do motorista; idempotente quanto possível (repetições dão 409) |
| Campo `data` nas viagens e ausências | Campo `dia` | `data` colide com o envelope `{ "data": ... }` dos recursos |
| Janela de tolerância ±30 min | Pode iniciar até 45 min antes da hora do turno (configurável); depois da hora é permitido e fica o atraso | Atrasar não deve bloquear o motorista |
| Estudante sem login criado pelo encarregado **ou pela escola** (decisão 1) | Só o encarregado cria (`POST /encarregado/estudantes`); a escola matricula por pedido de ligação | Evita que a escola crie perfis de crianças sem a família; a família continua dona da ligação |

**Acrescentado ao plano:**
- `GET /escolas/{escola}/painel`: números do dia, frota e pontos de atenção (matrículas sem transporte, pedidos pendentes, cartas a expirar).
- `GET /escolas/{escola}/viagens/{id}/trajecto` e `?trajecto=1` na viagem actual das famílias (pontos e distância).
- Aviso de **chegada próxima** (a menos de 500 m da paragem, configurável), uma vez por viagem e estudante.
- Envio de posições em lote (até 50), para quando o telemóvel fica sem rede.
- Canal `escola.{id}` para o painel dos gestores; notificações também em tempo real no canal do utilizador.
- Campo `pode` nos recursos com acções, para o frontend saber que botões mostrar.

**Ainda por fazer:** estatísticas gerais do admin e relatórios por motorista/veículo/rota
(decisão 5: a definir); pagamentos; app móvel do motorista (a API já serve).

---

## 10. Fase 8: frontend React (`web/`)

**Decisões (04/12/2026):** Vite + React 19 + TypeScript; React Router; TanStack Query para os
pedidos à API; Tailwind + shadcn/ui; Leaflet + OpenStreetMap para os mapas (sem chave);
Laravel Echo + pusher-js para o tempo real; Vitest + Testing Library. Todos os cinco papéis.

SPA que fala com a API só por token Bearer (guardado no `localStorage`). As regras de negócio
ficam na API: o frontend mostra as mensagens de erro dela e usa o campo `pode` para os botões.

| Sub-fase | Conteúdo |
|---|---|
| 8.1 | Base: projecto, cliente da API (token, 401/403/409/422), login, registo, perfil, layout e menu por papel, notificações com contador, ligação ao Reverb |
| 8.2 | Ligações (caixa de entrada, enviados, pedir, aceitar/recusar/cancelar/terminar) e pesquisa |
| 8.3 | Gestor: painel, turnos, rotas e paragens no mapa, veículos, motoristas, matrículas, atribuições, gestores |
| 8.4 | Viagens: lista e viagem ao vivo no mapa (gestor); motorista: atribuição, abrir/iniciar/terminar, embarques, ocorrências, envio do GPS do telemóvel |
| 8.5 | Famílias: viagem actual no mapa, histórico, ausências; encarregado: estudantes a cargo e filho sem login |
| 8.6 | Admin (escolas, utilizadores, catálogo), revisão, README do `web/` |

Cada sub-fase termina com commit, `tsc` e build sem erros.

Concluída a 04/12/2026: as seis sub-fases, com testes Vitest para cada área e verificação ao vivo
no browser (incluindo uma viagem com GPS, embarques e notificações às famílias). Estado das
páginas por papel: `web/README.md`.


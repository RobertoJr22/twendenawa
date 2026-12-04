# Twendenawa API (v2)

API REST do Twendenawa: transporte escolar com várias escolas, motoristas, estudantes e encarregados.
É só API (sem páginas): o frontend React em `../web` consome-a por HTTP + WebSockets.

- Laravel 12, PHP 8.3, Sanctum (tokens Bearer), Reverb (tempo real), Pest 4
- Documentação interactiva (OpenAPI, só com `APP_ENV=local`): **`/docs/api`** e **`/docs/api.json`**
- Base de todos os endpoints: **`/api/v1`**

---

## 1. Instalação

Requisitos: PHP 8.3 (extensões `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`) e Composer 2.
Em desenvolvimento usa-se SQLite: não é preciso servidor de base de dados.

```bash
cd api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed     # cria database/database.sqlite com dados de demonstração
```

O `.env.example` já traz o fuso `Africa/Luanda`, a língua `pt`, a fila em base de dados e o
Reverb com chaves de desenvolvimento. Em produção troque `REVERB_APP_KEY` e `REVERB_APP_SECRET`
por valores aleatórios e use MySQL ou PostgreSQL (`DB_CONNECTION`, `DB_HOST`, ...).

### Correr

São precisos **três processos**, um por terminal:

```bash
php artisan serve           # API em http://127.0.0.1:8000
php artisan reverb:start    # WebSockets em ws://localhost:8080
php artisan queue:work      # envia os eventos em tempo real e as notificações
```

Sem `queue:work` a API funciona, mas nada chega em tempo real (os eventos ficam na fila).

### Testes e estilo

```bash
php artisan test            # Pest; usa SQLite em memória, não toca na base de dados local
vendor/bin/pint             # formata o código
```

---

## 2. Contas de demonstração

Criadas por `php artisan migrate:fresh --seed`. Senha de todas: **`password`**.

| Login                          | Papel        | Situação                                                      |
|--------------------------------|--------------|---------------------------------------------------------------|
| `admin@twendenawa.test`        | admin        | Administra escolas, utilizadores e catálogo                   |
| `gestor@twendenawa.test`       | gestor_escola | Gere o Colégio Kinaxixi                                       |
| `motorista@twendenawa.test`    | motorista    | Ligado à escola, com atribuição (Hiace, Rota Alvalade, Manhã) |
| `motorista2@twendenawa.test`   | motorista    | Tem um convite da escola por aceitar                          |
| `encarregado@twendenawa.test`  | encarregado  | Encarregado da Ana (com login) e do Tomás (sem login)         |
| `ana@twendenawa.test`          | estudante    | Matriculada na Rota Alvalade                                  |

O login aceita email ou nome de utilizador.

---

## 3. Convenções

**Pedidos.** Envie sempre `Accept: application/json`, corpo em JSON e
`Authorization: Bearer <token>`.

**Respostas.** Um recurso vem em `{ "data": { ... } }`, uma lista em `{ "data": [ ... ] }`.
As listas paginadas trazem também `links` e `meta` (`current_page`, `last_page`, `per_page`, `total`)
e aceitam `?page=` e `?por_pagina=` (por omissão 20).

**Erros.** Sempre `{ "message": "..." }` em português, pronto a mostrar ao utilizador:

| Código | Quando                                                                                     |
|--------|--------------------------------------------------------------------------------------------|
| 401    | Sem token ou token inválido: voltar ao login                                               |
| 403    | Sem permissão (papel errado, conta desactivada, escola de outro gestor)                    |
| 404    | Não existe, **ou** pertence a outra escola (não se revela que existe)                      |
| 409    | Regra de negócio: "A viagem não está em curso.", "Já tem uma viagem aberta.", ...          |
| 422    | Validação: `message` + `errors: { campo: ["mensagem", ...] }`, para mostrar junto a cada campo |
| 429    | Demasiados pedidos (login: 5 tentativas por minuto)                                        |

**Campos.**
- Datas em `YYYY-MM-DD`; data-hora em ISO 8601 com fuso (`2026-12-04T07:15:00+01:00`).
- A data de uma viagem, ausência ou painel chama-se **`dia`** (não `data`, para não colidir com o envelope).
- Os recursos com acções trazem **`pode`**: `{ "aceitar": true, "cancelar": false, ... }`. O frontend
  decide que botões mostrar a partir daqui, em vez de repetir as regras de negócio.

**Papéis.** `admin`, `gestor_escola`, `motorista`, `estudante`, `encarregado`, em `utilizador.papel`
no login e em `GET /auth/eu`. Só motorista, estudante e encarregado se registam sozinhos;
os gestores são criados pelo admin (com a escola) ou por outro gestor da mesma escola.

---

## 4. Autenticação

```http
POST /api/v1/auth/login
{ "login": "gestor@twendenawa.test", "password": "password", "dispositivo": "web" }
```

```json
{ "data": { "token": "1|abc...", "tipo_token": "Bearer", "utilizador": { "id": 2, "papel": "gestor_escola", "...": "..." } } }
```

| Método | Caminho              | Para quê                                                 |
|--------|----------------------|----------------------------------------------------------|
| POST   | `/auth/registo`      | Criar conta (`papel`: motorista, estudante, encarregado) |
| POST   | `/auth/login`        | Obter token                                              |
| POST   | `/auth/logout`       | Revogar o token actual (os outros dispositivos continuam) |
| GET    | `/auth/eu`           | Utilizador e perfil (e as escolas, se for gestor)        |
| PATCH  | `/auth/eu`           | Actualizar dados                                         |
| PUT    | `/auth/eu/senha`     | Mudar a senha                                            |

Os campos do registo dependem do papel. Motorista: BI, carta, data de nascimento (18+ anos).
Estudante: data de nascimento e sexo. Encarregado: só nome, email, telefone e senha.
O detalhe de cada campo está em `/docs/api`.

Guarde o token e envie-o em todos os pedidos. Um 401 em qualquer pedido significa sessão
terminada; um 403 de conta desactivada também deve levar ao login.

---

## 5. Mapa de endpoints

Todos sob `/api/v1`. A lista completa, com campos e respostas, está em `/docs/api`.

### Público
- `GET /estado`: a API está viva
- `GET /catalogo/municipios`, `/municipios/{id}/distritos`, `/distritos/{id}/bairros`
- `GET /catalogo/marcas`, `/marcas/{id}/modelos`

### Qualquer utilizador autenticado
- **Ligações** (pedidos de amizade): `GET/POST /ligacoes`, `GET /ligacoes/{tipo}/{id}`,
  `POST /ligacoes/{tipo}/{id}/{accao}`. Ver a secção 6.
- **Pesquisa**: `GET /pesquisa/utilizadores?username=` (mínimo 3 letras, só dados públicos),
  `GET /pesquisa/escolas?nome=`
- **Notificações**: `GET /notificacoes` (com `meta.nao_lidas`), `POST /notificacoes/{id}/lida`,
  `POST /notificacoes/lidas`

### Admin: `/admin/...`
- `escolas` (listar; criar, já com o primeiro gestor), `escolas/{id}/activar`, `escolas/{id}/desactivar`
- `utilizadores` (listar, ver; `PATCH utilizadores/{id}/estado` activa ou desactiva)
- `catalogo/{tipo}`, com `tipo` = `municipios`, `distritos`, `bairros`, `marcas` ou `modelos`
  (criar, editar, apagar; apagar um item em uso dá 409)

### Gestor: `/escolas/{escola}/...`
Só para os gestores dessa escola. O id da escola vem de `GET /auth/eu`.
- `GET/PATCH /escolas/{escola}`: dados da escola
- `painel`: resumo do dia (viagens por estado, estudantes transportados, ausências, ocorrências,
  frota e pontos de atenção como matrículas sem transporte e cartas a expirar)
- `gestores`: listar, adicionar, remover
- `turnos`, `rotas`, `rotas/{rota}/paragens` (e `paragens/ordenar`), `veiculos`: CRUD
- `motoristas`: motoristas ligados (os convites fazem-se em `/ligacoes`)
- `matriculas`: estudantes matriculados (`?sem_transporte=1`: falta rota, paragem ou turno);
  `PATCH matriculas/{id}` muda rota, paragem e turno
- `atribuicoes`: motorista + veículo + rota + turno; `POST atribuicoes/{id}/terminar`
- `viagens` (filtros `?dia=`, `?de=&ate=`, `?estado=`, `?tipo=`, ...), `viagens/{id}` (com os
  estudantes esperados), `viagens/{id}/trajecto`

### Motorista: `/motorista/...`
- `GET atribuicao`: o que conduz, onde e a que horas
- `GET viagem-actual`: a viagem aberta, se houver
- `GET viagens`: histórico; `POST viagens` abre a viagem de hoje (`{ "tipo": "ida" | "regresso" }`)
- `GET viagens/{id}`: viagem e lista de estudantes esperados
- `POST viagens/{id}/iniciar`, `/terminar`, `/cancelar`
- `POST viagens/{id}/embarques`: `{ "estudante_id": 7, "accao": "embarcar" | "desembarcar" | "ausente" }`
- `POST viagens/{id}/ocorrencias`: `categoria` (`atraso`, `avaria`, `incidente`, `comportamento`,
  `outro`) e `descricao`; avisa os gestores
- `POST viagens/{id}/posicoes`: GPS, ver a secção 7

Ciclo da viagem: **abrir** (preparação) → **iniciar** (em curso; não antes de 45 min da hora
do turno) → **terminar** (quem ainda estiver a bordo é desembarcado). Só se cancela antes de iniciar.

### Estudante: `/estudante/...`
- `painel`, `viagem-actual` (`?trajecto=1`), `viagens` (histórico)
- `ausencias`: avisar que falta (`dia` e `tipo`: `dia_todo`, `ida` ou `regresso`), listar, retirar

### Encarregado: `/encarregado/...`
- `GET estudantes`: estudantes a cargo; `POST estudantes` regista um filho **sem login**
  (fica logo ligado ao encarregado)
- `estudantes/{id}/viagem-actual` (`?trajecto=1`), `estudantes/{id}/viagens`
- `estudantes/{id}/ausencias` (listar, avisar) e `DELETE ausencias/{id}`

---

## 6. Ligações (pedidos de amizade)

Nenhuma relação é criada à força: um lado pede, o outro aceita.

| `tipo`                  | Liga                    | Quem pode pedir e o que indica                                   |
|-------------------------|-------------------------|------------------------------------------------------------------|
| `escola_motorista`      | escola ↔ motorista      | gestor: `username` do motorista; motorista: `escola_id`          |
| `matricula`             | escola ↔ estudante      | gestor: `username` (+ `rota_id`, `paragem_id`, `turno_id`); estudante: `escola_id`; encarregado: `escola_id` + `username` do estudante a cargo |
| `encarregado_estudante` | encarregado ↔ estudante | qualquer dos dois: `username` do outro (+ `parentesco`)          |

Estados: `pendente` → `aceite`, `recusado` ou `cancelado`; `aceite` → `terminado`.
Acções em `POST /ligacoes/{tipo}/{id}/{accao}`: `aceitar` e `recusar` (o outro lado),
`cancelar` (quem pediu), `terminar` (qualquer lado, depois de aceite).
O campo `pode` de cada ligação diz que botões mostrar.
`GET /ligacoes?direcao=recebidos` é a caixa de entrada; `?direcao=enviados` são os pedidos feitos.

Um encarregado com ligação aceite fala pelo estudante (por exemplo, pede a matrícula de um
filho sem login). Cada mudança gera uma notificação `ligacao` para o outro lado.

---

## 7. Tempo real (Reverb)

O Reverb fala o protocolo Pusher, por isso o frontend usa **Laravel Echo + pusher-js**.

```js
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
window.Pusher = Pusher;

const echo = new Echo({
  broadcaster: 'reverb',
  key: import.meta.env.VITE_REVERB_APP_KEY,   // = REVERB_APP_KEY da API
  wsHost: import.meta.env.VITE_REVERB_HOST,    // localhost
  wsPort: import.meta.env.VITE_REVERB_PORT,    // 8080
  forceTLS: false,
  enabledTransports: ['ws', 'wss'],
  authEndpoint: 'http://127.0.0.1:8000/api/broadcasting/auth',
  auth: { headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' } },
});
```

A autorização dos canais é em **`/api/broadcasting/auth`** (não `/broadcasting/auth`) e usa
o mesmo token Bearer.

### Canais e eventos

Os eventos têm nomes próprios: no Echo escute-os **com um ponto à frente** (`.posicao`);
sem o ponto, o Echo procura `App\Events\...`.

| Canal (privado)            | Quem entra                                                         | Eventos                                   |
|----------------------------|--------------------------------------------------------------------|-------------------------------------------|
| `viagem.{id}`              | gestores da escola, o motorista, estudantes da rota/turno e os seus encarregados; só enquanto a viagem está aberta | `.posicao`, `.viagem.estado` |
| `escola.{id}`              | gestores da escola                                                 | `.posicao`, `.viagem.estado`, `.embarque` |
| `App.Models.User.{id}`     | o próprio utilizador                                               | notificações                              |

```js
echo.private(`viagem.${viagemId}`)
  .listen('.posicao', (e) => moverMarcador(e))
  .listen('.viagem.estado', (e) => actualizarEstado(e));

echo.private(`App.Models.User.${eu.id}`)
  .notification((n) => mostrarAviso(n.type, n.mensagem));
```

Os embarques **não** passam no canal da viagem (uma família não vê os filhos das outras):
cada família recebe os do seu estudante como notificação.

O `GET .../viagem-actual` das famílias devolve o nome do canal em `canal` e, com `?trajecto=1`,
os pontos já percorridos. Desenhe o trajecto com isso e acrescente depois as posições do canal.

### Tipos de notificação

Chegam em tempo real no canal do utilizador e ficam guardadas em `GET /notificacoes`.

| `type`            | Para quem                  | Quando                                                       |
|-------------------|----------------------------|--------------------------------------------------------------|
| `ligacao`         | o outro lado da ligação    | pedido novo, aceite, recusado, cancelado ou terminado        |
| `embarque`        | estudante e encarregados   | embarcou, desembarcou, marcado ausente                       |
| `chegada_proxima` | estudante e encarregados   | o transporte está a menos de 500 m da paragem (uma vez por viagem) |
| `ocorrencia`      | gestores da escola         | o motorista registou uma ocorrência                          |

### Posições GPS (motorista)

```http
POST /api/v1/motorista/viagens/{id}/posicoes
{ "posicoes": [ { "latitude": -8.83, "longitude": 13.24, "velocidade": 30, "registada_em": "2026-12-04T07:10:00+01:00" } ] }
```

Só com a viagem em curso. Até 50 posições por envio: sem rede, o telemóvel guarda-as e envia
o lote quando voltar. `registada_em` é opcional (por omissão, agora). Limite: 120 pedidos por minuto.

---

## 8. Configuração da plataforma

Em `config/twendenawa.php`, afinável no `.env`:

| Variável                          | Por omissão | Efeito                                                       |
|-----------------------------------|-------------|--------------------------------------------------------------|
| `VIAGEM_ANTECEDENCIA_MINUTOS`     | 45          | Quanto tempo antes da hora do turno se pode iniciar a viagem |
| `VIAGEM_RAIO_APROXIMACAO_METROS`  | 500         | Distância à paragem para o aviso de chegada próxima          |

Para testar viagens fora de horas em desenvolvimento, use `VIAGEM_ANTECEDENCIA_MINUTOS=1440`.

---

## 9. Organização do código

```
app/
  Actions/        regras de negócio (CriarEscola, PedirLigacao, CicloDaViagem, RegistarPosicoes, ...)
  Broadcasting/   autorização de canais (ViagemChannel)
  Enums/          Papel, EstadoLigacao, TipoLigacao, EstadoViagem, ...
  Events/         eventos em tempo real (posicao, viagem.estado, embarque)
  Http/
    Controllers/Api/V1/{Admin,Auth,Comum,Escola,Motorista,Estudante,Encarregado}
    Requests/     validação (mensagens em português)
    Resources/    forma das respostas JSON
  Models/  Notifications/  Policies/  Support/
routes/api/v1/    um ficheiro por área, carregados automaticamente sob /api/v1
tests/Feature/    testes por área (Pest)
```

Controladores finos: validam com um Form Request, chamam uma Action e devolvem um Resource.
As rotas de escola usam `scopeBindings`, por isso um id de outra escola dá 404 sem código extra.

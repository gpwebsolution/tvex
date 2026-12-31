# API `/api/v1` — TVEX

Status: **implementada na Etapa 4, verificada na Etapa 5, ampliada nas Etapas 6 e 8 e consumida pelo app Android/Kotlin da Etapa 11** (cobertura por testes de feature, testes JVM do app e validação do APK debug em emulador Android 15 e celular físico Xiaomi; dispositivo Android TV dedicado ainda pendente).

Base: `/api/v1`. Todas as respostas são JSON. A autenticação usa **Bearer token próprio do TVEX**: o token é entregue uma única vez ao cliente e armazenado no banco apenas como hash SHA-256 (`api_tokens.token_hash`). Não é necessário instalar Sanctum.

## Convenções

- Sucesso simples: `{ "data": ... }`.
- Listagens paginadas: `{ "data": [...], "links": {...}, "meta": {...} }`, com `page` e `per_page` (máximo 50).
- Erro padronizado: `{ "error": { "code": "...", "message": "...", "details": {...} } }`.
- Validação: HTTP 422 com `error.code = validation_error` e `error.details` no formato campo → mensagens.
- Rate limit: 120 req/min por token/IP para a API; endpoints públicos de autenticação limitados a 30 req/min por IP. Excedeu: HTTP 429 `too_many_requests`.
- Visibilidade: somente conteúdo com fonte `MediaSource` **ativa, verificada, com licença/detentor/tipo/link/territórios preenchidos e dentro da validade** (`MediaSource::authorized()`) é listado ou reproduzido. Canais também precisam estar `active = true`.
- Campos internos de `MediaSource` (licença, direitos, territórios, auditoria, falhas etc.) nunca são devolvidos pela API.
- Usuário bloqueado recebe HTTP 403 `user_blocked` mesmo com token válido; o login também é bloqueado.
- Perfil ativo: endpoints de dados do usuário e do catálogo autenticado usam o perfil ativo. Envie `X-Profile-Id` (ou `profile_id`) para escolher um perfil; sem o cabeçalho, é usado o perfil principal. Se o perfil tiver PIN, envie `X-Profile-Pin` (ou `profile_pin`); erros: `423 profile_pin_required`, `423 profile_locked` e `422 profile_pin_invalid`.
- Catálogo e reprodução são públicos, mas aceitam `Authorization: Bearer` opcional + `X-Profile-Id`: com um token/perfil válidos, as mesmas restrições de perfil infantil são aplicadas; sem token, não há restrição de perfil. Token inválido em rota pública com Bearer retorna `401 unauthenticated`.

## Versão do app (público)

### `GET /app/version`

Retorna a versão mais recente configurada no admin (chaves `app_version_code`, `app_version_name`, `app_download_url` e `app_update_notes` em `settings`). Campos vazios ou URL que não use `http`/`https` viram `null`.

```json
{
  "data": {
    "version_code": 2,
    "version_name": "1.1.0",
    "download_url": "https://exemplo.com/tvex-1.1.0.apk",
    "notes": "Correções e melhorias"
  }
}
```

## Autenticação

### `POST /auth/login` (público)

Corpo: `email`, `password`, `device_name` (opcional, até 100 caracteres).

```json
{
  "data": {
    "token": "tvex_...",
    "token_type": "Bearer",
    "token_name": "TV Sala",
    "expires_at": null,
    "user": { "id": 1, "name": "Ana", "email": "ana@example.com", "avatar_url": null, "profiles": [] }
  }
}
```

Erros: `401 invalid_credentials`, `403 user_blocked`, `422 validation_error`.

### `POST /auth/logout` (Bearer)

Revoga o token atual. Resposta: `200 { "data": { "message": "Sessão encerrada." } }`.

### `GET /auth/me` (Bearer)

Retorna o usuário autenticado, incluindo a lista resumida de `profiles` (`id`, `name`, `avatar_url`, `is_kids`, `is_main`, `has_pin`). Erros: `401 unauthenticated`, `403 user_blocked`.

## Perfis (Bearer)

Cada conta tem até **5 perfis**; todo usuário novo recebe um perfil principal automaticamente. Excluir um perfil mantém pelo menos um perfil na conta. Respostas usam o formato `{ "data": ... }`; erros de limite/validação retornam `422 validation_error` (ou `profile` em `details`).

### `GET /profiles`

Lista os perfis da conta, com o principal primeiro. Cada perfil contém `id`, `name`, `avatar_url`, `is_kids`, `is_main` e `has_pin`; `pin_hash` nunca é exposto.

### `POST /profiles`

Cria um perfil. Campos: `name` (obrigatório, até 60), `is_kids` (booleano), `pin` (opcional, 4 a 6 dígitos), `avatar` (opcional, multipart, JPG/PNG/WebP até 2 MB). Retorna `201` com o perfil criado. O PIN é armazenado com hash.

### `PUT /profiles/{profile}`

Atualiza um perfil da conta. Campos: `name` (obrigatório), `is_kids`, `pin` (novo PIN; vazio mantém o atual), `remove_pin` (booleano), `avatar` e `remove_avatar` (booleano). Retorna o perfil atualizado. Perfil de outro usuário: `403 forbidden`.

### `DELETE /profiles/{profile}`

Exclui um perfil da conta (favoritos/histórico do perfil são removidos em cascata). Retorna `204`. Perfil de outro usuário: `403 forbidden`; tentar excluir quando resta apenas um perfil: `422 validation_error`.

### PIN e bloqueio

Ao selecionar/consultar um perfil com PIN, erros consecutivos incrementam `pin_attempts`; após 5 tentativas o perfil fica bloqueado por 15 minutos (`pin_locked_until`). Durante o bloqueio, qualquer tentativa retorna `423 profile_locked`, mesmo com o PIN correto. PIN ausente: `423 profile_pin_required`; PIN incorreto: `422 profile_pin_invalid`.


### Login da TV por código

1. `POST /auth/device` (público), corpo opcional `device_name`. Retorna `201`:

```json
{
  "data": {
    "device_code": "9f2c...64 caracteres hex...",
    "user_code": "ABCD-EFGH",
    "device_name": "Android TV",
    "verification_url": "http://localhost:8000/tv/entrar?code=ABCD-EFGH",
    "expires_at": "2026-12-31T12:10:00-03:00",
    "interval": 5
  }
}
```

`device_code` é secreto, longo (256 bits) e só deve ser guardado pela TV; o servidor mantém apenas o hash SHA-256 (`device_codes.device_code_hash`). `user_code` é o código curto mostrado na tela e usado no site; ele **não** permite consultar o token.

2. O usuário abre `verification_url`, entra na conta e confirma no site em `/tv/entrar`: primeiro informa o `user_code` e, na tela seguinte, vê o **nome do aparelho** (`device_name`) antes de clicar em **Autorizar acesso**. A confirmação é limitada a 10 tentativas por minuto por usuário/IP.
3. A TV consulta `GET /auth/device/{device_code}` a cada `interval` segundos (máximo de 120 consultas por código; depois `429 too_many_requests`):
   - Pendente: `200 { "data": { "status": "pending", "expires_at": "...", "interval": 5 } }`.
   - Aprovado: `200 { "data": { "status": "approved", "token": "tvex_...", "token_type": "Bearer", "token_name": "...", "expires_at": null, "user": {...} } }`. O código é consumido e não devolve outro token.
   - Código inexistente (ou uso do `user_code` no lugar do `device_code`): `404 invalid_device_code`.
   - Expirado (10 min) ou já consumido: `410 device_code_expired` / `410 device_code_consumed`.
   - Tentativas de consulta excedidas: `429 too_many_requests`.

## Catálogo (público; filtros opcionais por perfil com Bearer)

### `GET /home`

Retorna `data.banners`, `data.rows` e `data.channels`. Banners e fileiras só incluem obras reproduzíveis. Cada fileira tem `key`, `title`, `type` (`movie`/`series`) e `items`. Fileiras: `popular_movies`, `top_rated_movies`, `latest_movies`, `popular_series`, `featured_series`, `cartoons`, `documentaries`, `classics`.

### Filmes

- `GET /movies` — filmes `kind=standard`. Filtros: `q`, `genre` (id), `year`, `rating`, `sort` (`recent|rating|title|oldest`), `page`, `per_page`.
- `GET /cartoons` — filmes `kind=cartoon`, mesmos filtros.
- `GET /documentaries` — filmes `kind=documentary`, mesmos filtros.
- `GET /movies/{movie}` — aceita id numérico ou slug. `404 not_found` se não houver fonte autorizada.

Objeto de filme: `id`, `type`, `title`, `slug`, `original_title`, `overview`, `kind`, `released_on`, `runtime`, `rating`, `age_rating`, `poster_url`, `backdrop_url`, `trailer_url`, `category`, `genres`, `credits`, `playable`.

### Séries, temporadas e episódios

- `GET /series` — séries com ao menos um episódio reproduzível; filtros `q`, `genre`, `year`, `rating`, `sort`, `page`, `per_page`.
- `GET /series/{series}` — aceita id ou slug; inclui `seasons` com apenas episódios reproduzíveis.
- `GET /series/{series}/seasons` — lista de temporadas com episódios reproduzíveis.
- `GET /series/{series}/seasons/{season}` — temporada por id ou número, com episódios reproduzíveis.
- `GET /episodes/{episode}` — detalhe de episódio reproduzível, com temporada e série.

### Canais e taxonomias

- `GET /channels` — canais ativos com fonte autorizada; filtros `category` (slug), `q`, `page`, `per_page`.
- `GET /channels/{channel}` — aceita id ou slug; `404` para canal inativo ou sem fonte.
- `GET /genres` — gêneros (`id`, `name`, `slug`).
- `GET /categories` — categorias de conteúdo (`id`, `name`, `slug`).
- `GET /channel-categories` — categorias de canais com `channels_count` de canais ativos reproduzíveis.

### `GET /search?q=`

Busca com no mínimo 2 caracteres. Retorna `data.movies`, `data.cartoons`, `data.documentaries`, `data.series` e `data.channels` (até 12 cada), somente conteúdo reproduzível. Com menos de 2 caracteres, retorna grupos vazios.

## Reprodução (pública)

- `GET /playback/movie/{movie}` — id ou slug.
- `GET /playback/episode/{episode}` — id numérico; inclui `series`, `season`, `episode_number`, `previous_episode_id` e `next_episode_id` (somente episódios reproduzíveis).
- `GET /playback/channel/{channel}` — id ou slug; somente canal ativo.

Resposta (filme/episódio/canal):

```json
{
  "data": {
    "type": "movie",
    "id": 10,
    "title": "Filme",
    "is_live": false,
    "url": "https://exemplo.com/video.m3u8",
    "format": "hls",
    "mime": "application/x-mpegURL",
    "subtitles": [
      { "label": "Português", "lang": "pt", "url": "https://exemplo.com/pt.vtt" }
    ],
    "alternatives": [
      { "url": "https://exemplo.com/alt.mp4", "format": "mp4", "mime": "video/mp4", "subtitles": [] }
    ]
  }
}
```

- Fontes ordenadas por `priority` (maior primeiro); a primeira vai nos campos principais e as demais em `alternatives`.
- Canal ao vivo retorna `is_live: true`; episódio/filme `is_live: false`.
- Sem fonte autorizada ou conteúdo oculto: `404 not_found`; `source_unavailable` caso a coleção chegue vazia.
- Não são expostos `license`, `rights_holder`, `license_type`, `rights_url`, `territories`, `verified_by`, `last_test_error`, `consecutive_failures` nem `auto_disabled`.

## Usuário (Bearer)

### Favoritos

- `GET /favorites` — paginado (`per_page`), somente do perfil ativo; oculta itens que perderam a fonte autorizada ou não são permitidos ao perfil infantil. Cada item: `id`, `type`, `created_at`, `item`.
- `POST /favorites` — corpo `{ "type": "movie|series|channel", "id": 123 }`. Retorna `201` ao criar ou `200` se já existir no perfil ativo; `404` se o conteúdo não estiver disponível ou não for permitido ao perfil.
- `DELETE /favorites/{favorite}` — somente o dono e o perfil ativo; `204` ao remover, `403 forbidden` para outro usuário/perfil.

### Histórico

- `GET /history` — paginado (`per_page`), somente do perfil ativo e itens ainda reproduzíveis/permitidos ao perfil. Campos: `id`, `type`, `position`, `duration`, `progress`, `watched_at`, `item`.
- `GET /continue-watching` — lista os itens em andamento do perfil ativo (filmes e episódios com fonte autorizada, posição > 0 e progresso abaixo de 98%/5 segundos do fim). Parâmetro `limit` opcional de 1 a 50 (padrão 20). Canais, itens concluídos e conteúdos sem fonte autorizada são omitidos. Retorna `{ "data": [ { "id", "type", "position", "duration", "progress", "watched_at", "item" } ] }`, ordenado por `watched_at` decrescente.
- `POST /history` — corpo `{ "type": "movie|episode|channel", "id": 123, "position": 42, "duration": 100 }`. Posição é limitada à duração; para `channel`, posição e duração são gravadas como `0`. `404` para conteúdo não reproduzível ou não permitido ao perfil ativo.
- `DELETE /history/{id}` — remove um registro do perfil ativo; `204`.
- `DELETE /history` — limpa todo o histórico do perfil ativo; `204`.

## Códigos de erro

| HTTP | `error.code` | Situação |
|---|---|---|
| 401 | `unauthenticated` | Token ausente, inválido ou expirado |
| 401 | `invalid_credentials` | Login com e-mail/senha incorretos |
| 403 | `user_blocked` | Conta bloqueada |
| 403 | `forbidden` | Recurso de outro usuário |
| 404 | `not_found` | Recurso inexistente ou sem fonte autorizada |
| 404 | `invalid_device_code` | Código de TV inexistente |
| 405 | `method_not_allowed` | Método HTTP não suportado |
| 410 | `device_code_expired` / `device_code_consumed` | Código de TV expirado ou já usado |
| 422 | `validation_error` | Dados inválidos (`details` por campo) |
| 422 | `profile_pin_invalid` | PIN do perfil incorreto (`details` por campo) |
| 423 | `profile_pin_required` | Perfil com PIN exige `X-Profile-Pin` |
| 423 | `profile_locked` | Perfil bloqueado temporariamente por tentativas de PIN |
| 429 | `too_many_requests` | Rate limit excedido |

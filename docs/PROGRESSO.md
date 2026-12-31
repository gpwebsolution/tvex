# Progresso — TVEX (links, integrações e API do APK)

Atualizado em: 31/12/2026

## Visão geral

| Etapa | Status | Resumo |
|---|---|---|
| 0. Ambiente e diagnóstico | Concluída | PHP do servidor confirmado (8.5.4); requisito alinhado para PHP 8.4.1+; suíte inicial validada (50 testes) |
| 1. Links de vídeo (`MediaSourceService`) | Não iniciada | |
| 2. Player | Não iniciada | |
| 3. Importações (TMDB, TVmaze, Internet Archive) | Não iniciada | |
| 4. API `/api/v1` | Não iniciada | |
| 5. Verificação final | Não iniciada | |

## Etapa 0 — ambiente e diagnóstico

### Ambiente local verificado

- PHP CLI: `8.5.4` (`/usr/bin/php8.5`), Composer `2.10.3`.
- Extensões presentes: `pdo_mysql`, `pdo_sqlite`, `curl`, `mbstring`, `openssl`, `zip`, entre outras.
- Laravel: `13.50.0`.
- Testes iniciais (`php artisan test`): **50 testes, 739 asserções, todos passando** (SQLite em memória).
- `git status` inicial: árvore limpa na branch `main`, commit `3f747b0`.

### Divergência de PHP confirmada

- `composer.json` declara `"php": "^8.3"`.
- `README.md` declara `PHP 8.3+`.
- `composer.lock` contém Symfony `8.2.x` (console, http-foundation, http-kernel, routing, etc.) exigindo `php >= 8.4.1`.
- `composer why-not php 8.3` lista 16 pacotes Symfony 8.2 bloqueando a instalação em PHP 8.3.
- O servidor informado pelo usuário usa **PHP 8.5.4**, mesma versão do ambiente local.

**Decisão aplicada:** manter o lock atual e atualizar o requisito para PHP 8.4.1+:
- `composer.json`: `"php": "^8.4.1"`.
- `composer.lock`: hash e plataforma atualizados com `composer update --lock --no-install`.
- `README.md` e `CLAUDE.md`: requisito documentado como PHP 8.4.1+ (testado em 8.5.4).
- `composer validate --no-check-publish`: válido.
- `composer check-platform-reqs`: requisitos atendidos no PHP 8.5.4 local.
- `php artisan test`: 50 testes, 739 asserções, todos passando.

### Problemas confirmados no código (a corrigir nas próximas etapas)

#### Etapa 1 — links de vídeo

- `app/Services/MediaSourceService.php:49-60`: `verifyUrl()` faz apenas `HEAD`, desabilita redirecionamentos (`allow_redirects => false`) e aceita qualquer status `200..399` como sucesso, sem validar o destino.
- `app/Services/MediaSourceService.php:62-73`: uma única falha apaga `verified_at` e `verified_by`; não há contagem de falhas, último teste, erro ou desativação após 3 falhas.
- `routes/console.php`: agendador só executa `tvex:prune-api-logs`; não agenda verificação de fontes de filmes, episódios e canais.
- `app/Services/MediaSourceService.php:80-82` e `app/Http/Controllers/PlayerController.php:14-86`: seleciona uma fonte por `verified_at`, sem prioridade nem troca automática em caso de falha.
- `app/Http/Controllers/Admin/MediaSourceController.php` e `resources/views/admin/sources/index.blade.php`: não exibem status/último teste/motivo da falha nem botão "testar todas".
- Não há aviso sobre URL HTTP em site HTTPS (mixed content) nem sobre HLS sem CORS.

#### Etapa 2 — player

- `app/Http/Controllers/PlayerController.php:67-86`: canal ao vivo recebe `resumePosition` do histórico.
- `public/js/player.js:55-63`: player retoma posição e salva progresso sem distinguir canal ao vivo.
- `public/js/player.js:85-113`: seletor de qualidade não tem opção "Automático".
- `public/js/player.js:63-73`: evento `ended` chama `saveProgress(true)` e faz um segundo `fetch` duplicado.

#### Etapa 3 — importações

- `app/Services/TMDBService.php:24,33`: chamadas não enviam `language=pt-BR` e a chave de cache não inclui idioma.
- `app/Services/InternetArchiveService.php:15-35`: `Cache::remember` guarda `[]` quando a requisição falha (cache negativo de erro).
- `app/Jobs/ImportMovieFromTmdb.php:22-24` e `app/Jobs/ImportShowFromTvMaze.php:24-26`: retorno silencioso quando a API falha; sem `failed()`/registro de resultado no admin.
- `app/Jobs/ImportMovieFromTmdb.php:26-40` e `ImportShowFromTvMaze.php:28-49`: `updateOrCreate` sobrescreve edições manuais em reimportação.
- `resources/views/admin/movies/index.blade.php:7` e `resources/views/admin/series/index.blade.php:7`: importação exige ID manual, sem busca por nome e escolha do resultado.
- `README.md` já cita `queue:work` e `schedule:work`, mas a necessidade de ambos para importações/verificações precisa ficar explícita na documentação.

#### Etapa 4 — API `/api/v1`

- Não há Sanctum instalado (`composer.json`), nem `routes/api.php`, nem config de API no `bootstrap/app.php`.
- Não existem API Resources, controllers de API, paginação/rate limit padronizados, fluxo de login da TV por código, nem endpoints de catálogo/favoritos/histórico.
- `app/Http/Middleware/EnsureUserNotBlocked.php` atua no grupo `web`; precisará garantir bloqueio também na API.

#### Etapa 5 — verificação final

- Não existe o comando `php artisan tvex:check-links`.
- Não há testes específicos para redirecionamento, SSRF em cada salto, falhas seguidas, troca de fonte, permissões de API e todos os endpoints.

### Observações de conformidade

- `AGENTS.md` (bootstrap do Laravel Boost) pede instalação de `laravel/boost`; não foi instalado nesta etapa para respeitar a regra de não adicionar pacote sem confirmação e não alterar dependências antes da definição do PHP.
- A regra `MediaSource::authorized()` permanece a fonte única de autorização para site e API.
- Nenhuma mudança de banco será feita em migrations já aplicadas; serão criadas novas migrations.

## Próximo passo

1. Iniciar a Etapa 1 (`MediaSourceService`) com teste que falha antes da correção, cobrindo redirecionamentos, SSRF por salto, verificação, falhas seguidas e prioridade de fontes.
2. Atualizar `docs/PROGRESSO.md`, `docs/CHANGELOG.md`, `docs/api.md` e documentação de configuração durante cada etapa.
3. Commitar a Etapa 1 somente após `php artisan test` passando.

## Pendências

- [x] Definir versão de PHP do servidor e alinhar `composer.json`, `composer.lock` e `README.md` (PHP 8.5.4 informado; requisito 8.4.1+).
- [ ] Confirmar se `laravel/boost` deve ser instalado ou se `AGENTS.md` pode ser substituído pelas diretrizes do projeto.
- [ ] Confirmar disponibilidade de instalar `laravel/sanctum` na Etapa 4.
- [ ] Validar em navegador real filme, episódio e canal ao final (Etapa 5).

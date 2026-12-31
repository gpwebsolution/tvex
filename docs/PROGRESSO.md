# Progresso — TVEX (links, integrações e API do APK)

Atualizado em: 31/12/2026

## Visão geral

| Etapa | Status | Resumo |
|---|---|---|
| 0. Ambiente e diagnóstico | Concluída | PHP do servidor confirmado (8.5.4); requisito alinhado para PHP 8.4.1+; suíte inicial validada (50 testes) |
| 1. Links de vídeo (`MediaSourceService`) | Concluída | Redirects seguros, HEAD/GET Range, HLS+variante, falhas seguidas, fila agendada, prioridade/fallback, admin e avisos |
| 2. Player | Concluída | Canal ao vivo sem retomada/salvamento, qualidade automática, áudio, `ended` único e limpeza de histórico |
| 3. Importações (TMDB, TVmaze, Internet Archive) | Concluída | TMDB pt-BR/cache por idioma, Archive sem cachear falha, resultado de jobs no admin, reimportação preserva edições e busca por nome |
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

## Etapa 1 — links de vídeo (corrigida)

- `app/Services/MediaSourceService.php`: segue até 5 redirecionamentos validando cada destino com `isSafeUrl`; faz `HEAD` e usa `GET` com `Range` e leitura limitada quando `HEAD` não é aceito; valida `Content-Type`; em HLS exige `#EXTM3U` e testa uma variante; avisa sobre HLS sem CORS.
- Migration `2026_12_31_000001_add_verification_fields_to_media_sources.php`: campos `priority`, `last_tested_at`, `last_test_error`, `last_test_warning`, `consecutive_failures` e `auto_disabled`.
- `MediaSourceService::verify()`: uma falha apaga `verified_at`/`verified_by`; desativa somente após 3 falhas seguidas; sucesso reseta falhas e reativa fonte desativada automaticamente.
- `app/Jobs/VerifyMediaSource.php`, comando `tvex:verify-sources` e agendamento diário no `routes/console.php`; `ChannelService` testa fontes em ordem de prioridade e faz fallback.
- `playableSources()` ordena por prioridade; `PlayerController`/view/`public/js/player.js` recebem alternativas e trocam automaticamente em erro de reprodução.
- Admin de fontes: prioridade, status, último teste, motivo da falha, avisos de HTTP em HTTPS e HLS sem CORS, botão "Testar todas".
- Testes: `tests/Feature/MediaSourceVerificationTest.php` (13 testes) e suíte completa com **63 testes, 813 asserções** passando; migration aplicada no MySQL local; `node --check` e `view:cache` OK.

## Etapa 2 — player (corrigida)

- Canal ao vivo não retoma posição, não salva progresso e não envia histórico; `PlayerController` marca `isLive` e a view omite `data-save-url`/`data-resume`; `HistoryController` zera posição/duração se receber `type=channel`.
- Seletor de qualidade ganhou a opção **Automático** (`-1`), lista todos os níveis disponíveis (mesmo após escolha manual) e aplica o nível selecionado; seletor de áudio mantém a troca de faixas quando disponíveis.
- Evento `ended` salva uma única vez a posição final (`duration`), sem `fetch` duplicado; `timeupdate`/`pause`/`beforeunload` não salvam depois de encerrado.
- Histórico ganhou o botão **Limpar histórico** (`DELETE /historico`), apagando apenas os registros do usuário autenticado; remoção individual continua disponível.
- Testes adicionados em `tests/Feature/MediaAndPlayerTest.php` e `tests/Feature/UserFeaturesTest.php` cobrindo canal ao vivo, histórico de canal sem progresso, script do player (Automático/ended único) e limpeza de histórico; suíte completa com **67 testes, 834 asserções** passando.

## Etapa 3 — importações (corrigida)

- TMDB passa a enviar `language=pt-BR` (configurável em `TMDB_LANGUAGE`) nas buscas e detalhes; chaves de cache incluem o idioma.
- Internet Archive não guarda mais `[]` quando a requisição falha; respostas bem-sucedidas (inclusive vazias) continuam em cache por 1 hora.
- Jobs `ImportMovieFromTmdb` e `ImportShowFromTvMaze` registram sucesso/falha na nova tabela `import_runs`; falhas de API e `failed()` aparecem no admin em "Últimas importações".
- Reimportações usam `firstOrNew` e só preenchem campos vazios, preservando título, slug, sinopse, créditos, gêneros, temporadas e episódios editados manualmente; novos episódios/temporadas continuam sendo adicionados.
- Admin de filmes e séries ganhou busca por nome no TMDB/TVmaze (`import_q`) com lista de resultados e botão **Importar**; o endpoint de importação por ID continua disponível.
- Testes adicionados em `tests/Feature/ApiServicesTest.php` cobrindo idioma/cache TMDB, Archive sem cache de erro, preservação de edições, resultado dos jobs no admin e busca por nome; suíte completa com **73 testes, 870 asserções** passando; migration `import_runs` aplicada no MySQL local.

## Problemas confirmados nas demais etapas (a corrigir)

### Etapa 4 — API `/api/v1`

- Não há Sanctum instalado (`composer.json`), nem `routes/api.php`, nem config de API no `bootstrap/app.php`.
- Não existem API Resources, controllers de API, paginação/rate limit padronizados, fluxo de login da TV por código, nem endpoints de catálogo/favoritos/histórico.
- `app/Http/Middleware/EnsureUserNotBlocked.php` atua no grupo `web`; precisará garantir bloqueio também na API.

### Etapa 5 — verificação final

- Não existe o comando `php artisan tvex:check-links`.
- Não há testes específicos para permissões de API, todos os endpoints e fluxo completo do APK.

## Observações de conformidade

- `AGENTS.md` (bootstrap do Laravel Boost) pede instalação de `laravel/boost`; não foi instalado nesta etapa para respeitar a regra de não adicionar pacote sem confirmação e não alterar dependências antes da definição do PHP.
- A regra `MediaSource::authorized()` permanece a fonte única de autorização para site e API.
- Nenhuma mudança de banco será feita em migrations já aplicadas; serão criadas novas migrations.

## Próximo passo

1. Iniciar a Etapa 4 (API `/api/v1`): instalar/confirmar Sanctum, configurar `routes/api.php` e `bootstrap/app.php`, criar Resources/controllers, autenticação por dispositivo/código da TV e endpoints de catálogo, detalhes, reprodução, favoritos e histórico, sempre usando `MediaSource::authorized()`.
2. Escrever testes que falham antes da implementação; atualizar `docs/PROGRESSO.md`, `docs/CHANGELOG.md`, `docs/api.md` e `README.md`.
3. Commitar a Etapa 4 somente após `php artisan test` passando.

## Pendências

- [x] Definir versão de PHP do servidor e alinhar `composer.json`, `composer.lock` e `README.md` (PHP 8.5.4 informado; requisito 8.4.1+).
- [ ] Confirmar se `laravel/boost` deve ser instalado ou se `AGENTS.md` pode ser substituído pelas diretrizes do projeto.
- [ ] Confirmar disponibilidade de instalar `laravel/sanctum` na Etapa 4.
- [ ] Validar em navegador real filme, episódio e canal ao final (Etapa 5).

# Progresso — TVEX (links, integrações e API do APK)

Atualizado em: 31/12/2026

## Visão geral

| Etapa | Status | Resumo |
|---|---|---|
| 0. Ambiente e diagnóstico | Concluída | PHP do servidor confirmado (8.5.4); requisito alinhado para PHP 8.4.1+; suíte inicial validada (50 testes) |
| 1. Links de vídeo (`MediaSourceService`) | Concluída | Redirects seguros, HEAD/GET Range, HLS+variante, falhas seguidas, fila agendada, prioridade/fallback, admin e avisos |
| 2. Player | Concluída | Canal ao vivo sem retomada/salvamento, qualidade automática, áudio, `ended` único e limpeza de histórico |
| 3. Importações (TMDB, TVmaze, Internet Archive) | Concluída | TMDB pt-BR/cache por idioma, Archive sem cachear falha, resultado de jobs no admin, reimportação preserva edições e busca por nome |
| 4. API `/api/v1` | Concluída | Tokens Bearer próprios, login por código da TV, catálogo, reprodução, favoritos e histórico |
| 5. Verificação final | Concluída (automatizada) | Comando `tvex:check-links`, testes de API/permissões e validação final da suíte |
| 6. Catálogo ampliado, continuar assistindo e player avançado | Concluída (automatizada) | 58 filmes, 16 séries, 24 canais; categorias separadas; `ContinueWatchingService`; página/API de continuar assistindo; player com controles próprios, configurações e cast |
| 7. Correções antes de crescer | Concluída (automatizada) | Login da TV com `user_code` visível e `device_code` secreto em hash, confirmação com nome do aparelho e limites; arquivo temporário removido e ignorado; 24 canais de demonstração desativados por falta de prova de redistribuição |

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

## Etapa 4 — API `/api/v1` (implementada)

- Autenticação própria com Bearer token (sem instalar Sanctum): `api_tokens` guarda apenas hash SHA-256; logout revoga o token; usuário bloqueado recebe `403 user_blocked` mesmo com token válido e não consegue fazer login.
- Login da TV por código: `POST /api/v1/auth/device` gera código único de 8 caracteres (10 minutos), o usuário confirma no site em `/tv/entrar` e a TV consulta `GET /api/v1/auth/device/{code}`; o token é emitido uma única vez e o código é consumido.
- `routes/api.php` carregado via `bootstrap/app.php` (`apiPrefix: api`), middleware `api.token` (`AuthenticateApiToken`), rate limits `api` (120/min) e `api-auth` (30/min) e erros JSON padronizados `{error:{code,message,details?}}`.
- Catálogo público: home com banners/fileiras/canais, filmes, desenhos, documentários, séries/temporadas/episódios, canais, gêneros, categorias, categorias de canais e busca; tudo filtrado por `MediaSource::authorized()` e canais ativos.
- Reprodução pública por filme, episódio ou canal: fonte principal + `alternatives`, formato/MIME e legendas sanitizadas; sem campos internos de licença/direitos/auditoria; episódio inclui anterior/próximo reproduzíveis.
- Favoritos e histórico autenticados: criar/listar/remover favoritos com checagem de dono; salvar/listar/remover/limpar histórico com clamp de posição, canal sempre zerado e ocultação de itens sem fonte autorizada.
- Migrations novas: `2026_12_31_000003_create_api_tokens_table.php` e `2026_12_31_000004_create_device_codes_table.php`.
- Testes novos: `tests/Feature/ApiAuthTest.php`, `tests/Feature/ApiCatalogTest.php` e `tests/Feature/ApiUserTest.php`; suíte completa com **88 testes, 1067 asserções** passando. Migrations aplicadas no MySQL local.
- Documentação completa dos endpoints em `docs/api.md`.

## Etapa 5 — verificação final (concluída no ambiente automatizado)

- Novo comando `php artisan tvex:check-links` em `routes/console.php`: verifica URLs sem passar pela fila, com opções `--all` (inclui fontes inativas), `--id=*` (IDs específicos), `--dry-run` (não grava resultados) e `--json`; imprime tabela/JSON com ID, tipo, título, formato, prioridade, resultado, HTTP e detalhe; retorna código 1 quando há falha.
- `MediaSourceService` ganhou `recordResult()` para reutilizar a gravação de diagnóstico/verificação entre `verify()` e o comando, sem duplicar requisições.
- `README.md` documenta o comando e exemplos; `docs/api.md` atualizado para o status verificado.
- Testes novos em `tests/Feature/CheckLinksCommandTest.php` (4 testes) cobrindo sucesso/aviso/falha, atualização de campos, `--dry-run` sem alteração, filtros `--all`/`--id`, episódios/canais e banco vazio.
- Suíte completa: **92 testes, 1099 asserções**, todos passando. `route:cache`, `view:cache`, `route:clear` e `view:clear` sem erros.
- Teste de fumaça HTTP real executado com `php artisan serve` em banco SQLite temporário (removido ao final), cobrindo `/api/v1/home`, `/movies`, `/movies/{id}`, `/playback/movie/{id}`, `/auth/login`, `/auth/me`, `/favorites` (POST/GET), `/history` (POST/GET) e `/auth/device` (início/status): 8 fileiras na home, 12 filmes, reprodução de "Tears of Steel" com URL autorizada, favorito/histórico persistidos e código de TV pendente.
- Pendência externa: validação em dispositivo físico/APK real; os fluxos do site/player já foram validados anteriormente em Chrome headless e a API está coberta por testes de feature (incluindo autenticação, bloqueio, permissões de dono e visibilidade por fonte autorizada) e pelo teste de fumaça HTTP.

## Etapa 6 — catálogo ampliado, continuar assistindo e player avançado

- `DemoCatalogSeeder` ampliado: **58 filmes** (30 `standard`, 14 `cartoon`, 14 `documentary`), **16 séries** (38 episódios, 15 `standard` e 1 `cartoon`), **24 canais** (14 gerais e 10 de esportes) e **8 categorias** de conteúdo (`animacao`, `ficcao`, `documentario`, `classicos`, `aventura`, `suspense`, `comedia`, `terror`). Foram adicionados 10 filmes, 10 desenhos, 10 documentários, 10 séries com 2 episódios cada e 20 canais (10 gerais e 10 esportes), com 103 assets SVG locais em `public/images/demo/` e todas as novas fontes registradas em `docs/fontes-autorizadas.md`.
- Home separada por categoria: fileiras de filmes padrão (Populares, Mais bem avaliados, Lançamentos, Clássicos, Gratuitos), séries padrão (Séries populares e em destaque), fileira própria de Séries de animação, Desenhos, Documentários, seção **Esportes ao vivo** e canais gerais em **TV ao vivo**; API `/api/v1/home` também usa `seriesQuery('standard')` nas fileiras de séries.
- **Continue assistindo** com regra compartilhada em `app/Services/ContinueWatchingService.php`: apenas filmes/episódios com fonte autorizada, posição > 0 e progresso abaixo de 98%/5s do fim; exclui canais, concluídos e itens sem fonte. A home exibe carrossel com progresso e “Ver tudo”; nova página `GET /continuar-assistindo` (`continue.index`) lista os itens do usuário com retomada e remoção; nova API autenticada `GET /api/v1/continue-watching` com `limit` de 1 a 50 retorna os mesmos itens em `HistoryResource`.
- Player (`resources/views/player/show.blade.php`, `public/js/player.js`, `public/css/tvex.css`): controles próprios com play/pause, ±10s, barra de progresso, tempo, volume/mudo, tela cheia, PiP, atalhos de teclado, auto-hide, carregamento/erro, seletor de velocidade, painel de configurações com qualidade **Automático** e áudio/legendas, além do botão de transmissão para TV via Chromecast/Google Cast (`CC1AD845`) e fallback para AirPlay/Remote Playback com modal de orientações. Canal ao vivo não exibe progresso/seek/skip; salvamento de histórico continua com um único `fetch(saveUrl)`.
- Testes atualizados/adicionados em `CatalogTest`, `MediaAndPlayerTest` e `ApiUserTest`; suíte completa com **96 testes, 1302 asserções**, todos passando. `node --check public/js/player.js`, `php artisan view:cache`, `php artisan route:cache` e limpezas sem erros. Sem migration nova nesta etapa.
- Pendência externa: validar visualmente em navegador real/dispositivo físico os novos controles do player, o Cast/AirPlay (depende de HTTPS/rede local e dispositivo compatível) e o APK Android TV.

## Etapa 7 — corrigir antes de crescer

- **Login da TV:** nova migration `2026_12_31_000005_harden_device_codes.php` renomeia `code` para `user_code` (código curto visível, formato `ABCD-EFGH`) e adiciona `device_code_hash` (SHA-256) + `poll_attempts`; códigos pendentes legados foram expirados. `POST /api/v1/auth/device` devolve `device_code` secreto (64 hexadesimais, 256 bits) e `user_code`; `GET /api/v1/auth/device/{device_code}` só localiza pelo hash do `device_code` — consultar com o `user_code` retorna `404 invalid_device_code`. Consultas limitadas a 120 por código (`429 too_many_requests`). No site, `/tv/entrar` passou a duas etapas: informar o código e confirmar em tela que mostra o **nome do aparelho** (`device_name`) antes de autorizar; POSTs de confirmação/autorização limitados a 10/min por usuário/IP.
- **Arquivo temporário:** `public/stage6-validation.webm` removido do Git e padrão `/public/stage*-validation.*` adicionado ao `.gitignore`.
- **Direitos dos canais:** todos os 24 canais de demonstração (incluindo os 4 via `jmp2.uk` e os demais CDNs marcados como "transmissão oficial") foram desativados no `DemoCatalogSeeder` e pela migration `2026_12_31_000006_deactivate_unverified_demo_channels.php`; fontes receberam `active = false`, `verified_at = null`, `verified_by = null` e tiveram licença, detentor, tipo, prova, territórios e validade limpos. O seeder não grava mais declarações de autorização para canais. Lista completa e links para solicitar autorização em `docs/fontes-autorizadas.md`.
- **Testes:** `tests/Feature/ApiAuthTest.php` cobre separação/hash dos códigos, bloqueio do `user_code` na consulta, confirmação em duas etapas com nome do aparelho, expiração e rate limits; `tests/Feature/CatalogTest.php` verifica que os 24 canais ficam inativos e sem declarações de licença e que site/API não os expõem. Suíte completa: **98 testes, 1335 asserções**, todos passando em SQLite.
- **Não testado:** confirmação visual do novo fluxo em navegador real e validação das migrations no MySQL de produção (migrations e seeder executados apenas no SQLite de teste nesta etapa).

## Observações de conformidade

- `AGENTS.md` (bootstrap do Laravel Boost) pede instalação de `laravel/boost`; continua não instalado para respeitar a regra de não adicionar pacote sem confirmação.
- A Etapa 4 adotou autenticação Bearer própria (tabelas `api_tokens`/`device_codes`), sem instalar `laravel/sanctum`.
- A regra `MediaSource::authorized()` permanece a fonte única de autorização para site e API.
- Nenhuma mudança de banco será feita em migrations já aplicadas; serão criadas novas migrations.

## Próximo passo

1. Etapa 8 (perfis, perfil infantil/PIN, dados por perfil e restrições no servidor) quando solicitada.
2. Validar o APK em dispositivo físico/emulador apontando para a API `/api/v1` e revisar a experiência de login por código da TV.
3. Preencher `TMDB_TOKEN` para importações reais, cadastrar fontes definitivas com ficha em `docs/fontes-autorizadas.md` (canais seguem inativos até a prova de redistribuição) e configurar SMTP/worker/scheduler/hospedagem de produção.

## Pendências

- [x] Definir versão de PHP do servidor e alinhar `composer.json`, `composer.lock` e `README.md` (PHP 8.5.4 informado; requisito 8.4.1+).
- [ ] Confirmar se `laravel/boost` deve ser instalado ou se `AGENTS.md` pode ser substituído pelas diretrizes do projeto.
- [x] Etapa 4 concluída sem instalar `laravel/sanctum` (Bearer token próprio com hash e código da TV).
- [x] Validar navegador/player pela revisão já registrada em Chrome headless (filme, episódio e canal).
- [ ] Validar em dispositivo físico/emulador o fluxo completo do APK Android TV.

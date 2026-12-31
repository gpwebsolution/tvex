# Changelog — correções de links, integrações e API

Registro por etapa: problema, causa, arquivos alterados, teste e como desfazer.

## Etapa 0 — ambiente e diagnóstico

**Problema:** `composer.lock` exige PHP >= 8.4.1 (Symfony 8.2), enquanto `composer.json` e `README.md` pediam PHP 8.3+.

**Causa:** lock gerado em ambiente com PHP 8.4+ resolvendo Symfony 8.2 sem `config.platform.php`, mantendo documentação e `composer.json` desatualizados.

**Solução:** servidor confirmado com PHP 8.5.4. Requisito atualizado para PHP 8.4.1+.

**Arquivos alterados:** `composer.json`, `composer.lock`, `README.md`, `CLAUDE.md`, `docs/PROGRESSO.md`, `docs/CHANGELOG.md`, `docs/api.md`.

**Teste:** `php artisan test` — 50 testes, 739 asserções, todos passando; `composer validate --no-check-publish` válido; `composer check-platform-reqs` sem falhas.

**Como desfazer:** restaurar `composer.json`, `composer.lock`, `README.md` e `CLAUDE.md` do commit anterior e remover os arquivos de documentação criados (`docs/PROGRESSO.md`, `docs/CHANGELOG.md`, `docs/api.md`), ou reverter o commit da Etapa 0.

## Etapa 1 — links de vídeo

**Problema:** verificação aceitava 3xx sem seguir/validar destino, só usava HEAD, não validava Content-Type/HLS, apagava `verified_at` na primeira falha, não tinha histórico de testes, fila agendada, prioridade/fallback entre fontes, avisos de HTTP/CORS nem diagnóstico completo no admin.

**Causa:** `MediaSourceService::verifyUrl()` fazia uma única requisição HEAD com `allow_redirects=false` e checava apenas faixa `200..399`; não existiam campos de diagnóstico nem `priority`; `playableSources` não ordenava; o agendador só executava `tvex:prune-api-logs`.

**Solução:**
- `MediaSourceService`: segue até 5 redirects validando cada destino; fallback para GET com `Range` e leitura limitada; valida Content-Type; HLS exige `#EXTM3U` e testa variante; registra aviso de CORS.
- Nova migration `2026_12_31_000001_add_verification_fields_to_media_sources.php` com prioridade, último teste, erro, aviso, falhas seguidas e desativação automática.
- `verify()` apaga `verified_at` em cada falha, desativa após 3 falhas e reativa ao voltar a funcionar.
- Job `VerifyMediaSource`, comando `tvex:verify-sources` agendado diariamente e botão "Testar todas" no admin; fontes ordenadas por prioridade e player com fallback automático.
- Admin exibe status, último teste, falha, avisos de HTTP em HTTPS e HLS sem CORS; campo de prioridade no cadastro/edição.

**Arquivos alterados:** `app/Services/MediaSourceService.php`, `app/Services/ChannelService.php`, `app/Models/MediaSource.php`, `app/Models/Movie.php`, `app/Models/Episode.php`, `app/Models/Channel.php`, `app/Jobs/VerifyMediaSource.php` (novo), `app/Http/Controllers/Admin/MediaSourceController.php`, `app/Http/Controllers/PlayerController.php`, `app/Http/Requests/Admin/StoreMediaSourceRequest.php`, `app/Http/Requests/Admin/UpdateMediaSourceRequest.php`, `routes/console.php`, `routes/web.php`, `resources/views/admin/sources/index.blade.php`, `resources/views/admin/sources/edit.blade.php`, `resources/views/player/show.blade.php`, `public/js/player.js`, `database/migrations/2026_12_31_000001_add_verification_fields_to_media_sources.php` (nova), `tests/Feature/MediaSourceVerificationTest.php` (novo), `tests/Feature/MediaAndPlayerTest.php`, `tests/Feature/UserFeaturesTest.php`, `README.md`, `CLAUDE.md`, `docs/PROGRESSO.md`, `docs/fontes-autorizadas.md`.

**Teste:** `php artisan test` — 63 testes, 813 asserções, todos passando; `php artisan migrate --force` aplicou a migration no MySQL local; `node --check public/js/player.js` e `php artisan view:cache` sem erros.

**Como desfazer:** reverter o commit da Etapa 1 e rodar `php artisan migrate:rollback --step=1` (remove os novos campos de `media_sources`). Sem rollback, o código anterior ignora as colunas extras.

## Etapa 2 — player e histórico

**Problema:** canal ao vivo retomava posição e salvava progresso como filme; seletor de qualidade não tinha opção **Automático** e escondia níveis já escolhidos; ao terminar, o player fazia dois `fetch` de progresso; não havia como limpar todo o histórico.

**Causa:** `PlayerController::channel()` carregava histórico e a view expunha `data-resume`/`data-save-url` sem distinção de live; `player.js` não conhecia `isLive`, o `ended` chamava `saveProgress(true)` e outro `fetch`; `setupQuality()` não criava opção automática e filtrava níveis desabilitados; `HistoryController` não tinha ação de limpeza total.

**Solução:**
- `isLive` propagado pelo controller/view; canal ao vivo não retoma, não salva progresso e não expõe URL de salvamento; atualização de histórico de canal grava posição/duração zero.
- `player.js`: opção **Automático** (`-1`) que reabilita todos os níveis, opções com todos os níveis disponíveis, listeners sem duplicação, áudio mantido quando disponível e salvamento único no `ended` (posição = duração) com bloqueio de salvamentos posteriores.
- Histórico: nova rota `DELETE /historico` (`history.destroy-all`) e botão **Limpar histórico** apagando apenas os registros do usuário atual.

**Arquivos alterados:** `app/Http/Controllers/PlayerController.php`, `app/Http/Controllers/HistoryController.php`, `public/js/player.js`, `resources/views/player/show.blade.php`, `resources/views/history/index.blade.php`, `routes/web.php`, `tests/Feature/MediaAndPlayerTest.php`, `tests/Feature/UserFeaturesTest.php`, `README.md`, `CLAUDE.md`, `docs/PROGRESSO.md`.

**Teste:** `php artisan test` — 67 testes, 834 asserções, todos passando; `node --check public/js/player.js` e `php artisan view:cache` sem erros.

**Como desfazer:** reverter o commit da Etapa 2; não há migration nesta etapa.

## Etapa 3 — importações (TMDB, TVmaze, Internet Archive)

**Problema:** TMDB era consultado sem `language=pt-BR` e o cache não considerava o idioma; Internet Archive cacheava `[]` após falha; jobs de importação retornavam em silêncio sem registrar resultado no admin; reimportações sobrescreviam edições manuais; o admin exigia ID manual sem busca por nome.

**Causa:** `TMDBService` montava chamadas/chaves sem idioma; `InternetArchiveService` usava `Cache::remember` guardando o resultado vazio da falha; jobs usavam `updateOrCreate` com todos os campos e não tinham `failed()`/log; telas administrativas só tinham campo numérico de ID.

**Solução:**
- `TMDBService` envia `language` (padrão `pt-BR`, config `services.tmdb.language`/`TMDB_LANGUAGE`) em busca e detalhe e inclui o idioma nas chaves de cache; `.env.example` e README atualizados.
- `InternetArchiveService` só coloca respostas bem-sucedidas no cache; falhas retornam `[]` sem envenenar a próxima tentativa.
- Nova migration `2026_12_31_000002_create_import_runs_table.php` e model `ImportRun`; jobs gravam sucesso/falha e implementam `failed()`; admin exibe as últimas importações com status e mensagem.
- Reimportação preserva campos existentes não vazios (`firstOrNew` + preenchimento apenas de lacunas), inclusive séries, temporadas, episódios e gêneros/editores manuais.
- Busca por nome no admin via `import_q` (`TMDBService::search` / `TVMazeService::search`) com resultados e botão **Importar**; endpoint de importação por ID foi mantido.

**Arquivos alterados:** `app/Services/TMDBService.php`, `app/Services/InternetArchiveService.php`, `app/Jobs/ImportMovieFromTmdb.php`, `app/Jobs/ImportShowFromTvMaze.php`, `app/Models/ImportRun.php` (novo), `database/migrations/2026_12_31_000002_create_import_runs_table.php` (nova), `app/Http/Controllers/Admin/MovieController.php`, `app/Http/Controllers/Admin/SeriesController.php`, `resources/views/admin/movies/index.blade.php`, `resources/views/admin/series/index.blade.php`, `config/services.php`, `.env.example`, `tests/Feature/ApiServicesTest.php`, `README.md`, `CLAUDE.md`, `docs/PROGRESSO.md`, `docs/integracoes.md`.

**Teste:** `php artisan test` — 73 testes, 870 asserções, todos passando; `php artisan migrate --force` aplicou `import_runs` no MySQL local; `php artisan view:cache` e `node --check public/js/player.js` sem erros.

**Como desfazer:** reverter o commit da Etapa 3 e rodar `php artisan migrate:rollback --step=1` (remove a tabela `import_runs`). Sem rollback, o código anterior ignora a tabela.


## Etapa 4 — API `/api/v1`

**Problema:** não existia API para o APK Android TV: sem rotas `/api/v1`, sem autenticação por token/código da TV, sem endpoints de catálogo, reprodução, favoritos ou histórico, e sem padronização de erros/rate limit.

**Causa:** o projeto só tinha rotas web e sessão por cookie; `bootstrap/app.php` não carregava `routes/api.php`; não havia Resources/controllers de API nem tabelas de tokens/códigos.

**Solução:**
- Autenticação Bearer própria, sem Sanctum: migration `api_tokens` com hash SHA-256, `POST /api/v1/auth/login`, `POST /auth/logout`, `GET /auth/me`; middleware `AuthenticateApiToken` bloqueia token inválido/expirado e usuário bloqueado (`403 user_blocked`).
- Login da TV por código: migration `device_codes`; `POST /auth/device`, confirmação web `/tv/entrar` (`DeviceAuthController` + view `auth/device.blade.php`) e consulta `GET /auth/device/{code}` com token emitido uma única vez e expiração de 10 minutos.
- `routes/api.php` carregado em `bootstrap/app.php` com prefixo `api`, rate limits `api`/`api-auth` e respostas de erro padronizadas `{error:{code,message,details?}}` para validação, 404, 405, 401, 403 e 429.
- `ApiCatalogService` centraliza a visibilidade por `MediaSource::authorized()`; controllers/Resources de API para home, filmes/desenhos/documentários, séries/temporadas/episódios, canais, gêneros/categorias, busca e reprodução (principal + alternativas + legendas, sem campos internos).
- Favoritos e histórico autenticados, com paginação, checagem de dono, clamp de posição, canal zerado e ocultação de itens sem fonte autorizada.
- `docs/api.md` documenta todos os endpoints, exemplos, códigos de erro e regras de visibilidade.

**Arquivos alterados:** `bootstrap/app.php`, `routes/api.php` (novo), `routes/web.php`, `app/Providers/AppServiceProvider.php`, `app/Models/User.php`, `app/Models/ApiToken.php` (novo), `app/Models/DeviceCode.php` (novo), `app/Support/ApiResponse.php` (novo), `app/Http/Middleware/AuthenticateApiToken.php` (novo), `app/Services/ApiCatalogService.php` (novo), `app/Http/Controllers/Api/{AuthController,CatalogController,PlaybackController,FavoriteController,HistoryController}.php` (novos), `app/Http/Controllers/Auth/DeviceAuthController.php` (novo), `app/Http/Resources/Api/*` (novos), `resources/views/auth/device.blade.php` (novo), migrations `2026_12_31_000003_create_api_tokens_table.php` e `2026_12_31_000004_create_device_codes_table.php` (novas), `tests/Feature/ApiAuthTest.php`, `tests/Feature/ApiCatalogTest.php`, `tests/Feature/ApiUserTest.php` (novos), `docs/api.md`, `docs/PROGRESSO.md`, `README.md`, `CLAUDE.md`.

**Teste:** `php artisan test` — 88 testes, 1067 asserções, todos passando; `php artisan migrate --force` aplicou as duas migrations novas no MySQL local; `php artisan route:list --path=api` listou 31 rotas.

**Como desfazer:** reverter o commit da Etapa 4 e rodar `php artisan migrate:rollback --step=2` (remove `device_codes` e `api_tokens`). Sem rollback, o código anterior ignora as tabelas novas.


## Etapa 5 — verificação final

**Problema:** faltava um comando para diagnosticar rapidamente as URLs de fontes sem depender da fila e faltava a verificação final automatizada da suíte/API.

**Causa:** existia apenas `tvex:verify-sources` (enfileirado), que não mostrava o resultado imediato no terminal; a lógica de gravação de diagnóstico ficava acoplada a `verify()`.

**Solução:**
- Novo comando `php artisan tvex:check-links` com `--all`, `--id=*`, `--dry-run` e `--json`; verifica as URLs imediatamente, mostra tabela/JSON com detalhe e retorna código 1 se houver falhas.
- `MediaSourceService::recordResult()` extraído para permitir checar uma vez e gravar (ou não, em dry-run) o resultado de verificação.
- Testes de feature do comando cobrindo sucesso/aviso/falha, update de diagnóstico, dry-run, filtros e tipos de conteúdo; documentação do comando no README e status em `docs/api.md`.

**Arquivos alterados:** `routes/console.php`, `app/Services/MediaSourceService.php`, `tests/Feature/CheckLinksCommandTest.php` (novo), `README.md`, `docs/api.md`, `docs/PROGRESSO.md`, `CLAUDE.md`.

**Teste:** `php artisan test` — 92 testes, 1099 asserções, todos passando; `php artisan route:cache`, `php artisan view:cache`, `php artisan route:clear` e `php artisan view:clear` sem erros.

**Como desfazer:** reverter o commit da Etapa 5; não há migration nesta etapa.

## Etapa 6 — catálogo ampliado, continuar assistindo e player avançado

**Problema:** o catálogo tinha 28 filmes, 6 séries e 4 canais; faltavam itens em cada categoria e separação mais clara de esportes/séries de animação. O “continue assistindo” era apenas uma fileira na home, sem página dedicada nem API. O player usava os controles nativos do Video.js, não tinha configurações de velocidade/PiP/atalhos nem transmissão para TV.

**Causa:** o seeder não cobria a quantidade solicitada de itens por categoria; `HistoryController`/HomeController calculavam os itens em andamento localmente e sem endpoint próprio; o player era inicializado com `controls: true` e não possuía SDK/fallback de Cast.

**Solução:**
- `DemoCatalogSeeder` ampliado para 58 filmes (30 `standard`, 14 `cartoon`, 14 `documentary`), 16 séries (38 episódios), 24 canais (14 gerais e 10 esportes) e 8 categorias, com 10 novos filmes, 10 desenhos, 10 documentários, 10 séries e 20 canais; assets SVG locais e fichas novas em `docs/fontes-autorizadas.md`.
- Home e API com fileiras filtradas por `kind`: filmes padrão nas fileiras gerais, séries padrão em séries, fileira “Séries de animação”, seção “Esportes ao vivo” e canais gerais separados; `ApiCatalogService::seriesQuery(?string $kind)` passou a aceitar filtro.
- Novo `ContinueWatchingService` centraliza a regra de itens em andamento (fonte autorizada, posição > 0, não concluído, sem canais). Nova página web `/continuar-assistindo`, nova rota API `GET /api/v1/continue-watching` e home usando o serviço.
- Player reescrito em `resources/views/player/show.blade.php`, `public/js/player.js` e `public/css/tvex.css`: controles próprios, play/pause, ±10s, progresso/buffer, volume, tempo, tela cheia, PiP, painel de configurações (velocidade, qualidade Automático, áudio, legendas), atalhos de teclado, auto-hide, carregamento/erro, cast com carregamento dinâmico do Google Cast (`CC1AD845`) e fallback AirPlay/Remote Playback + modal de ajuda. Live não mostra seek/skip e continua sem salvar progresso.
- Testes atualizados em `tests/Feature/CatalogTest.php`, `tests/Feature/MediaAndPlayerTest.php` e `tests/Feature/ApiUserTest.php`.

**Arquivos alterados:** `database/seeders/DemoCatalogSeeder.php`, `app/Http/Controllers/HomeController.php`, `app/Http/Controllers/ContinueWatchingController.php` (novo), `app/Services/ContinueWatchingService.php` (novo), `app/Http/Controllers/Api/HistoryController.php`, `app/Http/Controllers/Api/CatalogController.php`, `app/Services/ApiCatalogService.php`, `routes/web.php`, `routes/api.php`, `resources/views/home/index.blade.php`, `resources/views/home/_continue.blade.php`, `resources/views/continue/index.blade.php` (novo), `resources/views/layouts/app.blade.php`, `resources/views/player/show.blade.php`, `public/js/player.js`, `public/css/tvex.css`, `public/images/demo/*.svg` (novos), `tests/Feature/{CatalogTest,MediaAndPlayerTest,ApiUserTest}.php`, `docs/fontes-autorizadas.md`, `README.md`, `docs/PROGRESSO.md`, `docs/CHANGELOG.md`, `docs/api.md`, `CLAUDE.md`.

**Teste:** `php artisan test` — 96 testes, 1302 asserções, todos passando; `node --check public/js/player.js`; `php artisan view:cache`, `php artisan route:cache`, limpezas e seeder em SQLite temporário sem erros. Não há migration nesta etapa.

**Como desfazer:** reverter o commit da Etapa 6; nenhuma migration precisa ser desfeita. Os assets SVG novos e views/controllers novos deixam de ser referenciados ao restaurar o seeder/rotas. O cast depende de HTTPS ou localhost e de dispositivo compatível na mesma rede.

## Etapa 7 — corrigir antes de crescer

**Problema:** (1) o mesmo código de 8 caracteres exibido na TV servia para consultar o token em `GET /auth/device/{code}`, permitindo que quem visse a tela pegasse o acesso; (2) `public/stage6-validation.webm` estava commitado; (3) os 24 canais de demonstração tinham licenças, detentores, territórios "Mundial" e "transmissão oficial" preenchidos pelo seeder sem prova de autorização para redistribuir (incluindo 4 URLs via `jmp2.uk`).

**Causa:** `device_codes` guardava um único código curto em texto claro usado tanto na tela quanto na consulta; o fluxo do site aprovava direto sem mostrar o aparelho nem limitar tentativas; o arquivo de validação foi criado manualmente em `public/`; o helper `source()` do seeder aplicava os mesmos campos de autorização e `active = true` a filmes e canais, sem checagem de prova.

**Solução:**
- Nova migration `2026_12_31_000005_harden_device_codes.php`: `code` → `user_code`, novas colunas `device_code_hash` (unique) e `poll_attempts`; códigos pendentes antigos expirados. `DeviceCode` gera `user_code` de 8 caracteres (32^8 combinações) e `device_code` de 256 bits cujo hash SHA-256 é o único armazenado; consulta só por hash do `device_code`.
- `POST /api/v1/auth/device` retorna `device_code` e `user_code`; `GET /api/v1/auth/device/{device_code}` limita a 120 consultas (`429 too_many_requests`). `/tv/entrar` virou fluxo em duas etapas exibindo o nome do aparelho antes de autorizar, com POSTs limitados a 10/min por usuário/IP (`throttle:tv-confirm`).
- Removido `public/stage6-validation.webm`; `.gitignore` ignora `/public/stage*-validation.*`.
- `DemoCatalogSeeder` e nova migration `2026_12_31_000006_deactivate_unverified_demo_channels.php` desativam os 24 canais de demonstração e limpam das fontes os campos de licença/detentor/tipo/prova/territórios/validade; `docs/fontes-autorizadas.md` lista os canais e o que falta para reativar.

**Arquivos alterados:** `app/Models/DeviceCode.php`, `app/Http/Controllers/Api/AuthController.php`, `app/Http/Controllers/Auth/DeviceAuthController.php`, `app/Providers/AppServiceProvider.php`, `routes/web.php`, `resources/views/auth/device.blade.php`, `database/migrations/2026_12_31_000005_harden_device_codes.php` (nova), `database/migrations/2026_12_31_000006_deactivate_unverified_demo_channels.php` (nova), `database/seeders/DemoCatalogSeeder.php`, `.gitignore`, `public/stage6-validation.webm` (removido), `tests/Feature/ApiAuthTest.php`, `tests/Feature/CatalogTest.php`, `docs/api.md`, `docs/fontes-autorizadas.md`, `docs/PROGRESSO.md`, `docs/CHANGELOG.md`, `CLAUDE.md`, `README.md`.

**Teste:** `php artisan test` — 98 testes, 1335 asserções, todos passando em SQLite. Não testado em navegador real nesta etapa.

**Como desfazer:** reverter o commit da Etapa 7; se quiser manter o schema, `php artisan migrate:rollback --step=2` desfaz as duas migrations (a de canais não reativa fontes no `down` de propósito, por falta de prova). Restaurar o arquivo WebM exige `git show b82add5:public/stage6-validation.webm > public/stage6-validation.webm` (não recomendado).

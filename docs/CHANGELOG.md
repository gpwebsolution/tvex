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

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
| 8. Perfis | Concluída (automatizada) | Até 5 perfis por conta, PIN com hash e bloqueio temporário, perfil infantil, favoritos/histórico/continuar assistindo isolados por perfil e restrições no servidor em site e API |
| 9. App Android TV (APK) | Concluída (emulador) | Projeto Android nativo em Java, login por código da TV, perfis/PIN, catálogo, reprodução, favoritos, histórico/continuar e logout; APK debug validado em emulador Android 15 |
| 10. Teste no celular real | Concluída (com erros registrados) | APK debug testado em Xiaomi 2201116PG (Android 13) com API SQLite temporária e vídeo local; login, perfis/PIN, filtro infantil, catálogo, reprodução, favoritos, histórico/continuar, logout, rotação, segundo plano e perda de rede; 0 crashes, mas rotação e segundo plano perdem o estado do player |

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

## Etapa 8 — perfis (implementada)

- Nova migration `database/migrations/2026_12_31_000007_create_profiles_and_scope_user_data.php` cria `profiles` (`user_id`, `name`, `avatar_path`, `is_kids`, `is_main`, `pin_hash`, `pin_attempts`, `pin_locked_until`), cria um perfil principal para cada usuário existente, adiciona `profile_id` em `favorites`/`watch_histories` com backfill e troca a unicidade para `(profile_id, watchable_type, watchable_id)`. O `down()` deduplica dados antes de restaurar a unicidade antiga. Migration aplicada no MySQL local e validada em ciclo `migrate` → `migrate:rollback --step=1` → `migrate`; foi necessário criar índice em `user_id` antes de remover o índice único antigo para satisfazer a FK do MySQL.
- `ProfileService` centraliza limite de 5 perfis, criação/edição/exclusão, promoção de novo principal, seleção, avatares em `profile-avatars`, PIN com `Hash::make` (4–6 dígitos), 5 tentativas erradas e bloqueio de 15 minutos. `User::created` cria automaticamente o perfil principal.
- Web: rotas `/perfis`, `/perfis/novo`, `/perfis/{profile}/editar`, `POST /perfis`, `PUT/DELETE /perfis/{profile}` e `POST /perfis/{profile}/selecionar`; tela "Quem está assistindo?" em `resources/views/profiles/`; login com mais de um perfil sempre abre o seletor (mesmo com URL intencionada salva, que é retomada após escolher o perfil); layout exibe o perfil ativo.
- Perfil infantil: `ContentAccessService` limita filmes/séries a classificação Livre/0/10 (conteúdo sem classificação fica oculto), episódios herdam a classificação da série e canais exigem categoria de slug `infantil`. Restrições aplicadas no site (home, catálogo, busca, canais, páginas de detalhe, player, minha lista, histórico e continuar assistindo) e na API (catálogo, busca, reprodução, favoritos, histórico e continuar assistindo).
- Dados por perfil: `favorites`, `watch_histories` e `ContinueWatchingService` usam o perfil ativo; `FavoritePolicy` e endpoints de API exigem que o registro pertença ao perfil ativo; modelos preenchem `profile_id`/`user_id` automaticamente para manter compatibilidade com chamadas antigas.
- API: `GET/POST /api/v1/profiles`, `PUT/DELETE /api/v1/profiles/{profile}`; perfil ativo por `X-Profile-Id` (ou `profile_id`), padrão principal; perfil com PIN exige `X-Profile-Pin` (ou `profile_pin`) e responde `423 profile_pin_required`, `423 profile_locked` ou `422 profile_pin_invalid`. Rotas públicas de catálogo/reprodução aceitam Bearer opcional para aplicar o filtro do perfil; rotas autenticadas de favoritos/histórico/continuar assistindo usam `api.token` + `api.profile`.
- Testes: `tests/Feature/ProfileTest.php` cobre CRUD/limite/ownership/avatar/PIN, bloqueio temporário, filtros infantis no site e na API, isolamento de favoritos/histórico/continuar assistindo e CRUD/PIN/escopo da API. Suíte completa: **105 testes, 1524 asserções**, todos passando em SQLite.
- Validação em navegador: Chrome headless 159 em desktop (1440px) e mobile (390px) confirmou seletor "Quem está assistindo?" com cards/badges, formulários de novo/editar perfil, PIN incorreto com alerta, seleção de perfil Kids com PIN correto, home/filmes bloqueando "Filme Adulto" e exibindo "Filme Livre", navbar com perfil ativo e sem overflow horizontal; 0 erros de console. Banco SQLite temporário, removido ao final.
- Pendente de validação externa: fluxo de perfis no dispositivo físico.

## Etapa 9 — app Android TV (APK)

- Novo projeto Android nativo em `android/` (Java, sem dependências externas de UI), com Gradle 9.3.1/AGP 9.1.0, `compileSdk 35`, `minSdk 23`, `applicationId com.tvex.tv`. APK debug gerado em `android/app/build/outputs/apk/debug/app-debug.apk`.
- Tela de login da TV com URL da API configurável (padrão do emulador `http://10.0.2.2:8000/api/v1`), `POST /auth/device`, exibição de `user_code`/URL e polling de `GET /auth/device/{device_code}` até aprovação; token salvo em `SharedPreferences`.
- Seleção de perfis com `GET /profiles`, badge de principal/infantil/PIN, diálogo de PIN, validação real via `X-Profile-Id`/`X-Profile-Pin`, mensagens de PIN incorreto/bloqueado e isolamento de dados por perfil.
- Navegação TV: Início (`/home`), Filmes, Séries com temporadas/episódios, Canais, Favoritos (listar/adicionar/remover), Continuar assistindo (retomar/remover), Histórico (listar/remover), Perfis e Sair.
- Reprodução com `VideoView`/`MediaPlayer` para filme, episódio e canal, fallback para `alternatives`, status de carregamento/reprodução/erro, relatório periódico de progresso via `POST /history` e conclusão.
- Validação prática no emulador `gpmon_qa` (Android 15/API 35, KVM) com API em SQLite temporário na porta 8010 e vídeo MP4 local: login por código aprovado no site, perfil Kids com PIN errado e correto, bloqueio de Filme Adulto/Canal Esportes no Kids, reprodução dos três tipos, favorito adicionado/removido, continuar assistindo e histórico exibidos, remoção de item do histórico permanecendo na tela de Histórico, token persistido após reiniciar o app, logout revogando token no banco e 0 erros `AndroidRuntime`.
- Limitações: APK debug sem assinatura de release; validação em dispositivo físico e publicação ainda pendentes; app cobre seleção de perfis (CRUD completo de perfis permanece no site/API).

## Etapa 10 — teste no celular real (erros registrados)

- Aparelho real: `8fdf2e18749e` — Xiaomi `2201116PG` (`veux_p_global`), Android 13/API 33, tela 1080x2400. APK debug da Etapa 9 instalado e limpo com `pm clear`.
- Ambiente temporário: SQLite em `/tmp/tvex-stage10.sqlite` (migrado e populado com `DemoCatalogSeeder`), usuário `celular@tvex.test`, perfis **Ana** (principal), **Criança** (infantil, PIN `1234`) e **João** (PIN `5678`). O filme Big Buck Bunny teve a fonte alterada para `http://127.0.0.1:8010/stage10-validation.mp4`, um MP4 H.264/AAC local de 30 s gerado fora do repositório.
- API servida em `127.0.0.1:8010` com `php artisan serve`; `adb reverse tcp:8010 tcp:8010`; app apontado para `http://127.0.0.1:8010/api/v1`.
- **Fluxos confirmados no aparelho:** login por código da TV exibido no app e autorizado no site (dois ciclos), token persistido, seletor de perfis, PIN errado (`0000`) com bloqueio e PIN correto (`1234`) entrando no perfil infantil, filtro infantil (Criança só vê classificados como L; Ana vê também 12/14/16, ex.: Tears of Steel/Sintel/Sita Sings the Blues), catálogo de filmes e detalhes, reprodução do MP4 local com status "Reproduzindo", histórico salvo e continuar assistindo exibido, favorito adicionado e isolado por perfil, histórico listado e removido, logout encerrando a sessão e revogando o token no banco (`api_tokens` 1 → 0), perda de rede ao remover o `adb reverse` com tela de erro `network_error` e recuperação ao restaurar o reverse.
- **Erros/limitações encontrados (para corrigir antes/durante a Etapa 11):**
  1. **Rotação perde todo o estado:** girar a tela (retrato → paisagem → retrato), inclusive durante a reprodução, recria a `MainActivity` e volta para "Quem está assistindo?", interrompendo o vídeo. Não há `configChanges` nem salvamento de estado.
  2. **Segundo plano reinicia o vídeo:** ao pressionar Home e voltar ao app, o `VideoView` é recriado e o vídeo recomeça do início; em um ciclo o histórico voltou para 1/30 e, em outro, recomeçou de 0 marcando 9/30 e depois 19/30. Não há pausa/retomada preservando a posição.
  3. **Mensagem de PIN crua:** a mensagem exibida inclui JSON da API: `PIN do perfil incorreto. {"pin":["PIN incorreto."]}`.
  4. **Erro de rede técnico e navegação:** a tela mostra `Falha de rede: Failed to connect to /127.0.0.1:8010`; o botão "Voltar" leva ao seletor de perfis em vez da tela anterior.
  5. **Nome do aparelho fixo (observação de código):** a Etapa 9 envia `device_name` fixo como `TVEX Android TV (emulador)` mesmo em celular real.
- **Logcat:** `docs/logcat-etapa10.txt` — **0 crashes/ANRs** de `com.tvex.tv`; avisos de `BufferQueueProducer` ao ir para segundo plano, `SurfaceSyncer` e `MediaPlayerNative` ao recriar o player na volta. A exceção de rede é capturada pelo app e não aparece no logcat.
- **Limpeza:** servidor parado, banco temporário e vídeo local removidos, `adb reverse` removido, dados do app limpos no aparelho (token de teste apagado), rotação restaurada para retrato. Nenhum banco, vídeo ou captura foi commitado.

## Etapa 11 — app Android em Kotlin/Compose/Media3 e release assinada

- App `com.tvex.tv` migrado de Java/`VideoView` para **Kotlin + Jetpack Compose + Media3/ExoPlayer** (mantendo `applicationId com.tvex.tv`), com `compileSdk 36`, `targetSdk 35`, `minSdk 23`, `versionCode 2`/`versionName 1.1.0`; telas de login por código, perfis/PIN, início com banner e fileiras, catálogo/busca, detalhes de filme/série/canal, favoritos/continuar/histórico, ajustes (inclui atualização do app) e player com controles próprios, faixas de áudio/legenda, alternativas, ±10s, retomada e modo imersivo; navegação por toque (celular) e D-pad/foco (TV).
- Correções dos erros da Etapa 10: `MainActivity` usa `configChanges` para não recriar na rotação; `onStart`/`onStop` pausam o player e salvam histórico, retomando na volta; PIN incorreto exibe mensagem amigável sem JSON; erro de rede mostra texto amigável e mantém a tela anterior; `device_name` usa fabricante/modelo reais (`TVEX Xiaomi 2201116PG`).
- Imagens relativas da API (`/images/demo/...`) resolvidas contra a origem da API (`MediaUrls.absolute`/`ProvideBaseUrl`); Coil com cache em disco/memória; HTTP liberado apenas no build debug via `usesCleartextTraffic` + `network_security_config` específico, release exige HTTPS.
- Endpoint público `GET /api/v1/app/version` lê as chaves `Setting` `app_version_code`, `app_version_name`, `app_download_url` e `app_update_notes`; URL só é exposta se for `http`/`https`.
- Assinatura de release: keystore RSA 4096 fora do repositório em `~/.android-keystores/tvex-release.jks`; credenciais em `android/keystore.properties` (ignorado pelo Git com `*.jks`/`*.keystore`/`keystore/`); `android/gradle.properties` com heap de 4 GB para D8/R8.
- **Testes automatizados:** `./gradlew :app:testDebugUnitTest` — **19 testes** passando (`ApiPolicyTest` 6, `ModelsParsingTest` 5, `PlayerSupportTest` 5, `UtilTest` 3); `php artisan test --filter=ApiAppVersionTest` — **3 testes, 12 asserções** passando; suíte PHP completa — **108 testes, 1536 asserções** passando; `assembleDebug` e `assembleRelease` concluíram sem erros; `apksigner verify` confirmou APK release assinado (v1 e v2, SHA-256 `c1294679e028b27d46fd7badb96b0a395d7991a6bd2e0131fa565037ce5bc39b`), `versionCode 2`/`versionName 1.1.0` e `usesCleartextTraffic=false` no release.
- **Teste real no Xiaomi `2201116PG` (Android 13) com API local via `adb reverse`:** login por código da TV, seleção de perfil, início com imagens e fileiras carregadas, detalhes de filme, favoritar (rótulo muda para “Remover dos favoritos”), reprodução com Media3/ExoPlayer (frames decodificados), histórico salvo ao ir para segundo plano (`position=16`, `duration=596`) e item de favorito/histórico persistidos no banco. O aparelho foi assumido pelo usuário durante o teste; rotação/segundo plano visuais não foram concluídos e ficam para a validação em TV/dispositivo dedicado. Conta, dispositivos, tokens, favoritos e histórico de teste foram removidos; dados do app limpos; rotação automática restaurada; `adb reverse` removido.
- Pendências: validar visualmente rotação, segundo plano e D-pad em Android TV/dispositivo dedicado; configurar as chaves de versão no admin; apontar o release para a URL real de produção com HTTPS.

## Observações de conformidade

- `AGENTS.md` (bootstrap do Laravel Boost) pede instalação de `laravel/boost`; continua não instalado para respeitar a regra de não adicionar pacote sem confirmação.
- A Etapa 4 adotou autenticação Bearer própria (tabelas `api_tokens`/`device_codes`), sem instalar `laravel/sanctum`.
- A regra `MediaSource::authorized()` permanece a fonte única de autorização para site e API.
- Nenhuma mudança de banco será feita em migrations já aplicadas; serão criadas novas migrations.

## Próximo passo

1. Validar o APK no dispositivo Android TV/dedicado (rotação, segundo plano, D-pad) e configurar a URL/HTTPS de produção no build release.
2. Iniciar a Etapa 12 (catálogo maior: 200 filmes, 40 desenhos, 40 documentários e 30 séries; importação em lote retomável; revisão; canais públicos brasileiros; admin M3U/CSV inativo com aprovação/teste em lote).
3. Preencher `TMDB_TOKEN` para importações reais, cadastrar fontes definitivas com ficha em `docs/fontes-autorizadas.md` (canais seguem inativos até a prova de redistribuição) e configurar SMTP/worker/scheduler/hospedagem de produção.

## Pendências

- [x] Definir versão de PHP do servidor e alinhar `composer.json`, `composer.lock` e `README.md` (PHP 8.5.4 informado; requisito 8.4.1+).
- [ ] Confirmar se `laravel/boost` deve ser instalado ou se `AGENTS.md` pode ser substituído pelas diretrizes do projeto.
- [x] Etapa 4 concluída sem instalar `laravel/sanctum` (Bearer token próprio com hash e código da TV).
- [x] Validar navegador/player pela revisão já registrada em Chrome headless (filme, episódio e canal).
- [x] Etapa 8 concluída com perfis, PIN, perfil infantil, dados isolados e restrições no servidor; migration validada no MySQL local.
- [x] Validar em emulador Android 15 o fluxo completo do APK debug (login por código, perfis/PIN, catálogo, reprodução, favoritos, histórico/continuar e logout).
- [x] Validar a Etapa 10 em celular real (Android 13) com API SQLite temporária e vídeo local; erros de rotação, segundo plano, mensagens e logcat registrados em `docs/PROGRESSO.md` e `docs/logcat-etapa10.txt`.
- [x] Assinar APK de release (v1/v2, chave fora do repositório) e verificar manifesto/versão; falta validar em dispositivo físico Android TV dedicado.
- [x] Revisar as telas de perfis em navegador real (Chrome headless 159, desktop/mobile).

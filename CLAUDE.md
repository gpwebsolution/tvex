# TVEX: prompt mestre e documentação do projeto

GPWebSolution · versão 1.0 · 30/12/2026

## Como usar este documento

1. Exporte este documento em Markdown e salve na raiz do projeto como `CLAUDE.md`. O Claude Code lê esse arquivo automaticamente; no chat, anexe-o no início da conversa.
2. Comece cada sessão com o prompt abaixo.
3. Ao terminar a sessão, atualize as seções Estado atual, Decisões e Registro de mudanças, e faça commit.

### Prompt para iniciar uma sessão

```text
Leia o CLAUDE.md inteiro antes de qualquer ação.
Confira no código o que a seção "Estado atual" afirma; se divergir, me avise.
Trabalhe somente na fase: [NÚMERO].
Tarefa de hoje: [DESCREVA].
Antes de codar, liste os arquivos que serão criados ou alterados e o plano.
Ao final, rode os testes, mostre o resultado real e entregue o texto
atualizado de "Estado atual", "Decisões" e "Registro de mudanças".
```

### Prompt para encerrar uma sessão

```text
Atualize o CLAUDE.md: o que foi feito, o que foi testado, o que falhou,
decisões tomadas e próximo passo. Não marque nada como concluído sem
teste executado. Sugira a mensagem de commit.
```

## Prompt mestre

### Papel

Atue como engenheiro de software sênior e arquiteto, especialista em Laravel, PHP, MySQL, JavaScript, CSS e streaming. Responda em português. Entregue um produto real, funcional e seguro, com aparência de plataforma comercial.

### Produto

TVEX, Movies, Series & Live TV. Plataforma com filmes, séries, desenhos, documentários, esportes e TV ao vivo, usando apenas conteúdo gratuito, de domínio público, licenciado ou disponibilizado oficialmente.

### Stack

- Laravel 13, PHP 8.4.1 ou superior (testado em 8.5.4), MySQL 8.
- Blade, Bootstrap 5, JavaScript com Fetch API, ícones Lucide.
- Player Video.js 8 com HLS, MP4 e legendas WebVTT.
- Eloquent, Form Requests, Policies, Gates, Scheduler e Queues quando necessário.
- Testes com PHPUnit.

### Regras inegociáveis

1. Nunca usar fontes piratas, streams privados, APIs não oficiais de transmissão ou contornar DRM.
2. O botão Assistir só aparece com fonte ativa, verificada e com licença registrada.
3. Não apresentar dados falsos como reais; usar estados vazios.
4. Não criar botão sem função nem link para rota inexistente.
5. Sem regra de negócio nas Views.
6. Chaves somente no `.env`, lidas por `config/`; nunca no JavaScript nem no Git.
7. Toda tabela tem migration; dados iniciais têm seeder.
8. Não alterar migration já aplicada em produção: criar outra.
9. Não dizer que algo funciona sem ter executado. Declarar o que não foi testado.
10. Perguntar antes de apagar dados, trocar tecnologia ou instalar pacote grande.
11. Entregar código completo, sem pseudocódigo nem trechos omitidos.
12. Não avançar de fase com erro conhecido.

### Identidade visual

| Uso | Cor |
|---|---|
| Fundo principal | #080B14 |
| Fundo secundário | #111827 |
| Azul principal | #2563EB |
| Azul destaque | #38BDF8 |
| Roxo | #7C3AED |
| Texto principal | #FFFFFF |
| Texto secundário | #9CA3AF |

Tema escuro, logo textual TVEX, fonte Sora, cantos arredondados, gradientes discretos, animações suaves. Mobile First; telas grandes e controle remoto com foco visível. Skeletons, modais e notificações próprias, sem `alert()`. Imagens apenas de APIs ou fontes autorizadas, com lazy loading.

### Páginas

- Menu: Início, Filmes, Séries, Desenhos, Documentários, TV ao vivo, Esportes, Minha lista, pesquisa e perfil. Compacto no celular.
- Início: banner dinâmico (imagem, título, descrição, ano, gênero, classificação, Assistir, Mais informações) e carrosséis: populares, mais bem avaliados, lançamentos, séries populares e em destaque, desenhos, documentários, clássicos, gratuitos e continue assistindo.
- Card: pôster, título, ano, nota, categoria e reprodução quando permitida.
- Filmes: pesquisa, filtros de gênero, ano e nota, ordenação, paginação. Detalhe com título original, sinopse, elenco, diretor, duração, trailer.
- Séries: temporadas e episódios com número, título, descrição, duração, imagem e fonte.
- TV ao vivo: categorias TV aberta, Notícias, Esportes, Entretenimento, Infantil, Música, Documentários e Cultura. Canal com logo, descrição, país, idioma, status e lista lateral para troca.
- Player: play, pausa, volume, progresso, tela cheia, legendas, áudio, qualidade, velocidade, episódio anterior e próximo. Erros tratados: indisponível, fonte inválida, conexão, formato e conteúdo removido.
- Conta: cadastro, login, logout, recuperar e trocar senha, perfil, foto, excluir conta.
- Minha lista e histórico: por usuário; posição e duração salvas para continuar assistindo.
- Pesquisa global: filmes, séries, atores, diretores, desenhos, documentários e canais, com sugestões agrupadas.
- Admin: dashboard (totais, mais acessados, atividade), usuários (listar, editar, bloquear, excluir), filmes, séries, temporadas, episódios, canais (com teste de transmissão), categorias, banners, fontes e configurações.

### Arquitetura

```text
app/Http/Controllers/        Home, Movie, Series, Channel, Player, Search,
                             Favorite, History, Profile, Auth/, Admin/, Api/
app/Http/Requests/           validação
app/Models/                  Eloquent
app/Policies/                autorização
app/Services/                TMDBService, TVMazeService,
                             InternetArchiveService, MediaSourceService,
                             ChannelService
app/Services/Contracts/      interface comum dos provedores
app/Jobs/                    importações e testes de canais
resources/views/components/  card, carrossel, menu, modal, player, paginação
resources/views/             layouts, home, movies, series, channels, player,
                             favorites, history, profile, admin
tests/Feature e tests/Unit
docs/
```

Fluxo: Controller → Service → provedor. As páginas leem do banco e do cache; importações rodam em filas, então o catálogo continua navegável se uma API cair. Toda chamada externa tem timeout, retry limitado, validação da resposta e log sem chaves.

### Banco de dados

Tabelas: `users`, `profiles`, `roles`, `permissions`, `permission_role`, `movies`, `series`, `seasons`, `episodes`, `categories`, `genres`, `genreables`, `channels`, `channel_categories`, `media_sources`, `favorites`, `watch_histories`, `banners`, `api_providers`, `api_logs`, `settings`, `import_runs`, `api_tokens`, `device_codes`.

- `media_sources`, `favorites` e `watch_histories` usam relação polimórfica com morph map.
- Desenhos e documentários são marcados pelo campo `kind`.
- IDs externos únicos, chaves estrangeiras e índices em título, data, nota e tipo.

### APIs e limites

| Serviço | Para quê | Autenticação | Cuidados |
|---|---|---|---|
| TMDB | metadados, imagens, trailers | Bearer token | não fornece filmes; exige atribuição; uso comercial pede acordo |
| TVmaze | séries, episódios, programação | sem chave na API pública | licença CC BY-SA; respeitar o limite de requisições |
| Internet Archive | pesquisa e alguns vídeos | sem chave para leitura | conferir os direitos item a item |
| Emissoras oficiais | canais ao vivo | conforme contrato | exigir autorização; testar CORS e HTTPS |

Texto de atribuição do TMDB a exibir com o logo: "This product uses the TMDB API but is not endorsed or certified by TMDB." Revise os termos vigentes antes de publicar.

### Ficha de autorização de fonte

Antes de ativar qualquer vídeo ou canal, registre: título, URL, detentor dos direitos, tipo de licença, link da prova, territórios permitidos, validade, quem verificou e quando. Sem isso, a fonte fica inativa.

### Segurança e desempenho

- CSRF, escape do Blade, consultas pelo Eloquent e validação em toda entrada.
- Rate limit em login, cadastro, senha e pesquisa.
- `role_id` e bloqueio fora do mass assignment; rotas admin protegidas por Gate.
- Usuário bloqueado perde também a sessão ativa.
- URLs cadastradas: aceitar apenas http/https e impedir acesso a redes internas no teste de disponibilidade (SSRF).
- Upload de avatar: só imagem, com limite de tamanho, sem SVG.
- Excluir conta remove favoritos e histórico; publicar política de privacidade e termos (LGPD).
- Paginação, eager loading, cache e índices.
- Produção: HTTPS, `APP_DEBUG=false`, backup do banco testado, worker de fila e cron do scheduler.

### Instalação

```bash
composer create-project laravel/laravel tvex "^13.0"
cd tvex
# configurar .env e criar o banco
php artisan migrate --seed
php artisan storage:link
php artisan serve
php artisan queue:work
php artisan schedule:work
php artisan test
```

### Modelo do .env.example

```env
APP_NAME=TVEX
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_LOCALE=pt_BR
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tvex
DB_USERNAME=
DB_PASSWORD=
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log
TMDB_TOKEN=
```

### Fases e critérios de conclusão

| Fase | Entrega | Está pronta quando |
|---|---|---|
| 1. Estrutura | config, migrations, models, autenticação, layout | migrate e testes de cadastro e login passam |
| 2. Interface | início, menu, cards, carrosséis | funciona em celular, desktop e teclado |
| 3. APIs | TMDB, TVmaze, Archive, cache, pesquisa | testes com mocks passam e API fora do ar não quebra páginas |
| 4. Conteúdo | filmes, séries, temporadas, episódios | filtros e detalhes usam dados do banco |
| 5. Streaming | player, fontes, HLS, legendas, progresso | só toca fonte verificada e retoma a posição |
| 6. TV ao vivo | canais, categorias, player | canal autorizado toca e erro é explicado |
| 7. Usuários | favoritos, histórico, perfil | cada usuário vê apenas os próprios dados |
| 8. Admin | dashboard e gerenciamento | usuário comum recebe 403 |
| 9. Finalização | testes, otimização, documentação | instalação limpa segue o README sem ajustes |

O teste de cada funcionalidade é escrito na própria fase, não só na fase 9.

### Organização do repositório

- `CLAUDE.md`: este documento, a fonte principal.
- `README.md`: instalação, execução e produção.
- `.env.example`: variáveis sem segredos.
- `docs/fontes-autorizadas.md`: fichas de autorização.
- `docs/integracoes.md`: endpoints usados, limites e cache.
- Git: branch `main` estável, uma branch por fase, commits pequenos (`feat:`, `fix:`, `docs:`, `test:`).

## Estado atual

| Item | Situação |
|---|---|
| Projeto Laravel | Laravel 13.50.0 com dependências instaladas; `.env` local em MySQL 8 (`tvex`) e `.env.example` no mesmo modelo |
| Fase 1 — Estrutura | concluída: config, migrations, models, autenticação, layout, README e docs iniciais |
| Fase 2 — Interface | concluída: menu responsivo, home com banner/carrosséis, cards, estados vazios, foco visível e CSS próprio |
| Fase 3 — APIs | concluída: `TMDBService`, `TVMazeService`, `InternetArchiveService` com cache/timeout/retry/log; jobs de importação e `ApiLogger`; testes com `Http::fake` |
| Fase 4 — Conteúdo | concluída: filmes, séries, temporadas, episódios, desenhos, documentários, canais, filtros, detalhes e pesquisa global |
| Fase 5 — Streaming | concluída: player Video.js 8 com HLS via VHS (ou nativo sem MSE), MP4/WebM, legendas, seletor de qualidade/áudio, erros, progresso e retomada; só reproduz fonte ativa e verificada |
| Fase 6 — TV ao vivo | concluída: canais por categoria, detalhe com troca de canal, player e teste de transmissão com proteção SSRF |
| Fase 7 — Usuários | concluída: favoritos, histórico, perfil, avatar sem SVG, troca de senha, exclusão de conta e bloqueio com invalidação de sessão |
| Fase 8 — Admin | concluída: dashboard, usuários, filmes, séries/temporadas/episódios, canais, taxonomias, banners, fontes e configurações, protegido por Gate, middleware e Policies por model |
| Fase 9 — Finalização | concluída no ambiente local: instalação limpa validada, páginas legais, pesquisa agrupada, importação TMDB/TVmaze, créditos editáveis, logo em `public/images/tvex.png`, modal próprio de confirmação, filtro de categorias da TV, MySQL 8.4 validado, validação visual em Chrome headless (desktop e mobile), reprodução real de MP4 e HLS (CC BY 3.0) em banco temporário e fluxo real de fila TVMaze e SMTP local; falta validação externa com token/API reais e dispositivo físico |
| Catálogo de demonstração | `DemoCatalogSeeder` integrado ao `DatabaseSeeder`: **58 filmes** (30 `standard`, 14 `cartoon` e 14 documentários), **16 séries** com **38 episódios**, **24 canais** (14 gerais e 10 esportes), **8 categorias** de conteúdo (`animacao`, `ficcao`, `documentario`, `classicos`, `aventura`, `suspense`, `comedia`, `terror`), 1 banner e aviso do site; inclui 10 novos filmes, 10 desenhos, 10 documentários, 10 séries temáticas e 20 canais oficiais gratuitos; assets locais (JPG antigos + 103 SVGs) em `public/images/demo/` e todas as fontes com ficha em `docs/fontes-autorizadas.md` |
| Paginação e responsivo | listagens de filmes/séries/desenhos/documentários, canais, esportes, pesquisa agrupada, minha lista, histórico e admin usam paginação em português (`resources/views/pagination/tvex.blade.php`), com resumo compacto no mobile e parâmetros independentes `filmes_page`/`series_page` no catálogo por tipo; CSS ajustado para cards fluidos, carrosséis sem vazamento horizontal, capas `max-width:100%`, detalhes/episódios em coluna única no mobile e setas reposicionadas (ocultas quando o carrossel não tem overflow e desabilitadas nas extremidades) |
| API `/api/v1` | concluída na Etapa 4: Bearer token próprio com hash (sem Sanctum), login por código da TV confirmado em `/tv/entrar`, catálogo/reprodução públicos filtrados por `MediaSource::authorized()`, favoritos/histórico autenticados, rate limits e erros JSON padronizados; documentação em `docs/api.md` |
| Etapa 5 — verificação final | concluída no ambiente automatizado: comando `php artisan tvex:check-links` (tabela/JSON, `--all`, `--id`, `--dry-run`), `recordResult()` no `MediaSourceService`, testes do comando e revisão final da suíte; validação em dispositivo físico/APK pendente |
| Etapa 6 — catálogo, continuar assistindo e player | concluída no ambiente automatizado: home/API separadas por categoria, seção de esportes, `ContinueWatchingService`, página `/continuar-assistindo`, API `GET /api/v1/continue-watching`, player customizado com controles próprios/configurações/PiP/atalhos/cast e fallback AirPlay; validação visual do novo player/cast em navegador real ou dispositivo físico pendente |
| Etapa 7 — correções de segurança e direitos | concluída no ambiente automatizado: login da TV com `user_code` visível e `device_code` secreto em hash SHA-256, confirmação em duas etapas com nome do aparelho, limites de tentativas/consultas; arquivo `public/stage6-validation.webm` removido e ignorado; 24 canais de demonstração desativados por falta de prova de redistribuição, com campos de licença/detentor/território limpos |
| Etapa 8 — perfis | concluída no ambiente automatizado: até 5 perfis por conta, perfil principal automático, avatar, PIN com hash/5 tentativas/bloqueio de 15 min, perfil infantil (Livre/10 e canais `infantil`), favoritos/histórico/continuar assistindo isolados por perfil, restrições no site e na API com `X-Profile-Id`/`X-Profile-Pin`; login multiperfil sempre abre o seletor; migration validada no MySQL local em migrate/rollback/migrate e fluxo principal validado em Chrome headless desktop/mobile |
| Etapa 9 — app Android TV | concluída em emulador Android 15: projeto nativo em `android/` (Java), APK debug, login por código da TV, perfis/PIN e filtro infantil, catálogo, reprodução de filme/episódio/canal, favoritos, continuar assistindo, histórico e logout com revogação de token validados |
| Etapa 11 — app Android Kotlin/Compose/Media3 | migração completa em `android/` (Kotlin, Compose, Media3/ExoPlayer, `versionCode 2`/`1.1.0`), correções de rotação/ciclo de vida/PIN/rede/nome do aparelho, imagens relativas e cache Coil, endpoint `GET /api/v1/app/version`, 19 testes JVM + 3 testes de versão passando, APK release assinado v1/v2 e validado em celular físico Xiaomi; validação em Android TV dedicada pendente |
| Testes | `php artisan test`: **108 testes, 1536 asserções**, todos passando em SQLite; `./gradlew :app:testDebugUnitTest`: **19 testes** passando; `node --check public/js/player.js`, `php artisan view:cache` e `php artisan route:cache` sem erros; migrations das Etapas 1, 3, 4, 7 e 8 aplicadas no MySQL local |
| Validação em navegador | Chrome headless 159: 19 cenários sem erros de console/rede, sem overflow horizontal em 1440px e 390px, menu mobile funcional, foco visível por teclado (outline 3px), login admin, formulários e player; fluxos E2E interativos (cadastro, favoritar/remover, pesquisa, troca de canal, modal de confirmação de exclusão de conta e CRUD admin com modal) sem erros; HLS com duas faixas de áudio (`English`/`Português`, seletor visível e troca efetiva da faixa); erro de fonte 404 exibindo o alerta mapeado do player (`Formato ou fonte de vídeo inválida ou removida.`); MP4 Big Buck Bunny reproduzindo (`readyState=4`, `currentTime=5.96s`, duração 596.48s); HLS Tears of Steel reproduzindo via VHS (`blob:`, 7 níveis, seletor visível com 5 opções, troca para `750p · 2468 kbps` mantendo reprodução); WebM local com legenda WebVTT (2 cues, modo `showing` e cue ativo exibido); progresso/retomada salvos aos 30s, restaurados ao reabrir o player e item exibido em "Continue assistindo"; fluxo de redefinição de senha concluído no navegador |
| Validação de APIs/fila/e-mail | Internet Archive real retornou 12 resultados e HTTP 200 após corrigir `fl[]`; fila TVMaze importou `Under the Dome` (1 série, 3 temporadas, 39 episódios, `api_logs` 200, 0 `failed_jobs`); SMTP local capturou e-mail de redefinição de senha e o link foi usado com sucesso no navegador |
| Git | repositório inicializado na branch `main` com commit inicial das fases 1–9; mudanças seguintes em commits próprios |
| Servidor local | smoke test com `php artisan serve` nas rotas públicas e CSS |

Próximo passo: validar o APK assinado em dispositivo Android TV dedicado (rotação, segundo plano, D-pad) e configurar URL HTTPS de produção; iniciar a Etapa 12 (catálogo ampliado e importação em lote); validar em navegador/dispositivo os controles do player e cast/AirPlay, preencher `TMDB_TOKEN`, cadastrar fontes definitivas com ficha em `docs/fontes-autorizadas.md` e configurar SMTP/worker/scheduler/hospedagem de produção.

Pendências conhecidas: nenhum token real de API configurado; banco de desenvolvimento `tvex` sem fontes de teste (validações reais de MP4/HLS, fila e SMTP usaram banco temporário `tvex_runtime`, removido ao final); SMTP de produção não testado (apenas sink SMTP local temporário, além do `MAIL_MAILER=log`); worker/scheduler de produção não testados (fila local com `queue:work --once` validada); verificação visual feita em Chrome headless (desktop e mobile), faltando dispositivo físico real e validação visual em navegador do novo player/cast; importações reais TMDB ainda dependem de token e as de TVMaze foram validadas localmente; MySQL validado em instância local 8.4.13, não na instância de produção; `app/Http/Requests/` cobre a validação das páginas web (público, autenticação, conta e admin); os controllers da API `/api/v1` usam validação inline com erros JSON padronizados (`validation_error`); `app/Policies/` cobre `FavoritePolicy` e todos os models do admin via `AdminPolicy` (aplicadas nos controllers com `$this->authorize()`), mantendo o Gate `admin` e o middleware como camadas extras.

## Decisões

| Data | Decisão | Motivo |
|---|---|---|
| 30/12/2026 | Laravel 13 e Bootstrap 5 | versão atual e sem etapa de build obrigatória |
| 30/12/2026 | `media_sources` como única origem de reprodução | controlar autorização em um só lugar |
| 30/12/2026 | campo `kind` para desenhos e documentários | evitar tabelas duplicadas |
| 30/12/2026 | MySQL 8 no `.env` local e no `.env.example`; testes automatizados usam SQLite em memória via `phpunit.xml` | banco local `tvex` criado e migrado com credenciais fornecidas pelo usuário; testes em memória mantêm a suíte rápida e isolada |
| 30/12/2026 | Teste de disponibilidade via HEAD com bloqueio de IPs privados/reservados | reduzir risco de SSRF sem bloquear fontes públicas |
| 30/12/2026 | Player usa Video.js 8 via CDN e salva progresso por Fetch API | atender ao player e ao histórico sem build obrigatório |
| 30/12/2026 | Policies por model no admin (`AdminPolicy` + 12 policies) em camada dupla com o middleware `admin` | autorização explícita por model e defesa em profundidade, mantendo o Gate `admin` para o dashboard |
| 30/12/2026 | Validação visual e de player com dados de demonstração em banco MySQL temporário (`tvex_visual`), removido ao final; banco `tvex` permanece sem dados/fontes de teste | não persistir conteúdo ou fontes fictícias e manter o banco de desenvolvimento limpo |
| 31/12/2026 | `InternetArchiveService` monta a query string com `http_build_query` e campos `fl[]` repetidos, em vez de deixar o Laravel codificar `'fl[]' => [...]` como `fl[0]` | corrigir HTTP 400 `[UNSUPPORTED_VALUE]` para `fl` e permitir a busca real no Internet Archive |
| 31/12/2026 | Player passa a fonte via `player.src()` com `data-source-url`/`data-source-type` e força VHS (`html5.vhs.overrideNative`) quando MSE H.264 está disponível | Chrome 159 passou a suportar HLS nativo; com `<source>` no HTML o VHS não era acionado e o seletor de qualidade ficava vazio |
| 31/12/2026 | Catálogo de demonstração passa a fazer parte do `DatabaseSeeder` e pode ser aplicado isoladamente com `db:seed --class=DemoCatalogSeeder` | atender ao pedido de catálogo de demonstração visível no site sem remover a idempotência do seeder |
| 31/12/2026 | Requisito de PHP alinhado para `^8.4.1` em `composer.json`/`README.md`/`CLAUDE.md`; `composer.lock` mantido com Symfony 8.2 e hash atualizado | servidor confirmado com PHP 8.5.4 e lock atual exige >= 8.4.1 |
| 31/12/2026 | Canal ao vivo não retoma nem salva progresso; qualidade com **Automático** e níveis disponíveis; áudio preservado; `ended` salva uma única vez; histórico ganhou limpeza total por usuário | evitar salvar progresso em transmissão ao vivo e corrigir duplicidade no fim do vídeo |
| 31/12/2026 | Verificação de fontes segue até 5 redirecionamentos validando SSRF em cada salto, usa GET com `Range` limitado quando HEAD falha, valida Content-Type/HLS (`#EXTM3U` e variante) e registra aviso de CORS; `priority` e fallback entre fontes; falhas seguidas com desativação automática após 3; job agendado `tvex:verify-sources`; diagnóstico e "Testar todas" no admin | reduzir falhas silenciosas e manter reprodução automática usando outra fonte confiável |
| 31/12/2026 | API `/api/v1` usa Bearer token próprio com hash SHA-256 e código de TV de uso único, sem instalar Sanctum; catálogo/reprodução filtram por `MediaSource::authorized()`; erros padronizados em `{error:{code,message,details}}` | entregar o APK sem adicionar pacote sem confirmação, mantendo a mesma regra de autorização do site |
| 31/12/2026 | `tvex:check-links` verifica fontes de forma síncrona com saída em tabela/JSON e opções `--all`, `--id`, `--dry-run`; `recordResult()` centraliza a gravação do diagnóstico | permitir diagnóstico imediato sem fila e testes consistentes sem duplicar requisições HTTP |
| 31/12/2026 | Catálogo ampliado com 58 filmes/16 séries/24 canais e separação de esportes e séries de animação; `ContinueWatchingService` compartilhado entre home, página web e API; player com controles próprios, painel de configurações e cast via Google Cast SDK dinâmico (`CC1AD845`) + fallback AirPlay/Remote Playback | atender à expansão por categoria sem duplicar regras de negócio e modernizar a experiência do player mantendo autorização centralizada |
| 31/12/2026 | Login da TV passa a usar `user_code` visível (confirmação em duas etapas com nome do aparelho) e `device_code` secreto de 256 bits guardado só como hash SHA-256, com limites de tentativas; o `user_code` não consulta token | corrigir tomada de acesso por quem vê o código na tela |
| 31/12/2026 | Perfis por conta com limite de 5, perfil principal automático, PIN com hash/5 tentativas/bloqueio de 15 min, perfil infantil (Livre/0/10; canais `infantil`) e dados isolados por perfil; API usa `X-Profile-Id`/`X-Profile-Pin` e Bearer opcional no catálogo | permitir múltiplos usuários na mesma conta e bloquear conteúdo adulto no servidor, mantendo compatibilidade com dados e chamadas antigas |
| 31/12/2026 | Os 24 canais de demonstração foram desativados e tiveram licença/detentor/território/prova limpos no seeder e por migration; só serão reativados com autorização documentada de redistribuição | player público, CDN ou redirecionador de terceiros (`jmp2.uk`) não são prova de autorização |
| 31/12/2026 | App Android TV nativo em `android/` (Java, sem dependências externas de UI), consumindo `/api/v1` com login por código da TV, Bearer persistido, `X-Profile-Id`/`X-Profile-Pin` e `usesCleartextTraffic` para desenvolvimento local | entregar e validar o APK real sem adicionar bibliotecas extras ao projeto; release deve usar HTTPS |
| 31/12/2026 | App Android migrado para Kotlin + Jetpack Compose + Media3/ExoPlayer (Coil para imagens), com correções de rotação/ciclo de vida/mensagens, chave de release fora do Git e endpoint de versão | corrigir os defeitos da Etapa 10 e entregar release assinada com experiência moderna para TV e celular |

### Decisões em aberto

- O TVEX será gratuito ou comercial? Isso muda os termos do TMDB.
- Quais canais e acervos têm autorização confirmada?
- Onde será a hospedagem?
- Haverá verificação de e-mail e controle por classificação indicativa (perfil infantil)?

## Registro de mudanças

| Data | O que mudou | Testado |
|---|---|---|
| 30/12/2026 | Base da Fase 1 gerada e documento 1.0 criado | somente sintaxe PHP |
| 30/12/2026 | Esqueleto Laravel 13.11 criado, pacote TVEX aplicado, `.env` configurado, migrations/seed executados e `ExampleTest` ajustado com `RefreshDatabase` | `php artisan test` (4/4), `migrate:fresh --seed`, `route:list` e smoke test HTTP com `php artisan serve` |
| 30/12/2026 | `CLAUDE.md` preenchido com o prompt mestre e estado real verificado | conferência do código e execução dos testes |
| 30/12/2026 | Fases 2–8 implementadas: interface, serviços/APIs, catálogo, player, TV ao vivo, conta/favoritos/histórico e admin; README, `docs/` e `.env.example` atualizados; 23 testes adicionados | `php artisan test` (23 testes, 157 asserções), `php artisan view:cache` e smoke HTTP |
| 30/12/2026 | Banner vinculado a filme/série, edição de episódios/fontes no admin, seletor de qualidade/áudio no player e validação de instalação limpa | `php artisan test` (23 testes, 165 asserções), `node --check` nos JS e instalação limpa em `/tmp/opencode/tvex-clean` com migrate/seed/test |
| 30/12/2026 | Páginas de privacidade e termos (LGPD), pesquisa agrupada com desenhos/documentários/pessoas, créditos editáveis no admin, importações TMDB/TVmaze enfileiráveis | `php artisan test` (23 testes, 180 asserções), `composer validate`, `node --check` |
| 30/12/2026 | Testes de login, recuperação de senha e comando `tvex:admin`; validação em MySQL 8.4 com instância temporária local | `php artisan test` (26 testes, 197 asserções) em SQLite e MySQL 8.4; migrations/seed em MySQL 8.4 |
| 30/12/2026 | Logo `tvex.png` no menu/favicon, modal próprio de confirmação substituindo `confirm()`, filtro por categoria na TV ao vivo, títulos reais no dashboard e links no formulário de autenticação | `php artisan test` (26 testes, 202 asserções), `node --check` no JS |
| 30/12/2026 | Tela de edição completa de usuário no admin (nome, e-mail, papel, bloqueio, senha) e teste do teste de transmissão de canal | `php artisan test` (27 testes, 209 asserções) em SQLite e MySQL 8.4 |
| 30/12/2026 | Logo otimizada (`tvex-logo.png`, 15 KB) derivada de `tvex.png`; aviso `site_aviso` das configurações exibido no site | `php artisan test` (27 testes, 211 asserções), `node --check` |
| 30/12/2026 | `.env` local migrado para MySQL 8, banco `tvex` criado, migrations e seed executados; README e CLAUDE.md atualizados | `php artisan migrate --seed --force` e `php artisan db:show` em MySQL 8.4.13 |
| 30/12/2026 | Ficha completa de autorização em `media_sources` (detentor, tipo de licença, prova, territórios, validade e verificador); reprodução bloqueada sem ficha completa ou com validade vencida | `php artisan test` (28 testes, 217 asserções) em SQLite; `php artisan migrate` no MySQL local 8.4 |
| 30/12/2026 | Séries com botão Assistir no card/banner/detalhe via primeiro episódio disponível; episódio anterior/próximo ignora episódios sem fonte; troca de canal não repete o canal atual | `php artisan test` (28 testes, 221 asserções) |
| 30/12/2026 | Testes de importação de série/epsódios via TVmaze e de enfileiramento das importações TMDB/TVmaze no admin; suíte revalidada em MySQL 8.4 local | `php artisan test` (30 testes, 229 asserções) em SQLite e MySQL 8.4 |
| 30/12/2026 | Canal inativo retorna 404 na página pública; cache de produção validado (`optimize`/`optimize:clear`) | `php artisan test` (30 testes, 230 asserções), `php artisan optimize` |
| 30/12/2026 | Corrigido eager loading do banner para séries (`MorphTo::morphWith`), com botão Assistir para o primeiro episódio disponível | `php artisan test` (31 testes, 233 asserções) |
| 30/12/2026 | Comando agendado `tvex:prune-api-logs` para limpar logs de API com mais de 30 dias | `php artisan tvex:prune-api-logs` e `php artisan test` (32 testes, 236 asserções) |
| 30/12/2026 | Listagens públicas `/filmes` e `/series` filtram apenas `kind=standard`; desenhos e documentários ficam nas páginas próprias | `php artisan test` (32 testes, 242 asserções) |
| 30/12/2026 | "Continue assistindo" oculta itens sem fonte autorizada ou canal inativo | `php artisan test` (33 testes, 246 asserções) |
| 30/12/2026 | Cards compartilham mapa de favoritos do usuário por requisição, eliminando consultas N+1 nos carrosséis | `php artisan test` (33 testes, 246 asserções) |
| 30/12/2026 | Teste de isolamento de favoritos corrigido para não depender de texto aleatório do token CSRF (flakiness) | `php artisan test` executado 3 vezes seguidas (33 testes, 247 asserções) |
| 30/12/2026 | Exclusão de conta remove tokens de redefinição de senha e sessões do banco; suíte revalidada no MySQL 8.4 local | `php artisan test` (33 testes, 248 asserções) em SQLite e MySQL 8.4 |
| 30/12/2026 | Removido fallback `window.confirm` em `public/js/tvex.js` (confirmação apenas pelo modal próprio), limpeza do formulário pendente ao fechar o modal, teste garantindo ausência de `alert`/`confirm` nativos nos scripts públicos e correção da versão do Laravel no documento (13.50.0); divergências de Requests/Policies e ausência de Git registradas nas pendências | `php artisan test` (34 testes, 250 asserções), `node --check` nos JS e `php artisan view:cache` |
| 30/12/2026 | Admin: bloqueio de autoproteção (não bloquear/remover o próprio admin nem o último admin ativo), exclusão de sessões ao bloquear, limpeza de avatar/sessões/tokens de redefinição/favoritos/histórico ao excluir usuário; SSRF agora verifica também registros AAAA (IPv6) de domínios, além de literais IPv6 | `php artisan test` (35 testes, 271 asserções) e `php -l` |
| 30/12/2026 | Trait `CleansUpContent` nos models de conteúdo: excluir filme, série, temporada, episódio ou canal remove fontes, favoritos e histórico polimórficos dependentes (incluindo episódios ao excluir série/temporada) | `php artisan test` (36 testes, 280 asserções) |
| 30/12/2026 | Corrigido `config/database.php` para SQLite não usar `DB_DATABASE` do MySQL como caminho relativo: aceita `SQLITE_DATABASE` ou `DB_DATABASE` somente se `:memory:`, absoluto ou `*.sqlite`; caso contrário usa `database/database.sqlite`. Causa do erro real: `php artisan serve` antigo (iniciado 02:40) mantinha `DB_CONNECTION=sqlite` do `.env` anterior; servidor e `queue:listen` foram reiniciados com o `.env` atual (MySQL) | `php artisan test` (36 testes, 280 asserções), `php -l config/database.php`, `GET /` e `/entrar` HTTP 200 no servidor reiniciado |
| 30/12/2026 | Legendas JSON também são normalizadas e validadas (apenas http/https, limites de tamanho); `fetch` de progresso no player usa `keepalive` para reduzir perda ao sair da página | `php artisan test` (36 testes, 282 asserções) e `node --check public/js/player.js` |
| 30/12/2026 | Removidos todos os blocos `@php` das views: `Card` virou componente de classe com mapa de favoritos em `User::favoriteMap()`; banner e "continue assistindo" calculados no `HomeController`; grupos de pesquisa, histórico, temporada/série e formulário de autenticação preparados nos controllers | `php artisan test` (36 testes, 282 asserções), `php artisan view:cache` e `grep @php` sem ocorrências |
| 30/12/2026 | Criados Form Requests para autenticação, perfil, favoritos, histórico, pesquisa, filtros de catálogo e TV; `FavoritePolicy` substitui checagem manual de dono ao remover favorito | `php artisan test` (36 testes, 282 asserções) |
| 30/12/2026 | Form Requests para todo o admin (usuários, filmes, séries, temporadas, episódios, canais, banners, fontes, configurações, taxonomias e importações) e unicidade de número de temporada/episódio por série/temporada; nenhum `validate()` inline restante | `php artisan test` (36 testes, 286 asserções) |
| 30/12/2026 | URLs em Form Requests restritas a `http,https`; redefinição de senha e alteração de senha pelo admin encerram sessões ativas do usuário no banco | `php artisan test` (36 testes, 289 asserções) |
| 30/12/2026 | Troca de senha no perfil e pelo admin rotaciona `remember_token` e encerra outras sessões; navegação de episódios anteriores/próximos ordena por número da temporada, não pela ordem de criação | `php artisan test` (38 testes, 300 asserções) |
| 30/12/2026 | Exclusão de conteúdo remove banners vinculados; exclusão de categoria de canais com canais vinculados retorna erro amigável em vez de exceção de banco | `php artisan test` (38 testes, 304 asserções) |
| 30/12/2026 | Mídias vindas de APIs externas (TMDB/TVmaze) são sanitizadas antes de persistir: URLs de imagem só `http/https`, caminhos de imagem TMDB validados e chave de trailer restrita | `php artisan test` (38 testes, 306 asserções) |
| 30/12/2026 | Atualização de usuário pelo admin sem o campo `blocked` preserva o estado de bloqueio atual | `php artisan test` (39 testes, 309 asserções) |
| 30/12/2026 | Histórico exibe durações acima de 1h com horas (`H:MM:SS`); teste cobre limite de posição, privacidade e exclusão | `php artisan test` (40 testes, 317 asserções) |
| 30/12/2026 | Repositório Git inicializado em `main` com commit inicial; criadas `AdminPolicy` e 12 policies de model, aplicadas via `$this->authorize()` em todos os controllers admin (incluindo dashboard); teste de matriz de permissões (comum/bloqueado/admin), bloqueio de rotas admin e checagem sem middleware | `php artisan test` (43 testes, 514 asserções), `php -l`, `view:cache`, `node --check` e `git status` |
| 30/12/2026 | Validação local em MySQL 8.4.13 (suíte completa) e em Chrome headless 159 (páginas públicas, admin autenticado, mobile 390px, menu mobile, foco visível por teclado e ausência de overflow); reprodução real do player Video.js com Big Buck Bunny (CC BY 3.0, Internet Archive) em banco temporário `tvex_visual`, depois removido, com servidor e Chrome encerrados | `DB_CONNECTION=mysql DB_DATABASE=tvex_test php artisan test` (43 testes, 514 asserções); 19 cenários de navegador sem erros de console/rede; player com `readyState=4`, `currentTime=5.96s`, `duration=596.48s`; scripts CDP em `/tmp/opencode/` |
| 31/12/2026 | Validações reais locais em banco temporário `tvex_runtime` (removido ao final): fila TVMaze importou `Under the Dome` (1 série, 3 temporadas, 39 episódios), Internet Archive retornou 12 resultados após correção da serialização `fl[]`, fluxo completo de redefinição de senha via SMTP local em sink Python, HLS Tears of Steel e MP4 Big Buck Bunny reproduzidos no Chrome headless 159 | `php artisan test` (43 testes, 515 asserções) em SQLite e MySQL 8.4.13 (`tvex_test`); `queue:work --once` sem `failed_jobs`; CDP sem erros de console/rede |
| 31/12/2026 | Corrigido seletor de qualidade HLS no player: fonte carregada via `player.src()` a partir de data attributes e VHS forçado com `overrideNative` quando há MSE H.264; rótulos de qualidade incluem bitrate; MP4 continua em reprodução nativa | HLS Tears of Steel via VHS (`blob:`, 7 níveis, 5 opções visíveis, troca para `750p · 2468 kbps` OK); MP4 Big Buck Bunny `readyState=4`; `php artisan test` (43/515), `node --check public/js/player.js` e `php artisan view:cache` |
| 31/12/2026 | Validados WebM local (gerado com ffmpeg), legenda WebVTT (2 cues, modo showing e cue ativo), progresso/retomada de posição (30s salvos, restaurados ao reabrir e item em "Continue assistindo") e README atualizado com WebM/qualidade/áudio | Chrome headless 159 sem erros de console/rede; WebM `readyState=4`, `currentTime=3.77s`, `duration=12.01s`; MP4 retomou em 30s; `php artisan test` (43/515) |
| 31/12/2026 | Exclusão de conta passou a exigir confirmação no modal próprio (`data-confirm`), além da senha; teste cobre o atributo no formulário de perfil | `php artisan test` (43 testes, 517 asserções) |
| 31/12/2026 | Validação E2E real em Chrome headless 159 com banco temporário `tvex_runtime` (removido ao final): cadastro de usuário, favoritar/remover na lista, pesquisa, troca de canal na TV ao vivo, modal próprio de confirmação (cancelar e confirmar) na exclusão de conta e exclusão de filme no admin, além de criação de filme pelo formulário admin | Todos os fluxos concluídos sem erros de console, rede ou HTTP 4xx/5xx; `php artisan test` (43 testes, 517 asserções) |
| 31/12/2026 | Validado HLS local com duas faixas de áudio (gerado com ffmpeg, VHS): seletor `#tvex-audio` exibiu `English` e `Português`, troca alternou as faixas e manteve a reprodução; seletor de qualidade oculto com apenas 1 nível | Chrome headless 159 sem erros de console/rede; `blob:`, `readyState=4`, `currentTime` avançando; banco/servidor/Chrome temporários removidos |
| 31/12/2026 | Validado estado de erro real do player com fonte MP4 retornando 404: `player.error()` código 4 e alerta visível `Formato ou fonte de vídeo inválida ou removida.` | Chrome headless 159; único 404 foi o arquivo de teste ausente; banco/servidor/Chrome temporários removidos |
| 31/12/2026 | `DemoCatalogSeeder` registrado no `DatabaseSeeder`, executado no MySQL local (duas vezes para validar idempotência), documentado no README e em `docs/fontes-autorizadas.md`, com teste cobrindo catálogo, home, detalhe, player, desenhos, série e TV ao vivo | `php artisan test` (44 testes, 541 asserções); rotas `/`, `/filmes/big-buck-bunny`, `/assistir/filme/big-buck-bunny`, `/desenhos`, `/series/curtas-blender` e `/tv-ao-vivo/canal-demo` retornando HTTP 200 no servidor local, com títulos de demonstração no HTML |
| 31/12/2026 | Capas, fundos e logo do catálogo de demonstração baixados para `public/images/demo/` (posters oficiais de Big Buck Bunny, Sintel, Tears of Steel e Elephants Dream e colagem da série Curtas Blender; créditos CC BY da Blender Foundation/Commons), substituindo os placeholders externos do `DemoCatalogSeeder` | `php artisan db:seed --class=DemoCatalogSeeder`; imagens servidas com HTTP 200 em `/images/demo/`; `php artisan test` (44 testes, 554 asserções) |
| 31/12/2026 | Adicionado ao catálogo de demonstração o documentário clássico The Plow That Broke the Plains (1936, domínio público, National Archives) com capa/fundo locais, categoria Documentário e gêneros Documentário/História; home passa a exibir as seções Documentários e Clássicos | `php artisan db:seed --class=DemoCatalogSeeder`; `php artisan test` (44 testes, 564 asserções); rotas `/documentarios`, `/filmes/the-plow-that-broke-the-plains` e home com HTTP 200 |
| 31/12/2026 | Adicionados ao catálogo de demonstração os clássicos em domínio público Nosferatu (1922) e Night of the Living Dead (1968), com capas/fundos locais, gêneros Terror/Suspense e fontes do Internet Archive | `php artisan db:seed --class=DemoCatalogSeeder`; `php artisan test` (44 testes, 575 asserções); home, listagem, detalhes, player e imagens com HTTP 200 |
| 31/12/2026 | Paginação própria em português (`pagination/tvex.blade.php`) registrada como padrão; listagens públicas (catálogo por tipo e canais) paginam 12 itens com `withQueryString()`; CSS responsivo corrigido para cards/carrosséis/capas sem overflow horizontal, grids em colunas fluidas, detalhe/episódios adaptados ao mobile e paginação compacta em telas pequenas | `php artisan test` (45 testes, 586 asserções); Chrome headless em 320/360/390/768/1440px nas rotas públicas sem overflow horizontal (`scrollWidth == innerWidth`), sem imagens quebradas e sem erros de console/rede; cards de grid contidos nas colunas |
| 31/12/2026 | Paginação de `/desenhos` e `/documentarios` separada por lista (`filmes_page` e `series_page`), evitando que filmes e séries compartilhem o mesmo parâmetro `page`; teste cobre paginação independente e preservação de query string | `php artisan test` (46 testes, 597 asserções) |
| 31/12/2026 | Auditoria responsiva em Chrome headless nas rotas públicas (catálogo, canais, detalhes, player, TV, busca, autenticação e páginas legais) em 320–1440px e validação visual da paginação com dados temporários (removidos ao final): sem overflow horizontal, sem imagens quebradas, sem erros de console/rede e com links/parâmetros de página independentes | 78 cenários sem problemas; paginação compacta visível em 320/390px e completa em 768/1440px; `php artisan test` (46 testes, 597 asserções) |
| 31/12/2026 | Auditoria responsiva das áreas autenticadas e admin em Chrome headless (320–1440px): minha lista, histórico, perfil, dashboard, usuários, filmes, séries, temporadas/episódios, canais, taxonomias, banners, fontes e configurações, com usuário temporário removido ao final | 104 cenários sem overflow horizontal, imagens quebradas ou erros de console/rede; `php artisan test` (46 testes, 597 asserções) |
| 31/12/2026 | Paginação adicionada a "Minha lista" (12 itens) e "Histórico" (20 itens), filtrando registros órfãos via `whereHasMorph`; links de página nas respectivas views e teste cobrindo páginas 1 e 2 | `php artisan test` (47 testes, 609 asserções) |
| 31/12/2026 | Paginação adicionada a `/esportes` (12 canais por página) com links na view e teste de páginas 1 e 2 | `php artisan test` (48 testes, 615 asserções) |
| 31/12/2026 | Pesquisa agrupada passou a paginar cada grupo (filmes, desenhos, documentários, séries e canais) com parâmetros independentes (`filmes_page`, `desenhos_page`, `documentarios_page`, `series_page`, `canais_page`), preservando `q`; links por grupo e teste de páginas independentes | `php artisan test` (49 testes, 624 asserções) |
| 31/12/2026 | Carrosséis passaram a ocultar as setas quando todos os cards cabem na largura e a desabilitá-las no início/fim do scroll, com atualização em resize e scroll; teste garante o comportamento no JS/CSS | Chrome headless 390/1440px: setas ocultas em seções com 1 card ou sem overflow, `prev` desabilitado no início e habilitação após avançar; `node --check`; `php artisan test` em SQLite e MySQL 8.4.13 (`tvex_test`, 50 testes, 627 asserções) |
| 31/12/2026 | README atualizado com paginação em português, pesquisa paginada por grupo, listas do usuário paginadas, TV/esportes paginados e setas de carrossel condicionais; templates Blade compilados/limpos para validação | `php artisan view:cache`, `php artisan view:clear` e `php artisan test` (50 testes, 627 asserções) |
| 31/12/2026 | Validada em Chrome headless (320/390/1440px) a paginação de pesquisa agrupada, esportes, minha lista e histórico com dados/usuário temporários (removidos ao final): links independentes preservando `q`, resumo compacto no mobile, cards contidos nas colunas e nenhum overflow horizontal ou erro de rede/console | 27 cenários sem problemas; `php artisan test` (50 testes, 627 asserções) |
| 31/12/2026 | Catálogo de demonstração ampliado: 11 novos filmes (clássicos em domínio público The General, Sherlock Jr., A Trip to the Moon, The Cabinet of Dr. Caligari e The Phantom of the Opera; Blender Spring e Cosmos Laundromat; Superman: The Mad Scientist; documentários Duck and Cover, The Battle of San Pietro e A Trip Down Market Street Before the Fire), 2 novas séries (Caminandes com 3 episódios e Clássicos do Cinema Mudo com 3 episódios), 2 novos episódios em Curtas Blender, 3 canais oficiais (DW News, DW Español e NASA+) e imagens/logos locais; fontes documentadas e URLs verificadas com HTTP 200 | `php artisan db:seed --class=DemoCatalogSeeder` (18 filmes, 3 séries, 10 episódios, 4 canais, 32 fontes); rotas novas e players retornando HTTP 200; `php artisan test` (50 testes, 676 asserções) |
| 31/12/2026 | Segunda ampliação do catálogo de demonstração: 10 novos filmes em domínio público/CC0 (The Kid, The Lost World, The Hunchback of Notre Dame, The Golem, Safety Last!, Steamboat Bill, Jr., Plan 9 from Outer Space, Carnival of Souls, His Girl Friday e The Little Shop of Horrors) e 3 novas séries (Comédias do Cinema Mudo com 3 episódios, Suspense e Terror Clássico com 3 episódios e Ficção Científica Clássica com 2 episódios), com capas, fundos e fontes locais verificadas (HTTP 200 no Internet Archive) e fichas em `docs/fontes-autorizadas.md`; README e CLAUDE.md atualizados | `php artisan db:seed --class=DemoCatalogSeeder` (28 filmes, 6 séries, 18 episódios, 4 canais, 50 fontes); rotas de detalhe/player/série cobertas em teste; `php artisan test` (50 testes, 739 asserções) |
| 31/12/2026 | Etapa 0 concluída: diagnóstico registrado em `docs/PROGRESSO.md`, versão de PHP do servidor confirmada (8.5.4) e requisito alinhado para PHP 8.4.1+ em `composer.json`, `README.md` e `CLAUDE.md` | `php artisan test` (50 testes, 739 asserções), `composer validate` e `composer check-platform-reqs` |
| 31/12/2026 | Etapa 3 concluída: TMDB com `language=pt-BR` e cache por idioma; Internet Archive sem cachear falha; tabela `import_runs` + `failed()` nos jobs; reimportação preserva edições; busca por nome no admin | `php artisan test` (73 testes, 870 asserções), `php artisan migrate --force`, `php artisan view:cache` e `node --check public/js/player.js` |
| 31/12/2026 | Etapa 2 concluída: `isLive` no player/view/controller, histórico de canal sem progresso, qualidade Automático, `ended` único e limpeza de histórico | `php artisan test` (67 testes, 834 asserções), `node --check public/js/player.js` e `php artisan view:cache` |
| 31/12/2026 | Etapa 1 concluída: `MediaSourceService` com redirects/SSRF, HEAD→GET Range, Content-Type/HLS+variante, CORS; migration de prioridade/diagnóstico/falhas; job `VerifyMediaSource` + `tvex:verify-sources` agendado; fallback de fontes no player; admin com status, motivo, avisos e "Testar todas" | `php artisan test` (63 testes, 813 asserções), `php artisan migrate --force`, `node --check public/js/player.js` e `php artisan view:cache` |
| 31/12/2026 | Etapa 4 concluída: API `/api/v1` com autenticação Bearer própria, código da TV, catálogo, reprodução, favoritos, histórico, rate limit e erros padronizados | `php artisan test` (88 testes, 1067 asserções), `php artisan migrate --force` e `php artisan route:list --path=api` (31 rotas) |
| 31/12/2026 | Etapa 5 concluída no ambiente automatizado: comando `tvex:check-links`, `recordResult()` no `MediaSourceService`, testes de diagnóstico e documentação | `php artisan test` (92 testes, 1099 asserções), `php artisan route:cache` e `php artisan view:cache` |
| 31/12/2026 | Teste de fumaça HTTP real da API `/api/v1` em servidor local com SQLite temporário (removido): catálogo, reprodução autorizada, login Bearer, favoritos, histórico e início/status do código de TV | 8 fileiras, 12 filmes, favorito/histórico persistidos e dispositivo pendente; sem alteração no código |
| 31/12/2026 | Etapa 6 concluída no ambiente automatizado: catálogo com 58 filmes, 16 séries, 38 episódios e 24 canais; categorias e esportes separados na home; página e API de continuar assistindo; player customizado com configurações, PiP, atalhos, cast/AirPlay e modal de ajuda; documentação e fichas de fontes atualizadas | `php artisan test` (96 testes, 1302 asserções), `node --check public/js/player.js`, `php artisan view:cache`, `php artisan route:cache` e seeder em SQLite temporário |
| 31/12/2026 | Etapa 7 concluída no ambiente automatizado: login da TV separado em `user_code`/`device_code` com hash e limites, confirmação mostrando o aparelho; arquivo temporário removido e ignorado; 24 canais de demonstração desativados por falta de prova de redistribuição | `php artisan test` (98 testes, 1335 asserções em SQLite); não testado em navegador real nesta etapa |

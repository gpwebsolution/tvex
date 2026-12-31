# TVEX — Movies, Series & Live TV

Plataforma de filmes, séries, desenhos, documentários, esportes e TV ao vivo construída com Laravel 13, Blade, Bootstrap 5 e Video.js 8. Usa apenas conteúdo gratuito, de domínio público, licenciado ou disponibilizado oficialmente.

## Requisitos

- PHP 8.4.1+ (testado em 8.5.4) com extensões usuais do Laravel (pdo, mbstring, xml, curl, gd/imagick para avatares)
- Composer 2
- MySQL 8 (produção e desenvolvimento local)
- Node.js apenas se optar por usar Vite (o layout atual usa CDN e CSS próprio)

## Instalação

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure o banco no `.env`. Para MySQL 8:

```sql
CREATE DATABASE tvex CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tvex
DB_USERNAME=seu_usuario
DB_PASSWORD=sua_senha
MAIL_MAILER=log
TMDB_TOKEN=
TMDB_LANGUAGE=pt-BR
```

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

O `migrate --seed` também cadastra o catálogo de demonstração (`DemoCatalogSeeder`) com **58 filmes** (30 filmes padrão, 14 desenhos e 14 documentários), **16 séries** (38 episódios), **24 canais** (14 gerais e 10 de esportes), **8 categorias** de conteúdo e 1 banner. O acervo reúne curtas da Blender Foundation em Creative Commons, clássicos em domínio público, animações históricas, documentários do governo dos EUA, 10 filmes de aventura/suspense/comédia/terror, 10 desenhos clássicos, 10 documentários adicionais, 10 séries temáticas e canais oficiais gratuitos como DW, France 24, NHK WORLD-JAPAN, Bloomberg TV, CNA, Pluto TV, CBS Sports Golazo Network, beIN SPORTS XTRA, Red Bull TV e PGA TOUR. Capas, fundos e logos ficam em `public/images/demo/` e as fontes estão documentadas em `docs/fontes-autorizadas.md`. Para aplicar apenas o catálogo em um banco já migrado:

Acesse `http://127.0.0.1:8000`. Cadastre-se pelo site e depois promova o usuário:

```bash
php artisan tvex:admin seu@email.com
```

## Filas e agendador

```bash
php artisan queue:work
php artisan schedule:work
```

O worker é necessário para importações TMDB/TVmaze, verificação de fontes ("Testar todas" no admin e `tvex:verify-sources`) e demais jobs. O agendador executa diariamente `php artisan tvex:verify-sources`, que enfileira o teste das fontes ativas (ou desativadas automaticamente) de filmes, episódios e canais, e `php artisan tvex:prune-api-logs`, que remove logs de API com mais de 30 dias.

Para diagnosticar as URLs imediatamente, sem passar pela fila:

```bash
php artisan tvex:check-links
php artisan tvex:check-links --all --dry-run
php artisan tvex:check-links --id=12 --json
```

O comando verifica apenas fontes ativas/auto-desativadas por padrão (`--all` inclui inativas), testa redirecionamentos/SSRF/Content-Type/HLS e grava o resultado como o teste do admin, salvo `--dry-run`; retorna código 1 se houver falha.

Fontes são verificadas com `HEAD`/`GET Range`, redirecionamentos seguros (até 5), checagem de `Content-Type`, `#EXTM3U`/variante em HLS e aviso de CORS. Uma falha apaga `verified_at`; a fonte só é desativada automaticamente após 3 falhas seguidas. Múltiplas fontes usam `priority` (maior primeiro) e o player troca para a próxima fonte automaticamente em caso de erro.

Em produção, rode o worker com Supervisor e o scheduler no cron:

```cron
* * * * * cd /caminho/tvex && php artisan schedule:run >> /dev/null 2>&1
```

## Testes

```bash
php artisan test
```

Os testes usam SQLite em memória (`phpunit.xml`) e mocks de HTTP para serviços externos.

## API `/api/v1`

A API JSON para o APK Android TV está disponível em `/api/v1`. A autenticação usa Bearer token próprio do TVEX (hash SHA-256 no banco, sem Sanctum) e também permite login na TV por código: a TV recebe um `device_code` secreto (guardado só como hash) e exibe um `user_code` de 8 caracteres para o usuário confirmar em `/tv/entrar`, vendo o nome do aparelho antes de autorizar.

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"seu@email.com","password":"sua_senha","device_name":"Android TV"}'

curl http://127.0.0.1:8000/api/v1/home
curl -H 'Authorization: Bearer tvex_...' http://127.0.0.1:8000/api/v1/auth/me
```

Principais grupos: autenticação (`/auth/login`, `/auth/logout`, `/auth/me`, `/auth/device`), perfis (`/profiles`), catálogo (`/home`, `/movies`, `/cartoons`, `/documentaries`, `/series`, `/seasons`, `/episodes`, `/channels`, `/genres`, `/categories`, `/search`, `/playback/...`), favoritos (`/favorites`), histórico (`/history`) e continuar assistindo (`/continue-watching`). Perfis usam `X-Profile-Id` e, quando houver PIN, `X-Profile-Pin`; somente conteúdo com `MediaSource` autorizada é listado/reproduzido; usuário bloqueado perde acesso. Documentação completa em [`docs/api.md`](docs/api.md).

## Aplicativo Android TV (APK)

Projeto nativo em `android/` em **Kotlin + Jetpack Compose + Media3/ExoPlayer** (`compileSdk 36`, `targetSdk 35`, `minSdk 23`, `applicationId com.tvex.tv`), com interface para toque no celular e D-pad/foco na TV. Requer JDK 17 e Android SDK; configure `ANDROID_HOME` ou `android/local.properties` (`sdk.dir=...`).

```bash
cd android
./gradlew :app:assembleDebug
adb install -r app/build/outputs/apk/debug/app-debug.apk
adb shell am start -n com.tvex.tv/.MainActivity
```

O APK debug fica em `android/app/build/outputs/apk/debug/app-debug.apk` e usa por padrão `http://10.0.2.2:8000/api/v1` (host visto pelo emulador Android); para outro endereço, informe a URL na tela de login ou gere com `./gradlew :app:assembleDebug -PTVEX_API_URL_DEBUG=http://127.0.0.1:8000/api/v1` (em dispositivo físico use `adb reverse tcp:8000 tcp:8000`). O login usa o código de 8 caracteres exibido na TV, autorizado pelo usuário em `/tv/entrar` no site. HTTP em texto claro está habilitado apenas no build debug; o release exige HTTPS e usa `https://api.tvex.example/api/v1` por padrão (sobrescreva com `-PTVEX_API_URL_RELEASE=https://...`).

Para assinar o release, crie `android/keystore.properties` (ignorado pelo Git) com `storeFile`, `storePassword`, `keyAlias` e `keyPassword`, apontando para uma chave fora do repositório; depois rode `./gradlew :app:assembleRelease` (`android/app/build/outputs/apk/release/app-release.apk`). O app consulta `GET /api/v1/app/version` para avisar sobre atualizações configuradas no admin.

Validado em emulador Android 15 (`gpmon_qa`) e no celular físico Xiaomi `2201116PG` (Android 13): login por código, perfis/PIN, home com imagens, detalhes, favoritos, reprodução Media3 e histórico salvo em segundo plano. Testes JVM: `./gradlew :app:testDebugUnitTest` (19 testes). Validação visual de rotação/segundo plano/D-pad em Android TV dedicado ainda pendente.

## Funcionalidades

- Autenticação: cadastro, login, logout, recuperação e troca de senha, bloqueio de usuário.
- API JSON `/api/v1` com Bearer token próprio, login por código da TV, catálogo, reprodução com alternativas/legendas, favoritos e histórico.
- Aplicativo Android TV/celular nativo em `android/` (Kotlin, Compose e Media3) com login por código da TV, perfis/PIN, catálogo, reprodução de filme/episódio/canal, favoritos, histórico/continuar assistindo e verificação de atualização; APK debug validado em emulador Android 15 e celular físico, release assinado gerado.
- Início com banner dinâmico e carrosséis separados por categoria (filmes padrão, séries, séries de animação, desenhos, documentários, clássicos, gratuitos), continuar assistindo com progresso, TV ao vivo e seção própria de esportes, com setas exibidas apenas quando há overflow. Página dedicada `/continuar-assistindo` com retomada e remoção de itens.
- Filmes, séries, desenhos e documentários com filtros, ordenação, paginação em português e detalhes responsivos.
- TV ao vivo e esportes por categorias, com paginação, troca de canal e teste de transmissão.
- Player Video.js 8 com controles próprios (play/pause, ±10s, progresso, volume, tela cheia, atalhos de teclado), HLS via VHS, MP4/WebM, painel de configurações com velocidade, qualidade **Automático**, áudio, legendas WebVTT, picture-in-picture, fontes alternativas, retomada de posição (somente filmes/episódios), transmissão para Chromecast/Google Cast/AirPlay com fallback para espelhamento e tratamento de erros; canal ao vivo não salva progresso e não exibe barra de progresso.
- Até 5 perfis por conta com avatar, PIN opcional (hash e bloqueio temporário), perfil infantil com classificação Livre/10 e canais infantis, seletor "Quem está assistindo?" e favoritos/histórico/continuar assistindo separados por perfil (validado em Chrome headless desktop/mobile).
- Minha lista e histórico paginados (com botão para limpar todo o histórico), perfil da conta, avatar e exclusão de conta.
- Pesquisa global por filmes, séries, desenhos, documentários, canais e elenco/direção, com paginação independente por grupo.
- Admin: dashboard, usuários, filmes, séries, temporadas, episódios, canais, categorias, banners, fontes, configurações e importação TMDB/TVmaze com busca por nome, resultado dos jobs e preservação de edições manuais.
- Páginas de privacidade e termos de uso (LGPD).
- Integrações TMDB, TVmaze e Internet Archive com cache, timeout, retry e logs.

## Autorização de fontes de mídia

Nenhum vídeo/canal toca sem uma `MediaSource` com `active = true` e `verified_at` preenchido, além da licença registrada. O teste de disponibilidade bloqueia URLs inválidas e endereços de rede interna (SSRF). Registre cada autorização em `docs/fontes-autorizadas.md`.

## Produção

- `APP_ENV=production`, `APP_DEBUG=false`, HTTPS obrigatório.
- `php artisan config:cache`, `route:cache`, `view:cache`.
- Backup do banco testado e cópia do `.env` fora do repositório.
- Worker de fila e cron do scheduler ativos.
- Revise os termos do TMDB e exiba a atribuição: "This product uses the TMDB API but is not endorsed or certified by TMDB."
- Política de privacidade e termos de uso (LGPD) publicados antes de abrir cadastro.

## Estrutura

```text
app/Http/Controllers/    Home, Movie, Series, Catalog, Channel, Player, Search, Favorite, History, ContinueWatching, Profile, Auth/, Admin/, Api/
app/Http/Requests/       validação
app/Http/Resources/Api/  respostas JSON da API
app/Models/              Eloquent
app/Policies/            autorização
app/Services/            TMDBService, TVMazeService, InternetArchiveService, MediaSourceService, ChannelService, ApiCatalogService, ContinueWatchingService, ProfileService, ProfileContext, ContentAccessService
app/Services/Contracts/  interface comum dos provedores
app/Jobs/                importações e testes de canais
resources/views/         layouts, components, home, movies, series, channels, player, favorites, history, profile, profiles, admin
tests/Feature e Unit
docs/                    fontes-autorizadas.md, integracoes.md, api.md, PROGRESSO.md, CHANGELOG.md
```

## Licenças e atribuições

- TMDB: metadados e imagens; atribuição obrigatória e revisão dos termos vigentes.
- TVmaze: dados sob CC BY-SA.
- Internet Archive: verificar direitos item a item.
- Emissoras oficiais: somente com autorização documentada.

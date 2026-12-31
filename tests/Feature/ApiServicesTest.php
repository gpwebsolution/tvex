<?php
namespace Tests\Feature;

use App\Jobs\{ImportMovieFromTmdb, ImportShowFromTvMaze};
use App\Models\{ApiLog, ApiProvider, Episode, Movie, Role, Season, Series, User};
use Illuminate\Support\Facades\Queue;
use App\Services\{InternetArchiveService, TMDBService, TVMazeService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ApiServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_tmdb_search_and_find_are_normalized_and_logged(): void
    {
        config(['services.tmdb.token' => 'secret-token']);
        Http::fake([
            'api.themoviedb.org/3/search/movie*' => Http::response(['results' => [[
                'id' => 10, 'title' => 'Teste', 'release_date' => '2021-01-01', 'vote_average' => 7.34, 'poster_path' => '/p.jpg',
            ]]]),
            'api.themoviedb.org/3/movie/10*' => Http::response([
                'id' => 10, 'title' => 'Teste', 'runtime' => 120, 'genres' => [['name' => 'Drama']],
                'credits' => ['cast' => [['name' => 'Ana']], 'crew' => [['job' => 'Director', 'name' => 'Bia']]],
                'videos' => ['results' => [['site' => 'YouTube', 'key' => 'abc']]],
            ]),
        ]);
        $service = app(TMDBService::class);
        $results = $service->search('teste');
        $this->assertSame('Teste', $results[0]['title']);
        $this->assertSame(7.3, $results[0]['rating']);
        $detail = $service->find('10');
        $this->assertSame('Bia', $detail['credits']['director']);
        $this->assertSame('https://www.youtube.com/embed/abc', $detail['trailer_url']);
        $this->assertDatabaseHas('api_logs', ['status' => 200]);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer secret-token'));
        $this->assertDatabaseMissing('api_logs', ['error' => 'secret-token']);
    }

    public function test_tmdb_returns_empty_when_not_configured_or_api_fails(): void
    {
        config(['services.tmdb.token' => null]);
        $this->assertSame([], app(TMDBService::class)->search('x'));
        config(['services.tmdb.token' => 'token']);
        Http::fake(['*' => Http::response('erro', 500)]);
        $this->assertSame([], app(TMDBService::class)->search('falha'));
    }

    public function test_import_movie_job_persists_data(): void
    {
        config(['services.tmdb.token' => 'token']);
        Http::fake(['*' => Http::response([
            'id' => 55, 'title' => 'Importado', 'release_date' => '2022-02-02', 'vote_average' => 6.5,
            'genres' => [['name' => 'Aventura']], 'credits' => ['cast' => [], 'crew' => []],
        ])]);
        ImportMovieFromTmdb::dispatchSync(55);
        $this->assertDatabaseHas('movies', ['tmdb_id' => 55, 'title' => 'Importado']);
        $this->assertDatabaseHas('import_runs', ['provider' => 'tmdb', 'external_id' => '55', 'status' => 'success']);
    }

    public function test_tmdb_uses_pt_br_and_language_in_cache_key(): void
    {
        $languages = [];
        Http::fake(function ($request) use (&$languages) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $language = $query['language'] ?? null;
            $languages[] = $language;
            return Http::response(['results' => [[
                'id' => $language === 'pt-BR' ? 1 : 2,
                'title' => $language === 'pt-BR' ? 'Título PT' : 'Title EN',
            ]]]);
        });
        config(['services.tmdb.token' => 'token', 'services.tmdb.language' => 'pt-BR']);
        $service = app(TMDBService::class);
        $pt = $service->search('consulta-idioma-tmdb');
        config(['services.tmdb.language' => 'en-US']);
        $en = $service->search('consulta-idioma-tmdb');
        $this->assertSame('Título PT', $pt[0]['title']);
        $this->assertSame('Title EN', $en[0]['title']);
        $this->assertSame(['pt-BR', 'en-US'], $languages);
    }

    public function test_archive_does_not_cache_failed_search(): void
    {
        $calls = 0;
        Http::fake(function () use (&$calls) {
            $calls++;
            if ($calls <= 2) {
                return Http::response('erro', 500);
            }
            return Http::response(['response' => ['docs' => [['identifier' => 'item-recuperado', 'title' => 'Recuperado']]]]);
        });
        $service = app(InternetArchiveService::class);
        $this->assertSame([], $service->search('consulta-sem-cache-erro'));
        $result = $service->search('consulta-sem-cache-erro');
        $this->assertCount(1, $result);
        $this->assertSame('https://archive.org/details/item-recuperado', $result[0]['url']);
        $this->assertGreaterThan(2, $calls);
    }

    public function test_import_movie_preserves_manual_fields_on_reimport(): void
    {
        config(['services.tmdb.token' => 'token']);
        Http::fake(['*' => Http::response([
            'id' => 55, 'title' => 'Título da API', 'overview' => 'Sinopse da API', 'vote_average' => 8.2,
            'runtime' => 101, 'genres' => [['name' => 'Drama']], 'credits' => ['cast' => [], 'crew' => []],
        ])]);
        $movie = Movie::create(['tmdb_id' => 55, 'title' => 'Título Manual', 'slug' => 'titulo-manual', 'overview' => 'Sinopse manual', 'kind' => 'standard']);
        ImportMovieFromTmdb::dispatchSync(55);
        $movie->refresh();
        $this->assertSame('Título Manual', $movie->title);
        $this->assertSame('Sinopse manual', $movie->overview);
        $this->assertSame('titulo-manual', $movie->slug);
        $this->assertSame(8.2, (float) $movie->rating);
        $this->assertSame(101, (int) $movie->runtime);
    }

    public function test_import_show_preserves_manual_fields_and_adds_new_episodes(): void
    {
        Http::fake(['*' => Http::response([
            'id' => 7, 'name' => 'Série da API', 'genres' => [],
            '_embedded' => ['episodes' => [
                ['season' => 1, 'number' => 1, 'name' => 'Episódio da API', 'summary' => 'Resumo API', 'runtime' => 45, 'image' => null],
                ['season' => 1, 'number' => 2, 'name' => 'Episódio Novo', 'summary' => null, 'runtime' => 50, 'image' => null],
            ]],
        ])]);
        $series = Series::create(['tvmaze_id' => 7, 'title' => 'Série Manual', 'slug' => 'serie-manual', 'kind' => 'standard']);
        $season = Season::create(['series_id' => $series->id, 'number' => 1, 'title' => 'Temporada Manual']);
        $episode = Episode::create(['season_id' => $season->id, 'number' => 1, 'title' => 'Episódio Manual']);
        ImportShowFromTvMaze::dispatchSync(7);
        $series->refresh();
        $episode->refresh();
        $this->assertSame('Série Manual', $series->title);
        $this->assertSame('Temporada Manual', $season->fresh()->title);
        $this->assertSame('Episódio Manual', $episode->title);
        $this->assertSame(45, (int) $episode->runtime);
        $this->assertDatabaseHas('episodes', ['season_id' => $season->id, 'number' => 2, 'title' => 'Episódio Novo']);
    }

    public function test_import_failures_are_recorded_and_shown_in_admin(): void
    {
        Http::fake(['*' => Http::response('erro', 500)]);
        ImportMovieFromTmdb::dispatchSync(91);
        ImportShowFromTvMaze::dispatchSync(92);
        $this->assertDatabaseHas('import_runs', ['provider' => 'tmdb', 'external_id' => '91', 'status' => 'failed']);
        $this->assertDatabaseHas('import_runs', ['provider' => 'tvmaze', 'external_id' => '92', 'status' => 'failed']);
        $role = Role::create(['name' => 'admin', 'label' => 'Administrador']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-import@example.com', 'password' => 'segredo123']);
        $admin->forceFill(['role_id' => $role->id])->save();
        $this->actingAs($admin)->get('/admin/filmes')->assertOk()
            ->assertSee('Últimas importações TMDB')
            ->assertSee('Não foi possível obter os dados do filme no TMDB.')
            ->assertSee('Falha');
        $this->actingAs($admin)->get('/admin/series')->assertOk()
            ->assertSee('Últimas importações TVmaze')
            ->assertSee('Não foi possível obter os dados da série no TVmaze.');
    }

    public function test_admin_can_search_tmdb_and_tvmaze_by_name_before_importing(): void
    {
        Http::fake([
            'api.themoviedb.org/3/search/movie*' => Http::response(['results' => [[
                'id' => 777, 'title' => 'Filme Buscado', 'overview' => 'Sinopse do filme', 'release_date' => '2020-01-01',
            ]]]),
            'api.tvmaze.com/search/shows*' => Http::response([['show' => [
                'id' => 888, 'name' => 'Série Buscada', 'summary' => '<p>Sinopse da série</p>',
            ]]]),
        ]);
        config(['services.tmdb.token' => 'token']);
        $role = Role::create(['name' => 'admin', 'label' => 'Administrador']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-search@example.com', 'password' => 'segredo123']);
        $admin->forceFill(['role_id' => $role->id])->save();
        $this->actingAs($admin)->get('/admin/filmes?import_q=Filme+Buscado')->assertOk()
            ->assertSee('Resultados TMDB')
            ->assertSee('Filme Buscado')
            ->assertSee('name="tmdb_id" value="777"', false);
        $this->actingAs($admin)->get('/admin/series?import_q=S%C3%A9rie+Buscada')->assertOk()
            ->assertSee('Resultados TVmaze')
            ->assertSee('Série Buscada')
            ->assertSee('name="tvmaze_id" value="888"', false);
    }

    public function test_tvmaze_and_archive_normalize_responses(): void
    {
        $show = [
            'id' => 2,
            'name' => 'Show',
            'genres' => ['Drama'],
            'rating' => ['average' => 8.1],
            'summary' => '<p>Olá</p>',
        ];
        $detail = [
            'id' => 2,
            'name' => 'Show',
            'genres' => [],
            '_embedded' => [
                'episodes' => [
                    ['season' => 1, 'number' => 1, 'name' => 'Ep'],
                ],
            ],
        ];
        $archive = [
            'response' => [
                'docs' => [
                    ['identifier' => 'item1', 'title' => 'Item', 'year' => 1950],
                ],
            ],
        ];
        Http::fake([
            'api.tvmaze.com/search/shows*' => Http::response([['show' => $show]]),
            'api.tvmaze.com/shows/2*' => Http::response($detail),
            'archive.org/advancedsearch.php*' => Http::response($archive),
        ]);
        $shows = app(TVMazeService::class)->search('show');
        $this->assertSame('Show', $shows[0]['title']);
        $this->assertSame('Olá', $shows[0]['overview']);
        $unsafe = app(TVMazeService::class)->normalizeShow(['id' => 9, 'name' => 'X', 'image' => ['medium' => 'javascript:alert(1)'], 'genres' => [['x'], 'Ação']]);
        $this->assertNull($unsafe['poster_url']);
        $this->assertSame(['Ação'], $unsafe['genres']);
        $detail = app(TVMazeService::class)->find('2');
        $this->assertSame('Ep', $detail['seasons'][0]['episodes'][0]['title']);
        $archive = app(InternetArchiveService::class)->search('item');
        $this->assertSame('https://archive.org/details/item1', $archive[0]['url']);
        Http::assertSent(function ($request) {
            $url = urldecode($request->url());
            return str_contains($url, 'advancedsearch.php?')
                && substr_count($url, 'fl[]=') === 5
                && str_contains($url, 'fl[]=identifier')
                && str_contains($url, 'fl[]=title')
                && ! str_contains($url, 'fl[0]');
        });
    }

    public function test_tmdb_attribution_is_visible(): void
    {
        $this->get('/')->assertOk()->assertSee('This product uses the TMDB API but is not endorsed or certified by TMDB.');
    }

    public function test_import_show_job_persists_series_seasons_and_episodes(): void
    {
        Http::fake(['api.tvmaze.com/shows/7*' => Http::response([
            'id' => 7, 'name' => 'Série Importada', 'genres' => ['Drama'], 'rating' => ['average' => 7.5],
            '_embedded' => ['episodes' => [
                ['season' => 1, 'number' => 1, 'name' => 'Piloto', 'summary' => '<p>Início</p>', 'runtime' => 45, 'image' => ['medium' => 'https://example.com/ep.jpg']],
                ['season' => 2, 'number' => 1, 'name' => 'Volta', 'summary' => null, 'runtime' => 50, 'image' => null],
            ]],
        ])]);
        ImportShowFromTvMaze::dispatchSync(7);
        $series = Series::where('tvmaze_id', 7)->firstOrFail();
        $this->assertSame('Série Importada', $series->title);
        $this->assertCount(2, $series->seasons);
        $this->assertDatabaseHas('episodes', ['title' => 'Piloto', 'runtime' => 45]);
        $this->assertDatabaseHas('episodes', ['title' => 'Volta']);
        $this->assertDatabaseHas('import_runs', ['provider' => 'tvmaze', 'external_id' => '7', 'status' => 'success']);
    }

    public function test_admin_import_endpoints_enqueue_jobs(): void
    {
        Queue::fake();
        $role = Role::create(['name' => 'admin', 'label' => 'Administrador']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'segredo123']);
        $admin->forceFill(['role_id' => $role->id])->save();
        $this->actingAs($admin)->post('/admin/filmes/importar', ['tmdb_id' => 123])->assertRedirect();
        $this->actingAs($admin)->post('/admin/series/importar', ['tvmaze_id' => 456])->assertRedirect();
        Queue::assertPushed(ImportMovieFromTmdb::class, fn (ImportMovieFromTmdb $job) => $job->tmdbId === 123);
        Queue::assertPushed(ImportShowFromTvMaze::class, fn (ImportShowFromTvMaze $job) => $job->tvmazeId === 456);
    }


    public function test_prune_api_logs_command_removes_only_old_logs(): void
    {
        $provider = ApiProvider::create(['name' => 'tmdb', 'base_url' => 'https://api.themoviedb.org/3']);
        ApiLog::create(['api_provider_id' => $provider->id, 'endpoint' => '/old', 'created_at' => now()->subDays(40)]);
        ApiLog::create(['api_provider_id' => $provider->id, 'endpoint' => '/new', 'created_at' => now()->subDays(5)]);
        $this->artisan('tvex:prune-api-logs')->assertSuccessful();
        $this->assertDatabaseMissing('api_logs', ['endpoint' => '/old']);
        $this->assertDatabaseHas('api_logs', ['endpoint' => '/new']);
    }

}

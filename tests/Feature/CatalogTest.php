<?php
namespace Tests\Feature;

use App\Models\{Banner, Category, Channel, ChannelCategory, Episode, Genre, Movie, Season, Series};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_catalog_pages_render_empty_states(): void
    {
        foreach (['/', '/filmes', '/series', '/desenhos', '/documentarios', '/tv-ao-vivo', '/esportes', '/pesquisa?q=abc', '/privacidade', '/termos'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_public_scripts_use_only_custom_modals(): void
    {
        foreach (glob(public_path('js/*.js')) as $file) {
            $script = file_get_contents($file);
            $this->assertDoesNotMatchRegularExpression('/(?<![\w.])alert\s*\(|window\.confirm\s*\(|(?<![\w.])confirm\s*\(/', $script, basename($file));
        }
    }

    public function test_carousel_arrows_only_show_when_scrollable(): void
    {
        $script = file_get_contents(public_path('js/tvex.js'));
        $css = file_get_contents(public_path('css/tvex.css'));
        $this->assertStringContainsString("carousel.classList.toggle('is-scrollable'", $script);
        $this->assertStringContainsString('.tv-carousel:not(.is-scrollable) button.tv-arrow{display:none}', $css);
        $this->assertStringContainsString('.tv-carousel button.tv-arrow:disabled{opacity:.35;pointer-events:none}', $css);
    }

    public function test_movie_filters_and_detail(): void
    {
        $genre = Genre::create(['name' => 'Ação', 'slug' => 'acao']);
        $movie = Movie::create([
            'title' => 'Filme Teste', 'slug' => 'filme-teste', 'kind' => 'standard',
            'overview' => 'Sinopse real', 'released_on' => '2020-05-01', 'rating' => 8.2,
        ]);
        $movie->genres()->attach($genre);
        Movie::create(['title' => 'Outro', 'slug' => 'outro', 'kind' => 'cartoon', 'released_on' => '1999-01-01', 'rating' => 5]);

        $this->get('/filmes?q=Teste&genre='.$genre->id.'&rating=7')->assertOk()->assertSee('Filme Teste');
        $this->get('/filmes?genre='.$genre->id)->assertOk()->assertSee('Filme Teste')->assertDontSee('Outro');
        $this->get('/filmes/filme-teste')->assertOk()->assertSee('Sinopse real')->assertSee('Sem fonte autorizada');
        $this->get('/filmes?year=2020')->assertOk()->assertSee('Filme Teste');
        $this->get('/desenhos')->assertOk()->assertSee('Outro');
        $this->get('/filmes?sort=rating')->assertOk()->assertDontSee('Outro');
    }

    public function test_demo_catalog_seeder_populates_site(): void
    {
        $this->seed(\Database\Seeders\DemoCatalogSeeder::class);
        $this->seed(\Database\Seeders\DemoCatalogSeeder::class);

        $this->assertDatabaseCount('movies', 58);
        $this->assertDatabaseCount('series', 16);
        $this->assertDatabaseCount('episodes', 38);
        $this->assertDatabaseCount('channels', 24);
        $this->assertSame(0, Channel::where('active', true)->count());
        $this->assertSame(0, \App\Models\MediaSource::where('playable_type', 'channel')->where('active', true)->count());
        $channelSource = \App\Models\MediaSource::where('playable_type', 'channel')->firstOrFail();
        $this->assertFalse($channelSource->active);
        $this->assertNull($channelSource->verified_at);
        $this->assertNull($channelSource->territories);
        $this->assertNull($channelSource->license_type);
        $this->assertDatabaseCount('categories', 8);
        $this->assertDatabaseCount('banners', 1);
        $this->assertSame(30, Movie::where('kind', 'standard')->count());
        $this->assertSame(14, Movie::where('kind', 'cartoon')->count());
        $this->assertSame(14, Movie::where('kind', 'documentary')->count());
        $this->assertSame(15, Series::where('kind', 'standard')->count());
        $this->assertSame(1, Series::where('kind', 'cartoon')->count());
        $this->assertSame(10, Channel::whereHas('category', fn ($q) => $q->where('slug', 'esportes'))->count());
        $this->assertSame(14, Channel::whereDoesntHave('category', fn ($q) => $q->where('slug', 'esportes'))->count());

        $movie = Movie::where('slug', 'big-buck-bunny')->firstOrFail();
        $this->assertTrue($movie->playableSources()->exists());

        $this->get('/')->assertOk()->assertSee('Big Buck Bunny')->assertSee('Curtas Blender')->assertSee('/images/demo/big-buck-bunny-poster.jpg')->assertDontSee('placehold.co');
        $this->get('/filmes/big-buck-bunny')->assertOk()->assertSee('Assistir')->assertSee('/images/demo/big-buck-bunny-poster.jpg');
        foreach (glob(public_path('images/demo/*')) as $image) {
            $this->assertFileExists($image);
        }
        $this->get('/assistir/filme/big-buck-bunny')->assertOk();
        $this->get('/desenhos')->assertOk()->assertSee('Elephants Dream')->assertSee('Spring')->assertSee('Cosmos Laundromat');
        $this->get('/documentarios')->assertOk()->assertSee('The Battle of San Pietro')->assertSee('Duck and Cover')->assertSee('filmes_page=2', false);
        $this->get('/documentarios?filmes_page=2')->assertOk()->assertSee('The Plow That Broke the Plains');
        $this->get('/filmes/the-plow-that-broke-the-plains')->assertOk()->assertSee('Pare Lorentz')->assertSee('Assistir');
        $this->get('/filmes?sort=oldest')->assertOk()->assertSee('Nosferatu')->assertSee('The Golem');
        $this->get('/filmes?sort=oldest&page=3')->assertOk()->assertSee('Night of the Living Dead');
        $this->get('/filmes/nosferatu-1922')->assertOk()->assertSee('F. W. Murnau')->assertSee('Assistir');
        $this->get('/filmes/the-general-1926')->assertOk()->assertSee('Buster Keaton')->assertSee('Assistir');
        $this->get('/filmes/the-cabinet-of-dr-caligari')->assertOk()->assertSee('Robert Wiene')->assertSee('Assistir');
        $this->get('/assistir/filme/night-of-the-living-dead')->assertOk();
        $this->get('/')->assertOk()->assertSee('Documentários')->assertSee('Clássicos');
        $this->get('/series/curtas-blender')->assertOk()->assertSee('Curtas Blender')->assertSee('Spring');
        $this->get('/series/caminandes')->assertOk()->assertSee('Caminandes')->assertSee('Llama Drama');
        $this->get('/series/classicos-do-cinema-mudo')->assertOk()->assertSee('Sherlock Jr.');
        $this->get('/filmes?sort=oldest')->assertOk()->assertSee('The Kid')->assertSee('The Lost World');
        $this->get('/filmes/the-kid-1921')->assertOk()->assertSee('Charlie Chaplin')->assertSee('Assistir');
        $this->get('/assistir/filme/the-kid-1921')->assertOk();
        $this->get('/filmes/safety-last-1923')->assertOk()->assertSee('Harold Lloyd')->assertSee('Assistir');
        $this->get('/filmes/his-girl-friday-1940')->assertOk()->assertSee('Cary Grant')->assertSee('Assistir');
        $this->get('/filmes/the-lost-world-1925')->assertOk()->assertSee('Wallace Beery')->assertSee('Assistir');
        $this->get('/filmes/plan-9-from-outer-space')->assertOk()->assertSee('Ed Wood')->assertSee('Assistir');
        $this->get('/filmes/carnival-of-souls-1962')->assertOk()->assertSee('Herk Harvey')->assertSee('Assistir');
        $this->get('/assistir/filme/carnival-of-souls-1962')->assertOk();
        $this->get('/series/comedias-do-cinema-mudo')->assertOk()->assertSee('Comédias do Cinema Mudo')->assertSee('The Kid')->assertSee('Safety Last!')->assertSee('Steamboat Bill, Jr.');
        $this->get('/series/suspense-e-terror-classico')->assertOk()->assertSee('The Golem')->assertSee('The Hunchback of Notre Dame')->assertSee('Carnival of Souls');
        $this->get('/series/ficcao-cientifica-classica')->assertOk()->assertSee('The Lost World')->assertSee('Plan 9 from Outer Space');
        $this->get('/tv-ao-vivo')->assertOk()->assertSee('Nenhum canal ativo cadastrado');
        $this->get('/tv-ao-vivo/canal-demo')->assertNotFound();
        $this->get('/assistir/canal/canal-demo')->assertNotFound();
        $this->get('/esportes')->assertOk()->assertSee('Nenhum canal de esportes ativo');
        $this->getJson('/api/v1/channels')->assertOk()->assertJsonCount(0, 'data');
        $this->get('/filmes/the-great-train-robbery-1903')->assertOk()->assertSee('The Great Train Robbery')->assertSee('Assistir');
        $this->get('/filmes/steamboat-willie-1928')->assertOk()->assertSee('Steamboat Willie')->assertSee('Assistir');
        $this->get('/filmes/30-minutes-to-mars')->assertOk()->assertSee('30 Minutes to Mars')->assertSee('Assistir');
        $this->get('/series/aventuras-de-outros-tempos')->assertOk()->assertSee('Aventuras de Outros Tempos');
        $this->get('/filmes?genre='.\App\Models\Genre::where('slug', 'terror')->value('id'))->assertOk()->assertSee('House on Haunted Hill');
    }

    public function test_home_separates_content_kinds_and_sports_channels(): void
    {
        $standard = Movie::create(['title' => 'Filme Padrão', 'slug' => 'filme-padrao', 'kind' => 'standard', 'rating' => 9]);
        $cartoon = Movie::create(['title' => 'Desenho Home', 'slug' => 'desenho-home', 'kind' => 'cartoon', 'rating' => 9]);
        $documentary = Movie::create(['title' => 'Doc Home', 'slug' => 'doc-home', 'kind' => 'documentary', 'rating' => 9]);
        $standardSeries = Series::create(['title' => 'Série Padrão', 'slug' => 'serie-padrao-home', 'kind' => 'standard', 'rating' => 9]);
        $cartoonSeries = Series::create(['title' => 'Série Animada', 'slug' => 'serie-animada-home', 'kind' => 'cartoon', 'rating' => 9]);
        $tv = ChannelCategory::create(['name' => 'Notícias', 'slug' => 'noticias']);
        $sports = ChannelCategory::create(['name' => 'Esportes', 'slug' => 'esportes']);
        $news = Channel::create(['channel_category_id' => $tv->id, 'name' => 'Canal Notícia', 'slug' => 'canal-noticia', 'active' => true]);
        $sport = Channel::create(['channel_category_id' => $sports->id, 'name' => 'Canal Esporte', 'slug' => 'canal-esporte', 'active' => true]);

        $this->get('/')->assertOk()
            ->assertSee('Esportes ao vivo')
            ->assertSee($standard->title)->assertSee($cartoon->title)->assertSee($documentary->title)
            ->assertSee($standardSeries->title)->assertSee($cartoonSeries->title)
            ->assertViewHas('sections', function ($sections) use ($standard, $cartoon, $documentary, $standardSeries, $cartoonSeries) {
                return $sections['Populares']->pluck('id')->contains($standard->id)
                    && ! $sections['Populares']->pluck('id')->contains($cartoon->id)
                    && ! $sections['Populares']->pluck('id')->contains($documentary->id)
                    && $sections['Desenhos']->pluck('id')->contains($cartoon->id)
                    && ! $sections['Desenhos']->pluck('id')->contains($standard->id)
                    && $sections['Documentários']->pluck('id')->contains($documentary->id)
                    && $sections['Séries populares']->pluck('id')->contains($standardSeries->id)
                    && ! $sections['Séries populares']->pluck('id')->contains($cartoonSeries->id)
                    && $sections['Séries de animação']->pluck('id')->contains($cartoonSeries->id)
                    && ! $sections['Séries de animação']->pluck('id')->contains($standardSeries->id);
            })
            ->assertViewHas('channels', fn ($channels) => $channels->pluck('id')->contains($news->id) && ! $channels->pluck('id')->contains($sport->id))
            ->assertViewHas('sportsChannels', fn ($channels) => $channels->pluck('id')->contains($sport->id) && ! $channels->pluck('id')->contains($news->id));
    }

    public function test_catalog_pagination_is_localized_and_responsive(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            Movie::create([
                'title' => 'Filme '.$i, 'slug' => 'filme-'.$i, 'kind' => 'standard',
                'released_on' => sprintf('2020-01-%02d', $i), 'rating' => 5,
            ]);
        }

        $this->get('/filmes')->assertOk()
            ->assertSee('Exibindo')->assertSee('Anterior')->assertSee('Próxima')
            ->assertSee('page=2', false)->assertDontSee('Showing');
        $this->get('/filmes?page=2')->assertOk()->assertSee('<strong>2</strong> de <strong>2</strong>', false);

        $css = file_get_contents(public_path('css/tvex.css'));
        $this->assertStringContainsString('.tv-card{width:100%', $css);
        $this->assertStringContainsString('.tv-track .tv-card', $css);
        $this->assertStringContainsString('.tv-pagination .tv-page-number{display:none}', $css);
    }

    public function test_kind_page_paginates_movies_and_series_independently(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            Movie::create(['title' => 'Desenho '.$i, 'slug' => 'desenho-'.$i, 'kind' => 'cartoon', 'rating' => 5]);
            Series::create(['title' => 'Série Desenho '.$i, 'slug' => 'serie-desenho-'.$i, 'kind' => 'cartoon']);
        }

        $this->get('/desenhos?filmes_page=2')->assertOk()
            ->assertViewHas('movies', fn ($movies) => $movies->currentPage() === 2 && $movies->count() === 1)
            ->assertViewHas('series', fn ($series) => $series->currentPage() === 1 && $series->count() === 12)
            ->assertSee('series_page=2', false);

        $this->get('/desenhos?series_page=2')->assertOk()
            ->assertViewHas('movies', fn ($movies) => $movies->currentPage() === 1 && $movies->count() === 12)
            ->assertViewHas('series', fn ($series) => $series->currentPage() === 2 && $series->count() === 1)
            ->assertSee('filmes_page=2', false);

        $this->get('/desenhos?filmes_page=2&series_page=2')->assertOk()
            ->assertViewHas('movies', fn ($movies) => $movies->currentPage() === 2 && $movies->count() === 1)
            ->assertViewHas('series', fn ($series) => $series->currentPage() === 2 && $series->count() === 1);
    }

    public function test_search_results_paginate_by_group(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            Movie::create(['title' => 'Busca Filme '.$i, 'slug' => 'busca-filme-'.$i, 'kind' => 'standard', 'rating' => 5]);
            Series::create(['title' => 'Busca Série '.$i, 'slug' => 'busca-serie-'.$i, 'kind' => 'standard', 'rating' => 5]);
        }

        $this->get('/pesquisa?q=Busca')->assertOk()
            ->assertSee('Exibindo')->assertSee('filmes_page=2', false)->assertSee('series_page=2', false)
            ->assertViewHas('groups', fn ($groups) => $groups[0]['items']->count() === 12 && $groups[3]['items']->count() === 12);
        $this->get('/pesquisa?q=Busca&filmes_page=2')->assertOk()
            ->assertViewHas('groups', fn ($groups) => $groups[0]['items']->currentPage() === 2 && $groups[0]['items']->count() === 1 && $groups[3]['items']->currentPage() === 1);
        $this->get('/pesquisa?q=Busca&series_page=2')->assertOk()
            ->assertViewHas('groups', fn ($groups) => $groups[0]['items']->currentPage() === 1 && $groups[3]['items']->currentPage() === 2 && $groups[3]['items']->count() === 1);
    }

    public function test_sports_channels_paginate(): void
    {
        $category = ChannelCategory::create(['name' => 'Esportes', 'slug' => 'esportes']);
        for ($i = 1; $i <= 13; $i++) {
            Channel::create(['channel_category_id' => $category->id, 'name' => 'Esporte '.$i, 'slug' => 'esporte-'.$i, 'active' => true]);
        }

        $this->get('/esportes')->assertOk()
            ->assertSee('Exibindo')->assertSee('page=2', false)
            ->assertViewHas('channels', fn ($channels) => $channels->currentPage() === 1 && $channels->count() === 12);
        $this->get('/esportes?page=2')->assertOk()
            ->assertViewHas('channels', fn ($channels) => $channels->currentPage() === 2 && $channels->count() === 1);
    }

    public function test_series_detail_lists_seasons_and_episodes(): void
    {
        $series = Series::create(['title' => 'Série Teste', 'slug' => 'serie-teste', 'kind' => 'standard']);
        $season = Season::create(['series_id' => $series->id, 'number' => 1, 'title' => 'Temporada 1']);
        Episode::create(['season_id' => $season->id, 'number' => 1, 'title' => 'Piloto', 'overview' => 'Começo']);
        Series::create(['title' => 'Série Desenho', 'slug' => 'serie-desenho', 'kind' => 'cartoon']);
        $this->get('/series/serie-teste')->assertOk()->assertSee('Piloto')->assertSee('Temporada 1');
        $this->get('/series')->assertOk()->assertSee('Série Teste')->assertDontSee('Série Desenho');
        $this->get('/desenhos')->assertOk()->assertSee('Série Desenho');
    }

    public function test_channels_and_search(): void
    {
        $category = ChannelCategory::create(['name' => 'Notícias', 'slug' => 'noticias']);
        $channel = Channel::create(['channel_category_id' => $category->id, 'name' => 'Canal Teste', 'slug' => 'canal-teste', 'active' => true]);
        $this->get('/tv-ao-vivo')->assertOk()->assertSee('Canal Teste')->assertSee('images/tvex-logo.png');
        $this->get('/tv-ao-vivo?category=noticias')->assertOk()->assertSee('Canal Teste');
        $this->get('/tv-ao-vivo?category=inexistente')->assertOk()->assertDontSee('Canal Teste');
        $inactive = \App\Models\Channel::create(['channel_category_id' => $category->id, 'name' => 'Canal Inativo', 'slug' => 'canal-inativo', 'active' => false]);
        $this->get('/tv-ao-vivo/'.$inactive->slug)->assertNotFound();
        $this->get('/tv-ao-vivo/canal-teste')->assertOk()->assertSee('Sem fonte autorizada');
        $this->get('/pesquisa?q=Canal')->assertOk()->assertSee('Canal Teste');
        $this->get('/pesquisa?q=x')->assertOk()->assertSee('pelo menos 2 caracteres');
        $withCast = Movie::create(['title' => 'Com Elenco', 'slug' => 'com-elenco', 'kind' => 'standard', 'credits' => ['director' => 'Diretor Teste', 'cast' => ['Atriz Teste']]]);
        $this->get('/pesquisa?q=Atriz')->assertOk()->assertSee('Atores e diretores')->assertSee('Atriz Teste');
        $this->get('/pesquisa?q=Diretor')->assertOk()->assertSee('Diretor Teste');
        $this->get('/pesquisa?q=Com+Elenco')->assertOk()->assertSee('Com Elenco');
        Banner::create(['title' => 'Destaque', 'description' => 'Desc', 'active' => true]);
        $this->get('/')->assertOk()->assertSee('Destaque');
    }
}

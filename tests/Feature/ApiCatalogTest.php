<?php
namespace Tests\Feature;

use App\Models\{Banner, Category, Channel, ChannelCategory, Episode, Genre, MediaSource, Movie, Season, Series};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function source($playable, array $overrides = []): MediaSource
    {
        return $playable->sources()->create(array_merge([
            'url' => 'https://example.com/video.m3u8', 'format' => 'hls', 'license' => 'CC BY',
            'rights_holder' => 'TVEX', 'license_type' => 'creative_commons', 'rights_url' => 'https://example.com/licenca',
            'territories' => 'mundo', 'active' => true, 'verified_at' => now(), 'priority' => 0,
        ], $overrides));
    }

    private function playableMovie(string $title, string $slug, array $attributes = []): Movie
    {
        $movie = Movie::create(array_merge(['title' => $title, 'slug' => $slug, 'kind' => 'standard'], $attributes));
        $this->source($movie);

        return $movie;
    }

    private function playableSeries(string $title, string $slug, array $seriesAttributes = [], array $episodeAttributes = []): array
    {
        $series = Series::create(array_merge(['title' => $title, 'slug' => $slug, 'kind' => 'standard'], $seriesAttributes));
        $season = Season::create(['series_id' => $series->id, 'number' => 1, 'title' => 'Temporada 1']);
        $episode = Episode::create(array_merge(['season_id' => $season->id, 'number' => 1, 'title' => 'Piloto'], $episodeAttributes));
        $this->source($episode, ['format' => 'mp4', 'url' => 'https://example.com/ep1.mp4']);

        return [$series, $season, $episode];
    }

    public function test_catalog_hides_content_without_authorized_sources(): void
    {
        $category = Category::create(['name' => 'Ação', 'slug' => 'acao']);
        $genre = Genre::create(['name' => 'Drama', 'slug' => 'drama']);
        $movie = $this->playableMovie('Filme Visível', 'filme-visivel', ['genre' => null, 'category_id' => $category->id, 'rating' => 8.5]);
        $movie->genres()->attach($genre->id);
        Movie::create(['title' => 'Filme Oculto', 'slug' => 'filme-oculto', 'kind' => 'standard']);
        $unverified = Movie::create(['title' => 'Filme Sem Verificação', 'slug' => 'filme-sem-verificacao', 'kind' => 'standard']);
        $this->source($unverified, ['verified_at' => null]);

        $this->getJson('/api/v1/movies')->assertOk()
            ->assertJsonPath('data.0.id', $movie->id)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/v1/movies/'.$movie->id)->assertOk()
            ->assertJsonPath('data.title', 'Filme Visível')
            ->assertJsonPath('data.playable', true)
            ->assertJsonPath('data.genres.0.name', 'Drama');
        $this->getJson('/api/v1/movies/filme-visivel')->assertOk()->assertJsonPath('data.id', $movie->id);
        $this->getJson('/api/v1/movies/filme-oculto')->assertStatus(404)
            ->assertJsonPath('error.code', 'not_found');
        $this->getJson('/api/v1/movies/'.$unverified->id)->assertStatus(404);
    }

    public function test_home_rows_banners_and_playback_are_public_and_filtered(): void
    {
        $movie = $this->playableMovie('Destaque', 'destaque', ['rating' => 9.0, 'backdrop_url' => 'https://example.com/b.jpg']);
        Movie::create(['title' => 'Sem Fonte', 'slug' => 'sem-fonte-home-api', 'kind' => 'standard']);
        Banner::create(['title' => 'Banner Visível', 'active' => true, 'bannerable_type' => 'movie', 'bannerable_id' => $movie->id]);
        $hidden = Movie::create(['title' => 'Banner Oculto', 'slug' => 'banner-oculto', 'kind' => 'standard']);
        Banner::create(['title' => 'Banner Oculto', 'active' => true, 'bannerable_type' => 'movie', 'bannerable_id' => $hidden->id]);

        $home = $this->getJson('/api/v1/home')->assertOk()
            ->assertJsonPath('data.banners.0.id', 1)
            ->assertJsonPath('data.banners.0.item.title', 'Destaque')
            ->assertJsonMissingPath('data.rows.0.items.0.license');
        $this->assertCount(1, $home->json('data.banners'));
        $this->assertContains('Destaque', collect($home->json('data.rows'))->flatMap(fn ($row) => collect($row['items'])->pluck('title'))->all());
        $this->assertNotContains('Sem Fonte', collect($home->json('data.rows'))->flatMap(fn ($row) => collect($row['items'])->pluck('title'))->all());
    }

    public function test_series_seasons_episodes_and_episode_detail_only_include_playable(): void
    {
        [$series, $season, $episode] = $this->playableSeries('Série API', 'serie-api', ['rating' => 7.5]);
        $unplayable = Episode::create(['season_id' => $season->id, 'number' => 2, 'title' => 'Sem Fonte']);
        $seriesWithoutSource = Series::create(['title' => 'Série Vazia', 'slug' => 'serie-vazia', 'kind' => 'standard']);
        $emptySeason = Season::create(['series_id' => $seriesWithoutSource->id, 'number' => 1]);
        Episode::create(['season_id' => $emptySeason->id, 'number' => 1, 'title' => 'Nada']);

        $this->getJson('/api/v1/series')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $series->id);
        $this->getJson('/api/v1/series/'.$series->id)->assertOk()
            ->assertJsonPath('data.title', 'Série API')
            ->assertJsonPath('data.seasons.0.number', 1)
            ->assertJsonCount(1, 'data.seasons.0.episodes')
            ->assertJsonPath('data.seasons.0.episodes.0.id', $episode->id);
        $this->assertNotContains($unplayable->id, collect($this->getJson('/api/v1/series/'.$series->id)->json('data.seasons.0.episodes'))->pluck('id')->all());
        $this->getJson('/api/v1/series/serie-vazia')->assertStatus(404);

        $this->getJson('/api/v1/series/'.$series->id.'/seasons')->assertOk()
            ->assertJsonPath('data.0.id', $season->id);
        $this->getJson('/api/v1/series/'.$series->id.'/seasons/'.$season->id)->assertOk()
            ->assertJsonPath('data.episodes.0.id', $episode->id);
        $this->getJson('/api/v1/episodes/'.$episode->id)->assertOk()
            ->assertJsonPath('data.id', $episode->id)
            ->assertJsonPath('data.series.title', 'Série API');
        $this->getJson('/api/v1/episodes/'.$unplayable->id)->assertStatus(404);
    }

    public function test_playback_returns_authorized_source_alternatives_subtitles_without_internal_fields(): void
    {
        $movie = Movie::create(['title' => 'Filme Player', 'slug' => 'filme-player', 'kind' => 'standard']);
        $this->source($movie, [
            'url' => 'https://example.com/secundaria.m3u8', 'priority' => 1,
            'license' => 'Licença Interna', 'rights_holder' => 'Dono Interno',
            'rights_url' => 'https://example.com/contrato', 'subtitles' => [['lang' => 'pt', 'label' => 'Português', 'url' => 'https://example.com/pt.vtt']],
        ]);
        $this->source($movie, ['url' => 'https://example.com/primaria.m3u8', 'priority' => 10]);
        $inactive = $movie->sources()->create([
            'url' => 'https://example.com/inativa.m3u8', 'format' => 'hls', 'license' => 'CC BY', 'rights_holder' => 'TVEX',
            'license_type' => 'creative_commons', 'rights_url' => 'https://example.com/licenca', 'territories' => 'mundo',
            'active' => false, 'verified_at' => now(),
        ]);

        $response = $this->getJson('/api/v1/playback/movie/'.$movie->id)->assertOk()
            ->assertJsonPath('data.url', 'https://example.com/primaria.m3u8')
            ->assertJsonPath('data.format', 'hls')
            ->assertJsonPath('data.mime', 'application/x-mpegURL')
            ->assertJsonPath('data.is_live', false);
        $data = $response->json('data');
        foreach (['license', 'rights_holder', 'rights_url', 'license_type', 'territories', 'verified_by', 'last_test_error', 'consecutive_failures', 'auto_disabled'] as $internal) {
            $this->assertArrayNotHasKey($internal, $data);
        }
        $this->assertCount(1, $data['alternatives']);
        $this->assertSame('https://example.com/secundaria.m3u8', $data['alternatives'][0]['url']);
        $this->assertSame('Português', $data['alternatives'][0]['subtitles'][0]['label']);
        $this->assertStringNotContainsString('inativa.m3u8', json_encode($data));

        $noSource = Movie::create(['title' => 'Sem Fonte', 'slug' => 'sem-fonte-player', 'kind' => 'standard']);
        $this->getJson('/api/v1/playback/movie/'.$noSource->id)->assertStatus(404)
            ->assertJsonPath('error.code', 'not_found');
    }

    public function test_episode_and_channel_playback_and_episode_navigation(): void
    {
        [$series, $season, $episode1] = $this->playableSeries('Série Play', 'serie-play');
        $episode2 = Episode::create(['season_id' => $season->id, 'number' => 2, 'title' => 'Ep 2']);
        $this->source($episode2, ['format' => 'mp4', 'url' => 'https://example.com/ep2.mp4']);
        Episode::create(['season_id' => $season->id, 'number' => 3, 'title' => 'Sem fonte']);

        $this->getJson('/api/v1/playback/episode/'.$episode1->id)->assertOk()
            ->assertJsonPath('data.series.id', $series->id)
            ->assertJsonPath('data.next_episode_id', $episode2->id)
            ->assertJsonPath('data.previous_episode_id', null);
        $this->getJson('/api/v1/playback/episode/'.$episode2->id)->assertOk()
            ->assertJsonPath('data.previous_episode_id', $episode1->id)
            ->assertJsonPath('data.next_episode_id', null);

        $category = ChannelCategory::create(['name' => 'Notícias', 'slug' => 'noticias']);
        $channel = Channel::create(['channel_category_id' => $category->id, 'name' => 'Canal API', 'slug' => 'canal-api', 'active' => true]);
        $this->source($channel);
        $inactive = Channel::create(['channel_category_id' => $category->id, 'name' => 'Canal Inativo', 'slug' => 'canal-inativo', 'active' => false]);
        $this->source($inactive);

        $this->getJson('/api/v1/channels')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $channel->id);
        $this->getJson('/api/v1/channels/'.$channel->id)->assertOk()
            ->assertJsonPath('data.is_live', true)
            ->assertJsonPath('data.category.slug', 'noticias');
        $this->getJson('/api/v1/channels/'.$inactive->id)->assertStatus(404);
        $this->getJson('/api/v1/playback/channel/'.$channel->id)->assertOk()
            ->assertJsonPath('data.is_live', true)
            ->assertJsonPath('data.url', 'https://example.com/video.m3u8');
        $this->getJson('/api/v1/playback/channel/'.$inactive->id)->assertStatus(404);
    }

    public function test_search_and_taxonomy_endpoints(): void
    {
        $movie = $this->playableMovie('Busca Estelar', 'busca-estelar');
        $genre = Genre::create(['name' => 'Aventura', 'slug' => 'aventura']);
        $movie->genres()->attach($genre->id);
        $category = Category::create(['name' => 'Filmes', 'slug' => 'filmes']);
        $channelCategory = ChannelCategory::create(['name' => 'Esportes', 'slug' => 'esportes']);
        $channel = Channel::create(['channel_category_id' => $channelCategory->id, 'name' => 'Canal Busca', 'slug' => 'canal-busca', 'active' => true]);
        $this->source($channel);

        $this->getJson('/api/v1/search?q=Busca')->assertOk()
            ->assertJsonPath('data.movies.0.id', $movie->id)
            ->assertJsonPath('data.channels.0.id', $channel->id);
        $this->getJson('/api/v1/search?q=B')->assertOk()
            ->assertJsonPath('data.movies', [])
            ->assertJsonPath('data.channels', []);
        $this->getJson('/api/v1/genres')->assertOk()->assertJsonPath('data.0.slug', 'aventura');
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonPath('data.0.slug', 'filmes');
        $this->getJson('/api/v1/channel-categories')->assertOk()
            ->assertJsonPath('data.0.slug', 'esportes')
            ->assertJsonPath('data.0.channels_count', 1);
    }
}

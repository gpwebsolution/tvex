<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Channel;
use App\Models\ChannelCategory;
use App\Models\Episode;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Season;
use App\Models\Series;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::whereHas('role', fn ($q) => $q->where('name', 'admin'))->value('id');

        $animation = Category::firstOrCreate(['slug' => 'animacao'], ['name' => 'Animação']);
        $fiction = Category::firstOrCreate(['slug' => 'ficcao'], ['name' => 'Ficção']);
        $documentary = Category::firstOrCreate(['slug' => 'documentario'], ['name' => 'Documentário']);
        $classics = Category::firstOrCreate(['slug' => 'classicos'], ['name' => 'Clássicos']);
        $adventure = Category::firstOrCreate(['slug' => 'aventura'], ['name' => 'Aventura']);
        $suspense = Category::firstOrCreate(['slug' => 'suspense'], ['name' => 'Suspense']);
        $comedy = Category::firstOrCreate(['slug' => 'comedia'], ['name' => 'Comédia']);
        $horror = Category::firstOrCreate(['slug' => 'terror'], ['name' => 'Terror']);
        $genres = collect(['Animação', 'Aventura', 'Fantasia', 'Ficção Científica', 'Documentário', 'História', 'Terror', 'Suspense', 'Comédia', 'Ação', 'Romance', 'Drama'])
            ->mapWithKeys(fn (string $name) => [$name => Genre::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])]);

        $movies = [
            [
                'slug' => 'big-buck-bunny', 'title' => 'Big Buck Bunny', 'kind' => 'standard',
                'category_id' => $animation->id, 'released_on' => '2008-05-20', 'runtime' => 10, 'rating' => 8.4,
                'age_rating' => 'L', 'overview' => 'Um coelho gigante e gentil decide dar o troco em três roedores travessos. Curta de animação da Blender Foundation em Creative Commons.',
                'credits' => ['director' => 'Sacha Goedegebure', 'cast' => ['Blender Foundation']],
                'poster_url' => '/images/demo/big-buck-bunny-poster.jpg',
                'backdrop_url' => '/images/demo/big-buck-bunny-backdrop.jpg',
                'genres' => ['Animação', 'Aventura'],
                'source' => [
                    'url' => 'https://archive.org/download/BigBuckBunny_124/Content/big_buck_bunny_720p_surround.mp4',
                    'format' => 'mp4', 'license' => 'CC BY 3.0', 'rights_holder' => 'Blender Foundation',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/licenses/by/3.0/',
                ],
            ],
            [
                'slug' => 'sintel', 'title' => 'Sintel', 'kind' => 'standard',
                'category_id' => $animation->id, 'released_on' => '2010-09-27', 'runtime' => 15, 'rating' => 8.1,
                'age_rating' => '12', 'overview' => 'Uma jovem guerreira atravessa um mundo hostil em busca de seu dragão. Curta da Blender Foundation em Creative Commons.',
                'credits' => ['director' => 'Colin Levy', 'cast' => ['Blender Foundation']],
                'poster_url' => '/images/demo/sintel-poster.jpg',
                'backdrop_url' => '/images/demo/sintel-backdrop.jpg',
                'genres' => ['Animação', 'Fantasia'],
                'source' => [
                    'url' => 'https://archive.org/download/Sintel/sintel-2048-surround.mp4',
                    'format' => 'mp4', 'license' => 'CC BY 3.0', 'rights_holder' => 'Blender Foundation',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/licenses/by/3.0/',
                ],
            ],
            [
                'slug' => 'tears-of-steel', 'title' => 'Tears of Steel', 'kind' => 'standard',
                'category_id' => $fiction->id, 'released_on' => '2012-09-26', 'runtime' => 12, 'rating' => 7.2,
                'age_rating' => '12', 'overview' => 'Curta de ficção científica da Blender Foundation sobre um grupo de guerreiros e cientistas em Amsterdã.',
                'credits' => ['director' => 'Ian Hubert', 'cast' => ['Blender Foundation']],
                'poster_url' => '/images/demo/tears-of-steel-poster.jpg',
                'backdrop_url' => '/images/demo/tears-of-steel-backdrop.jpg',
                'genres' => ['Ficção Científica', 'Aventura'],
                'source' => [
                    'url' => 'https://demo.unified-streaming.com/k8s/features/stable/video/tears-of-steel/tears-of-steel.ism/.m3u8',
                    'format' => 'hls', 'license' => 'CC BY 3.0', 'rights_holder' => 'Blender Foundation',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/licenses/by/3.0/',
                ],
            ],
            [
                'slug' => 'elephants-dream', 'title' => 'Elephants Dream', 'kind' => 'cartoon',
                'category_id' => $animation->id, 'released_on' => '2006-03-24', 'runtime' => 11, 'rating' => 7.4,
                'age_rating' => 'L', 'overview' => 'Dois personagens exploram uma máquina estranha e cheia de armadilhas. Primeiro curta aberto da Blender Foundation.',
                'credits' => ['director' => 'Bassam Kurdali', 'cast' => ['Blender Foundation']],
                'poster_url' => '/images/demo/elephants-dream-poster.jpg',
                'backdrop_url' => '/images/demo/elephants-dream-backdrop.jpg',
                'genres' => ['Animação', 'Fantasia'],
                'source' => [
                    'url' => 'https://archive.org/download/ElephantsDream/ed_1024_512kb.mp4',
                    'format' => 'mp4', 'license' => 'CC BY 2.5', 'rights_holder' => 'Blender Foundation',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/licenses/by/2.5/',
                ],
            ],
            [
                'slug' => 'the-plow-that-broke-the-plains', 'title' => 'The Plow That Broke the Plains', 'kind' => 'documentary',
                'category_id' => $documentary->id, 'released_on' => '1936-05-01', 'runtime' => 25,
                'age_rating' => 'L', 'overview' => 'Documentário clássico do governo dos Estados Unidos sobre a ocupação das Grandes Planícies e a crise do Dust Bowl. Obra em domínio público.',
                'credits' => ['director' => 'Pare Lorentz', 'cast' => ['U.S. Government']],
                'poster_url' => '/images/demo/plow-that-broke-the-plains-poster.jpg',
                'backdrop_url' => '/images/demo/plow-that-broke-the-plains-backdrop.jpg',
                'genres' => ['Documentário', 'História'],
                'source' => [
                    'url' => 'https://archive.org/download/gov.archives.arc.13595/gov.archives.arc.13595_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'U.S. Government / National Archives',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/gov.archives.arc.13595',
                ],
            ],
            [
                'slug' => 'nosferatu-1922', 'title' => 'Nosferatu', 'original_title' => 'Nosferatu, eine Symphonie des Grauens',
                'kind' => 'standard', 'category_id' => $fiction->id, 'released_on' => '1922-03-04', 'runtime' => 94,
                'age_rating' => '14', 'overview' => 'Clássico expressionista do cinema mudo em que o conde Orlok espalha o terror por uma cidade da Alemanha. Obra em domínio público.',
                'credits' => ['director' => 'F. W. Murnau', 'cast' => ['Max Schreck', 'Gustav von Wangenheim']],
                'poster_url' => '/images/demo/nosferatu-poster.jpg',
                'backdrop_url' => '/images/demo/nosferatu-backdrop.jpg',
                'genres' => ['Terror', 'Fantasia'],
                'source' => [
                    'url' => 'https://archive.org/download/nosferatu.-1922/Nosferatu.1922.ia.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/nosferatu.-1922',
                ],
            ],
            [
                'slug' => 'night-of-the-living-dead', 'title' => 'Night of the Living Dead', 'kind' => 'standard',
                'category_id' => $fiction->id, 'released_on' => '1968-10-01', 'runtime' => 96,
                'age_rating' => '16', 'overview' => 'Clássico do cinema de terror independente de George A. Romero, que definiu os filmes modernos de zumbis. Obra em domínio público.',
                'credits' => ['director' => 'George A. Romero', 'cast' => ['Duane Jones', 'Judith O\'Dea']],
                'poster_url' => '/images/demo/night-of-the-living-dead-poster.jpg',
                'backdrop_url' => '/images/demo/night-of-the-living-dead-backdrop.jpg',
                'genres' => ['Terror', 'Suspense'],
                'source' => [
                    'url' => 'https://archive.org/download/PhantasmagoriaTheater-NightOfTheLivingDead1968321-3/PhantasmagoriaTheater-NightOfTheLivingDead1968321_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/PhantasmagoriaTheater-NightOfTheLivingDead1968321-3',
                ],
            ],
            [
                'slug' => 'the-general-1926', 'title' => 'The General', 'kind' => 'standard',
                'category_id' => $classics->id, 'released_on' => '1926-12-31', 'runtime' => 75, 'rating' => 8.2,
                'age_rating' => 'L', 'overview' => 'Comédia de ação silenciosa estrelada por Buster Keaton, em que um maquinista tenta salvar sua locomotiva e sua noiva durante a Guerra Civil Americana. Obra em domínio público.',
                'credits' => ['director' => 'Buster Keaton e Clyde Bruckman', 'cast' => ['Buster Keaton', 'Marion Mack']],
                'poster_url' => '/images/demo/the-general-poster.jpg',
                'backdrop_url' => '/images/demo/the-general-backdrop.jpg',
                'genres' => ['Comédia', 'Ação', 'Aventura'],
                'source' => [
                    'url' => 'https://archive.org/download/TheGeneral1926/The_General_1926_720p_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/TheGeneral1926',
                ],
            ],
            [
                'slug' => 'sherlock-jr', 'title' => 'Sherlock Jr.', 'kind' => 'standard',
                'category_id' => $classics->id, 'released_on' => '1924-04-21', 'runtime' => 45, 'rating' => 8.2,
                'age_rating' => 'L', 'overview' => 'Buster Keaton interpreta um projecionista de cinema que sonha em entrar na tela para viver as aventuras de um detetive. Clássico da comédia silenciosa em domínio público.',
                'credits' => ['director' => 'Buster Keaton', 'cast' => ['Buster Keaton', 'Kathryn McGuire']],
                'poster_url' => '/images/demo/sherlock-jr-poster.jpg',
                'backdrop_url' => '/images/demo/sherlock-jr-backdrop.jpg',
                'genres' => ['Comédia', 'Ação'],
                'source' => [
                    'url' => 'https://archive.org/download/sherlockjr1924_201909/Sherlock%20Jr.%20-%20Buster%20Keaton%20%281924%29%20HD%20%5B720p%5D.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/sherlockjr1924_201909',
                ],
            ],
            [
                'slug' => 'a-trip-to-the-moon', 'title' => 'A Trip to the Moon', 'original_title' => 'Le Voyage dans la Lune',
                'kind' => 'standard', 'category_id' => $classics->id, 'released_on' => '1902-09-01', 'runtime' => 13, 'rating' => 8.1,
                'age_rating' => 'L', 'overview' => 'Os primeiros exploradores espaciais viajam até a Lua e encontram os misteriosos selenitas. Obra pioneira de Georges Méliès em domínio público.',
                'credits' => ['director' => 'Georges Méliès', 'cast' => ['Georges Méliès', 'Bleuette Bernon']],
                'poster_url' => '/images/demo/a-trip-to-the-moon-poster.jpg',
                'backdrop_url' => '/images/demo/a-trip-to-the-moon-backdrop.jpg',
                'genres' => ['Ficção Científica', 'Aventura', 'Fantasia'],
                'source' => [
                    'url' => 'https://archive.org/download/a-trip-to-the-moon-1902_202507/A%20Trip%20To%20The%20Moon%20%281902%29.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/a-trip-to-the-moon-1902_202507',
                ],
            ],
            [
                'slug' => 'the-cabinet-of-dr-caligari', 'title' => 'The Cabinet of Dr. Caligari', 'original_title' => 'Das Cabinet des Dr. Caligari',
                'kind' => 'standard', 'category_id' => $classics->id, 'released_on' => '1920-02-26', 'runtime' => 76, 'rating' => 8.0,
                'age_rating' => '14', 'overview' => 'Marco do expressionismo alemão, o filme acompanha um médico sinistro e seu sonâmbulo capaz de cometer crimes. Obra em domínio público.',
                'credits' => ['director' => 'Robert Wiene', 'cast' => ['Werner Krauss', 'Conrad Veidt', 'Lil Dagover']],
                'poster_url' => '/images/demo/the-cabinet-of-dr-caligari-poster.jpg',
                'backdrop_url' => '/images/demo/the-cabinet-of-dr-caligari-backdrop.jpg',
                'genres' => ['Terror', 'Suspense', 'Drama'],
                'source' => [
                    'url' => 'https://archive.org/download/the-cabinet-of-dr.-caligari/The%20Cabinet%20of%20Dr.%20Caligari.ia.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/the-cabinet-of-dr.-caligari',
                ],
            ],
            [
                'slug' => 'the-phantom-of-the-opera', 'title' => 'The Phantom of the Opera', 'original_title' => 'Le Fantôme de l\'Opéra',
                'kind' => 'standard', 'category_id' => $classics->id, 'released_on' => '1925-09-06', 'runtime' => 93, 'rating' => 7.5,
                'age_rating' => '12', 'overview' => 'Lon Chaney como o Fantasma da Ópera, que assombra o teatro e se apaixona por uma jovem cantora. Clássico do terror silencioso em domínio público.',
                'credits' => ['director' => 'Rupert Julian', 'cast' => ['Lon Chaney', 'Mary Philbin', 'Norman Kerry']],
                'poster_url' => '/images/demo/the-phantom-of-the-opera-poster.jpg',
                'backdrop_url' => '/images/demo/the-phantom-of-the-opera-backdrop.jpg',
                'genres' => ['Terror', 'Romance', 'Drama'],
                'source' => [
                    'url' => 'https://archive.org/download/ThePhantomOfTheOpera1925WithNewSynchronizedScore/ThePhantomOfTheOperaA05.mp4',
                    'format' => 'mp4', 'license' => 'CC0 1.0 Universal', 'rights_holder' => 'Domínio público / Jp Stewart (trilha)',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/publicdomain/zero/1.0/',
                ],
            ],
            [
                'slug' => 'spring', 'title' => 'Spring', 'kind' => 'cartoon',
                'category_id' => $animation->id, 'released_on' => '2019-04-04', 'runtime' => 8, 'rating' => 8.0,
                'age_rating' => 'L', 'overview' => 'Uma jovem pastora e seu cão enfrentam o inverno para despertar a primavera nas montanhas. Curta aberto da Blender Foundation em Creative Commons.',
                'credits' => ['director' => 'Andy Goralczyk', 'cast' => ['Blender Foundation']],
                'poster_url' => '/images/demo/spring-poster.jpg',
                'backdrop_url' => '/images/demo/spring-backdrop.jpg',
                'genres' => ['Animação', 'Fantasia'],
                'source' => [
                    'url' => 'https://archive.org/download/spring_blenderopenmovie/Spring%20-%20Blender%20Open%20Movie%20-%20YouTube.mp4',
                    'format' => 'mp4', 'license' => 'CC BY 4.0', 'rights_holder' => 'Blender Foundation',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/licenses/by/4.0/',
                ],
            ],
            [
                'slug' => 'superman-the-mad-scientist', 'title' => 'Superman: The Mad Scientist', 'kind' => 'cartoon',
                'category_id' => $animation->id, 'released_on' => '1941-09-26', 'runtime' => 10, 'rating' => 7.8,
                'age_rating' => 'L', 'overview' => 'Primeiro curta animado do Superman nos estúdios Fleischer, em que o herói enfrenta um cientista louco disposto a destruir a cidade. Obra em domínio público.',
                'credits' => ['director' => 'Dave Fleischer', 'cast' => ['Bud Collyer (voz)', 'Joan Alexander (voz)']],
                'poster_url' => '/images/demo/superman-the-mad-scientist-poster.jpg',
                'backdrop_url' => '/images/demo/superman-the-mad-scientist-backdrop.jpg',
                'genres' => ['Animação', 'Ação', 'Ficção Científica'],
                'source' => [
                    'url' => 'https://archive.org/download/superman-e01v03/Superman%20-%20E01.V02%20The%20Mad%20Scientist%20-%202880x2160%20-%2060fps.ia.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Fleischer Studios / domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/superman-e01v03',
                ],
            ],
            [
                'slug' => 'cosmos-laundromat', 'title' => 'Cosmos Laundromat: First Cycle', 'kind' => 'cartoon',
                'category_id' => $animation->id, 'released_on' => '2015-08-10', 'runtime' => 12, 'rating' => 7.6,
                'age_rating' => '12', 'overview' => 'Uma ovelha solitária e um vendedor misterioso embarcam em uma jornada surreal sobre escolhas e recomeços. Curta aberto da Blender Foundation.',
                'credits' => ['director' => 'Mathieu Auvray', 'cast' => ['Blender Foundation']],
                'poster_url' => '/images/demo/cosmos-laundromat-poster.jpg',
                'backdrop_url' => '/images/demo/cosmos-laundromat-backdrop.jpg',
                'genres' => ['Animação', 'Ficção Científica', 'Aventura'],
                'source' => [
                    'url' => 'https://archive.org/download/CosmosLaundromatFirstCycle/Cosmos%20Laundromat%20-%20First%20Cycle%20%281080p%29.mp4',
                    'format' => 'mp4', 'license' => 'CC BY 4.0', 'rights_holder' => 'Blender Foundation',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/licenses/by/4.0/',
                ],
            ],
            [
                'slug' => 'duck-and-cover', 'title' => 'Duck and Cover', 'kind' => 'documentary',
                'category_id' => $documentary->id, 'released_on' => '1951-01-01', 'runtime' => 9, 'rating' => 7.0,
                'age_rating' => 'L', 'overview' => 'Curta educativo do governo dos Estados Unidos que ensina crianças a se protegerem em caso de ataque nuclear, com o famoso personagem Bert, a tartaruga. Obra em domínio público.',
                'credits' => ['director' => 'Anthony Rizzo', 'cast' => ['Federal Civil Defense Administration']],
                'poster_url' => '/images/demo/duck-and-cover-poster.jpg',
                'backdrop_url' => '/images/demo/duck-and-cover-backdrop.jpg',
                'genres' => ['Documentário', 'História'],
                'source' => [
                    'url' => 'https://archive.org/download/gov.ntis.ava11109vnb1/ava11109vnb1_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Federal Civil Defense Administration / U.S. Government',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/gov.ntis.ava11109vnb1',
                ],
            ],
            [
                'slug' => 'the-battle-of-san-pietro', 'title' => 'The Battle of San Pietro', 'kind' => 'documentary',
                'category_id' => $documentary->id, 'released_on' => '1945-05-03', 'runtime' => 32, 'rating' => 7.5,
                'age_rating' => '14', 'overview' => 'Documentário de guerra dirigido por John Huston sobre a dura batalha dos Aliados para tomar a vila italiana de San Pietro durante a Segunda Guerra Mundial. Obra em domínio público.',
                'credits' => ['director' => 'John Huston', 'cast' => ['U.S. Army Signal Corps']],
                'poster_url' => '/images/demo/battle-of-san-pietro-poster.jpg',
                'backdrop_url' => '/images/demo/battle-of-san-pietro-backdrop.jpg',
                'genres' => ['Documentário', 'História'],
                'source' => [
                    'url' => 'https://archive.org/download/battle_of_san_pietro/battle_of_san_pietro_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'U.S. War Department / John Huston',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/battle_of_san_pietro',
                ],
            ],
            [
                'slug' => 'a-trip-down-market-street', 'title' => 'A Trip Down Market Street Before the Fire', 'kind' => 'documentary',
                'category_id' => $documentary->id, 'released_on' => '1906-04-14', 'runtime' => 11, 'rating' => 7.2,
                'age_rating' => 'L', 'overview' => 'Registro histórico de uma viagem de bonde pela Market Street, em São Francisco, poucos dias antes do terremoto de 1906. Documento restaurado em Creative Commons.',
                'credits' => ['director' => 'Miles Brothers', 'cast' => ['Miles Brothers']],
                'poster_url' => '/images/demo/trip-down-market-street-poster.jpg',
                'backdrop_url' => '/images/demo/trip-down-market-street-backdrop.jpg',
                'genres' => ['Documentário', 'História'],
                'source' => [
                    'url' => 'https://archive.org/download/sanfran_hd_h264/sanfran_1080p_stabilized.mp4',
                    'format' => 'mp4', 'license' => 'CC0 1.0 Universal', 'rights_holder' => 'Miles Brothers / Library of Congress',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/publicdomain/zero/1.0/',
                ],
            ],
            [
                'slug' => 'the-kid-1921', 'title' => 'The Kid', 'kind' => 'standard',
                'category_id' => $classics->id, 'released_on' => '1921-01-21', 'runtime' => 68, 'rating' => 8.3,
                'age_rating' => 'L', 'overview' => 'Charlie Chaplin, o Vagabundo, adota um menino abandonado e os dois formam uma dupla inseparável pelas ruas da cidade. Clássico da comédia silenciosa em domínio público.',
                'credits' => ['director' => 'Charlie Chaplin', 'cast' => ['Charlie Chaplin', 'Jackie Coogan', 'Edna Purviance']],
                'poster_url' => '/images/demo/the-kid-poster.jpg',
                'backdrop_url' => '/images/demo/the-kid-backdrop.jpg',
                'genres' => ['Comédia', 'Drama'],
                'source' => [
                    'url' => 'https://archive.org/download/the-kid-1921_202609/The%20Kid%201921.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/the-kid-1921_202609',
                ],
            ],
            [
                'slug' => 'the-lost-world-1925', 'title' => 'The Lost World', 'kind' => 'standard',
                'category_id' => $fiction->id, 'released_on' => '1925-02-02', 'runtime' => 93, 'rating' => 7.2,
                'age_rating' => 'L', 'overview' => 'Uma expedição liderada pelo professor Challenger encontra dinossauros vivos em um planalto isolado na América do Sul. Marco da animação stop-motion em domínio público.',
                'credits' => ['director' => 'Harry O. Hoyt', 'cast' => ['Wallace Beery', 'Bessie Love', 'Lewis Stone']],
                'poster_url' => '/images/demo/lost-world-poster.jpg',
                'backdrop_url' => '/images/demo/lost-world-backdrop.jpg',
                'genres' => ['Aventura', 'Fantasia', 'Ficção Científica'],
                'source' => [
                    'url' => 'https://archive.org/download/lost_world/lost_world_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/lost_world',
                ],
            ],
            [
                'slug' => 'the-hunchback-of-notre-dame-1923', 'title' => 'The Hunchback of Notre Dame', 'kind' => 'standard',
                'category_id' => $classics->id, 'released_on' => '1923-09-02', 'runtime' => 133, 'rating' => 7.3,
                'age_rating' => '12', 'overview' => 'Lon Chaney interpreta Quasímodo, o sineiro deformado da catedral de Notre-Dame, em uma Paris medieval marcada pela intolerância. Clássico do terror gótico em domínio público.',
                'credits' => ['director' => 'Wallace Worsley', 'cast' => ['Lon Chaney', 'Patsy Ruth Miller', 'Norman Kerry']],
                'poster_url' => '/images/demo/hunchback-poster.jpg',
                'backdrop_url' => '/images/demo/hunchback-backdrop.jpg',
                'genres' => ['Drama', 'Terror', 'Romance'],
                'source' => [
                    'url' => 'https://archive.org/download/The_Hunchback_of_Notre_Dame/The_Hunchback_of_Notre_Dame_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/The_Hunchback_of_Notre_Dame',
                ],
            ],
            [
                'slug' => 'the-golem-1920', 'title' => 'The Golem', 'original_title' => 'Der Golem, wie er in die Welt kam',
                'kind' => 'standard', 'category_id' => $classics->id, 'released_on' => '1920-10-29', 'runtime' => 91,
                'rating' => 7.2, 'age_rating' => '12', 'overview' => 'Na Praga do século XVI, um rabino cria uma criatura de barro para proteger sua comunidade, mas a força do golem escapa ao controle. Clássico expressionista em domínio público.',
                'credits' => ['director' => 'Paul Wegener e Carl Boese', 'cast' => ['Paul Wegener', 'Albert Steinrück', 'Lyda Salmonova']],
                'poster_url' => '/images/demo/golem-poster.jpg',
                'backdrop_url' => '/images/demo/golem-backdrop.jpg',
                'genres' => ['Fantasia', 'Terror', 'Drama'],
                'source' => [
                    'url' => 'https://archive.org/download/TheGolem_893/TheGolem_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/TheGolem_893',
                ],
            ],
            [
                'slug' => 'safety-last-1923', 'title' => 'Safety Last!', 'kind' => 'standard',
                'category_id' => $classics->id, 'released_on' => '1923-04-01', 'runtime' => 74, 'rating' => 8.0,
                'age_rating' => 'L', 'overview' => 'Um jovem do interior aceita um desafio para escalar o prédio mais alto da cidade e impressionar sua noiva. Comédia de Harold Lloyd com a famosa cena pendurado no relógio. Obra em domínio público.',
                'credits' => ['director' => 'Fred C. Newmeyer e Sam Taylor', 'cast' => ['Harold Lloyd', 'Mildred Davis', 'Bill Strother']],
                'poster_url' => '/images/demo/safety-last-poster.jpg',
                'backdrop_url' => '/images/demo/safety-last-backdrop.jpg',
                'genres' => ['Comédia', 'Ação', 'Romance'],
                'source' => [
                    'url' => 'https://archive.org/download/SafetyLastHaroldLloyd1923.FullMovieexcellentQuality./Safety%20Last%20-%20Harold%20Lloyd%201923.%20Full%20movie%2Cexcellent%20quality..mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/SafetyLastHaroldLloyd1923.FullMovieexcellentQuality.',
                ],
            ],
            [
                'slug' => 'steamboat-bill-jr-1928', 'title' => 'Steamboat Bill, Jr.', 'kind' => 'standard',
                'category_id' => $classics->id, 'released_on' => '1928-05-12', 'runtime' => 70, 'rating' => 7.8,
                'age_rating' => 'L', 'overview' => 'Buster Keaton é um jovem mimado que tenta se aproximar do pai capitão de um barco a vapor em meio a uma rivalidade e a um grande ciclone. Clássico da comédia silenciosa em domínio público.',
                'credits' => ['director' => 'Charles Reisner', 'cast' => ['Buster Keaton', 'Ernest Torrence', 'Marion Byron']],
                'poster_url' => '/images/demo/steamboat-poster.jpg',
                'backdrop_url' => '/images/demo/steamboat-backdrop.jpg',
                'genres' => ['Comédia', 'Ação'],
                'source' => [
                    'url' => 'https://archive.org/download/SteamboatBillJr/Steamboat_Bill.Jr_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/SteamboatBillJr',
                ],
            ],
            [
                'slug' => 'plan-9-from-outer-space', 'title' => 'Plan 9 from Outer Space', 'kind' => 'standard',
                'category_id' => $fiction->id, 'released_on' => '1959-07-22', 'runtime' => 79, 'rating' => 4.0,
                'age_rating' => '12', 'overview' => 'Aliens executam um plano para reanimar os mortos e impedir que a humanidade construa uma arma capaz de destruir o universo. Ficção científica cultuada de Ed Wood em domínio público.',
                'credits' => ['director' => 'Ed Wood', 'cast' => ['Gregory Walcott', 'Mona McKinnon', 'Tor Johnson', 'Vampira']],
                'poster_url' => '/images/demo/plan-9-poster.jpg',
                'backdrop_url' => '/images/demo/plan-9-backdrop.jpg',
                'genres' => ['Ficção Científica', 'Terror'],
                'source' => [
                    'url' => 'https://archive.org/download/plan-9-from-outer-space/plan-9-from-outer-space.mp4',
                    'format' => 'mp4', 'license' => 'CC0 1.0 Universal', 'rights_holder' => 'Domínio público / CC0',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/publicdomain/zero/1.0/',
                ],
            ],
            [
                'slug' => 'carnival-of-souls-1962', 'title' => 'Carnival of Souls', 'kind' => 'standard',
                'category_id' => $classics->id, 'released_on' => '1962-09-26', 'runtime' => 78, 'rating' => 7.2,
                'age_rating' => '12', 'overview' => 'Após sobreviver a um acidente de carro, uma organista se muda para outra cidade e passa a ser assombrada por uma figura misteriosa. Cultuado terror psicológico independente em domínio público.',
                'credits' => ['director' => 'Herk Harvey', 'cast' => ['Candace Hilligoss', 'Sidney Berger', 'Frances Feist']],
                'poster_url' => '/images/demo/carnival-poster.jpg',
                'backdrop_url' => '/images/demo/carnival-backdrop.jpg',
                'genres' => ['Terror', 'Suspense', 'Drama'],
                'source' => [
                    'url' => 'https://archive.org/download/CarnivalofSouls/CarnivalOfSouls_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/CarnivalofSouls',
                ],
            ],
            [
                'slug' => 'his-girl-friday-1940', 'title' => 'His Girl Friday', 'kind' => 'standard',
                'category_id' => $classics->id, 'released_on' => '1940-01-11', 'runtime' => 92, 'rating' => 7.8,
                'age_rating' => 'L', 'overview' => 'Um editor de jornal tenta impedir que sua ex-esposa e melhor repórter se case e deixe a redação, em uma comédia de diálogos rápidos. Clássico de Howard Hawks em domínio público.',
                'credits' => ['director' => 'Howard Hawks', 'cast' => ['Cary Grant', 'Rosalind Russell', 'Ralph Bellamy']],
                'poster_url' => '/images/demo/his-girl-poster.jpg',
                'backdrop_url' => '/images/demo/his-girl-backdrop.jpg',
                'genres' => ['Comédia', 'Romance', 'Drama'],
                'source' => [
                    'url' => 'https://archive.org/download/his_girl_friday/his_girl_friday.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/his_girl_friday',
                ],
            ],
            [
                'slug' => 'the-little-shop-of-horrors-1960', 'title' => 'The Little Shop of Horrors', 'kind' => 'standard',
                'category_id' => $classics->id, 'released_on' => '1960-08-05', 'runtime' => 72, 'rating' => 6.4,
                'age_rating' => 'L', 'overview' => 'Um florista desastrado cultiva uma planta carnívora que exige sangue humano para crescer. Comédia de terror de Roger Corman com Jack Nicholson em início de carreira, em domínio público.',
                'credits' => ['director' => 'Roger Corman', 'cast' => ['Jonathan Haze', 'Jackie Joseph', 'Jack Nicholson']],
                'poster_url' => '/images/demo/little-shop-poster.jpg',
                'backdrop_url' => '/images/demo/little-shop-backdrop.jpg',
                'genres' => ['Comédia', 'Terror'],
                'source' => [
                    'url' => 'https://archive.org/download/The.Little.Shop.of.Horrors.60/The.Little.Shop.of.Horrors.60.mp4',
                    'format' => 'mp4', 'license' => 'CC0 1.0 Universal', 'rights_holder' => 'Domínio público / CC0',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/publicdomain/zero/1.0/',
                ],
            ],
        ];

        $movies = array_merge($movies, [
            [
                'slug' => 'the-great-train-robbery-1903', 'title' => 'The Great Train Robbery', 'kind' => 'standard',
                'category_id' => $classics->id, 'released_on' => '1903-12-01', 'runtime' => 12, 'rating' => 7.3,
                'age_rating' => 'L', 'overview' => 'Um grupo de assaltantes domina um trem no velho Oeste em um dos primeiros filmes narrativos da história do cinema. Obra em domínio público.',
                'credits' => ['director' => 'Edwin S. Porter', 'cast' => ['Justus D. Barnes', 'Gilbert M. Anderson', 'Marie Murray']],
                'poster_url' => '/images/demo/the-great-train-robbery-1903-poster.svg',
                'backdrop_url' => '/images/demo/the-great-train-robbery-1903-backdrop.svg',
                'genres' => ['Ação', 'Aventura', 'História'],
                'source' => [
                    'url' => 'https://archive.org/download/TheGreatTrainRobbery1903_201307/The%20Great%20Train%20Robbery%20%281903%29.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/TheGreatTrainRobbery1903_201307',
                ],
            ],
            [
                'slug' => 'the-jungle-book-1942', 'title' => 'Jungle Book', 'kind' => 'standard',
                'category_id' => $adventure->id, 'released_on' => '1942-04-03', 'runtime' => 108, 'rating' => 6.7,
                'age_rating' => 'L', 'overview' => 'Mowgli, um menino criado por lobos na selva indiana, precisa escolher entre a vida selvagem e o mundo dos homens. Aventura clássica em domínio público.',
                'credits' => ['director' => 'Zoltan Korda', 'cast' => ['Sabu', 'Joseph Calleia', 'John Qualen']],
                'poster_url' => '/images/demo/the-jungle-book-1942-poster.svg',
                'backdrop_url' => '/images/demo/the-jungle-book-1942-backdrop.svg',
                'genres' => ['Aventura', 'Fantasia', 'Drama'],
                'source' => [
                    'url' => 'https://archive.org/download/JungleBook/Jungle_Book_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/JungleBook',
                ],
            ],
            [
                'slug' => 'house-on-haunted-hill-1959', 'title' => 'House on Haunted Hill', 'kind' => 'standard',
                'category_id' => $horror->id, 'released_on' => '1959-01-17', 'runtime' => 75, 'rating' => 6.7,
                'age_rating' => '14', 'overview' => 'Um milionário excêntrico convida cinco convidados para uma festa em uma mansão assombrada, oferecendo dinheiro a quem sobreviver à noite. Terror cultuado em domínio público.',
                'credits' => ['director' => 'William Castle', 'cast' => ['Vincent Price', 'Carol Ohmart', 'Richard Long']],
                'poster_url' => '/images/demo/house-on-haunted-hill-1959-poster.svg',
                'backdrop_url' => '/images/demo/house-on-haunted-hill-1959-backdrop.svg',
                'genres' => ['Terror', 'Suspense'],
                'source' => [
                    'url' => 'https://archive.org/download/house_on_haunted_hill_ipod/house_on_haunted_hill_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/house_on_haunted_hill_ipod',
                ],
            ],
            [
                'slug' => 'doa-1949', 'title' => 'D.O.A.', 'kind' => 'standard',
                'category_id' => $suspense->id, 'released_on' => '1950-04-30', 'runtime' => 83, 'rating' => 7.2,
                'age_rating' => '12', 'overview' => 'Um contador descobre que foi envenenado e tem poucos dias para encontrar seu assassino antes que o veneno o mate. Film noir clássico em domínio público.',
                'credits' => ['director' => 'Rudolph Maté', 'cast' => ['Edmond O\'Brien', 'Pamela Britton', 'Luther Adler']],
                'poster_url' => '/images/demo/doa-1949-poster.svg',
                'backdrop_url' => '/images/demo/doa-1949-backdrop.svg',
                'genres' => ['Suspense', 'Drama'],
                'source' => [
                    'url' => 'https://archive.org/download/doa_1949/doa_1949_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/doa_1949',
                ],
            ],
            [
                'slug' => 'the-hitch-hiker-1953', 'title' => 'The Hitch-Hiker', 'kind' => 'standard',
                'category_id' => $suspense->id, 'released_on' => '1953-04-03', 'runtime' => 71, 'rating' => 7.0,
                'age_rating' => '14', 'overview' => 'Dois amigos em uma viagem de pesca dão carona a um criminoso perigoso que os obriga a seguir suas ordens rumo à fronteira. Suspense de Ida Lupino em domínio público.',
                'credits' => ['director' => 'Ida Lupino', 'cast' => ['Edmond O\'Brien', 'Frank Lovejoy', 'William Talman']],
                'poster_url' => '/images/demo/the-hitch-hiker-1953-poster.svg',
                'backdrop_url' => '/images/demo/the-hitch-hiker-1953-backdrop.svg',
                'genres' => ['Suspense', 'Drama'],
                'source' => [
                    'url' => 'https://archive.org/download/Hitch_Hiker/Hitch-Hiker_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/Hitch_Hiker',
                ],
            ],
            [
                'slug' => 'beat-the-devil-1953', 'title' => 'Beat the Devil', 'kind' => 'standard',
                'category_id' => $comedy->id, 'released_on' => '1953-11-24', 'runtime' => 89, 'rating' => 6.4,
                'age_rating' => 'L', 'overview' => 'Um grupo de golpistas e aventureiros se envolve em uma trama de terras de urânio na África, em uma comédia de aventura dirigida por John Huston. Obra em domínio público.',
                'credits' => ['director' => 'John Huston', 'cast' => ['Humphrey Bogart', 'Jennifer Jones', 'Gina Lollobrigida']],
                'poster_url' => '/images/demo/beat-the-devil-1953-poster.svg',
                'backdrop_url' => '/images/demo/beat-the-devil-1953-backdrop.svg',
                'genres' => ['Comédia', 'Aventura', 'Suspense'],
                'source' => [
                    'url' => 'https://archive.org/download/BeatTheDevil1953/BeatTheDevil1954_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/BeatTheDevil1953',
                ],
            ],
            [
                'slug' => 'the-last-man-on-earth-1964', 'title' => 'The Last Man on Earth', 'kind' => 'standard',
                'category_id' => $horror->id, 'released_on' => '1964-03-08', 'runtime' => 86, 'rating' => 6.8,
                'age_rating' => '14', 'overview' => 'Um cientista acredita ser o último sobrevivente de uma praga que transformou humanos em criaturas semelhantes a vampiros. Ficção pós-apocalíptica com Vincent Price, em CC0.',
                'credits' => ['director' => 'Ubaldo Ragona e Sidney Salkow', 'cast' => ['Vincent Price', 'Franca Bettoia', 'Emma Danieli']],
                'poster_url' => '/images/demo/the-last-man-on-earth-1964-poster.svg',
                'backdrop_url' => '/images/demo/the-last-man-on-earth-1964-backdrop.svg',
                'genres' => ['Terror', 'Ficção Científica', 'Drama'],
                'source' => [
                    'url' => 'https://archive.org/download/TheLastManOnEarth_72/the_last_man_on_earth.mp4',
                    'format' => 'mp4', 'license' => 'CC0 1.0 Universal', 'rights_holder' => 'Domínio público / CC0',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/publicdomain/zero/1.0/',
                ],
            ],
            [
                'slug' => 'voyage-to-the-planet-of-prehistoric-women-1967', 'title' => 'Voyage to the Planet of Prehistoric Women', 'kind' => 'standard',
                'category_id' => $fiction->id, 'released_on' => '1968-04-01', 'runtime' => 79, 'rating' => 4.2,
                'age_rating' => '12', 'overview' => 'Astronautas presos em Vênus encontram criaturas pré-históricas e tribos de mulheres misteriosas. Ficção científica de baixo orçamento em domínio público.',
                'credits' => ['director' => 'Peter Bogdanovich', 'cast' => ['Mamie Van Doren', 'Mary Marr', 'Paige Lee']],
                'poster_url' => '/images/demo/voyage-to-the-planet-of-prehistoric-women-1967-poster.svg',
                'backdrop_url' => '/images/demo/voyage-to-the-planet-of-prehistoric-women-1967-backdrop.svg',
                'genres' => ['Ficção Científica', 'Aventura', 'Fantasia'],
                'source' => [
                    'url' => 'https://archive.org/download/VoyagetothePlanetofPrehistoricWomen/VoyagetothePlanetofPrehistoricWomen_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/VoyagetothePlanetofPrehistoricWomen',
                ],
            ],
            [
                'slug' => 'sita-sings-the-blues-2008', 'title' => 'Sita Sings the Blues', 'kind' => 'standard',
                'category_id' => $animation->id, 'released_on' => '2008-02-09', 'runtime' => 82, 'rating' => 7.3,
                'age_rating' => '12', 'overview' => 'A história do Ramayana é contada em animação ao lado de uma versão moderna sobre amor e coração partido, embalada por canções de blues dos anos 1920. Obra em CC0.',
                'credits' => ['director' => 'Nina Paley', 'cast' => ['Annette Hanshaw (voz)', 'Reena Shah (voz)', 'Sanjiv Jhaveri (voz)']],
                'poster_url' => '/images/demo/sita-sings-the-blues-2008-poster.svg',
                'backdrop_url' => '/images/demo/sita-sings-the-blues-2008-backdrop.svg',
                'genres' => ['Animação', 'Fantasia', 'Romance', 'Comédia'],
                'source' => [
                    'url' => 'https://archive.org/download/Sita_Sings_the_Blues/Sita_Sings_the_Blues_small.mp4',
                    'format' => 'mp4', 'license' => 'CC0 1.0 Universal', 'rights_holder' => 'Nina Paley',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/publicdomain/zero/1.0/',
                ],
            ],
            [
                'slug' => 'dressed-to-kill-1946', 'title' => 'Dressed to Kill', 'kind' => 'standard',
                'category_id' => $suspense->id, 'released_on' => '1946-05-24', 'runtime' => 72, 'rating' => 6.8,
                'age_rating' => 'L', 'overview' => 'Sherlock Holmes investiga uma série de assassinatos ligados a três caixas de música que contêm uma mensagem secreta. Mistério clássico em domínio público.',
                'credits' => ['director' => 'Roy William Neill', 'cast' => ['Basil Rathbone', 'Nigel Bruce', 'Patricia Morison']],
                'poster_url' => '/images/demo/dressed-to-kill-1946-poster.svg',
                'backdrop_url' => '/images/demo/dressed-to-kill-1946-backdrop.svg',
                'genres' => ['Suspense', 'Ação', 'Drama'],
                'source' => [
                    'url' => 'https://archive.org/download/dressed_to_kill/dressed_to_kill_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/dressed_to_kill',
                ],
            ],
            [
                'slug' => 'steamboat-willie-1928', 'title' => 'Steamboat Willie', 'kind' => 'cartoon',
                'category_id' => $animation->id, 'released_on' => '1928-11-18', 'runtime' => 8, 'rating' => 7.4,
                'age_rating' => 'L', 'overview' => 'Mickey Mouse comanda um barco a vapor e usa os animais da tripulação como instrumentos musicais neste curta histórico da animação. Obra em domínio público.',
                'credits' => ['director' => 'Walt Disney e Ub Iwerks', 'cast' => ['Walt Disney (voz)']],
                'poster_url' => '/images/demo/steamboat-willie-1928-poster.svg',
                'backdrop_url' => '/images/demo/steamboat-willie-1928-backdrop.svg',
                'genres' => ['Animação', 'Comédia'],
                'source' => [
                    'url' => 'https://archive.org/download/steamboat-willie-1928_202406/Steamboat%20Willie%20%281928%29.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/steamboat-willie-1928_202406',
                ],
            ],
            [
                'slug' => 'gertie-the-dinosaur-1914', 'title' => 'Gertie the Dinosaur', 'kind' => 'cartoon',
                'category_id' => $animation->id, 'released_on' => '1914-02-08', 'runtime' => 12, 'rating' => 7.2,
                'age_rating' => 'L', 'overview' => 'Gertie, uma simpática dinossaura, obedece aos comandos de seu criador neste marco da animação de Winsor McCay. Obra em domínio público.',
                'credits' => ['director' => 'Winsor McCay', 'cast' => ['Winsor McCay']],
                'poster_url' => '/images/demo/gertie-the-dinosaur-1914-poster.svg',
                'backdrop_url' => '/images/demo/gertie-the-dinosaur-1914-backdrop.svg',
                'genres' => ['Animação', 'Comédia', 'Fantasia'],
                'source' => [
                    'url' => 'https://archive.org/download/gertiethe-dinosaur-512kb/GertietheDinosaur_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/gertiethe-dinosaur-512kb',
                ],
            ],
            [
                'slug' => 'how-a-mosquito-operates-1912', 'title' => 'How a Mosquito Operates', 'kind' => 'cartoon',
                'category_id' => $animation->id, 'released_on' => '1912-01-01', 'runtime' => 6, 'rating' => 6.8,
                'age_rating' => 'L', 'overview' => 'Um mosquito faminto atormenta um homem adormecido em uma das primeiras animações de Winsor McCay. Obra em domínio público.',
                'credits' => ['director' => 'Winsor McCay', 'cast' => ['Winsor McCay']],
                'poster_url' => '/images/demo/how-a-mosquito-operates-1912-poster.svg',
                'backdrop_url' => '/images/demo/how-a-mosquito-operates-1912-backdrop.svg',
                'genres' => ['Animação', 'Comédia'],
                'source' => [
                    'url' => 'https://archive.org/download/WinsorMcCay1912HowAMosquitoOperates/Winsor_McCay_%281912%29_How_a_Mosquito_Operates.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/WinsorMcCay1912HowAMosquitoOperates',
                ],
            ],
            [
                'slug' => 'dream-of-a-rarebit-fiend-1906', 'title' => 'Dream of a Rarebit Fiend', 'kind' => 'cartoon',
                'category_id' => $animation->id, 'released_on' => '1906-01-01', 'runtime' => 9, 'rating' => 6.5,
                'age_rating' => 'L', 'overview' => 'Após comer demais antes de dormir, um homem vive uma sequência de sonhos alucinantes com truques de cinema e animação primitiva. Obra em domínio público.',
                'credits' => ['director' => 'Wallace McCutcheon e Edwin S. Porter', 'cast' => ['Domínio público']],
                'poster_url' => '/images/demo/dream-of-a-rarebit-fiend-1906-poster.svg',
                'backdrop_url' => '/images/demo/dream-of-a-rarebit-fiend-1906-backdrop.svg',
                'genres' => ['Animação', 'Fantasia', 'Comédia'],
                'source' => [
                    'url' => 'https://archive.org/download/DreamOfARarebitFiend1906/WallaceMccutcheonDreamOfARarebitFiend1906_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/DreamOfARarebitFiend1906',
                ],
            ],
            [
                'slug' => 'felix-the-cat-feline-follies-1919', 'title' => 'Felix the Cat: Feline Follies', 'kind' => 'cartoon',
                'category_id' => $animation->id, 'released_on' => '1919-11-09', 'runtime' => 4, 'rating' => 6.9,
                'age_rating' => 'L', 'overview' => 'O gato preto mais famoso da animação silenciosa apronta travessuras em seu desenho de estreia. Obra em domínio público.',
                'credits' => ['director' => 'Otto Messmer', 'cast' => ['Pat Sullivan (produtor)']],
                'poster_url' => '/images/demo/felix-the-cat-feline-follies-1919-poster.svg',
                'backdrop_url' => '/images/demo/felix-the-cat-feline-follies-1919-backdrop.svg',
                'genres' => ['Animação', 'Comédia'],
                'source' => [
                    'url' => 'https://archive.org/download/FelixTheCat-FelineFollies1919/FelixTheCat-1919-FelineFollies_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/FelixTheCat-FelineFollies1919',
                ],
            ],
            [
                'slug' => 'popeye-meets-sinbad-1936', 'title' => 'Popeye Meets Sinbad the Sailor', 'kind' => 'cartoon',
                'category_id' => $animation->id, 'released_on' => '1936-09-25', 'runtime' => 16, 'rating' => 7.3,
                'age_rating' => 'L', 'overview' => 'Popeye enfrenta o gigante Sinbad em uma ilha misteriosa para salvar Olivia e os tesouros do lugar. Curta dos estúdios Fleischer em domínio público.',
                'credits' => ['director' => 'Dave Fleischer', 'cast' => ['Jack Mercer (voz)', 'Gus Wickie (voz)', 'Mae Questel (voz)']],
                'poster_url' => '/images/demo/popeye-meets-sinbad-1936-poster.svg',
                'backdrop_url' => '/images/demo/popeye-meets-sinbad-1936-backdrop.svg',
                'genres' => ['Animação', 'Aventura', 'Comédia'],
                'source' => [
                    'url' => 'https://archive.org/download/Popeye_meetsSinbadtheSailor/Popeye_meetsSinbadtheSailor_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/Popeye_meetsSinbadtheSailor',
                ],
            ],
            [
                'slug' => 'betty-boop-snow-white-1933', 'title' => 'Betty Boop: Snow White', 'kind' => 'cartoon',
                'category_id' => $animation->id, 'released_on' => '1933-03-24', 'runtime' => 7, 'rating' => 6.7,
                'age_rating' => 'L', 'overview' => 'Betty Boop vive uma versão musical e surreal do conto de Branca de Neve, com a Rainha Má e os anões em animação dos estúdios Fleischer. Obra em domínio público.',
                'credits' => ['director' => 'Dave Fleischer', 'cast' => ['Mae Questel (voz)', 'Cab Calloway (música)']],
                'poster_url' => '/images/demo/betty-boop-snow-white-1933-poster.svg',
                'backdrop_url' => '/images/demo/betty-boop-snow-white-1933-backdrop.svg',
                'genres' => ['Animação', 'Fantasia', 'Comédia'],
                'source' => [
                    'url' => 'https://archive.org/download/bb_snow_white/bb_snow_white_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/bb_snow_white',
                ],
            ],
            [
                'slug' => 'betty-boop-minnie-the-moocher-1932', 'title' => 'Betty Boop: Minnie the Moocher', 'kind' => 'cartoon',
                'category_id' => $animation->id, 'released_on' => '1932-03-11', 'runtime' => 8, 'rating' => 7.2,
                'age_rating' => 'L', 'overview' => 'Betty foge de casa e encontra o fantasma de um hipopótamo em uma caverna ao som do clássico de Cab Calloway. Curta dos estúdios Fleischer em domínio público.',
                'credits' => ['director' => 'Dave Fleischer', 'cast' => ['Mae Questel (voz)', 'Cab Calloway (música)']],
                'poster_url' => '/images/demo/betty-boop-minnie-the-moocher-1932-poster.svg',
                'backdrop_url' => '/images/demo/betty-boop-minnie-the-moocher-1932-backdrop.svg',
                'genres' => ['Animação', 'Comédia', 'Terror'],
                'source' => [
                    'url' => 'https://archive.org/download/bb_minnie_the_moocher/bb_minnie_the_moocher_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/bb_minnie_the_moocher',
                ],
            ],
            [
                'slug' => 'superman-the-mechanical-monsters-1941', 'title' => 'Superman: The Mechanical Monsters', 'kind' => 'cartoon',
                'category_id' => $animation->id, 'released_on' => '1941-11-28', 'runtime' => 9, 'rating' => 7.5,
                'age_rating' => 'L', 'overview' => 'Superman enfrenta robôs gigantes controlados por um cientista que rouba bancos e sequestra a repórter Lois Lane. Animação dos estúdios Fleischer em CC0.',
                'credits' => ['director' => 'Dave Fleischer', 'cast' => ['Bud Collyer (voz)', 'Joan Alexander (voz)', 'Jack Mercer (voz)']],
                'poster_url' => '/images/demo/superman-the-mechanical-monsters-1941-poster.svg',
                'backdrop_url' => '/images/demo/superman-the-mechanical-monsters-1941-backdrop.svg',
                'genres' => ['Animação', 'Ação', 'Ficção Científica'],
                'source' => [
                    'url' => 'https://archive.org/download/superman_mechanical_monsters/superman_mechanical_monsters.mp4',
                    'format' => 'mp4', 'license' => 'CC0 1.0 Universal', 'rights_holder' => 'Domínio público / CC0',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/publicdomain/zero/1.0/',
                ],
            ],
            [
                'slug' => 'sprite-fright-2021', 'title' => 'Sprite Fright', 'kind' => 'cartoon',
                'category_id' => $animation->id, 'released_on' => '2021-10-28', 'runtime' => 10, 'rating' => 7.7,
                'age_rating' => '12', 'overview' => 'Um grupo de adolescentes invade uma floresta habitada por criaturas mágicas que não gostam de visita. Curta aberto da Blender Studio em Creative Commons.',
                'credits' => ['director' => 'Felipe Bergamin', 'cast' => ['Blender Studio']],
                'poster_url' => '/images/demo/sprite-fright-2021-poster.svg',
                'backdrop_url' => '/images/demo/sprite-fright-2021-backdrop.svg',
                'genres' => ['Animação', 'Terror', 'Comédia'],
                'source' => [
                    'url' => 'https://archive.org/download/sprite-fright/Sprite%20Fright%20-%20Open%20Movie%20by%20Blender%20Studio-804p.mp4',
                    'format' => 'mp4', 'license' => 'CC BY 4.0', 'rights_holder' => 'Blender Studio',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/licenses/by/4.0/',
                ],
            ],
            [
                'slug' => '30-minutes-to-mars', 'title' => '30 Minutes to Mars', 'kind' => 'documentary',
                'category_id' => $documentary->id, 'released_on' => '2004-01-01', 'runtime' => 30, 'rating' => 7.1,
                'age_rating' => 'L', 'overview' => 'Documentário da NASA sobre os desafios de enviar astronautas a Marte e o futuro da exploração espacial humana. Conteúdo oficial em domínio público.',
                'credits' => ['director' => 'NASA', 'cast' => ['NASA']],
                'poster_url' => '/images/demo/30-minutes-to-mars-poster.svg',
                'backdrop_url' => '/images/demo/30-minutes-to-mars-backdrop.svg',
                'genres' => ['Documentário', 'Ficção Científica', 'História'],
                'source' => [
                    'url' => 'https://archive.org/download/30MinutesToMars/30%20Minutes%20to%20Mars_Part%202_Rev%20A_web.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'NASA',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/30MinutesToMars',
                ],
            ],
            [
                'slug' => 'suit-up-50-years-of-spacewalks', 'title' => 'Suit Up: 50 Years of Spacewalks', 'kind' => 'documentary',
                'category_id' => $documentary->id, 'released_on' => '2015-06-01', 'runtime' => 25, 'rating' => 7.3,
                'age_rating' => 'L', 'overview' => 'A história das caminhadas espaciais e dos trajes que permitiram ao ser humano trabalhar fora das naves. Documentário oficial da NASA em domínio público.',
                'credits' => ['director' => 'NASA', 'cast' => ['NASA']],
                'poster_url' => '/images/demo/suit-up-50-years-of-spacewalks-poster.svg',
                'backdrop_url' => '/images/demo/suit-up-50-years-of-spacewalks-backdrop.svg',
                'genres' => ['Documentário', 'História'],
                'source' => [
                    'url' => 'https://archive.org/download/Suit-Up_50-Years-of-Spacewalks/EVA%2050%20Suit%20Up.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain Mark 1.0', 'rights_holder' => 'NASA',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/Suit-Up_50-Years-of-Spacewalks',
                ],
            ],
            [
                'slug' => 'about-bananas-1935', 'title' => 'About Bananas', 'kind' => 'documentary',
                'category_id' => $documentary->id, 'released_on' => '1935-01-01', 'runtime' => 11, 'rating' => 6.5,
                'age_rating' => 'L', 'overview' => 'Curta educativo mostra a produção, o transporte e o consumo de bananas na década de 1930. Documentário em domínio público.',
                'credits' => ['director' => 'Prelinger Archives', 'cast' => ['Domínio público']],
                'poster_url' => '/images/demo/about-bananas-1935-poster.svg',
                'backdrop_url' => '/images/demo/about-bananas-1935-backdrop.svg',
                'genres' => ['Documentário', 'História'],
                'source' => [
                    'url' => 'https://archive.org/download/AboutBan1935/AboutBan1935_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/AboutBan1935',
                ],
            ],
            [
                'slug' => 'from-the-ground-up-1954', 'title' => 'From the Ground Up', 'kind' => 'documentary',
                'category_id' => $documentary->id, 'released_on' => '1954-01-01', 'runtime' => 20, 'rating' => 6.6,
                'age_rating' => 'L', 'overview' => 'Documentário educativo sobre construção, habitação e o trabalho de quem ergue as casas e cidades. Obra em domínio público.',
                'credits' => ['director' => 'Prelinger Archives', 'cast' => ['Domínio público']],
                'poster_url' => '/images/demo/from-the-ground-up-1954-poster.svg',
                'backdrop_url' => '/images/demo/from-the-ground-up-1954-backdrop.svg',
                'genres' => ['Documentário', 'História'],
                'source' => [
                    'url' => 'https://archive.org/download/FromtheG1954/FromtheG1954_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/FromtheG1954',
                ],
            ],
            [
                'slug' => 'using-the-bank-1947', 'title' => 'Using the Bank', 'kind' => 'documentary',
                'category_id' => $documentary->id, 'released_on' => '1947-01-01', 'runtime' => 11, 'rating' => 6.4,
                'age_rating' => 'L', 'overview' => 'Curta educativo explica como funcionam contas, depósitos e empréstimos em um banco para o público da década de 1940. Obra em domínio público.',
                'credits' => ['director' => 'Prelinger Archives', 'cast' => ['Domínio público']],
                'poster_url' => '/images/demo/using-the-bank-1947-poster.svg',
                'backdrop_url' => '/images/demo/using-the-bank-1947-backdrop.svg',
                'genres' => ['Documentário', 'História'],
                'source' => [
                    'url' => 'https://archive.org/download/Usingthe1947/Usingthe1947_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/Usingthe1947',
                ],
            ],
            [
                'slug' => 'automotive-service-1940', 'title' => 'Automotive Service', 'kind' => 'documentary',
                'category_id' => $documentary->id, 'released_on' => '1940-01-01', 'runtime' => 11, 'rating' => 6.3,
                'age_rating' => 'L', 'overview' => 'Documentário educativo sobre manutenção de automóveis e a importância dos serviços mecânicos na vida moderna. Obra em domínio público.',
                'credits' => ['director' => 'Prelinger Archives', 'cast' => ['Domínio público']],
                'poster_url' => '/images/demo/automotive-service-1940-poster.svg',
                'backdrop_url' => '/images/demo/automotive-service-1940-backdrop.svg',
                'genres' => ['Documentário', 'História'],
                'source' => [
                    'url' => 'https://archive.org/download/Automoti1940/Automoti1940_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/Automoti1940',
                ],
            ],
            [
                'slug' => 'park-conscious-1938', 'title' => 'Park Conscious', 'kind' => 'documentary',
                'category_id' => $documentary->id, 'released_on' => '1938-01-01', 'runtime' => 10, 'rating' => 6.2,
                'age_rating' => 'L', 'overview' => 'Curta educativo sobre o cuidado com parques públicos e o comportamento cívico dos visitantes. Obra em domínio público.',
                'credits' => ['director' => 'Prelinger Archives', 'cast' => ['Domínio público']],
                'poster_url' => '/images/demo/park-conscious-1938-poster.svg',
                'backdrop_url' => '/images/demo/park-conscious-1938-backdrop.svg',
                'genres' => ['Documentário', 'História'],
                'source' => [
                    'url' => 'https://archive.org/download/ParkCons1938/ParkCons1938_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/ParkCons1938',
                ],
            ],
            [
                'slug' => 'have-i-told-you-lately-1958', 'title' => 'Have I Told You Lately That I Love You?', 'kind' => 'documentary',
                'category_id' => $documentary->id, 'released_on' => '1958-01-01', 'runtime' => 14, 'rating' => 6.1,
                'age_rating' => 'L', 'overview' => 'Curta educativo sobre relações humanas, comunicação e demonstrações de afeto no ambiente familiar. Obra em domínio público.',
                'credits' => ['director' => 'Prelinger Archives', 'cast' => ['Domínio público']],
                'poster_url' => '/images/demo/have-i-told-you-lately-1958-poster.svg',
                'backdrop_url' => '/images/demo/have-i-told-you-lately-1958-backdrop.svg',
                'genres' => ['Documentário', 'História', 'Drama'],
                'source' => [
                    'url' => 'https://archive.org/download/HaveITol1958/HaveITol1958_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/HaveITol1958',
                ],
            ],
            [
                'slug' => 'doctor-in-industry-1946', 'title' => 'Doctor in Industry', 'kind' => 'documentary',
                'category_id' => $documentary->id, 'released_on' => '1946-01-01', 'runtime' => 11, 'rating' => 6.2,
                'age_rating' => 'L', 'overview' => 'Documentário mostra o papel da medicina ocupacional e da saúde dos trabalhadores nas fábricas do pós-guerra. Obra em domínio público.',
                'credits' => ['director' => 'Prelinger Archives', 'cast' => ['Domínio público']],
                'poster_url' => '/images/demo/doctor-in-industry-1946-poster.svg',
                'backdrop_url' => '/images/demo/doctor-in-industry-1946-backdrop.svg',
                'genres' => ['Documentário', 'História'],
                'source' => [
                    'url' => 'https://archive.org/download/Doctorin1946/Doctorin1946_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/Doctorin1946',
                ],
            ],
            [
                'slug' => 'sleep-for-health-1950', 'title' => 'Sleep for Health', 'kind' => 'documentary',
                'category_id' => $documentary->id, 'released_on' => '1950-01-01', 'runtime' => 11, 'rating' => 6.0,
                'age_rating' => 'L', 'overview' => 'Curta educativo dos anos 1950 explica por que dormir bem é essencial para a saúde física e mental. Obra em domínio público.',
                'credits' => ['director' => 'Prelinger Archives', 'cast' => ['Domínio público']],
                'poster_url' => '/images/demo/sleep-for-health-1950-poster.svg',
                'backdrop_url' => '/images/demo/sleep-for-health-1950-backdrop.svg',
                'genres' => ['Documentário', 'História'],
                'source' => [
                    'url' => 'https://archive.org/download/Sleepfor1950/Sleepfor1950_512kb.mp4',
                    'format' => 'mp4', 'license' => 'Public Domain', 'rights_holder' => 'Domínio público',
                    'license_type' => 'dominio_publico', 'rights_url' => 'https://archive.org/details/Sleepfor1950',
                ],
            ],
        ]);

        $saved = [];
        $movieSources = [];
        foreach ($movies as $item) {
            $genreNames = $item['genres'];
            $source = $item['source'];
            unset($item['genres'], $item['source']);
            $movie = Movie::updateOrCreate(['slug' => $item['slug']], $item);
            $movie->genres()->sync(collect($genreNames)->map(fn (string $name) => $genres[$name]->id));
            $this->source($movie, $source, $adminId);
            $saved[$item['slug']] = $movie;
            $movieSources[$item['slug']] = $source;
        }

        $series = Series::updateOrCreate(['slug' => 'curtas-blender'], [
            'category_id' => $fiction->id, 'kind' => 'standard', 'title' => 'Curtas Blender',
            'overview' => 'Seleção de curtas abertos da Blender Foundation, com animação e ficção científica em Creative Commons.',
            'released_on' => '2006-03-24', 'rating' => 8.2, 'age_rating' => '12',
            'poster_url' => '/images/demo/curtas-blender-poster.jpg',
            'backdrop_url' => '/images/demo/curtas-blender-backdrop.jpg',
            'credits' => ['director' => 'Blender Foundation', 'cast' => ['Blender Foundation']],
        ]);
        $series->genres()->sync([$genres['Animação']->id, $genres['Ficção Científica']->id]);
        $season = Season::firstOrCreate(['series_id' => $series->id, 'number' => 1], ['title' => 'Temporada 1']);
        $episodes = [
            [
                'number' => 1, 'title' => 'Big Buck Bunny', 'runtime' => 10,
                'overview' => 'O coelho gigante enfrenta os roedores travessos neste curta da Blender Foundation.',
                'image_url' => '/images/demo/big-buck-bunny-backdrop.jpg',
                'source' => $movieSources['big-buck-bunny'],
            ],
            [
                'number' => 2, 'title' => 'Tears of Steel', 'runtime' => 12,
                'overview' => 'Ficção científica aberta produzida pela Blender Foundation em Amsterdã.',
                'image_url' => '/images/demo/tears-of-steel-backdrop.jpg',
                'source' => $movieSources['tears-of-steel'],
            ],
            [
                'number' => 3, 'title' => 'Spring', 'runtime' => 8,
                'overview' => 'Uma pastora e seu cão enfrentam o inverno para despertar a primavera nas montanhas.',
                'image_url' => '/images/demo/spring-backdrop.jpg',
                'source' => $movieSources['spring'],
            ],
            [
                'number' => 4, 'title' => 'Cosmos Laundromat: First Cycle', 'runtime' => 12,
                'overview' => 'Uma ovelha solitária e um vendedor misterioso embarcam em uma jornada surreal sobre recomeços.',
                'image_url' => '/images/demo/cosmos-laundromat-backdrop.jpg',
                'source' => $movieSources['cosmos-laundromat'],
            ],
        ];
        foreach ($episodes as $item) {
            $source = $item['source'];
            unset($item['source']);
            $episode = Episode::updateOrCreate(['season_id' => $season->id, 'number' => $item['number']], $item);
            $this->source($episode, $source, $adminId);
        }

        $caminandes = Series::updateOrCreate(['slug' => 'caminandes'], [
            'category_id' => $animation->id, 'kind' => 'cartoon', 'title' => 'Caminandes',
            'overview' => 'Série de curtas animados da Blender Foundation estrelada por Koro, um guanaco curioso que vive situações divertidas na Patagônia.',
            'released_on' => '2013-11-01', 'rating' => 7.9, 'age_rating' => 'L',
            'poster_url' => '/images/demo/caminandes-poster.jpg',
            'backdrop_url' => '/images/demo/caminandes-backdrop.jpg',
            'credits' => ['director' => 'Pablo Vázquez', 'cast' => ['Blender Foundation']],
        ]);
        $caminandes->genres()->sync([$genres['Animação']->id, $genres['Aventura']->id, $genres['Comédia']->id]);
        $season = Season::firstOrCreate(['series_id' => $caminandes->id, 'number' => 1], ['title' => 'Temporada 1']);
        $episodes = [
            [
                'number' => 1, 'title' => 'Llama Drama', 'runtime' => 2,
                'overview' => 'Koro tenta atravessar uma estrada movimentada e acaba vivendo uma pequena aventura.',
                'image_url' => '/images/demo/caminandes-1-backdrop.jpg',
                'source' => [
                    'url' => 'https://archive.org/download/Caminandes1LlamaDrama/01_llama_drama_1080p.mp4',
                    'format' => 'mp4', 'license' => 'CC BY 3.0', 'rights_holder' => 'Pablo Vázquez / Blender Foundation',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/licenses/by/3.0/',
                ],
            ],
            [
                'number' => 2, 'title' => 'Gran Dillama', 'runtime' => 2,
                'overview' => 'O guanaco Koro encontra uma cerca elétrica e descobre que a curiosidade pode ser perigosa.',
                'image_url' => '/images/demo/caminandes-2-backdrop.jpg',
                'source' => [
                    'url' => 'https://archive.org/download/Caminandes2GranDillama/02_gran_dillama_1080p.mp4',
                    'format' => 'mp4', 'license' => 'CC BY 3.0', 'rights_holder' => 'Pablo Vázquez / Blender Foundation',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/licenses/by/3.0/',
                ],
            ],
            [
                'number' => 3, 'title' => 'Llamigos', 'runtime' => 2,
                'overview' => 'Koro faz um novo amigo em uma paisagem gelada e os dois disputam algo especial.',
                'image_url' => '/images/demo/caminandes-3-backdrop.jpg',
                'source' => [
                    'url' => 'https://archive.org/download/CaminandesLlamigos/Caminandes_%20Llamigos-1080p.mp4',
                    'format' => 'mp4', 'license' => 'CC BY 3.0', 'rights_holder' => 'Blender Foundation',
                    'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/licenses/by/3.0/',
                ],
            ],
        ];
        foreach ($episodes as $item) {
            $source = $item['source'];
            unset($item['source']);
            $episode = Episode::updateOrCreate(['season_id' => $season->id, 'number' => $item['number']], $item);
            $this->source($episode, $source, $adminId);
        }

        $classicsSeries = Series::updateOrCreate(['slug' => 'classicos-do-cinema-mudo'], [
            'category_id' => $classics->id, 'kind' => 'standard', 'title' => 'Clássicos do Cinema Mudo',
            'overview' => 'Seleção de obras fundamentais do cinema silencioso, de Georges Méliès a Buster Keaton, em domínio público.',
            'released_on' => '1902-09-01', 'rating' => 8.2, 'age_rating' => '12',
            'poster_url' => '/images/demo/classicos-do-cinema-mudo-poster.jpg',
            'backdrop_url' => '/images/demo/classicos-do-cinema-mudo-backdrop.jpg',
            'credits' => ['director' => 'Vários', 'cast' => ['Domínio público']],
        ]);
        $classicsSeries->genres()->sync([$genres['Comédia']->id, $genres['Fantasia']->id, $genres['Terror']->id]);
        $season = Season::firstOrCreate(['series_id' => $classicsSeries->id, 'number' => 1], ['title' => 'Temporada 1']);
        $episodes = [
            [
                'number' => 1, 'title' => 'A Trip to the Moon', 'runtime' => 13,
                'overview' => 'Os primeiros exploradores espaciais viajam até a Lua e encontram os selenitas.',
                'image_url' => '/images/demo/a-trip-to-the-moon-backdrop.jpg',
                'source' => $movieSources['a-trip-to-the-moon'],
            ],
            [
                'number' => 2, 'title' => 'Sherlock Jr.', 'runtime' => 45,
                'overview' => 'Buster Keaton sonha em entrar na tela de cinema para viver as aventuras de um detetive.',
                'image_url' => '/images/demo/sherlock-jr-backdrop.jpg',
                'source' => $movieSources['sherlock-jr'],
            ],
            [
                'number' => 3, 'title' => 'The General', 'runtime' => 75,
                'overview' => 'Um maquinista tenta salvar sua locomotiva e sua noiva durante a Guerra Civil Americana.',
                'image_url' => '/images/demo/the-general-backdrop.jpg',
                'source' => $movieSources['the-general-1926'],
            ],
        ];
        foreach ($episodes as $item) {
            $source = $item['source'];
            unset($item['source']);
            $episode = Episode::updateOrCreate(['season_id' => $season->id, 'number' => $item['number']], $item);
            $this->source($episode, $source, $adminId);
        }

        $silentComedies = Series::updateOrCreate(['slug' => 'comedias-do-cinema-mudo'], [
            'category_id' => $classics->id, 'kind' => 'standard', 'title' => 'Comédias do Cinema Mudo',
            'overview' => 'Grandes comediantes do cinema silencioso em obras-primas de Chaplin, Harold Lloyd e Buster Keaton, todas em domínio público.',
            'released_on' => '1921-01-21', 'rating' => 8.1, 'age_rating' => 'L',
            'poster_url' => '/images/demo/comedias-do-cinema-mudo-poster.jpg',
            'backdrop_url' => '/images/demo/comedias-do-cinema-mudo-backdrop.jpg',
            'credits' => ['director' => 'Vários', 'cast' => ['Charlie Chaplin', 'Harold Lloyd', 'Buster Keaton']],
        ]);
        $silentComedies->genres()->sync([$genres['Comédia']->id, $genres['Ação']->id, $genres['Romance']->id]);
        $season = Season::firstOrCreate(['series_id' => $silentComedies->id, 'number' => 1], ['title' => 'Temporada 1']);
        $episodes = [
            [
                'number' => 1, 'title' => 'The Kid', 'runtime' => 68,
                'overview' => 'Chaplin, o Vagabundo, adota um menino abandonado e os dois formam uma dupla inseparável.',
                'image_url' => '/images/demo/the-kid-backdrop.jpg',
                'source' => $movieSources['the-kid-1921'],
            ],
            [
                'number' => 2, 'title' => 'Safety Last!', 'runtime' => 74,
                'overview' => 'Harold Lloyd tenta escalar o prédio mais alto da cidade para impressionar sua noiva.',
                'image_url' => '/images/demo/safety-last-backdrop.jpg',
                'source' => $movieSources['safety-last-1923'],
            ],
            [
                'number' => 3, 'title' => 'Steamboat Bill, Jr.', 'runtime' => 70,
                'overview' => 'Buster Keaton enfrenta uma rivalidade familiar e um grande ciclone em um barco a vapor.',
                'image_url' => '/images/demo/steamboat-backdrop.jpg',
                'source' => $movieSources['steamboat-bill-jr-1928'],
            ],
        ];
        foreach ($episodes as $item) {
            $source = $item['source'];
            unset($item['source']);
            $episode = Episode::updateOrCreate(['season_id' => $season->id, 'number' => $item['number']], $item);
            $this->source($episode, $source, $adminId);
        }

        $classicSuspense = Series::updateOrCreate(['slug' => 'suspense-e-terror-classico'], [
            'category_id' => $classics->id, 'kind' => 'standard', 'title' => 'Suspense e Terror Clássico',
            'overview' => 'Clássicos do terror e do suspense das primeiras décadas do cinema, com monstros, sombras expressionistas e mistérios góticos em domínio público.',
            'released_on' => '1920-10-29', 'rating' => 7.6, 'age_rating' => '14',
            'poster_url' => '/images/demo/suspense-e-terror-classico-poster.jpg',
            'backdrop_url' => '/images/demo/suspense-e-terror-classico-backdrop.jpg',
            'credits' => ['director' => 'Vários', 'cast' => ['Paul Wegener', 'Lon Chaney', 'Candace Hilligoss']],
        ]);
        $classicSuspense->genres()->sync([$genres['Terror']->id, $genres['Suspense']->id, $genres['Drama']->id, $genres['Fantasia']->id]);
        $season = Season::firstOrCreate(['series_id' => $classicSuspense->id, 'number' => 1], ['title' => 'Temporada 1']);
        $episodes = [
            [
                'number' => 1, 'title' => 'The Golem', 'runtime' => 91,
                'overview' => 'Um rabino cria uma criatura de barro para proteger sua comunidade na Praga do século XVI.',
                'image_url' => '/images/demo/golem-backdrop.jpg',
                'source' => $movieSources['the-golem-1920'],
            ],
            [
                'number' => 2, 'title' => 'The Hunchback of Notre Dame', 'runtime' => 133,
                'overview' => 'Quasímodo, o sineiro deformado de Notre-Dame, vive um drama de intolerância na Paris medieval.',
                'image_url' => '/images/demo/hunchback-backdrop.jpg',
                'source' => $movieSources['the-hunchback-of-notre-dame-1923'],
            ],
            [
                'number' => 3, 'title' => 'Carnival of Souls', 'runtime' => 78,
                'overview' => 'Uma organista é assombrada por uma figura misteriosa após sobreviver a um acidente.',
                'image_url' => '/images/demo/carnival-backdrop.jpg',
                'source' => $movieSources['carnival-of-souls-1962'],
            ],
        ];
        foreach ($episodes as $item) {
            $source = $item['source'];
            unset($item['source']);
            $episode = Episode::updateOrCreate(['season_id' => $season->id, 'number' => $item['number']], $item);
            $this->source($episode, $source, $adminId);
        }

        $classicSciFi = Series::updateOrCreate(['slug' => 'ficcao-cientifica-classica'], [
            'category_id' => $fiction->id, 'kind' => 'standard', 'title' => 'Ficção Científica Clássica',
            'overview' => 'Aventuras e invasões alienígenas que ajudaram a definir a ficção científica no cinema, com dinossauros, mundos perdidos e planos extraterrestres em domínio público.',
            'released_on' => '1925-02-02', 'rating' => 6.9, 'age_rating' => 'L',
            'poster_url' => '/images/demo/ficcao-cientifica-classica-poster.jpg',
            'backdrop_url' => '/images/demo/ficcao-cientifica-classica-backdrop.jpg',
            'credits' => ['director' => 'Vários', 'cast' => ['Wallace Beery', 'Bela Lugosi', 'Tor Johnson']],
        ]);
        $classicSciFi->genres()->sync([$genres['Ficção Científica']->id, $genres['Aventura']->id, $genres['Fantasia']->id, $genres['Terror']->id]);
        $season = Season::firstOrCreate(['series_id' => $classicSciFi->id, 'number' => 1], ['title' => 'Temporada 1']);
        $episodes = [
            [
                'number' => 1, 'title' => 'The Lost World', 'runtime' => 93,
                'overview' => 'Uma expedição encontra dinossauros vivos em um planalto isolado na América do Sul.',
                'image_url' => '/images/demo/lost-world-backdrop.jpg',
                'source' => $movieSources['the-lost-world-1925'],
            ],
            [
                'number' => 2, 'title' => 'Plan 9 from Outer Space', 'runtime' => 79,
                'overview' => 'Aliens reanimam os mortos para impedir que a humanidade construa uma arma definitiva.',
                'image_url' => '/images/demo/plan-9-backdrop.jpg',
                'source' => $movieSources['plan-9-from-outer-space'],
            ],
        ];
        foreach ($episodes as $item) {
            $source = $item['source'];
            unset($item['source']);
            $episode = Episode::updateOrCreate(['season_id' => $season->id, 'number' => $item['number']], $item);
            $this->source($episode, $source, $adminId);
        }

        $extraSeries = [
            [
                'slug' => 'aventuras-de-outros-tempos', 'title' => 'Aventuras de Outros Tempos',
                'category_id' => $adventure->id, 'rating' => 8.0, 'age_rating' => 'L',
                'released_on' => '1903-12-01',
                'overview' => 'Duas aventuras clássicas em domínio público que atravessam o velho Oeste e a selva indiana, do primeiro grande sucesso do cinema narrativo ao épico de Rudyard Kipling.',
                'credits' => ['director' => 'Edwin S. Porter e Zoltan Korda', 'cast' => ['Justus D. Barnes', 'Sabu']],
                'genres' => ['Aventura', 'Ação', 'História'],
                'episodes' => ['the-great-train-robbery-1903', 'the-jungle-book-1942'],
            ],
            [
                'slug' => 'suspense-de-cinema', 'title' => 'Suspense de Cinema',
                'category_id' => $suspense->id, 'rating' => 7.9, 'age_rating' => '14',
                'released_on' => '1950-04-30',
                'overview' => 'Film noir e tensão na estrada em duas obras marcantes em domínio público: um homem envenenado em corrida contra o tempo e uma carona que se transforma em pesadelo.',
                'credits' => ['director' => 'Rudolph Maté e Ida Lupino', 'cast' => ['Edmond O\'Brien', 'Frank Lovejoy']],
                'genres' => ['Suspense', 'Drama'],
                'episodes' => ['doa-1949', 'the-hitch-hiker-1953'],
            ],
            [
                'slug' => 'comedias-inesqueciveis', 'title' => 'Comédias Inesquecíveis',
                'category_id' => $comedy->id, 'rating' => 7.6, 'age_rating' => 'L',
                'released_on' => '1940-01-11',
                'overview' => 'Uma comédia de aventura com Humphrey Bogart e a velocidade dos diálogos de Howard Hawks em dois clássicos em domínio público.',
                'credits' => ['director' => 'John Huston e Howard Hawks', 'cast' => ['Humphrey Bogart', 'Cary Grant', 'Rosalind Russell']],
                'genres' => ['Comédia', 'Aventura', 'Romance'],
                'episodes' => ['beat-the-devil-1953', 'his-girl-friday-1940'],
            ],
            [
                'slug' => 'mundos-fantasticos', 'title' => 'Mundos Fantásticos',
                'category_id' => $fiction->id, 'rating' => 7.1, 'age_rating' => '12',
                'released_on' => '1968-04-01',
                'overview' => 'Ficção científica e mitologia se encontram em uma viagem a Vênus e em uma releitura animada do Ramayana embalada por blues.',
                'credits' => ['director' => 'Peter Bogdanovich e Nina Paley', 'cast' => ['Mamie Van Doren', 'Annette Hanshaw (voz)']],
                'genres' => ['Ficção Científica', 'Fantasia', 'Animação', 'Aventura'],
                'episodes' => ['voyage-to-the-planet-of-prehistoric-women-1967', 'sita-sings-the-blues-2008'],
            ],
            [
                'slug' => 'noites-de-terror', 'title' => 'Noites de Terror',
                'category_id' => $horror->id, 'rating' => 7.4, 'age_rating' => '14',
                'released_on' => '1959-01-17',
                'overview' => 'Uma mansão assombrada e um mundo devastado por uma praga: dois terrores clássicos com Vincent Price em domínio público.',
                'credits' => ['director' => 'William Castle e Ubaldo Ragona', 'cast' => ['Vincent Price', 'Carol Ohmart']],
                'genres' => ['Terror', 'Suspense', 'Ficção Científica'],
                'episodes' => ['house-on-haunted-hill-1959', 'the-last-man-on-earth-1964'],
            ],
            [
                'slug' => 'terror-e-sobrenatural', 'title' => 'Terror e Sobrenatural',
                'category_id' => $horror->id, 'rating' => 7.5, 'age_rating' => '14',
                'released_on' => '1922-03-04',
                'overview' => 'O expressionismo alemão encontra o terror psicológico americano em duas obras que assombram gerações de cinéfilos.',
                'credits' => ['director' => 'F. W. Murnau e Herk Harvey', 'cast' => ['Max Schreck', 'Candace Hilligoss']],
                'genres' => ['Terror', 'Suspense', 'Drama'],
                'episodes' => ['nosferatu-1922', 'carnival-of-souls-1962'],
            ],
            [
                'slug' => 'aventura-e-acao', 'title' => 'Aventura e Ação',
                'category_id' => $adventure->id, 'rating' => 8.1, 'age_rating' => 'L',
                'released_on' => '1923-04-01',
                'overview' => 'Perseguições de trem, acrobacias penduradas no relógio e o humor físico de Buster Keaton e Harold Lloyd em domínio público.',
                'credits' => ['director' => 'Buster Keaton e Harold Lloyd', 'cast' => ['Buster Keaton', 'Harold Lloyd']],
                'genres' => ['Aventura', 'Ação', 'Comédia'],
                'episodes' => ['the-general-1926', 'safety-last-1923'],
            ],
            [
                'slug' => 'comedias-do-coracao', 'title' => 'Comédias do Coração',
                'category_id' => $comedy->id, 'rating' => 8.0, 'age_rating' => 'L',
                'released_on' => '1921-01-21',
                'overview' => 'Charlie Chaplin e Buster Keaton emocionam e fazem rir em histórias sobre família, afeto e recomeços.',
                'credits' => ['director' => 'Charlie Chaplin e Charles Reisner', 'cast' => ['Charlie Chaplin', 'Buster Keaton']],
                'genres' => ['Comédia', 'Drama', 'Romance'],
                'episodes' => ['the-kid-1921', 'steamboat-bill-jr-1928'],
            ],
            [
                'slug' => 'classicos-da-ficcao', 'title' => 'Clássicos da Ficção',
                'category_id' => $fiction->id, 'rating' => 7.3, 'age_rating' => 'L',
                'released_on' => '1925-02-02',
                'overview' => 'Dinossauros vivos e alienígenas reanimando os mortos em dois marcos da ficção científica em domínio público.',
                'credits' => ['director' => 'Harry O. Hoyt e Ed Wood', 'cast' => ['Wallace Beery', 'Bela Lugosi']],
                'genres' => ['Ficção Científica', 'Aventura', 'Fantasia', 'Terror'],
                'episodes' => ['the-lost-world-1925', 'plan-9-from-outer-space'],
            ],
            [
                'slug' => 'suspense-psicologico', 'title' => 'Suspense Psicológico',
                'category_id' => $suspense->id, 'rating' => 7.6, 'age_rating' => '14',
                'released_on' => '1920-02-26',
                'overview' => 'Realidade e pesadelo se misturam em dois filmes de terror psicológico que redefiniram o gênero.',
                'credits' => ['director' => 'Robert Wiene e George A. Romero', 'cast' => ['Conrad Veidt', 'Duane Jones']],
                'genres' => ['Suspense', 'Terror', 'Drama'],
                'episodes' => ['the-cabinet-of-dr-caligari', 'night-of-the-living-dead'],
            ],
        ];

        foreach ($extraSeries as $item) {
            $episodeKeys = $item['episodes'];
            $genreNames = $item['genres'];
            unset($item['episodes'], $item['genres']);
            $item['kind'] = 'standard';
            $item['poster_url'] = '/images/demo/'.$item['slug'].'-poster.svg';
            $item['backdrop_url'] = '/images/demo/'.$item['slug'].'-backdrop.svg';
            $seriesModel = Series::updateOrCreate(['slug' => $item['slug']], $item);
            $seriesModel->genres()->sync(collect($genreNames)->map(fn (string $name) => $genres[$name]->id));
            $season = Season::firstOrCreate(['series_id' => $seriesModel->id, 'number' => 1], ['title' => 'Temporada 1']);
            foreach ($episodeKeys as $index => $movieKey) {
                $movie = $saved[$movieKey];
                $episode = Episode::updateOrCreate(
                    ['season_id' => $season->id, 'number' => $index + 1],
                    [
                        'title' => $movie->title,
                        'runtime' => $movie->runtime,
                        'overview' => $movie->overview,
                        'image_url' => $movie->backdrop_url,
                    ]
                );
                $this->source($episode, $movieSources[$movieKey], $adminId);
            }
        }

        $channelCategory = ChannelCategory::firstOrCreate(['slug' => 'tv-aberta'], ['name' => 'TV aberta']);
        $newsCategory = ChannelCategory::firstOrCreate(['slug' => 'noticias'], ['name' => 'Notícias']);
        $docsCategory = ChannelCategory::firstOrCreate(['slug' => 'documentarios'], ['name' => 'Documentários']);
        $sportsCategory = ChannelCategory::firstOrCreate(['slug' => 'esportes'], ['name' => 'Esportes']);
        $entertainmentCategory = ChannelCategory::firstOrCreate(['slug' => 'entretenimento'], ['name' => 'Entretenimento']);
        $kidsCategory = ChannelCategory::firstOrCreate(['slug' => 'infantil'], ['name' => 'Infantil']);
        $musicCategory = ChannelCategory::firstOrCreate(['slug' => 'musica'], ['name' => 'Música']);
        $cultureCategory = ChannelCategory::firstOrCreate(['slug' => 'cultura'], ['name' => 'Cultura']);
        $channel = Channel::updateOrCreate(['slug' => 'canal-demo'], [
            'channel_category_id' => $channelCategory->id, 'name' => 'Canal Demo',
            'logo_url' => '/images/tvex-logo.png',
            'description' => 'Canal de demonstração com programação Creative Commons da Blender Foundation.',
            'country' => 'BR', 'language' => 'pt-BR', 'active' => true, 'status' => 'online',
        ]);
        $this->source($channel, [
            'url' => 'https://test-streams.mux.dev/x36xhzz/x36xhzz.m3u8',
            'format' => 'hls', 'license' => 'CC BY 3.0', 'rights_holder' => 'Blender Foundation',
            'license_type' => 'creative_commons', 'rights_url' => 'https://creativecommons.org/licenses/by/3.0/',
        ], $adminId);

        $extraChannels = [
            [
                'slug' => 'dw-news', 'name' => 'DW News', 'category' => $newsCategory,
                'logo_url' => '/images/demo/dw-news-logo.svg',
                'description' => 'Jornalismo internacional da Deutsche Welle em inglês, com transmissão oficial gratuita 24 horas.',
                'country' => 'DE', 'language' => 'en',
                'source' => [
                    'url' => 'https://dwamdstream102.akamaized.net/hls/live/2015525/dwstream102/master.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'Deutsche Welle',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.dw.com/en/live-tv/channel-english',
                ],
            ],
            [
                'slug' => 'dw-espanol', 'name' => 'DW Español', 'category' => $newsCategory,
                'logo_url' => '/images/demo/dw-espanol-logo.svg',
                'description' => 'Jornalismo internacional da Deutsche Welle em espanhol, com transmissão oficial gratuita 24 horas.',
                'country' => 'DE', 'language' => 'es',
                'source' => [
                    'url' => 'https://dwamdstream104.akamaized.net/hls/live/2015530/dwstream104/master.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'Deutsche Welle',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.dw.com/es/live-tv/channel-spanish',
                ],
            ],
            [
                'slug' => 'nasa-plus', 'name' => 'NASA+', 'category' => $docsCategory,
                'logo_url' => '/images/demo/nasa-plus-logo.svg',
                'description' => 'Canal 24 horas da agência espacial norte-americana com missões, ciência e exploração espacial.',
                'country' => 'US', 'language' => 'en',
                'source' => [
                    'url' => 'https://ee119c17e6ed643893ff6ae377fe0693.7wzuvg.channel-assembly.mediatailor.us-east-1.amazonaws.com/v1/channel/NASAPrime/NASAPlus.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial / conteúdo NASA', 'rights_holder' => 'NASA',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://plus.nasa.gov/',
                ],
            ],
            [
                'slug' => 'dw-deutsch', 'name' => 'DW Deutsch', 'category' => $newsCategory,
                'logo_url' => '/images/demo/dw-deutsch-logo.svg',
                'description' => 'Jornalismo internacional da Deutsche Welle em alemão, com transmissão oficial gratuita 24 horas.',
                'country' => 'DE', 'language' => 'de',
                'source' => [
                    'url' => 'https://dwamdstream103.akamaized.net/hls/live/2015526/dwstream103/master.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'Deutsche Welle',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.dw.com/de/live-tv/channel-german',
                ],
            ],
            [
                'slug' => 'france-24-english', 'name' => 'France 24 English', 'category' => $newsCategory,
                'logo_url' => '/images/demo/france-24-english-logo.svg',
                'description' => 'Notícias internacionais da França 24 horas por dia em inglês, com transmissão oficial gratuita.',
                'country' => 'FR', 'language' => 'en',
                'source' => [
                    'url' => 'https://static.france24.com/live/F24_EN_LO_HLS/live_web.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'France Médias Monde',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.france24.com/en/live',
                ],
            ],
            [
                'slug' => 'france-24-francais', 'name' => 'France 24 Français', 'category' => $newsCategory,
                'logo_url' => '/images/demo/france-24-francais-logo.svg',
                'description' => 'Notícias internacionais da França 24 horas por dia em francês, com transmissão oficial gratuita.',
                'country' => 'FR', 'language' => 'fr',
                'source' => [
                    'url' => 'https://static.france24.com/live/F24_FR_LO_HLS/live_web.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'France Médias Monde',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.france24.com/fr/direct',
                ],
            ],
            [
                'slug' => 'nhk-world-japan', 'name' => 'NHK WORLD-JAPAN', 'category' => $cultureCategory,
                'logo_url' => '/images/demo/nhk-world-japan-logo.svg',
                'description' => 'Notícias, cultura e documentários do Japão e da Ásia em transmissão oficial internacional da NHK.',
                'country' => 'JP', 'language' => 'en',
                'source' => [
                    'url' => 'https://masterpl.hls.nhkworld.jp/hls/w/live/smarttv.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'NHK',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www3.nhk.or.jp/nhkworld/en/live/',
                ],
            ],
            [
                'slug' => 'bloomberg-tv', 'name' => 'Bloomberg TV', 'category' => $newsCategory,
                'logo_url' => '/images/demo/bloomberg-tv-logo.svg',
                'description' => 'Notícias de economia, mercados e tecnologia em transmissão oficial gratuita da Bloomberg.',
                'country' => 'US', 'language' => 'en',
                'source' => [
                    'url' => 'https://www.bloomberg.com/media-manifest/streams/us.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'Bloomberg L.P.',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.bloomberg.com/live',
                ],
            ],
            [
                'slug' => 'cna', 'name' => 'CNA', 'category' => $newsCategory,
                'logo_url' => '/images/demo/cna-logo.svg',
                'description' => 'Notícias e análises da Ásia pela Channel NewsAsia, com transmissão oficial gratuita 24 horas.',
                'country' => 'SG', 'language' => 'en',
                'source' => [
                    'url' => 'https://d2e1asnsl7br7b.cloudfront.net/7782e205e72f43aeb4a48ec97f66ebbe/index.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'Mediacorp',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.channelnewsasia.com/watch',
                ],
            ],
            [
                'slug' => 'pluto-tv-acao', 'name' => 'Pluto TV Ação', 'category' => $entertainmentCategory,
                'logo_url' => '/images/demo/pluto-tv-acao-logo.svg',
                'description' => 'Filmes de ação, aventura e adrenalina em canal linear gratuito da Pluto TV.',
                'country' => 'US', 'language' => 'pt-BR',
                'source' => [
                    'url' => 'https://jmp2.uk/plu-561d7d484dc7c8770484914a.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial (Pluto TV)', 'rights_holder' => 'Paramount / Pluto TV',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://pluto.tv/latam/live-tv/561d7d484dc7c8770484914a',
                ],
            ],
            [
                'slug' => 'mtv-pluto-tv', 'name' => 'MTV Pluto TV', 'category' => $musicCategory,
                'logo_url' => '/images/demo/mtv-pluto-tv-logo.svg',
                'description' => 'Programas de música, cultura pop e realities da MTV em canal linear gratuito da Pluto TV.',
                'country' => 'US', 'language' => 'en',
                'source' => [
                    'url' => 'https://jmp2.uk/plu-5f1212fb81e85c00077ae9ef.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial (Pluto TV)', 'rights_holder' => 'Paramount / Pluto TV',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://pluto.tv/en/live-tv/5f1212fb81e85c00077ae9ef',
                ],
            ],
            [
                'slug' => 'pluto-tv-kids', 'name' => 'Pluto TV Kids', 'category' => $kidsCategory,
                'logo_url' => '/images/demo/pluto-tv-kids-logo.svg',
                'description' => 'Desenhos e programas infantis em canal linear gratuito da Pluto TV para toda a família.',
                'country' => 'US', 'language' => 'pt-BR',
                'source' => [
                    'url' => 'https://jmp2.uk/plu-5f1214a637c6fd00079c652f.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial (Pluto TV)', 'rights_holder' => 'Paramount / Pluto TV',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://pluto.tv/latam/live-tv/5f1214a637c6fd00079c652f',
                ],
            ],
            [
                'slug' => 'pluto-tv-natureza', 'name' => 'Pluto TV Natureza', 'category' => $docsCategory,
                'logo_url' => '/images/demo/pluto-tv-natureza-logo.svg',
                'description' => 'Documentários de natureza, vida selvagem e meio ambiente em canal linear gratuito da Pluto TV.',
                'country' => 'US', 'language' => 'pt-BR',
                'source' => [
                    'url' => 'https://jmp2.uk/plu-5dd85eac039bba0009e86d1d.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial (Pluto TV)', 'rights_holder' => 'Paramount / Pluto TV',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://pluto.tv/latam/live-tv/5dd85eac039bba0009e86d1d',
                ],
            ],
            [
                'slug' => 'cbs-sports-golazo-network', 'name' => 'CBS Sports Golazo Network', 'category' => $sportsCategory,
                'logo_url' => '/images/demo/cbs-sports-golazo-network-logo.svg',
                'description' => 'Notícias, análises e transmissões de futebol em canal gratuito 24 horas da CBS Sports.',
                'country' => 'US', 'language' => 'en',
                'source' => [
                    'url' => 'https://dai.google.com/linear/hls/event/7f3Wv6f7QEKfQna22jHqLQ/master.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'Paramount / CBS Sports',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.cbssports.com/soccer/golazo-network/',
                ],
            ],
            [
                'slug' => 'bein-sports-xtra', 'name' => 'beIN SPORTS XTRA', 'category' => $sportsCategory,
                'logo_url' => '/images/demo/bein-sports-xtra-logo.svg',
                'description' => 'Esportes internacionais, destaques e eventos ao vivo em canal gratuito da beIN SPORTS.',
                'country' => 'QA', 'language' => 'en',
                'source' => [
                    'url' => 'https://bein-xtra-bein.amagi.tv/playlist.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'beIN MEDIA GROUP',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.beinsports.com/en-us/xtra',
                ],
            ],
            [
                'slug' => 'bein-sports-xtra-espanol', 'name' => 'beIN SPORTS XTRA en Español', 'category' => $sportsCategory,
                'logo_url' => '/images/demo/bein-sports-xtra-espanol-logo.svg',
                'description' => 'Esportes internacionais e eventos ao vivo em espanhol no canal gratuito da beIN SPORTS.',
                'country' => 'QA', 'language' => 'es',
                'source' => [
                    'url' => 'https://dc1644a9jazgj.cloudfront.net/beIN_Sports_Xtra_Espanol.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'beIN MEDIA GROUP',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.beinsports.com/es-us/xtra',
                ],
            ],
            [
                'slug' => 'red-bull-tv', 'name' => 'Red Bull TV', 'category' => $sportsCategory,
                'logo_url' => '/images/demo/red-bull-tv-logo.svg',
                'description' => 'Esportes radicais, aventura e cultura em transmissão oficial gratuita da Red Bull TV.',
                'country' => 'AT', 'language' => 'en',
                'source' => [
                    'url' => 'https://rbmn-live.akamaized.net/hls/live/590964/BoRB-AT/master.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'Red Bull Media House',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.redbull.com/int-en/tv/',
                ],
            ],
            [
                'slug' => 'pga-tour', 'name' => 'PGA TOUR', 'category' => $sportsCategory,
                'logo_url' => '/images/demo/pga-tour-logo.svg',
                'description' => 'Golfe profissional, torneios e conteúdo ao vivo em canal oficial gratuito da PGA TOUR.',
                'country' => 'US', 'language' => 'en',
                'source' => [
                    'url' => 'https://d11k1mnrgfposz.cloudfront.net/playlist.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'PGA TOUR',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.pgatour.com/live',
                ],
            ],
            [
                'slug' => 'sportsgrid', 'name' => 'SportsGrid', 'category' => $sportsCategory,
                'logo_url' => '/images/demo/sportsgrid-logo.svg',
                'description' => 'Análises esportivas, notícias e programas sobre esportes em transmissão oficial gratuita.',
                'country' => 'US', 'language' => 'en',
                'source' => [
                    'url' => 'https://sportsgrid-tribal.amagi.tv/playlist.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'SportsGrid',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.sportsgrid.com/watch',
                ],
            ],
            [
                'slug' => 'world-poker-tour', 'name' => 'World Poker Tour', 'category' => $sportsCategory,
                'logo_url' => '/images/demo/world-poker-tour-logo.svg',
                'description' => 'Torneios e programas de pôquer competitivo em canal linear gratuito do World Poker Tour.',
                'country' => 'US', 'language' => 'en',
                'source' => [
                    'url' => 'https://amg00218-wptenterprisesi-worldpokertour-xumo-us.amagi.tv/playlist.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'World Poker Tour',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.worldpokertour.com/watch/',
                ],
            ],
            [
                'slug' => 'willow-sports', 'name' => 'Willow Sports', 'category' => $sportsCategory,
                'logo_url' => '/images/demo/willow-sports-logo.svg',
                'description' => 'Críquete e esportes internacionais em transmissão oficial gratuita da Willow.',
                'country' => 'US', 'language' => 'en',
                'source' => [
                    'url' => 'https://d36r8jifhgsk5j.cloudfront.net/Willow_TV1080p.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'Willow TV',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.willow.tv/',
                ],
            ],
            [
                'slug' => 'world-of-freesports', 'name' => 'World of Freesports', 'category' => $sportsCategory,
                'logo_url' => '/images/demo/world-of-freesports-logo.svg',
                'description' => 'Esportes radicais e de aventura de todo o mundo em canal gratuito World of Freesports.',
                'country' => 'DE', 'language' => 'en',
                'source' => [
                    'url' => 'https://mainstreammedia-worldoffreesportsintl-rakuten.amagi.tv/playlist.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'Mainstream Media / World of Freesports',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.worldoffreesports.com/',
                ],
            ],
            [
                'slug' => 'swerve-sports', 'name' => 'Swerve Sports', 'category' => $sportsCategory,
                'logo_url' => '/images/demo/swerve-sports-logo.svg',
                'description' => 'Esportes femininos e competições em transmissão oficial gratuita da Swerve.',
                'country' => 'US', 'language' => 'en',
                'source' => [
                    'url' => 'https://a-cdn.klowdtv.com/live3/swervewomenssports_720p/playlist.m3u8',
                    'format' => 'hls', 'license' => 'Transmissão pública oficial', 'rights_holder' => 'Swerve Women\'s Sports',
                    'license_type' => 'autorizacao_oficial', 'rights_url' => 'https://www.swervewomenssports.com/',
                ],
            ],
        ];
        foreach ($extraChannels as $item) {
            $source = $item['source'];
            $categoryId = $item['category']->id;
            unset($item['source'], $item['category']);
            $extraChannel = Channel::updateOrCreate(['slug' => $item['slug']], $item + [
                'channel_category_id' => $categoryId,
                'active' => true, 'status' => 'online',
            ]);
            $this->source($extraChannel, $source, $adminId);
        }

        Banner::updateOrCreate(['title' => 'Big Buck Bunny'], [
            'description' => 'Animação em Creative Commons pela Blender Foundation. Assista agora na TVEX.',
            'image_url' => '/images/demo/big-buck-bunny-backdrop.jpg',
            'bannerable_type' => 'movie', 'bannerable_id' => $saved['big-buck-bunny']->id,
            'position' => 1, 'active' => true,
        ]);
        Setting::updateOrCreate(['key' => 'site_aviso'], ['value' => 'Catálogo de demonstração com filmes, séries, documentários e canais de fontes abertas e autorizadas.']);
    }

    private function source(Model $model, array $data, ?int $adminId): void
    {
        $model->sources()->updateOrCreate(['url' => $data['url']], $data + [
            'territories' => 'Mundial', 'valid_until' => now()->addYear()->toDateString(),
            'active' => true, 'verified_at' => now(), 'verified_by' => $adminId,
        ]);
    }
}

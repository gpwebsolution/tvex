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

        $channelCategory = ChannelCategory::firstOrCreate(['slug' => 'tv-aberta'], ['name' => 'TV aberta']);
        $newsCategory = ChannelCategory::firstOrCreate(['slug' => 'noticias'], ['name' => 'Notícias']);
        $docsCategory = ChannelCategory::firstOrCreate(['slug' => 'documentarios'], ['name' => 'Documentários']);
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

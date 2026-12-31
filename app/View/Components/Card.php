<?php

namespace App\View\Components;

use App\Models\Channel;
use App\Models\Movie;
use App\Models\Series;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Card extends Component
{
    public string $title;
    public ?string $poster;
    public string $url;
    public string $favoriteType;
    public ?string $playUrl = null;
    public bool $canPlay = false;
    public bool $favorited = false;
    public bool $isChannel = false;
    public bool $isMovie = false;
    public bool $isSeries = false;
    public ?string $badge = null;
    public ?string $ratingText = null;
    public ?string $year = null;
    public ?string $genreName = null;
    public string $channelMeta = '';

    public function __construct(public mixed $item)
    {
        $this->isMovie = $item instanceof Movie;
        $this->isSeries = $item instanceof Series;
        $this->isChannel = $item instanceof Channel;

        $this->title = $this->isChannel ? (string) $item->name : (string) $item->title;
        $this->poster = $this->isChannel ? $item->logo_url : $item->poster_url;
        $this->favoriteType = $this->isMovie ? 'movie' : ($this->isSeries ? 'series' : 'channel');
        $this->url = $this->isChannel
            ? route('channels.show', $item)
            : ($this->isMovie ? route('movies.show', $item) : route('series.show', $item));

        $seriesEpisode = $this->isSeries ? $item->firstPlayableEpisode() : null;
        $this->canPlay = $this->isMovie
            ? $item->playableSources->isNotEmpty()
            : ($this->isSeries ? $seriesEpisode !== null : ($item->active && $item->playableSources->isNotEmpty()));
        $this->playUrl = $this->isMovie
            ? route('player.movie', $item)
            : ($this->isSeries ? ($seriesEpisode ? route('player.episode', $seriesEpisode) : null) : route('player.channel', $item));

        $favoriteMap = auth()->check() ? auth()->user()->favoriteMap() : [];
        $this->favorited = ! empty($favoriteMap[$item->getMorphClass().':'.$item->id]);

        if ($this->isChannel && $item->category) {
            $this->badge = $item->category->name;
        } elseif ($this->isMovie && $item->kind !== 'standard') {
            $this->badge = $item->kind === 'cartoon' ? 'Desenho' : 'Documentário';
        }
        if (($this->isMovie || $this->isSeries) && $item->rating) {
            $this->ratingText = '★ '.number_format((float) $item->rating, 1);
        }
        if ($this->isMovie || $this->isSeries) {
            $this->year = $item->released_on?->year ? (string) $item->released_on->year : null;
            if (($this->isMovie && $item->kind === 'standard') || $this->isSeries) {
                $this->genreName = $item->genres->first()?->name;
            }
        } else {
            $this->channelMeta = (string) $item->country.' · '.match ($item->status) {
                'online' => 'Online',
                'offline' => 'Offline',
                default => 'Não verificado',
            };
        }
    }

    public function render(): View
    {
        return view('components.card');
    }
}

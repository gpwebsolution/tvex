<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\Episode;
use App\Models\Movie;
use App\Models\Profile;
use App\Models\Series;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ContentAccessService
{
    public const KIDS_MAX_AGE = 10;
    private const KIDS_DB_RATINGS = ['l', 'livre', '0', '10'];

    public function restricts(?Profile $profile): bool
    {
        return (bool) $profile?->is_kids;
    }

    public function ratingValue(?string $rating): ?int
    {
        $value = mb_strtolower(trim((string) $rating));
        if ($value === '') {
            return null;
        }
        if (in_array($value, ['l', 'livre', 'g', '0', '0 anos', 'livre para todos'], true)) {
            return 0;
        }
        if (preg_match('/^(\d{1,2})/', $value, $match)) {
            return (int) $match[1];
        }

        return null;
    }

    public function allows(Model|string|null $item, ?Profile $profile): bool
    {
        if (! $this->restricts($profile)) {
            return true;
        }
        if ($item instanceof Movie || $item instanceof Series) {
            $rating = $this->ratingValue($item->age_rating);

            return $rating !== null && $rating <= self::KIDS_MAX_AGE;
        }
        if ($item instanceof Episode) {
            $series = $item->season?->series;

            return $series instanceof Series && $this->allows($series, $profile);
        }
        if ($item instanceof Channel) {
            return $item->category?->slug === 'infantil';
        }

        return false;
    }

    public function constrain(Builder $query, string $type, ?Profile $profile): Builder
    {
        if (! $this->restricts($profile)) {
            return $query;
        }

        return match ($type) {
            Movie::class, 'movie' => $this->constrainMovies($query, $profile),
            Series::class, 'series' => $this->constrainSeries($query, $profile),
            Episode::class, 'episode' => $this->constrainEpisodes($query, $profile),
            Channel::class, 'channel' => $this->constrainChannels($query, $profile),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function constrainMovies(Builder $query, ?Profile $profile): Builder
    {
        if (! $this->restricts($profile)) {
            return $query;
        }

        return $this->onlyKidsRatings($query);
    }

    public function constrainSeries(Builder $query, ?Profile $profile): Builder
    {
        if (! $this->restricts($profile)) {
            return $query;
        }

        return $this->onlyKidsRatings($query);
    }

    public function constrainEpisodes(Builder $query, ?Profile $profile): Builder
    {
        if (! $this->restricts($profile)) {
            return $query;
        }

        return $query->whereHas('season.series', fn (Builder $series) => $this->onlyKidsRatings($series));
    }

    public function constrainChannels(Builder $query, ?Profile $profile): Builder
    {
        if (! $this->restricts($profile)) {
            return $query;
        }

        return $query->whereHas('category', fn (Builder $category) => $category->where('slug', 'infantil'));
    }

    private function onlyKidsRatings(Builder $query): Builder
    {
        return $query->where(function (Builder $ratings) {
            $ratings->whereRaw("LOWER(TRIM(COALESCE(age_rating, ''))) IN ('l', 'livre', 'g', '0', '0 anos', 'livre para todos', '10')")
                ->orWhereRaw("LOWER(TRIM(COALESCE(age_rating, ''))) LIKE '10 %'");
        });
    }
}

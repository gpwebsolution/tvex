<?php

namespace App\Models\Concerns;

use App\Models\Banner;
use App\Models\Episode;
use App\Models\Favorite;
use App\Models\MediaSource;
use App\Models\WatchHistory;

trait CleansUpContent
{
    protected static function bootCleansUpContent(): void
    {
        static::deleting(function (self $model) {
            $model->cleanupContentDependents();
        });
    }

    public function cleanupContentDependents(): void
    {
        $ids = [$this->getKey()];
        $type = $this->getMorphClass();
        MediaSource::where('playable_type', $type)->whereIn('playable_id', $ids)->delete();
        Favorite::where('watchable_type', $type)->whereIn('watchable_id', $ids)->delete();
        WatchHistory::where('watchable_type', $type)->whereIn('watchable_id', $ids)->delete();
        Banner::where('bannerable_type', $type)->whereIn('bannerable_id', $ids)->delete();

        $episodeIds = $this->dependentEpisodeIds();
        if ($episodeIds !== []) {
            $episodeType = (new Episode())->getMorphClass();

            MediaSource::where('playable_type', $episodeType)->whereIn('playable_id', $episodeIds)->delete();
            Favorite::where('watchable_type', $episodeType)->whereIn('watchable_id', $episodeIds)->delete();
            WatchHistory::where('watchable_type', $episodeType)->whereIn('watchable_id', $episodeIds)->delete();
        }
    }

    protected function dependentEpisodeIds(): array
    {
        return [];
    }
}

<?php
namespace App\Jobs;

use App\Models\Channel;
use App\Models\MediaSource;
use App\Services\MediaSourceService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class VerifyMediaSource implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $sourceId) {}

    public function handle(MediaSourceService $media): void
    {
        $source = MediaSource::find($this->sourceId);
        if (! $source) {
            return;
        }
        $media->verify($source);
        $source->refresh();
        if ($source->playable instanceof Channel) {
            $online = $source->playable->active && $source->playable->playableSources()->exists();
            $source->playable->forceFill(['status' => $online ? 'online' : 'offline'])->save();
        }
    }
}

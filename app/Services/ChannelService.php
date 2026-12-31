<?php
namespace App\Services;

use App\Models\Channel;

class ChannelService
{
    public function __construct(private MediaSourceService $media) {}

    public function testStream(Channel $channel): bool
    {
        $sources = $channel->sources()->where('active', true)->prioritized()->get();
        if ($sources->isEmpty()) {
            $channel->forceFill(['status' => 'offline'])->save();
            return false;
        }
        foreach ($sources as $source) {
            if ($this->media->verify($source)) {
                $channel->forceFill(['status' => 'online'])->save();
                return true;
            }
        }
        $channel->forceFill(['status' => 'offline'])->save();
        return false;
    }
}

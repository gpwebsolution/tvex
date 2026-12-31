<?php
namespace App\Services;

use App\Models\Channel;

class ChannelService
{
    public function __construct(private MediaSourceService $media) {}

    public function testStream(Channel $channel): bool
    {
        $source = $channel->sources()->where('active', true)->orderByDesc('id')->first();
        if (! $source) {
            $channel->forceFill(['status' => 'offline'])->save();
            return false;
        }
        $ok = $this->media->verify($source);
        $channel->forceFill(['status' => $ok ? 'online' : 'offline'])->save();
        return $ok;
    }
}

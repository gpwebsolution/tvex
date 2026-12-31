<?php
namespace App\Jobs;

use App\Models\Channel;
use App\Services\ChannelService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class TestChannelStream implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $channelId) {}

    public function handle(ChannelService $channels): void
    {
        $channel = Channel::find($this->channelId);
        if ($channel) {
            $channels->testStream($channel);
        }
    }
}

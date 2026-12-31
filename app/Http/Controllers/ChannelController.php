<?php
namespace App\Http\Controllers;

use App\Http\Requests\ChannelFilterRequest;
use App\Models\Channel;
use App\Models\ChannelCategory;

class ChannelController extends Controller
{
    public function index(ChannelFilterRequest $request)
    {
        $data = $request->validated();
        $categories = ChannelCategory::withCount(['channels' => fn ($q) => $q->active()])->orderBy('name')->get();
        $selectedCategory = collect($data)->get('category');
        $channels = Channel::query()->with(['category', 'playableSources'])->active()
            ->when($selectedCategory, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $selectedCategory)))
            ->orderBy('name')->paginate(12)->withQueryString();
        return view('channels.index', compact('categories', 'channels', 'selectedCategory'));
    }

    public function show(Channel $channel)
    {
        abort_unless($channel->active, 404);
        $channel->load(['category', 'playableSources']);
        $channels = Channel::query()->with(['category', 'playableSources'])->active()->where('id', '!=', $channel->id)->orderBy('name')->limit(50)->get();
        return view('channels.show', [
            'channel' => $channel,
            'channels' => $channels,
            'canPlay' => $channel->active && $channel->playableSources->isNotEmpty(),
        ]);
    }

    public function sports()
    {
        $category = ChannelCategory::where('slug', 'esportes')->first();
        $channels = Channel::query()->with(['category', 'playableSources'])->active()
            ->when($category, fn ($q) => $q->where('channel_category_id', $category->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();
        return view('channels.sports', compact('category', 'channels'));
    }
}

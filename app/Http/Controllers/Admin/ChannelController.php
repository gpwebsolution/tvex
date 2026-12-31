<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChannelRequest;
use App\Jobs\TestChannelStream;
use App\Models\Channel;
use App\Models\ChannelCategory;
use Illuminate\Support\Str;

class ChannelController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Channel::class);
        $channels = Channel::with('category')->withCount('sources')->orderBy('name')->paginate(20);
        return view('admin.channels.index', compact('channels'));
    }

    public function create()
    {
        $this->authorize('create', Channel::class);
        return view('admin.channels.form', ['channel' => new Channel(), 'categories' => ChannelCategory::orderBy('name')->get()]);
    }

    public function store(ChannelRequest $request)
    {
        $this->authorize('create', Channel::class);
        Channel::create($this->validated($request));
        return redirect()->route('admin.channels.index')->with('status', 'Canal criado.');
    }

    public function edit(Channel $channel)
    {
        $this->authorize('update', $channel);
        return view('admin.channels.form', ['channel' => $channel, 'categories' => ChannelCategory::orderBy('name')->get()]);
    }

    public function update(ChannelRequest $request, Channel $channel)
    {
        $this->authorize('update', $channel);
        $channel->update($this->validated($request, $channel));
        return redirect()->route('admin.channels.index')->with('status', 'Canal atualizado.');
    }

    public function destroy(Channel $channel)
    {
        $this->authorize('delete', $channel);
        $channel->delete();
        return back()->with('status', 'Canal excluído.');
    }

    public function test(Channel $channel)
    {
        $this->authorize('update', $channel);
        TestChannelStream::dispatchSync($channel->id);
        $channel->refresh();
        return back()->with('status', 'Teste concluído: '.$channel->status.'.');
    }

    private function validated(ChannelRequest $request, ?Channel $channel = null): array
    {
        $data = $request->validated();
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? null, $data['name'], $channel?->id);
        $data['active'] = $request->boolean('active');
        return $data;
    }

    private function uniqueSlug(?string $slug, string $name, ?int $ignoreId = null): string
    {
        $slug = $slug ?: Str::slug($name);
        $exists = Channel::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists();
        return $exists ? $slug.'-'.Str::lower(Str::random(4)) : $slug;
    }
}

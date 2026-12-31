<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTaxonomyRequest;
use App\Http\Requests\Admin\UpdateTaxonomyRequest;
use App\Models\Category;
use App\Models\Channel;
use App\Models\ChannelCategory;
use App\Models\Genre;
use Illuminate\Support\Str;

class TaxonomyController extends Controller
{
    private const TYPES = [
        'categories' => ['model' => Category::class, 'title' => 'Categorias'],
        'genres' => ['model' => Genre::class, 'title' => 'Gêneros'],
        'channel_categories' => ['model' => ChannelCategory::class, 'title' => 'Categorias de canais'],
    ];

    public function index(string $type)
    {
        $config = $this->config($type);
        $this->authorize('viewAny', $config['model']);
        $items = $config['model']::orderBy('name')->paginate(30);
        return view('admin.taxonomies.index', compact('items', 'type') + ['title' => $config['title']]);
    }

    public function store(StoreTaxonomyRequest $request, string $type)
    {
        $config = $this->config($type);
        $this->authorize('create', $config['model']);
        $data = $request->validated();
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']);
        $config['model']::firstOrCreate(['slug' => $data['slug']], ['name' => $data['name']]);
        return back()->with('status', 'Item adicionado.');
    }

    public function update(UpdateTaxonomyRequest $request, string $type, int $id)
    {
        $config = $this->config($type);
        $item = $config['model']::findOrFail($id);
        $this->authorize('update', $item);
        $data = $request->validated();
        $item->update($data);
        return back()->with('status', 'Item atualizado.');
    }

    public function destroy(string $type, int $id)
    {
        $config = $this->config($type);
        $item = $config['model']::findOrFail($id);
        $this->authorize('delete', $item);
        if ($item instanceof ChannelCategory && Channel::where('channel_category_id', $item->id)->exists()) {
            return back()->withErrors(['name' => 'Não é possível excluir uma categoria que possui canais vinculados.']);
        }
        $item->delete();
        return back()->with('status', 'Item excluído.');
    }

    private function config(string $type): array
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        return self::TYPES[$type];
    }
}

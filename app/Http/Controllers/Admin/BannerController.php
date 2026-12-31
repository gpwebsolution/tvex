<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BannerRequest;
use App\Models\Banner;
use App\Models\Movie;
use App\Models\Series;

class BannerController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Banner::class);
        return view('admin.banners.index', ['banners' => Banner::orderBy('position')->paginate(20)]);
    }

    public function create()
    {
        $this->authorize('create', Banner::class);
        return view('admin.banners.form', $this->formData(new Banner()));
    }

    public function store(BannerRequest $request)
    {
        $this->authorize('create', Banner::class);
        Banner::create($this->validated($request));
        return redirect()->route('admin.banners.index')->with('status', 'Banner criado.');
    }

    public function edit(Banner $banner)
    {
        $this->authorize('update', $banner);
        return view('admin.banners.form', $this->formData($banner));
    }

    public function update(BannerRequest $request, Banner $banner)
    {
        $this->authorize('update', $banner);
        $banner->update($this->validated($request));
        return redirect()->route('admin.banners.index')->with('status', 'Banner atualizado.');
    }

    public function destroy(Banner $banner)
    {
        $this->authorize('delete', $banner);
        $banner->delete();
        return back()->with('status', 'Banner excluído.');
    }

    private function validated(BannerRequest $request): array
    {
        $data = $request->validated();
        $data['position'] = $data['position'] ?? 0;
        $data['active'] = $request->boolean('active');
        $type = $data['bannerable_type'] ?? null;
        $id = $data['bannerable_id'] ?? null;
        if ($type && $id) {
            $model = $type === 'movie' ? Movie::class : Series::class;
            $model::findOrFail($id);
            $data['bannerable_type'] = $type;
            $data['bannerable_id'] = $id;
        } else {
            $data['bannerable_type'] = null;
            $data['bannerable_id'] = null;
        }
        return $data;
    }

    private function formData(Banner $banner): array
    {
        return [
            'banner' => $banner,
            'movies' => Movie::orderBy('title')->get(['id', 'title']),
            'series' => Series::orderBy('title')->get(['id', 'title']),
            'bannerableType' => str_contains((string) $banner->bannerable_type, '\\') ? class_basename($banner->bannerable_type) : match ($banner->bannerable_type) {
                'movie', 'Movie' => 'movie',
                'series', 'Series' => 'series',
                default => null,
            },
        ];
    }
}

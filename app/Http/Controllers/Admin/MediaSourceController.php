<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMediaSourceRequest;
use App\Http\Requests\Admin\UpdateMediaSourceRequest;
use App\Jobs\VerifyMediaSource;
use App\Models\Channel;
use App\Models\Episode;
use App\Models\MediaSource;
use App\Models\Movie;
use App\Services\MediaSourceService;

class MediaSourceController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', MediaSource::class);
        $sources = MediaSource::with(['playable', 'verifiedBy'])->latest()->paginate(30);
        return view('admin.sources.index', compact('sources'));
    }

    public function edit(MediaSource $source)
    {
        $this->authorize('update', $source);
        return view('admin.sources.edit', compact('source'));
    }

    public function store(StoreMediaSourceRequest $request, MediaSourceService $media)
    {
        $this->authorize('create', MediaSource::class);
        $data = $request->validated();
        $model = $this->resolvePlayable($data['playable_type'], (int) $data['playable_id']);
        unset($data['playable_type'], $data['playable_id']);
        $data['subtitles'] = $this->parseSubtitles($request->input('subtitles'));
        $data['active'] = $request->boolean('active');
        $data['priority'] = (int) ($data['priority'] ?? 0);
        $data['verified_at'] = null;
        $data['verified_by'] = null;
        $data['last_tested_at'] = null;
        $data['last_test_error'] = null;
        $data['last_test_warning'] = null;
        $data['consecutive_failures'] = 0;
        $data['auto_disabled'] = false;
        if (! $media->authorizeUrl($data['url'], $data['license'])) {
            return back()->withErrors(['url' => 'URL inválida ou não permitida (use http/https público).'])->withInput();
        }
        $model->sources()->create($data);
        return back()->with('status', 'Fonte cadastrada. Rode o teste de disponibilidade antes de ativar.');
    }

    public function update(UpdateMediaSourceRequest $request, MediaSource $source, MediaSourceService $media)
    {
        $this->authorize('update', $source);
        $data = $request->validated();
        if (! $media->authorizeUrl($data['url'], $data['license'])) {
            return back()->withErrors(['url' => 'URL inválida ou não permitida.'])->withInput();
        }
        $active = $request->boolean('active');
        $data['active'] = $active;
        $data['priority'] = (int) ($data['priority'] ?? $source->priority);
        $data['subtitles'] = $this->parseSubtitles($request->input('subtitles'));
        $urlChanged = $source->url !== $data['url'] || $source->format !== $data['format'];
        if ($urlChanged) {
            $data['verified_at'] = null;
            $data['verified_by'] = null;
            $data['last_tested_at'] = null;
            $data['last_test_error'] = null;
            $data['last_test_warning'] = null;
            $data['consecutive_failures'] = 0;
            $data['auto_disabled'] = false;
        } elseif ($active && (! $source->active || $source->auto_disabled)) {
            $data['auto_disabled'] = false;
            $data['consecutive_failures'] = 0;
        } elseif (! $active) {
            $data['auto_disabled'] = false;
        }
        $source->update($data);
        return back()->with('status', 'Fonte atualizada.');
    }

    public function destroy(MediaSource $source)
    {
        $this->authorize('delete', $source);
        $source->delete();
        return back()->with('status', 'Fonte excluída.');
    }

    public function test(MediaSource $source, MediaSourceService $media)
    {
        $this->authorize('update', $source);
        $ok = $media->verify($source);
        return back()->with('status', $ok ? 'Fonte disponível e verificada.' : 'Fonte indisponível; verificação removida.');
    }

    public function testAll()
    {
        $this->authorize('viewAny', MediaSource::class);
        $ids = MediaSource::query()
            ->testable()
            ->whereHasMorph('playable', [Movie::class, Episode::class, Channel::class])
            ->pluck('id');
        foreach ($ids as $sourceId) {
            VerifyMediaSource::dispatch($sourceId);
        }
        return back()->with('status', $ids->count().' fonte(s) enfileirada(s) para teste.');
    }

    public const LICENSE_TYPES = [
        'dominio_publico' => 'Domínio público',
        'creative_commons' => 'Creative Commons',
        'licenca_aberta' => 'Licença aberta',
        'autorizacao_oficial' => 'Autorização oficial',
        'outro' => 'Outro',
    ];

    private function resolvePlayable(string $type, int $id)
    {
        return match ($type) {
            'movie' => Movie::findOrFail($id),
            'episode' => Episode::findOrFail($id),
            'channel' => Channel::findOrFail($id),
        };
    }

    private function parseSubtitles(?string $text): ?array
    {
        $text = trim((string) $text);
        if ($text === '') {
            return null;
        }
        $decoded = json_decode($text, true);
        $rows = is_array($decoded)
            ? $decoded
            : collect(preg_split('/\r\n|\r|\n/', $text))->filter()->map(function (string $line) {
                [$lang, $label, $url] = array_pad(array_map('trim', explode('|', $line, 3)), 3, null);
                return ['lang' => $lang, 'label' => $label, 'url' => $url];
            })->all();
        $tracks = collect($rows)->map(function ($track) {
            if (! is_array($track)) {
                return null;
            }
            $url = trim((string) ($track['url'] ?? ''));
            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            if ($url === '' || mb_strlen($url) > 2048 || ! filter_var($url, FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true)) {
                return null;
            }
            $lang = trim((string) ($track['lang'] ?? '')) ?: 'pt';
            $label = trim((string) ($track['label'] ?? '')) ?: $lang;
            return [
                'lang' => mb_substr($lang, 0, 10),
                'label' => mb_substr($label, 0, 60),
                'url' => $url,
            ];
        })->filter()->values()->all();
        return $tracks ?: null;
    }
}

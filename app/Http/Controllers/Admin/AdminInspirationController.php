<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInspirationItemRequest;
use App\Models\InspirationItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminInspirationController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->query('type', '');
        $status = $request->query('status', '');

        $baseQuery = InspirationItem::query()->whereIn('type', ['video', 'channel']);

        $query = (clone $baseQuery)
            ->with('author:id,name')
            ->ordered();

        if (in_array($type, ['video', 'channel'], true)) {
            $query->where('type', $type);
        }

        if ($status === 'published') {
            $query->where('is_published', true);
        } elseif ($status === 'draft') {
            $query->where('is_published', false);
        }

        $items = $query->get();

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'published' => (clone $baseQuery)->where('is_published', true)->count(),
            'featured' => (clone $baseQuery)->where('is_featured', true)->count(),
        ];

        return view('admin.inspiration.index', [
            'items' => $items,
            'stats' => $stats,
            'selectedType' => $type,
            'selectedStatus' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.inspiration.create', [
            'item' => new InspirationItem([
                'type' => 'video',
                'is_published' => true,
                'is_featured' => false,
                'sort_order' => 0,
            ]),
        ]);
    }

    public function store(StoreInspirationItemRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $platform = $this->detectPlatformFromUrl($validated['url']);

        InspirationItem::create([
            'author_id' => $request->user()->id,
            'type' => $validated['type'],
            'url' => $validated['url'],
            'title' => $validated['title'],
            'thumbnail_url' => $validated['thumbnail_url'] ?? null,
            'category' => $validated['category'] ?: $platform,
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => $request->boolean('is_published'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()
            ->route('admin.inspiration.index')
            ->with('status', 'Video o canal guardado correctamente.');
    }

    public function edit(InspirationItem $inspirationItem): View
    {
        return view('admin.inspiration.edit', [
            'item' => $inspirationItem,
        ]);
    }

    public function update(StoreInspirationItemRequest $request, InspirationItem $inspirationItem): RedirectResponse
    {
        $validated = $request->validated();
        $platform = $this->detectPlatformFromUrl($validated['url']);

        $inspirationItem->update([
            'type' => $validated['type'],
            'url' => $validated['url'],
            'title' => $validated['title'],
            'thumbnail_url' => $validated['thumbnail_url'] ?? null,
            'category' => $validated['category'] ?: $platform,
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => $request->boolean('is_published'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()
            ->route('admin.inspiration.index')
            ->with('status', 'Recurso actualizado correctamente.');
    }

    public function togglePublish(InspirationItem $inspirationItem): RedirectResponse
    {
        $inspirationItem->update([
            'is_published' => ! $inspirationItem->is_published,
        ]);

        $label = $inspirationItem->is_published ? 'publicado' : 'pasado a borrador';

        return redirect()
            ->route('admin.inspiration.index')
            ->with('status', "El recurso fue {$label}.");
    }

    public function destroy(InspirationItem $inspirationItem): RedirectResponse
    {
        $inspirationItem->delete();

        return redirect()
            ->route('admin.inspiration.index')
            ->with('status', 'Recurso eliminado correctamente.');
    }

    public function fetchMetadata(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'max:2000'],
        ]);

        $url = trim($validated['url']);
        $platform = $this->detectPlatformFromUrl($url);
        $inferredType = $this->inferTypeFromUrl($url);

        // 1) YouTube oEmbed (no API Key needed)
        if ($this->isYoutubeUrl($url)) {
            $oembedData = $this->tryOembed('https://www.youtube.com/oembed', [
                'url' => $url,
                'format' => 'json',
            ]);

            if ($oembedData !== null) {
                return response()->json([
                    ...$oembedData,
                    'platform' => $platform,
                    'type' => $inferredType,
                    'source' => 'youtube_oembed',
                ]);
            }
        }

        // 2) TikTok oEmbed (official public endpoint, no API Key needed)
        if ($this->isTiktokUrl($url)) {
            $oembedData = $this->tryOembed('https://www.tiktok.com/oembed', [
                'url' => $url,
            ]);

            if ($oembedData !== null) {
                return response()->json([
                    ...$oembedData,
                    'platform' => $platform,
                    'type' => $inferredType,
                    'source' => 'tiktok_oembed',
                ]);
            }
        }

        // 3) Fallback: Open Graph / HTML metadata for Instagram, Spotify, X, Facebook, TikTok profiles, blogs, etc.
        try {
            $response = Http::timeout(8)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; VolverAMiBot/1.0)',
                    'Accept-Language' => 'es-ES,es;q=0.9,en;q=0.8',
                ])
                ->get($url);

            if (! $response->successful()) {
                return response()->json([
                    'message' => "No pudimos leer datos automáticos de {$platform}. Puedes escribir el título manualmente y guardar el enlace.",
                    'platform' => $platform,
                    'type' => $inferredType,
                ], 422);
            }

            $html = $response->body();
            $title = $this->extractMetaContent($html, 'og:title')
                ?? $this->extractMetaContent($html, 'twitter:title')
                ?? $this->extractHtmlTitle($html);
            $image = $this->extractMetaContent($html, 'og:image')
                ?? $this->extractMetaContent($html, 'twitter:image');
            $description = $this->extractMetaContent($html, 'og:description')
                ?? $this->extractMetaContent($html, 'description');

            if (! $title && ! $image) {
                return response()->json([
                    'message' => "No encontramos metadatos públicos en {$platform}. Puedes escribir el título manualmente y guardar el enlace.",
                    'platform' => $platform,
                    'type' => $inferredType,
                ], 422);
            }

            return response()->json([
                'title' => $title !== null ? Str::limit(trim($title), 155, '...') : null,
                'author_name' => null,
                'thumbnail_url' => $image,
                'description' => $description,
                'platform' => $platform,
                'type' => $inferredType,
                'source' => 'open_graph',
            ]);
        } catch (\Throwable) {
            return response()->json([
                'message' => "No fue posible consultar {$platform} en este momento. Puedes ingresar el título manualmente.",
                'platform' => $platform,
                'type' => $inferredType,
            ], 422);
        }
    }

    /**
     * @param  array<string, string>  $query
     * @return array{title: string, author_name: ?string, thumbnail_url: ?string, description: ?string}|null
     */
    private function tryOembed(string $endpoint, array $query): ?array
    {
        try {
            $response = Http::timeout(8)->get($endpoint, $query);

            if (! $response->successful()) {
                return null;
            }

            $json = $response->json();
            if (! is_array($json)) {
                return null;
            }

            $title = trim((string) ($json['title'] ?? ''));
            $author = isset($json['author_name']) ? trim((string) $json['author_name']) : null;
            $thumbnail = isset($json['thumbnail_url']) ? trim((string) $json['thumbnail_url']) : null;

            if ($title === '' && ($author === null || $author === '')) {
                return null;
            }

            $resolvedTitle = $title !== '' ? $title : (string) $author;

            return [
                'title' => Str::limit($resolvedTitle, 155, '...'),
                'author_name' => $author !== '' ? $author : null,
                'thumbnail_url' => $thumbnail !== '' ? $thumbnail : null,
                'description' => null,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    private function isYoutubeUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return str_contains($host, 'youtube.com') || str_contains($host, 'youtu.be');
    }

    private function isTiktokUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return str_contains($host, 'tiktok.com');
    }

    private function detectPlatformFromUrl(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return match (true) {
            str_contains($host, 'tiktok.com') => 'TikTok',
            str_contains($host, 'youtube.com'), str_contains($host, 'youtu.be') => 'YouTube',
            str_contains($host, 'instagram.com'), str_contains($host, 'instagr.am') => 'Instagram',
            str_contains($host, 'spotify.com') => 'Spotify',
            str_contains($host, 'x.com'), str_contains($host, 'twitter.com') => 'X',
            str_contains($host, 'facebook.com'), str_contains($host, 'fb.watch') => 'Facebook',
            str_contains($host, 'twitch.tv') => 'Twitch',
            default => 'Recurso web',
        };
    }

    private function inferTypeFromUrl(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = trim(strtolower((string) parse_url($url, PHP_URL_PATH)), '/');

        if (str_contains($host, 'tiktok.com')) {
            if (str_contains($path, '/video/') || str_contains($path, '/photo/') || str_starts_with($host, 'vm.') || str_starts_with($host, 'vt.')) {
                return 'video';
            }

            return 'channel';
        }

        if (str_contains($host, 'instagram.com')) {
            if (str_starts_with($path, 'reel/') || str_starts_with($path, 'reels/') || str_starts_with($path, 'p/') || str_starts_with($path, 'tv/')) {
                return 'video';
            }

            return 'channel';
        }

        if (str_contains($host, 'spotify.com')) {
            return str_starts_with($path, 'episode/') ? 'video' : 'channel';
        }

        if (str_contains($host, 'youtube.com')) {
            if (
                str_starts_with($path, '@') ||
                str_starts_with($path, 'channel/') ||
                str_starts_with($path, 'c/') ||
                str_starts_with($path, 'user/')
            ) {
                return 'channel';
            }

            return 'video';
        }

        if (str_contains($host, 'x.com') || str_contains($host, 'twitter.com') || str_contains($host, 'twitch.tv')) {
            return str_contains($path, '/status/') ? 'video' : 'channel';
        }

        return 'video';
    }

    private function extractMetaContent(string $html, string $metaName): ?string
    {
        $escaped = preg_quote($metaName, '/');
        $patterns = [
            '/<meta[^>]+(?:property|name)=["\']'.$escaped.'["\'][^>]+content=["\']([^"\']+)["\'][^>]*>/i',
            '/<meta[^>]+content=["\']([^"\']+)["\'][^>]+(?:property|name)=["\']'.$escaped.'["\'][^>]*>/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $matches) === 1) {
                $decoded = trim(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($decoded !== '') {
                    return $decoded;
                }
            }
        }

        return null;
    }

    private function extractHtmlTitle(string $html): ?string
    {
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $matches) === 1) {
            $decoded = trim(html_entity_decode(strip_tags($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            return $decoded !== '' ? $decoded : null;
        }

        return null;
    }
}

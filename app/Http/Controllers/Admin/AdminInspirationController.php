<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInspirationItemRequest;
use App\Models\InspirationItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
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

        InspirationItem::create([
            'author_id' => $request->user()->id,
            'type' => $validated['type'],
            'url' => $validated['url'],
            'title' => $validated['title'],
            'thumbnail_url' => $validated['thumbnail_url'] ?? null,
            'category' => $validated['category'] ?? ($validated['type'] === 'channel' ? 'Canal recomendado' : 'Video'),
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

        $inspirationItem->update([
            'type' => $validated['type'],
            'url' => $validated['url'],
            'title' => $validated['title'],
            'thumbnail_url' => $validated['thumbnail_url'] ?? null,
            'category' => $validated['category'] ?? ($validated['type'] === 'channel' ? 'Canal recomendado' : 'Video'),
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
            'url' => ['required', 'url', 'max:500'],
        ]);

        $url = trim($validated['url']);
        $inferredType = $this->inferTypeFromUrl($url);

        // 1) Try YouTube oEmbed first (no API Key needed)
        if ($this->isYoutubeUrl($url)) {
            try {
                $oembed = Http::timeout(8)->get('https://www.youtube.com/oembed', [
                    'url' => $url,
                    'format' => 'json',
                ]);

                if ($oembed->successful()) {
                    $json = $oembed->json();
                    if (is_array($json) && ! empty($json['title'])) {
                        return response()->json([
                            'title' => trim((string) $json['title']),
                            'author_name' => isset($json['author_name']) ? trim((string) $json['author_name']) : null,
                            'thumbnail_url' => isset($json['thumbnail_url']) ? trim((string) $json['thumbnail_url']) : null,
                            'description' => null,
                            'type' => $inferredType,
                            'source' => 'youtube_oembed',
                        ]);
                    }
                }
            } catch (\Throwable) {
                // Fall through to Open Graph HTML metadata parsing.
            }
        }

        // 2) Fallback: fetch HTML and parse Open Graph meta tags
        try {
            $response = Http::timeout(8)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; VolverAMiBot/1.0)',
                    'Accept-Language' => 'es-ES,es;q=0.9,en;q=0.8',
                ])
                ->get($url);

            if (! $response->successful()) {
                return response()->json([
                    'message' => 'No pudimos acceder a la URL proporcionada. Puedes completar el título manualmente.',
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
                    'message' => 'No encontramos metadatos automáticos en este enlace. Puedes escribir el título manualmente.',
                ], 422);
            }

            return response()->json([
                'title' => $title,
                'author_name' => null,
                'thumbnail_url' => $image,
                'description' => $description,
                'type' => $inferredType,
                'source' => 'open_graph',
            ]);
        } catch (\Throwable) {
            return response()->json([
                'message' => 'No fue posible consultar el enlace en este momento. Puedes ingresar los datos manualmente.',
            ], 422);
        }
    }

    private function isYoutubeUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return str_contains($host, 'youtube.com') || str_contains($host, 'youtu.be');
    }

    private function inferTypeFromUrl(string $url): string
    {
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));

        if (
            str_starts_with($path, '/@') ||
            str_starts_with($path, '/channel/') ||
            str_starts_with($path, '/c/') ||
            str_starts_with($path, '/user/')
        ) {
            return 'channel';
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

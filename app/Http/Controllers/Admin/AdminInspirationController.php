<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInspirationItemRequest;
use App\Models\InspirationItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminInspirationController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->query('type', '');
        $status = $request->query('status', '');

        $query = InspirationItem::query()
            ->with('author:id,name')
            ->ordered();

        if (in_array($type, InspirationItem::TYPES, true)) {
            $query->where('type', $type);
        }

        if ($status === 'published') {
            $query->where('is_published', true);
        } elseif ($status === 'draft') {
            $query->where('is_published', false);
        }

        $items = $query->get();

        $stats = [
            'total' => InspirationItem::count(),
            'published' => InspirationItem::where('is_published', true)->count(),
            'featured' => InspirationItem::where('is_featured', true)->count(),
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
                'type' => 'story',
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
            'title' => $validated['title'],
            'summary' => $validated['summary'] ?? null,
            'content' => $validated['content'] ?? null,
            'url' => $validated['url'] ?? null,
            'thumbnail_url' => $validated['thumbnail_url'] ?? null,
            'category' => $validated['category'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => $request->boolean('is_published'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()
            ->route('admin.inspiration.index')
            ->with('status', 'Contenido creado correctamente.');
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
            'title' => $validated['title'],
            'summary' => $validated['summary'] ?? null,
            'content' => $validated['content'] ?? null,
            'url' => $validated['url'] ?? null,
            'thumbnail_url' => $validated['thumbnail_url'] ?? null,
            'category' => $validated['category'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => $request->boolean('is_published'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()
            ->route('admin.inspiration.index')
            ->with('status', 'Contenido actualizado correctamente.');
    }

    public function togglePublish(InspirationItem $inspirationItem): RedirectResponse
    {
        $inspirationItem->update([
            'is_published' => ! $inspirationItem->is_published,
        ]);

        $label = $inspirationItem->is_published ? 'publicado' : 'pasado a borrador';

        return redirect()
            ->route('admin.inspiration.index')
            ->with('status', "El contenido fue {$label}.");
    }

    public function destroy(InspirationItem $inspirationItem): RedirectResponse
    {
        $inspirationItem->delete();

        return redirect()
            ->route('admin.inspiration.index')
            ->with('status', 'Contenido eliminado correctamente.');
    }
}

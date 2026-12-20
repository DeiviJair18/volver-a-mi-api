<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStoryChapterRequest;
use App\Models\StoryChapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminStoryChapterController extends Controller
{
    public function index(): View
    {
        $chapters = StoryChapter::query()->ordered()->get();

        $stats = [
            'total' => $chapters->count(),
            'published' => $chapters->where('is_published', true)->count(),
            'quotes' => $chapters->filter(fn (StoryChapter $c) => ! empty($c->highlight_quote))->count(),
        ];

        return view('admin.story.index', [
            'chapters' => $chapters,
            'stats' => $stats,
        ]);
    }

    public function create(): View
    {
        $nextNumber = ((int) StoryChapter::max('chapter_number')) + 1;

        return view('admin.story.create', [
            'chapter' => new StoryChapter([
                'chapter_number' => $nextNumber,
                'is_published' => true,
            ]),
        ]);
    }

    public function store(StoreStoryChapterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        StoryChapter::create([
            'chapter_number' => (int) $validated['chapter_number'],
            'title' => $validated['title'],
            'highlight_quote' => $validated['highlight_quote'] ?? null,
            'content' => $validated['content'],
            'is_published' => $request->boolean('is_published'),
        ]);

        return redirect()
            ->route('admin.story.index')
            ->with('status', 'Capítulo guardado correctamente.');
    }

    public function edit(StoryChapter $storyChapter): View
    {
        return view('admin.story.edit', [
            'chapter' => $storyChapter,
        ]);
    }

    public function update(StoreStoryChapterRequest $request, StoryChapter $storyChapter): RedirectResponse
    {
        $validated = $request->validated();

        $storyChapter->update([
            'chapter_number' => (int) $validated['chapter_number'],
            'title' => $validated['title'],
            'highlight_quote' => $validated['highlight_quote'] ?? null,
            'content' => $validated['content'],
            'is_published' => $request->boolean('is_published'),
        ]);

        return redirect()
            ->route('admin.story.index')
            ->with('status', 'Capítulo actualizado correctamente.');
    }

    public function togglePublish(StoryChapter $storyChapter): RedirectResponse
    {
        $storyChapter->update([
            'is_published' => ! $storyChapter->is_published,
        ]);

        $label = $storyChapter->is_published ? 'publicado' : 'pasado a borrador';

        return redirect()
            ->route('admin.story.index')
            ->with('status', "El capítulo {$storyChapter->chapter_number} fue {$label}.");
    }

    public function destroy(StoryChapter $storyChapter): RedirectResponse
    {
        $storyChapter->delete();

        return redirect()
            ->route('admin.story.index')
            ->with('status', 'Capítulo eliminado correctamente.');
    }
}

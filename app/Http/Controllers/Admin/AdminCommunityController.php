<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostComment;
use App\Models\PostReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminCommunityController extends Controller
{
    public function index(Request $request): View
    {
        $filter = (string) $request->query('filter', 'all');
        if (! in_array($filter, ['all', 'reported', 'resolved'], true)) {
            $filter = 'all';
        }

        $search = trim((string) $request->query('search', ''));

        $postsQuery = Post::query()
            ->with([
                'user:id,name,email',
                'comments' => fn ($q) => $q->with('user:id,name,email')->orderByDesc('created_at'),
                'reports' => fn ($q) => $q->with(['user:id,name,email', 'resolver:id,name'])->orderByRaw('resolved_at IS NOT NULL')->orderByDesc('created_at'),
            ])
            ->withCount([
                'comments',
                'reports as pending_reports_count' => fn ($q) => $q->whereNull('resolved_at'),
                'reports as total_reports_count',
            ]);

        if ($filter === 'reported') {
            $postsQuery->whereHas('reports', fn ($q) => $q->whereNull('resolved_at'));
        } elseif ($filter === 'resolved') {
            $postsQuery->whereHas('reports', fn ($q) => $q->whereNotNull('resolved_at'));
        }

        if ($search !== '') {
            $postsQuery->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $posts = $postsQuery
            ->orderByDesc('pending_reports_count')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        $recentCommentsQuery = PostComment::query()
            ->with([
                'user:id,name,email',
                'post:id,title,content',
            ])
            ->orderByDesc('created_at');

        if ($search !== '') {
            $recentCommentsQuery->where(function ($q) use ($search): void {
                $q->where('content', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $recentComments = $recentCommentsQuery->limit(40)->get();

        $stats = [
            'posts' => Post::count(),
            'pending_reports' => PostReport::pending()->count(),
            'resolved_reports' => PostReport::resolved()->count(),
            'comments' => PostComment::count(),
        ];

        return view('admin.community.index', [
            'posts' => $posts,
            'recentComments' => $recentComments,
            'stats' => $stats,
            'selectedFilter' => $filter,
            'search' => $search,
        ]);
    }

    public function destroyPost(Post $post): RedirectResponse
    {
        $post->delete();

        return redirect()
            ->route('admin.community.index')
            ->with('status', 'Publicación eliminada correctamente.');
    }

    public function destroyComment(PostComment $postComment): RedirectResponse
    {
        $postComment->delete();

        return redirect()
            ->route('admin.community.index')
            ->with('status', 'Comentario eliminado correctamente.');
    }

    public function resolveReport(Request $request, PostReport $postReport): RedirectResponse
    {
        if (! $postReport->isResolved()) {
            $postReport->update([
                'resolved_at' => now(),
                'resolved_by' => $request->user()->id,
            ]);
        }

        return redirect()
            ->route('admin.community.index')
            ->with('status', 'Reporte marcado como resuelto.');
    }

    public function resolvePostReports(Request $request, Post $post): RedirectResponse
    {
        $post->reports()
            ->whereNull('resolved_at')
            ->update([
                'resolved_at' => now(),
                'resolved_by' => $request->user()->id,
            ]);

        return redirect()
            ->route('admin.community.index')
            ->with('status', 'Reportes de la publicación marcados como resueltos.');
    }
}

@extends('admin.layouts.app')

@section('title', 'Moderación de Comunidad')

@section('content')
    <div style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-bottom:20px;">
        <div>
            <h1 style="margin:0; font-size:1.7rem;">Moderación de Comunidad</h1>
            <p style="margin:4px 0 0; color:var(--muted);">
                Revisa publicaciones y comentarios recientes. Las publicaciones con reportes pendientes aparecen primero.
            </p>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card dark">
            <div class="stat-label">Reportes pendientes</div>
            <div class="stat-value" data-testid="stat-pending-reports">{{ $stats['pending_reports'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Publicaciones totales</div>
            <div class="stat-value" style="color:var(--indigo);" data-testid="stat-community-posts">{{ $stats['posts'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Comentarios totales</div>
            <div class="stat-value" style="color:#C2592A;" data-testid="stat-community-comments">{{ $stats['comments'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Reportes resueltos</div>
            <div class="stat-value" style="color:#0B4F4A;" data-testid="stat-resolved-reports">{{ $stats['resolved_reports'] }}</div>
        </div>
    </div>

    <div class="card" style="margin-bottom:24px;">
        <form id="community-filter-form" data-testid="community-filter-form" method="GET" action="{{ route('admin.community.index') }}" class="filter-bar">
            <div class="form-group">
                <label for="filter-community-status">Mostrar</label>
                <select id="filter-community-status" name="filter" data-testid="filter-community-status">
                    <option value="all" @selected($selectedFilter === 'all')>Todas (reportadas primero)</option>
                    <option value="reported" @selected($selectedFilter === 'reported')>Solo con reportes pendientes</option>
                    <option value="resolved" @selected($selectedFilter === 'resolved')>Con reportes resueltos</option>
                </select>
            </div>
            <div class="form-group" style="flex:1; min-width:220px;">
                <label for="filter-community-search">Buscar texto o autor</label>
                <input
                    type="text"
                    id="filter-community-search"
                    name="search"
                    data-testid="filter-community-search"
                    value="{{ $search }}"
                    placeholder="Palabra clave, nombre o correo..."
                >
            </div>
            <button type="submit" id="btn-apply-community-filters" data-testid="btn-apply-community-filters" class="btn btn-secondary">
                Filtrar
            </button>
            @if ($selectedFilter !== 'all' || $search !== '')
                <a href="{{ route('admin.community.index') }}" id="btn-clear-community-filters" data-testid="btn-clear-community-filters" class="btn btn-secondary">
                    Limpiar
                </a>
            @endif
        </form>

        <h2 style="margin:0 0 14px; font-size:1.15rem;">Publicaciones recientes</h2>

        @forelse ($posts as $post)
            @php
                $hasPending = $post->pending_reports_count > 0;
            @endphp
            <div
                id="community-post-card-{{ $post->id }}"
                data-testid="community-post-card-{{ $post->id }}"
                style="border:1.2px solid {{ $hasPending ? '#F5B5B5' : 'var(--border)' }}; background:{{ $hasPending ? '#FFF9F9' : 'var(--white)' }}; border-radius:20px; padding:18px; margin-bottom:16px;"
            >
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                    <div style="flex:1; min-width:240px;">
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:6px;">
                            <strong style="font-size:0.95rem;">
                                {{ $post->user?->name ?? 'Usuario eliminado' }}
                            </strong>
                            @if ($post->user?->email)
                                <span style="font-size:0.8rem; color:var(--muted);">({{ $post->user->email }})</span>
                            @endif
                            @if ($post->is_anonymous)
                                <span class="badge badge-story">Anónimo en la app</span>
                            @endif
                            @if ($hasPending)
                                <span class="badge" style="background:var(--danger-soft); color:var(--danger);" data-testid="badge-post-pending-reports-{{ $post->id }}">
                                    {{ $post->pending_reports_count }} reporte(s) pendiente(s)
                                </span>
                            @elseif ($post->total_reports_count > 0)
                                <span class="badge badge-published">Reportes resueltos</span>
                            @endif
                            <span style="font-size:0.78rem; color:var(--muted);">
                                {{ $post->created_at?->format('Y-m-d H:i') }}
                            </span>
                        </div>

                        @if ($post->title)
                            <div style="font-weight:700; margin-bottom:4px; color:var(--ink);">{{ $post->title }}</div>
                        @endif
                        <p style="margin:0; color:var(--ink); white-space:pre-line; font-size:0.93rem;">{{ $post->content }}</p>
                    </div>

                    <div class="actions-row">
                        @if ($hasPending)
                            <form method="POST" action="{{ route('admin.community.posts.resolve-reports', $post) }}" style="margin:0;">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    id="btn-resolve-post-reports-{{ $post->id }}"
                                    data-testid="btn-resolve-post-reports-{{ $post->id }}"
                                    class="btn btn-lime btn-sm"
                                >
                                    Resolver reportes
                                </button>
                            </form>
                        @endif

                        <form
                            method="POST"
                            action="{{ route('admin.community.posts.destroy', $post) }}"
                            style="margin:0;"
                            onsubmit="return confirm('¿Seguro que deseas eliminar esta publicación y todos sus comentarios?');"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                id="btn-delete-post-{{ $post->id }}"
                                data-testid="btn-delete-post-{{ $post->id }}"
                                class="btn btn-danger btn-sm"
                            >
                                Eliminar publicación
                            </button>
                        </form>
                    </div>
                </div>

                @if ($post->reports->isNotEmpty())
                    <div style="margin-top:14px; padding:12px 14px; border-radius:14px; background:var(--lilac-soft); border:1px solid var(--border);">
                        <div style="font-size:0.8rem; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:0.03em; margin-bottom:8px;">
                            Reportes ({{ $post->reports->count() }})
                        </div>
                        @foreach ($post->reports as $report)
                            <div
                                id="community-report-row-{{ $report->id }}"
                                data-testid="community-report-row-{{ $report->id }}"
                                style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; padding:6px 0; border-top:{{ $loop->first ? 'none' : '1px solid var(--border)' }};"
                            >
                                <div style="font-size:0.86rem;">
                                    <strong>{{ $report->user?->name ?? 'Usuario' }}:</strong>
                                    <span>{{ $report->reason }}</span>
                                    <span style="font-size:0.76rem; color:var(--muted); margin-left:6px;">
                                        {{ $report->created_at?->format('Y-m-d H:i') }}
                                    </span>
                                </div>
                                <div>
                                    @if ($report->isResolved())
                                        <span class="badge badge-published" data-testid="badge-report-resolved-{{ $report->id }}">
                                            Resuelto{{ $report->resolver ? ' por '.$report->resolver->name : '' }}
                                        </span>
                                    @else
                                        <form method="POST" action="{{ route('admin.community.reports.resolve', $report) }}" style="margin:0;">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                id="btn-resolve-report-{{ $report->id }}"
                                                data-testid="btn-resolve-report-{{ $report->id }}"
                                                class="btn btn-secondary btn-sm"
                                            >
                                                Marcar resuelto
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($post->comments->isNotEmpty())
                    <div style="margin-top:14px; padding-left:14px; border-left:3px solid var(--lilac);">
                        <div style="font-size:0.8rem; font-weight:700; color:var(--muted); margin-bottom:8px;">
                            Comentarios ({{ $post->comments->count() }})
                        </div>
                        @foreach ($post->comments as $comment)
                            <div
                                id="community-comment-row-{{ $comment->id }}"
                                data-testid="community-comment-row-{{ $comment->id }}"
                                style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px; padding:8px 10px; border-radius:12px; background:var(--cream); margin-bottom:8px;"
                            >
                                <div style="font-size:0.86rem; flex:1;">
                                    <strong>{{ $comment->user?->name ?? 'Usuario' }}</strong>
                                    @if ($comment->is_anonymous)
                                        <span class="badge badge-draft" style="margin-left:4px;">Anónimo</span>
                                    @endif
                                    <span style="font-size:0.75rem; color:var(--muted); margin-left:6px;">
                                        {{ $comment->created_at?->format('Y-m-d H:i') }}
                                    </span>
                                    <div style="margin-top:3px; color:var(--ink);">{{ $comment->content }}</div>
                                </div>
                                <form
                                    method="POST"
                                    action="{{ route('admin.community.comments.destroy', $comment) }}"
                                    style="margin:0;"
                                    onsubmit="return confirm('¿Seguro que deseas eliminar este comentario?');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        id="btn-delete-comment-{{ $comment->id }}"
                                        data-testid="btn-delete-comment-{{ $comment->id }}"
                                        class="btn btn-danger btn-sm"
                                    >
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @empty
            <p style="color:var(--muted); text-align:center; padding:24px 0;">
                No hay publicaciones que coincidan con este filtro.
            </p>
        @endforelse
    </div>

    <div class="card">
        <h2 style="margin:0 0 14px; font-size:1.15rem;">Comentarios recientes (vista rápida)</h2>
        <div class="table-wrap">
            <table id="recent-comments-table" data-testid="recent-comments-table">
                <thead>
                    <tr>
                        <th>Autor</th>
                        <th>Comentario</th>
                        <th>Publicación</th>
                        <th>Fecha</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentComments as $comment)
                        <tr data-testid="recent-comment-row-{{ $comment->id }}">
                            <td>
                                <div style="font-weight:700;">{{ $comment->user?->name ?? 'Usuario' }}</div>
                                @if ($comment->is_anonymous)
                                    <span class="badge badge-draft">Anónimo</span>
                                @endif
                            </td>
                            <td style="max-width:340px;">{{ \Illuminate\Support\Str::limit($comment->content, 160) }}</td>
                            <td style="max-width:220px; color:var(--muted); font-size:0.84rem;">
                                {{ \Illuminate\Support\Str::limit($comment->post?->title ?: ($comment->post?->content ?? 'Publicación'), 70) }}
                            </td>
                            <td style="white-space:nowrap; font-size:0.82rem; color:var(--muted);">
                                {{ $comment->created_at?->format('Y-m-d H:i') }}
                            </td>
                            <td>
                                <form
                                    method="POST"
                                    action="{{ route('admin.community.comments.destroy', $comment) }}"
                                    style="margin:0;"
                                    onsubmit="return confirm('¿Seguro que deseas eliminar este comentario?');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        data-testid="btn-delete-recent-comment-{{ $comment->id }}"
                                        class="btn btn-danger btn-sm"
                                    >
                                        Eliminar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center; color:var(--muted); padding:20px;">
                                Todavía no hay comentarios registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

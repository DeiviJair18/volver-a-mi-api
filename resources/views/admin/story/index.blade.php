@extends('admin.layouts.app')

@section('title', 'Mi Historia (Librito)')

@section('content')
    <div style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-bottom:20px;">
        <div>
            <h1 style="margin:0; font-size:1.7rem;">Mi Historia (Librito)</h1>
            <p style="margin:4px 0 0; color:var(--muted);">
                Gestiona los capítulos ordenados del librito interactivo y sus citas destacadas.
            </p>
        </div>
        <a href="{{ route('admin.story.create') }}" id="btn-create-chapter" data-testid="btn-create-chapter" class="btn btn-primary">
            + Nuevo capítulo
        </a>
    </div>

    <div class="stats-grid">
        <div class="stat-card dark">
            <div class="stat-label">Capítulos totales</div>
            <div class="stat-value" data-testid="stat-chapters-total">{{ $stats['total'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Publicados en el librito</div>
            <div class="stat-value" style="color:var(--indigo);" data-testid="stat-chapters-published">{{ $stats['published'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Con cita destacada</div>
            <div class="stat-value" style="color:#C2592A;" data-testid="stat-chapters-quotes">{{ $stats['quotes'] }}</div>
        </div>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table id="story-chapters-table" data-testid="story-chapters-table">
                <thead>
                    <tr>
                        <th style="width:84px;">Cap.</th>
                        <th>Título y cita destacada</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($chapters as $chapter)
                        <tr id="chapter-row-{{ $chapter->id }}" data-testid="chapter-row-{{ $chapter->id }}">
                            <td>
                                <span class="badge badge-story" style="font-size:0.84rem;">#{{ $chapter->chapter_number }}</span>
                            </td>
                            <td>
                                <div style="font-weight:700; color:var(--ink);">{{ $chapter->title }}</div>
                                @if ($chapter->highlight_quote)
                                    <div style="font-size:0.83rem; color:#571F00; background:var(--peach-soft); padding:4px 10px; border-radius:10px; margin-top:6px; display:inline-block;">
                                        {{ \Illuminate\Support\Str::limit($chapter->highlight_quote, 110) }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if ($chapter->is_published)
                                    <span class="badge badge-published" data-testid="badge-chapter-status-{{ $chapter->id }}">Publicado</span>
                                @else
                                    <span class="badge badge-draft" data-testid="badge-chapter-status-{{ $chapter->id }}">Borrador</span>
                                @endif
                            </td>
                            <td>
                                <div class="actions-row">
                                    <a
                                        href="{{ route('admin.story.edit', $chapter) }}"
                                        id="btn-edit-chapter-{{ $chapter->id }}"
                                        data-testid="btn-edit-chapter-{{ $chapter->id }}"
                                        class="btn btn-secondary btn-sm"
                                    >
                                        Editar
                                    </a>
                                    <form method="POST" action="{{ route('admin.story.toggle-publish', $chapter) }}" style="margin:0;">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            id="btn-toggle-chapter-{{ $chapter->id }}"
                                            data-testid="btn-toggle-chapter-{{ $chapter->id }}"
                                            class="btn btn-lime btn-sm"
                                        >
                                            {{ $chapter->is_published ? 'Ocultar' : 'Publicar' }}
                                        </button>
                                    </form>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.story.destroy', $chapter) }}"
                                        style="margin:0;"
                                        onsubmit="return confirm('¿Seguro que deseas eliminar este capítulo?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            id="btn-delete-chapter-{{ $chapter->id }}"
                                            data-testid="btn-delete-chapter-{{ $chapter->id }}"
                                            class="btn btn-danger btn-sm"
                                        >
                                            Eliminar
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align:center; padding:36px; color:var(--muted);" data-testid="empty-chapters-list">
                                Todavía no hay capítulos cargados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

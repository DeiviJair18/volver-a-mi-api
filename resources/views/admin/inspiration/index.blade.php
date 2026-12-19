@extends('admin.layouts.app')

@section('title', 'Canales y Videos')

@section('content')
    <div style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-bottom:20px;">
        <div>
            <h1 style="margin:0; font-size:1.7rem;">Canales y Videos</h1>
            <p style="margin:4px 0 0; color:var(--muted);">
                Pega enlaces de YouTube, TikTok, Instagram, Spotify u otras redes y obtén título y miniatura automáticamente.
            </p>
        </div>
        <a href="{{ route('admin.inspiration.create') }}" id="btn-create-inspiration" data-testid="btn-create-inspiration" class="btn btn-primary">
            + Agregar video o canal
        </a>
    </div>

    <div class="stats-grid">
        <div class="stat-card dark">
            <div class="stat-label">Total recursos</div>
            <div class="stat-value" data-testid="stat-total">{{ $stats['total'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Publicados en la app</div>
            <div class="stat-value" style="color:var(--indigo);" data-testid="stat-published">{{ $stats['published'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Destacados</div>
            <div class="stat-value" style="color:#C2592A;" data-testid="stat-featured">{{ $stats['featured'] }}</div>
        </div>
    </div>

    <div class="card">
        <form id="inspiration-filter-form" data-testid="inspiration-filter-form" method="GET" action="{{ route('admin.inspiration.index') }}" class="filter-bar">
            <div class="form-group">
                <label for="filter-type">Tipo</label>
                <select id="filter-type" name="type" data-testid="filter-type">
                    <option value="">Videos y Canales</option>
                    <option value="video" @selected($selectedType === 'video')>Solo Videos</option>
                    <option value="channel" @selected($selectedType === 'channel')>Solo Canales</option>
                </select>
            </div>
            <div class="form-group">
                <label for="filter-status">Estado</label>
                <select id="filter-status" name="status" data-testid="filter-status">
                    <option value="">Todos los estados</option>
                    <option value="published" @selected($selectedStatus === 'published')>Publicados</option>
                    <option value="draft" @selected($selectedStatus === 'draft')>Borradores</option>
                </select>
            </div>
            <button type="submit" id="btn-apply-filters" data-testid="btn-apply-filters" class="btn btn-secondary">
                Filtrar
            </button>
            @if ($selectedType !== '' || $selectedStatus !== '')
                <a href="{{ route('admin.inspiration.index') }}" id="btn-clear-filters" data-testid="btn-clear-filters" class="btn btn-secondary">
                    Limpiar
                </a>
            @endif
        </form>

        <div class="table-wrap">
            <table id="inspiration-table" data-testid="inspiration-table">
                <thead>
                    <tr>
                        <th>Recurso</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Orden</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr id="inspiration-row-{{ $item->id }}" data-testid="inspiration-row-{{ $item->id }}">
                            <td>
                                <div style="display:flex; align-items:center; gap:12px;">
                                    @if ($item->thumbnail_url)
                                        <img
                                            src="{{ $item->thumbnail_url }}"
                                            alt="{{ $item->title }}"
                                            style="width:68px; height:42px; object-fit:cover; border-radius:10px; border:1px solid var(--border); flex-shrink:0;"
                                        >
                                    @else
                                        <div style="width:68px; height:42px; border-radius:10px; background:var(--lilac-soft); display:flex; align-items:center; justify-content:center; color:var(--indigo); font-weight:700; font-size:0.75rem; flex-shrink:0;">
                                            {{ $item->type === 'channel' ? 'CANAL' : 'VIDEO' }}
                                        </div>
                                    @endif
                                    <div>
                                        <div style="font-weight:700; color:var(--ink);">{{ $item->title }}</div>
                                        @if ($item->url)
                                            <a href="{{ $item->url }}" target="_blank" rel="noopener" style="font-size:0.8rem; color:var(--indigo); text-decoration:none;">
                                                {{ \Illuminate\Support\Str::limit($item->url, 55) }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if ($item->type === 'video')
                                    <span class="badge badge-video">Video</span>
                                @else
                                    <span class="badge badge-channel">Canal</span>
                                @endif
                            </td>
                            <td>
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    @if ($item->is_published)
                                        <span class="badge badge-published" data-testid="badge-status-{{ $item->id }}">Publicado</span>
                                    @else
                                        <span class="badge badge-draft" data-testid="badge-status-{{ $item->id }}">Borrador</span>
                                    @endif
                                    @if ($item->is_featured)
                                        <span class="badge badge-featured" data-testid="badge-featured-{{ $item->id }}">★ Destacado</span>
                                    @endif
                                </div>
                            </td>
                            <td style="font-weight:600; color:var(--muted);">{{ $item->sort_order }}</td>
                            <td>
                                <div class="actions-row">
                                    <a
                                        href="{{ route('admin.inspiration.edit', $item) }}"
                                        id="btn-edit-{{ $item->id }}"
                                        data-testid="btn-edit-{{ $item->id }}"
                                        class="btn btn-secondary btn-sm"
                                    >
                                        Editar
                                    </a>

                                    <form method="POST" action="{{ route('admin.inspiration.toggle-publish', $item) }}" style="margin:0;">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            id="btn-toggle-publish-{{ $item->id }}"
                                            data-testid="btn-toggle-publish-{{ $item->id }}"
                                            class="btn btn-lime btn-sm"
                                        >
                                            {{ $item->is_published ? 'Ocultar' : 'Publicar' }}
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.inspiration.destroy', $item) }}"
                                        style="margin:0;"
                                        onsubmit="return confirm('¿Seguro que deseas eliminar este recurso?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            id="btn-delete-{{ $item->id }}"
                                            data-testid="btn-delete-{{ $item->id }}"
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
                            <td colspan="5" style="text-align:center; padding:36px; color:var(--muted);" data-testid="empty-inspiration-list">
                                No hay videos ni canales con los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

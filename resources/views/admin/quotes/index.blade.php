@extends('admin.layouts.app')

@section('title', 'Contenido del día')

@section('content')
    <div style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-bottom:20px;">
        <div>
            <h1 style="margin:0; font-size:1.7rem;">Contenido del día</h1>
            <p style="margin:4px 0 0; color:var(--muted);">
                Publica frases, lecciones y videos/posts de TikTok, Instagram o YouTube para una fecha específica. Solo aparecen en Inicio durante ese día; al día siguiente desaparecen automáticamente.
            </p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="{{ route('admin.quotes.create', ['type' => 'media']) }}" id="btn-create-daily-media" data-testid="btn-create-daily-media" class="btn btn-lime">
                + Video / Post de hoy
            </a>
            <a href="{{ route('admin.quotes.create') }}" id="btn-create-quote" data-testid="btn-create-quote" class="btn btn-primary">
                + Nueva frase o lección
            </a>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card dark">
            <div class="stat-label">Total histórico</div>
            <div class="stat-value" data-testid="stat-quotes-total">{{ $stats['total'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Frases para hoy</div>
            <div class="stat-value" style="color:var(--indigo);" data-testid="stat-quotes-active">{{ $stats['quotes'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Lecciones para hoy</div>
            <div class="stat-value" style="color:#C2592A;" data-testid="stat-lessons-active">{{ $stats['lessons'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Videos / Posts hoy</div>
            <div class="stat-value" style="color:#0B4F4A;" data-testid="stat-media-today">{{ $stats['media'] }}</div>
        </div>
    </div>

    <div class="card">
        <form id="quotes-filter-form" data-testid="quotes-filter-form" method="GET" action="{{ route('admin.quotes.index') }}" class="filter-bar">
            <div class="form-group">
                <label for="filter-quote-type">Tipo</label>
                <select id="filter-quote-type" name="type" data-testid="filter-quote-type">
                    <option value="">Todo el contenido diario</option>
                    <option value="quote" @selected($selectedType === 'quote')>Solo Frases del día</option>
                    <option value="lesson" @selected($selectedType === 'lesson')>Solo Lecciones</option>
                    <option value="media" @selected($selectedType === 'media')>Solo Videos / Posts del día</option>
                </select>
            </div>
            <div class="form-group">
                <label for="filter-quote-status">Estado</label>
                <select id="filter-quote-status" name="status" data-testid="filter-quote-status">
                    <option value="">Todos</option>
                    <option value="active" @selected($selectedStatus === 'active')>Activos</option>
                    <option value="inactive" @selected($selectedStatus === 'inactive')>Inactivos</option>
                </select>
            </div>
            <button type="submit" id="btn-apply-quote-filters" data-testid="btn-apply-quote-filters" class="btn btn-secondary">
                Filtrar
            </button>
            @if ($selectedType !== '' || $selectedStatus !== '')
                <a href="{{ route('admin.quotes.index') }}" id="btn-clear-quote-filters" data-testid="btn-clear-quote-filters" class="btn btn-secondary">
                    Limpiar
                </a>
            @endif
        </form>

        <div class="table-wrap">
            <table id="quotes-table" data-testid="quotes-table">
                <thead>
                    <tr>
                        <th>Contenido</th>
                        <th>Tipo</th>
                        <th>Fecha visible</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        @php
                            $dateStr = $item->publish_date?->format('Y-m-d');
                            $isToday = $dateStr === $today;
                            $isPast = $dateStr !== null && $dateStr < $today;
                        @endphp
                        <tr id="quote-row-{{ $item->id }}" data-testid="quote-row-{{ $item->id }}">
                            <td>
                                <div style="display:flex; align-items:center; gap:12px;">
                                    @if ($item->type === 'media' && $item->thumbnail_url)
                                        <img
                                            src="{{ $item->thumbnail_url }}"
                                            alt=""
                                            style="width:56px; height:42px; border-radius:10px; object-fit:cover; border:1px solid var(--border); flex-shrink:0;"
                                        >
                                    @endif
                                    <div>
                                        @if ($item->title)
                                            <div style="font-weight:700; color:var(--ink);">{{ $item->title }}</div>
                                        @endif
                                        @if ($item->type === 'media' && $item->url)
                                            <div style="font-size:0.8rem; color:var(--indigo); word-break:break-all; margin-top:2px;">
                                                {{ \Illuminate\Support\Str::limit($item->url, 72) }}
                                            </div>
                                        @endif
                                        @if ($item->content)
                                            <div style="font-size:0.86rem; color:var(--muted); margin-top:2px;">
                                                {{ \Illuminate\Support\Str::limit($item->content, 110) }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if ($item->type === 'quote')
                                    <span class="badge badge-video">Frase del día</span>
                                @elseif ($item->type === 'lesson')
                                    <span class="badge badge-story">Lección</span>
                                @else
                                    <span class="badge badge-channel">Video / Post del día</span>
                                @endif
                            </td>
                            <td style="font-weight:600; color:var(--muted); white-space:nowrap;">
                                <div>{{ $dateStr ?? 'Sin fecha' }}</div>
                                @if ($isToday)
                                    <span class="badge badge-published" style="margin-top:4px;">Visible hoy</span>
                                @elseif ($isPast)
                                    <span class="badge badge-draft" style="margin-top:4px;">Ya pasó</span>
                                @elseif ($dateStr !== null)
                                    <span class="badge badge-story" style="margin-top:4px;">Programado</span>
                                @endif
                            </td>
                            <td>
                                @if ($item->is_active)
                                    <span class="badge badge-published" data-testid="badge-quote-status-{{ $item->id }}">Activo</span>
                                @else
                                    <span class="badge badge-draft" data-testid="badge-quote-status-{{ $item->id }}">Inactivo</span>
                                @endif
                            </td>
                            <td>
                                <div class="actions-row">
                                    <a
                                        href="{{ route('admin.quotes.edit', $item) }}"
                                        id="btn-edit-quote-{{ $item->id }}"
                                        data-testid="btn-edit-quote-{{ $item->id }}"
                                        class="btn btn-secondary btn-sm"
                                    >
                                        Editar
                                    </a>
                                    <form method="POST" action="{{ route('admin.quotes.toggle-active', $item) }}" style="margin:0;">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            id="btn-toggle-quote-{{ $item->id }}"
                                            data-testid="btn-toggle-quote-{{ $item->id }}"
                                            class="btn btn-lime btn-sm"
                                        >
                                            {{ $item->is_active ? 'Desactivar' : 'Activar' }}
                                        </button>
                                    </form>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.quotes.destroy', $item) }}"
                                        style="margin:0;"
                                        onsubmit="return confirm('¿Seguro que deseas eliminar este registro?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            id="btn-delete-quote-{{ $item->id }}"
                                            data-testid="btn-delete-quote-{{ $item->id }}"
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
                            <td colspan="5" style="text-align:center; padding:36px; color:var(--muted);" data-testid="empty-quotes-list">
                                Todavía no hay contenido diario registrado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

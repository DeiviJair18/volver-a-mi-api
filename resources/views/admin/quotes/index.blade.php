@extends('admin.layouts.app')

@section('title', 'Frases y Lecciones')

@section('content')
    <div style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-bottom:20px;">
        <div>
            <h1 style="margin:0; font-size:1.7rem;">Frases y Lecciones</h1>
            <p style="margin:4px 0 0; color:var(--muted);">
                Programa una frase del día (tiene prioridad sobre la IA en esa fecha) o publica lecciones para la app.
            </p>
        </div>
        <a href="{{ route('admin.quotes.create') }}" id="btn-create-quote" data-testid="btn-create-quote" class="btn btn-primary">
            + Nueva frase o lección
        </a>
    </div>

    <div class="stats-grid">
        <div class="stat-card dark">
            <div class="stat-label">Total registros</div>
            <div class="stat-value" data-testid="stat-quotes-total">{{ $stats['total'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Frases activas</div>
            <div class="stat-value" style="color:var(--indigo);" data-testid="stat-quotes-active">{{ $stats['quotes'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Lecciones activas</div>
            <div class="stat-value" style="color:#C2592A;" data-testid="stat-lessons-active">{{ $stats['lessons'] }}</div>
        </div>
    </div>

    <div class="card">
        <form id="quotes-filter-form" data-testid="quotes-filter-form" method="GET" action="{{ route('admin.quotes.index') }}" class="filter-bar">
            <div class="form-group">
                <label for="filter-quote-type">Tipo</label>
                <select id="filter-quote-type" name="type" data-testid="filter-quote-type">
                    <option value="">Frases y Lecciones</option>
                    <option value="quote" @selected($selectedType === 'quote')>Solo Frases</option>
                    <option value="lesson" @selected($selectedType === 'lesson')>Solo Lecciones</option>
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
                        <th>Fecha</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr id="quote-row-{{ $item->id }}" data-testid="quote-row-{{ $item->id }}">
                            <td>
                                @if ($item->title)
                                    <div style="font-weight:700; color:var(--ink);">{{ $item->title }}</div>
                                @endif
                                <div style="font-size:0.88rem; color:var(--muted); margin-top:2px;">
                                    {{ \Illuminate\Support\Str::limit($item->content, 120) }}
                                </div>
                            </td>
                            <td>
                                @if ($item->type === 'quote')
                                    <span class="badge badge-video">Frase del día</span>
                                @else
                                    <span class="badge badge-story">Lección</span>
                                @endif
                            </td>
                            <td style="font-weight:600; color:var(--muted); white-space:nowrap;">
                                {{ $item->publish_date?->format('Y-m-d') ?? 'Sin fecha' }}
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
                                Todavía no hay frases ni lecciones registradas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

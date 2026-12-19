@extends('admin.layouts.app')

@section('title', 'Editar contenido')

@section('content')
    <div style="margin-bottom:20px;">
        <a href="{{ route('admin.inspiration.index') }}" class="btn btn-secondary btn-sm" style="margin-bottom:12px;">
            ← Volver a Canales y Videos
        </a>
        <h1 style="margin:0; font-size:1.65rem;">Editar video o canal</h1>
        <p style="margin:4px 0 0; color:var(--muted);">
            Actualiza el enlace, título, miniatura o visibilidad en la app móvil.
        </p>
    </div>

    <div class="card">
        <form id="inspiration-form" data-testid="inspiration-form" method="POST" action="{{ route('admin.inspiration.update', $item) }}">
            @csrf
            @method('PUT')
            @include('admin.inspiration._form', ['submitLabel' => 'Actualizar contenido'])
        </form>
    </div>
@endsection

@extends('admin.layouts.app')

@section('title', 'Editar capítulo')

@section('content')
    <div style="margin-bottom:20px;">
        <a href="{{ route('admin.story.index') }}" class="btn btn-secondary btn-sm" style="margin-bottom:12px;">
            ← Volver a Historia del creador
        </a>
        <h1 style="margin:0; font-size:1.65rem;">Editar capítulo #{{ $chapter->chapter_number }}</h1>
        <p style="margin:4px 0 0; color:var(--muted);">
            Actualiza el texto, la cita destacada o la visibilidad de este capítulo.
        </p>
    </div>

    <div class="card">
        <form id="story-chapter-form" data-testid="story-chapter-form" method="POST" action="{{ route('admin.story.update', $chapter) }}">
            @csrf
            @method('PUT')
            @include('admin.story._form', ['submitLabel' => 'Actualizar capítulo'])
        </form>
    </div>
@endsection

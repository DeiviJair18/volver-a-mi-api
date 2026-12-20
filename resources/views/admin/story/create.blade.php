@extends('admin.layouts.app')

@section('title', 'Nuevo capítulo')

@section('content')
    <div style="margin-bottom:20px;">
        <a href="{{ route('admin.story.index') }}" class="btn btn-secondary btn-sm" style="margin-bottom:12px;">
            ← Volver a Historia del creador
        </a>
        <h1 style="margin:0; font-size:1.65rem;">Nuevo capítulo</h1>
        <p style="margin:4px 0 0; color:var(--muted);">
            Agrega un nuevo capítulo al librito interactivo de Volver a Mí.
        </p>
    </div>

    <div class="card">
        <form id="story-chapter-form" data-testid="story-chapter-form" method="POST" action="{{ route('admin.story.store') }}">
            @csrf
            @include('admin.story._form', ['submitLabel' => 'Guardar capítulo'])
        </form>
    </div>
@endsection

@extends('admin.layouts.app')

@section('title', 'Nuevo contenido')

@section('content')
    <div style="margin-bottom:20px;">
        <a href="{{ route('admin.inspiration.index') }}" class="btn btn-secondary btn-sm" style="margin-bottom:12px;">
            ← Volver a Canales y Videos
        </a>
        <h1 style="margin:0; font-size:1.65rem;">Agregar video, TikTok o canal</h1>
        <p style="margin:4px 0 0; color:var(--muted);">
            Pega un enlace de YouTube, TikTok, Instagram, Spotify u otra red y usa «Obtener datos» para autocompletar.
        </p>
    </div>

    <div class="card">
        <form id="inspiration-form" data-testid="inspiration-form" method="POST" action="{{ route('admin.inspiration.store') }}">
            @csrf
            @include('admin.inspiration._form', ['submitLabel' => 'Guardar contenido'])
        </form>
    </div>
@endsection

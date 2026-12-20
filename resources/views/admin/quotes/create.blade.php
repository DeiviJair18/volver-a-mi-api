@extends('admin.layouts.app')

@section('title', 'Nuevo contenido del día')

@section('content')
    <div style="margin-bottom:20px;">
        <a href="{{ route('admin.quotes.index') }}" class="btn btn-secondary btn-sm" style="margin-bottom:12px;">
            ← Volver a Contenido del día
        </a>
        <h1 style="margin:0; font-size:1.65rem;">Nuevo contenido del día</h1>
        <p style="margin:4px 0 0; color:var(--muted);">
            Todo lo que publiques aquí (frase, lección o video/post de TikTok, Instagram o YouTube) solo aparecerá en Inicio durante la fecha elegida.
        </p>
    </div>

    <div class="card">
        <form id="admin-quote-form" data-testid="admin-quote-form" method="POST" action="{{ route('admin.quotes.store') }}">
            @csrf
            @include('admin.quotes._form', ['submitLabel' => 'Publicar para esta fecha'])
        </form>
    </div>
@endsection

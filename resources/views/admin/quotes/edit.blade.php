@extends('admin.layouts.app')

@section('title', 'Editar frase o lección')

@section('content')
    <div style="margin-bottom:20px;">
        <a href="{{ route('admin.quotes.index') }}" class="btn btn-secondary btn-sm" style="margin-bottom:12px;">
            ← Volver a Frases y Lecciones
        </a>
        <h1 style="margin:0; font-size:1.65rem;">Editar frase o lección</h1>
        <p style="margin:4px 0 0; color:var(--muted);">
            Actualiza el texto, la fecha de publicación o su estado activo.
        </p>
    </div>

    <div class="card">
        <form id="admin-quote-form" data-testid="admin-quote-form" method="POST" action="{{ route('admin.quotes.update', $quote) }}">
            @csrf
            @method('PUT')
            @include('admin.quotes._form', ['submitLabel' => 'Actualizar'])
        </form>
    </div>
@endsection

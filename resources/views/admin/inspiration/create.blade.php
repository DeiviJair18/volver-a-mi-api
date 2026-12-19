@extends('admin.layouts.app')

@section('title', 'Nuevo contenido')

@section('content')
    <div style="margin-bottom:20px;">
        <a href="{{ route('admin.inspiration.index') }}" class="btn btn-secondary btn-sm" style="margin-bottom:12px;">
            ← Volver al listado
        </a>
        <h1 style="margin:0; font-size:1.65rem;">Nuevo contenido de inspiración</h1>
        <p style="margin:4px 0 0; color:var(--muted);">
            Agrega tu historia personal, un video de apoyo o un canal recomendado.
        </p>
    </div>

    <div class="card">
        <form id="inspiration-form" data-testid="inspiration-form" method="POST" action="{{ route('admin.inspiration.store') }}">
            @csrf
            @include('admin.inspiration._form', ['submitLabel' => 'Guardar contenido'])
        </form>
    </div>
@endsection

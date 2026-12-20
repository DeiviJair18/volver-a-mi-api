@extends('admin.layouts.app')

@section('title', 'Nueva frase o lección')

@section('content')
    <div style="margin-bottom:20px;">
        <a href="{{ route('admin.quotes.index') }}" class="btn btn-secondary btn-sm" style="margin-bottom:12px;">
            ← Volver a Frases y Lecciones
        </a>
        <h1 style="margin:0; font-size:1.65rem;">Nueva frase o lección</h1>
        <p style="margin:4px 0 0; color:var(--muted);">
            Si eliges «Frase del día» y pones la fecha de hoy, se mostrará en el Inicio con prioridad sobre la IA.
        </p>
    </div>

    <div class="card">
        <form id="admin-quote-form" data-testid="admin-quote-form" method="POST" action="{{ route('admin.quotes.store') }}">
            @csrf
            @include('admin.quotes._form', ['submitLabel' => 'Guardar'])
        </form>
    </div>
@endsection

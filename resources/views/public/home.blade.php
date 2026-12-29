@extends('layouts.public')

@section('title', 'Volver a Mí — Tu espacio seguro para empezar de nuevo')
@section('description', 'Volver a Mí es una app de acompañamiento emocional tras una ruptura amorosa: calma diaria, Pausa SOS, retos personalizados y comunidad respetuosa.')

@section('content')
    <section class="card">
        <span class="badge badge-lime">Bienestar emocional · Android</span>
        <h1>Tu espacio seguro para sanar y volver a elegirte</h1>
        <p>
            <strong>Volver a Mí</strong> te acompaña día a día después de una ruptura amorosa con herramientas serenas,
            privadas y prácticas para cuidar tu mente sin presiones ni juicios.
        </p>

        <div class="feature-grid">
            <div class="feature-item">
                <h3>Acompañante IA contextual</h3>
                <p>Conversaciones cercanas y empáticas adaptadas a tu proceso, sin reemplazar la atención profesional.</p>
            </div>
            <div class="feature-item">
                <h3>Pausa SOS y Carta privada</h3>
                <p>Respiración guiada antes de actuar desde el impulso y un espacio local cifrado para soltar lo que sientes.</p>
            </div>
            <div class="feature-item">
                <h3>Retos y calma diaria</h3>
                <p>Seguimiento emocional, mensajes diarios, retos adaptados a tu historia y una comunidad respetuosa.</p>
            </div>
        </div>

        <div class="btn-row">
            <a href="{{ url('/privacidad') }}" class="btn btn-primary">Ver Política de Privacidad</a>
            <a href="{{ url('/eliminar-cuenta') }}" class="btn btn-secondary">Eliminar cuenta y datos</a>
        </div>
    </section>

    <section class="card">
        <h2>Transparencia y contacto</h2>
        <p>
            Respetamos profundamente tu privacidad y la sensibilidad de tu historia. Si tienes preguntas sobre la aplicación,
            tus datos o soporte técnico, puedes escribirnos directamente a
            <a href="mailto:jairferrerpajilla@gmail.com">jairferrerpajilla@gmail.com</a>.
        </p>
    </section>
@endsection

@extends('layouts.public')

@section('title', 'Eliminación de Cuenta y Datos — Volver a Mí')
@section('description', 'Instrucciones claras para eliminar de forma permanente tu cuenta y todos tus datos asociados en la aplicación Volver a Mí.')

@section('content')
    <article class="card">
        <span class="badge">Solicitud de borrado · Google Play</span>
        <h1>Eliminación de Cuenta y Datos</h1>
        <p>
            En <strong>Volver a Mí</strong> tienes control total sobre tu cuenta. Puedes eliminar tu cuenta y toda la información
            asociada de forma definitiva directamente desde la aplicación o solicitándolo por correo electrónico.
        </p>

        <h2>Opción 1: Eliminar directamente desde la app (inmediato)</h2>
        <ol>
            <li>Abre la aplicación <strong>Volver a Mí</strong> e inicia sesión en tu cuenta.</li>
            <li>Ve a la pestaña <strong>Perfil</strong> en la barra inferior.</li>
            <li>Desliza hasta el final y toca el botón <strong>«Eliminar cuenta»</strong>.</li>
            <li>Confirma la acción en el diálogo de seguridad.</li>
        </ol>
        <p>
            Tu sesión se cerrará al instante y tus datos se eliminarán de forma permanente e inmediata de nuestros servidores y de tu dispositivo.
        </p>

        <h2>Opción 2: Solicitud por correo electrónico (si ya desinstalaste la app)</h2>
        <p>
            Si no tienes acceso a la aplicación en este momento, envía un correo a
            <a href="mailto:jairferrerpajilla@gmail.com?subject=Solicitud%20de%20eliminaci%C3%B3n%20de%20cuenta%20-%20Volver%20a%20M%C3%AD"><strong>jairferrerpajilla@gmail.com</strong></a>
            desde la misma dirección de correo con la que te registraste indicando:
        </p>
        <ul>
            <li><strong>Asunto:</strong> Solicitud de eliminación de cuenta — Volver a Mí</li>
            <li><strong>Mensaje:</strong> Correo electrónico registrado en tu cuenta (y confirmación de que deseas eliminarla).</li>
        </ul>

        <h2>¿Qué datos se eliminan de forma permanente?</h2>
        <ul>
            <li>Tu cuenta de usuario (nombre, correo electrónico, contraseña cifrada y vínculo con Google).</li>
            <li>Tu foto de perfil almacenada en nuestros servidores.</li>
            <li>Tu contexto emocional actual y todas tus etapas anteriores archivadas.</li>
            <li>Tus registros de estado de ánimo (<em>check-ins</em>), mensajes diarios y retos personalizados.</li>
            <li>Todas tus conversaciones y mensajes con el acompañante IA.</li>
            <li>Tus publicaciones, comentarios, reacciones y reportes en la comunidad.</li>
        </ul>

        <div class="callout callout-warn">
            <p>
                <strong>Sin eliminación parcial:</strong> por seguridad y coherencia con tu privacidad, al solicitar la eliminación
                de cuenta se borran <strong>todos</strong> los datos asociados de forma integral e irreversible. No retenemos copias
                de tu historia emocional ni de tus chats después de completar el borrado.
            </p>
        </div>

        <h2>Plazo estimado de atención</h2>
        <ul>
            <li><strong>Desde la app:</strong> inmediato (en segundos).</li>
            <li><strong>Por correo electrónico:</strong> verificaremos la titularidad de la cuenta y completaremos el borrado en un plazo estimado de <strong>hasta 7 días hábiles</strong>, enviándote confirmación al finalizar.</li>
        </ul>

        <div class="btn-row">
            <a href="mailto:jairferrerpajilla@gmail.com?subject=Solicitud%20de%20eliminaci%C3%B3n%20de%20cuenta%20-%20Volver%20a%20M%C3%AD" class="btn btn-primary">
                Solicitar eliminación por correo
            </a>
            <a href="{{ url('/privacidad') }}" class="btn btn-secondary">
                Leer Política de Privacidad
            </a>
        </div>
    </article>
@endsection

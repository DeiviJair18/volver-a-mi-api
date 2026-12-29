@extends('layouts.public')

@section('title', 'Política de Privacidad — Volver a Mí')
@section('description', 'Conoce cómo Volver a Mí recopila, protege y utiliza tus datos personales, así como tus derechos de privacidad y eliminación.')

@section('content')
    <article class="card">
        <span class="badge">Documento oficial · Google Play</span>
        <h1>Política de Privacidad de Volver a Mí</h1>
        <p><strong>Última actualización:</strong> 28 de diciembre de 2026</p>
        <p>
            En <strong>Volver a Mí</strong> entendemos que atraviesas un momento personal y sensible. Esta Política de Privacidad
            explica de manera clara qué datos recopilamos, cómo los protegemos y qué control tienes sobre tu información.
        </p>

        <h2>1. Datos que recopilamos</h2>
        <ul>
            <li><strong>Datos de cuenta e identificación:</strong> nombre o apodo, correo electrónico, identificador interno de usuario y, si eliges iniciar sesión con Google, tu identificador de Google (<em>Google ID</em>) y foto de perfil asociada.</li>
            <li><strong>Información de perfil y bienestar (opcional):</strong> edad, género, tiempo transcurrido desde la ruptura, fecha de inicio de tu proceso, foto de perfil subida por ti, estados de ánimo diarios (<em>check-ins</em>) y tu contexto emocional.</li>
            <li><strong>Conversaciones con el acompañante IA:</strong> los mensajes que envías al chat de apoyo para brindarte respuestas acordes a tu etapa.</li>
            <li><strong>Comunidad (opcional):</strong> publicaciones, comentarios y reacciones que decidas compartir voluntariamente (con opción de publicación anónima frente a otros usuarios).</li>
            <li><strong>Datos solo en tu dispositivo:</strong> las entradas de <em>«Carta que no se envía»</em> y preferencias locales (como recordatorio diario o vibración suave) se almacenan únicamente en tu teléfono y no se envían a nuestros servidores.</li>
        </ul>

        <h2>2. Finalidad del uso de los datos</h2>
        <ul>
            <li>Crear y autenticar tu cuenta de manera segura.</li>
            <li>Personalizar tu experiencia diaria (contador de proceso, mensajes de acompañamiento, retos emocionales adaptados a tu contexto y chat contextual).</li>
            <li>Habilitar la participación segura y moderada en la comunidad.</li>
            <li>Mantener la estabilidad técnica, seguridad y prevención de abusos en la plataforma.</li>
        </ul>

        <h2>3. Seguridad y cifrado</h2>
        <p>
            Toda la comunicación entre la aplicación móvil y nuestros servidores viaja cifrada mediante <strong>HTTPS (TLS)</strong>.
            Además, los relatos personales, resúmenes de contexto emocional, notas de estado de ánimo y mensajes del chat de apoyo
            se almacenan cifrados en nuestra base de datos.
        </p>

        <h2>4. Uso de Inteligencia Artificial y proveedores externos</h2>
        <p>
            Para generar las respuestas del acompañante IA y los retos emocionales personalizados, enviamos el contexto necesario
            de forma cifrada a un proveedor externo de modelos de lenguaje (actualmente infraestructura compatible con API de Groq).
            Esta información se utiliza únicamente para generar tu respuesta dentro de la app y <strong>no se vende ni se comparte con fines publicitarios</strong>.
            El acompañante IA es una herramienta de apoyo emocional complementaria y no sustituye atención psicológica ni médica profesional.
        </p>

        <h2>5. No vendemos tus datos</h2>
        <p>
            <strong>Volver a Mí no vende, alquila ni comercializa tus datos personales</strong> a anunciantes ni a terceros intermediarios de datos.
        </p>

        <h2>6. Tus derechos como usuario</h2>
        <p>Puedes ejercer en cualquier momento los siguientes derechos:</p>
        <ul>
            <li>Acceder y actualizar tu contexto emocional, foto de perfil y fecha de inicio directamente desde la sección <strong>Perfil</strong>.</li>
            <li>Eliminar publicaciones propias en la comunidad.</li>
            <li>Solicitar la eliminación completa y permanente de tu cuenta y de todos los datos asociados.</li>
        </ul>

        <div class="callout">
            <strong>¿Deseas eliminar tu cuenta y todos tus datos?</strong>
            <p style="margin:6px 0 0;">
                Consulta los pasos dentro de la app o el método alternativo por correo en nuestra página oficial de
                <a href="{{ url('/eliminar-cuenta') }}"><strong>Eliminación de Cuenta y Datos</strong></a>.
            </p>
        </div>

        <h2>7. Contacto</h2>
        <p>
            Si tienes dudas sobre esta Política de Privacidad o deseas ejercer tus derechos, escríbenos a:
            <a href="mailto:jairferrerpajilla@gmail.com"><strong>jairferrerpajilla@gmail.com</strong></a>.
        </p>
    </article>
@endsection

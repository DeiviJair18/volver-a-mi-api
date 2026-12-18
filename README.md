# Volver a Mí — API REST (Laravel + Sanctum)

Backend API REST para la aplicación móvil **Volver a Mí** (acompañamiento emocional tras una ruptura amorosa con IA contextual, mensajes diarios, check-ins y comunidad anónima/cuidada).

## Requisitos

- PHP 8.3+ (XAMPP)
- Composer
- MySQL / MariaDB (XAMPP en `127.0.0.1:3306`)

## Instalación y puesta en marcha en XAMPP

1. **Inicia MySQL** desde el Panel de Control de XAMPP.
2. **Crea la base de datos** `volver_a_mi` (si no existe):
   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -P 3306 -u root -e "CREATE DATABASE IF NOT EXISTS volver_a_mi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```
3. **Instala dependencias y configura `.env`**:
   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   ```
4. **Verifica las variables de entorno** en `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=volver_a_mi
   DB_USERNAME=root
   DB_PASSWORD=

   AI_PROVIDER=gemini
   AI_API_KEY=
   AI_MODEL=gemini-2.5-flash
   GOOGLE_CLIENT_ID=
   ```
   > Si `AI_API_KEY` queda vacía, `App\Services\AiCompanionService` usa un **modo fallback local** con respuestas empáticas coherentes y personalizadas para pruebas locales y desarrollo en Flutter sin bloqueos.
5. **Ejecuta migraciones y seeders**:
   ```powershell
   php artisan migrate:fresh --seed
   ```
6. **Levanta el servidor local**:
   ```powershell
   php artisan serve
   ```
   - Local / Postman / Flutter Web: `http://127.0.0.1:8000`
   - Emulador Android: `http://10.0.2.2:8000` (ejecuta `php artisan serve --host=0.0.0.0 --port=8000` si conectas desde emulador o red local)

## Usuario QA precargado

| Campo | Valor |
| --- | --- |
| Email | `qa@volverami.local` |
| Contraseña | `Password123!` |
| Estado | Onboarding completado, Día 1 hace 12 días, contexto cifrado, mensaje diario, check-ins y 1 conversación con historial |

También se crean dos usuarios adicionales (`sofia@volverami.local` y `mateo@volverami.local`, contraseña `Password123!`) y 3 publicaciones de comunidad (1 anónima y 2 con nombre), con comentarios y reacciones.

## Endpoints REST

Todas las rutas bajo `/api/*` devuelven siempre JSON con códigos HTTP estándar (`200`, `201`, `401`, `403`, `404`, `422`). Las rutas protegidas requieren cabecera `Authorization: Bearer <token>`.

### Públicos
- `GET /api/health` — Estado de salud del servicio.
- `POST /api/auth/register` — Registro (`name`, `email`, `password`, `password_confirmation`, `consent_accepted`).
- `POST /api/auth/login` — Inicio de sesión (`email`, `password`).
- `POST /api/auth/google` — Inicio de sesión/registro con Google (`id_token`, `consent_accepted?`).

### Cuenta (`auth:sanctum`)
- `POST /api/auth/logout` — Revoca el token actual.
- `GET /api/auth/me` — Perfil actual (incluye `days_since_start` y `has_onboarding`).
- `DELETE /api/auth/account` — Elimina definitivamente la cuenta y todos sus datos por cascada.

### Onboarding y Contexto Emocional (`auth:sanctum`)
- `POST /api/onboarding` — Analiza `raw_story` con IA, guarda `user_contexts` cifrado y marca `onboarding_completed_at`.
- `GET /api/context` — Obtiene el contexto privado del usuario autenticado.
- `PUT /api/context` — Edita los campos estructurados del contexto.
- `POST /api/journey/start-date` — Guarda o actualiza "Mi Día 1" (`journey_start_date`) y devuelve `days_since_start`.

### Inicio y Progreso Diario (`auth:sanctum`)
- `GET /api/daily-message` — Devuelve o genera el mensaje del día (incluye `day_number`).
- `PATCH /api/daily-message/{id}/favorite` — Alterna `is_favorite`.
- `GET /api/checkins` — Lista últimos check-ins del usuario.
- `POST /api/checkins` — Crea o actualiza el check-in del día (`mood`, `note`).

### Apoyo IA — Chat Contextual (`auth:sanctum`)
- `GET /api/conversations` — Lista conversaciones del usuario con su último mensaje.
- `POST /api/conversations` — Crea una nueva conversación.
- `GET /api/conversations/{id}/messages` — Lista mensajes ordenados (verifica pertenencia, `403` si no corresponde).
- `POST /api/conversations/{id}/messages` — Guarda el mensaje del usuario, genera respuesta contextual con los últimos 12 mensajes + perfil + `user_context` y devuelve ambos.

### Comunidad (`auth:sanctum`)
- `GET /api/posts?scope=all|mine&per_page=15` — Listado paginado con `reactions_count`, `comments_count`, `reacted_by_me` y `is_mine`.
- `POST /api/posts` — Crea publicación (`title?`, `content`, `is_anonymous`).
- `GET /api/posts/{id}` — Detalle con comentarios.
- `DELETE /api/posts/{id}` — Elimina publicación (solo autor, `403` si no).
- `POST /api/posts/{id}/comments` — Comenta publicación (`content`, `is_anonymous`).
- `POST /api/posts/{id}/reactions` — Toggle de reacción (`type`: `support` | `relate`).
- `POST /api/posts/{id}/report` — Registra reporte (`reason`) evitando duplicados por usuario.

> **Privacidad en publicaciones y comentarios anónimos**: Cuando `is_anonymous` es `true`, la API devuelve `author.name = "Anónimo"` y omite por completo `user_id`, `email` y `avatar_url` del autor, usando el booleano `is_mine` para el control de borrado en el frontend.

## Pruebas con Postman

Importa la colección incluida en:
- `docs/volver_a_mi_api.postman_collection.json`

Pasos rápidos:
1. Importa el archivo JSON en Postman.
2. Ejecuta **POST /api/auth/login (Usuario QA)**: el script de prueba guarda automáticamente el token en la variable de colección `{{token}}`.
3. Prueba el resto de endpoints protegidos directamente.

## Tests automatizados

```powershell
php artisan test
```

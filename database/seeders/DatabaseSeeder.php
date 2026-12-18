<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\DailyCheckin;
use App\Models\DailyMessage;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $qaUser = User::create([
            'name' => 'Camila QA',
            'email' => 'qa@volverami.local',
            'password' => 'Password123!',
            'gender' => 'mujer',
            'age' => 28,
            'breakup_timeframe' => '1_a_3_meses',
            'journey_start_date' => now()->subDays(12)->toDateString(),
            'onboarding_completed_at' => now()->subDays(12),
            'consent_accepted_at' => now()->subDays(12),
        ]);

        $qaUser->userContext()->create([
            'raw_story' => 'Terminé una relación de tres años hace casi dos meses. Aunque sé que fue lo más sano para ambos, por las noches me cuesta mucho no revisar sus redes sociales y a veces siento el impulso de escribirle para saber cómo está.',
            'situation' => 'Proceso de duelo tras una ruptura de una relación de 3 años ocurrida hace 1 a 3 meses.',
            'main_difficulty' => 'Sostener el contacto cero durante las noches y manejar la nostalgia sin revisar redes sociales.',
            'recurring_thoughts' => 'Recordar los buenos momentos de la relación y preguntarse cómo será reconstruir la rutina individual.',
            'triggers' => 'Silencio nocturno, revisar Instagram o WhatsApp, fines de semana sin planes.',
            'emotional_need' => 'Acompañamiento sereno sin juicios, recordatorios amables de sus límites y herramientas prácticas de calma.',
            'goal' => 'Recuperar tranquilidad mental, dormir mejor y retomar sus proyectos personales.',
            'ai_summary' => 'Camila transita una ruptura reciente con mucha claridad sobre por qué cerró el ciclo, pero necesita apoyo en los momentos nocturnos de nostalgia para sostener sus límites y reconectar con su bienestar.',
        ]);

        DailyMessage::create([
            'user_id' => $qaUser->id,
            'message' => 'Camila, en este tramo de tu camino recuerda que cada noche en la que eliges cuidarte fortalece tu calma. No necesitas borrar lo vivido para construir un presente más ligero.',
            'message_date' => now()->toDateString(),
            'is_favorite' => true,
        ]);

        DailyCheckin::create([
            'user_id' => $qaUser->id,
            'mood' => 'pensativo',
            'note' => 'Hoy recordé una canción nuestra en el camino al trabajo, pero respiré hondo y seguí con mi día.',
            'checkin_date' => now()->subDay()->toDateString(),
        ]);

        DailyCheckin::create([
            'user_id' => $qaUser->id,
            'mood' => 'en_calma',
            'note' => 'Salí a caminar 30 minutos y me sentí mucho más presente conmigo misma.',
            'checkin_date' => now()->toDateString(),
        ]);

        $conversation = Conversation::create([
            'user_id' => $qaUser->id,
            'title' => 'Noches de nostalgia',
        ]);

        $conversation->messages()->create([
            'role' => 'user',
            'content' => 'Hoy me costó un poco más la tarde y tuve ganas de revisar su perfil, aunque no lo hice.',
        ]);

        $conversation->messages()->create([
            'role' => 'assistant',
            'content' => 'Qué paso tan importante diste al pausar y no revisar su perfil, Camila. Reconocer el impulso sin actuar sobre él demuestra cuánto estás cuidando tu paz. ¿Qué te ayudó hoy a sostener ese límite y qué actividad tranquila te gustaría hacer esta noche?',
        ]);

        $sofia = User::create([
            'name' => 'Sofía Morales',
            'email' => 'sofia@volverami.local',
            'password' => 'Password123!',
            'avatar_url' => 'https://api.dicebear.com/9.x/initials/png?seed=SM',
            'gender' => 'mujer',
            'age' => 31,
            'breakup_timeframe' => '3_a_6_meses',
            'journey_start_date' => now()->subDays(45)->toDateString(),
            'onboarding_completed_at' => now()->subDays(45),
            'consent_accepted_at' => now()->subDays(45),
        ]);

        $mateo = User::create([
            'name' => 'Mateo Ríos',
            'email' => 'mateo@volverami.local',
            'password' => 'Password123!',
            'avatar_url' => 'https://api.dicebear.com/9.x/initials/png?seed=MR',
            'gender' => 'hombre',
            'age' => 26,
            'breakup_timeframe' => 'menos_1_mes',
            'journey_start_date' => now()->subDays(9)->toDateString(),
            'onboarding_completed_at' => now()->subDays(9),
            'consent_accepted_at' => now()->subDays(9),
        ]);

        // Publicación 1: Anónima
        $post1 = Post::create([
            'user_id' => $mateo->id,
            'title' => 'Primera semana sin mirar sus estados',
            'content' => 'Quería compartirlo aunque sea de forma anónima porque nadie cerca entiende cuánto me costaba. Hoy cumplí 7 días sin abrir sus historias y por primera vez me desperté sin ese nudo tan fuerte en el pecho.',
            'is_anonymous' => true,
            'status' => 'active',
        ]);

        $post1->comments()->create([
            'user_id' => $qaUser->id,
            'content' => '¡Es un logro enorme! Los primeros días son los más pesados, pero se nota la diferencia en la paz mental.',
            'is_anonymous' => false,
        ]);

        $post1->comments()->create([
            'user_id' => $sofia->id,
            'content' => 'Me siento muy identificada, silenciar redes fue lo que más me ayudó al inicio. Un abrazo.',
            'is_anonymous' => true,
        ]);

        $post1->reactions()->createMany([
            ['user_id' => $qaUser->id, 'type' => 'support'],
            ['user_id' => $sofia->id, 'type' => 'relate'],
        ]);

        // Publicación 2: Con nombre (Sofía)
        $post2 = Post::create([
            'user_id' => $sofia->id,
            'title' => 'Volví a cocinar solo para mí',
            'content' => 'Durante meses evitaba preparar las recetas que antes hacíamos juntos. Hoy puse música nueva, cociné mi plato favorito y disfruté cenar en calma. Sí se vuelve a sentir bonito estar con una misma.',
            'is_anonymous' => false,
            'status' => 'active',
        ]);

        $post2->comments()->create([
            'user_id' => $mateo->id,
            'content' => 'Leer esto da mucha esperanza. Justo hoy estaba pensando en retomar mis tardes de cocina.',
            'is_anonymous' => false,
        ]);

        $post2->reactions()->createMany([
            ['user_id' => $qaUser->id, 'type' => 'support'],
            ['user_id' => $mateo->id, 'type' => 'support'],
        ]);

        // Publicación 3: Con nombre (QA)
        $post3 = Post::create([
            'user_id' => $qaUser->id,
            'title' => '¿Qué hacen cuando llega el bajón del domingo?',
            'content' => 'Entre semana el trabajo me mantiene enfocada, pero los domingos por la tarde todavía me cuesta llenar el silencio. ¿Qué rutinas sencillas les han funcionado a ustedes?',
            'is_anonymous' => false,
            'status' => 'active',
        ]);

        $post3->comments()->create([
            'user_id' => $sofia->id,
            'content' => 'A mí me funciona salir a caminar con un podcast y dejar preparado algo rico para el lunes. Me quita la sensación de vacío.',
            'is_anonymous' => false,
        ]);

        $post3->reactions()->create([
            'user_id' => $sofia->id,
            'type' => 'relate',
        ]);
    }
}

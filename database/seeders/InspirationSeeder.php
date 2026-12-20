<?php

namespace Database\Seeders;

use App\Models\InspirationItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class InspirationSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@volverami.local'],
            [
                'name' => 'Administrador Volver a Mí',
                'role' => 'admin',
                'password' => 'Admin123!',
                'consent_accepted_at' => now(),
                'onboarding_completed_at' => now(),
            ],
        );

        InspirationItem::updateOrCreate(
            [
                'type' => 'story',
                'title' => 'Cómo nació Volver a Mí: volver a respirar después de soltar',
            ],
            [
                'author_id' => $admin->id,
                'summary' => 'Mi historia personal sobre los primeros días tras una ruptura y cómo pequeños hábitos diarios me ayudaron a recuperar mi centro.',
                'content' => "Cuando atravesé mi propia ruptura sentía que los días pesaban el doble y que cualquier canción o mensaje antiguo me devolvía al principio.\n\nLo que realmente empezó a cambiar mi ánimo no fue exigirle a mi mente olvidar de golpe, sino construir un refugio cotidiano: escribir lo que sentía sin juzgarme, respirar un minuto antes de actuar por impulso y recordar cada mañana que elegirme también es un acto de amor.\n\nSi hoy estás en tus primeros días, date permiso de ir paso a paso. No tienes que resolver toda tu vida hoy; solo sostener este día con amabilidad.",
                'url' => null,
                'thumbnail_url' => null,
                'category' => 'Mi historia',
                'is_featured' => true,
                'is_published' => true,
                'sort_order' => 1,
            ],
        );

        InspirationItem::updateOrCreate(
            [
                'type' => 'video',
                'title' => 'Meditación guiada de 5 minutos para soltar la ansiedad',
            ],
            [
                'author_id' => $admin->id,
                'summary' => 'Una pausa guiada breve para bajar el ritmo de los pensamientos intrusivos cuando el día se vuelve pesado.',
                'content' => null,
                'url' => 'https://www.youtube.com/watch?v=inpok4MKVLM',
                'thumbnail_url' => null,
                'category' => 'Videos',
                'is_featured' => false,
                'is_published' => true,
                'sort_order' => 2,
            ],
        );

        InspirationItem::updateOrCreate(
            [
                'type' => 'channel',
                'title' => 'TEDx Talks — Bienestar emocional y resiliencia',
            ],
            [
                'author_id' => $admin->id,
                'summary' => 'Charlas seleccionadas de psicólogos y especialistas sobre duelo, apego saludable y reconstrucción personal.',
                'content' => null,
                'url' => 'https://www.youtube.com/@TEDx',
                'thumbnail_url' => null,
                'category' => 'Canales recomendados',
                'is_featured' => false,
                'is_published' => true,
                'sort_order' => 3,
            ],
        );
    }
}

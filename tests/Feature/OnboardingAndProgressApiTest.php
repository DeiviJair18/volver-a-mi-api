<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OnboardingAndProgressApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_onboarding_analyzes_story_and_context_is_private_to_owner(): void
    {
        $owner = User::factory()->create(['name' => 'Valeria Paz']);
        $otherUser = User::factory()->create(['name' => 'Otro Usuario']);

        Sanctum::actingAs($owner);

        $response = $this->postJson('/api/onboarding', [
            'gender' => 'mujer',
            'age' => 29,
            'breakup_timeframe' => '1_a_3_meses',
            'raw_story' => 'Terminamos hace dos meses y por las noches me cuesta dejar de revisar sus redes sociales y sentir ansiedad.',
            'journey_start_date' => now()->toDateString(),
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('user.has_onboarding', true)
            ->assertJsonPath('user.days_since_start', 1)
            ->assertJsonPath('user.days_until_start', 0)
            ->assertJsonStructure([
                'user',
                'context' => [
                    'id',
                    'raw_story',
                    'situation',
                    'main_difficulty',
                    'recurring_thoughts',
                    'triggers',
                    'emotional_need',
                    'goal',
                    'ai_summary',
                ],
            ]);

        // Verify encryption at rest in DB
        $rawRow = DB::table('user_contexts')->where('user_id', $owner->id)->first();
        $this->assertNotNull($rawRow);
        $this->assertStringNotContainsString('redes sociales', $rawRow->raw_story);
        $this->assertSame(1, (int) $rawRow->version_number);
        $this->assertTrue((bool) $rawRow->is_current);

        // Owner reads versioned context payload
        $this->getJson('/api/context')
            ->assertOk()
            ->assertJsonPath('current.id', $rawRow->id)
            ->assertJsonPath('current.version_number', 1)
            ->assertJsonPath('current.is_current', true)
            ->assertJsonCount(0, 'history')
            ->assertJsonPath('can_update_recommended', false)
            ->assertJsonPath('days_until_next_update', 30);

        // Updating context archives v1 without overwriting it and creates v2
        $v2Response = $this->putJson('/api/context', [
            'raw_story' => 'Ya dejé de revisar sus redes sociales y ahora estoy retomando mis caminatas y durmiendo mejor.',
            'force' => true,
        ]);

        $v2Response
            ->assertOk()
            ->assertJsonPath('current.version_number', 2)
            ->assertJsonPath('current.is_current', true)
            ->assertJsonPath('current.raw_story', 'Ya dejé de revisar sus redes sociales y ahora estoy retomando mis caminatas y durmiendo mejor.')
            ->assertJsonCount(1, 'history')
            ->assertJsonPath('history.0.id', $rawRow->id)
            ->assertJsonPath('history.0.version_number', 1)
            ->assertJsonPath('history.0.is_current', false);

        $this->assertNotNull($v2Response->json('history.0.archived_at'));
        $this->assertSame(2, DB::table('user_contexts')->where('user_id', $owner->id)->count());

        // Alias POST /api/context/update also versions cleanly (creates v3, preserves v2 & v1)
        $this->postJson('/api/context/update', [
            'raw_story' => 'Hoy siento mucha más paz conmigo y estoy enfocada en mis propios proyectos personales.',
        ])
            ->assertOk()
            ->assertJsonPath('current.version_number', 3)
            ->assertJsonCount(2, 'history')
            ->assertJsonPath('history.0.version_number', 2)
            ->assertJsonPath('history.1.version_number', 1);

        // When current context is >= 30 days old, can_update_recommended becomes true
        $currentId = DB::table('user_contexts')
            ->where('user_id', $owner->id)
            ->where('is_current', true)
            ->value('id');
        DB::table('user_contexts')
            ->where('id', $currentId)
            ->update(['created_at' => now()->subDays(31)]);

        $this->getJson('/api/context')
            ->assertOk()
            ->assertJsonPath('can_update_recommended', true)
            ->assertJsonPath('days_until_next_update', 0);

        // Another user cannot see owner's context (gets 404 for their own empty context)
        Sanctum::actingAs($otherUser);
        $this->getJson('/api/context')
            ->assertNotFound();

        $this->putJson('/api/context', [
            'raw_story' => 'Intento de edición sin tener contexto propio registrado todavía.',
        ])->assertNotFound();
    }

    public function test_daily_message_generation_favorite_toggle_journey_date_and_checkins(): void
    {
        $user = User::factory()->create([
            'name' => 'Lucía Sol',
            'journey_start_date' => now()->subDays(11)->toDateString(),
        ]);
        $otherUser = User::factory()->create();

        Sanctum::actingAs($user);

        // Generate daily message
        $firstCall = $this->getJson('/api/daily-message');
        $firstCall
            ->assertOk()
            ->assertJsonPath('day_number', 12)
            ->assertJsonPath('is_favorite', false)
            ->assertJsonPath('message_date', now()->toDateString());

        $messageId = $firstCall->json('id');
        $messageText = $firstCall->json('message');
        $this->assertNotEmpty($messageText);

        // Second call same day returns the exact same saved record
        $this->getJson('/api/daily-message')
            ->assertOk()
            ->assertJsonPath('id', $messageId)
            ->assertJsonPath('message', $messageText);

        // Toggle favorite
        $this->patchJson("/api/daily-message/{$messageId}/favorite")
            ->assertOk()
            ->assertJsonPath('is_favorite', true);

        // Another user cannot toggle someone else's daily message
        Sanctum::actingAs($otherUser);
        $this->patchJson("/api/daily-message/{$messageId}/favorite")
            ->assertForbidden();

        // Update journey start date & checkins as original user
        Sanctum::actingAs($user);
        $this->postJson('/api/journey/start-date', [
            'journey_start_date' => now()->toDateString(),
        ])
            ->assertOk()
            ->assertJsonPath('days_since_start', 1)
            ->assertJsonPath('days_until_start', 0);

        $this->postJson('/api/journey/start-date', [
            'journey_start_date' => now()->addDays(3)->toDateString(),
        ])
            ->assertOk()
            ->assertJsonPath('days_since_start', 0)
            ->assertJsonPath('days_until_start', 3);

        $this->postJson('/api/checkins', [
            'mood' => 'en_calma',
            'note' => 'Me sentí más tranquila hoy.',
        ])
            ->assertCreated()
            ->assertJsonPath('mood', 'en_calma');

        $this->getJson('/api/checkins')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_journey_start_date_accepts_today_and_future_and_rejects_past_dates(): void
    {
        $user = User::factory()->create(['name' => 'Camila Luz']);
        Sanctum::actingAs($user);

        // Rejects past date on onboarding
        $this->postJson('/api/onboarding', [
            'gender' => 'mujer',
            'age' => 26,
            'breakup_timeframe' => 'menos_1_mes',
            'raw_story' => 'Quiero empezar un proceso de sanación paso a paso desde hoy.',
            'journey_start_date' => now()->subDay()->toDateString(),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['journey_start_date']);

        // Accepts future date on onboarding and exposes days_since_start = 0, days_until_start = 5
        $futureDate = now()->addDays(5)->toDateString();
        $this->postJson('/api/onboarding', [
            'gender' => 'mujer',
            'age' => 26,
            'breakup_timeframe' => 'menos_1_mes',
            'raw_story' => 'Quiero empezar un proceso de sanación paso a paso desde la próxima semana.',
            'journey_start_date' => $futureDate,
        ])
            ->assertCreated()
            ->assertJsonPath('user.journey_start_date', $futureDate)
            ->assertJsonPath('user.days_since_start', 0)
            ->assertJsonPath('user.days_until_start', 5);

        // UserResource via /api/auth/me keeps days_since_start = 0 and days_until_start = 5
        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('days_since_start', 0)
            ->assertJsonPath('days_until_start', 5);

        // Rejects past date on /api/journey/start-date
        $this->postJson('/api/journey/start-date', [
            'journey_start_date' => now()->subDays(2)->toDateString(),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['journey_start_date']);

        // Accepts today on /api/journey/start-date
        $today = now()->toDateString();
        $this->postJson('/api/journey/start-date', [
            'journey_start_date' => $today,
        ])
            ->assertOk()
            ->assertJsonPath('journey_start_date', $today)
            ->assertJsonPath('days_since_start', 1)
            ->assertJsonPath('days_until_start', 0);

        // Accepts future date on /api/journey/start-date
        $nextWeek = now()->addDays(7)->toDateString();
        $this->postJson('/api/journey/start-date', [
            'journey_start_date' => $nextWeek,
        ])
            ->assertOk()
            ->assertJsonPath('journey_start_date', $nextWeek)
            ->assertJsonPath('days_since_start', 0)
            ->assertJsonPath('days_until_start', 7);
    }
}

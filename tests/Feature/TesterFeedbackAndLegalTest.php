<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
use App\Models\UserChallenge;
use App\Models\UserContext;
use App\Services\ContentModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TesterFeedbackAndLegalTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_legal_and_landing_pages_work_with_expected_urls(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Volver a Mí')
            ->assertSee('/privacidad')
            ->assertSee('/eliminar-cuenta')
            ->assertSee('jairferrerpajilla@gmail.com');

        $this->get('/privacidad')
            ->assertOk()
            ->assertSee('Política de Privacidad')
            ->assertSee('HTTPS')
            ->assertSee('/eliminar-cuenta')
            ->assertSee('jairferrerpajilla@gmail.com');

        $this->get('/privacidad.html')
            ->assertStatus(301)
            ->assertRedirect('/privacidad');

        $this->get('/eliminar-cuenta')
            ->assertOk()
            ->assertSee('Eliminación de Cuenta y Datos')
            ->assertSee('Sin eliminación parcial')
            ->assertSee('jairferrerpajilla@gmail.com');
    }

    public function test_community_blocks_insults_in_posts_and_comments_without_false_positives(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Blocks direct abbreviation "pndjo" and leetspeak/repeated variants in posts
        $this->postJson('/api/posts', [
            'content' => 'Eres un pndjo por pensar asi.',
            'is_anonymous' => true,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', ContentModerationService::BLOCKED_MESSAGE);

        $this->postJson('/api/posts', [
            'content' => 'Que p3nd3j0 y idiiiota eres.',
            'is_anonymous' => true,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', ContentModerationService::BLOCKED_MESSAGE);

        $this->assertDatabaseCount('posts', 0);

        // Innocent Spanish word containing "puta" substring ("computadora") is allowed
        $postResponse = $this->postJson('/api/posts', [
            'content' => 'Hoy ordené mi computadora y me sentí mucho más en calma.',
            'is_anonymous' => false,
        ])->assertCreated();

        $postId = $postResponse->json('id');

        // Blocks "pndjo" in comments too
        $this->postJson("/api/posts/{$postId}/comments", [
            'content' => 'Callate pndjo no sabes nada.',
            'is_anonymous' => true,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', ContentModerationService::BLOCKED_MESSAGE);

        $this->assertDatabaseCount('post_comments', 0);

        // Clean supportive comment succeeds
        $this->postJson("/api/posts/{$postId}/comments", [
            'content' => 'Qué buen paso, me alegra leer que hoy te sentiste más tranquilo.',
            'is_anonymous' => false,
        ])->assertCreated();

        $this->assertDatabaseCount('post_comments', 1);
    }

    public function test_personalized_challenges_fallback_ai_generation_and_toggle(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        // 1) Without substantial story -> GET /api/challenges creates 15 default challenges
        $this->getJson('/api/challenges')
            ->assertOk()
            ->assertJsonPath('source', 'default')
            ->assertJsonCount(15, 'data');

        // 2) Add substantial emotional context (>= 40 chars) and fake Groq JSON response
        UserContext::create([
            'user_id' => $user->id,
            'version_number' => 1,
            'is_current' => true,
            'raw_story' => 'Terminé hace tres semanas y me cuesta mucho dejar de revisar su Instagram antes de dormir porque me genera ansiedad.',
            'ai_summary' => 'Dificultad con redes sociales nocturnas tras ruptura reciente.',
        ]);

        config([
            'services.ai.provider' => 'groq',
            'services.ai.base_url' => 'https://api.groq.com/openai/v1',
            'services.ai.model' => 'openai/gpt-oss-120b',
            'services.ai.api_key' => 'test-groq-key',
        ]);

        $fakeChallenges = [];
        for ($day = 1; $day <= 15; $day++) {
            $fakeChallenges[] = [
                'day_number' => $day,
                'title' => "Reto personalizado {$day}",
                'description' => "Paso práctico {$day} para soltar el impulso nocturno de revisar redes.",
            ];
        }

        Http::fake([
            'https://api.groq.com/openai/v1/chat/completions' => Http::sequence()
                ->push([
                    'choices' => [
                        [
                            'message' => [
                                'content' => json_encode(['challenges' => $fakeChallenges], JSON_UNESCAPED_UNICODE),
                            ],
                        ],
                    ],
                ], 200)
                ->push(['error' => 'down'], 500),
        ]);

        $genResponse = $this->postJson('/api/challenges/generate')
            ->assertCreated()
            ->assertJsonPath('source', 'ai')
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('data.0.title', 'Reto personalizado 1');

        $firstChallengeId = $genResponse->json('data.0.id');

        // 3) Toggle completion on & off
        $this->patchJson("/api/challenges/{$firstChallengeId}/toggle")
            ->assertOk()
            ->assertJsonPath('is_completed', true);

        $this->assertNotNull(UserChallenge::findOrFail($firstChallengeId)->completed_at);

        // 4) Other user cannot toggle someone else's challenge
        Sanctum::actingAs($otherUser);
        $this->patchJson("/api/challenges/{$firstChallengeId}/toggle")
            ->assertForbidden();

        // 5) Fallback to default when Groq returns 500 (second item in sequence)
        Sanctum::actingAs($user);

        $this->postJson('/api/challenges/generate')
            ->assertCreated()
            ->assertJsonPath('source', 'default')
            ->assertJsonCount(15, 'data');
    }

    public function test_crisis_response_uses_peru_helpline_and_excludes_spain_numbers(): void
    {
        $user = User::factory()->create(['name' => 'Valeria']);
        $conversation = Conversation::create([
            'user_id' => $user->id,
            'title' => 'Nueva conversación',
        ]);

        Sanctum::actingAs($user);

        // 1) Crisis message with X-Country-Code: PE returns Peru MINSA 113 and NEVER Spain numbers
        $crisisRes = $this->withHeaders(['X-Country-Code' => 'PE'])
            ->postJson("/api/conversations/{$conversation->id}/messages", [
                'content' => 'Siento que ya no quiero vivir más con este dolor.',
            ])
            ->assertCreated();

        $reply = (string) $crisisRes->json('assistant_message.content');
        $this->assertStringContainsString('Perú', $reply);
        $this->assertStringContainsString('113', $reply);
        $this->assertStringNotContainsString('+34 915 98 99 66', $reply);
        $this->assertStringNotContainsString('112', $reply);

        // 2) Normal Groq prompt with X-Country-Code: PE injects Peru helpline + Spain prohibition
        config([
            'services.ai.provider' => 'groq',
            'services.ai.base_url' => 'https://api.groq.com/openai/v1',
            'services.ai.model' => 'openai/gpt-oss-120b',
            'services.ai.api_key' => 'test-groq-key',
        ]);

        $capturedSystemPrompt = '';
        Http::fake(function ($request) use (&$capturedSystemPrompt) {
            $messages = $request->data()['messages'] ?? [];
            $capturedSystemPrompt = (string) ($messages[0]['content'] ?? '');

            return Http::response([
                'choices' => [
                    ['message' => ['content' => 'Te escucho con calma, Valeria.']],
                ],
            ], 200);
        });

        $this->withHeaders(['X-Country-Code' => 'PE'])
            ->postJson("/api/conversations/{$conversation->id}/messages", [
                'content' => 'Hoy estuve pensando mucho en lo que pasó.',
            ])
            ->assertCreated();

        $this->assertStringContainsString('<linea_de_crisis_usuario>', $capturedSystemPrompt);
        $this->assertStringContainsString('Línea 113', $capturedSystemPrompt);
        $this->assertStringContainsString('PROHIBIDO mencionar números de España', $capturedSystemPrompt);
    }
}

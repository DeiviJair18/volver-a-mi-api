<?php

namespace Tests\Feature;

use App\Models\AdminQuote;
use App\Models\InspirationItem;
use App\Models\StoryChapter;
use App\Models\User;
use Database\Seeders\StoryChaptersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanionChatApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_conversation_send_message_with_fallback_and_block_others(): void
    {
        $user = User::factory()->create([
            'name' => 'Diego Vega',
            'breakup_timeframe' => 'menos_1_mes',
        ]);
        $user->userContexts()->create([
            'version_number' => 1,
            'is_current' => true,
            'raw_story' => 'Terminamos hace dos semanas y me cuesta sostener el contacto cero.',
            'goal' => 'Recuperar calma mental',
        ]);

        $otherUser = User::factory()->create();

        Sanctum::actingAs($user);

        // Create conversation
        $convResponse = $this->postJson('/api/conversations', [
            'title' => 'Impulso nocturno',
        ]);

        $convResponse
            ->assertCreated()
            ->assertJsonPath('title', 'Impulso nocturno');

        $conversationId = $convResponse->json('id');

        // Send user message and receive AI fallback reply
        $msgResponse = $this->postJson("/api/conversations/{$conversationId}/messages", [
            'content' => 'Tengo muchas ganas de escribirle hoy por la noche.',
        ]);

        $msgResponse
            ->assertCreated()
            ->assertJsonPath('user_message.role', 'user')
            ->assertJsonPath('user_message.content', 'Tengo muchas ganas de escribirle hoy por la noche.')
            ->assertJsonPath('assistant_message.role', 'assistant');

        $assistantContent = $msgResponse->json('assistant_message.content');
        $this->assertStringContainsString('Diego', $assistantContent);

        // Verify encryption in DB
        $rawMessage = DB::table('messages')
            ->where('id', $msgResponse->json('user_message.id'))
            ->first();
        $this->assertNotSame('Tengo muchas ganas de escribirle hoy por la noche.', $rawMessage->content);

        // List conversations includes latest_message
        $this->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.latest_message.role', 'assistant');

        // List messages returns both in order
        $this->getJson("/api/conversations/{$conversationId}/messages")
            ->assertOk()
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.0.role', 'user')
            ->assertJsonPath('messages.1.role', 'assistant');

        // Crisis signal receives safety guidance recommending human/professional help
        $crisisResponse = $this->postJson("/api/conversations/{$conversationId}/messages", [
            'content' => 'Siento que ya no quiero vivir más con este dolor.',
        ]);
        $crisisResponse->assertCreated();
        $this->assertStringContainsString('emergencias', mb_strtolower($crisisResponse->json('assistant_message.content')));

        // Another user receives 403 on both read and write
        Sanctum::actingAs($otherUser);

        $this->getJson("/api/conversations/{$conversationId}/messages")
            ->assertForbidden();

        $this->postJson("/api/conversations/{$conversationId}/messages", [
            'content' => 'Intento no autorizado',
        ])->assertForbidden();
    }

    public function test_groq_client_injects_context_history_creator_story_and_resources_and_falls_back_on_error(): void
    {
        config([
            'services.ai.provider' => 'groq',
            'services.ai.base_url' => 'https://api.groq.com/openai/v1',
            'services.ai.model' => 'openai/gpt-oss-120b',
            'services.ai.api_key' => 'test-groq-api-key',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create([
            'name' => 'Mariana Sol',
            'breakup_timeframe' => '1_a_3_meses',
        ]);

        // Create 3 context versions (v1, v2 archived + v3 current)
        $user->userContexts()->create([
            'version_number' => 1,
            'is_current' => false,
            'raw_story' => 'Al inicio lloraba todas las noches y revisaba su perfil cada hora.',
            'ai_summary' => 'Etapa inicial de duelo intenso y revisión constante de redes.',
            'archived_at' => now()->subDays(60),
        ]);
        $user->userContexts()->create([
            'version_number' => 2,
            'is_current' => false,
            'raw_story' => 'En el segundo mes dejé de revisar redes y empecé a caminar.',
            'ai_summary' => 'Segunda etapa con mejores límites digitales y rutina activa.',
            'archived_at' => now()->subDays(30),
        ]);
        $user->userContexts()->create([
            'version_number' => 3,
            'is_current' => true,
            'raw_story' => 'Hoy me siento mucho más tranquila y quiero enfocarme en mis proyectos.',
            'ai_summary' => 'Etapa actual de calma y reconstrucción personal.',
        ]);

        // Creator story chapters (seed real 11 chapters + 1 unpublished draft)
        $this->seed(StoryChaptersSeeder::class);
        StoryChapter::create([
            'chapter_number' => 99,
            'title' => 'Capítulo borrador secreto',
            'content' => 'Este borrador no debe incluirse en el prompt.',
            'is_published' => false,
        ]);

        // Lessons & Videos/Channels
        AdminQuote::create([
            'author_id' => $admin->id,
            'type' => 'lesson',
            'title' => 'Límites con cariño',
            'content' => 'Cuidar tu paz también es una forma de quererte.',
            'is_active' => true,
        ]);
        AdminQuote::create([
            'author_id' => $admin->id,
            'type' => 'lesson',
            'title' => 'Lección inactiva oculta',
            'content' => 'No debe incluirse.',
            'is_active' => false,
        ]);
        InspirationItem::create([
            'author_id' => $admin->id,
            'type' => 'video',
            'title' => 'Respiración para noches difíciles',
            'url' => 'https://www.youtube.com/watch?v=test123',
            'category' => 'Calma',
            'is_published' => true,
        ]);
        InspirationItem::create([
            'author_id' => $admin->id,
            'type' => 'channel',
            'title' => 'Canal borrador oculto',
            'url' => 'https://www.youtube.com/@oculto',
            'is_published' => false,
        ]);

        Http::fake([
            'https://api.groq.com/openai/v1/chat/completions' => Http::sequence()
                ->push([
                    'choices' => [
                        [
                            'message' => [
                                'content' => 'Deivi conoció a esa persona en Discord jugando en línea y se apoyó en su mamá para tomar distancia.',
                            ],
                        ],
                    ],
                ], 200)
                ->push(['error' => 'Rate limit exceeded'], 429)
                ->push([
                    'choices' => [
                        [
                            'message' => [
                                'content' => 'Respuesta real desde modelo de respaldo de Groq.',
                            ],
                        ],
                    ],
                ], 200)
                ->push(['error' => 'Server error'], 500),
        ]);

        Sanctum::actingAs($user);
        $conv = $this->postJson('/api/conversations', ['title' => 'Charla con Groq'])->assertCreated();
        $conversationId = $conv->json('id');

        // 1) Asking about Deivi injects FULL creator chapters without [...]
        $this->postJson("/api/conversations/{$conversationId}/messages", [
            'content' => '¿Cómo fue la historia de Deivi, el creador?',
        ])
            ->assertCreated()
            ->assertJsonPath(
                'assistant_message.content',
                'Deivi conoció a esa persona en Discord jugando en línea y se apoyó en su mamá para tomar distancia.',
            );

        Http::assertSent(function (HttpClientRequest $request): bool {
            $systemPrompt = (string) data_get($request->data(), 'messages.0.content', '');

            return $request->url() === 'https://api.groq.com/openai/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer test-groq-api-key')
                && data_get($request->data(), 'model') === 'openai/gpt-oss-120b'
                && str_contains($systemPrompt, '<historia_del_usuario>')
                && str_contains($systemPrompt, '</historia_del_usuario>')
                && str_contains($systemPrompt, '<historia_del_creador>')
                && str_contains($systemPrompt, '</historia_del_creador>')
                && str_contains($systemPrompt, '<recursos_del_creador>')
                && str_contains($systemPrompt, '</recursos_del_creador>')
                && str_contains($systemPrompt, 'Etapa actual de calma y reconstrucción personal.')
                && str_contains($systemPrompt, 'Segunda etapa con mejores límites digitales')
                && str_contains($systemPrompt, 'Etapa inicial de duelo intenso')
                && str_contains($systemPrompt, 'Conocí a *** a través de Discord, en un juego.')
                && ! str_contains($systemPrompt, 'FiveM')
                && ! str_contains($systemPrompt, 'Camotito')
                && ! str_contains($systemPrompt, 'Sheyla')
                && ! str_contains($systemPrompt, 'pequeña hija')
                && ! str_contains($systemPrompt, 'Cielito')
                && ! str_contains($systemPrompt, '[...]')
                && str_contains($systemPrompt, 'Leer un libro dos veces no cambiaría el final')
                && str_contains($systemPrompt, 'hablé con mi mamá')
                && str_contains($systemPrompt, 'Valorant')
                && str_contains($systemPrompt, 'Ingeniería de Sistemas')
                && ! str_contains($systemPrompt, 'Capítulo borrador secreto')
                && str_contains($systemPrompt, 'Límites con cariño')
                && ! str_contains($systemPrompt, 'Lección inactiva oculta')
                && str_contains($systemPrompt, 'Respiración para noches difíciles')
                && ! str_contains($systemPrompt, 'Canal borrador oculto')
                && str_contains($systemPrompt, 'PROHIBIDO mezclar hechos de `<historia_del_usuario>` con `<historia_del_creador>`')
                && str_contains($systemPrompt, 'NO es obligatorio terminar con una pregunta');
        });

        // 2) On HTTP 429 rate limit, Groq automatically retries with llama-3.3-70b-versatile
        $this->postJson("/api/conversations/{$conversationId}/messages", [
            'content' => 'Hoy me siento un poco más en paz conmigo.',
        ])
            ->assertCreated()
            ->assertJsonPath(
                'assistant_message.content',
                'Respuesta real desde modelo de respaldo de Groq.',
            );

        Http::assertSent(function (HttpClientRequest $request): bool {
            return data_get($request->data(), 'model') === 'llama-3.3-70b-versatile';
        });

        // 3) On HTTP 500 -> graceful empathetic fallback without crashing
        $fallbackResponse = $this->postJson("/api/conversations/{$conversationId}/messages", [
            'content' => 'Tengo ganas de escribirle ahora mismo.',
        ])->assertCreated();

        $this->assertStringContainsString('Mariana', $fallbackResponse->json('assistant_message.content'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Post;
use App\Models\PostComment;
use App\Models\PostReport;
use App\Models\StoryChapter;
use App\Models\User;
use App\Models\UserChallenge;
use App\Models\UserContext;
use App\Services\ContentModerationService;
use Database\Seeders\StoryChaptersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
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

    public function test_crisis_response_resolves_mexico_peru_from_real_ip_and_safe_default_fallback(): void
    {
        Cache::flush();
        $user = User::factory()->create(['name' => 'Mateo']);
        $conversation = Conversation::create([
            'user_id' => $user->id,
            'title' => 'Apoyo urgente',
        ]);

        Sanctum::actingAs($user);

        // 1) Another country (Mexico via explicit X-Country-Code: MX)
        $mxRes = $this->postJson(
            "/api/conversations/{$conversation->id}/messages",
            ['content' => 'Tengo ganas de acabar con mi vida hoy.'],
            ['X-Country-Code' => 'MX'],
        )->assertCreated();

        $mxReply = (string) $mxRes->json('assistant_message.content');
        $this->assertStringContainsString('México', $mxReply);
        $this->assertStringContainsString('800 911 2000', $mxReply);
        $this->assertStringNotContainsString('Estados Unidos', $mxReply);

        // 2) Phone sends US locale (es_US/en_US) but real client public IP is in Peru -> resolves PE!
        Http::fake([
            'https://ipwho.is/181.65.10.20' => Http::response([
                'success' => true,
                'country_code' => 'PE',
            ], 200),
        ]);

        $peFromIpRes = $this->postJson(
            "/api/conversations/{$conversation->id}/messages",
            ['content' => 'No quiero seguir viviendo.'],
            [
                'X-Country-Code' => 'US',
                'X-Forwarded-For' => '181.65.10.20',
            ],
        )->assertCreated();

        $peReply = (string) $peFromIpRes->json('assistant_message.content');
        $this->assertStringContainsString('Perú', $peReply);
        $this->assertStringContainsString('113', $peReply);
        $this->assertStringNotContainsString('Estados Unidos', $peReply);
        $this->assertStringNotContainsString('988', $peReply);

        // 3) Unknown country (no header, loopback IP) -> never claims "En Estados Unidos", shows compact Spanish list starting with Peru
        $defaultRes = $this->postJson("/api/conversations/{$conversation->id}/messages", [
            'content' => 'Quiero quitarme la vida.',
        ])->assertCreated();

        $defaultReply = (string) $defaultRes->json('assistant_message.content');
        $this->assertStringNotContainsString('En Estados Unidos', $defaultReply);
        $this->assertStringContainsString('Perú: Línea 113', $defaultReply);
        $this->assertStringContainsString('México: Línea de la Vida 800 911 2000', $defaultReply);
        $this->assertStringContainsString('Colombia:', $defaultReply);
    }

    public function test_story_privacy_migration_and_seeder_remove_fivem_and_camotito(): void
    {
        $chapter = StoryChapter::create([
            'chapter_number' => 1,
            'title' => 'Cómo comenzó todo',
            'content' => 'Conocí a *** a través de Discord, por el entorno de FiveM Roleplay. Su nombre en Discord era Camotito. Hablé con mi mamá, Sheyla.',
            'is_published' => true,
        ]);

        $migration = require database_path('migrations/2026_12_29_210000_sanitize_story_chapters_privacy.php');
        $migration->up();

        $chapter->refresh();
        $this->assertStringContainsString('en un juego', $chapter->content);
        $this->assertStringNotContainsStringIgnoringCase('FiveM', $chapter->content);
        $this->assertStringNotContainsStringIgnoringCase('Camotito', $chapter->content);
        $this->assertStringNotContainsStringIgnoringCase('Sheyla', $chapter->content);

        // Seeder is also completely free of FiveM and Camotito
        $this->seed(StoryChaptersSeeder::class);
        $allText = StoryChapter::all()->map(fn ($c) => $c->title.' '.$c->content)->implode("\n");
        $this->assertStringNotContainsStringIgnoringCase('FiveM', $allText);
        $this->assertStringNotContainsStringIgnoringCase('Camotito', $allText);
        $this->assertStringContainsString('en un juego', $allText);
    }

    public function test_admin_community_moderation_requires_admin_and_manages_posts_comments_and_reports(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Moderador']);
        $regularUser = User::factory()->create(['role' => 'user', 'name' => 'Usuario Normal']);
        $author = User::factory()->create(['role' => 'user', 'name' => 'Autor Post']);
        $reporter = User::factory()->create(['role' => 'user', 'name' => 'Reportador']);

        $olderReportedPost = Post::create([
            'user_id' => $author->id,
            'title' => 'Post reportado antiguo',
            'content' => 'Contenido que fue reportado por la comunidad.',
            'is_anonymous' => true,
        ]);
        $newerCleanPost = Post::create([
            'user_id' => $author->id,
            'title' => 'Post limpio reciente',
            'content' => 'Contenido sano y tranquilo.',
            'is_anonymous' => false,
        ]);

        $comment = PostComment::create([
            'post_id' => $olderReportedPost->id,
            'user_id' => $regularUser->id,
            'content' => 'Comentario inapropiado a moderar.',
            'is_anonymous' => false,
        ]);

        $report = PostReport::create([
            'post_id' => $olderReportedPost->id,
            'user_id' => $reporter->id,
            'reason' => 'Lenguaje ofensivo',
        ]);

        // 1) Guest redirected to admin login
        $this->get('/admin/community')->assertRedirect('/admin/login');

        // 2) Non-admin gets 403 on all community moderation routes
        $this->actingAs($regularUser)
            ->get('/admin/community')
            ->assertForbidden();
        $this->actingAs($regularUser)
            ->delete("/admin/community/posts/{$olderReportedPost->id}")
            ->assertForbidden();
        $this->actingAs($regularUser)
            ->delete("/admin/community/comments/{$comment->id}")
            ->assertForbidden();
        $this->actingAs($regularUser)
            ->patch("/admin/community/reports/{$report->id}/resolve")
            ->assertForbidden();

        // 3) Admin views /admin/community with reported post ordered first
        $indexRes = $this->actingAs($admin)
            ->get('/admin/community')
            ->assertOk()
            ->assertSee('Moderación de Comunidad')
            ->assertSee('Post reportado antiguo')
            ->assertSee('Comentario inapropiado a moderar.');

        $html = $indexRes->getContent();
        $this->assertLessThan(
            strpos($html, 'Post limpio reciente'),
            strpos($html, 'Post reportado antiguo'),
        );

        // Filter reported only
        $this->actingAs($admin)
            ->get('/admin/community?filter=reported')
            ->assertOk()
            ->assertSee('Post reportado antiguo')
            ->assertDontSee('Post limpio reciente');

        // 4) Admin resolves report
        $this->actingAs($admin)
            ->patch("/admin/community/reports/{$report->id}/resolve")
            ->assertRedirect(route('admin.community.index'));

        $report->refresh();
        $this->assertNotNull($report->resolved_at);
        $this->assertSame($admin->id, $report->resolved_by);

        // 5) Admin deletes individual comment (post remains)
        $this->actingAs($admin)
            ->delete("/admin/community/comments/{$comment->id}")
            ->assertRedirect(route('admin.community.index'));

        $this->assertDatabaseMissing('post_comments', ['id' => $comment->id]);
        $this->assertDatabaseHas('posts', ['id' => $olderReportedPost->id]);

        // 6) Admin deletes any post (cascades remaining reports)
        $this->actingAs($admin)
            ->delete("/admin/community/posts/{$olderReportedPost->id}")
            ->assertRedirect(route('admin.community.index'));

        $this->assertDatabaseMissing('posts', ['id' => $olderReportedPost->id]);
        $this->assertDatabaseMissing('post_reports', ['id' => $report->id]);
    }
}

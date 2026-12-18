<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\DailyMessage;
use App\Models\Message;
use App\Models\Post;
use App\Models\PostComment;
use App\Models\PostReaction;
use App\Models\User;
use App\Models\UserContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiHealthAndSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_expected_json(): void
    {
        $response = $this->getJson('/api/health');

        $response
            ->assertOk()
            ->assertExactJson([
                'status' => 'ok',
                'app' => 'Volver a Mi API',
            ]);
    }

    public function test_sanctum_user_and_models_with_relationships_and_encryption(): void
    {
        $user = User::create([
            'name' => 'Ana Test',
            'email' => 'ana@example.com',
            'password' => null,
            'google_id' => 'google-oauth-123',
            'gender' => 'female',
            'age' => 27,
            'breakup_timeframe' => '1_to_3_months',
            'journey_start_date' => '2026-12-18',
            'onboarding_completed_at' => now(),
            'consent_accepted_at' => now(),
        ]);

        Sanctum::actingAs($user);
        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('email', 'ana@example.com');

        $context = $user->userContext()->create([
            'raw_story' => 'Mi historia personal confidencial',
            'ai_summary' => 'Resumen privado generado por IA',
            'triggers' => 'redes sociales, canciones',
            'goal' => 'recuperar mi paz mental',
        ]);

        $rawContextRow = DB::table('user_contexts')->where('id', $context->id)->first();
        $this->assertNotSame('Mi historia personal confidencial', $rawContextRow->raw_story);
        $this->assertNotSame('Resumen privado generado por IA', $rawContextRow->ai_summary);
        $this->assertSame('Mi historia personal confidencial', $user->userContext->raw_story);
        $this->assertSame('Resumen privado generado por IA', $user->userContext->ai_summary);
        $this->assertTrue($context->user->is($user));

        $dailyMessage = $user->dailyMessages()->create([
            'message' => 'Un paso a la vez.',
            'message_date' => '2026-12-18',
        ]);
        $this->assertTrue($dailyMessage->user->is($user));
        $this->assertCount(1, $user->dailyMessages);

        $conversation = $user->conversations()->create([
            'title' => 'Noche difícil',
        ]);
        $userMsg = $conversation->messages()->create([
            'role' => 'user',
            'content' => 'Hoy siento ganas de escribirle.',
        ]);
        $assistantMsg = $conversation->messages()->create([
            'role' => 'assistant',
            'content' => 'Respira profundo, estamos aquí contigo.',
        ]);

        $rawMessageRow = DB::table('messages')->where('id', $userMsg->id)->first();
        $this->assertNotSame('Hoy siento ganas de escribirle.', $rawMessageRow->content);
        $this->assertSame('Hoy siento ganas de escribirle.', $userMsg->fresh()->content);
        $this->assertSame('Respira profundo, estamos aquí contigo.', $assistantMsg->fresh()->content);
        $this->assertTrue($conversation->user->is($user));
        $this->assertCount(2, $conversation->messages);
        $this->assertTrue($userMsg->conversation->is($conversation));

        $post = $user->posts()->create([
            'title' => 'Día 7 de contacto cero',
            'content' => 'Me costó, pero lo logré.',
        ]);
        $this->assertFalse($post->fresh()->is_anonymous);
        $this->assertTrue($post->user->is($user));

        $comment = $post->comments()->create([
            'user_id' => $user->id,
            'content' => '¡Sigue adelante!',
            'is_anonymous' => true,
        ]);
        $this->assertTrue($comment->fresh()->is_anonymous);
        $this->assertTrue($comment->post->is($post));
        $this->assertTrue($comment->user->is($user));

        $reaction = $post->reactions()->create([
            'user_id' => $user->id,
            'type' => 'hug',
        ]);
        $this->assertTrue($reaction->post->is($post));
        $this->assertTrue($reaction->user->is($user));
        $this->assertCount(1, $post->comments);
        $this->assertCount(1, $post->reactions);
        $this->assertInstanceOf(UserContext::class, $user->userContext);
        $this->assertInstanceOf(DailyMessage::class, $user->dailyMessages->first());
        $this->assertInstanceOf(Conversation::class, $user->conversations->first());
        $this->assertInstanceOf(Message::class, $conversation->messages->first());
        $this->assertInstanceOf(Post::class, $user->posts->first());
        $this->assertInstanceOf(PostComment::class, $user->postComments->first());
        $this->assertInstanceOf(PostReaction::class, $user->postReactions->first());
    }
}

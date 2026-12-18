<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\DailyCheckin;
use App\Models\DailyMessage;
use App\Models\Message;
use App\Models\Post;
use App\Models\PostComment;
use App\Models\PostReaction;
use App\Models\PostReport;
use App\Models\User;
use App\Models\UserContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_all_ten_tables_relationships_and_encrypted_casts_work(): void
    {
        $user = User::create([
            'name' => 'Ana Test',
            'email' => 'ana@example.com',
            'password' => null,
            'google_id' => 'google-oauth-123',
            'avatar_url' => 'https://example.com/avatar.png',
            'gender' => 'mujer',
            'age' => 27,
            'breakup_timeframe' => '1_a_3_meses',
            'journey_start_date' => '2026-12-06',
            'onboarding_completed_at' => now(),
            'consent_accepted_at' => now(),
        ]);

        $context = $user->userContext()->create([
            'raw_story' => 'Mi historia personal confidencial',
            'situation' => 'Situación privada',
            'main_difficulty' => 'Dificultad principal privada',
            'recurring_thoughts' => 'Pensamientos recurrentes privados',
            'triggers' => 'Redes sociales y canciones',
            'emotional_need' => 'Necesidad de calma',
            'goal' => 'Recuperar mi paz mental',
            'ai_summary' => 'Resumen privado generado por IA',
        ]);

        $rawContextRow = DB::table('user_contexts')->where('id', $context->id)->first();
        foreach (['raw_story', 'situation', 'main_difficulty', 'recurring_thoughts', 'triggers', 'emotional_need', 'goal', 'ai_summary'] as $col) {
            $this->assertNotSame($context->{$col}, $rawContextRow->{$col});
        }
        $this->assertSame('Mi historia personal confidencial', $user->userContext->raw_story);
        $this->assertSame('Resumen privado generado por IA', $user->userContext->ai_summary);
        $this->assertTrue($context->user->is($user));

        $dailyMessage = $user->dailyMessages()->create([
            'message' => 'Un paso a la vez.',
            'message_date' => '2026-12-18',
            'is_favorite' => false,
        ]);
        $this->assertFalse($dailyMessage->fresh()->is_favorite);

        $checkin = $user->dailyCheckins()->create([
            'mood' => 'en_calma',
            'note' => 'Nota privada de check-in',
            'checkin_date' => '2026-12-18',
        ]);
        $rawCheckin = DB::table('daily_checkins')->where('id', $checkin->id)->first();
        $this->assertNotSame('Nota privada de check-in', $rawCheckin->note);
        $this->assertSame('Nota privada de check-in', $checkin->fresh()->note);

        $conversation = $user->conversations()->create();
        $this->assertSame('Nueva conversación', $conversation->fresh()->title);

        $userMsg = $conversation->messages()->create([
            'role' => 'user',
            'content' => 'Hoy siento ganas de escribirle.',
        ]);
        $rawMsg = DB::table('messages')->where('id', $userMsg->id)->first();
        $this->assertNotSame('Hoy siento ganas de escribirle.', $rawMsg->content);
        $this->assertSame('Hoy siento ganas de escribirle.', $userMsg->fresh()->content);

        $post = $user->posts()->create([
            'title' => null,
            'content' => 'Me costó, pero lo logré.',
        ]);
        $this->assertSame('active', $post->fresh()->status);
        $this->assertFalse($post->fresh()->is_anonymous);

        $comment = $post->comments()->create([
            'user_id' => $user->id,
            'content' => '¡Sigue adelante!',
            'is_anonymous' => true,
        ]);

        $reaction = $post->reactions()->create([
            'user_id' => $user->id,
            'type' => 'support',
        ]);

        $report = $post->reports()->create([
            'user_id' => $user->id,
            'reason' => 'Spam',
        ]);

        $this->assertInstanceOf(UserContext::class, $user->userContext);
        $this->assertInstanceOf(DailyMessage::class, $user->dailyMessages->first());
        $this->assertInstanceOf(DailyCheckin::class, $user->dailyCheckins->first());
        $this->assertInstanceOf(Conversation::class, $user->conversations->first());
        $this->assertInstanceOf(Message::class, $conversation->messages->first());
        $this->assertInstanceOf(Post::class, $user->posts->first());
        $this->assertInstanceOf(PostComment::class, $user->postComments->first());
        $this->assertInstanceOf(PostReaction::class, $user->postReactions->first());
        $this->assertInstanceOf(PostReport::class, $user->postReports->first());
        $this->assertTrue($report->post->is($post));
        $this->assertTrue($reaction->post->is($post));
        $this->assertTrue($comment->post->is($post));
    }
}

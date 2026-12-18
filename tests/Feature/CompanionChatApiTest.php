<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
        $user->userContext()->create([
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
}

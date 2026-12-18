<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CommunityForumApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_anonymous_post_and_comment_never_leak_author_identity(): void
    {
        $author = User::factory()->create([
            'name' => 'Mariana Secreta',
            'email' => 'mariana.secreta@example.com',
            'avatar_url' => 'https://example.com/secret-avatar.png',
        ]);
        $viewer = User::factory()->create([
            'name' => 'Andrés Lector',
            'email' => 'andres@example.com',
        ]);

        Sanctum::actingAs($author);

        $createResponse = $this->postJson('/api/posts', [
            'title' => 'Día 5 en silencio',
            'content' => 'Hoy me costó mucho pero no abrí sus redes sociales.',
            'is_anonymous' => true,
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('is_anonymous', true)
            ->assertJsonPath('is_mine', true)
            ->assertJsonPath('author.name', 'Anónimo')
            ->assertJsonMissingPath('user_id')
            ->assertJsonMissingPath('author.email')
            ->assertJsonMissingPath('author.avatar_url')
            ->assertJsonMissingPath('author.user_id');

        $postId = $createResponse->json('id');

        // Author adds an anonymous comment too
        $this->postJson("/api/posts/{$postId}/comments", [
            'content' => 'Gracias por leerme en este espacio.',
            'is_anonymous' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('author.name', 'Anónimo')
            ->assertJsonMissingPath('user_id')
            ->assertJsonMissingPath('author.avatar_url');

        // Viewer fetches list and detail: no private info leaked anywhere in raw JSON
        Sanctum::actingAs($viewer);

        $listResponse = $this->getJson('/api/posts?scope=all&per_page=15');
        $listResponse
            ->assertOk()
            ->assertJsonPath('data.0.author.name', 'Anónimo')
            ->assertJsonPath('data.0.is_mine', false);

        $listBody = $listResponse->getContent();
        $this->assertStringNotContainsString('Mariana Secreta', $listBody);
        $this->assertStringNotContainsString('mariana.secreta@example.com', $listBody);
        $this->assertStringNotContainsString('secret-avatar.png', $listBody);

        $detailResponse = $this->getJson("/api/posts/{$postId}");
        $detailResponse
            ->assertOk()
            ->assertJsonPath('author.name', 'Anónimo')
            ->assertJsonPath('is_mine', false)
            ->assertJsonPath('comments.0.author.name', 'Anónimo')
            ->assertJsonPath('comments.0.is_mine', false);

        $detailBody = $detailResponse->getContent();
        $this->assertStringNotContainsString('Mariana Secreta', $detailBody);
        $this->assertStringNotContainsString('mariana.secreta@example.com', $detailBody);
        $this->assertStringNotContainsString('secret-avatar.png', $detailBody);
    }

    public function test_forum_permissions_reactions_toggle_reports_and_scopes(): void
    {
        $author = User::factory()->create(['name' => 'Sofía Autora']);
        $otherUser = User::factory()->create(['name' => 'Mateo Otro']);

        $activePost = Post::create([
            'user_id' => $author->id,
            'title' => 'Avance positivo',
            'content' => 'Hoy salí a correr y me sentí mejor.',
            'is_anonymous' => false,
            'status' => 'active',
        ]);

        $hiddenPost = Post::create([
            'user_id' => $author->id,
            'title' => 'Post oculto',
            'content' => 'Contenido moderado.',
            'is_anonymous' => false,
            'status' => 'hidden',
        ]);

        // Other user cannot delete author's post (403)
        Sanctum::actingAs($otherUser);
        $this->deleteJson("/api/posts/{$activePost->id}")
            ->assertForbidden();

        // Scope=all only returns active posts
        $this->getJson('/api/posts?scope=all')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activePost->id);

        // Toggle reaction adds then removes
        $this->postJson("/api/posts/{$activePost->id}/reactions", ['type' => 'support'])
            ->assertOk()
            ->assertJsonPath('reacted', true)
            ->assertJsonPath('reactions_count', 1);

        $this->getJson('/api/posts?scope=all')
            ->assertOk()
            ->assertJsonPath('data.0.reacted_by_me', true)
            ->assertJsonPath('data.0.reactions_count', 1);

        $this->postJson("/api/posts/{$activePost->id}/reactions", ['type' => 'support'])
            ->assertOk()
            ->assertJsonPath('reacted', false)
            ->assertJsonPath('reactions_count', 0);

        // Report post once (201) and prevent duplicate (422)
        $this->postJson("/api/posts/{$activePost->id}/report", [
            'reason' => 'Contenido fuera de tema',
        ])->assertCreated();

        $this->postJson("/api/posts/{$activePost->id}/report", [
            'reason' => 'Segundo reporte duplicado',
        ])->assertUnprocessable();

        // Author sees both active and hidden posts in scope=mine and can delete own post
        Sanctum::actingAs($author);
        $this->getJson('/api/posts?scope=mine')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->deleteJson("/api/posts/{$hiddenPost->id}")
            ->assertOk();

        $this->assertDatabaseMissing('posts', ['id' => $hiddenPost->id]);
    }
}

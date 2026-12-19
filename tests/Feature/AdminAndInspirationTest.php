<?php

namespace Tests\Feature;

use App\Models\InspirationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminAndInspirationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_non_admin_are_blocked_from_admin_panel(): void
    {
        // Guest redirects to /admin/login
        $this->get('/admin/inspiration')
            ->assertRedirect(route('admin.login'));

        // Non-admin user receives 403
        $regularUser = User::factory()->create([
            'role' => 'user',
            'password' => 'Password123!',
        ]);

        $this->actingAs($regularUser)
            ->get('/admin/inspiration')
            ->assertForbidden();

        // Non-admin cannot authenticate into admin panel
        $this->post('/admin/login', [
            'email' => $regularUser->email,
            'password' => 'Password123!',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_can_login_and_manage_inspiration_items_crud_and_toggle(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@volverami.local',
            'role' => 'admin',
            'password' => 'Admin123!',
        ]);

        // Admin login
        $this->post('/admin/login', [
            'email' => 'admin@volverami.local',
            'password' => 'Admin123!',
        ])->assertRedirect(route('admin.inspiration.index'));

        $this->assertAuthenticatedAs($admin);

        // Create
        $this->post('/admin/inspiration', [
            'type' => 'story',
            'title' => 'Mi primer mes en calma',
            'summary' => 'Pequeños pasos que hicieron la diferencia.',
            'content' => 'Texto completo del relato de superación.',
            'category' => 'Mi historia',
            'is_featured' => '1',
            'is_published' => '1',
            'sort_order' => 1,
        ])->assertRedirect(route('admin.inspiration.index'));

        $item = InspirationItem::firstOrFail();
        $this->assertSame('Mi primer mes en calma', $item->title);
        $this->assertTrue($item->is_featured);
        $this->assertTrue($item->is_published);

        // Index shows created item
        $this->get('/admin/inspiration')
            ->assertOk()
            ->assertSee('Mi primer mes en calma');

        // Edit / Update
        $this->put("/admin/inspiration/{$item->id}", [
            'type' => 'story',
            'title' => 'Mi primer mes en paz',
            'summary' => 'Resumen actualizado.',
            'content' => 'Contenido actualizado.',
            'category' => 'Cómo lo superé',
            'is_featured' => '0',
            'is_published' => '1',
            'sort_order' => 2,
        ])->assertRedirect(route('admin.inspiration.index'));

        $item->refresh();
        $this->assertSame('Mi primer mes en paz', $item->title);
        $this->assertFalse($item->is_featured);
        $this->assertSame(2, $item->sort_order);

        // Toggle publish -> becomes draft
        $this->patch("/admin/inspiration/{$item->id}/toggle-publish")
            ->assertRedirect(route('admin.inspiration.index'));

        $this->assertFalse($item->fresh()->is_published);

        // Delete
        $this->delete("/admin/inspiration/{$item->id}")
            ->assertRedirect(route('admin.inspiration.index'));

        $this->assertDatabaseMissing('inspiration_items', ['id' => $item->id]);
    }

    public function test_api_inspiration_returns_only_published_items_ordered_and_filters_by_type(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mobileUser = User::factory()->create(['role' => 'user']);

        $featuredStory = InspirationItem::create([
            'author_id' => $admin->id,
            'type' => 'story',
            'title' => 'Relato destacado',
            'summary' => 'Resumen destacado',
            'content' => 'Historia completa destacada',
            'category' => 'Mi historia',
            'is_featured' => true,
            'is_published' => true,
            'sort_order' => 10,
        ]);

        $video = InspirationItem::create([
            'author_id' => $admin->id,
            'type' => 'video',
            'title' => 'Video de respiración',
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'category' => 'Videos',
            'is_featured' => false,
            'is_published' => true,
            'sort_order' => 1,
        ]);

        $draftItem = InspirationItem::create([
            'author_id' => $admin->id,
            'type' => 'channel',
            'title' => 'Canal en borrador',
            'url' => 'https://www.youtube.com/@borrador',
            'is_featured' => true,
            'is_published' => false,
            'sort_order' => 0,
        ]);

        // Unauthenticated fails 401
        $this->getJson('/api/inspiration')->assertUnauthorized();

        Sanctum::actingAs($mobileUser);

        // UserResource exposes role
        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('role', 'user');

        // Only published items returned, featured first
        $this->getJson('/api/inspiration')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $featuredStory->id)
            ->assertJsonPath('data.1.id', $video->id);

        // Filter by type=video
        $this->getJson('/api/inspiration?type=video')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $video->id);

        // Published item detail -> 200
        $this->getJson("/api/inspiration/{$featuredStory->id}")
            ->assertOk()
            ->assertJsonPath('title', 'Relato destacado')
            ->assertJsonPath('content', 'Historia completa destacada');

        // Draft item detail -> 404
        $this->getJson("/api/inspiration/{$draftItem->id}")
            ->assertNotFound();
    }
}

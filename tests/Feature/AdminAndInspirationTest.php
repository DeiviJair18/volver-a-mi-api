<?php

namespace Tests\Feature;

use App\Models\InspirationItem;
use App\Models\StoryChapter;
use App\Models\User;
use Database\Seeders\StoryChaptersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminAndInspirationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_non_admin_are_blocked_from_admin_panels(): void
    {
        $this->get('/admin/story')->assertRedirect(route('admin.login'));
        $this->get('/admin/inspiration')->assertRedirect(route('admin.login'));

        $regularUser = User::factory()->create([
            'role' => 'user',
            'password' => 'Password123!',
        ]);

        $this->actingAs($regularUser)->get('/admin/story')->assertForbidden();
        $this->actingAs($regularUser)->get('/admin/inspiration')->assertForbidden();

        $this->post('/admin/login', [
            'email' => $regularUser->email,
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_can_manage_story_chapters_and_api_returns_only_published_ordered(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@volverami.local',
            'role' => 'admin',
            'password' => 'Admin123!',
        ]);

        $this->actingAs($admin);

        // Create chapter 2 first, then chapter 1, plus draft chapter 3
        $this->post('/admin/story', [
            'chapter_number' => 2,
            'title' => 'Segundo capítulo',
            'highlight_quote' => '«Frase destacada del dos».',
            'content' => 'Contenido del capítulo dos.',
            'is_published' => '1',
        ])->assertRedirect(route('admin.story.index'));

        $this->post('/admin/story', [
            'chapter_number' => 1,
            'title' => 'Primer capítulo',
            'content' => 'Contenido del capítulo uno.',
            'is_published' => '1',
        ])->assertRedirect(route('admin.story.index'));

        $draft = StoryChapter::create([
            'chapter_number' => 3,
            'title' => 'Capítulo borrador',
            'content' => 'No visible en la app.',
            'is_published' => false,
        ]);

        $chapter2 = StoryChapter::where('chapter_number', 2)->firstOrFail();

        // Update chapter 2
        $this->put("/admin/story/{$chapter2->id}", [
            'chapter_number' => 2,
            'title' => 'Segundo capítulo editado',
            'highlight_quote' => '«Frase actualizada».',
            'content' => 'Contenido editado.',
            'is_published' => '1',
        ])->assertRedirect(route('admin.story.index'));

        $this->assertSame('Segundo capítulo editado', $chapter2->fresh()->title);

        // Mobile API returns only published chapters ordered ASC
        $mobileUser = User::factory()->create(['role' => 'user']);
        Sanctum::actingAs($mobileUser);

        $this->getJson('/api/story-chapters')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.chapter_number', 1)
            ->assertJsonPath('data.1.chapter_number', 2)
            ->assertJsonPath('data.1.highlight_quote', '«Frase actualizada».');

        // Toggle publish on draft -> now visible
        $this->actingAs($admin)
            ->patch("/admin/story/{$draft->id}/toggle-publish")
            ->assertRedirect(route('admin.story.index'));

        $this->assertTrue($draft->fresh()->is_published);

        // Delete draft
        $this->actingAs($admin)
            ->delete("/admin/story/{$draft->id}")
            ->assertRedirect(route('admin.story.index'));

        $this->assertDatabaseMissing('story_chapters', ['id' => $draft->id]);
    }

    public function test_story_chapters_seeder_loads_all_11_chapters_idempotently(): void
    {
        $this->seed(StoryChaptersSeeder::class);
        $this->seed(StoryChaptersSeeder::class);

        $this->assertSame(11, StoryChapter::count());
        $this->assertStringContainsString(
            'Hago lo que puedo por los demás',
            (string) StoryChapter::where('chapter_number', 2)->firstOrFail()->highlight_quote,
        );
        $this->assertStringContainsString(
            'Leer un libro dos veces no cambiaría el final',
            (string) StoryChapter::where('chapter_number', 9)->firstOrFail()->highlight_quote,
        );
        $this->assertStringContainsString(
            'Esta historia fue importante, pero no tiene que ser el resto de mi vida',
            (string) StoryChapter::where('chapter_number', 11)->firstOrFail()->highlight_quote,
        );
    }

    public function test_admin_can_fetch_metadata_via_youtube_oembed_and_open_graph_fallback(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        Http::fake([
            'https://www.youtube.com/oembed*' => Http::response([
                'title' => 'Meditación para soltar',
                'author_name' => 'Canal Calma',
                'thumbnail_url' => 'https://i.ytimg.com/vi/abc123/hqdefault.jpg',
            ], 200),
            'https://www.tiktok.com/oembed*' => Http::response([
                'title' => '3 hábitos para sanar una ruptura',
                'author_name' => 'psicologa_calma',
                'thumbnail_url' => 'https://p16-sign.tiktokcdn.com/thumb.jpeg',
            ], 200),
            'https://www.instagram.com/psicologia_calma/' => Http::response(
                '<html><head><meta property="og:title" content="Psicología en Calma (@psicologia_calma)" /><meta property="og:image" content="https://cdn.instagram.com/profile.jpg" /></head><body></body></html>',
                200,
            ),
            'https://ejemplo.org/canal-bienestar' => Http::response(
                '<html><head><meta property="og:title" content="Canal Bienestar OG" /><meta property="og:image" content="https://ejemplo.org/thumb.jpg" /><meta property="og:description" content="Recursos de bienestar" /></head><body></body></html>',
                200,
            ),
        ]);

        // 1) YouTube oEmbed
        $this->postJson('/admin/inspiration/fetch-metadata', [
            'url' => 'https://www.youtube.com/watch?v=abc123',
        ])
            ->assertOk()
            ->assertJsonPath('title', 'Meditación para soltar')
            ->assertJsonPath('author_name', 'Canal Calma')
            ->assertJsonPath('thumbnail_url', 'https://i.ytimg.com/vi/abc123/hqdefault.jpg')
            ->assertJsonPath('platform', 'YouTube')
            ->assertJsonPath('type', 'video')
            ->assertJsonPath('source', 'youtube_oembed');

        // 2) TikTok oEmbed
        $this->postJson('/admin/inspiration/fetch-metadata', [
            'url' => 'https://www.tiktok.com/@psicologa_calma/video/7400000000000000001',
        ])
            ->assertOk()
            ->assertJsonPath('title', '3 hábitos para sanar una ruptura')
            ->assertJsonPath('author_name', 'psicologa_calma')
            ->assertJsonPath('thumbnail_url', 'https://p16-sign.tiktokcdn.com/thumb.jpeg')
            ->assertJsonPath('platform', 'TikTok')
            ->assertJsonPath('type', 'video')
            ->assertJsonPath('source', 'tiktok_oembed');

        // 3) Instagram profile via OpenGraph (inferred as channel)
        $this->postJson('/admin/inspiration/fetch-metadata', [
            'url' => 'https://www.instagram.com/psicologia_calma/',
        ])
            ->assertOk()
            ->assertJsonPath('title', 'Psicología en Calma (@psicologia_calma)')
            ->assertJsonPath('platform', 'Instagram')
            ->assertJsonPath('type', 'channel')
            ->assertJsonPath('source', 'open_graph');

        // 4) Generic website OpenGraph fallback
        $this->postJson('/admin/inspiration/fetch-metadata', [
            'url' => 'https://ejemplo.org/canal-bienestar',
        ])
            ->assertOk()
            ->assertJsonPath('title', 'Canal Bienestar OG')
            ->assertJsonPath('thumbnail_url', 'https://ejemplo.org/thumb.jpg')
            ->assertJsonPath('source', 'open_graph');
    }

    public function test_admin_inspiration_crud_and_api_returns_only_published_videos_and_channels(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@volverami.local',
            'role' => 'admin',
            'password' => 'Admin123!',
        ]);
        $mobileUser = User::factory()->create(['role' => 'user']);

        $this->post('/admin/login', [
            'email' => 'admin@volverami.local',
            'password' => 'Admin123!',
        ])->assertRedirect(route('admin.inspiration.index'));

        // Create published video
        $this->post('/admin/inspiration', [
            'type' => 'video',
            'url' => 'https://www.youtube.com/watch?v=inpok4MKVLM',
            'title' => 'Respiración guiada 5 min',
            'thumbnail_url' => 'https://i.ytimg.com/vi/inpok4MKVLM/hqdefault.jpg',
            'category' => 'Meditación',
            'is_featured' => '1',
            'is_published' => '1',
            'sort_order' => 1,
        ])->assertRedirect(route('admin.inspiration.index'));

        $video = InspirationItem::firstOrFail();

        // Create published channel and draft channel
        $channel = InspirationItem::create([
            'author_id' => $admin->id,
            'type' => 'channel',
            'url' => 'https://www.youtube.com/@TEDx',
            'title' => 'TEDx Talks',
            'is_featured' => false,
            'is_published' => true,
            'sort_order' => 2,
        ]);

        $draft = InspirationItem::create([
            'author_id' => $admin->id,
            'type' => 'video',
            'url' => 'https://www.youtube.com/watch?v=draft123',
            'title' => 'Video borrador',
            'is_published' => false,
        ]);

        // Sanctum API returns only published videos/channels, featured first
        Sanctum::actingAs($mobileUser);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('role', 'user');

        $this->getJson('/api/inspiration')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $video->id)
            ->assertJsonPath('data.1.id', $channel->id);

        $this->getJson('/api/inspiration?type=channel')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $channel->id);

        $this->getJson("/api/inspiration/{$draft->id}")->assertNotFound();

        // Toggle & delete via admin
        $this->actingAs($admin)
            ->patch("/admin/inspiration/{$video->id}/toggle-publish")
            ->assertRedirect(route('admin.inspiration.index'));

        $this->assertFalse($video->fresh()->is_published);

        $this->actingAs($admin)
            ->delete("/admin/inspiration/{$video->id}")
            ->assertRedirect(route('admin.inspiration.index'));

        $this->assertDatabaseMissing('inspiration_items', ['id' => $video->id]);
    }

    public function test_admin_quotes_crud_daily_message_priority_and_lessons_api(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mobileUser = User::factory()->create(['role' => 'user']);
        $today = now()->toDateString();

        $this->actingAs($admin);

        // Before any admin quote exists for today, GET /api/daily-message returns source = 'ai'
        Sanctum::actingAs($mobileUser);
        $this->getJson('/api/daily-message')
            ->assertOk()
            ->assertJsonPath('source', 'ai')
            ->assertJsonPath('admin_quote_id', null)
            ->assertJsonPath('title', null);

        $this->actingAs($admin);

        // Create today's active quote
        $this->post('/admin/quotes', [
            'type' => 'quote',
            'title' => 'Mensaje especial de hoy',
            'content' => 'Elegir tu paz cada mañana es tu mayor victoria.',
            'publish_date' => $today,
            'is_active' => '1',
        ])->assertRedirect(route('admin.quotes.index'));

        // Create active lesson & inactive lesson
        $this->post('/admin/quotes', [
            'type' => 'lesson',
            'title' => 'Límites con calma',
            'content' => 'Puedes querer a alguien y aun así cuidar tu tranquilidad.',
            'publish_date' => $today,
            'is_active' => '1',
        ])->assertRedirect(route('admin.quotes.index'));

        $this->post('/admin/quotes', [
            'type' => 'lesson',
            'title' => 'Lección inactiva',
            'content' => 'No debe aparecer en /api/lessons.',
            'is_active' => '0',
        ])->assertRedirect(route('admin.quotes.index'));

        // Mobile API: GET /api/daily-message prioritizes active admin quote for today
        Sanctum::actingAs($mobileUser);

        $dailyResponse = $this->getJson('/api/daily-message')
            ->assertOk()
            ->assertJsonPath('title', 'Mensaje especial de hoy')
            ->assertJsonPath('message', 'Elegir tu paz cada mañana es tu mayor victoria.')
            ->assertJsonPath('source', 'admin');

        $this->assertNotNull($dailyResponse->json('admin_quote_id'));

        $dailyMessageId = $dailyResponse->json('id');
        $this->patchJson("/api/daily-message/{$dailyMessageId}/favorite")
            ->assertOk()
            ->assertJsonPath('is_favorite', true)
            ->assertJsonPath('source', 'admin')
            ->assertJsonPath('title', 'Mensaje especial de hoy');

        // Mobile API: GET /api/lessons returns only active lessons
        $this->getJson('/api/lessons')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Límites con calma');

        // Mobile API: POST /api/checkins creates and updates same-day check-in cleanly
        $this->postJson('/api/checkins', [
            'mood' => 'ansioso',
            'note' => 'Un poco abrumado al despertar.',
            'checkin_date' => $today,
        ])
            ->assertCreated()
            ->assertJsonPath('mood', 'ansioso')
            ->assertJsonPath('checkin_date', $today);

        $this->postJson('/api/checkins', [
            'mood' => 'en_calma',
            'note' => '',
            'checkin_date' => $today,
        ])
            ->assertOk()
            ->assertJsonPath('mood', 'en_calma')
            ->assertJsonPath('note', null);

        $this->postJson('/api/checkins', [
            'mood' => 'invalido',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['mood']);
    }

    public function test_inspiration_api_computes_embed_url_and_is_vertical_for_supported_platforms(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mobileUser = User::factory()->create(['role' => 'user']);

        $ytVideo = InspirationItem::create([
            'author_id' => $admin->id,
            'type' => 'video',
            'title' => 'YouTube horizontal',
            'url' => 'https://www.youtube.com/watch?v=inpok4MKVLM',
            'is_published' => true,
            'sort_order' => 1,
        ]);
        $ytShort = InspirationItem::create([
            'author_id' => $admin->id,
            'type' => 'video',
            'title' => 'YouTube Short',
            'url' => 'https://www.youtube.com/shorts/AbCdEf12345',
            'is_published' => true,
            'sort_order' => 2,
        ]);
        $tiktok = InspirationItem::create([
            'author_id' => $admin->id,
            'type' => 'video',
            'title' => 'TikTok video',
            'url' => 'https://www.tiktok.com/@calma/video/7400000000000000001',
            'is_published' => true,
            'sort_order' => 3,
        ]);
        $igReel = InspirationItem::create([
            'author_id' => $admin->id,
            'type' => 'video',
            'title' => 'Instagram Reel',
            'url' => 'https://www.instagram.com/reel/CxYz123AbC/',
            'is_published' => true,
            'sort_order' => 4,
        ]);
        $igPost = InspirationItem::create([
            'author_id' => $admin->id,
            'type' => 'video',
            'title' => 'Instagram Post',
            'url' => 'https://www.instagram.com/p/DpQr456XyZ/',
            'is_published' => true,
            'sort_order' => 5,
        ]);
        $channel = InspirationItem::create([
            'author_id' => $admin->id,
            'type' => 'channel',
            'title' => 'Canal YouTube',
            'url' => 'https://www.youtube.com/@TEDx',
            'is_published' => true,
            'sort_order' => 6,
        ]);

        Sanctum::actingAs($mobileUser);

        $this->getJson("/api/inspiration/{$ytVideo->id}")
            ->assertOk()
            ->assertJsonPath('embed_url', 'https://www.youtube.com/embed/inpok4MKVLM?rel=0')
            ->assertJsonPath('is_vertical', false);

        $this->getJson("/api/inspiration/{$ytShort->id}")
            ->assertOk()
            ->assertJsonPath('embed_url', 'https://www.youtube.com/embed/AbCdEf12345?rel=0')
            ->assertJsonPath('is_vertical', true);

        $this->getJson("/api/inspiration/{$tiktok->id}")
            ->assertOk()
            ->assertJsonPath('embed_url', 'https://www.tiktok.com/embed/v2/7400000000000000001')
            ->assertJsonPath('is_vertical', true);

        $this->getJson("/api/inspiration/{$igReel->id}")
            ->assertOk()
            ->assertJsonPath('embed_url', 'https://www.instagram.com/reel/CxYz123AbC/embed')
            ->assertJsonPath('is_vertical', true);

        $this->getJson("/api/inspiration/{$igPost->id}")
            ->assertOk()
            ->assertJsonPath('embed_url', 'https://www.instagram.com/p/DpQr456XyZ/embed')
            ->assertJsonPath('is_vertical', true);

        $this->getJson("/api/inspiration/{$channel->id}")
            ->assertOk()
            ->assertJsonPath('embed_url', null)
            ->assertJsonPath('is_vertical', false);
    }

    public function test_daily_lessons_and_daily_media_only_appear_for_today_and_include_embed_metadata(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mobileUser = User::factory()->create(['role' => 'user']);
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $this->actingAs($admin);

        // Yesterday's lesson should NOT show up today
        $this->post('/admin/quotes', [
            'type' => 'lesson',
            'title' => 'Lección de ayer',
            'content' => 'Esta ya pasó de fecha.',
            'publish_date' => $yesterday,
            'is_active' => '1',
        ])->assertRedirect(route('admin.quotes.index'));

        // Today's lesson SHOULD show up today
        $this->post('/admin/quotes', [
            'type' => 'lesson',
            'title' => 'Lección de hoy',
            'content' => 'Solo vigente hoy.',
            'publish_date' => $today,
            'is_active' => '1',
        ])->assertRedirect(route('admin.quotes.index'));

        // Today's TikTok video SHOULD show up with embed_url & is_vertical=true
        $this->post('/admin/quotes', [
            'type' => 'media',
            'title' => 'TikTok motivador de hoy',
            'content' => 'Me salió hoy y pensé en ustedes.',
            'url' => 'https://www.tiktok.com/@calma/video/7400000000000000099',
            'publish_date' => $today,
            'is_active' => '1',
        ])->assertRedirect(route('admin.quotes.index'));

        // Yesterday's Instagram Reel should NOT show up today
        $this->post('/admin/quotes', [
            'type' => 'media',
            'title' => 'Reel de ayer',
            'url' => 'https://www.instagram.com/reel/OldReel999/',
            'publish_date' => $yesterday,
            'is_active' => '1',
        ])->assertRedirect(route('admin.quotes.index'));

        Sanctum::actingAs($mobileUser);

        $this->getJson('/api/lessons')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Lección de hoy');

        $this->getJson('/api/daily-media')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'TikTok motivador de hoy')
            ->assertJsonPath('data.0.embed_url', 'https://www.tiktok.com/embed/v2/7400000000000000099')
            ->assertJsonPath('data.0.is_vertical', true);
    }
}
